<?php
declare(strict_types=1);

/**
 * CoinSphere – Ad Model (Fase 1)
 *
 * Ubicación: /app/models/Ad.php
 * Dependencias: bootstrap.php (config), db.php (helpers), helpers.php (utils)
 * - db_*: db_row(), db_all(), db_one(), db_exec(), db_tx()
 * - utils: now_utc(), ip_hash()
 *
 * Tablas (según especificación):
 * ads: id, owner_id (user o community), placement (profile/community), image, url, active (bool)
 * ad_impressions: id, ad_id, user_id (nullable), ip_hash, created_at
 * ad_rewards: id, owner_id, period (YYYY-MM), impressions, kos_estimate_simulated, status (accrued/requested/paid), requested_at, paid_at
 */

namespace App\Models;

use RuntimeException;

class Ad
{
    public int $id;
    public int $owner_id;            // Si placement=profile => user_id; si placement=community => community_id
    public string $placement;        // 'profile' | 'community'
    public string $image;            // ruta relativa a /public/uploads/ads o URL absoluta
    public string $url;              // destino del click
    public bool $active = true;

    public const PLACEMENTS = ['profile', 'community'];

    /* =============================
     * Hydratación
     * ============================= */
    public static function fromRow(array $r): self
    {
        $a = new self();
        $a->id        = (int)$r['id'];
        $a->owner_id  = (int)$r['owner_id'];
        $a->placement = (string)$r['placement'];
        $a->image     = (string)$r['image'];
        $a->url       = (string)$r['url'];
        $a->active    = (bool)$r['active'];
        return $a;
    }

    public static function find(int $id): ?self
    {
        $row = db_row('SELECT * FROM ads WHERE id = ?', [$id]);
        return $row ? self::fromRow($row) : null;
    }

    /* =============================
     * Creación / Edición
     * ============================= */

    /**
     * Crea un anuncio.
     * @param array{owner_id:int, placement:string, image:string, url:string, active?:bool} $data
     */
    public static function create(array $data): self
    {
        $ownerId  = (int)$data['owner_id'];
        $placement = strtolower(trim((string)$data['placement']));
        $image    = trim((string)$data['image']);
        $url      = trim((string)$data['url']);
        $active   = array_key_exists('active', $data) ? (bool)$data['active'] : true;

        if (!in_array($placement, self::PLACEMENTS, true)) {
            throw new RuntimeException('Placement inválido.');
        }
        if (!self::ownerExists($placement, $ownerId)) {
            throw new RuntimeException('El owner del anuncio no existe.');
        }
        if ($image === '') throw new RuntimeException('Imagen requerida.');
        if (!filter_var($url, FILTER_VALIDATE_URL)) throw new RuntimeException('URL inválida.');

        db_exec('INSERT INTO ads (owner_id, placement, image, url, active) VALUES (?, ?, ?, ?, ?)', [
            $ownerId, $placement, $image, $url, $active ? 1 : 0
        ]);
        $id = (int)db_one('SELECT LAST_INSERT_ID()');
        $row = db_row('SELECT * FROM ads WHERE id = ?', [$id]);
        if (!$row) throw new RuntimeException('No se pudo crear el anuncio.');
        return self::fromRow($row);
    }

    /**
     * Actualiza imagen/url/activo del anuncio.
     * @param array{image?:string, url?:string, active?:bool} $data
     */
    public function updateInfo(array $data): bool
    {
        $fields = [];
        $params = [];
        if (array_key_exists('image', $data)) {
            $img = trim((string)$data['image']);
            if ($img === '') throw new RuntimeException('Imagen inválida.');
            $fields[] = 'image = ?';
            $params[] = $img;
            $this->image = $img;
        }
        if (array_key_exists('url', $data)) {
            $u = trim((string)$data['url']);
            if (!filter_var($u, FILTER_VALIDATE_URL)) throw new RuntimeException('URL inválida.');
            $fields[] = 'url = ?';
            $params[] = $u;
            $this->url = $u;
        }
        if (array_key_exists('active', $data)) {
            $fields[] = 'active = ?';
            $params[] = $data['active'] ? 1 : 0;
            $this->active = (bool)$data['active'];
        }
        if (!$fields) return true;
        $params[] = $this->id;
        db_exec('UPDATE ads SET '.implode(', ', $fields).' WHERE id = ?', $params);
        return true;
    }

