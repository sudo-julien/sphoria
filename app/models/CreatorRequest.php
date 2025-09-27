<?php
declare(strict_types=1);

/**
 * CoinSphere – CreatorRequest Model (Fase 1)
 *
 * Ubicación: /app/models/CreatorRequest.php
 * Dependencias: bootstrap.php (config), db.php (helpers), helpers.php (utils)
 * - db_*: db_row(), db_all(), db_one(), db_exec(), db_tx()
 * - utils: now_utc()
 *
 * Tabla (según especificación):
 * creator_requests: id, user_id, avg_post_views, followers_count, status (pending/approved/rejected), reviewed_by, created_at
 */

namespace App\Models;

use RuntimeException;

class CreatorRequest
{
    public int $id;
    public int $user_id;
    public float $avg_post_views;     // promedio de vistas de posts (ventana)
    public int $followers_count;      // seguidores al momento de la solicitud
    public string $status;            // pending|approved|rejected
    public ?int $reviewed_by = null;  // admin id (si fue revisada)
    public string $created_at;        // UTC

    /* =============================
     * Hydratación
     * ============================= */
    public static function fromRow(array $r): self
    {
        $o = new self();
        $o->id              = (int)$r['id'];
        $o->user_id         = (int)$r['user_id'];
        $o->avg_post_views  = (float)$r['avg_post_views'];
        $o->followers_count = (int)$r['followers_count'];
        $o->status          = (string)$r['status'];
        $o->reviewed_by     = $r['reviewed_by'] !== null ? (int)$r['reviewed_by'] : null;
        $o->created_at      = (string)$r['created_at'];
        return $o;
    }

    public static function find(int $id): ?self
    {
        $row = db_row('SELECT * FROM creator_requests WHERE id = ?', [$id]);
        return $row ? self::fromRow($row) : null;
    }

    public static function latestForUser(int $userId): ?self
    {
        $row = db_row('SELECT * FROM creator_requests WHERE user_id = ? ORDER BY id DESC LIMIT 1', [$userId]);
        return $row ? self::fromRow($row) : null;
    }

    /* =============================
     * Métricas (cálculo)
     * ============================= */

    /** Promedio de vistas de posts del usuario en una ventana de días o top-N posts recientes (lo que ocurra primero). */
    public static function computeAvgPostViews(int $userId, int $windowDays = 30, int $maxPosts = 20): float
    {
        $since = date('Y-m-d H:i:s', time() - max(1, $windowDays) * 86400);
        $rows = db_all('SELECT views FROM posts WHERE user_id = ? AND status = "active" AND created_at >= ? ORDER BY id DESC LIMIT ?', [
            $userId, $since, $maxPosts
        ]);
        if (!$rows) return 0.0;
        $sum = 0; $n = 0;
        foreach ($rows as $r) { $sum += (int)$r['views']; $n++; }
        return $n > 0 ? round($sum / $n, 2) : 0.0;
    }

    /** Contador de seguidores actual. */
    public static function computeFollowersCount(int $userId): int
    {
        return (int)db_one('SELECT COUNT(*) FROM follows WHERE followed_id = ?', [$userId]);
    }

    /**
     * Evalúa si el usuario cumple umbrales mínimos configurados en plans.php
     * (creator.min_followers y creator.min_avg_post_views).
     * Devuelve detalle de cumplimiento.
     * @return array{eligible:bool, min_followers:int, min_avg_views:float, followers:int, avg_views:float}
     */
    public static function checkEligibility(int $userId): array
    {
        $minF = (int)(config('plans.creator.min_followers') ?? 0);
        $minV = (float)(config('plans.creator.min_avg_post_views') ?? 0.0);
        $followers = self::computeFollowersCount($userId);
        $avgViews  = self::computeAvgPostViews($userId);
        $ok = ($followers >= $minF) && ($avgViews >= $minV);
        return [
            'eligible' => $ok,
            'min_followers' => $minF,
            'min_avg_views' => $minV,
            'followers' => $followers,
            'avg_views' => $avgViews,
        ];
    }

    /* =============================
     * Creación / Actualización
     * ============================= */

    /**
     * Crea una solicitud (o actualiza la existente si sigue 'pending').
     * Si el usuario ya es creator aprobado, lanza error.
     * @return array{request:self, created:bool, updated:bool}
     */
    public static function createOrUpdate(int $userId, ?float $avgPostViews = null, ?int $followersCount = null): array
    {
        // ¿Ya es creator aprobado?
        $approved = (bool)db_one('SELECT 1 FROM users WHERE id = ? AND creator = 1', [$userId]);
        if ($approved) {
            throw new RuntimeException('El usuario ya es Creator.');
        }

        // Métricas si no se pasan
        $avg = $avgPostViews ?? self::computeAvgPostViews($userId);
        $fol = $followersCount ?? self::computeFollowersCount($userId);
        $now = now_utc();

        // ¿Existe pendiente? Actualiza métricas.
        $pending = db_row('SELECT * FROM creator_requests WHERE user_id = ? AND status = "pending" ORDER BY id DESC LIMIT 1', [$userId]);
        if ($pending) {
            db_exec('UPDATE creator_requests SET avg_post_views = ?, followers_count = ? WHERE id = ?', [$avg, $fol, $pending['id']]);
            $pending['avg_post_views'] = $avg;
            $pending['followers_count'] = $fol;
            return ['request' => self::fromRow($pending), 'created' => false, 'updated' => true];
        }

        // Crear nueva
        db_exec('INSERT INTO creator_requests (user_id, avg_post_views, followers_count, status, reviewed_by, created_at) VALUES (?, ?, ?, "pending", NULL, ?)', [
            $userId, $avg, $fol, $now
        ]);
        $id = (int)db_one('SELECT LAST_INSERT_ID()');
        $row = db_row('SELECT * FROM creator_requests WHERE id = ?', [$id]);
        return ['request' => self::fromRow($row), 'created' => true, 'updated' => false];
    }

