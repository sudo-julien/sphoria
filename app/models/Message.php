<?php
declare(strict_types=1);

/**
 * CoinSphere – Message & Thread Models (Fase 1)
 *
 * Ubicación: /app/models/Message.php
 * Dependencias: bootstrap.php (config), db.php (helpers), helpers.php (utils)
 * - db_*: db_row(), db_all(), db_one(), db_exec(), db_run(), db_tx()
 * - utils: now_utc()
 */

namespace App\Models;

use RuntimeException;

class MessageThread
{
    public int $id;
    public int $user_a;           // menor id
    public int $user_b;           // mayor id
    public string $last_msg_at;   // UTC

    public static function fromRow(array $r): self
    {
        $t = new self();
        $t->id = (int)$r['id'];
        $t->user_a = (int)$r['user_a'];
        $t->user_b = (int)$r['user_b'];
        $t->last_msg_at = (string)$r['last_msg_at'];
        return $t;
    }

    public static function find(int $id): ?self
    {
        $row = db_row('SELECT * FROM messages_threads WHERE id = ?', [$id]);
        return $row ? self::fromRow($row) : null;
    }

    /**
     * Obtiene o crea (si $createIfMissing=true) el hilo canónico entre dos usuarios.
     */
    public static function betweenUsers(int $u1, int $u2, bool $createIfMissing = false): ?self
    {
        if ($u1 === $u2) throw new RuntimeException('No puedes abrir un hilo contigo mismo.');
        [$a, $b] = $u1 < $u2 ? [$u1, $u2] : [$u2, $u1];
        $row = db_row('SELECT * FROM messages_threads WHERE user_a = ? AND user_b = ? LIMIT 1', [$a, $b]);
        if ($row) return self::fromRow($row);
        if (!$createIfMissing) return null;
        $now = now_utc();
        db_exec('INSERT INTO messages_threads (user_a, user_b, last_msg_at) VALUES (?, ?, ?)', [$a, $b, $now]);
        $id = (int)db_one('SELECT LAST_INSERT_ID()');
        $row = db_row('SELECT * FROM messages_threads WHERE id = ?', [$id]);
        return $row ? self::fromRow($row) : null;
    }

    /** @return array<int,MessageThread> */
    public static function listForUser(int $userId, int $limit = 50, int $offset = 0): array
    {
        $rows = db_all(
            'SELECT * FROM messages_threads WHERE user_a = ? OR user_b = ? ORDER BY last_msg_at DESC LIMIT ? OFFSET ?',
            [$userId, $userId, $limit, $offset]
        );
        return array_map([self::class, 'fromRow'], $rows);
    }

    public function otherUserId(int $userId): int
    {
        if ($userId === $this->user_a) return $this->user_b;
        if ($userId === $this->user_b) return $this->user_a;
        throw new RuntimeException('El usuario no pertenece a este hilo.');
    }

    public function toPublicArray(): array
    {
        return [
            'id' => $this->id,
            'user_a' => $this->user_a,
            'user_b' => $this->user_b,
            'last_msg_at' => $this->last_msg_at,
        ];
    }
}

class Message
{
    public int $id;
    public int $thread_id;
    public int $sender_id;
    public string $body;
    public bool $is_instant = false;
    public string $created_at; // UTC

    public static function fromRow(array $r): self
    {
        $m = new self();
        $m->id = (int)$r['id'];
        $m->thread_id = (int)$r['thread_id'];
        $m->sender_id = (int)$r['sender_id'];
        $m->body = (string)$r['body'];
        $m->is_instant = (bool)$r['is_instant'];
        $m->created_at = (string)$r['created_at'];
        return $m;
    }

    public static function find(int $id): ?self
    {
        $row = db_row('SELECT * FROM messages WHERE id = ?', [$id]);
        return $row ? self::fromRow($row) : null;
    }

    /**
     * Envía un mensaje en un hilo existente. Aplica cooldown del remitente salvo que $instant=true.
     * Devuelve el mensaje creado.
     */
    public static function send(int $threadId, int $senderId, string $body, bool $instant = false): self
    {
        $body = trim($body);
        if ($body === '') throw new RuntimeException('El mensaje no puede estar vacío.');
        if (mb_strlen($body) > 2000) throw new RuntimeException('Mensaje demasiado largo (máx 2000).');

        $thread = MessageThread::find($threadId);
        if (!$thread) throw new RuntimeException('Hilo no encontrado.');
        if ($senderId !== $thread->user_a && $senderId !== $thread->user_b) {
            throw new RuntimeException('No perteneces a este hilo.');
        }

        // Cooldown por plan (User::getCooldownSeconds('dm'))
        $now = now_utc();
        $userRow = db_row('SELECT id, membership, last_msg_at FROM users WHERE id = ?', [$senderId]);
        if (!$userRow) throw new RuntimeException('Usuario no encontrado.');
        $cooldownMin = (int)((config('plans.memberships')[$userRow['membership']]['cooldowns']['dm'] ?? 0));
        $cooldownSec = max(0, $cooldownMin * 60);
        if (!$instant && $cooldownSec > 0 && $userRow['last_msg_at'] !== null) {
            $elapsed = time() - strtotime($userRow['last_msg_at']);
            if ($elapsed < $cooldownSec) {
                $wait = $cooldownSec - $elapsed;
                throw new RuntimeException('Cooldown activo. Intenta de nuevo en ~'.max(1, (int)ceil($wait)).'s');
            }
        }

        // Inserción atómica + actualización de timestamps
        $id = db_tx(function () use ($threadId, $senderId, $body, $instant, $now) {
            db_exec('INSERT INTO messages (thread_id, sender_id, body, is_instant, created_at) VALUES (?, ?, ?, ?, ?)', [
                $threadId, $senderId, $body, $instant ? 1 : 0, $now
            ]);
            $msgId = (int)db_one('SELECT LAST_INSERT_ID()');
            db_exec('UPDATE messages_threads SET last_msg_at = ? WHERE id = ?', [$now, $threadId]);
            db_exec('UPDATE users SET last_msg_at = ?, updated_at = ? WHERE id = ?', [$now, $now, $senderId]);
            return $msgId;
        });

        $row = db_row('SELECT * FROM messages WHERE id = ?', [$id]);
        return self::fromRow($row);
    }

    /**
     * Envía (o crea hilo si no existe) entre dos usuarios.
     */
    public static function sendBetweenUsers(int $senderId, int $recipientId, string $body, bool $instant = false): self
    {
        $thread = MessageThread::betweenUsers($senderId, $recipientId, true);
        if (!$thread) throw new RuntimeException('No se pudo abrir el hilo.');
        return self::send($thread->id, $senderId, $body, $instant);
    }

    /** @return array<int,Message> */
    public static function listForThread(int $threadId, int $limit = 50, ?int $afterId = null): array
    {
        if ($afterId !== null) {
            $rows = db_all('SELECT * FROM messages WHERE thread_id = ? AND id > ? ORDER BY id ASC LIMIT ?', [$threadId, $afterId, $limit]);
        } else {
            $rows = db_all('SELECT * FROM messages WHERE thread_id = ? ORDER BY id ASC LIMIT ?', [$threadId, $limit]);
        }
        return array_map([self::class, 'fromRow'], $rows);
    }

    public function isOwnedBy(int $userId): bool
    {
        return $this->sender_id === $userId;
    }

    public function toPublicArray(): array
    {
        return [
            'id' => $this->id,
            'thread_id' => $this->thread_id,
            'sender_id' => $this->sender_id,
            'body' => $this->body,
            'is_instant' => $this->is_instant,
            'created_at' => $this->created_at,
        ];
    }
}
