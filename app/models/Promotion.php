<?php
declare(strict_types=1);

/**
 * CoinSphere – Promotion Model (Fase 1)
 *
 * Ubicación: /app/models/Promotion.php
 * Dependencias: bootstrap.php (config), db.php (helpers), helpers.php (utils)
 * - db_*: db_row(), db_all(), db_one(), db_exec(), db_tx()
 * - utils: now_utc()
 *
 * Tabla (según especificación):
 * promotions: id, type (post/community), ref_id, user_id, started_at, ends_at, status (active/expired)
 */

namespace App\Models;

use RuntimeException;

class Promotion
{
    public int $id;
    public string $type;       // 'post' | 'community'
    public int $ref_id;        // id del post/comunidad
    public int $user_id;       // quien la activó
    public string $started_at; // UTC
    public string $ends_at;    // UTC
    public string $status;     // active|expired

    public const TYPES = ['post', 'community'];

    /* =============================
     * Hydratación
     * ============================= */
    public static function fromRow(array $r): self
    {
        $p = new self();
        $p->id         = (int)$r['id'];
        $p->type       = (string)$r['type'];
        $p->ref_id     = (int)$r['ref_id'];
        $p->user_id    = (int)$r['user_id'];
        $p->started_at = (string)$r['started_at'];
        $p->ends_at    = (string)$r['ends_at'];
        $p->status     = (string)$r['status'];
        return $p;
    }

    public static function find(int $id): ?self
    {
        $row = db_row('SELECT * FROM promotions WHERE id = ?', [$id]);
        return $row ? self::fromRow($row) : null;
    }

    /* =============================
     * Creación / Extensión
     * ============================= */

    /**
     * Crea una promoción nueva. Si ya existe una activa para el mismo (type, ref_id), por defecto **extiende** su duración.
     * @param 'post'|'community' $type
     * @return array{promotion:self, created:bool}
     */
    public static function createOrExtend(string $type, int $refId, int $userId, int $durationHours, bool $ensureResource = true): array
    {
        $type = strtolower(trim($type));
        if (!in_array($type, self::TYPES, true)) {
            throw new RuntimeException('Tipo de promoción inválido.');
        }
        if ($ensureResource && !self::resourceExists($type, $refId)) {
            throw new RuntimeException('Recurso a promocionar no existe.');
        }
        $durationHours = max(1, $durationHours);

        // ¿Existe activa?
        $now = now_utc();
        $row = db_row('SELECT * FROM promotions WHERE type = ? AND ref_id = ? AND status = "active" AND ends_at > ? ORDER BY ends_at DESC LIMIT 1', [
            $type, $refId, $now
        ]);
        if ($row) {
            // Extender
            $currentEnds = strtotime($row['ends_at']);
            $newEnds = date('Y-m-d H:i:s', $currentEnds + $durationHours * 3600);
            db_exec('UPDATE promotions SET ends_at = ? WHERE id = ?', [$newEnds, $row['id']]);
            $row['ends_at'] = $newEnds;
            return ['promotion' => self::fromRow($row), 'created' => false];
        }

        // Crear nueva
        $ends = date('Y-m-d H:i:s', time() + $durationHours * 3600);
        db_exec('INSERT INTO promotions (type, ref_id, user_id, started_at, ends_at, status) VALUES (?, ?, ?, ?, ?, "active")', [
            $type, $refId, $userId, $now, $ends
        ]);
        $id = (int)db_one('SELECT LAST_INSERT_ID()');
        $row = db_row('SELECT * FROM promotions WHERE id = ?', [$id]);
        if (!$row) throw new RuntimeException('No se pudo crear la promoción.');
        return ['promotion' => self::fromRow($row), 'created' => true];
    }

    /**
     * Extiende en horas (si está activa); si está expirada lanza error salvo que $revive=true (revivir desde ahora).
     */
    public function extend(int $hours, bool $revive = false): void
    {
        $hours = max(1, $hours);
        $nowTs = time();
        $endsTs = strtotime($this->ends_at);

        if ($this->status !== 'active' || $endsTs <= $nowTs) {
            if (!$revive) throw new RuntimeException('La promoción no está activa.');
            // Revivir desde ahora
            $this->started_at = date('Y-m-d H:i:s', $nowTs);
            $this->ends_at    = date('Y-m-d H:i:s', $nowTs + $hours * 3600);
            $this->status     = 'active';
            db_exec('UPDATE promotions SET started_at = ?, ends_at = ?, status = "active" WHERE id = ?', [
                $this->started_at, $this->ends_at, $this->id
            ]);
            return;
        }

        $this->ends_at = date('Y-m-d H:i:s', $endsTs + $hours * 3600);
        db_exec('UPDATE promotions SET ends_at = ? WHERE id = ?', [$this->ends_at, $this->id]);
    }