    public function activate(): void
    {
        db_exec('UPDATE ads SET active = 1 WHERE id = ?', [$this->id]);
        $this->active = true;
    }

    public function deactivate(): void
    {
        db_exec('UPDATE ads SET active = 0 WHERE id = ?', [$this->id]);
        $this->active = false;
    }

    /* =============================
     * Impresiones
     * ============================= */

    /**
     * Registra una impresión única en una ventana (ej. 2h) por usuario o ip_hash.
     * @return bool true si incrementó (nueva impresión), false si ya contada en la ventana.
     */
    public function recordImpression(?int $userId, string $viewerIp, int $windowHours = 2): bool
    {
        if (!$this->active) return false;
        $since = date('Y-m-d H:i:s', time() - max(1, $windowHours) * 3600);
        $iphash = ip_hash($viewerIp);
        $exists = db_one('SELECT 1 FROM ad_impressions WHERE ad_id = ? AND ((user_id IS NOT NULL AND user_id = ?) OR (user_id IS NULL AND ip_hash = ?)) AND created_at >= ? LIMIT 1', [
            $this->id, $userId, $iphash, $since
        ]);
        if ($exists) return false;
        db_exec('INSERT INTO ad_impressions (ad_id, user_id, ip_hash, created_at) VALUES (?, ?, ?, ?)', [
            $this->id, $userId, $iphash, now_utc()
        ]);
        return true;
    }

    /** Cuenta impresiones del anuncio en un rango. */
    public function impressionsCount(?string $startUtc = null, ?string $endUtc = null): int
    {
        if ($startUtc === null && $endUtc === null) {
            return (int)db_one('SELECT COUNT(*) FROM ad_impressions WHERE ad_id = ?', [$this->id]);
        }
        if ($startUtc !== null && $endUtc === null) {
            return (int)db_one('SELECT COUNT(*) FROM ad_impressions WHERE ad_id = ? AND created_at >= ?', [$this->id, $startUtc]);
        }
        if ($startUtc === null && $endUtc !== null) {
            return (int)db_one('SELECT COUNT(*) FROM ad_impressions WHERE ad_id = ? AND created_at < ?', [$this->id, $endUtc]);
        }
        return (int)db_one('SELECT COUNT(*) FROM ad_impressions WHERE ad_id = ? AND created_at >= ? AND created_at < ?', [$this->id, $startUtc, $endUtc]);
    }

    /** Cuenta impresiones agregadas para un owner en un rango. */
    public static function impressionsCountForOwner(int $ownerId, ?string $startUtc = null, ?string $endUtc = null): int
    {
        if ($startUtc === null && $endUtc === null) {
            return (int)db_one('SELECT COUNT(*) FROM ad_impressions ai JOIN ads a ON ai.ad_id = a.id WHERE a.owner_id = ?', [$ownerId]);
        }
        if ($startUtc !== null && $endUtc === null) {
            return (int)db_one('SELECT COUNT(*) FROM ad_impressions ai JOIN ads a ON ai.ad_id = a.id WHERE a.owner_id = ? AND ai.created_at >= ?', [$ownerId, $startUtc]);
        }
        if ($startUtc === null && $endUtc !== null) {
            return (int)db_one('SELECT COUNT(*) FROM ad_impressions ai JOIN ads a ON ai.ad_id = a.id WHERE a.owner_id = ? AND ai.created_at < ?', [$ownerId, $endUtc]);
        }
        return (int)db_one('SELECT COUNT(*) FROM ad_impressions ai JOIN ads a ON ai.ad_id = a.id WHERE a.owner_id = ? AND ai.created_at >= ? AND ai.created_at < ?', [$ownerId, $startUtc, $endUtc]);
    }

    /* =============================
     * Rewards simulados (helper minimal)
     * ============================= */

