<?php
declare(strict_types=1);

namespace App\Controllers;

class CommunityController
{
    /** Categorías permitidas en Fase 1 */
    private array $allowedCategories = ['ETH','SOL','MATIC','XRP','DOT','BTC','OTRO'];

    /**
     * GET /communities
     * Listado con filtros (?q=, ?category=, ?promoted=1)
     */
    public function index()
    {
        [$page, $per, $offset, $limit] = paginate(20);

        $wheres = ['1=1'];
        $params = [];

        if (!empty($_GET['q'])) {
            $q = '%' . trim((string)$_GET['q']) . '%';
            $wheres[] = '(c.title LIKE ? OR c.description LIKE ?)';
            $params[] = $q; $params[] = $q;
        }

        if (!empty($_GET['category'])) {
            $cat = strtoupper(trim((string)$_GET['category']));
            $wheres[] = 'c.category = ?';
            $params[] = $cat;
        }

        // Remover filtro de promoción ya que la columna no existe
        // if (isset($_GET['promoted']) && $_GET['promoted'] == '1') {
        //     $wheres[] = '(c.is_promoted = 1 AND (c.promoted_until IS NULL OR c.promoted_until > NOW()))';
        // }

        $rows = db_all(
            "SELECT c.id, c.slug, c.title, c.description, c.category,
                    c.created_at,
                    u.username AS owner_username, u.avatar AS owner_avatar,
                    (SELECT COUNT(*) FROM posts p WHERE p.community_id = c.id AND p.status='active') AS posts_count
               FROM communities c
               JOIN users u ON u.id = c.created_by
              WHERE " . implode(' AND ', $wheres) . "
              ORDER BY c.created_at DESC
              LIMIT ? OFFSET ?",
            array_merge($params, [$limit, $offset])
        );

        return view('communities/list.php', [
            'title' => 'Comunidades',
            'rows'  => $rows,
            'page'  => $page,
            'per'   => $per,
            'filters' => [
                'q' => $_GET['q'] ?? '',
                'category' => $_GET['category'] ?? '',
                'promoted' => $_GET['promoted'] ?? '',
            ],
            'allowedCategories' => $this->allowedCategories,
        ]);
    }

    /**
     * GET /c/{slug}
     * Detalle de comunidad + posts (paginados)
     */
    public function show(string $slug)
    {
        $c = $this->findBySlug($slug);
        if (!$c) abort(404, 'Comunidad no encontrada');

        // Admins locales
        $admins = db_all(
            'SELECT ca.user_id, ca.role, u.username, u.avatar, u.verified, u.membership
               FROM community_admins ca
               JOIN users u ON u.id = ca.user_id
              WHERE ca.community_id = ?
              ORDER BY FIELD(ca.role, "owner","moderator"), u.username',
            [$c['id']]
        );

        // Posts de la comunidad
        [$page, $per, $offset, $limit] = paginate(20);
        $posts = db_all(
            'SELECT p.id, p.title, p.images_json, p.views, p.likes, p.dislikes, p.is_promoted, p.created_at,
                    u.username, u.avatar, u.membership, u.verified
               FROM posts p
               JOIN users u ON u.id = p.user_id
              WHERE p.community_id = ? AND p.status="active"
              ORDER BY p.created_at DESC
              LIMIT ? OFFSET ?',
            [$c['id'], $limit, $offset]
        );

        // ¿Soy admin local?
        $me = current_user();
        $isLocalAdmin = $me ? $this->isCommunityAdmin($c['id'], $me['id']) : false;

        return view('communities/show.php', [
            'title'        => $c['title'],
            'community'    => $c,
            'admins'       => $admins,
            'posts'        => $posts,
            'page'         => $page,
            'per'          => $per,
            'isLocalAdmin' => $isLocalAdmin,
        ]);
    }

    /**
     * GET /communities/create
     * Formulario de creación. La creación real se hace en /api/pay_create_community.php (mock).
     */
    public function create()
    {
        auth_require();
        return view('communities/create.php', [
            'title' => 'Crear comunidad',
            'allowedCategories' => $this->allowedCategories,
        ]);
    }

