<?php
/**
 * CoinSphere – ReportService
 * Ruta: /app/services/ReportService.php
 *
 * Gestión de reportes y moderación (Fase 1).
 * - Usuarios reportan: post / comment / user
 * - Antispam: rate limit por usuario y dedupe por target
 * - Flujo admin: asignar, resolver con acciones (remover post/comentario, strike, ban/unban)
 * - Sincroniza contadores de strikes y estado de contenidos
 * - Notificaciones a reporter / reportado (si existe NotificationService)
 * - Auditoría en audit_logs (si existe la tabla)
 *
 * Tablas del modelo:
 *   reports { id, target_type('post'|'comment'|'user'), target_id, reporter_id, reason, status('open'|'closed'), created_at, resolved_by, resolution }
 *   strikes { id, user_id, reason, created_at, expires_at }
 *   users { id, username, role, strikes_count, (opcional) banned TINYINT }
 *   posts { id, status('active'|'removed'|'under_review'), ... }
 *   comments { id, post_id, user_id, body, (opcional) status('active'|'removed') }
 */

class ReportService
{
    // =================== Crear reportes ===================

    /**
     * Crea un reporte validado con antispam y deduplicación.
     * @return array { ok, id } | { ok:false, error }
     */
    public static function fileReport(int $reporterId, string $targetType, int $targetId, string $reason): array
    {
        $type = self::normType($targetType);
        if (!$type) return ['ok'=>false,'error'=>'target_type inválido'];
        if (!self::targetExists($type, $targetId)) return ['ok'=>false,'error'=>'Objetivo no existe'];
        if (!self::checkRateLimit($reporterId)) return ['ok'=>false,'error'=>'Demasiados reportes, intenta más tarde'];
        if (self::hasOpenDuplicate($reporterId, $type, $targetId)) return ['ok'=>false,'error'=>'Ya enviaste un reporte abierto para este objetivo'];

        $pdo = db();
        $now = self::nowUtc();
        $st = $pdo->prepare("INSERT INTO reports (target_type, target_id, reporter_id, reason, status, created_at) VALUES (?,?,?,?, 'open', ?)");
        $st->execute([$type, $targetId, $reporterId, trim($reason), $now]);
        $id = (int)$pdo->lastInsertId();

        // Poner bajo revisión el contenido
        self::markUnderReview($type, $targetId);

        // Auditoría
        self::audit('report.create', $reporterId, ['report_id'=>$id,'target_type'=>$type,'target_id'=>$targetId]);

        return ['ok'=>true,'id'=>$id];
    }

    // =================== Listados / consulta ===================

    public static function get(int $reportId): ?array
    {
        $st = db()->prepare('SELECT * FROM reports WHERE id=? LIMIT 1');
        $st->execute([$reportId]);
        $r = $st->fetch(PDO::FETCH_ASSOC);
        return $r ?: null;
    }

    /**
     * Lista de reportes con filtros y paginación por cursor (created_at,id).
     * $filters = ['status'=>'open|closed', 'type'=>'post|comment|user', 'q'=>'texto']
     */
    public static function list(array $filters = [], ?string $cursor = null, int $limit = 50): array
    {
        $pdo = db();
        $where = ['1=1']; $params = [];
        if (!empty($filters['status'])) { $where[] = 'status = ?'; $params[] = $filters['status']; }
        if (!empty($filters['type']))   { $where[] = 'target_type = ?'; $params[] = self::normType($filters['type']); }
        if (!empty($filters['q'])) {
            $where[] = '(reason LIKE ? OR resolution LIKE ?)';
            $params[] = '%'.$filters['q'].'%';
            $params[] = '%'.$filters['q'].'%';
        }
        if ($cursor) {
            [$ts,$id] = array_pad(explode(':',$cursor,2),2,null);
            if ($ts && $id) { $where[] = '(created_at < ? OR (created_at = ? AND id < ?))'; array_push($params,$ts,$ts,(int)$id); }
        }
        $sql = 'SELECT * FROM reports WHERE '.implode(' AND ',$where).' ORDER BY created_at DESC, id DESC LIMIT '.$limit;
        $st = $pdo->prepare($sql); $st->execute($params);
        $items = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $next = null; if (count($items)===$limit) { $last=end($items); $next=$last['created_at'].':'.$last['id']; }
        return ['items'=>$items,'next_cursor'=>$next];
    }