    public function expireNow(): void
    {
        $now = now_utc();
        db_exec('UPDATE promotions SET status = "expired", ends_at = CASE WHEN ends_at > ? THEN ? ELSE ends_at END WHERE id = ?', [$now, $now, $this->id]);
        $this->status = 'expired';
        if (strtotime($this->ends_at) > time()) {
            $this->ends_at = $now;
        }
    }

    /* =============================
     * Consultas
     * ============================= */

    public function isActive(): bool
    {
        return $this->status === 'active' && (time() < strtotime($this->ends_at));
    }

    public function remainingSeconds(): int
    {
        return max(0, strtotime($this->ends_at) - time());
    }

    /** @return self[] */
    public static function activeNow(?string $type = null, int $limit = 50): array
    {
        $now = now_utc();
        $params = [$now, $limit];
        if ($type !== null) {
            $type = strtolower($type);
            $rows = db_all('SELECT * FROM promotions WHERE status = "active" AND ends_at > ? AND type = ? ORDER BY ends_at DESC LIMIT ?', [$now, $type, $limit]);
        } else {
            $rows = db_all('SELECT * FROM promotions WHERE status = "active" AND ends_at > ? ORDER BY ends_at DESC LIMIT ?', $params);
        }
        return array_map([self::class, 'fromRow'], $rows);
    }

    /** @return self[] */
    public static function byUser(int $userId, int $limit = 100): array
    {
        $rows = db_all('SELECT * FROM promotions WHERE user_id = ? ORDER BY id DESC LIMIT ?', [$userId, $limit]);
        return array_map([self::class, 'fromRow'], $rows);
    }

    /**
     * Expira en bloque todas las promociones cuya fecha terminó.
     * @return int cantidad expirada
     */
    public static function expireElapsed(): int
    {
        $now = now_utc();
        db_exec('UPDATE promotions SET status = "expired" WHERE status = "active" AND ends_at <= ?', [$now]);
        // No tenemos rowCount directo del helper; obtenemos conteo aproximado
        $count = (int)db_one('SELECT ROW_COUNT()');
        return max(0, $count);
    }

    /**
     * IDs promocionados en este momento por tipo.
     * @return int[]
     */
    public static function promotedRefIds(string $type, int $limit = 50): array
    {
        $now = now_utc();
        $rows = db_all('SELECT ref_id FROM promotions WHERE type = ? AND status = "active" AND ends_at > ? ORDER BY ends_at DESC LIMIT ?', [$type, $now, $limit]);
        return array_map(fn($r) => (int)$r['ref_id'], $rows);
    }

    /* =============================
     * Precio simulado (desde plans.php)
     * ============================= */

    /**
     * Calcula el costo simulado recomendado para una promoción.
     * @param 'post'|'community' $type
     */
    public static function simulatedPrice(string $type, int $hours): float
    {
        $type = strtolower($type);
        $cfg = (array)config('plans.promotions');
        $mult = (float)(config('plans.SIM_PRICE_MULTIPLIER') ?? 1.0);
        $key  = $type === 'community' ? 'communities' : 'posts';
        $tiers = (array)($cfg[$key]['tiers'] ?? []); // ej: [1=>X, 6=>Y, 24=>Z]

        if (!$tiers) return 0.0;
        $hours = max(1, $hours);
        ksort($tiers, SORT_NUMERIC);
        $price = null;
        foreach ($tiers as $h => $p) {
            if ($hours <= (int)$h) { $price = (float)$p; break; }
        }
        if ($price === null) {
            // extrapolar lineal por bloque máximo
            $maxH = (int)array_key_last($tiers);
            $unit = (float)$tiers[$maxH] / max(1, $maxH);
            $price = $unit * $hours;
        }
        return round($price * $mult, 2);
    }

    /* =============================
     * Validación de recurso
     * ============================= */

    public static function resourceExists(string $type, int $refId): bool
    {
        if ($type === 'post') {
            return (bool)db_one('SELECT 1 FROM posts WHERE id = ?', [$refId]);
        }
        if ($type === 'community') {
            return (bool)db_one('SELECT 1 FROM communities WHERE id = ?', [$refId]);
        }
        return false;
    }

    public function toPublicArray(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'ref_id' => $this->ref_id,
            'user_id' => $this->user_id,
            'started_at' => $this->started_at,
            'ends_at' => $this->ends_at,
            'status' => $this->status,
            'active' => $this->isActive(),
            'remaining_seconds' => $this->remainingSeconds(),
        ];
    }
}
