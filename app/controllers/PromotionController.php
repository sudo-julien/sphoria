<?php
declare(strict_types=1);

namespace App\Controllers;

class PromotionController
{
    /* ========================= Listados ========================= */

    /**
     * GET /promotions
     * Lista "mis promociones" (del usuario autenticado), con filtros simples (?status=active|expired, ?type=post|community).
     */
    public function index()
    {
        auth_require();
        [$page, $per, $offset, $limit] = paginate(20);

        $meId = auth_user_id();
        $wheres = ['pr.user_id = ?'];
        $params = [$meId];

        if (!empty($_GET['status']) && in_array($_GET['status'], ['active','expired'], true)) {
            $wheres[] = 'pr.status = ?';
            $params[] = $_GET['status'];
        }

        if (!empty($_GET['type']) && in_array($_GET['type'], ['post','community'], true)) {
            $wheres[] = 'pr.type = ?';
            $params[] = $_GET['type'];
        }

        $rows = db_all(
            "SELECT pr.id, pr.type, pr.ref_id, pr.started_at, pr.ends_at, pr.status,
                    CASE WHEN pr.type='post'
                         THEN (SELECT title FROM posts WHERE id = pr.ref_id)
                         ELSE (SELECT title_es FROM communities WHERE id = pr.ref_id) END AS title,
                    CASE WHEN pr.type='post'
                         THEN (SELECT is_promoted FROM posts WHERE id = pr.ref_id)
                         ELSE (SELECT is_promoted FROM communities WHERE id = pr.ref_id) END AS is_promoted
               FROM promotions pr
              WHERE " . implode(' AND ', $wheres) . "
              ORDER BY pr.status='active' DESC, pr.started_at DESC
              LIMIT ? OFFSET ?",
            array_merge($params, [$limit, $offset])
        );

        return view('promotions/list.php', [
            'title' => 'Mis promociones',
            'rows'  => $rows,
            'page'  => $page,
            'per'   => $per,
            'filters' => [
                'status' => $_GET['status'] ?? '',
                'type'   => $_GET['type'] ?? '',
            ],
        ]);
    }

    /**
     * GET /admin/promotions
     * Listado global para administración.
     */
    public function adminIndex()
    {
        require_admin();
        [$page, $per, $offset, $limit] = paginate(30);

        $wheres = ['1=1'];
        $params = [];

        if (!empty($_GET['status']) && in_array($_GET['status'], ['active','expired'], true)) {
            $wheres[] = 'pr.status = ?';
            $params[] = $_GET['status'];
        }
        if (!empty($_GET['type']) && in_array($_GET['type'], ['post','community'], true)) {
            $wheres[] = 'pr.type = ?';
            $params[] = $_GET['type'];
        }
        if (!empty($_GET['user'])) {
            $wheres[] = 'u.username = ?';
            $params[] = trim((string)$_GET['user']);
        }

        $rows = db_all(
            "SELECT pr.id, pr.type, pr.ref_id, pr.started_at, pr.ends_at, pr.status,
                    u.id AS user_id, u.username,
                    CASE WHEN pr.type='post'
                         THEN (SELECT title FROM posts WHERE id = pr.ref_id)
                         ELSE (SELECT title_es FROM communities WHERE id = pr.ref_id) END AS title
               FROM promotions pr
               JOIN users u ON u.id = pr.user_id
              WHERE " . implode(' AND ', $wheres) . "
              ORDER BY pr.status='active' DESC, pr.started_at DESC
              LIMIT ? OFFSET ?",
            array_merge($params, [$limit, $offset])
        );

        return view('admin/promotions.php', [
            'title' => 'Promociones (Admin)',
            'rows'  => $rows,
            'page'  => $page,
            'per'   => $per,
        ]);
    }

    /* =================== Promocionar POST =================== */

    /**
     * GET /promotions/post/{postId}/create
     * Formulario para promover un post. Solo owner o admin.
     */
    public function createPost(int $postId)
    {
        auth_require();

        $post = db_row('SELECT id, user_id, title, is_promoted, promoted_until FROM posts WHERE id=? AND status="active"', [$postId]);
        if (!$post) abort(404, 'Post no encontrado');

        $this->authorizePostOwnerOrAdmin($post);

        $allowed = $this->allowedDurations();
        return view('promotions/create_post.php', [
            'title'   => 'Promocionar post',
            'post'    => $post,
            'durations_hours' => $allowed,
        ]);
    }

