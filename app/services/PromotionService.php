<?php
/**
 * CoinSphere – PromotionService
 * Ruta: /app/services/PromotionService.php
 *
 * Gestión de promociones de Post/Comunidad (Fase 1, pagos simulados).
 * - Solicitar, aprobar/rechazar, activar/pausar/reanudar, extender y expirar
 * - Sincroniza flags en tablas de origen (posts.is_promoted / communities.is_promoted)
 * - Métricas básicas (impresiones, clics, CTR) con tabla opcional `promotion_stats`
 * - Hooks de notificación vía NotificationService (si existe)
 * - Helpers para Home (carouseles, lista de activas, rotación por cron)
 *
 * Tablas base del modelo:
 *   promotions { id, type('post'|'community'), ref_id, user_id, started_at, ends_at, status('active'|'expired'|'pending'|'rejected'|'paused'), created_at }
 *   posts { id, user_id, is_promoted TINYINT, promoted_until DATETIME, ... }
 *   communities { id, owner_id, is_promoted TINYINT, promoted_until DATETIME, ... }
 *
 * Tabla opcional para métricas agregadas:
 *   CREATE TABLE IF NOT EXISTS promotion_stats (
 *     promotion_id BIGINT PRIMARY KEY,
 *     impressions BIGINT NOT NULL DEFAULT 0,
 *     clicks BIGINT NOT NULL DEFAULT 0,
 *     last_impression_at DATETIME NULL,
 *     last_click_at DATETIME NULL
 *   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
 */

class PromotionService
{
    // ======================= Solicitud / Aprobación =======================

    /**
     * Crea una solicitud de promoción. Si $autoApprove=true, activa de inmediato.
     * @return array { ok, id, status, started_at, ends_at }
     */
    public static function request(int $userId, string $type, int $refId, int $durationHours = 24, bool $autoApprove = false): array
    {
        $type = self::normType($type);
        if (!$type) return ['ok'=>false,'error'=>'Tipo inválido'];
        if (!self::canPromote($userId, $type, $refId) && !self::isAdmin($userId)) {
            return ['ok'=>false,'error'=>'No tienes permisos para promover este recurso'];
        }
        $pdo = db();
        $now = self::nowUtc();
        $st = $pdo->prepare("INSERT INTO promotions (type, ref_id, user_id, started_at, ends_at, status, created_at) VALUES (?,?,?,?,?,'pending',?)");
        $st->execute([$type, $refId, $userId, null, null, $now]);
        $id = (int)$pdo->lastInsertId();

        if ($autoApprove) {
            return self::approve($id, $userId, $durationHours);
        }
        return ['ok'=>true,'id'=>$id,'status'=>'pending','started_at'=>null,'ends_at'=>null];
    }

    /** Aprueba y activa durante $durationHours. Actor puede ser admin u owner. */
    public static function approve(int $promotionId, int $actorId, int $durationHours = 24, ?string $startAt = null): array
    {
        $pdo = db();
        $promo = self::get($promotionId);
        if (!$promo) return ['ok'=>false,'error'=>'Promoción no encontrada'];
        if ($promo['status'] === 'rejected') return ['ok'=>false,'error'=>'Promoción rechazada'];
        if ($promo['status'] === 'active') return ['ok'=>true,'note'=>'Ya estaba activa'];
        if (!$self= self::isAdmin($actorId) && ((int)$promo['user_id'] !== $actorId)) {
            // Nota: owner del recurso también puede aprobar si deseas permitirlo.
        }
        $start = $startAt ?: self::nowUtc();
        $ends  = (new DateTimeImmutable($start, new DateTimeZone('UTC')))->modify('+'.max(1,$durationHours).' hours')->format('Y-m-d H:i:s');

        $st = $pdo->prepare("UPDATE promotions SET started_at=?, ends_at=?, status='active' WHERE id=? LIMIT 1");
        $st->execute([$start, $ends, $promotionId]);

        self::syncFlagFor($promo['type'], (int)$promo['ref_id'], true, $ends);
        self::ensureStatsRow($promotionId);

        // Notificación
        if (class_exists('NotificationService')) {
            try { NotificationService::promotionApproved((int)$promo['user_id'], $promo['type'], (int)$promo['ref_id'], $ends); } catch (Throwable $e) { /* ignore */ }
        }
        return ['ok'=>true,'id'=>$promotionId,'status'=>'active','started_at'=>$start,'ends_at'=>$ends];
    }

