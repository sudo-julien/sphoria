<?php
declare(strict_types=1);

/**
 * CoinSphere – Post Model (Fase 1)
 *
 * Ubicación: /app/models/Post.php
 * Dependencias: bootstrap.php (config), db.php (helpers), helpers.php (utils)
 * - db_*: db_row(), db_all(), db_one(), db_exec(), db_run(), db_tx()
 * - utils: now_utc(), extract_hashtags(), ip_hash()
 */

namespace App\Models;

use RuntimeException;

class Post
{
    public int $id;
    public ?int $community_id;   // null = feed general
    public int $user_id;
    public string $title;
    public string $body;
    /** @var array<int,array{path:string,size?:string,width?:int,height?:int}> */
    public array $images = [];
    /** @var string[] */
    public array $hashtags = [];
    public int $views = 0;
    public int $likes = 0;
    public int $dislikes = 0;
    public bool $is_promoted = false;
    public ?string $promoted_until = null; // UTC
    public string $status = 'active';       // active|removed|under_review
    public string $created_at;              // UTC
    public string $updated_at;              // UTC

    /* =============================
     * Hydratación
     * ============================= */
    public static function fromRow(array $row): self
    {
        $p = new self();
        $p->id             = (int)$row['id'];
        $p->community_id   = $row['community_id'] !== null ? (int)$row['community_id'] : null;
        $p->user_id        = (int)$row['user_id'];
        $p->title          = (string)$row['title'];
        $p->body           = (string)$row['body'];
        $p->images         = $row['images_json'] ? (json_decode((string)$row['images_json'], true) ?: []) : [];
        $p->hashtags       = $row['hashtags_json'] ? (json_decode((string)$row['hashtags_json'], true) ?: []) : [];
        $p->views          = (int)$row['views'];
        $p->likes          = (int)$row['likes'];
        $p->dislikes       = (int)$row['dislikes'];
        $p->is_promoted    = (bool)$row['is_promoted'];
        $p->promoted_until = $row['promoted_until'] !== null ? (string)$row['promoted_until'] : null;
        $p->status         = (string)$row['status'];
        $p->created_at     = (string)$row['created_at'];
        $p->updated_at     = (string)$row['updated_at'];
        return $p;
    }

    public static function find(int $id): ?self
    {
        $row = db_row('SELECT * FROM posts WHERE id = ?', [$id]);
        return $row ? self::fromRow($row) : null;
    }

    /* =============================
     * Creación / Edición
     * ============================= */

    /**
     * Crea un nuevo post. $data requiere: user_id, title, body. community_id e imágenes opcionales.
     * Las hashtags se extraen automáticamente de title+body si no se pasan.
     * @param array{user_id:int, title:string, body:string, community_id?:int|null, images?:array, hashtags?:array} $data
     */
    public static function create(array $data): self
    {
        $user_id = (int)$data['user_id'];
        $title   = trim((string)$data['title']);
        $body    = trim((string)$data['body']);
        $community_id = array_key_exists('community_id', $data)
            ? ($data['community_id'] !== null ? (int)$data['community_id'] : null)
            : null;
        $images  = isset($data['images']) && is_array($data['images']) ? array_values($data['images']) : [];
        $hashtags = isset($data['hashtags']) && is_array($data['hashtags']) ? array_values($data['hashtags']) : [];

        if ($title === '' && $body === '') {
            throw new RuntimeException('El post no puede estar vacío.');
        }
        if (mb_strlen($title) > 160) {
            throw new RuntimeException('Título demasiado largo (máx 160).');
        }

        if (!$hashtags) {
            $hashtags = array_values(array_unique(array_map('strtolower', extract_hashtags($title.' '.$body))));
        }

        $now = now_utc();
        db_exec('INSERT INTO posts (community_id, user_id, title, body, images_json, hashtags_json, views, likes, dislikes, is_promoted, promoted_until, status, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, 0, 0, 0, 0, NULL, "active", ?, ?)', [
            $community_id,
            $user_id,
            $title,
            $body,
            json_encode($images),
            json_encode($hashtags),
            $now,
            $now,
        ]);
        $id = (int)db_one('SELECT LAST_INSERT_ID()');
        $row = db_row('SELECT * FROM posts WHERE id = ?', [$id]);
        if (!$row) {
            throw new RuntimeException('No se pudo crear el post.');
        }
        // Marcar cooldown del autor (User::markPosted) desde el controlador tras crear.
        return self::fromRow($row);
    }