    /** Contadores básicos para dashboard */
    public static function counts(): array
    {
        $pdo = db();
        $open = (int)$pdo->query("SELECT COUNT(*) FROM reports WHERE status='open'")->fetchColumn();
        $today = (int)$pdo->query("SELECT COUNT(*) FROM reports WHERE DATE(created_at)=UTC_DATE()")->fetchColumn();
        $closed24 = (int)$pdo->query("SELECT COUNT(*) FROM reports WHERE status='closed' AND created_at>=DATE_SUB(UTC_TIMESTAMP(), INTERVAL 24 HOUR)")->fetchColumn();
        return ['open'=>$open,'today'=>$today,'closed_last_24h'=>$closed24];
    }

    // =================== Moderación (admin) ===================

    /** Asigna un reporte a un admin para seguimiento (si quieres un campo assignment, crea la columna) */
    public static function assign(int $reportId, int $adminId): bool
    {
        // Campo opcional: reports.assigned_to
        $pdo = db();
        $has = self::columnExists('reports','assigned_to');
        if (!$has) return true; // no-OP si no existe
        $st = $pdo->prepare('UPDATE reports SET assigned_to=? WHERE id=? LIMIT 1');
        return $st->execute([$adminId, $reportId]);
    }

    /**
     * Resuelve un reporte y aplica acciones:
     *   actions = [
     *     'remove_post'=>true,
     *     'delete_comment'=>true,
     *     'strike_user'=>['user_id'=>X,'reason'=>'...','days'=>30],
     *     'ban_user'=>X,
     *     'unban_user'=>X
     *   ]
     */
    public static function resolve(int $reportId, int $adminId, string $resolution, array $actions = []): array
    {
        $pdo = db();
        $rep = self::get($reportId);
        if (!$rep) return ['ok'=>false,'error'=>'Reporte no existe'];
        if ($rep['status'] === 'closed') return ['ok'=>true,'note'=>'Ya estaba cerrado'];

        $pdo->beginTransaction();
        try {
            // Ejecuta acciones
            $log = [];
            if (!empty($actions['remove_post']) && $rep['target_type']==='post') {
                self::removePost((int)$rep['target_id']); $log[]='post.removed';
            }
            if (!empty($actions['delete_comment']) && $rep['target_type']==='comment') {
                self::removeComment((int)$rep['target_id']); $log[]='comment.removed';
            }
            if (!empty($actions['strike_user'])) {
                $s = $actions['strike_user'];
                $uid = (int)($s['user_id'] ?? 0);
                $days = (int)($s['days'] ?? 30);
                $reason = (string)($s['reason'] ?? 'Violación de normas');
                if ($uid>0) { self::addStrike($uid, $reason, $days); $log[]='user.strike'; }
            }
            if (isset($actions['ban_user'])) {
                $uid = (int)$actions['ban_user']; if ($uid>0) { self::banUser($uid, true); $log[]='user.banned'; }
            }
            if (isset($actions['unban_user'])) {
                $uid = (int)$actions['unban_user']; if ($uid>0) { self::banUser($uid, false); $log[]='user.unbanned'; }
            }

            // Cierra reporte
            $st = $pdo->prepare("UPDATE reports SET status='closed', resolved_by=?, resolution=? WHERE id=? LIMIT 1");
            $st->execute([$adminId, $resolution, $reportId]);

            // Si el objetivo estaba under_review, vuelve a active si no se removió
            self::maybeResetUnderReview($rep['target_type'], (int)$rep['target_id']);

            $pdo->commit();

            // Notificaciones (mejor esfuerzo)
            if (class_exists('NotificationService')) {
                try {
                    // notifica al reportero
                    NotificationService::notify((int)$rep['reporter_id'], 'moderation.report_resolved', 'Tu reporte fue revisado', $resolution, ['report_id'=>$reportId,'target_type'=>$rep['target_type'],'target_id'=>$rep['target_id']]);
                } catch (Throwable $e) { /* ignore */ }
            }

            // Auditoría
            self::audit('report.resolve', $adminId, ['report_id'=>$reportId,'actions'=>$log,'resolution'=>$resolution]);

            return ['ok'=>true,'actions'=>$log];
        } catch (Throwable $e) {
            $pdo->rollBack();
            return ['ok'=>false,'error'=>$e->getMessage()];
        }
    }