    /**
     * Crea o actualiza una solicitud de recompensa para un owner en un periodo (YYYY-MM).
     * - Si existe en estado 'accrued' la pasa a 'requested'.
     * - Si ya estaba 'requested' o 'paid', no duplica.
     * Devuelve resumen con impresiones y estimado.
     * @return array{status:string, impressions:int, estimate:float}
     */
    public static function requestReward(int $ownerId, string $period): array
    {
        if (!preg_match('/^\d{4}-\d{2}$/', $period)) {
            throw new RuntimeException('Periodo inválido. Use YYYY-MM.');
        }
        [$startUtc, $endUtc] = self::periodBounds($period);

        $impr = self::impressionsCountForOwner($ownerId, $startUtc, $endUtc);
        $ratePer1k = (float)(config('plans.ad_rewards.rate_per_1k') ?? 10.0); // 10 KOS / 1000 impresiones (simulado)
        $estimate = round(($impr / 1000.0) * $ratePer1k, 4);

        $row = db_row('SELECT * FROM ad_rewards WHERE owner_id = ? AND period = ? LIMIT 1', [$ownerId, $period]);
        $now = now_utc();
        if ($row) {
            $status = (string)$row['status'];
            if ($status === 'paid' || $status === 'requested') {
                // No duplicar; devolver datos actuales (actualiza impresiones/estimate informativo sin tocar status)
                return ['status' => $status, 'impressions' => (int)$row['impressions'], 'estimate' => (float)$row['kos_estimate_simulated']];
            }
            // accrued -> requested
            db_exec('UPDATE ad_rewards SET status = "requested", requested_at = ?, impressions = ?, kos_estimate_simulated = ? WHERE id = ?', [
                $now, $impr, $estimate, $row['id']
            ]);
            return ['status' => 'requested', 'impressions' => $impr, 'estimate' => $estimate];
        }

        // Crear nueva en estado requested
        db_exec('INSERT INTO ad_rewards (owner_id, period, impressions, kos_estimate_simulated, status, requested_at, paid_at) VALUES (?, ?, ?, ?, "requested", ?, NULL)', [
            $ownerId, $period, $impr, $estimate, $now
        ]);
        return ['status' => 'requested', 'impressions' => $impr, 'estimate' => $estimate];
    }

    /** Devuelve [startUtc, endUtc) del periodo YYYY-MM. */
    public static function periodBounds(string $period): array
    {
        [$y, $m] = array_map('intval', explode('-', $period));
        if ($y < 1970 || $m < 1 || $m > 12) throw new RuntimeException('Periodo inválido.');
        $start = sprintf('%04d-%02d-01 00:00:00', $y, $m);
        $nextM = $m === 12 ? 1 : $m + 1;
        $nextY = $m === 12 ? $y + 1 : $y;
        $end = sprintf('%04d-%02d-01 00:00:00', $nextY, $nextM);
        return [$start, $end];
    }

    /* =============================
     * Listados
     * ============================= */

    /** @return self[] */
    public static function activeByOwner(int $ownerId, ?string $placement = null, int $limit = 20): array
    {
        if ($placement !== null) {
            $rows = db_all('SELECT * FROM ads WHERE owner_id = ? AND placement = ? AND active = 1 ORDER BY id DESC LIMIT ?', [$ownerId, strtolower($placement), $limit]);
        } else {
            $rows = db_all('SELECT * FROM ads WHERE owner_id = ? AND active = 1 ORDER BY id DESC LIMIT ?', [$ownerId, $limit]);
        }
        return array_map([self::class, 'fromRow'], $rows);
    }

    /** @return self[] */
    public static function activeForPlacement(string $placement, int $limit = 50): array
    {
        $placement = strtolower($placement);
        $rows = db_all('SELECT * FROM ads WHERE placement = ? AND active = 1 ORDER BY id DESC LIMIT ?', [$placement, $limit]);
        return array_map([self::class, 'fromRow'], $rows);
    }

    /* =============================
     * Validaciones auxiliares
     * ============================= */

    public static function ownerExists(string $placement, int $ownerId): bool
    {
        $placement = strtolower($placement);
        if ($placement === 'profile') {
            return (bool)db_one('SELECT 1 FROM users WHERE id = ?', [$ownerId]);
        }
        if ($placement === 'community') {
            return (bool)db_one('SELECT 1 FROM communities WHERE id = ?', [$ownerId]);
        }
        return false;
    }

    public function toPublicArray(): array
    {
        return [
            'id' => $this->id,
            'owner_id' => $this->owner_id,
            'placement' => $this->placement,
            'image' => $this->image,
            'url' => $this->url,
            'active' => $this->active,
        ];
    }
}
