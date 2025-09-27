<?php
declare(strict_types=1);

/**
 * CoinSphere – Report Model (Fase 1)
 *
 * Ubicación: /app/models/Report.php
 * Dependencias: bootstrap.php (config), db.php (helpers), helpers.php (utils)
 * - db_*: db_row(), db_all(), db_one(), db_exec(), db_tx()
 * - utils: now_utc()
 *
 * Tabla (según especificación):
 * reports: id, target_type (post/comment/user), target_id, reporter_id, reason, status (open/closed), created_at, resolved_by, resolution
 */

namespace App\Models;

use RuntimeException;

class Report
{
    public int $id;
    public string $target_type;   // 'post'|'comment'|'user'
    public int $target_id;
    public int $reporter_id;
    public string $reason;        // texto corto
    public string $status;        // open|closed
    public string $created_at;    // UTC
    public ?int $resolved_by = null;   // admin id
    public ?string $resolution = null; // texto

    public const TYPES = ['post','comment','user'];

    /* =============================
     * Hydratación
     * ============================= */
    public static function fromRow(array $r): self
    {
        $o = new self();
        $o->id = (int)$r['id'];
        $o->target_type = (string)$r['target_type'];
        $o->target_id = (int)$r['target_id'];
        $o->reporter_id = (int)$r['reporter_id'];
        $o->reason = (string)$r['reason'];
        $o->status = (string)$r['status'];
        $o->created_at = (string)$r['created_at'];
        $o->resolved_by = $r['resolved_by'] !== null ? (int)$r['resolved_by'] : null;
        $o->resolution  = $r['resolution'] !== null ? (string)$r['resolution'] : null;
        return $o;
    }

    public static function find(int $id): ?self
    {
        $row = db_row('SELECT * FROM reports WHERE id = ?', [$id]);
        return $row ? self::fromRow($row) : null;
    }

    /* =============================
     * Creación
     * ============================= */

