<?php
declare(strict_types=1);

/**
 * /api/pay_membership.php — Mock de pago para activar/renovar Membership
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
 * - users (id, membership)
 * - memberships_orders (id, user_id, plan, started_at, ends_at, paid)
 * - audit_logs (opcional)
 *
 * Comportamiento:
 * - Solo acepta POST (con CSRF) y usuario autenticado.
 * - Valida plan (gold/diamond/platinum) y meses (1..max).
 * - Si ya hay membership activo del MISMO plan, extiende desde su ends_at; si el plan es distinto, cambia desde ahora.
 * - Inserta pedido en memberships_orders (paid=1 simulado) y actualiza users.membership.
 * - Redirige a /memberships con toast de éxito mostrando costo simulado.
 */

// Método permitido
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

// -------- Entradas --------
$planRaw = strtolower(trim((string)($_POST['plan'] ?? '')));
$months  = (int)($_POST['months'] ?? 1);

$validPlans = ['gold','diamond','platinum'];
if (!in_array($planRaw, $validPlans, true)) {
    toast('error', 'Plan inválido.');
    header('Location: /memberships');
    exit;
}

$maxMonths = (int)config('plans.memberships.max_months_per_order', 12);
$months = max(1, min($months, $maxMonths > 0 ? $maxMonths : 12));

// -------- Precios (simulados) --------
$currency = (string)config('plans.SIM_CURRENCY', 'KOS');
$priceMap = [
    'gold'     => (float)config('plans.memberships.gold.price_per_month', 5.00),
    'diamond'  => (float)config('plans.memberships.diamond.price_per_month', 12.00),
    'platinum' => (float)config('plans.memberships.platinum.price_per_month', 20.00),
];
$pricePerMonth = $priceMap[$planRaw] ?? 0.0;
$estimated = round($pricePerMonth * $months, 2);

$nowUtc = new DateTimeImmutable('now', new DateTimeZone('UTC'));

// Buscar membership ACTIVO más reciente (cualquier plan)
$active = db_row('SELECT plan, started_at, ends_at FROM memberships_orders WHERE user_id = ? AND ends_at > ? ORDER BY ends_at DESC LIMIT 1', [
    (int)$user['id'], $nowUtc->format('Y-m-d H:i:s')
]);

$baseStart = $nowUtc; // por defecto inicia ahora
if ($active && is_string($active['ends_at'])) {
    // Si es el mismo plan, extendemos desde el final vigente
    if (strtolower((string)$active['plan']) === $planRaw) {
        $ts = strtotime($active['ends_at']);
        if ($ts && $ts > $nowUtc->getTimestamp()) {
            $baseStart = (new DateTimeImmutable('@' . $ts))->setTimezone(new DateTimeZone('UTC'));
        }
    }
}

$startAt = $baseStart;
$endsAt  = $startAt->modify('+' . $months . ' months');

try {
    db_tx(function () use ($user, $planRaw, $startAt, $endsAt) {
        // Insertar order
        db_run('INSERT INTO memberships_orders (user_id, plan, started_at, ends_at, paid) VALUES (?,?,?,?,?)', [
            (int)$user['id'],
            $planRaw,
            $startAt->format('Y-m-d H:i:s'),
            $endsAt->format('Y-m-d H:i:s'),
            1, // simulado pagado
        ]);

        // Actualizar membership actual del usuario (para UI)
        db_run('UPDATE users SET membership = ? WHERE id = ?', [
            $planRaw, (int)$user['id']
        ]);

        // Auditoría opcional
        @db_run('INSERT INTO audit_logs (action, actor_id, payload_json, created_at) VALUES (?,?,?,?)', [
            'purchase_membership',
            (int)$user['id'],
            json_encode([
                'plan'   => $planRaw,
                'start'  => $startAt->format('c'),
                'end'    => $endsAt->format('c'),
                'months' => (int)($_POST['months'] ?? 1),
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s'),
        ]);
    });
} catch (Throwable $e) {
    error_log('[pay_membership] ' . $e->getMessage());
    toast('error', 'No se pudo activar el membership. Inténtalo de nuevo.');
    header('Location: /memberships');
    exit;
}

// Redirección y toast
$planName = ucfirst($planRaw);
$priceFmt = number_format($estimated, 2);
toast('success', '¡' . $planName . ' activado por ' . $months . ' mes(es)! (simulado ' . $priceFmt . ' ' . $currency . ').');
header('Location: /memberships');
exit;