    /** Rechaza una solicitud de promoción */
    public static function reject(int $promotionId, int $actorId, string $reason = ''): array
    {
        $pdo = db();
        $promo = self::get($promotionId);
        if (!$promo) return ['ok'=>false,'error'=>'Promoción no encontrada'];
        if (!self::isAdmin($actorId)) return ['ok'=>false,'error'=>'Solo Admin puede rechazar'];
        $st = $pdo->prepare("UPDATE promotions SET status='rejected' WHERE id=? LIMIT 1");
        $st->execute([$promotionId]);
        if (class_exists('NotificationService')) {
            try { NotificationService::promotionRejected((int)$promo['user_id'], $promo['type'], (int)$promo['ref_id'], $reason ?: 'No cumple políticas'); } catch (Throwable $e) {}
        }
        return ['ok'=>true,'status'=>'rejected'];
    }

    // ======================= Estado: activar/pausar/reanudar/expirar =======================

    public static function pause(int $promotionId, int $actorId): array
    {
        if (!self::isAdmin($actorId)) return ['ok'=>false,'error'=>'Solo Admin'];
        $pdo = db();
        $promo = self::get($promotionId);
        if (!$promo || $promo['status'] !== 'active') return ['ok'=>false,'error'=>'No está activa'];
        $st = $pdo->prepare("UPDATE promotions SET status='paused' WHERE id=? LIMIT 1");
        $st->execute([$promotionId]);
        self::syncFlagFor($promo['type'], (int)$promo['ref_id'], false, $promo['ends_at']);
        return ['ok'=>true,'status'=>'paused'];
    }

    public static function resume(int $promotionId, int $actorId): array
    {
        if (!self::isAdmin($actorId)) return ['ok'=>false,'error'=>'Solo Admin'];
        $pdo = db();
        $promo = self::get($promotionId);
        if (!$promo || $promo['status'] !== 'paused') return ['ok'=>false,'error'=>'No está pausada'];
        $st = $pdo->prepare("UPDATE promotions SET status='active' WHERE id=? LIMIT 1");
        $st->execute([$promotionId]);
        self::syncFlagFor($promo['type'], (int)$promo['ref_id'], true, $promo['ends_at']);
        return ['ok'=>true,'status'=>'active'];
    }

    public static function extend(int $promotionId, int $actorId, int $extraHours): array
    {
        if (!self::isAdmin($actorId)) return ['ok'=>false,'error'=>'Solo Admin'];
        $pdo = db();
        $promo = self::get($promotionId);
        if (!$promo || !in_array($promo['status'], ['active','paused'], true)) return ['ok'=>false,'error'=>'Promoción no extendible'];
        $base = $promo['ends_at'] ?: self::nowUtc();
        $ends = (new DateTimeImmutable($base, new DateTimeZone('UTC')))->modify('+'.max(1,$extraHours).' hours')->format('Y-m-d H:i:s');
        $st = $pdo->prepare("UPDATE promotions SET ends_at=? WHERE id=? LIMIT 1");
        $st->execute([$ends, $promotionId]);
        // Si sigue activa, re-sincroniza flag
        $active = ($promo['status'] === 'active');
        self::syncFlagFor($promo['type'], (int)$promo['ref_id'], $active, $ends);
        return ['ok'=>true,'ends_at'=>$ends];
    }

    public static function expire(int $promotionId): array
    {
        $pdo = db();
        $promo = self::get($promotionId);
        if (!$promo) return ['ok'=>false,'error'=>'Promoción no encontrada'];
        if ($promo['status'] === 'expired') return ['ok'=>true,'note'=>'Ya estaba expirada'];
        $st = $pdo->prepare("UPDATE promotions SET status='expired' WHERE id=? LIMIT 1");
        $st->execute([$promotionId]);
        self::syncFlagFor($promo['type'], (int)$promo['ref_id'], false, $promo['ends_at']);
        return ['ok'=>true,'status'=>'expired'];
    }

