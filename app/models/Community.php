<?php
declare(strict_types=1);

/**
 * CoinSphere – Community Model (Fase 1)
 *
 * Ubicación: /app/models/Community.php
 * Dependencias: bootstrap.php (config), db.php (helpers), helpers.php (utils)
 * - db_*: db_row(), db_all(), db_one(), db_exec(), db_run(), db_tx()
 * - utils: now_utc(), slugify()
 */

namespace App\Models;

use RuntimeException;

class Community
{
    public int $id;
    public int $owner_id;
    public ?string $title_es = null;
    public ?string $title_en = null;
    public ?string $desc_es = null;
    public ?string $desc_en = null;
    public string $category = 'OTRO'; // ETH|SOL|MATIC|XRP|DOT|BTC|OTRO
    public string $slug;              // único
    public bool $is_promoted = false;
    public ?string $promoted_until = null; // UTC
    public string $created_at;            // UTC

    /* =============================
     * Hydratación
     * ============================= */
    public static function fromRow(array $row): self
    {
        $c = new self();
        $c->id              = (int)$row['id'];
        $c->owner_id        = (int)$row['owner_id'];
        $c->title_es        = $row['title_es'] !== null ? (string)$row['title_es'] : null;
        $c->title_en        = $row['title_en'] !== null ? (string)$row['title_en'] : null;
        $c->desc_es         = $row['desc_es'] !== null ? (string)$row['desc_es'] : null;
        $c->desc_en         = $row['desc_en'] !== null ? (string)$row['desc_en'] : null;
        $c->category        = (string)$row['category'];
        $c->slug            = (string)$row['slug'];
        $c->is_promoted     = (bool)$row['is_promoted'];
        $c->promoted_until  = $row['promoted_until'] !== null ? (string)$row['promoted_until'] : null;
        $c->created_at      = (string)$row['created_at'];
        return $c;
    }

    public static function find(int $id): ?self
    {
        $row = db_row('SELECT * FROM communities WHERE id = ?', [$id]);
        return $row ? self::fromRow($row) : null;
    }

    public static function findBySlug(string $slug): ?self
    {
        $row = db_row('SELECT * FROM communities WHERE slug = ?', [$slug]);
        return $row ? self::fromRow($row) : null;
    }

    /* =============================
     * Creación / Edición
     * ============================= */

    /**
     * Crea una comunidad y asigna owner en community_admins.
     * @param array{owner_id:int, title_es?:string|null, title_en?:string|null, desc_es?:string|null, desc_en?:string|null, category?:string|null, slug?:string|null} $data
     */
    public static function create(array $data): self
    {
        $owner_id = (int)$data['owner_id'];
        $title_es = isset($data['title_es']) ? self::sanitizeTitle($data['title_es']) : null;
        $title_en = isset($data['title_en']) ? self::sanitizeTitle($data['title_en']) : null;
        if (($title_es === null || $title_es === '') && ($title_en === null || $title_en === '')) {
            throw new RuntimeException('La comunidad necesita al menos un título (ES o EN).');
        }
        $cat = self::normalizeCategory($data['category'] ?? 'OTRO');

        $baseTitle = $title_es ?: $title_en ?: 'comunidad';
        $baseSlug  = isset($data['slug']) && $data['slug'] !== '' ? (string)$data['slug'] : slugify($baseTitle);
        $slug = self::ensureUniqueSlug($baseSlug);

        $now = now_utc();
        return db_tx(function () use ($owner_id, $title_es, $title_en, $data, $cat, $slug, $now) {
            db_exec('INSERT INTO communities (owner_id, title_es, title_en, desc_es, desc_en, category, slug, is_promoted, promoted_until, created_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, 0, NULL, ?)', [
                $owner_id,
                $title_es,
                $title_en,
                $data['desc_es'] ?? null,
                $data['desc_en'] ?? null,
                $cat,
                $slug,
                $now,
            ]);
            $id = (int)db_one('SELECT LAST_INSERT_ID()');

            // Asegurar registro de owner en community_admins (rol: owner)
            db_exec('INSERT INTO community_admins (community_id, user_id, role) VALUES (?, ?, "owner")', [$id, $owner_id]);

            $row = db_row('SELECT * FROM communities WHERE id = ?', [$id]);
            if (!$row) throw new RuntimeException('No se pudo crear la comunidad.');
            return self::fromRow($row);
        });
    }

