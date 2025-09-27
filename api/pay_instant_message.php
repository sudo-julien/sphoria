<?php
declare(strict_types=1);

/**
 * /api/pay_instant_message.php — Mock de pago para enviar MENSAJE INSTANTÁNEO (salta cooldown)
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
 * - users (id, username, last_msg_at)
 * - messages_threads (id, user_a, user_b, last_msg_at)
 * - messages (id, thread_id, sender_id, body, is_instant, created_at)
 * - audit_logs (opcional)
 *
 * Comportamiento:
 * - Solo acepta POST + CSRF.
 * - Entrada: thread_id O bien (to_user_id | to_username) para crear/reutilizar hilo.
 * - Valida pertenencia al hilo o existencia del destinatario.
 * - Inserta mensaje con is_instant=1 y actualiza last_msg_at del hilo.
 * - Redirige a /messages/{threadId} con toast y costo simulado.
 */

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
$threadId   = (int)($_POST['thread_id'] ?? 0);
$toUserId   = (int)($_POST['to_user_id'] ?? 0);
$toUsername = trim((string)($_POST['to_username'] ?? ''));
$body       = trim((string)($_POST['body'] ?? ''));

// Longitud del mensaje (configurable)
$maxLen = (int)config('plans.messages.max_length', 2000);
if ($body === '' || mb_strlen($body) > $maxLen) {
    toast('error', 'Mensaje vacío o demasiado largo. Máximo ' . $maxLen . ' caracteres.');
    header('Location: /messages');
    exit;
}

// Limpieza básica (se asume escape en la vista al renderizar)
$body = preg_replace("/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u", '', $body) ?? $body;

$nowUtc = new DateTimeImmutable('now', new DateTimeZone('UTC'));

// Resolver hilo/destino
$otherUserId = 0;

if ($threadId > 0) {
    $thread = db_row('SELECT id, user_a, user_b FROM messages_threads WHERE id = ?', [$threadId]);
    if (!$thread) {
        toast('error', 'El hilo no existe.');
        header('Location: /messages');
        exit;
    }
    if ((int)$thread['user_a'] !== $userId && (int)$thread['user_b'] !== $userId) {
        http_response_code(403);
        toast('error', 'No perteneces a este hilo.');
        header('Location: /messages');
        exit;
    }
    $otherUserId = (int)$thread['user_a'] === $userId ? (int)$thread['user_b'] : (int)$thread['user_a'];
} else {
    // Crear o reutilizar hilo en base a destinatario
    if ($toUserId <= 0 && $toUsername !== '') {
        $toUser = db_row('SELECT id FROM users WHERE username = ? LIMIT 1', [$toUsername]);
        if ($toUser) {
            $toUserId = (int)$toUser['id'];
        }
    }
    if ($toUserId <= 0) {
        toast('error', 'Debes indicar un destinatario válido.');
        header('Location: /messages');
        exit;
    }
    if ($toUserId === $userId) {
        toast('error', 'No puedes enviarte mensajes a ti mismo.');
        header('Location: /messages');
        exit;
    }

    // ¿Existe un hilo entre ambos?
    $threadId = (int)db_one('SELECT id FROM messages_threads WHERE (user_a = ? AND user_b = ?) OR (user_a = ? AND user_b = ?) LIMIT 1', [
        $userId, $toUserId, $toUserId, $userId
    ]);

    if ($threadId <= 0) {
        // Crear hilo
        db_run('INSERT INTO messages_threads (user_a, user_b, last_msg_at) VALUES (?,?,?)', [
            $userId, $toUserId, $nowUtc->format('Y-m-d H:i:s')
        ]);
        $threadId = (int)db_one('SELECT id FROM messages_threads WHERE (user_a = ? AND user_b = ?) OR (user_a = ? AND user_b = ?) ORDER BY id DESC LIMIT 1', [
            $userId, $toUserId, $toUserId, $userId
        ]);
    }
    $otherUserId = $toUserId;
}

// Coste simulado
$currency = (string)config('plans.SIM_CURRENCY', 'KOS');
$price    = (float)config('plans.messages.instant_price', 10.00);

try {
    db_tx(function () use ($threadId, $userId, $body, $nowUtc) {
        // Insertar mensaje instantáneo
        db_run('INSERT INTO messages (thread_id, sender_id, body, is_instant, created_at) VALUES (?,?,?,?,?)', [
            $threadId,
            $userId,
            $body,
            1,
            $nowUtc->format('Y-m-d H:i:s'),
        ]);

        // Actualizar last_msg_at del hilo
        db_run('UPDATE messages_threads SET last_msg_at = ? WHERE id = ?', [
            $nowUtc->format('Y-m-d H:i:s'),
            $threadId,
        ]);

        // Marcar actividad del usuario (opcional para métricas/UI)
        @db_run('UPDATE users SET last_msg_at = ? WHERE id = ?', [
            $nowUtc->format('Y-m-d H:i:s'),
            $userId,
        ]);
    });

    // Auditoría opcional
    @db_run('INSERT INTO audit_logs (action, actor_id, payload_json, created_at) VALUES (?,?,?,?)', [
        'instant_message',
        $userId,
        json_encode([
            'thread_id' => $threadId,
            'length'    => mb_strlen($body),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        $nowUtc->format('Y-m-d H:i:s'),
    ]);
} catch (Throwable $e) {
    error_log('[pay_instant_message] ' . $e->getMessage());
    toast('error', 'No se pudo enviar el mensaje instantáneo. Inténtalo de nuevo.');
    header('Location: /messages' . ($threadId > 0 ? '/' . $threadId : ''));
    exit;
}

// Redirección y toast
toast('success', 'Mensaje enviado al instante (simulado ' . number_format($price, 2) . ' ' . $currency . ').');
header('Location: /messages/' . $threadId);
exit;