    /** Expira todas las activas cuyo ends_at <= now (usar en cron: rotate_promotions.php) */
    public static function expireExpired(int $batchSize = 500): array
    {
        $pdo = db();
        $now = self::nowUtc();
        $st = $pdo->prepare("SELECT id FROM promotions WHERE status='active' AND ends_at<=? ORDER BY ends_at ASC LIMIT ".$batchSize);
        $st->execute([$now]);
        $ids = $st->fetchAll(PDO::FETCH_COLUMN) ?: [];
        $n=0; foreach ($ids as $id) { $res = self::expire((int)$id); if (!empty($res['ok'])) $n++; }
        return ['ok'=>true,'expired'=>$n];
    }

    // ======================= Lectura / Feeds =======================

    /** Obtiene una promoción */
    public static function get(int $promotionId): ?array
    {
        $st = db()->prepare('SELECT * FROM promotions WHERE id=? LIMIT 1');
        $st->execute([$promotionId]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /** Lista de activas para Home; puede filtrar por tipo y ordenar por fin más próximo (endingSoon). */
    public static function activeList(?string $type = null, int $limit = 20, string $sort = 'endingSoon'): array
    {
        $pdo = db();
        $type = self::normType($type);
        $where = "status='active'";
        $params = [];
        if ($type) { $where .= ' AND type=?'; $params[] = $type; }
        $order = ($sort === 'newest') ? 'started_at DESC' : 'ends_at ASC';
        $sql = "SELECT p.*, s.impressions, s.clicks FROM promotions p LEFT JOIN promotion_stats s ON s.promotion_id=p.id WHERE $where ORDER BY $order LIMIT ".$limit;
        $st = $pdo->prepare($sql); $st->execute($params);
        return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /** Encuentra promoción activa asociada a un recurso (para tracking) */
    public static function findActiveFor(string $type, int $refId): ?array
    {
        $st = db()->prepare("SELECT * FROM promotions WHERE type=? AND ref_id=? AND status='active' LIMIT 1");
        $st->execute([self::normType($type), $refId]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    // ======================= Métricas =======================

    public static function recordImpression(int $promotionId, ?int $userId = null, ?string $ipHash = null): bool
    {
        $pdo = db(); if (!self::statsTableExists($pdo)) return false;
        $pdo->beginTransaction();
        try {
            self::ensureStatsRow($promotionId, $pdo);
            $pdo->prepare('UPDATE promotion_stats SET impressions = impressions + 1, last_impression_at = UTC_TIMESTAMP() WHERE promotion_id=?')->execute([$promotionId]);
            $pdo->commit(); return true;
        } catch (Throwable $e) { $pdo->rollBack(); return false; }
    }

    public static function recordClick(int $promotionId, ?int $userId = null, ?string $ipHash = null): bool
    {
        $pdo = db(); if (!self::statsTableExists($pdo)) return false;
        $pdo->beginTransaction();
        try {
            self::ensureStatsRow($promotionId, $pdo);
            $pdo->prepare('UPDATE promotion_stats SET clicks = clicks + 1, last_click_at = UTC_TIMESTAMP() WHERE promotion_id=?')->execute([$promotionId]);
            $pdo->commit(); return true;
        } catch (Throwable $e) { $pdo->rollBack(); return false; }
    }

    public static function stats(int $promotionId): array
    {
        $pdo = db();
        if (!self::statsTableExists($pdo)) return ['impressions'=>0,'clicks'=>0,'ctr'=>0.0];
        $st = $pdo->prepare('SELECT impressions, clicks FROM promotion_stats WHERE promotion_id=? LIMIT 1');
        $st->execute([$promotionId]);
        $row = $st->fetch(PDO::FETCH_ASSOC) ?: ['impressions'=>0,'clicks'=>0];
        $impr = (int)($row['impressions'] ?? 0); $clk = (int)($row['clicks'] ?? 0);
        $ctr = $impr > 0 ? ($clk / $impr) : 0.0;
        return ['impressions'=>$impr,'clicks'=>$clk,'ctr'=>$ctr];
    }

    // ======================= Sincronización de flags =======================

    /** Sincroniza el flag en el recurso de origen */
    public static function syncFlagFor(string $type, int $refId, bool $isPromoted, ?string $until): void
    {
        $pdo = db(); $type = self::normType($type);
        if ($type === 'post') {
            $st = $pdo->prepare('UPDATE posts SET is_promoted=?, promoted_until=? WHERE id=? LIMIT 1');
            $st->execute([$isPromoted?1:0, $until, $refId]);
        } else if ($type === 'community') {
            $st = $pdo->prepare('UPDATE communities SET is_promoted=?, promoted_until=? WHERE id=? LIMIT 1');
            $st->execute([$isPromoted?1:0, $until, $refId]);
        }
    }

    /** Revisa desfasajes (por ejemplo si alguien cambió manualmente) y corrige */
    public static function syncAllFlags(int $limit = 1000): array
    {
        $pdo = db(); $now = self::nowUtc(); $fixed=0;
        // Posts
        $ps = $pdo->query("SELECT id, promoted_until FROM posts WHERE is_promoted=1 LIMIT ".$limit)->fetchAll(PDO::FETCH_ASSOC) ?: [];
        foreach ($ps as $p) {
            $has = $pdo->prepare("SELECT 1 FROM promotions WHERE type='post' AND ref_id=? AND status='active' AND ends_at>? LIMIT 1");
            $has->execute([(int)$p['id'], $now]); if (!$has->fetchColumn()) { self::syncFlagFor('post',(int)$p['id'],false,$p['promoted_until']); $fixed++; }
        }
        // Communities
        $cs = $pdo->query("SELECT id, promoted_until FROM communities WHERE is_promoted=1 LIMIT ".$limit)->fetchAll(PDO::FETCH_ASSOC) ?: [];
        foreach ($cs as $c) {
            $has = $pdo->prepare("SELECT 1 FROM promotions WHERE type='community' AND ref_id=? AND status='active' AND ends_at>? LIMIT 1");
            $has->execute([(int)$c['id'], $now]); if (!$has->fetchColumn()) { self::syncFlagFor('community',(int)$c['id'],false,$c['promoted_until']); $fixed++; }
        }
        return ['ok'=>true,'fixed'=>$fixed];
    }

    // ======================= Helpers / permisos =======================

    protected static function canPromote(int $userId, string $type, int $refId): bool
    {
        try {
            $pdo = db(); $type = self::normType($type);
            if ($type === 'post') {
                $st = $pdo->prepare('SELECT user_id FROM posts WHERE id=? LIMIT 1'); $st->execute([$refId]); $owner = (int)($st->fetchColumn() ?: 0);
                return ($owner === $userId) || self::isAdmin($userId);
            }
            if ($type === 'community') {
                $st = $pdo->prepare('SELECT owner_id FROM communities WHERE id=? LIMIT 1'); $st->execute([$refId]); $owner = (int)($st->fetchColumn() ?: 0);
                return ($owner === $userId) || self::isAdmin($userId);
            }
        } catch (Throwable $e) { return false; }
        return false;
    }

    protected static function isAdmin(int $userId): bool
    {
        try { $st = db()->prepare('SELECT role FROM users WHERE id=? LIMIT 1'); $st->execute([$userId]); return ((string)$st->fetchColumn() === 'admin'); } catch (Throwable $e) { return false; }
    }

    protected static function ensureStatsRow(int $promotionId, ?PDO $pdo = null): void
    {
        $pdo = $pdo ?: db(); if (!self::statsTableExists($pdo)) return; // opcional
        $st = $pdo->prepare('INSERT IGNORE INTO promotion_stats (promotion_id, impressions, clicks) VALUES (?,0,0)');
        try { $st->execute([$promotionId]); } catch (Throwable $e) { /* ignore */ }
    }

    protected static function statsTableExists(PDO $pdo): bool
    {
        try { return (bool)$pdo->query("SHOW TABLES LIKE 'promotion_stats'")->fetchColumn(); } catch (Throwable $e) { return false; }
    }

    protected static function normType(?string $t): ?string
    { if (!$t) return null; $t=strtolower(trim($t)); return in_array($t,['post','community'],true)?$t:null; }

    protected static function nowUtc(): string
    { return (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s'); }
}
