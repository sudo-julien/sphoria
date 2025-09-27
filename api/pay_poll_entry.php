<?php
declare(strict_types=1);

/**
 * /api/pay_poll_entry.php — Mock de pago para registrar ENTRADA a encuesta (A/B)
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
 * - polls (id, creator_id, question, opt_a, opt_b, type, entry_cost, entry_window_ends_at, result_due_at, winner, status)
 * - poll_entries (id, poll_id, user_id, choice, paid, created_at)
 * - audit_logs (opcional)
 *
 * Comportamiento:
 * - Solo acepta POST + CSRF y usuario autenticado.
 * - Entrada: poll_id, choice ('A'|'B').
 * - Valida: encuesta existe, está OPEN y dentro de la ventana de entrada.
 * - Evita entradas duplicadas por usuario.
 * - Inserta poll_entries (paid=1 si type='paid', 0 si 'free').
 * - Redirige a /polls/{id} con toast de éxito (muestra costo simulado si es paid).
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
$userId = (int)$user['id'];

// -------- Entradas --------
$pollId = (int)($_POST['poll_id'] ?? 0);
$choice = strtoupper(trim((string)($_POST['choice'] ?? '')));

if ($pollId <= 0 || !in_array($choice, ['A','B'], true)) {
    toast('error', 'Datos inválidos (poll_id/choice).');
    header('Location: /polls');
    exit;
}

// -------- Cargar encuesta --------
$poll = db_row('SELECT id, question, type, entry_cost, entry_window_ends_at, result_due_at, winner, status FROM polls WHERE id = ?', [$pollId]);
if (!$poll) {
    toast('error', 'La encuesta no existe o fue eliminada.');
    header('Location: /polls');
    exit;
}

$nowUtc = new DateTimeImmutable('now', new DateTimeZone('UTC'));

// Estado debe ser OPEN
if (strtolower((string)$poll['status']) !== 'open') {
    toast('error', 'La encuesta no está abierta.');
    header('Location: /polls/' . $pollId);
    exit;
}

// Ventana de entrada (si aplica)
$entryEnds = null;
if (!empty($poll['entry_window_ends_at'])) {
    $ts = strtotime((string)$poll['entry_window_ends_at']);
    if ($ts !== false) {
        $entryEnds = (new DateTimeImmutable('@' . $ts))->setTimezone(new DateTimeZone('UTC'));
    }
}
if ($entryEnds && $nowUtc > $entryEnds) {
    toast('error', 'La ventana de entrada ya cerró.');
    header('Location: /polls/' . $pollId);
    exit;
}

// Evitar doble entrada del mismo usuario
$already = (int)db_one('SELECT COUNT(1) FROM poll_entries WHERE poll_id = ? AND user_id = ?', [$pollId, $userId]);
if ($already > 0) {
    toast('warning', 'Ya tienes una entrada registrada en esta encuesta.');
    header('Location: /polls/' . $pollId);
    exit;
}

$isPaid = strtolower((string)$poll['type']) === 'paid';
$currency = (string)config('plans.SIM_CURRENCY', 'KOS');
$entryCost = (float)($poll['entry_cost'] ?? 0.0);

try {
    db_tx(function () use ($pollId, $userId, $choice, $isPaid, $nowUtc) {
        db_run('INSERT INTO poll_entries (poll_id, user_id, choice, paid, created_at) VALUES (?,?,?,?,?)', [
            $pollId,
            $userId,
            $choice,
            $isPaid ? 1 : 0,
            $nowUtc->format('Y-m-d H:i:s'),
        ]);

        // (Opcional) auditoría
        @db_run('INSERT INTO audit_logs (action, actor_id, payload_json, created_at) VALUES (?,?,?,?)', [
            'poll_entry',
            $userId,
            json_encode([
                'poll_id' => $pollId,
                'choice'  => $choice,
                'paid'    => $isPaid,
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            $nowUtc->format('Y-m-d H:i:s'),
        ]);
    });
} catch (Throwable $e) {
    error_log('[pay_poll_entry] ' . $e->getMessage());
    toast('error', 'No se pudo registrar tu voto. Inténtalo de nuevo.');
    header('Location: /polls/' . $pollId);
    exit;
}

// Toast de éxito
if ($isPaid) {
    $costFmt = number_format($entryCost, 2);
    toast('success', 'Entrada registrada por la opción ' . $choice . ' (simulado ' . $costFmt . ' ' . $currency . ').');
} else {
    toast('success', 'Entrada registrada por la opción ' . $choice . '.');
}

header('Location: /polls/' . $pollId);
exit;
