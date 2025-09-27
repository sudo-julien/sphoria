<?php
/**
 * CoinSphere – NotificationService
 * Ruta: /app/services/NotificationService.php
 *
 * Notificaciones in-app + email (SMTP opcional) para Fase 1.
 * - Guarda notificaciones en BD (tabla sugerida: `notifications`).
 * - Envío de email inmediato (PHPMailer si está instalado) o por `mail()` como fallback.
 * - Outbox opcional (`email_outbox`) para colas vía cron.
 * - Helpers por evento común (post like, comentario, DM, membership, moderación, etc.).
 *
 * Dependencias esperadas:
 *   - Helper db() → PDO
 *   - Helper config('mail.*') → ver app/config/mail.php
 *   - Tabla `notifications` (ver abajo). Opcional: `email_outbox` para colas.
 *
 * SQL sugerido (añadir a /sql/schema.sql):
 *   CREATE TABLE IF NOT EXISTS notifications (
 *     id BIGINT AUTO_INCREMENT PRIMARY KEY,
 *     user_id BIGINT NOT NULL,
 *     type VARCHAR(64) NOT NULL,
 *     title VARCHAR(200) NOT NULL,
 *     body TEXT NULL,
 *     data_json JSON NULL,
 *     read_at DATETIME NULL,
 *     created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 *     INDEX(user_id, created_at), INDEX(user_id, read_at), INDEX(type)
 *   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
 *
 *   CREATE TABLE IF NOT EXISTS email_outbox (
 *     id BIGINT AUTO_INCREMENT PRIMARY KEY,
 *     to_email VARCHAR(190) NOT NULL,
 *     subject VARCHAR(255) NOT NULL,
 *     html MEDIUMTEXT NULL,
 *     text MEDIUMTEXT NULL,
 *     headers_json JSON NULL,
 *     status ENUM('queued','sent','failed') NOT NULL DEFAULT 'queued',
 *     attempts TINYINT NOT NULL DEFAULT 0,
 *     last_error TEXT NULL,
 *     created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 *     sent_at DATETIME NULL,
 *     INDEX(status, created_at)
 *   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
 */

class NotificationService
{
    // ================= In-App =================

    /** Crea una notificación in-app */
    public static function create(int $userId, string $type, string $title, ?string $body = null, array $data = []): int
    {
        $pdo = db();
        $st = $pdo->prepare("INSERT INTO notifications (user_id, type, title, body, data_json, created_at) VALUES (?,?,?,?,?,UTC_TIMESTAMP())");
        $st->execute([$userId, $type, $title, $body, $data ? json_encode($data, JSON_UNESCAPED_UNICODE) : null]);
        return (int)$pdo->lastInsertId();
    }

    /** Devuelve notificaciones del usuario con paginación por cursor (created_at,id) */
    public static function list(int $userId, ?string $cursor = null, int $limit = 20, bool $unreadOnly = false): array
    {
        $pdo = db();
        $where = 'user_id = ?';
        $params = [$userId];
        if ($unreadOnly) { $where .= ' AND read_at IS NULL'; }
        if ($cursor) {
            // Cursor esperado como "timestamp:id"
            [$ts,$id] = array_pad(explode(':', $cursor, 2), 2, null);
            if ($ts && $id) {
                $where .= ' AND (created_at < ? OR (created_at = ? AND id < ?))';
                array_push($params, $ts, $ts, (int)$id);
            }
        }
        $sql = "SELECT id, type, title, body, data_json, read_at, created_at FROM notifications WHERE $where ORDER BY created_at DESC, id DESC LIMIT ".$limit;
        $st = $pdo->prepare($sql); $st->execute($params);
        $items = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $next = null;
        if (count($items) === $limit) {
            $last = end($items);
            $next = $last['created_at'] . ':' . $last['id'];
        }
        return ['items'=>$items, 'next_cursor'=>$next];
    }

    /** Marca una notificación como leída */
    public static function markRead(int $userId, int $id): bool
    {
        $pdo = db();
        $st = $pdo->prepare("UPDATE notifications SET read_at = UTC_TIMESTAMP() WHERE id=? AND user_id=? AND read_at IS NULL LIMIT 1");
        return $st->execute([$id, $userId]);
    }

    /** Marca todas como leídas */
    public static function markAllRead(int $userId): int
    {
        $pdo = db();
        $st = $pdo->prepare("UPDATE notifications SET read_at = UTC_TIMESTAMP() WHERE user_id=? AND read_at IS NULL");
        $st->execute([$userId]);
        return $st->rowCount();
    }