    /**
     * POST /promotions/post/{postId}
     * Valida la duración, verifica límites y redirige al endpoint mock /api/pay_promote_post.php.
     */
    public function storePost(int $postId)
    {
        auth_require();
        csrf_require_post();

        $post = db_row('SELECT id, user_id, is_promoted, promoted_until FROM posts WHERE id=? AND status="active"', [$postId]);
        if (!$post) abort(404);
        $this->authorizePostOwnerOrAdmin($post);

        $hours = (int)($_POST['hours'] ?? 0);
        $this->validateDurationOrFail($hours);
        $this->enforceUserActiveLimit();

        // (Opcional) evitar duplicar si ya está promovido por más tiempo
        if ((int)$post['is_promoted'] === 1 && $post['promoted_until'] && new \DateTime($post['promoted_until'], new \DateTimeZone('UTC')) > new \DateTime('now', new \DateTimeZone('UTC'))) {
            flash('warning', 'Este post ya está promocionado actualmente.');
        }

        // Redirige al mock, que hará el UPDATE/INSERT real
        $qs = '?post_id=' . urlencode((string)$post['id']) . '&hours=' . $hours;
        return redirect('/api/pay_promote_post.php' . $qs);
    }

    /* ================= Promocionar COMUNIDAD ================= */

    /**
     * GET /promotions/community/{id}/create
     * Formulario para promover una comunidad. Solo owner/moderator o admin.
     */
    public function createCommunity(int $communityId)
    {
        auth_require();

        $c = db_row(
            'SELECT id, owner_id, slug, title_es AS title, is_promoted, promoted_until
               FROM communities WHERE id=?',
            [$communityId]
        );
        if (!$c) abort(404, 'Comunidad no encontrada');

        $this->authorizeCommunityAdmin($c['id']);

        $allowed = $this->allowedDurations();
        return view('promotions/create_community.php', [
            'title'   => 'Promocionar comunidad',
            'community' => $c,
            'durations_hours' => $allowed,
        ]);
    }

    /**
     * POST /promotions/community/{id}
     * Valida y redirige al endpoint mock /api/pay_promote_community.php.
     */
    public function storeCommunity(int $communityId)
    {
        auth_require();
        csrf_require_post();

        $c = db_row('SELECT id, owner_id, is_promoted, promoted_until FROM communities WHERE id=?', [$communityId]);
        if (!$c) abort(404);

        $this->authorizeCommunityAdmin($c['id']);

        $hours = (int)($_POST['hours'] ?? 0);
        $this->validateDurationOrFail($hours);
        $this->enforceUserActiveLimit();

        if ((int)$c['is_promoted'] === 1 && $c['promoted_until'] && new \DateTime($c['promoted_until'], new \DateTimeZone('UTC')) > new \DateTime('now', new \DateTimeZone('UTC'))) {
            flash('warning', 'Esta comunidad ya está promocionada actualmente.');
        }

        $qs = '?community_id=' . urlencode((string)$c['id']) . '&hours=' . $hours;
        return redirect('/api/pay_promote_community.php' . $qs);
    }

    /* =================== Cancelación anticipada =================== */

    /**
     * POST /promotions/{id}/cancel
     * Cancela de forma anticipada una promoción "active".
     * Permisos: admin o dueño de la promoción.
     */
    public function cancel(int $id)
    {
        auth_require();
        csrf_require_post();

        $pr = db_row('SELECT id, type, ref_id, user_id, status FROM promotions WHERE id=?', [$id]);
        if (!$pr) abort(404);

        $me = current_user();
        if ($me['role'] !== 'admin' && (int)$me['id'] !== (int)$pr['user_id']) {
            abort(403, 'No puedes cancelar esta promoción.');
        }
        if ($pr['status'] !== 'active') {
            return $this->jsonOrBack(['ok' => false, 'error' => 'La promoción ya no está activa.']);
        }

        db_tx(function () use ($pr) {
            // Marca promoción expirada
            db_exec('UPDATE promotions SET status="expired", ends_at = NOW() WHERE id=?', [$pr['id']]);

            // Limpia flags en el contenido
            if ($pr['type'] === 'post') {
                db_exec('UPDATE posts SET is_promoted=0, promoted_until=NULL WHERE id=?', [$pr['ref_id']]);
            } elseif ($pr['type'] === 'community') {
                db_exec('UPDATE communities SET is_promoted=0, promoted_until=NULL WHERE id=?', [$pr['ref_id']]);
            }
        });

        return $this->jsonOrBack(['ok' => true, 'msg' => 'Promoción cancelada.']);
    }

