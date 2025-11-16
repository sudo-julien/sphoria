<?php
declare(strict_types=1);

namespace App\Controllers;

class MessageController
{
    /**
     * GET /messages
     * Inbox: lista de hilos donde participa el usuario (paginado, filtro ?q=username).
     */
    public function index()
    {
        auth_require();
        [$page, $per, $offset, $limit] = paginate(20);

        $meId = auth_user_id();
        $params = [$meId, $meId, $meId, $limit, $offset]; // IF + WHERE + LIMIT/OFFSET

        $whereQ = '';
        if (!empty($_GET['q'])) {
            // Filtro por username del otro participante
            $q = '%' . trim((string)$_GET['q']) . '%';
            $whereQ = ' AND (
                (t.user_a = ? AND (SELECT username FROM users WHERE id = t.user_b) LIKE ?)
                OR
                (t.user_b = ? AND (SELECT username FROM users WHERE id = t.user_a) LIKE ?)
            )';
            $params = [$meId, $meId, $meId, $meId, $q, $meId, $q, $limit, $offset]; // IF + WHERE + filtro + LIMIT/OFFSET
        }

        $rows = db_all(
            "SELECT
                t.id,
                t.user_a, t.user_b, t.last_msg_at,
                -- identifica al 'otro' usuario
                IF(t.user_a = ?, t.user_b, t.user_a) AS other_id,
                -- último mensaje (subselect para snippet)
                (SELECT m.body FROM messages m WHERE m.thread_id = t.id ORDER BY m.created_at DESC LIMIT 1) AS last_body,
                (SELECT m.created_at FROM messages m WHERE m.thread_id = t.id ORDER BY m.created_at DESC LIMIT 1) AS last_created_at
             FROM messages_threads t
             WHERE (t.user_a = ? OR t.user_b = ?)
             $whereQ
             ORDER BY t.last_msg_at DESC
             LIMIT ? OFFSET ?",
            $params
        );

        // Carga datos del otro usuario (optimizado para evitar N+1)
        if (!empty($rows)) {
            $otherIds = array_unique(array_column($rows, 'other_id'));
            $others = db_all('SELECT id, username, avatar, verified, membership FROM users WHERE id IN (' . 
                            implode(',', array_fill(0, count($otherIds), '?')) . ')', $otherIds);
            $othersById = array_column($others, null, 'id');
            
            foreach ($rows as &$r) {
                $r['other'] = $othersById[(int)$r['other_id']] ?? null;
            }
        }