    /**
     * Actualiza títulos, descripciones y/o categoría. (No cambia slug a menos que se indique)
     * @param array{title_es?:string|null, title_en?:string|null, desc_es?:string|null, desc_en?:string|null, category?:string|null, slug?:string|null} $data
     */
    public function updateInfo(array $data): bool
    {
        $fields = [];
        $params = [];

        if (array_key_exists('title_es', $data)) {
            $title = $data['title_es'] !== null ? self::sanitizeTitle((string)$data['title_es']) : null;
            $fields[] = 'title_es = ?';
            $params[] = $title;
            $this->title_es = $title;
        }
        if (array_key_exists('title_en', $data)) {
            $title = $data['title_en'] !== null ? self::sanitizeTitle((string)$data['title_en']) : null;
            $fields[] = 'title_en = ?';
            $params[] = $title;
            $this->title_en = $title;
        }
        if (array_key_exists('desc_es', $data)) {
            $desc = $data['desc_es'] !== null ? trim((string)$data['desc_es']) : null;
            $fields[] = 'desc_es = ?';
            $params[] = $desc;
            $this->desc_es = $desc;
        }
        if (array_key_exists('desc_en', $data)) {
            $desc = $data['desc_en'] !== null ? trim((string)$data['desc_en']) : null;
            $fields[] = 'desc_en = ?';
            $params[] = $desc;
            $this->desc_en = $desc;
        }
        if (array_key_exists('category', $data)) {
            $cat = self::normalizeCategory((string)$data['category']);
            $fields[] = 'category = ?';
            $params[] = $cat;
            $this->category = $cat;
        }
        if (array_key_exists('slug', $data) && $data['slug'] !== null) {
            $newSlug = self::ensureUniqueSlug((string)$data['slug'], $this->id);
            $fields[] = 'slug = ?';
            $params[] = $newSlug;
            $this->slug = $newSlug;
        }

        if (!$fields) return true;
        $params[] = $this->id;
        $sql = 'UPDATE communities SET '.implode(', ', $fields).' WHERE id = ?';
        db_exec($sql, $params);
        return true;
    }

    /* =============================
     * Promoción (mock Fase 1)
     * ============================= */

    public function promoteForHours(int $hours): void
    {
        $hours = max(1, $hours);
        $until = date('Y-m-d H:i:s', time() + $hours * 3600);
        db_exec('UPDATE communities SET is_promoted = 1, promoted_until = ? WHERE id = ?', [$until, $this->id]);
        $this->is_promoted = true;
        $this->promoted_until = $until;
    }

    public function expirePromotion(): void
    {
        db_exec('UPDATE communities SET is_promoted = 0, promoted_until = NULL WHERE id = ?', [$this->id]);
        $this->is_promoted = false;
        $this->promoted_until = null;
    }

    /* =============================
     * Roles locales (owner / moderator)
     * ============================= */

    public function isOwner(int $userId): bool
    {
        if ($this->owner_id === $userId) return true;
        $r = db_one('SELECT 1 FROM community_admins WHERE community_id = ? AND user_id = ? AND role = "owner"', [$this->id, $userId]);
        return (bool)$r;
    }

    public function isModerator(int $userId): bool
    {
        $r = db_one('SELECT 1 FROM community_admins WHERE community_id = ? AND user_id = ? AND role = "moderator"', [$this->id, $userId]);
        return (bool)$r;
    }

