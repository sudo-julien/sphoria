<?php
declare(strict_types=1);

namespace App\Controllers;

class SearchController
{
    /**
     * GET /search
     * Búsqueda unificada.
     * Params:
     *   q      = término (admite #hashtag y @username como atajos)
     *   kind   = all|posts|users|communities (default: all)
     *   sort   = recent|trending (para posts; default: recent)
     */
    public function index()
    {
        [$page, $per, $offset, $limit] = paginate(20);

        $q      = trim((string)($_GET['q'] ?? ''));
        $kind   = strtolower((string)($_GET['kind'] ?? 'all'));
        $sort   = strtolower((string)($_GET['sort'] ?? 'recent'));

        // Atajos: si empieza con # o @, redirige a vistas específicas
        if ($q !== '' && $q[0] === '#') {
            $tag = $this->normalizeTag($q);
            return redirect('/search/hashtag/' . urlencode($tag));
        }
        if ($q !== '' && $q[0] === '@') {
            // Abrir perfil directamente si existe
            $u = db_row('SELECT username FROM users WHERE username = ?', [ltrim($q, '@')]);
            if ($u) return redirect('/profile/' . urlencode($u['username']));
        }

        // Resultados por tipo
        $posts = $users = $communities = [];
        $qLike = $q !== '' ? '%' . $q . '%' : null;

        if ($kind === 'all' || $kind === 'posts') {
            $posts = $this->searchPosts($q, $qLike, $sort, $limit, $offset);
        }
        if ($kind === 'all' || $kind === 'users') {
            $users = $this->searchUsers($qLike, $limit, $offset);
        }
        if ($kind === 'all' || $kind === 'communities') {
            $communities = $this->searchCommunities($qLike, $limit, $offset);
        }

        // Si no hay término, muestra sugerencias/trending
        $suggest = [];
        if ($q === '') {
            $suggest = [
                'trending_posts'      => $this->trendingPosts(10),
                'popular_communities' => $this->popularCommunities(10),
                'top_users'           => $this->topUsers(10),
                'top_hashtags'        => $this->topHashtags(10),
            ];
        }

        return view('search/results.php', [
            'title'       => $q === '' ? 'Explorar' : 'Resultados',
            'q'           => $q,
            'kind'        => $kind,
            'sort'        => $sort,
            'posts'       => $posts,
            'users'       => $users,
            'communities' => $communities,
            'page'        => $page,
            'per'         => $per,
            'suggest'     => $suggest,
        ]);
    }

    /**
     * GET /search/hashtag/{tag}
     * Lista posts por hashtag (paginado).
     */
    public function hashtag(string $tag)
    {
        [$page, $per, $offset, $limit] = paginate(20);

        $tag = $this->normalizeTag($tag);
        if ($tag === '') abort(404, 'Hashtag inválido');

        // Posts con el hashtag (JSON_SEARCH es O(1) para el array)
        $rows = db_all(
            'SELECT p.id, p.title, p.images_json, p.views, p.likes, p.dislikes, p.is_promoted, p.created_at,
                    u.username, u.avatar, u.verified, u.membership
               FROM posts p
               JOIN users u ON u.id = p.user_id
              WHERE p.status="active"
                AND JSON_SEARCH(p.hashtags_json, "one", ?) IS NOT NULL
              ORDER BY p.created_at DESC
              LIMIT ? OFFSET ?',
            [$tag, $limit, $offset]
        );

        // Métrica simple del hashtag si existe tabla hashtags
        $meta = null;
        if ($this->tableExists('hashtags')) {
            $meta = db_row('SELECT tag, uses FROM hashtags WHERE tag=?', [$tag]);
        }

        return view('search/hashtag.php', [
            'title' => '#' . $tag,
            'tag'   => $tag,
            'rows'  => $rows,
            'meta'  => $meta,
            'page'  => $page,
            'per'   => $per,
        ]);
    }