    /** Count de no leídas (para badge en header) */
    public static function unreadCount(int $userId): int
    {
        $pdo = db();
        $st = $pdo->prepare("SELECT COUNT(*) c FROM notifications WHERE user_id=? AND read_at IS NULL");
        $st->execute([$userId]);
        return (int)$st->fetchColumn();
    }

    // =============== Email: directo o en cola ===============

    /** Encola email en `email_outbox` (para cron). Si la tabla no existe, intenta enviar inmediato. */
    public static function queueEmail(string $to, string $subject, ?string $html = null, ?string $text = null, array $headers = []): array
    {
        try {
            $pdo = db();
            // Verifica que la tabla exista
            $has = $pdo->query("SHOW TABLES LIKE 'email_outbox'")->fetchColumn();
            if ($has) {
                $st = $pdo->prepare("INSERT INTO email_outbox (to_email, subject, html, text, headers_json, status, created_at) VALUES (?,?,?,?,?, 'queued', UTC_TIMESTAMP())");
                $st->execute([$to, $subject, $html, $text, $headers ? json_encode($headers) : null]);
                return ['ok'=>true, 'queued'=>true, 'id'=>(int)$pdo->lastInsertId()];
            }
        } catch (Throwable $e) {
            // si falla revisar tabla, seguimos a envío inmediato
        }
        // Fallback: enviar ahora
        return self::sendEmail($to, $subject, $html, $text, $headers);
    }

    /** Procesa un batch de la outbox (usar en cron). */
    public static function processOutbox(int $limit = 50): array
    {
        $pdo = db();
        $has = $pdo->query("SHOW TABLES LIKE 'email_outbox'")->fetchColumn();
        if (!$has) return ['ok'=>true,'processed'=>0,'note'=>'No existe email_outbox'];
        $st = $pdo->prepare("SELECT * FROM email_outbox WHERE status='queued' ORDER BY id ASC LIMIT ".$limit);
        $st->execute();
        $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $done = 0; $errors = 0;
        foreach ($rows as $r) {
            $res = self::sendEmail($r['to_email'], $r['subject'], $r['html'], $r['text'], $r['headers_json']? json_decode($r['headers_json'], true): []);
            if (!empty($res['ok'])) {
                $upd = $pdo->prepare("UPDATE email_outbox SET status='sent', sent_at=UTC_TIMESTAMP(), attempts=attempts+1, last_error=NULL WHERE id=?");
                $upd->execute([$r['id']]);
                $done++;
            } else {
                $upd = $pdo->prepare("UPDATE email_outbox SET status='queued', attempts=attempts+1, last_error=? WHERE id=?");
                $upd->execute([substr((string)($res['error']??'unknown'),0,500), $r['id']]);
                $errors++;
            }
        }
        return ['ok'=>true, 'processed'=>$done, 'errors'=>$errors];
    }

    /** Envío inmediato de email (PHPMailer si disponible; si no, mail()). */
    public static function sendEmail(string $to, string $subject, ?string $html = null, ?string $text = null, array $headers = []): array
    {
        $cfg = self::mailConfig();
        // Normaliza remitente
        $from = $cfg['from'] ?? ('no-reply@'.($_SERVER['SERVER_NAME'] ?? 'localhost'));
        $fromName = $cfg['from_name'] ?? 'CoinSphere';

        // PHPMailer si está presente
        if (class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
            try {
                $mail = new PHPMailer\PHPMailer\PHPMailer(true);
                if (!empty($cfg['smtp'])) {
                    $mail->isSMTP();
                    $mail->Host = $cfg['host'] ?? '';
                    $mail->Port = (int)($cfg['port'] ?? 587);
                    $mail->SMTPAuth = !empty($cfg['username']);
                    $mail->Username = $cfg['username'] ?? '';
                    $mail->Password = $cfg['password'] ?? '';
                    $mail->SMTPSecure = $cfg['encryption'] ?? PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                }
                $mail->CharSet = 'UTF-8';
                $mail->setFrom($from, $fromName);
                $mail->addAddress($to);
                $mail->Subject = $subject;
                if ($html) { $mail->isHTML(true); $mail->Body = $html; $mail->AltBody = $text ?: strip_tags($html); }
                else { $mail->isHTML(false); $mail->Body = $text ?: $subject; }
                $mail->send();
                return ['ok'=>true,'queued'=>false];
            } catch (Throwable $e) {
                return ['ok'=>false,'error'=>$e->getMessage()];
            }
        }

        // Fallback nativo mail()
        try {
            $hdrs = [
                'MIME-Version: 1.0',
                $html ? 'Content-type: text/html; charset=UTF-8' : 'Content-type: text/plain; charset=UTF-8',
                'From: '.self::formatAddr($fromName, $from),
            ];
            foreach ($headers as $k=>$v) { $hdrs[] = $k.': '.$v; }
            $ok = @mail($to, '=?UTF-8?B?'.base64_encode($subject).'?=', $html ?: ($text ?: $subject), implode("\r\n", $hdrs));
            return ['ok'=> (bool)$ok, 'queued'=>false, 'note'=>$ok?'sent':'mail() returned false'];
        } catch (Throwable $e) {
            return ['ok'=>false,'error'=>$e->getMessage()];
        }
    }