    /**
     * Actualiza contenido del post (solo si owner o admin lo permite en controlador).
     * @param array{title?:string, body?:string, images?:array, hashtags?:array, status?:string} $data
     */
    public function updateContent(array $data): bool
    {
        $fields = [];
        $params = [];

        if (array_key_exists('title', $data)) {
            $title = trim((string)$data['title']);
            if (mb_strlen($title) > 160) {
                throw new RuntimeException('Título demasiado largo (máx 160).');
            }
            $fields[] = 'title = ?';
            $params[] = $title;
            $this->title = $title;
        }
        if (array_key_exists('body', $data)) {
            $body = trim((string)$data['body']);
            $fields[] = 'body = ?';
            $params[] = $body;
            $this->body = $body;
        }
        if (array_key_exists('images', $data) && is_array($data['images'])) {
            $images = array_values($data['images']);
            $fields[] = 'images_json = ?';
            $params[] = json_encode($images);
            $this->images = $images;
        }
        if (array_key_exists('hashtags', $data) && is_array($data['hashtags'])) {
            $hashtags = array_values(array_unique(array_map('strtolower', $data['hashtags'])));
            $fields[] = 'hashtags_json = ?';
            $params[] = json_encode($hashtags);
            $this->hashtags = $hashtags;
        } elseif (isset($data['title']) || isset($data['body'])) {
            // Re-extraer si cambió el texto y no vinieron hashtags manuales
            $hashtags = array_values(array_unique(array_map('strtolower', extract_hashtags(($data['title'] ?? $this->title).' '.($data['body'] ?? $this->body)))));
            $fields[] = 'hashtags_json = ?';
            $params[] = json_encode($hashtags);
            $this->hashtags = $hashtags;
        }
        if (array_key_exists('status', $data)) {
            $st = (string)$data['status'];
            if (!in_array($st, ['active','removed','under_review'], true)) {
                throw new RuntimeException('Estado inválido.');
            }
            $fields[] = 'status = ?';
            $params[] = $st;
            $this->status = $st;
        }

        if (!$fields) return true;
        $fields[] = 'updated_at = ?';
        $params[] = now_utc();
        $params[] = $this->id;

        $sql = 'UPDATE posts SET '.implode(', ', $fields).' WHERE id = ?';
        db_exec($sql, $params);
        return true;
    }

    public function softRemove(): void
    {
        db_exec('UPDATE posts SET status = "removed", updated_at = ? WHERE id = ?', [now_utc(), $this->id]);
        $this->status = 'removed';
    }

    /* =============================
     * Vistas únicas
     * ============================= */

    /**
     * Registra una vista única. Retorna true si incrementó el contador.
     * La unicidad se evalúa por usuario (si hay sesión) o por ip_hash dentro de una ventana (default 6h).
     */
    public function recordView(?int $viewerUserId, string $viewerIp): bool
    {
        $windowHours = (int)(config('app.view_unique_hours') ?? 6);
        $since = date('Y-m-d H:i:s', time() - max(1, $windowHours) * 3600);
        $iphash = ip_hash($viewerIp);

        // ¿Ya existe registro reciente?
        $exists = db_one(
            'SELECT 1 FROM post_views WHERE post_id = ? AND ( (user_id IS NOT NULL AND user_id = ?) OR (user_id IS NULL AND ip_hash = ?) ) AND created_at >= ? LIMIT 1',
            [$this->id, $viewerUserId, $iphash, $since]
        );
        if ($exists) return false;

        db_tx(function () use ($viewerUserId, $iphash) {
            db_exec('INSERT INTO post_views (post_id, user_id, ip_hash, created_at) VALUES (?, ?, ?, ?)', [
                $this->id,
                $viewerUserId,
                $iphash,
                now_utc(),
            ]);
            db_exec('UPDATE posts SET views = views + 1 WHERE id = ?', [$this->id]);
        });

        $this->views++;
        return true;
    }