    public function isAdmin(int $userId): bool
    {
        return $this->isOwner($userId) || $this->isModerator($userId);
    }

    /** @return array<int,array{user_id:int,role:string}> */
    public function admins(): array
    {
        $rows = db_all('SELECT user_id, role FROM community_admins WHERE community_id = ? ORDER BY role DESC', [$this->id]);
        return array_map(fn($r) => ['user_id' => (int)$r['user_id'], 'role' => (string)$r['role']], $rows);
    }

    public function addModerator(int $userId): void
    {
        if ($userId === $this->owner_id) return; // owner ya es admin
        // ¿ya existe algún rol?
        $row = db_row('SELECT role FROM community_admins WHERE community_id = ? AND user_id = ? LIMIT 1', [$this->id, $userId]);
        if ($row && $row['role'] === 'moderator') return;
        if ($row && $row['role'] === 'owner') return;
        if ($row) {
            db_exec('UPDATE community_admins SET role = "moderator" WHERE community_id = ? AND user_id = ?', [$this->id, $userId]);
        } else {
            db_exec('INSERT INTO community_admins (community_id, user_id, role) VALUES (?, ?, "moderator")', [$this->id, $userId]);
        }
    }

    public function removeModerator(int $userId): void
    {
        db_exec('DELETE FROM community_admins WHERE community_id = ? AND user_id = ? AND role = "moderator"', [$this->id, $userId]);
    }

    /**
     * Transfiere ownership a otro usuario (lo vuelve owner y al owner anterior lo deja como moderator).
     */
    public function transferOwnership(int $newOwnerId): void
    {
        if ($newOwnerId === $this->owner_id) return;
        db_tx(function () use ($newOwnerId) {
            $prev = $this->owner_id;
            db_exec('UPDATE communities SET owner_id = ? WHERE id = ?', [$newOwnerId, $this->id]);
            $this->owner_id = $newOwnerId;

            // Nuevo owner en tabla de admins
            $row = db_row('SELECT role FROM community_admins WHERE community_id = ? AND user_id = ? LIMIT 1', [$this->id, $newOwnerId]);
            if ($row) {
                db_exec('UPDATE community_admins SET role = "owner" WHERE community_id = ? AND user_id = ?', [$this->id, $newOwnerId]);
            } else {
                db_exec('INSERT INTO community_admins (community_id, user_id, role) VALUES (?, ?, "owner")', [$this->id, $newOwnerId]);
            }
            // Owner previo: degradar a moderator (si quieres removerlo, cambia a DELETE)
            $row2 = db_row('SELECT role FROM community_admins WHERE community_id = ? AND user_id = ? LIMIT 1', [$this->id, $prev]);
            if ($row2) {
                db_exec('UPDATE community_admins SET role = "moderator" WHERE community_id = ? AND user_id = ?', [$this->id, $prev]);
            } else {
                db_exec('INSERT INTO community_admins (community_id, user_id, role) VALUES (?, ?, "moderator")', [$this->id, $prev]);
            }
        });
    }

    /* =============================
     * Listados / Búsqueda
     * ============================= */

    /** @return self[] */
    public static function latest(int $limit = 20, ?string $category = null): array
    {
        $params = [];
        $sql = 'SELECT * FROM communities';
        if ($category !== null) {
            $sql .= ' WHERE category = ?';
            $params[] = self::normalizeCategory($category);
        }
        $sql .= ' ORDER BY id DESC LIMIT ?';
        $params[] = $limit;
        $rows = db_all($sql, $params);
        return array_map([self::class, 'fromRow'], $rows);
    }

    /** @return self[] */
    public static function promotedNow(int $limit = 10): array
    {
        $rows = db_all('SELECT * FROM communities WHERE is_promoted = 1 AND promoted_until > ? ORDER BY promoted_until DESC LIMIT ?', [
            now_utc(),
            $limit,
        ]);
        return array_map([self::class, 'fromRow'], $rows);
    }