    /** Configura HTML básico de email con branding */
    public static function buildEmailHtml(string $title, string $bodyHtml, ?string $ctaLabel = null, ?string $ctaUrl = null, array $meta = []): string
    {
        $brand = htmlspecialchars((string)($meta['brand'] ?? 'CoinSphere'));
        $colorA = '#9945FF'; $colorB = '#14F195';
        $cta = '';
        if ($ctaLabel && $ctaUrl) {
            $cta = '<p style="margin:24px 0"><a href="'.htmlspecialchars($ctaUrl).'" style="background:linear-gradient(90deg,'.$colorA.','.$colorB.');color:#0B0E11;padding:12px 18px;border-radius:12px;text-decoration:none;font-weight:600;">'.htmlspecialchars($ctaLabel).'</a></p>';
        }
        return '<!doctype html><html><body style="background:#0B0E11;color:#E5E7EB;font-family:Inter,Arial,sans-serif;padding:24px">'
             . '<div style="max-width:640px;margin:0 auto;background:#111827;border:1px solid rgba(255,255,255,0.06);border-radius:16px;padding:24px">'
             . '<h1 style="margin:0 0 12px 0;font-size:20px">'.htmlspecialchars($title).'</h1>'
             . '<div style="font-size:14px;line-height:1.6">'.$bodyHtml.'</div>'
             . $cta
             . '<hr style="border:none;border-top:1px solid rgba(255,255,255,0.06);margin:24px 0">'
             . '<div style="font-size:12px;color:#9CA3AF">Este correo fue enviado por '.$brand.'. No respondas a este remitente.</div>'
             . '</div></body></html>';
    }

    /** Config del mailer desde config('mail.*') */
    public static function mailConfig(): array
    {
        $def = [
            'smtp' => true,
            'host' => 'smtp.hostinger.com', // ajusta según tu dominio
            'port' => 587,
            'username' => null,
            'password' => null,
            'encryption' => null, // STARTTLS por defecto
            'from' => null,
            'from_name' => 'CoinSphere',
        ];
        if (function_exists('config')) {
            $m = (array)config('mail');
            if ($m) { $def = array_merge($def, $m); }
        }
        return $def;
    }

    /** Verifica si conviene enviar email al usuario (tiene email y, si existe, setting ON) */
    public static function shouldEmailUser(int $userId): bool
    {
        try {
            $pdo = db();
            $st = $pdo->prepare("SELECT email FROM users WHERE id=? LIMIT 1");
            $st->execute([$userId]);
            $email = (string)($st->fetchColumn() ?: '');
            if (!$email) return false;
            // Si existe user_settings.email_notifications, respétalo
            $has = $pdo->query("SHOW TABLES LIKE 'user_settings'")->fetchColumn();
            if ($has) {
                $q = $pdo->prepare("SELECT email_notifications FROM user_settings WHERE user_id=? LIMIT 1");
                $q->execute([$userId]);
                $row = $q->fetch(PDO::FETCH_ASSOC);
                if ($row && isset($row['email_notifications']) && (int)$row['email_notifications'] === 0) return false;
            }
            return true;
        } catch (Throwable $e) { return false; }
    }

    /**
     * Atajo completo: crea notificación in-app y opcionalmente envía email.
     * $email: true → genera HTML simple con título/cuerpo; o pasa $emailHtml/$emailText personalizados.
     */
    public static function notify(int $userId, string $type, string $title, ?string $body = null, array $data = [], bool $email = false, ?string $emailSubject = null, ?string $emailHtml = null, ?string $emailText = null): array
    {
        $id = self::create($userId, $type, $title, $body, $data);
        $sent = null;
        if ($email && self::shouldEmailUser($userId)) {
            $to = self::getUserEmail($userId);
            if ($to) {
                $subj = $emailSubject ?: $title;
                $html = $emailHtml ?: self::buildEmailHtml($title, nl2br(htmlspecialchars($body ?? '')));
                $sent = self::queueEmail($to, $subj, $html, $emailText);
            }
        }
        return ['ok'=>true,'id'=>$id,'email'=>$sent];
    }