    /* =============================
     * Reacciones (like / dislike)
     * ============================= */

    /**
     * Agrega o cambia reacción. Si repite la misma, la quita (toggle).
     * @return array{status:string, likes:int, dislikes:int}
     */
    public function react(int $userId, string $type): array
    {
        $type = $type === 'dislike' ? 'dislike' : 'like';

        return db_tx(function () use ($userId, $type) {
            $row = db_row('SELECT id, type FROM post_reactions WHERE post_id = ? AND user_id = ? LIMIT 1', [$this->id, $userId]);

            if ($row) {
                if ($row['type'] === $type) {
                    // Toggle off
                    db_exec('DELETE FROM post_reactions WHERE id = ?', [$row['id']]);
                    if ($type === 'like') {
                        db_exec('UPDATE posts SET likes = GREATEST(0, likes - 1) WHERE id = ?', [$this->id]);
                        $this->likes = max(0, $this->likes - 1);
                    } else {
                        db_exec('UPDATE posts SET dislikes = GREATEST(0, dislikes - 1) WHERE id = ?', [$this->id]);
                        $this->dislikes = max(0, $this->dislikes - 1);
                    }
                    return ['status' => 'cleared', 'likes' => $this->likes, 'dislikes' => $this->dislikes];
                }
                // Cambiar tipo
                db_exec('UPDATE post_reactions SET type = ?, created_at = ? WHERE id = ?', [$type, now_utc(), $row['id']]);
                if ($type === 'like') {
                    db_exec('UPDATE posts SET likes = likes + 1, dislikes = GREATEST(0, dislikes - 1) WHERE id = ?', [$this->id]);
                    $this->likes++;
                    $this->dislikes = max(0, $this->dislikes - 1);
                } else {
                    db_exec('UPDATE posts SET dislikes = dislikes + 1, likes = GREATEST(0, likes - 1) WHERE id = ?', [$this->id]);
                    $this->dislikes++;
                    $this->likes = max(0, $this->likes - 1);
                }
                return ['status' => 'switched', 'likes' => $this->likes, 'dislikes' => $this->dislikes];
            }

            // Insertar nueva reacción
            db_exec('INSERT INTO post_reactions (post_id, user_id, type, created_at) VALUES (?, ?, ?, ?)', [
                $this->id,
                $userId,
                $type,
                now_utc(),
            ]);
            if ($type === 'like') {
                db_exec('UPDATE posts SET likes = likes + 1 WHERE id = ?', [$this->id]);
                $this->likes++;
            } else {
                db_exec('UPDATE posts SET dislikes = dislikes + 1 WHERE id = ?', [$this->id]);
                $this->dislikes++;
            }

            return ['status' => 'added', 'likes' => $this->likes, 'dislikes' => $this->dislikes];
        });
    }

    public function commentCount(): int
    {
        return (int)db_one('SELECT COUNT(*) FROM comments WHERE post_id = ?', [$this->id]);
    }

    /* =============================
     * Promoción (mock Fase 1)
     * ============================= */

    /**
     * Activa promoción hasta ahora + $hours horas. (Normalmente lo hará /api/pay_promote_post.php)
     */
    public function promoteForHours(int $hours): void
    {
        $hours = max(1, $hours);
        $until = date('Y-m-d H:i:s', time() + $hours * 3600);
        db_exec('UPDATE posts SET is_promoted = 1, promoted_until = ?, updated_at = ? WHERE id = ?', [$until, now_utc(), $this->id]);
        $this->is_promoted = true;
        $this->promoted_until = $until;
    }

    public function expirePromotion(): void
    {
        db_exec('UPDATE posts SET is_promoted = 0, promoted_until = NULL, updated_at = ? WHERE id = ?', [now_utc(), $this->id]);
        $this->is_promoted = false;
        $this->promoted_until = null;
    }