    // =================== Acciones sobre recursos ===================

    /** Coloca un post en estado under_review */
    protected static function markUnderReview(string $type, int $id): void
    {
        if ($type==='post') {
            $st = db()->prepare("UPDATE posts SET status='under_review' WHERE id=? AND status='active' LIMIT 1");
            try { $st->execute([$id]); } catch (Throwable $e) { /* ignore */ }
        }
        // Para comments no hay campo status por defecto
    }

    /** Restituye a active si procede */
    protected static function maybeResetUnderReview(string $type, int $id): void
    {
        if ($type==='post') {
            $st = db()->prepare("UPDATE posts SET status='active' WHERE id=? AND status='under_review' LIMIT 1");
            try { $st->execute([$id]); } catch (Throwable $e) { /* ignore */ }
        }
    }

    /** Remueve post (soft) o hard-delete si no existe columna status */
    public static function removePost(int $postId): void
    {
        $pdo = db();
        if (self::columnExists('posts','status')) {
            $st = $pdo->prepare("UPDATE posts SET status='removed' WHERE id=? LIMIT 1");
            $st->execute([$postId]);
        } else {
            // Hard delete como último recurso
            $st = $pdo->prepare('DELETE FROM posts WHERE id=? LIMIT 1');
            $st->execute([$postId]);
        }
        self::audit('post.remove', self::systemActor(), ['post_id'=>$postId]);
    }

    /** Remueve comentario (soft si hay status, si no, borra) */
    public static function removeComment(int $commentId): void
    {
        $pdo = db();
        if (self::columnExists('comments','status')) {
            $st = $pdo->prepare("UPDATE comments SET status='removed' WHERE id=? LIMIT 1");
            $st->execute([$commentId]);
        } else {
            $st = $pdo->prepare('DELETE FROM comments WHERE id=? LIMIT 1');
            $st->execute([$commentId]);
        }
        self::audit('comment.remove', self::systemActor(), ['comment_id'=>$commentId]);
    }

    // =================== Strikes & bans ===================

    /** Agrega un strike (y sincroniza el contador). Expiración en N días. */
    public static function addStrike(int $userId, string $reason, int $daysValid = 30): int
    {
        $pdo = db();
        $now = self::nowUtc();
        $exp = (new DateTimeImmutable($now))->modify('+'.$daysValid.' days')->format('Y-m-d H:i:s');
        $st = $pdo->prepare('INSERT INTO strikes (user_id, reason, created_at, expires_at) VALUES (?,?,?,?)');
        $st->execute([$userId, $reason, $now, $exp]);
        self::syncStrikesCount($userId);
        self::audit('user.strike', self::systemActor(), ['user_id'=>$userId,'reason'=>$reason,'expires_at'=>$exp]);
        // Auto-ban si supera umbral (3)
        if (self::getStrikesCount($userId) >= 3) { self::banUser($userId, true); }
        // Notifica
        if (class_exists('NotificationService')) {
            try { NotificationService::strikeIssued($userId, $reason); } catch (Throwable $e) { /* ignore */ }
        }
        return (int)$pdo->lastInsertId();
    }

    /** Calcula y sincroniza users.strikes_count con strikes activos (no expirados). */
    public static function syncStrikesCount(int $userId): void
    {
        $pdo = db();
        $now = self::nowUtc();
        $st = $pdo->prepare('SELECT COUNT(*) FROM strikes WHERE user_id=? AND (expires_at IS NULL OR expires_at>?)');
        $st->execute([$userId, $now]);
        $c = (int)$st->fetchColumn();
        $upd = $pdo->prepare('UPDATE users SET strikes_count=? WHERE id=? LIMIT 1');
        $upd->execute([$c, $userId]);
    }

    public static function getStrikesCount(int $userId): int
    {
        $st = db()->prepare('SELECT strikes_count FROM users WHERE id=? LIMIT 1');
        $st->execute([$userId]);
        return (int)($st->fetchColumn() ?: 0);
    }

