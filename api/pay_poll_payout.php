<?php
declare(strict_types=1);

/**
 * /api/pay_poll_payout.php — Mock: liquidar pagos de una ENCUESTA (distribuye pozo a ganadores)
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
 * - polls (id, creator_id, type, entry_cost, winner, status)
 * - poll_entries (poll_id, user_id, choice, paid)
 * - poll_payouts (id, poll_id, user_id, amount_simulated, paid_at)
 * - audit_logs (opcional)
 *
 * Regla de reparto (simulada, configurable):
 * - Tomamos el pozo de PERDEDORES: losers_count * entry_cost.
 * - Aplicamos comisión opcional (fee_percent).
 * - Por cada entrada ganadora se reparte IGUAL: share = losers_pot_after_fee / winners_count.
 * - Si include_stake = true, cada ganador recibe además su stake (entry_cost).
 * - Casos borde: sin perdedores => solo se devuelve stake (si include_stake=true). Sin ganadores => no se genera payout.
 *

 * Permisos:
 * - Admin o el creador de la encuesta.
 */

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo 'Method Not Allowed';
    exit;
}

require_once __DIR__ . '/../app/core/bootstrap.php';
require_once APP_PATH . '/core/helpers.php';
require_once APP_PATH . '/core/db.php';
require_once APP_PATH . '/core/auth.php';

auth_require();
csrf_require_post();

$user = current_user();
$isAdmin = (string)($user['role'] ?? '') === 'admin';

$pollId = (int)($_POST['poll_id'] ?? 0);
if ($pollId <= 0) {
    toast('error', 'ID de encuesta inválido.');
    header('Location: /polls');
    exit;
}

$poll = db_row('SELECT id, creator_id, type, entry_cost, winner, status FROM polls WHERE id = ?', [$pollId]);
if (!$poll) {
    toast('error', 'La encuesta no existe.');
    header('Location: /polls');
    exit;
}

// Permisos
if (!$isAdmin && (int)$poll['creator_id'] !== (int)$user['id']) {
    http_response_code(403);
    toast('error', 'No tienes permisos para liquidar esta encuesta.');
    header('Location: /polls/' . $pollId);
    exit;
}

// Validaciones de estado
if (strtolower((string)$poll['type']) !== 'paid') {
    toast('warning', 'La encuesta es FREE, no hay pagos que liquidar.');
    header('Location: /polls/' . $pollId);
    exit;
}

$winner = strtoupper((string)$poll['winner']);
if (!in_array($winner, ['A','B'], true)) {
    toast('error', 'La encuesta no tiene ganador definido.');
    header('Location: /polls/' . $pollId);
    exit;
}

if (strtolower((string)$poll['status']) !== 'closed') {
    // Permitimos liquidar si ya hay winner, pero recomendamos cerrar antes
    toast('warning', 'Advertencia: la encuesta no está cerrada, pero tiene ganador. Procediendo con la liquidación simulada.');
}

$entryCost = (float)($poll['entry_cost'] ?? 0.0);
$currency  = (string)config('plans.SIM_CURRENCY', 'KOS');
$includeStake = (bool)config('plans.polls.include_stake_in_payout', true);
$feePercent   = (float)config('plans.polls.fee_percent', 0.0); // 0..100
$feePercent   = max(0.0, min($feePercent, 100.0));

$nowUtc = new DateTimeImmutable('now', new DateTimeZone('UTC'));

// Contar ganadores y perdedores (solo entradas pagadas)
$winnersCount = (int)db_one('SELECT COUNT(1) FROM poll_entries WHERE poll_id = ? AND choice = ? AND paid = 1', [$pollId, $winner]);
$loserChoice  = $winner === 'A' ? 'B' : 'A';
$losersCount  = (int)db_one('SELECT COUNT(1) FROM poll_entries WHERE poll_id = ? AND choice = ? AND paid = 1', [$pollId, $loserChoice]);

if ($winnersCount <= 0) {
    toast('warning', 'No hay entradas ganadoras registradas; no se generaron pagos.');
    header('Location: /polls/' . $pollId);
    exit;
}

$losersPot = $losersCount * $entryCost;
$losersPotAfterFee = $losersPot * (1.0 - ($feePercent / 100.0));
$share = $winnersCount > 0 ? ($losersPotAfterFee / $winnersCount) : 0.0;
$perWinner = ($includeStake ? $entryCost : 0.0) + $share;

// Redondeos (almacenamos con 6 decimales para mayor precisión, UI muestra 2)
$amountStore = round($perWinner, 6);
$amountUI    = number_format($perWinner, 2);

try {
    db_tx(function () use ($pollId, $winner, $amountStore, $nowUtc) {
        // Insertar payouts inexistentes para ganadores
        db_run(
            'INSERT INTO poll_payouts (poll_id, user_id, amount_simulated, paid_at)\n' .
            'SELECT e.poll_id, e.user_id, ?, ? FROM poll_entries e\n' .
            'LEFT JOIN poll_payouts p ON p.poll_id = e.poll_id AND p.user_id = e.user_id\n' .
            'WHERE e.poll_id = ? AND e.choice = ? AND e.paid = 1 AND p.id IS NULL',
            [
                $amountStore,
                $nowUtc->format('Y-m-d H:i:s'),
                $pollId,
                $winner,
            ]
        );

        // Asegurar que todos los ganadores (incluidos ya existentes) queden con el monto actualizado y marcados como pagados
        db_run(
            'UPDATE poll_payouts p\n' .
            'JOIN poll_entries e ON e.poll_id = p.poll_id AND e.user_id = p.user_id\n' .
            'SET p.amount_simulated = ?, p.paid_at = ?\n' .
            'WHERE p.poll_id = ? AND e.choice = ? AND e.paid = 1',
            [
                $amountStore,
                $nowUtc->format('Y-m-d H:i:s'),
                $pollId,
                $winner,
            ]
        );

        // (Opcional) auditoría
        @db_run('INSERT INTO audit_logs (action, actor_id, payload_json, created_at) VALUES (?,?,?,?)', [
            'poll_liquidation',
            (int)($user['id'] ?? 0), // Usuario autenticado
            json_encode([
                'poll_id'        => $pollId,
                'winner'         => $winner,
                'per_winner'     => $amountStore,
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            $nowUtc->format('Y-m-d H:i:s'),
        ]);
    });
} catch (Throwable $e) {
    error_log('[pay_poll_payout] ' . $e->getMessage());
    toast('error', 'No se pudo liquidar la encuesta. Inténtalo de nuevo.');
    header('Location: /polls/' . $pollId);
    exit;
}

$summary = sprintf('Liquidados %d ganador(es). Pago por ganador: %s %s%s',
    $winnersCount,
    $amountUI,
    $currency,
    $feePercent > 0 ? (' (fee ' . rtrim(rtrim(number_format($feePercent, 2, '.', ''), '0'), '.') . '%)') : ''
);

toast('success', $summary);
header('Location: /polls/' . $pollId);
exit;