    /* =============================
     * Listados / Feed
     * ============================= */

    /** @return self[] */
    public static function latest(int $limit = 20, ?int $communityId = null): array
    {
        $sql = 'SELECT * FROM posts WHERE status = "active"';
        $params = [];
        if ($communityId !== null) {
            $sql .= ' AND community_id = ?';
            $params[] = $communityId;
        }
        $sql .= ' ORDER BY id DESC LIMIT ?';
        $params[] = $limit;
        $rows = db_all($sql, $params);
        return array_map([self::class, 'fromRow'], $rows);
    }

    /** @return self[] */
    public static function promotedNow(int $limit = 10): array
    {
        $rows = db_all('SELECT * FROM posts WHERE status = "active" AND is_promoted = 1 AND promoted_until > ? ORDER BY promoted_until DESC LIMIT ?', [
            now_utc(),
            $limit,
        ]);
        return array_map([self::class, 'fromRow'], $rows);
    }

    /** @return self[] */
    public static function byUser(int $userId, int $limit = 20): array
    {
        $rows = db_all('SELECT * FROM posts WHERE user_id = ? AND status <> "removed" ORDER BY id DESC LIMIT ?', [$userId, $limit]);
        return array_map([self::class, 'fromRow'], $rows);
    }

    /** Búsqueda simple por hashtag o texto */
    public static function search(string $q, int $limit = 50): array
    {
        $q = trim($q);
        if ($q === '') return [];
        if (str_starts_with($q, '#')) {
            $tag = strtolower(ltrim($q, '#'));
            $rows = db_all('SELECT * FROM posts WHERE status = "active" AND JSON_CONTAINS(hashtags_json, \"\"?\"\") ORDER BY id DESC LIMIT ?', [$tag, $limit]);
        } else {
            $like = '%'.$q.'%';
            $rows = db_all('SELECT * FROM posts WHERE status = "active" AND (title LIKE ? OR body LIKE ?) ORDER BY id DESC LIMIT ?', [$like, $like, $limit]);
        }
        return array_map([self::class, 'fromRow'], $rows);
    }

    /* =============================
     * Trending (cálculo simple – el cron podrá usar algo similar)
     * ============================= */

    /** @return array<int,array{post:self,score:float}> */
    public static function trending(int $limit = 20): array
    {
        // Ventana de 48h con decaimiento – parámetros básicos
        $since = date('Y-m-d H:i:s', time() - 48 * 3600);
        $rows = db_all('SELECT * FROM posts WHERE status = "active" AND created_at >= ? ORDER BY id DESC LIMIT 500', [$since]);
        $items = [];
        foreach ($rows as $r) {
            $p = self::fromRow($r);
            $score = self::computeTrendScore($p);
            $items[] = ['post' => $p, 'score' => $score];
        }
        usort($items, fn($a,$b) => $b['score'] <=> $a['score']);
        return array_slice($items, 0, $limit);
    }

    public static function computeTrendScore(self $p): float
    {
        // w1 vistas únicas, w2 reacciones netas; penalización por horas
        $w1 = 1.0; $w2 = 4.0;
        $ageHrs = max(1.0, (time() - strtotime($p->created_at)) / 3600.0);
        $raw = $p->views * $w1 + ($p->likes - $p->dislikes) * $w2;
        return $raw / pow($ageHrs, 1.2);
    }

    /* =============================
     * Utilidades
     * ============================= */

    public function isOwnedBy(int $userId): bool
    {
        return $this->user_id === $userId;
    }

    public function toPublicArray(): array
    {
        return [
            'id' => $this->id,
            'community_id' => $this->community_id,
            'user_id' => $this->user_id,
            'title' => $this->title,
            'body' => $this->body,
            'images' => $this->images,
            'hashtags' => $this->hashtags,
            'views' => $this->views,
            'likes' => $this->likes,
            'dislikes' => $this->dislikes,
            'is_promoted' => $this->is_promoted,
            'promoted_until' => $this->promoted_until,
            'status' => $this->status,
            'created_at' => $this->created_at,
        ];
    }
}