    /**
     * GET /api/search/suggest
     * Autocomplete para el buscador (JSON).
     * Params: q (prefijo)
     */
    public function suggest()
    {
        $q = trim((string)($_GET['q'] ?? ''));
        if ($q === '') return json(['users'=>[], 'communities'=>[], 'hashtags'=>[], 'posts'=>[]]);

        $prefix = $q . '%';

        // Users (por prefix de username)
        $users = db_all(
            'SELECT id, username, avatar, verified, membership
               FROM users
              WHERE username LIKE ?
              ORDER BY verified DESC, membership <> "none" DESC, username ASC
              LIMIT 5',
            [$prefix]
        );

        // Communities (por título)
        $communities = db_all(
            'SELECT id, slug, title_es AS title, category
               FROM communities
              WHERE title_es LIKE ?
              ORDER BY is_promoted DESC, title_es ASC
              LIMIT 5',
            [$prefix]
        );

        // Posts (título por prefix)
        $posts = db_all(
            'SELECT id, title
               FROM posts
              WHERE status="active" AND title LIKE ?
              ORDER BY created_at DESC
              LIMIT 5',
            [$prefix]
        );

        // Hashtags (si hay tabla); si no, intenta por coincidencia en posts recientes
        $hashtags = [];
        if ($this->tableExists('hashtags')) {
            $hashtags = db_all(
                'SELECT tag, uses FROM hashtags WHERE tag LIKE ? ORDER BY uses DESC, tag ASC LIMIT 5',
                [$prefix]
            );
        }

        return json([
            'users'       => $users,
            'communities' => $communities,
            'hashtags'    => $hashtags,
            'posts'       => $posts,
        ]);
    }

    /* ============================== Helpers ============================== */

    private function searchPosts(string $q, ?string $qLike, string $sort, int $limit, int $offset): array
    {
        $w = ['p.status="active"'];
        $p = [];

        // Apoya términos mixtos y hashtags embebidos
        $tags = $this->extractHashTokens($q);
        foreach ($tags as $t) {
            $w[] = 'JSON_SEARCH(p.hashtags_json, "one", ?) IS NOT NULL';
            $p[] = $t;
        }

        if ($qLike !== null) {
            $w[] = '(p.title LIKE ? OR p.body LIKE ?)';
            $p[] = $qLike; $p[] = $qLike;
        }

        // Orden
        $order = 'p.created_at DESC';
        if ($sort === 'trending') {
            // Score simple 48h: vistas únicas recientes + ponderación de reacciones + boost si está promovido
            $order = '( (SELECT COUNT(*) FROM post_views v WHERE v.post_id = p.id AND v.created_at >= (UTC_TIMESTAMP() - INTERVAL 48 HOUR))
                        + 3 * (p.likes - p.dislikes)
                        + CASE WHEN p.is_promoted=1 AND (p.promoted_until IS NULL OR p.promoted_until > UTC_TIMESTAMP()) THEN 5 ELSE 0 END
                      ) DESC, p.created_at DESC';
        }

        $sql =
            "SELECT p.id, p.title, p.images_json, p.views, p.likes, p.dislikes, p.is_promoted, p.promoted_until, p.created_at,
                    u.username, u.avatar, u.verified, u.membership,
                    c.slug AS community_slug, c.title_es AS community_title
               FROM posts p
               JOIN users u ON u.id = p.user_id
               LEFT JOIN communities c ON c.id = p.community_id
              WHERE " . implode(' AND ', $w) . "
              ORDER BY $order
              LIMIT ? OFFSET ?";

