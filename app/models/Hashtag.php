<?php
declare(strict_types=1);

/**
 * CoinSphere – Hashtag Model (Fase 1)
 *
 * Ubicación: /app/models/Hashtag.php
 * Dependencias: bootstrap.php (config), db.php (helpers), helpers.php (utils)
 * - db_*: db_row(), db_all(), db_one(), db_exec(), db_tx()
 * - utils: now_utc()
 *
 * Notas de esquema:
 * - En tu especificación los posts guardan `hashtags_json` (array de strings en minúsculas).
 * - Este modelo soporta **dos modos**:
 *   1) Sólo `posts.hashtags_json` (sin tablas extra).
 *   2) Modo normalizado opcional si existen tablas `hashtags` y `post_hashtags`:
 *        - hashtags: id, tag (UNIQUE, lowercase), posts_count, created_at
 *        - post_hashtags: post_id, hashtag_id, created_at
 *   Detecta automáticamente si existen y mantiene ambas vistas en sincronía.
 */

namespace App\Models;

use RuntimeException;

class Hashtag
{
    public int $id;
    public string $tag;           // en minúsculas, sin '#'
    public int $posts_count = 0;  // denormalizado (si existe tabla)
    public string $created_at;    // UTC

    private static ?bool $HAS_NORMALIZED = null; // cache de detección

    /* =============================
     * Detección de esquema
     * ============================= */
    public static function hasNormalizedTables(): bool
    {
        if (self::$HAS_NORMALIZED !== null) return self::$HAS_NORMALIZED;
        $q = 'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name IN (\'hashtags\', \'post_hashtags\')';
        $n = (int)db_one($q);
        self::$HAS_NORMALIZED = ($n >= 2);
        return self::$HAS_NORMALIZED;
    }

    /* =============================
     * Normalización y utilidades
     * ============================= */
    public static function normalize(string $raw): ?string
    {
        $t = strtolower(trim($raw));
        if ($t === '') return null;
        if ($t[0] === '#') $t = substr($t, 1);
        // Sólo letras, números y _ ; longitud 1..50
        if (!preg_match('/^[a-z0-9_]{1,50}$/', $t)) return null;
        return $t;
    }

    /** @param string|string[] $tags */
    public static function normalizeList($tags): array
    {
        $arr = is_array($tags) ? $tags : [$tags];
        $out = [];
        foreach ($arr as $t) {
            $n = self::normalize((string)$t);
            if ($n !== null) $out[$n] = true; // unique
        }
        return array_keys($out);
    }

    public static function fromRow(array $r): self
    {
        $h = new self();
        $h->id = (int)$r['id'];
        $h->tag = (string)$r['tag'];
        $h->posts_count = isset($r['posts_count']) ? (int)$r['posts_count'] : 0;
        $h->created_at = (string)$r['created_at'];
        return $h;
    }

    public static function findByTag(string $tag): ?self
    {
        $tag = self::normalize($tag) ?? '';
        if ($tag === '') return null;
        if (!self::hasNormalizedTables()) return null;
        $row = db_row('SELECT * FROM hashtags WHERE tag = ?', [$tag]);
        return $row ? self::fromRow($row) : null;
    }

    /* =============================
     * Operaciones sobre posts
     * ============================= */

    /** Obtiene la lista de hashtags del post desde posts.hashtags_json. */
    public static function tagsForPost(int $postId): array
    {
        $row = db_row('SELECT hashtags_json FROM posts WHERE id = ?', [$postId]);
        if (!$row) throw new RuntimeException('Post no encontrado.');
        $json = $row['hashtags_json'] ?? null;
        if ($json === null || $json === '') return [];
        $arr = json_decode((string)$json, true);
        return is_array($arr) ? array_values(array_unique(array_map('strval', $arr))) : [];
    }

