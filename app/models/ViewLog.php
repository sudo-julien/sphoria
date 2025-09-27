<?php
declare(strict_types=1);

/**
 * CoinSphere – ViewLog helpers (Fase 1)
 *
 * Ubicación: /app/models/ViewLog.php
 * Dependencias: bootstrap.php (config), db.php (helpers), helpers.php (utils)
 * - db_*: db_row(), db_all(), db_one(), db_exec(), db_tx()
 * - utils: now_utc(), ip_hash()
 *
 * Tablas usadas:
 * - post_views: id, post_id, user_id (nullable), ip_hash, created_at
 * - posts: id, user_id, status, views, likes, dislikes, created_at
 */

namespace App\Models;

use RuntimeException;

class ViewLog
{
    /* =============================
     * Escrituras / deduplicación
     * ============================= */

    /**
     * Registra una vista única de post con deduplicación por ventana.
     * Unicidad por (post_id, user_id) si hay sesión; o (post_id, ip_hash) si no.
     * También incrementa el contador denormalizado posts.views si se crea el registro.
     * @return bool true si incrementó (nueva vista), false si ya contada en la ventana.
     */
    public static function recordPost(int $postId, ?int $viewerUserId, string $viewerIp, int $windowHours = 6): bool
    {
        // Validaciones mínimas
        if (!(bool)db_one('SELECT 1 FROM posts WHERE id = ? AND status <> "removed"', [$postId])) {
            throw new RuntimeException('Post no existe o fue removido.');
        }
        $since = date('Y-m-d H:i:s', time() - max(1, $windowHours) * 3600);
        $iphash = ip_hash($viewerIp);

        $exists = db_one(
            'SELECT 1 FROM post_views WHERE post_id = ? AND ( (user_id IS NOT NULL AND user_id = ?) OR (user_id IS NULL AND ip_hash = ?) ) AND created_at >= ? LIMIT 1',
            [$postId, $viewerUserId, $iphash, $since]
        );
        if ($exists) return false;

        db_tx(function () use ($postId, $viewerUserId, $iphash) {
            db_exec('INSERT INTO post_views (post_id, user_id, ip_hash, created_at) VALUES (?, ?, ?, ?)', [
                $postId, $viewerUserId, $iphash, now_utc()
            ]);
            db_exec('UPDATE posts SET views = views + 1 WHERE id = ?', [$postId]);
        });
        return true;
    }

    /**
     * Indica si el viewer ya fue contado para el post en la ventana.
     */
    public static function hasRecentPostView(int $postId, ?int $viewerUserId, string $viewerIp, int $windowHours = 6): bool
    {
        $since = date('Y-m-d H:i:s', time() - max(1, $windowHours) * 3600);
        $iphash = ip_hash($viewerIp);
        return (bool)db_one(
            'SELECT 1 FROM post_views WHERE post_id = ? AND ( (user_id IS NOT NULL AND user_id = ?) OR (user_id IS NULL AND ip_hash = ?) ) AND created_at >= ? LIMIT 1',
            [$postId, $viewerUserId, $iphash, $since]
        );
    }

    /* =============================
     * Conteos / agregaciones
     * ============================= */

    /** Cuenta vistas únicas de un post opcionalmente en un rango [start, end). */
    public static function postUniqueViews(int $postId, ?string $startUtc = null, ?string $endUtc = null): int
    {
        if ($startUtc === null && $endUtc === null) {
            return (int)db_one('SELECT COUNT(*) FROM post_views WHERE post_id = ?', [$postId]);
        }
        if ($startUtc !== null && $endUtc === null) {
            return (int)db_one('SELECT COUNT(*) FROM post_views WHERE post_id = ? AND created_at >= ?', [$postId, $startUtc]);
        }
        if ($startUtc === null && $endUtc !== null) {
            return (int)db_one('SELECT COUNT(*) FROM post_views WHERE post_id = ? AND created_at < ?', [$postId, $endUtc]);
        }
        return (int)db_one('SELECT COUNT(*) FROM post_views WHERE post_id = ? AND created_at >= ? AND created_at < ?', [$postId, $startUtc, $endUtc]);
    }