    /** Ban/unban utilizando columna opcional users.banned; si no existe, no-OP. */
    public static function banUser(int $userId, bool $ban): bool
    {
        if (!self::columnExists('users','banned')) return true; // opcional
        $st = db()->prepare('UPDATE users SET banned=? WHERE id=? LIMIT 1');
        $ok = $st->execute([$ban?1:0, $userId]);
        self::audit($ban?'user.ban':'user.unban', self::systemActor(), ['user_id'=>$userId]);
        if ($ban && class_exists('NotificationService')) { try { NotificationService::notify($userId,'moderation.banned','Tu cuenta fue suspendida','Se detectaron violaciones a las normas.'); } catch (Throwable $e) {} }
        return $ok;
    }

    /** Cron: expira strikes vencidos y sincroniza contadores */
    public static function expireStrikesAndSync(int $batch = 500): array
    {
        $pdo = db();
        $now = self::nowUtc();
        // Nada que borrar realmente; solo sincronizar contadores para usuarios con strikes caducados
        $st = $pdo->prepare('SELECT DISTINCT user_id FROM strikes WHERE expires_at IS NOT NULL AND expires_at<=? LIMIT '.$batch);
        $st->execute([$now]);
        $uids = $st->fetchAll(PDO::FETCH_COLUMN) ?: [];
        foreach ($uids as $uid) { self::syncStrikesCount((int)$uid); }
        return ['ok'=>true,'synced'=>count($uids)];
    }

    // =================== Antispam / validaciones ===================

    protected static function checkRateLimit(int $userId, int $maxHour = 10, int $maxDay = 30): bool
    {
        $pdo = db();
        $h = $pdo->prepare("SELECT COUNT(*) FROM reports WHERE reporter_id=? AND created_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 HOUR)");
        $h->execute([$userId]);
        $d = $pdo->prepare("SELECT COUNT(*) FROM reports WHERE reporter_id=? AND created_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 DAY)");
        $d->execute([$userId]);
        return ((int)$h->fetchColumn() < $maxHour) && ((int)$d->fetchColumn() < $maxDay);
    }

    protected static function hasOpenDuplicate(int $userId, string $type, int $targetId): bool
    {
        $st = db()->prepare("SELECT 1 FROM reports WHERE reporter_id=? AND target_type=? AND target_id=? AND status='open' LIMIT 1");
        $st->execute([$userId, $type, $targetId]);
        return (bool)$st->fetchColumn();
    }

    protected static function targetExists(string $type, int $id): bool
    {
        $pdo = db();
        if ($type==='post')     { $st=$pdo->prepare('SELECT 1 FROM posts WHERE id=? LIMIT 1'); }
        elseif ($type==='comment'){ $st=$pdo->prepare('SELECT 1 FROM comments WHERE id=? LIMIT 1'); }
        else                    { $st=$pdo->prepare('SELECT 1 FROM users WHERE id=? LIMIT 1'); }
        $st->execute([$id]);
        return (bool)$st->fetchColumn();
    }

    // =================== Utilidades ===================

    protected static function columnExists(string $table, string $col): bool
    { try { return (bool)db()->query("SHOW COLUMNS FROM `$table` LIKE '$col'")->fetchColumn(); } catch (Throwable $e) { return false; } }

    protected static function audit(string $action, int $actorId, array $payload): void
    {
        try {
            $pdo = db();
            $has = (bool)$pdo->query("SHOW TABLES LIKE 'audit_logs'")->fetchColumn();
            if (!$has) return;
            $st = $pdo->prepare('INSERT INTO audit_logs (action, actor_id, payload_json, created_at) VALUES (?,?,?,UTC_TIMESTAMP())');
            $st->execute([$action, $actorId, json_encode($payload, JSON_UNESCAPED_UNICODE)]);
        } catch (Throwable $e) { /* ignore */ }
    }

    protected static function normType(?string $t): ?string
    { if (!$t) return null; $t=strtolower(trim($t)); return in_array($t,['post','comment','user'],true)?$t:null; }

    protected static function systemActor(): int
    { return 0; }

    protected static function nowUtc(): string
    { return (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s'); }
}