    /** Reemplaza totalmente los hashtags de un post por $tags. Mantiene sincronía con tablas normalizadas si existen. */
    public static function replaceForPost(int $postId, array $tags): array
    {
        $new = self::normalizeList($tags);
        // JSON en posts
        db_exec('UPDATE posts SET hashtags_json = ? WHERE id = ?', [json_encode(array_values($new), JSON_UNESCAPED_UNICODE), $postId]);

        if (!self::hasNormalizedTables()) return $new;

        // Sincronizar tablas normalizadas
        return db_tx(function () use ($postId, $new) {
            // Hashtags actuales mapeados
            $rows = db_all('SELECT h.id, h.tag FROM post_hashtags ph JOIN hashtags h ON h.id = ph.hashtag_id WHERE ph.post_id = ?', [$postId]);
            $currentTags = [];
            foreach ($rows as $r) { $currentTags[(string)$r['tag']] = (int)$r['id']; }

            $toAdd = array_values(array_diff($new, array_keys($currentTags)));
            $toDel = array_values(array_diff(array_keys($currentTags), $new));

            // Borrar relaciones obsoletas
            if ($toDel) {
                $ids = [];
                foreach ($toDel as $tag) { $ids[] = $currentTags[$tag]; }
                $in = '('.implode(',', array_fill(0, count($ids), '?')).')';
                db_exec("DELETE FROM post_hashtags WHERE post_id = ? AND hashtag_id IN $in", array_merge([$postId], $ids));
                db_exec("UPDATE hashtags SET posts_count = GREATEST(posts_count - 1, 0) WHERE id IN $in", $ids);
            }

            // Agregar nuevas
            foreach ($toAdd as $tag) {
                $hid = self::ensureTagRow($tag);
                // Evitar duplicado por si acaso
                db_exec('INSERT IGNORE INTO post_hashtags (post_id, hashtag_id, created_at) VALUES (?, ?, ?)', [$postId, $hid, now_utc()]);
                db_exec('UPDATE hashtags SET posts_count = posts_count + 1 WHERE id = ?', [$hid]);
            }

            return $new;
        });
    }

    /** Añade uno o varios hashtags al post (union). Devuelve la lista final. */
    public static function addToPost(int $postId, $tags): array
    {
        $add = self::normalizeList($tags);
        if (!$add) return self::tagsForPost($postId);
        $current = self::tagsForPost($postId);
        $final = array_values(array_unique(array_merge($current, $add)));
        return self::replaceForPost($postId, $final);
    }

    /** Elimina hashtags del post (si existen). Devuelve la lista final. */
    public static function removeFromPost(int $postId, $tags): array
    {
        $rm = self::normalizeList($tags);
        if (!$rm) return self::tagsForPost($postId);
        $current = self::tagsForPost($postId);
        $final = array_values(array_diff($current, $rm));
        return self::replaceForPost($postId, $final);
    }

    /* =============================
     * Consultas por tag
     * ============================= */

    /** Lista posts con un hashtag. Orden: más recientes. */
    public static function postsByTag(string $tag, int $limit = 30, int $offset = 0): array
    {
        $t = self::normalize($tag);
        if (!$t) return [];
        if (self::hasNormalizedTables()) {
            $rows = db_all(
                'SELECT p.* FROM post_hashtags ph JOIN hashtags h ON h.id = ph.hashtag_id JOIN posts p ON p.id = ph.post_id
                 WHERE h.tag = ? AND p.status = "active" ORDER BY p.id DESC LIMIT ? OFFSET ?',
                [$t, $limit, $offset]
            );
            return $rows; // devuelve filas de posts; el controlador puede mapear a Post::fromRow()
        }
        // Fallback: LIKE contra JSON (aproxima bien buscando "\"tag\"")
        $needle = '"'.addslashes($t).'"';
        return db_all('SELECT * FROM posts WHERE status = "active" AND hashtags_json LIKE ? ORDER BY id DESC LIMIT ? OFFSET ?', ['%'.$needle.'%', $limit, $offset]);
    }

    /** Top hashtags populares en una ventana reciente. */
    public static function popular(int $limit = 20, int $windowDays = 30): array
    {
        if (self::hasNormalizedTables()) {
            $since = date('Y-m-d H:i:s', time() - max(1, $windowDays) * 86400);
            $rows = db_all(
                'SELECT h.tag, COUNT(*) AS c
                 FROM post_hashtags ph JOIN hashtags h ON h.id = ph.hashtag_id
                 JOIN posts p ON p.id = ph.post_id
                 WHERE p.status = "active" AND p.created_at >= ?
                 GROUP BY h.tag
                 ORDER BY c DESC, h.tag ASC
                 LIMIT ?',
                [$since, $limit]
            );
            return array_map(fn($r) => ['tag' => (string)$r['tag'], 'count' => (int)$r['c']], $rows);
        }
        // Fallback: scan de posts recientes y conteo en PHP (suficiente para inicio)
        $since = date('Y-m-d H:i:s', time() - max(1, $windowDays) * 86400);
        $rows = db_all('SELECT hashtags_json FROM posts WHERE status = "active" AND created_at >= ? ORDER BY id DESC LIMIT 2000', [$since]);
        $cnt = [];
        foreach ($rows as $r) {
            $arr = $r['hashtags_json'] ? json_decode((string)$r['hashtags_json'], true) : [];
            if (!is_array($arr)) continue;
            foreach ($arr as $t) {
                $n = self::normalize((string)$t);
                if (!$n) continue;
                $cnt[$n] = ($cnt[$n] ?? 0) + 1;
            }
        }
        arsort($cnt);
        $out = [];
        foreach (array_slice(array_keys($cnt), 0, $limit) as $t) {
            $out[] = ['tag' => $t, 'count' => $cnt[$t]];
        }
        return $out;
    }

