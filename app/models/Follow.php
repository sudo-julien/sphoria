<?php
declare(strict_types=1);

/**
 * CoinSphere – Follow Model (Fase 1)
 *
 * Ubicación: /app/models/Follow.php
 * Dependencias: bootstrap.php (config), db.php (helpers), helpers.php (utils)
 * - db_*: db_row(), db_all(), db_one(), db_exec(), db_tx()
 * - utils: now_utc()
 *
 * Tabla: follows (follower_id, followed_id, created_at)
 */

namespace App\Models;

use RuntimeException;

class Follow
{
    /* =============================
     * Acciones básicas
     * ============================= */

    /**
     * Sigue a un usuario. Idempotente (no duplica).
     * @return bool true si se creó, false si ya existía o inválido
     */
    public static function follow(int $followerId, int $followedId): bool
    {
        if ($followerId === $followedId) return false;
        if (!self::userExists($followerId) || !self::userExists($followedId)) {
            throw new RuntimeException('Usuario no existe.');
        }
        $exists = (bool)db_one('SELECT 1 FROM follows WHERE follower_id = ? AND followed_id = ? LIMIT 1', [$followerId, $followedId]);
        if ($exists) return false;
        db_exec('INSERT INTO follows (follower_id, followed_id, created_at) VALUES (?, ?, ?)', [$followerId, $followedId, now_utc()]);
        return true;
    }

    /**
     * Deja de seguir. Idempotente (no falla si no existía).
     */
    public static function unfollow(int $followerId, int $followedId): bool
    {
        db_exec('DELETE FROM follows WHERE follower_id = ? AND followed_id = ?', [$followerId, $followedId]);
        return true;
    }

    /**
     * Cambia estado: si seguía, deja de seguir; si no, sigue.
     * @return array{status:'followed'|'unfollowed'}
     */
    public static function toggle(int $followerId, int $followedId): array
    {
        $exists = (bool)db_one('SELECT 1 FROM follows WHERE follower_id = ? AND followed_id = ? LIMIT 1', [$followerId, $followedId]);
        if ($exists) {
            self::unfollow($followerId, $followedId);
            return ['status' => 'unfollowed'];
        }
        self::follow($followerId, $followedId);
        return ['status' => 'followed'];
    }

    public static function isFollowing(int $followerId, int $followedId): bool
    {
        return (bool)db_one('SELECT 1 FROM follows WHERE follower_id = ? AND followed_id = ? LIMIT 1', [$followerId, $followedId]);
    }

    /* =============================
     * Conteos
     * ============================= */

    public static function followersCount(int $userId): int
    {
        return (int)db_one('SELECT COUNT(*) FROM follows WHERE followed_id = ?', [$userId]);
    }

    public static function followingCount(int $userId): int
    {
        return (int)db_one('SELECT COUNT(*) FROM follows WHERE follower_id = ?', [$userId]);
    }

    /* =============================
     * Listas
     * ============================= */

    /** @return array<int,array{user_id:int,created_at:string}> */
    public static function followers(int $userId, int $limit = 50, int $offset = 0): array
    {
        $rows = db_all('SELECT follower_id AS user_id, created_at FROM follows WHERE followed_id = ? ORDER BY created_at DESC LIMIT ? OFFSET ?', [$userId, $limit, $offset]);
        return array_map(fn($r) => ['user_id' => (int)$r['user_id'], 'created_at' => (string)$r['created_at']], $rows);
    }

    /** @return array<int,array{user_id:int,created_at:string}> */
    public static function following(int $userId, int $limit = 50, int $offset = 0): array
    {
        $rows = db_all('SELECT followed_id AS user_id, created_at FROM follows WHERE follower_id = ? ORDER BY created_at DESC LIMIT ? OFFSET ?', [$userId, $limit, $offset]);
        return array_map(fn($r) => ['user_id' => (int)$r['user_id'], 'created_at' => (string)$r['created_at']], $rows);
    }

    /** @return int[] IDs que ambos (a y b) siguen en común */
    public static function mutuals(int $a, int $b, int $limit = 50): array
    {
        $rows = db_all(
            'SELECT f1.followed_id AS uid
             FROM follows f1
             JOIN follows f2 ON f2.followed_id = f1.followed_id AND f2.follower_id = ?
             WHERE f1.follower_id = ?
             ORDER BY uid ASC
             LIMIT ?',
            [$b, $a, $limit]
        );
        return array_map(fn($r) => (int)$r['uid'], $rows);
    }

    /* =============================
     * Sugerencias (heurística simple)
     * ============================= */

    /**
     * Sugiere cuentas para seguir basadas en "seguido por tus seguidos" (mutuos), dando preferencia a verified/creator.
     * Excluye: tú mismo y usuarios que ya sigues.
     * Devuelve IDs ordenados por score.
     * @return array<int,int> lista de user_id
     */
    public static function suggestForUser(int $userId, int $limit = 20): array
    {
        // Nota: esta consulta es una heurística simple y puede ajustarse con índices/materializadas.
        $rows = db_all(
            'SELECT u.id AS uid,
                    SUM(1) AS mutual_count,
                    MAX(u.verified) AS v,
                    MAX(u.creator) AS c
             FROM follows f_my
             JOIN follows f_others ON f_others.follower_id = f_my.followed_id
             JOIN users u ON u.id = f_others.followed_id
             WHERE f_my.follower_id = ?
               AND u.id <> ?
               AND NOT EXISTS (
                   SELECT 1 FROM follows fx WHERE fx.follower_id = ? AND fx.followed_id = u.id
               )
             GROUP BY u.id
             ORDER BY (v*2 + c*1) DESC, mutual_count DESC, u.id DESC
             LIMIT ?',
            [$userId, $userId, $userId, $limit]
        );
        return array_map(fn($r) => (int)$r['uid'], $rows);
    }

    /* =============================
     * Utilidades
     * ============================= */

    public static function userExists(int $userId): bool
    {
        return (bool)db_one('SELECT 1 FROM users WHERE id = ?', [$userId]);
    }
}
