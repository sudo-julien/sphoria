<?php
declare(strict_types=1);

/**
 * /api/pay_promote_post.php — Mock de pago para promocionar un post
 *
 * Requisitos previos (del core):
 * - require APP_PATH.'/core/bootstrap.php';
 * - require APP_PATH+'/core/auth.php';
 * - require APP_PATH+'/core/helpers.php';
 * - require APP_PATH+'/core/db.php';
 *
 * Asume helpers:
 * - auth_require(), current_user(), csrf_require_post(), toast($type,$msg)
 * - config($key, $default = null)
 * - db_row(), db_run(), db_tx(callable)
 *
 * Tablas usadas:
 * - posts (id, user_id, is_promoted TINYINT, promoted_until DATETIME)
 * - promotions (id, type, ref_id, user_id, started_at, ends_at, status)
 * - audit_logs (opcional)
 *
 * Comportamiento:
 * - Solo acepta POST (con CSRF).
 * - Valida que el usuario sea dueño del post o admin.
 * - Calcula nueva ventana de promoción (suma horas a lo vigente si ya está activo).
 * - Marca posts.is_promoted = 1 y actualiza promoted_until.
 * - Inserta un registro en promotions (status = 'active').
 * - Redirige al detalle del post con un toast de éxito.
 */

// Bloquear métodos distintos de POST (defensa adicional)
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo 'Method Not Allowed';
    exit;
}

require_once __DIR__ . '/../app/core/bootstrap.php';
require_once APP_PATH . '/core/auth.php';
require_once APP_PATH . '/core/helpers.php';
require_once APP_PATH . '/core/db.php';

auth_require();
csrf_require_post();

$user = current_user();
$isAdmin = (string)($user['role'] ?? '') === 'admin';

// Entradas
$postId = (int)($_POST['post_id'] ?? 0);
$hours  = (int)($_POST['hours']   ?? 24);

if ($postId <= 0) {
    toast('error', 'ID de post inválido.');
    header('Location: /posts');
    exit;
}

// Límite de horas por config con fallback sensato (1–72)
$maxHours = (int)config('plans.promotions.post.max_hours', 72);
$minHours = (int)config('plans.promotions.post.min_hours', 1);
$hours = max($minHours > 0 ? $minHours : 1, min($hours, $maxHours > 0 ? $maxHours : 72));

// Cargar post
$post = db_row('SELECT id, user_id, is_promoted, promoted_until FROM posts WHERE id = ?', [$postId]);
if (!$post) {
    toast('error', 'El post no existe o fue eliminado.');
    header('Location: /posts');
    exit;
}

// Permisos: dueño del post o admin
if ((int)$post['user_id'] !== (int)$user['id'] && !$isAdmin) {
    http_response_code(403);
    toast('error', 'No puedes promocionar este post.');
    header('Location: /posts/' . $postId);
    exit;
}

$nowUtc = new DateTimeImmutable('now', new DateTimeZone('UTC'));

// Si ya está promocionado y no ha expirado, extendemos desde promoted_until; si no, desde ahora
$baseUntil = null;
if (!empty($post['promoted_until'])) {
    $ts = strtotime((string)$post['promoted_until']);
    if ($ts !== false && $ts > $nowUtc->getTimestamp()) {
        $baseUntil = (new DateTimeImmutable('@' . $ts))->setTimezone(new DateTimeZone('UTC'));
    }
}
if (!$baseUntil) {
    $baseUntil = $nowUtc;
}

$newEndsAt = $baseUntil->modify('+' . $hours . ' hours');

// Estimación de costo simulado para copy del toast
$currency = (string)config('plans.SIM_CURRENCY', 'KOS');
$pph = (float)config('plans.promotions.post.price_per_hour', 1.00); // precio por hora simulado
$estimated = round($pph * $hours, 2);

// Transacción DB
try {
    db_tx(function () use ($postId, $user, $nowUtc, $newEndsAt) {
        // Activar bandera en posts
        db_run('UPDATE posts SET is_promoted = 1, promoted_until = ? WHERE id = ?', [
            $newEndsAt->format('Y-m-d H:i:s'),
            $postId,
        ]);

        // Registrar en promotions
        db_run('INSERT INTO promotions (type, ref_id, user_id, started_at, ends_at, status) VALUES (?,?,?,?,?,?)', [
            'post',
            $postId,
            (int)$user['id'],
            (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s'),
            $newEndsAt->format('Y-m-d H:i:s'),
            'active',
        ]);

        // (Opcional) auditoría
        @db_run('INSERT INTO audit_logs (action, actor_id, payload_json, created_at) VALUES (?,?,?,?)', [
            'promote_post',
            (int)$user['id'],
            json_encode([
                'post_id' => $postId,
                'hours'   => $hours,
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            $nowUtc->format('Y-m-d H:i:s'),
        ]);
    });
} catch (Throwable $e) {
    // Registro básico y fallback de error
    error_log('[pay_promote_post] ' . $e->getMessage());
    toast('error', 'No se pudo promocionar el post. Inténtalo de nuevo.');
    header('Location: /posts/' . $postId);
    exit;
}

// Éxito
toast('success', '¡Post promocionado por ' . $hours . 'h! (simulado ' . number_format($estimated, 2) . ' ' . $currency . ').');
header('Location: /posts/' . $postId);
exit;