    /* ============================ Helpers ============================ */

    private function authorizePostOwnerOrAdmin(array $post): void
    {
        $me = current_user();
        if (!$me) abort(403);
        if ($me['role'] === 'admin') return;
        if ((int)$post['user_id'] !== (int)$me['id']) {
            abort(403, 'Solo el autor o un admin puede promover este post.');
        }
    }

    private function authorizeCommunityAdmin(int $communityId): void
    {
        $me = current_user();
        if (!$me) abort(403);
        if ($me['role'] === 'admin') return;

        // Owner implícito o moderador
        $owner = (int) db_one('SELECT owner_id FROM communities WHERE id=?', [$communityId]);
        if ($owner === (int)$me['id']) return;

        $role = db_one('SELECT role FROM community_admins WHERE community_id=? AND user_id=?', [$communityId, $me['id']]);
        if (!$role) abort(403, 'No eres admin de esta comunidad.');
    }

    /** Devuelve arreglo de duraciones permitidas (horas) desde plans.php o fallback sensato. */
    private function allowedDurations(): array
    {
        $cfg = config('plans.promotions.durations_hours');
        if (is_array($cfg) && !empty($cfg)) {
            return array_values(array_unique(array_map('intval', $cfg)));
        }
        return [6, 12, 24, 48, 72]; // fallback
    }

    /** Valida la duración contra allowedDurations; en caso inválido, lanza flash+redirect back. */
    private function validateDurationOrFail(int $hours): void
    {
        $allowed = $this->allowedDurations();
        if (!in_array($hours, $allowed, true)) {
            flash('error', 'Duración inválida. Selecciona una opción disponible.');
            $ref = $_SERVER['HTTP_REFERER'] ?? '/promotions';
            $url = parse_url($ref);
            $safe = $ref && isset($url['path']) ? $url['path'] . (isset($url['query']) ? '?' . $url['query'] : '') : '/promotions';
            redirect($safe);
            exit;
        }
    }

    /**
     * Enforce de límite de promociones activas por usuario (si está configurado en plans.php).
     * plans.promotions.max_active_per_user (int). Si no existe, no limita.
     */
    private function enforceUserActiveLimit(): void
    {
        $limit = (int)(config('plans.promotions.max_active_per_user') ?? 0);
        if ($limit <= 0) return;

        $meId = auth_user_id();
        $active = (int) db_one('SELECT COUNT(*) FROM promotions WHERE user_id=? AND status="active"', [$meId]);
        if ($active >= $limit) {
            flash('error', 'Alcanzaste el máximo de promociones activas permitidas.');
            $ref = $_SERVER['HTTP_REFERER'] ?? '/promotions';
            $url = parse_url($ref);
            $safe = $ref && isset($url['path']) ? $url['path'] . (isset($url['query']) ? '?' . $url['query'] : '') : '/promotions';
            redirect($safe);
            exit;
        }
    }

    private function wantsJson(): bool
    {
        $h = $_SERVER['HTTP_ACCEPT'] ?? '';
        $xhr = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
        return str_contains($h, 'application/json') || strcasecmp($xhr, 'XMLHttpRequest') === 0;
    }

    private function jsonOrBack(array $payload)
    {
        if ($this->wantsJson()) return json($payload);

        if (($payload['ok'] ?? false) === true) {
            flash('success', $payload['msg'] ?? 'Acción realizada.');
        } else {
            flash('error', $payload['error'] ?? 'No se pudo completar la acción.');
        }

        $ref = $_SERVER['HTTP_REFERER'] ?? '/promotions';
        $url = parse_url($ref);
        $safe = $ref && isset($url['path']) ? $url['path'] . (isset($url['query']) ? '?' . $url['query'] : '') : '/promotions';
        return redirect($safe);
    }
}