    /** @return self[] */
    public static function byOwner(int $ownerId, int $limit = 50): array
    {
        $rows = db_all('SELECT * FROM communities WHERE owner_id = ? ORDER BY id DESC LIMIT ?', [$ownerId, $limit]);
        return array_map([self::class, 'fromRow'], $rows);
    }

    /** Búsqueda simple por texto en títulos o descripciones */
    public static function search(string $q, int $limit = 50): array
    {
        $q = trim($q);
        if ($q === '') return [];
        $like = '%'.$q.'%';
        $rows = db_all('SELECT * FROM communities WHERE (title_es LIKE ? OR title_en LIKE ? OR desc_es LIKE ? OR desc_en LIKE ?) ORDER BY id DESC LIMIT ?', [
            $like, $like, $like, $like, $limit
        ]);
        return array_map([self::class, 'fromRow'], $rows);
    }

    /* =============================
     * Métricas sencillas
     * ============================= */

    public function postsCount(): int
    {
        return (int)db_one('SELECT COUNT(*) FROM posts WHERE community_id = ? AND status <> "removed"', [$this->id]);
    }

    /** @return array<int, array{id:int,title:string,created_at:string}> */
    public function latestPosts(int $limit = 10): array
    {
        $rows = db_all('SELECT id, title, created_at FROM posts WHERE community_id = ? AND status = "active" ORDER BY id DESC LIMIT ?', [$this->id, $limit]);
        return array_map(fn($r) => ['id' => (int)$r['id'], 'title' => (string)$r['title'], 'created_at' => (string)$r['created_at']], $rows);
    }

    /** @return array<int, array{id:int,image:string,url:string}> */
    public function activeAds(int $limit = 5): array
    {
        $rows = db_all('SELECT id, image, url FROM ads WHERE owner_id = ? AND placement = "community" AND active = 1 ORDER BY id DESC LIMIT ?', [$this->id, $limit]);
        return array_map(fn($r) => ['id' => (int)$r['id'], 'image' => (string)$r['image'], 'url' => (string)$r['url']], $rows);
    }

    /* =============================
     * Utilidades
     * ============================= */

    public static function sanitizeTitle(string $s): string
    {
        return trim(preg_replace('/\s+/', ' ', $s));
    }

    public static function normalizeCategory(string $cat): string
    {
        $cat = strtoupper(trim($cat));
        $allowed = ['ETH','SOL','MATIC','XRP','DOT','BTC','OTRO'];
        return in_array($cat, $allowed, true) ? $cat : 'OTRO';
    }

    public static function ensureUniqueSlug(string $baseSlug, ?int $excludeId = null): string
    {
        $slug = slugify($baseSlug);
        if ($slug === '') $slug = 'comunidad';
        $u = $slug;
        $i = 0;
        while (true) {
            if ($excludeId) {
                $row = db_row('SELECT id FROM communities WHERE slug = ? AND id <> ? LIMIT 1', [$u, $excludeId]);
            } else {
                $row = db_row('SELECT id FROM communities WHERE slug = ? LIMIT 1', [$u]);
            }
            if (!$row) return $u;
            $i++;
            $suffix = $i < 10 ? (string)$i : substr((string)$i, 0, 4);
            $maxLen = 60;
            $u = substr($slug, 0, max(1, $maxLen - 1 - strlen($suffix))).'-'.$suffix;
        }
    }

    public function toPublicArray(): array
    {
        return [
            'id' => $this->id,
            'owner_id' => $this->owner_id,
            'title_es' => $this->title_es,
            'title_en' => $this->title_en,
            'desc_es' => $this->desc_es,
            'desc_en' => $this->desc_en,
            'category' => $this->category,
            'slug' => $this->slug,
            'is_promoted' => $this->is_promoted,
            'promoted_until' => $this->promoted_until,
            'created_at' => $this->created_at,
            'stats' => [
                'posts' => $this->postsCount(),
            ],
        ];
    }
}