    /** Cuenta audiencia única (user o ip) de todos los posts de un autor en un rango. */
    public static function uniqueAudienceForAuthor(int $authorId, ?string $startUtc = null, ?string $endUtc = null): int
    {
        $conds = ['p.user_id = ?'];
        $params = [$authorId];
        if ($startUtc !== null) { $conds[] = 'pv.created_at >= ?'; $params[] = $startUtc; }
        if ($endUtc !== null)   { $conds[] = 'pv.created_at < ?';  $params[] = $endUtc; }
        $where = implode(' AND ', $conds);
        // Clave única por viewer: u:{user_id} o i:{ip_hash}
        $sql = 'SELECT COUNT(DISTINCT (CASE WHEN pv.user_id IS NULL THEN CONCAT("i:", pv.ip_hash) ELSE CONCAT("u:", pv.user_id) END))
                FROM post_views pv JOIN posts p ON p.id = pv.post_id WHERE '.$where;
        return (int)db_one($sql, $params);
    }

    /**
     * Devuelve top de posts por vistas únicas en la ventana más reciente.
     * @return array<int,array{post_id:int, unique_views:int}>
     */
    public static function topPostsByUniqueViews(int $limit = 20, int $windowHours = 48, bool $onlyActive = true): array
    {
        $since = date('Y-m-d H:i:s', time() - max(1, $windowHours) * 3600);
        $params = [$since, $limit];
        $sql = 'SELECT pv.post_id, COUNT(*) AS v
                FROM post_views pv JOIN posts p ON p.id = pv.post_id';
        $sql .= ' WHERE pv.created_at >= ?';
        if ($onlyActive) $sql .= ' AND p.status = "active"';
        $sql .= ' GROUP BY pv.post_id ORDER BY v DESC LIMIT ?';
        $rows = db_all($sql, $params);
        return array_map(fn($r) => ['post_id' => (int)$r['post_id'], 'unique_views' => (int)$r['v']], $rows);
    }

    /**
     * Serie temporal de vistas únicas por post, con granularidad 'hour'|'day'|'week' (últimos N).
     * @return array<int,array{period_start:string,count:int}>
     */
    public static function postTimeseries(int $postId, string $grain = 'day', int $n = 30): array
    {
        $grain = in_array($grain, ['hour','day','week'], true) ? $grain : 'day';
        $now = time();
        if ($grain === 'hour') {
            $start = date('Y-m-d H:00:00', $now - max(1, $n) * 3600);
            $fmt = '%Y-%m-%d %H:00:00';
            $group = 'DATE_FORMAT(created_at, "'.$fmt.'")';
        } elseif ($grain === 'week') {
            // Agrupar por semana ISO (lunes). Tomamos YEARWEEK(..., 1)
            $start = date('Y-m-d 00:00:00', $now - max(1, $n) * 7 * 86400);
            $group = 'STR_TO_DATE(CONCAT(YEARWEEK(created_at,1), "-1"), "%X%V-%w")';
        } else { // day
            $start = date('Y-m-d 00:00:00', $now - max(1, $n) * 86400);
            $fmt = '%Y-%m-%d 00:00:00';
            $group = 'DATE_FORMAT(created_at, "'.$fmt.'")';
        }
        $rows = db_all('SELECT '.$group.' AS period_start, COUNT(*) AS c FROM post_views WHERE post_id = ? AND created_at >= ? GROUP BY 1 ORDER BY 1 ASC', [
            $postId, $start
        ]);
        return array_map(fn($r) => ['period_start' => (string)$r['period_start'], 'count' => (int)$r['c']], $rows);
    }

    /* =============================
     * Limpieza / mantenimiento
     * ============================= */

    /**
     * Borra registros de vistas anteriores a $beforeUtc en lotes (para no bloquear demasiado).
     * Devuelve cuántos registros se borraron en esta invocación.
     */
    public static function prune(string $beforeUtc, int $batchLimit = 5000): int
    {
        db_exec('DELETE FROM post_views WHERE created_at < ? LIMIT '.$batchLimit, [$beforeUtc]);
        $deleted = (int)db_one('SELECT ROW_COUNT()');
        return max(0, $deleted);
    }
}