    /**
     * POST /communities (fase 1)
     * Valida datos, guarda payload en sesión y redirige al endpoint mock de pago/creación.
     */
    public function store()
    {
        auth_require();
        csrf_require_post();

        try {
            $title = trim($_POST['title'] ?? '');
            $desc  = trim($_POST['description'] ?? '');
            $cat   = strtoupper(trim($_POST['category'] ?? ''));

            $errors = [];
            if (mb_strlen($title) < 3 || mb_strlen($title) > 80) $errors[] = 'El título debe tener entre 3 y 80 caracteres.';
            if (!in_array($cat, $this->allowedCategories, true)) $errors[] = 'Categoría inválida.';
            if (mb_strlen($desc) > 800) $errors[] = 'La descripción no puede exceder 800 caracteres.';

            // Slug tentativo y unicidad (solo para prevenir colisiones; la inserción real será en el endpoint API)
            $slug = slugify($title);
            if ($slug === '') $errors[] = 'No pudimos generar un slug válido para el título.';
            $dup = (int) db_one('SELECT COUNT(*) FROM communities WHERE slug = ?', [$slug]);
            if ($dup > 0) {
                // permite que el endpoint API agregue sufijo, pero avisamos para que el usuario lo sepa
                $slug .= '-' . strtolower(random_str(4));
            }

            if (!empty($errors)) {
                flash('error', implode(' ', $errors));
                $_SESSION['_old_community'] = ['title'=>$title, 'description'=>$desc, 'category'=>$cat];
                return redirect('/communities/create');
            }

            // Payload a sesión para que lo consuma /api/pay_create_community.php
            $_SESSION['pending_create_community'] = [
                'title' => $title,
                'description'  => $desc,
                'category' => $cat,
                'slug'     => $slug,
            ];

            // Redirige al endpoint de "pago simulado" que hará el INSERT y asignará owner
            return redirect('/api/pay_create_community.php');
            
        } catch (Throwable $e) {
            error_log("Error en CommunityController::store: " . $e->getMessage());
            flash('error', 'Ocurrió un error al procesar la solicitud. Inténtalo de nuevo.');
            return redirect('/communities/create');
        }
    }

    /**
     * GET /c/{slug}/admin
     * Panel local: ver mods, añadir/quitar, editar básicos.
     */
    public function admin(string $slug)
    {
        try {
            auth_require();
            $c = $this->findBySlug($slug);
            if (!$c) abort(404);
            $this->authorizeLocalAdmin($c['id']);

            $mods = db_all(
                'SELECT ca.user_id, ca.role, u.username, u.avatar, u.verified
                   FROM community_admins ca
                   JOIN users u ON u.id = ca.user_id
                  WHERE ca.community_id = ?
                  ORDER BY FIELD(ca.role, "owner","moderator"), u.username',
                [$c['id']]
            );

            return view('communities/admin.php', [
                'title'      => 'Administrar comunidad',
                'community'  => $c,
                'moderators' => $mods,
                'allowedCategories' => $this->allowedCategories,
            ]);
        } catch (Throwable $e) {
            error_log("Error en CommunityController::admin: " . $e->getMessage());
            flash('error', 'Ocurrió un error al cargar la administración de la comunidad.');
            return redirect('/communities');
        }
    }

    /**
     * POST /c/{slug}/update
     * Edita título/desc/categoría (owner puede cambiar todo; moderator solo descripción).
     */
    public function update(string $slug)
    {
        auth_require();
        csrf_require_post();

        $c = $this->findBySlug($slug);
        if (!$c) abort(404);

        $me = current_user();
        $isOwner = (int)$c['created_by'] === $me['id'];
        $this->authorizeLocalAdmin($c['id']); // owner o moderator

        $newTitle = trim($_POST['title'] ?? $c['title']);
        $newDesc  = trim($_POST['description'] ?? ($c['desc'] ?? ''));
        $newCat   = strtoupper(trim($_POST['category'] ?? $c['category']));

        $errors = [];
        if ($isOwner) {
            if (mb_strlen($newTitle) < 3 || mb_strlen($newTitle) > 80) $errors[] = 'El título debe tener entre 3 y 80 caracteres.';
            if (!in_array($newCat, $this->allowedCategories, true)) $errors[] = 'Categoría inválida.';
        }
        if (mb_strlen($newDesc) > 800) $errors[] = 'La descripción no puede exceder 800 caracteres.';

        if (!empty($errors)) {
            flash('error', implode(' ', $errors));
            return redirect('/c/' . urlencode($c['slug']) . '/admin');
        }

        // Si cambia el título y soy owner, recalcular slug (evita colisiones)
        $slugToSet = $c['slug'];
        if ($isOwner && $newTitle !== $c['title']) {
            $slugToSet = slugify($newTitle);
            if ($slugToSet === '') $slugToSet = $c['slug'];
            $exists = (int) db_one('SELECT COUNT(*) FROM communities WHERE slug=? AND id<>?', [$slugToSet, $c['id']]);
            if ($exists > 0) $slugToSet .= '-' . strtolower(random_str(4));
        }

        db_exec(
            'UPDATE communities
                SET title = ?, description = ?, category = ?, slug = ?, updated_at = NOW()
              WHERE id = ?',
            [$isOwner ? $newTitle : $c['title'], $newDesc, $isOwner ? $newCat : $c['category'], $slugToSet, $c['id']]
        );

        flash('success', 'Comunidad actualizada.');
        // Si cambió el slug, redirige a la nueva URL
        return redirect('/c/' . urlencode($slugToSet) . '/admin');
    }

