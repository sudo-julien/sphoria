<?php
declare(strict_types=1);

/**
 * CoinSphere – Strike Model (Fase 1)
 *
 * Ubicación: /app/models/Strike.php
 * Dependencias: bootstrap.php (config), db.php (helpers), helpers.php (utils)
 * - db_*: db_row(), db_all(), db_one(), db_exec(), db_tx()
 * - utils: now_utc()
 *
 * Tabla (según especificación):
 * strikes: id, user_id, reason, created_at, expires_at
 *
 * Nota: El campo denormalizado users.strikes_count debe reflejar **strikes activos**
 * (expires_at NULL o > now). Este modelo incluye utilidades para recalcularlo.
 */

namespace App\Models;

use RuntimeException;

class Strike
{
    public int $id;
    public int $user_id;
    public string $reason;         // texto corto
    public string $created_at;     // UTC
    public ?string $expires_at;    // UTC o NULL (indefinido)

    /* =============================
     * Hydratación
     * ============================= */
    public static function fromRow(array $r): self
    {
        $s = new self();
        $s->id         = (int)$r['id'];
        $s->user_id    = (int)$r['user_id'];
        $s->reason     = (string)$r['reason'];
        $s->created_at = (string)$r['created_at'];
        $s->expires_at = $r['expires_at'] !== null ? (string)$r['expires_at'] : null;
        return $s;
    }

    public static function find(int $id): ?self
    {
        $row = db_row('SELECT * FROM strikes WHERE id = ?', [$id]);
        return $row ? self::fromRow($row) : null;
    }

    /* =============================
     * Crear / Purgar / Recalcular
     * ============================= */

    /**
     * Emite un strike para $userId. Puedes pasar duración en días **o** una fecha exacta `expires_at` (UTC).
     * @param array{user_id:int, reason:string, duration_days?:int|null, expires_at?:string|null} $data
     */
    public static function create(array $data): self
    {
        $userId = (int)$data['user_id'];
        $reason = trim((string)$data['reason']);
        if ($reason === '') throw new RuntimeException('Motivo requerido.');
        if (mb_strlen($reason) > 300) throw new RuntimeException('Motivo demasiado largo (máx 300).');

        // Validar usuario existente
        if (!(bool)db_one('SELECT 1 FROM users WHERE id = ?', [$userId])) {
            throw new RuntimeException('Usuario no existe.');
        }

        // Calcular expiración
        $expiresAt = $data['expires_at'] ?? null;
        if ($expiresAt !== null && !preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $expiresAt)) {
            throw new RuntimeException('Formato de expires_at inválido (use Y-m-d H:i:s UTC).');
        }
        if ($expiresAt === null) {
            $days = isset($data['duration_days']) ? max(0, (int)$data['duration_days']) : 0;
            $expiresAt = $days > 0 ? date('Y-m-d H:i:s', time() + $days * 86400) : null; // null = indefinido
        }

        $now = now_utc();
        return db_tx(function () use ($userId, $reason, $now, $expiresAt) {
            db_exec('INSERT INTO strikes (user_id, reason, created_at, expires_at) VALUES (?, ?, ?, ?)', [
                $userId, $reason, $now, $expiresAt
            ]);
            $id = (int)db_one('SELECT LAST_INSERT_ID()');
            // Recalcular strikes activos del usuario y escribir en users.strikes_count
            self::recalcUserStrikes($userId);
            $row = db_row('SELECT * FROM strikes WHERE id = ?', [$id]);
            return self::fromRow($row);
        });
    }

    /** Marca expirado el strike ahora mismo (si aún no lo está) y recalcula contador del usuario. */
    public function expireNow(): void
    {
        $now = now_utc();
        db_exec('UPDATE strikes SET expires_at = CASE WHEN expires_at IS NULL OR expires_at > ? THEN ? ELSE expires_at END WHERE id = ?', [
            $now, $now, $this->id
        ]);
        $this->expires_at = $now;
        self::recalcUserStrikes($this->user_id);
    }

    /** Elimina el strike y recalcula contador del usuario. */
    public function delete(): void
    {
        db_exec('DELETE FROM strikes WHERE id = ?', [$this->id]);
        self::recalcUserStrikes($this->user_id);
    }

    /** Recalcula y guarda users.strikes_count = strikes activos (expires_at NULL o > now). */
    public static function recalcUserStrikes(int $userId): int
    {
        $now = now_utc();
        $count = (int)db_one('SELECT COUNT(*) FROM strikes WHERE user_id = ? AND (expires_at IS NULL OR expires_at > ?)', [$userId, $now]);
        db_exec('UPDATE users SET strikes_count = ?, updated_at = ? WHERE id = ?', [$count, $now, $userId]);
        return $count;
    }

    /** Recalcula strikes_count para todos los usuarios con al menos un strike. */
    public static function recalcAllUsers(): void
    {
        $ids = db_all('SELECT DISTINCT user_id FROM strikes');
        foreach ($ids as $r) {
            self::recalcUserStrikes((int)$r['user_id']);
        }
    }

    /* =============================
     * Consultas
     * ============================= */

    public function isActive(): bool
    {
        if ($this->expires_at === null) return true;
        return time() < strtotime($this->expires_at);
    }

    public function remainingSeconds(): int
    {
        if ($this->expires_at === null) return PHP_INT_MAX; // indefinido
        return max(0, strtotime($this->expires_at) - time());
    }

    public static function activeCountForUser(int $userId): int
    {
        $now = now_utc();
        return (int)db_one('SELECT COUNT(*) FROM strikes WHERE user_id = ? AND (expires_at IS NULL OR expires_at > ?)', [$userId, $now]);
    }

    /** @return self[] */
    public static function forUser(int $userId, bool $onlyActive = false, int $limit = 50): array
    {
        if ($onlyActive) {
            $rows = db_all('SELECT * FROM strikes WHERE user_id = ? AND (expires_at IS NULL OR expires_at > ?) ORDER BY id DESC LIMIT ?', [
                $userId, now_utc(), $limit
            ]);
        } else {
            $rows = db_all('SELECT * FROM strikes WHERE user_id = ? ORDER BY id DESC LIMIT ?', [$userId, $limit]);
        }
        return array_map([self::class, 'fromRow'], $rows);
    }

    /** @return self[] */
    public static function latest(int $limit = 100): array
    {
        $rows = db_all('SELECT * FROM strikes ORDER BY id DESC LIMIT ?', [$limit]);
        return array_map([self::class, 'fromRow'], $rows);
    }

    /** Umbral de acción: true si strikes activos >= $threshold (por defecto 3). */
    public static function thresholdReached(int $userId, int $threshold = 3): bool
    {
        return self::activeCountForUser($userId) >= max(1, $threshold);
    }

    public function toPublicArray(): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'reason' => $this->reason,
            'created_at' => $this->created_at,
            'expires_at' => $this->expires_at,
            'active' => $this->isActive(),
            'remaining_seconds' => $this->remainingSeconds(),
        ];
    }
}