        return view('messages/inbox.php', [
            'title' => 'Mensajes',
            'threads' => $rows,
            'page' => $page,
            'per'  => $per,
            'q'    => $_GET['q'] ?? '',
        ]);
    }

    /**
     * GET /messages/{threadId}
     * Muestra un hilo con el otro usuario + mensajes (paginado).
     */
    public function thread(int $threadId)
    {
        auth_require();
        $meId = auth_user_id();

        $t = db_row('SELECT id, user_a, user_b, last_msg_at FROM messages_threads WHERE id = ?', [$threadId]);
        if (!$t || !$this->isParticipant($t, $meId)) abort(404);

        $otherId = ((int)$t['user_a'] === $meId) ? (int)$t['user_b'] : (int)$t['user_a'];
        $other = db_row('SELECT id, username, avatar, verified, membership FROM users WHERE id=?', [$otherId]);

        [$page, $per, $offset, $limit] = paginate(40);
        $msgs = db_all(
            'SELECT id, sender_id, body, is_instant, created_at
               FROM messages
              WHERE thread_id = ?
              ORDER BY created_at ASC
              LIMIT ? OFFSET ?',
            [$t['id'], $limit, $offset]
        );

        return view('messages/thread.php', [
            'title'  => 'Chat con @' . ($other['username'] ?? 'usuario'),
            'thread' => $t,
            'other'  => $other,
            'messages' => $msgs,
            'page' => $page,
            'per'  => $per,
        ]);
    }

    /**
     * POST /messages/start
     * Abre (o crea) un hilo contra un username y redirige al hilo.
     */
    public function startOrOpen()
    {
        auth_require();
        csrf_require_post();

        $username = trim($_POST['username'] ?? '');
        if (!preg_match('/^[a-z0-9._]{3,20}$/i', $username)) {
            flash('error', 'Username inválido.');
            return redirect('/messages');
        }

        $target = db_row('SELECT id FROM users WHERE username = ?', [$username]);
        if (!$target) {
            flash('error', 'El usuario no existe.');
            return redirect('/messages');
        }

        $meId = auth_user_id();
        if ($target['id'] === $meId) {
            flash('error', 'No puedes iniciar un hilo contigo mismo.');
            return redirect('/messages');
        }

        $threadId = $this->getOrCreateThread($meId, $target['id']);
        return redirect('/messages/' . $threadId);
    }

    /**
     * GET /messages/with/{username}
     * Versión GET para abrir/crear por URL (útil para enlaces directos).
     */
    public function with(string $username)
    {
        auth_require();
        $username = trim($username);

        $target = db_row('SELECT id FROM users WHERE username = ?', [$username]);
        if (!$target) abort(404, 'Usuario no encontrado');

        $meId = auth_user_id();
        if ($target['id'] === $meId) {
            flash('error', 'No puedes iniciar un hilo contigo mismo.');
            return redirect('/messages');
        }

        $threadId = $this->getOrCreateThread($meId, $target['id']);
        return redirect('/messages/' . $threadId);
    }

    /**
     * POST /messages/{threadId}/send
     * Envía un mensaje (respeta cooldown por plan). Si 'instant=1', guarda el payload
     * en sesión y redirige al endpoint mock /api/pay_instant_message.php
     * (el mock insertará el mensaje con is_instant=1 y saltará cooldown).
     */
    public function send(int $threadId)
    {
        auth_require();
        csrf_require_post();

        $t = db_row('SELECT id, user_a, user_b FROM messages_threads WHERE id = ?', [$threadId]);
        if (!$t || !$this->isParticipant($t, auth_user_id())) abort(404);

        $body = trim($_POST['body'] ?? '');
        $instant = isset($_POST['instant']) && (int)$_POST['instant'] === 1;

        // Validaciones básicas
        if ($body === '' || mb_strlen($body) < 1) {
            return $this->jsonOrBack(['ok' => false, 'error' => 'Escribe un mensaje.']);
        }
        if (mb_strlen($body) > 2000) {
            return $this->jsonOrBack(['ok' => false, 'error' => 'El mensaje no puede exceder 2000 caracteres.']);
        }

        if ($instant) {
            // Guarda payload y redirige al mock
            $_SESSION['pending_instant_message'] = [
                'thread_id' => $t['id'],
                'body'      => $body,
            ];
            return redirect('/api/pay_instant_message.php');
        }

        // Envío normal con cooldown por plan
        $me = current_user();
        $remaining = $this->msgCooldownRemaining($me);
        if ($remaining > 0) {
            return $this->jsonOrBack([
                'ok' => false,
                'error' => "Debes esperar {$remaining} min antes de enviar otro mensaje (tu plan: " . ucfirst((string)$me['membership'] ?? 'Free') . ").",
            ]);
        }

        // Persistencia
        db_tx(function () use ($t, $me, $body) {
            db_exec(
                'INSERT INTO messages (thread_id, sender_id, body, is_instant, created_at) VALUES (?,?,?,?,NOW())',
                [$t['id'], $me['id'], $body, 0]
            );
            db_exec('UPDATE messages_threads SET last_msg_at = NOW() WHERE id = ?', [$t['id']]);
            db_exec('UPDATE users SET last_msg_at = NOW() WHERE id = ?', [$me['id']]);
        });

        return $this->jsonOrBack(['ok' => true, 'sent' => true]);
    }

    /* ============================== Helpers ============================== */

    /** true si $meId es user_a o user_b del hilo */
    private function isParticipant(array $thread, int $meId): bool
    {
        return (int)$thread['user_a'] === $meId || (int)$thread['user_b'] === $meId;
    }

    /**
     * Obtiene o crea el hilo entre dos usuarios, asegurando orden consistente (menor→mayor).
     */
    private function getOrCreateThread(int $a, int $b): int
    {
        $u1 = min($a, $b);
        $u2 = max($a, $b);

        $id = db_one('SELECT id FROM messages_threads WHERE user_a=? AND user_b=?', [$u1, $u2]);
        if ($id) return (int)$id;

        db_exec('INSERT INTO messages_threads (user_a, user_b, last_msg_at) VALUES (?,?, NOW())', [$u1, $u2]);
        return (int)db_one('SELECT LAST_INSERT_ID()');
    }

    /**
     * Devuelve minutos restantes de cooldown para DMs según el plan (plans.php),
     * tomando `users.last_msg_at` como referencia. Si no aplica, devuelve 0.
     */
    private function msgCooldownRemaining(array $user): int
    {
        $plan   = strtolower((string)($user['membership'] ?? 'free'));
        $cool   = config("plans.memberships.$plan.cooldowns.dm");
        if ($cool === null) $cool = 5; // fallback

        $last = $user['last_msg_at'] ?? null;
        if (!$last) return 0;

        try {
            $lastAt = new \DateTime($last, new \DateTimeZone('UTC'));
        } catch (\Throwable $e) {
            return 0;
        }
        $now  = new \DateTime('now', new \DateTimeZone('UTC'));
        $diff = ($now->getTimestamp() - $lastAt->getTimestamp()) / 60; // min
        $remain = (int)ceil(((int)$cool) - $diff);
        return max(0, $remain);
    }

    private function wantsJson(): bool
    {
        $h = $_SERVER['HTTP_ACCEPT'] ?? '';
        $xhr = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
        return str_contains($h, 'application/json') || strcasecmp($xhr, 'XMLHttpRequest') === 0;
    }

    private function jsonOrBack(array $payload)
    {
        if ($this->wantsJson()) return json($payload);

        if (($payload['ok'] ?? false) === true) {
            flash('success', $payload['msg'] ?? 'Mensaje enviado.');
        } else {
            flash('error', $payload['error'] ?? 'No se pudo enviar el mensaje.');
        }

        $ref = $_SERVER['HTTP_REFERER'] ?? '/messages';
        $url = parse_url($ref);
        $safe = $ref && isset($url['path']) ? $url['path'] . (isset($url['query']) ? '?' . $url['query'] : '') : '/messages';
        return redirect($safe);
    }
}