    /** Hashtags en tendencia en ventana (horas), ordenado por frecuencia. */
    public static function trending(int $limit = 20, int $windowHours = 48): array
    {
        if (self::hasNormalizedTables()) {
            $since = date('Y-m-d H:i:s', time() - max(1, $windowHours) * 3600);
            $rows = db_all(
                'SELECT h.tag, COUNT(*) AS c
                 FROM post_hashtags ph
                 JOIN hashtags h ON h.id = ph.hashtag_id
                 JOIN posts p ON p.id = ph.post_id
                 WHERE p.status = "active" AND ph.created_at >= ?
                 GROUP BY h.tag
                 ORDER BY c DESC
                 LIMIT ?',
                [$since, $limit]
            );
            return array_map(fn($r) => ['tag' => (string)$r['tag'], 'count' => (int)$r['c']], $rows);
        }
        // Fallback: posts recientes
        $since = date('Y-m-d H:i:s', time() - max(1, $windowHours) * 3600);
        $rows = db_all('SELECT hashtags_json FROM posts WHERE status = "active" AND created_at >= ? ORDER BY id DESC LIMIT 2000', [$since]);
        $cnt = [];
        foreach ($rows as $r) {
            $arr = $r['hashtags_json'] ? json_decode((string)$r['hashtags_json'], true) : [];
            if (!is_array($arr)) continue;
            foreach ($arr as $t) {
                $n = self::normalize((string)$t);
                if (!$n) continue;
                $cnt[$n] = ($cnt[$n] ?? 0) + 1;
            }
        }
        arsort($cnt);
        $out = [];
        foreach (array_slice(array_keys($cnt), 0, $limit) as $t) {
            $out[] = ['tag' => $t, 'count' => $cnt[$t]];
        }
        return $out;
    }

    /** Sugerencias por prefijo (autocomplete). */
    public static function suggest(string $prefix, int $limit = 10): array
    {
        $p = self::normalize($prefix ?? '');
        if ($p === null) return [];
        if (self::hasNormalizedTables()) {
            $rows = db_all('SELECT tag FROM hashtags WHERE tag LIKE ? ORDER BY posts_count DESC, tag ASC LIMIT ?', [$p.'%', $limit]);
            return array_map(fn($r) => (string)$r['tag'], $rows);
        }
        // Fallback: top recientes y filtrar por prefijo
        $popular = self::popular(200, 90); // muestra amplia
        $out = [];
        foreach ($popular as $row) {
            if (strpos($row['tag'], $p) === 0) { $out[] = $row['tag']; }
            if (count($out) >= $limit) break;
        }
        return $out;
    }

    /* =============================
     * Soporte a tablas normalizadas
     * ============================= */

    /** Crea o devuelve id de una fila en `hashtags`. */
    public static function ensureTagRow(string $tag): int
    {
        if (!self::hasNormalizedTables()) throw new RuntimeException('Tabla hashtags no disponible.');
        $t = self::normalize($tag);
        if (!$t) throw new RuntimeException('Hashtag inválido.');
        $row = db_row('SELECT id FROM hashtags WHERE tag = ? LIMIT 1', [$t]);
        if ($row) return (int)$row['id'];
        db_exec('INSERT INTO hashtags (tag, posts_count, created_at) VALUES (?, 0, ?)', [$t, now_utc()]);
        return (int)db_one('SELECT LAST_INSERT_ID()');
    }

    /** Sincroniza `post_hashtags` a partir de posts.hashtags_json para un post (útil tras migraciones). */
    public static function resyncPostMap(int $postId): void
    {
        if (!self::hasNormalizedTables()) return;
        $tags = self::tagsForPost($postId);
        self::replaceForPost($postId, $tags);
    }

    /** Sincroniza masivo todos los posts. Cuidado con coste; úsalo en una migración puntual. */
    public static function resyncAllPosts(int $batch = 1000): int
    {
        if (!self::hasNormalizedTables()) return 0;
        $lastId = 0; $count = 0;
        while (true) {
            $rows = db_all('SELECT id FROM posts WHERE id > ? ORDER BY id ASC LIMIT ?', [$lastId, $batch]);
            if (!$rows) break;
            foreach ($rows as $r) {
                self::resyncPostMap((int)$r['id']);
                $lastId = (int)$r['id'];
                $count++;
            }
        }
        return $count;
    }
}