    /**
     * Crea un reporte. Por defecto evita duplicados del **mismo usuario** sobre el **mismo objetivo** dentro de una ventana (24h).
     * @return array{report:self, created:bool, duplicate:boolean}
     */
    public static function create(array $data, int $dedupWindowHours = 24, bool $ensureTargetExists = true): array
    {
        $type = strtolower(trim((string)$data['target_type']));
        $target_id = (int)$data['target_id'];
        $reporter_id = (int)$data['reporter_id'];
        $reason = trim((string)($data['reason'] ?? ''));

        if (!in_array($type, self::TYPES, true)) {
            throw new RuntimeException('Tipo de objetivo inválido.');
        }
        if ($reason === '') {
            throw new RuntimeException('Debe indicar un motivo.');
        }
        if (mb_strlen($reason) > 300) {
            throw new RuntimeException('Motivo demasiado largo (máx 300).');
        }
        if ($ensureTargetExists && !self::targetExists($type, $target_id)) {
            throw new RuntimeException('El objetivo reportado no existe.');
        }

        $now = now_utc();
        $since = date('Y-m-d H:i:s', time() - max(1, $dedupWindowHours) * 3600);
        $dupe = (bool)db_one(
            'SELECT 1 FROM reports WHERE target_type = ? AND target_id = ? AND reporter_id = ? AND created_at >= ? LIMIT 1',
            [$type, $target_id, $reporter_id, $since]
        );

        if ($dupe) {
            // Trae el más reciente del usuario para retorno
            $row = db_row('SELECT * FROM reports WHERE target_type = ? AND target_id = ? AND reporter_id = ? ORDER BY id DESC LIMIT 1', [$type, $target_id, $reporter_id]);
            return ['report' => self::fromRow($row), 'created' => false, 'duplicate' => true];
        }

        db_exec('INSERT INTO reports (target_type, target_id, reporter_id, reason, status, created_at, resolved_by, resolution)
                 VALUES (?, ?, ?, ?, "open", ?, NULL, NULL)', [$type, $target_id, $reporter_id, $reason, $now]);
        $id = (int)db_one('SELECT LAST_INSERT_ID()');
        $row = db_row('SELECT * FROM reports WHERE id = ?', [$id]);
        return ['report' => self::fromRow($row), 'created' => true, 'duplicate' => false];
    }

    /* =============================
     * Resolución / Gestión admin
     * ============================= */

    public function close(int $adminUserId, string $resolutionText = ''): void
    {
        $resolutionText = trim($resolutionText);
        db_exec('UPDATE reports SET status = "closed", resolved_by = ?, resolution = ? WHERE id = ?', [
            $adminUserId,
            $resolutionText !== '' ? $resolutionText : null,
            $this->id,
        ]);
        $this->status = 'closed';
        $this->resolved_by = $adminUserId;
        $this->resolution = $resolutionText !== '' ? $resolutionText : null;
    }

    public function reopen(): void
    {
        db_exec('UPDATE reports SET status = "open", resolved_by = NULL, resolution = NULL WHERE id = ?', [$this->id]);
        $this->status = 'open';
        $this->resolved_by = null;
        $this->resolution = null;
    }

    /* =============================
     * Consultas de soporte a moderación
     * ============================= */

    /** @return self[] */
    public static function latest(string $status = 'open', int $limit = 100, int $offset = 0): array
    {
        $status = $status === 'closed' ? 'closed' : 'open';
        $rows = db_all('SELECT * FROM reports WHERE status = ? ORDER BY id DESC LIMIT ? OFFSET ?', [$status, $limit, $offset]);
        return array_map([self::class, 'fromRow'], $rows);
    }

    /** @return self[] */
    public static function forTarget(string $type, int $targetId, ?string $status = null, int $limit = 100): array
    {
        $type = strtolower($type);
        if ($status === null) {
            $rows = db_all('SELECT * FROM reports WHERE target_type = ? AND target_id = ? ORDER BY id DESC LIMIT ?', [$type, $targetId, $limit]);
        } else {
            $status = $status === 'closed' ? 'closed' : 'open';
            $rows = db_all('SELECT * FROM reports WHERE target_type = ? AND target_id = ? AND status = ? ORDER BY id DESC LIMIT ?', [$type, $targetId, $status, $limit]);
        }
        return array_map([self::class, 'fromRow'], $rows);
    }

    public static function openCount(): int
    {
        return (int)db_one('SELECT COUNT(*) FROM reports WHERE status = "open"');
    }

    public static function openCountForTarget(string $type, int $targetId): int
    {
        return (int)db_one('SELECT COUNT(*) FROM reports WHERE status = "open" AND target_type = ? AND target_id = ?', [strtolower($type), $targetId]);
    }

    /**
     * Sugerencia simple: si un objetivo acumula >= N reportes **abiertos** en la última ventana (X horas), sugiere "under_review".
     * Útil para que un controlador de moderación marque posts/comentarios.
     */
    public static function shouldFlagUnderReview(string $type, int $targetId, int $threshold = 3, int $windowHours = 24): bool
    {
        $since = date('Y-m-d H:i:s', time() - max(1, $windowHours) * 3600);
        $count = (int)db_one('SELECT COUNT(*) FROM reports WHERE status = "open" AND target_type = ? AND target_id = ? AND created_at >= ?', [
            strtolower($type), $targetId, $since
        ]);
        return $count >= max(1, $threshold);
    }

    /* =============================
     * Validación de existencia de objetivo
     * ============================= */

    public static function targetExists(string $type, int $id): bool
    {
        $type = strtolower($type);
        if ($type === 'post') {
            return (bool)db_one('SELECT 1 FROM posts WHERE id = ?', [$id]);
        }
        if ($type === 'comment') {
            return (bool)db_one('SELECT 1 FROM comments WHERE id = ?', [$id]);
        }
        if ($type === 'user') {
            return (bool)db_one('SELECT 1 FROM users WHERE id = ?', [$id]);
        }
        return false;
    }

    public function toPublicArray(): array
    {
        return [
            'id' => $this->id,
            'target_type' => $this->target_type,
            'target_id' => $this->target_id,
            'reporter_id' => $this->reporter_id,
            'reason' => $this->reason,
            'status' => $this->status,
            'created_at' => $this->created_at,
            'resolved_by' => $this->resolved_by,
            'resolution' => $this->resolution,
        ];
    }
}