    /**
     * POST /c/{slug}/moderators/add
     * Agrega un moderator por username (solo owner).
     */
    public function addModerator(string $slug)
    {
        auth_require();
        csrf_require_post();

        $c = $this->findBySlug($slug);
        if (!$c) abort(404);

        $me = current_user();
        if ((int)$c['created_by'] !== $me['id']) abort(403, 'Solo el propietario puede agregar moderadores.');

        $username = trim($_POST['username'] ?? '');
        if (!preg_match('/^[a-z0-9._]{3,20}$/i', $username)) {
            flash('error', 'Username inválido.');
            return redirect('/c/' . urlencode($c['slug']) . '/admin');
        }

        $u = db_row('SELECT id FROM users WHERE username=?', [$username]);
        if (!$u) {
            flash('error', 'Usuario no encontrado.');
            return redirect('/c/' . urlencode($c['slug']) . '/admin');
        }
        if ($u['id'] === (int)$c['created_by']) {
            flash('error', 'El propietario ya administra la comunidad.');
            return redirect('/c/' . urlencode($c['slug']) . '/admin');
        }

        // Inserta rol moderator si no existe
        db_exec(
            'INSERT INTO community_admins (community_id, user_id, role)
             VALUES (?,?, "moderator")
             ON DUPLICATE KEY UPDATE role=VALUES(role)',
            [$c['id'], $u['id']]
        );

        flash('success', "@{$username} ahora es moderador.");
        return redirect('/c/' . urlencode($c['slug']) . '/admin');
    }

    /**
     * POST /c/{slug}/moderators/remove
     * Quita un moderator por user_id (solo owner).
     */
    public function removeModerator(string $slug)
    {
        auth_require();
        csrf_require_post();

        $c = $this->findBySlug($slug);
        if (!$c) abort(404);

        $me = current_user();
        if ((int)$c['created_by'] !== $me['id']) abort(403, 'Solo el propietario puede quitar moderadores.');

        $userId = (int)($_POST['user_id'] ?? 0);
        if ($userId <= 0) {
            flash('error', 'Parámetro inválido.');
            return redirect('/c/' . urlencode($c['slug']) . '/admin');
        }

        // No permitir eliminar al owner; y solo borrar si actualmente es moderator
        $role = db_one('SELECT role FROM community_admins WHERE community_id=? AND user_id=?', [$c['id'], $userId]);
        if (!$role) {
            flash('error', 'Ese usuario no es administrador de esta comunidad.');
            return redirect('/c/' . urlencode($c['slug']) . '/admin');
        }
        if ($role === 'owner') {
            flash('error', 'No puedes quitar al propietario.');
            return redirect('/c/' . urlencode($c['slug']) . '/admin');
        }

        db_exec('DELETE FROM community_admins WHERE community_id=? AND user_id=?', [$c['id'], $userId]);

        flash('success', 'Moderador eliminado.');
        return redirect('/c/' . urlencode($c['slug']) . '/admin');
    }

    /**
     * POST /communities/{id}/promote
     * Redirige al endpoint mock de promoción de comunidad.
     */
    public function promote(int $id)
    {
        auth_require();
        csrf_require_post();

        $c = $this->findById($id);
        if (!$c) abort(404);

        // Solo owner o moderator pueden iniciar la promoción
        $this->authorizeLocalAdmin($c['id']);

        // Puedes setear duración desde POST (ej. hours=24) si tu /api lo acepta
        $qs = '?community_id=' . urlencode((string)$c['id']);
        if (isset($_POST['hours']) && (int)$_POST['hours'] > 0) {
            $qs .= '&hours=' . (int)$_POST['hours'];
        }

        return redirect('/api/pay_promote_community.php' . $qs);
    }

    /* ============================== Helpers ============================== */

    private function findBySlug(string $slug): ?array
    {
        $row = db_row(
            'SELECT c.id, c.slug, c.title, c.description, c.category,
                    c.is_promoted, c.promoted_until, c.created_at, c.updated_at,
                    c.created_by, u.username AS owner_username, u.avatar AS owner_avatar
               FROM communities c
               JOIN users u ON u.id = c.created_by
              WHERE c.slug = ?',
            [$slug]
        );
        return $row ?: null;
    }

    private function findById(int $id): ?array
    {
        $row = db_row(
            'SELECT c.id, c.slug, c.title, c.description, c.category,
                    c.is_promoted, c.promoted_until, c.created_at, c.updated_at,
                    c.created_by
               FROM communities c
              WHERE c.id = ?',
            [$id]
        );
        return $row ?: null;
    }

    private function isCommunityAdmin(int $communityId, int $userId): bool
    {
        // Owner implícito + tabla community_admins
        $owner = (int) db_one('SELECT created_by FROM communities WHERE id=?', [$communityId]);
        if ($owner === $userId) return true;

        $role = db_one('SELECT role FROM community_admins WHERE community_id=? AND user_id=?', [$communityId, $userId]);
        return (bool)$role; // owner/moderator
    }

    private function authorizeLocalAdmin(int $communityId): void
    {
        $me = current_user();
        if (!$me) abort(403);
        if ($me['role'] === 'admin') return; // superadmin global
        if (!$this->isCommunityAdmin($communityId, $me['id'])) {
            abort(403, 'No tienes permisos de administración en esta comunidad.');
        }
    }
}