        return db_all($sql, array_merge($p, [$limit, $offset]));
    }

    private function searchUsers(?string $qLike, int $limit, int $offset): array
    {
        $w = ['1=1']; $p = [];
        if ($qLike !== null) {
            $w[] = '(u.username LIKE ? OR u.bio LIKE ?)';
            $p[] = $qLike; $p[] = $qLike;
        }

        return db_all(
            "SELECT u.id, u.username, u.avatar, u.verified, u.membership, u.bio,
                    (SELECT COUNT(*) FROM follows f WHERE f.followed_id = u.id) AS followers
               FROM users u
              WHERE " . implode(' AND ', $w) . "
              ORDER BY u.verified DESC, followers DESC, u.username ASC
              LIMIT ? OFFSET ?",
            array_merge($p, [$limit, $offset])
        );
    }

    private function searchCommunities(?string $qLike, int $limit, int $offset): array
    {
        $w = ['1=1']; $p = [];
        if ($qLike !== null) {
            $w[] = '(c.title_es LIKE ? OR c.desc_es LIKE ?)';
            $p[] = $qLike; $p[] = $qLike;
        }

        return db_all(
            "SELECT c.id, c.slug, c.title_es AS title, c.desc_es AS description, c.category,
                    c.is_promoted, c.promoted_until,
                    (SELECT COUNT(*) FROM posts p WHERE p.community_id = c.id AND p.status='active') AS posts_count
               FROM communities c
              WHERE " . implode(' AND ', $w) . "
              ORDER BY c.is_promoted DESC, c.created_at DESC
              LIMIT ? OFFSET ?",
            array_merge($p, [$limit, $offset])
        );
    }

    private function trendingPosts(int $limit = 10): array
    {
        return db_all(
            "SELECT p.id, p.title, p.images_json, p.views, p.likes, p.dislikes, p.is_promoted, p.created_at,
                    u.username, u.avatar, u.verified
               FROM posts p
               JOIN users u ON u.id = p.user_id
              WHERE p.status='active'
              ORDER BY
                ( (SELECT COUNT(*) FROM post_views v WHERE v.post_id = p.id AND v.created_at >= (UTC_TIMESTAMP() - INTERVAL 48 HOUR))
                  + 3*(p.likes - p.dislikes)
                ) DESC,
                p.created_at DESC
              LIMIT ?",
            [$limit]
        );
    }

    private function popularCommunities(int $limit = 10): array
    {
        return db_all(
            "SELECT c.id, c.slug, c.title_es AS title, c.category, c.is_promoted,
                    (SELECT COUNT(*) FROM posts p WHERE p.community_id = c.id AND p.status='active') AS posts_count
               FROM communities c
              ORDER BY c.is_promoted DESC, posts_count DESC, c.created_at DESC
              LIMIT ?",
            [$limit]
        );
    }

    private function topUsers(int $limit = 10): array
    {
        return db_all(
            "SELECT u.id, u.username, u.avatar, u.verified, u.membership,
                    (SELECT COUNT(*) FROM follows f WHERE f.followed_id = u.id) AS followers
               FROM users u
              ORDER BY u.verified DESC, followers DESC, u.created_at DESC
              LIMIT ?",
            [$limit]
        );
    }

    private function topHashtags(int $limit = 10): array
    {
        if (!$this->tableExists('hashtags')) return [];
        return db_all(
            'SELECT tag, uses FROM hashtags ORDER BY uses DESC, tag ASC LIMIT ?',
            [$limit]
        );
    }

    private function extractHashTokens(string $q): array
    {
        if ($q === '') return [];
        preg_match_all('/#([a-zA-Z0-9_]{2,32})/u', $q, $m);
        $tags = array_map(fn($t) => mb_strtolower($t), $m[1] ?? []);
        return array_values(array_unique($tags));
    }

    private function normalizeTag(string $tag): string
    {
        $tag = ltrim(trim($tag), '#');
        $tag = mb_strtolower($tag);
        // Solo letras, números y guion bajo
        if (!preg_match('/^[a-z0-9_]{2,32}$/', $tag)) return '';
        return $tag;
    }

    private function tableExists(string $table): bool
    {
        // SHOW TABLES LIKE es barato y seguro
        $exists = db_one('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?', [$table]);
        return (int)$exists > 0;
    }
}