    /* =============================
     * Revisión (Admin)
     * ============================= */

    public function approve(int $adminUserId, bool $verifyBadge = true): void
    {
        if ($this->status !== 'pending') {
            throw new RuntimeException('La solicitud no está pendiente.');
        }
        db_tx(function () use ($adminUserId, $verifyBadge) {
            db_exec('UPDATE creator_requests SET status = "approved", reviewed_by = ? WHERE id = ?', [$adminUserId, $this->id]);
            // Elevar flags en users
            db_exec('UPDATE users SET creator = 1'.($verifyBadge ? ', verified = 1' : '').', updated_at = ? WHERE id = ?', [
                now_utc(), $this->user_id
            ]);
        });
        $this->status = 'approved';
        $this->reviewed_by = $adminUserId;
    }

    public function reject(int $adminUserId): void
    {
        if ($this->status !== 'pending') {
            throw new RuntimeException('La solicitud no está pendiente.');
        }
        db_exec('UPDATE creator_requests SET status = "rejected", reviewed_by = ? WHERE id = ?', [$adminUserId, $this->id]);
        $this->status = 'rejected';
        $this->reviewed_by = $adminUserId;
    }

    /* =============================
     * Listados / Consultas
     * ============================= */

    /** @return self[] */
    public static function latest(string $status = 'pending', int $limit = 100, int $offset = 0): array
    {
        $status = in_array($status, ['pending','approved','rejected'], true) ? $status : 'pending';
        $rows = db_all('SELECT * FROM creator_requests WHERE status = ? ORDER BY id DESC LIMIT ? OFFSET ?', [$status, $limit, $offset]);
        return array_map([self::class, 'fromRow'], $rows);
    }

    public static function countsByStatus(): array
    {
        $rows = db_all('SELECT status, COUNT(*) as c FROM creator_requests GROUP BY status');
        $out = ['pending' => 0, 'approved' => 0, 'rejected' => 0];
        foreach ($rows as $r) { $out[(string)$r['status']] = (int)$r['c']; }
        return $out;
    }

    /** Sugerir usuarios cercanos al umbral (±20%) para priorizar revisión. @return array<int,array{user_id:int,followers:int,avg_views:float,delta:float}> */
    public static function nearThresholdCandidates(int $limit = 50): array
    {
        $minF = (int)(config('plans.creator.min_followers') ?? 0);
        $minV = (float)(config('plans.creator.min_avg_post_views') ?? 0.0);
        if ($minF === 0 && $minV === 0.0) return [];

        // Candidatos: usuarios que **no** son creator y no tienen solicitud pendiente.
        $rows = db_all(
            'SELECT u.id AS uid,
                    (SELECT COUNT(*) FROM follows f WHERE f.followed_id = u.id) AS followers,
                    (SELECT AVG(p.views) FROM (
                        SELECT views FROM posts p WHERE p.user_id = u.id AND p.status = "active" ORDER BY p.id DESC LIMIT 20
                    ) t) AS avg_views
             FROM users u
             WHERE u.creator = 0
               AND NOT EXISTS (SELECT 1 FROM creator_requests cr WHERE cr.user_id = u.id AND cr.status = "pending")
             ORDER BY u.id DESC
             LIMIT ?',
            [$limit * 3] // sample amplio
        );

        $cands = [];
        foreach ($rows as $r) {
            $followers = (int)$r['followers'];
            $avgViews  = $r['avg_views'] !== null ? (float)$r['avg_views'] : 0.0;
            // Delta: cuánto falta (negativo) o excede (positivo) el vector de mínimos normalizado (promedio de ratios)
            $ratioF = $minF > 0 ? ($followers / $minF) : 1.0;
            $ratioV = $minV > 0 ? ($avgViews / $minV) : 1.0;
            $delta = (($ratioF + $ratioV) / 2.0) - 1.0; // 0 = justo, >0 sobre umbral, <0 debajo
            if ($delta >= -0.2 && $delta <= 0.2) {
                $cands[] = [
                    'user_id' => (int)$r['uid'],
                    'followers' => $followers,
                    'avg_views' => round($avgViews, 2),
                    'delta' => round($delta, 3),
                ];
            }
        }
        // Ordenar por cercanía (abs(delta) asc) y recortar
        usort($cands, fn($a,$b) => abs($a['delta']) <=> abs($b['delta']));
        return array_slice($cands, 0, $limit);
    }

    public function toPublicArray(): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'avg_post_views' => $this->avg_post_views,
            'followers_count' => $this->followers_count,
            'status' => $this->status,
            'reviewed_by' => $this->reviewed_by,
            'created_at' => $this->created_at,
        ];
    }
}
