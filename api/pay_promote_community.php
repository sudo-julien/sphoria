<?php
declare(strict_types=1);

/**
 * /api/pay_promote_community.php — Mock de pago para promocionar una comunidad
 *
 * Requisitos previos (del core):
 * - require APP_PATH.'/core/bootstrap.php';
 * - require APP_PATH.'/core/auth.php';
 * - require APP_PATH.'/core/helpers.php';
 * - require APP_PATH.'/core/db.php';
 *
 * Asume helpers:
 * - auth_require(), current_user(), csrf_require_post(), toast($type,$msg)
 * - config($key, $default = null)
 * - db_row(), db_one(), db_run(), db_tx(callable)
 *
 * Tablas usadas:
 * - communities (id, owner_id, slug, is_promoted TINYINT, promoted_until DATETIME)
 * - community_admins (community_id, user_id, role ENUM('owner','moderator'))
 * - promotions (id, type, ref_id, user_id, started_at, ends_at, status)
 * - audit_logs (opcional)
 *
 * Comportamiento:
 * - Solo acepta POST (con CSRF).
 * - Valida que el usuario sea owner, moderador de la comunidad o admin.
 * - Calcula nueva ventana de promoción (suma horas a lo vigente si ya está activo).
 * - Marca communities.is_promoted = 1 y actualiza promoted_until.
 * - Inserta un registro en promotions (status = 'active').
 * - Redirige a /c/{slug} con un toast de éxito.
 */

// Bloquear métodos distintos de POST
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

$user    = current_user();
$isAdmin = (string)($user['role'] ?? '') === 'admin';

// Entradas
$communityId = (int)($_POST['community_id'] ?? 0);
$hours       = (int)($_POST['hours']        ?? 24);

if ($communityId <= 0) {
    toast('error', 'ID de comunidad inválido.');
    header('Location: /communities');
    exit;
}

// Límite de horas por config con fallback sensato (1–168)
$maxHours = (int)config('plans.promotions.community.max_hours', 168); // 7 días
$minHours = (int)config('plans.promotions.community.min_hours', 1);
$hours = max($minHours > 0 ? $minHours : 1, min($hours, $maxHours > 0 ? $maxHours : 168));

// Cargar comunidad
$community = db_row('SELECT id, owner_id, slug, is_promoted, promoted_until FROM communities WHERE id = ?', [$communityId]);
if (!$community) {
    toast('error', 'La comunidad no existe o fue eliminada.');
    header('Location: /communities');
    exit;
}

$slug = (string)($community['slug'] ?? '');
$redirect = $slug !== '' ? ('/c/' . $slug) : '/communities';

// Permisos: owner, moderador o admin
$canManage = $isAdmin || ((int)$community['owner_id'] === (int)$user['id']);
if (!$canManage) {
    // ¿Es moderador?
    $role = db_one('SELECT role FROM community_admins WHERE community_id = ? AND user_id = ? LIMIT 1', [
        $communityId, (int)$user['id']
    ]);
    if (is_string($role) && in_array($role, ['owner','moderator'], true)) {
        $canManage = true;
    }
}

if (!$canManage) {
    http_response_code(403);
    toast('error', 'No tienes permisos para promocionar esta comunidad.');
    header('Location: ' . $redirect);
    exit;
}

$nowUtc = new DateTimeImmutable('now', new DateTimeZone('UTC'));

// Si ya está promocionada y no ha expirado, extendemos desde promoted_until; si no, desde ahora
$baseUntil = null;
if (!empty($community['promoted_until'])) {
    $ts = strtotime((string)$community['promoted_until']);
    if ($ts !== false && $ts > $nowUtc->getTimestamp()) {
        $baseUntil = (new DateTimeImmutable('@' . $ts))->setTimezone(new DateTimeZone('UTC'));
    }
}
if (!$baseUntil) {
    $baseUntil = $nowUtc;
}

$newEndsAt = $baseUntil->modify('+' . $hours . ' hours');

// Estimación de costo simulado para el toast
$currency = (string)config('plans.SIM_CURRENCY', 'KOS');
$pph      = (float)config('plans.promotions.community.price_per_hour', 2.00); // precio por hora simulado
$estimated = round($pph * $hours, 2);

try {
    db_tx(function () use ($communityId, $user, $nowUtc, $newEndsAt) {
        // Activar bandera en communities
        db_run('UPDATE communities SET is_promoted = 1, promoted_until = ? WHERE id = ?', [
            $newEndsAt->format('Y-m-d H:i:s'),
            $communityId,
        ]);

        // Registrar en promotions
        db_run('INSERT INTO promotions (type, ref_id, user_id, started_at, ends_at, status) VALUES (?,?,?,?,?,?)', [
            'community',
            $communityId,
            (int)$user['id'],
            (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s'),
            $newEndsAt->format('Y-m-d H:i:s'),
            'active',
        ]);

        // (Opcional) auditoría
        @db_run('INSERT INTO audit_logs (action, actor_id, payload_json, created_at) VALUES (?,?,?,?)', [
            'promote_community',
            (int)$user['id'],
            json_encode([
                'community_id' => $communityId,
                'hours'        => $hours,
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            $nowUtc->format('Y-m-d H:i:s'),
        ]);
    });
} catch (Throwable $e) {
    error_log('[pay_promote_community] ' . $e->getMessage());
    toast('error', 'No se pudo promocionar la comunidad. Inténtalo de nuevo.');
    header('Location: ' . $redirect);
    exit;
}

// Éxito
toast('success', '¡Comunidad promocionada por ' . $hours . 'h! (simulado ' . number_format($estimated, 2) . ' ' . $currency . ').');
header('Location: ' . $redirect);
exit;