    /** Helpers de eventos frecuentes (puedes ampliar según el proyecto) */

    public static function postLiked(int $userId, int $postId, string $byUser): int
    { return self::create($userId, 'post.liked', 'Nuevo like en tu post', "@{$byUser} reaccionó a tu publicación", ['post_id'=>$postId, 'by'=>$byUser]); }

    public static function commentAdded(int $userId, int $postId, string $byUser): int
    { return self::create($userId, 'post.commented', 'Nuevo comentario', "@{$byUser} comentó tu post", ['post_id'=>$postId, 'by'=>$byUser]); }

    public static function dmReceived(int $userId, int $threadId, string $byUser): int
    { return self::create($userId, 'dm.received', 'Nuevo mensaje', "@{$byUser} te envió un mensaje", ['thread_id'=>$threadId, 'by'=>$byUser]); }

    public static function promotionApproved(int $userId, string $kind, int $refId, string $until): int
    { return self::create($userId, 'promo.approved', 'Promoción activada', ucfirst($kind)." #{$refId} promocionado hasta {$until}", ['kind'=>$kind, 'ref_id'=>$refId, 'until'=>$until]); }

    public static function promotionRejected(int $userId, string $kind, int $refId, string $reason): int
    { return self::create($userId, 'promo.rejected', 'Promoción rechazada', "Motivo: {$reason}", ['kind'=>$kind, 'ref_id'=>$refId, 'reason'=>$reason]); }

    public static function pollClosingSoon(int $userId, int $pollId, string $when): int
    { return self::create($userId, 'poll.closing', 'Encuesta por cerrar', "La encuesta #{$pollId} cierra {$when}", ['poll_id'=>$pollId, 'when'=>$when]); }

    public static function pollClosed(int $userId, int $pollId, ?string $winner): int
    { return self::create($userId, 'poll.closed', 'Encuesta cerrada', 'Resultado: '.($winner ?: 'pendiente'), ['poll_id'=>$pollId, 'winner'=>$winner]); }

    public static function membershipActivated(int $userId, string $plan, string $endsAt): int
    { return self::create($userId, 'membership.activated', 'Membresía activada', strtoupper($plan)." vigente hasta {$endsAt}", ['plan'=>$plan, 'ends_at'=>$endsAt]); }

    public static function membershipExpiring(int $userId, string $plan, string $endsAt): int
    { return self::create($userId, 'membership.expiring', 'Tu membresía está por expirar', strtoupper($plan)." expira el {$endsAt}", ['plan'=>$plan, 'ends_at'=>$endsAt]); }

    public static function strikeIssued(int $userId, string $reason): int
    { return self::create($userId, 'moderation.strike', 'Se aplicó un strike a tu cuenta', $reason, ['reason'=>$reason]); }

    public static function reportResolved(int $userId, string $targetType, int $targetId, string $resolution): int
    { return self::create($userId, 'moderation.report_resolved', 'Reporte resuelto', ucfirst($targetType)." #{$targetId}: {$resolution}", ['target_type'=>$targetType, 'target_id'=>$targetId, 'resolution'=>$resolution]); }

    public static function creatorApproved(int $userId): int
    { return self::create($userId, 'creator.approved', 'Fuiste aprobado como Creator', 'Ya puedes crear encuestas de predicción.'); }

    public static function creatorRejected(int $userId, string $reason): int
    { return self::create($userId, 'creator.rejected', 'Solicitud de Creator rechazada', $reason, ['reason'=>$reason]); }

    public static function adRewardReady(int $userId, string $period, int $impressions, float $kosSim): int
    { return self::create($userId, 'ads.reward_ready', 'Recompensa disponible', "Periodo {$period}: {$impressions} impresiones · ~{$kosSim} KOS (simulado)", ['period'=>$period,'impressions'=>$impressions,'kos_estimate'=>$kosSim]); }

    // ================= Utilidades internas =================

    protected static function getUserEmail(int $userId): ?string
    {
        try { $st = db()->prepare("SELECT email FROM users WHERE id=? LIMIT 1"); $st->execute([$userId]); $e = $st->fetchColumn(); return $e? (string)$e : null; } catch (Throwable $e) { return null; }
    }

    protected static function formatAddr(string $name, string $email): string
    {
        $name = trim(preg_replace('~[\r\n]+~',' ', $name));
        return sprintf('"%s" <%s>', addslashes($name), $email);
    }
}
