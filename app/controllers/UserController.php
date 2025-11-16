<?php
declare(strict_types=1);

namespace App\Controllers;

class UserController
{
    /**
     * GET /profile/{username} o /u/{username}
     * Muestra el perfil público y los posts del usuario (paginados).
     */
    public function show(string $identifier)
    {
        // Determinar si es username o user ID
        if (str_starts_with($identifier, 'user_')) {
            // Es un ID tipo "user_8fdfe2ee"
            $userId = substr($identifier, 5); // Quitar "user_" del inicio
            $u = db_row('SELECT * FROM users WHERE id = ?', [$userId]);
        } else {
            // Es un username tradicional
            $u = $this->findByUsername($identifier);
        }
        
        if (!$u) abort(404, 'Usuario no encontrado');

        // Stats rápidas
        $followers = (int) db_one('SELECT COUNT(*) FROM follows WHERE followed_id = ?', [$u['id']]);
        $following = (int) db_one('SELECT COUNT(*) FROM follows WHERE follower_id = ?', [$u['id']]);
        $posts_cnt = (int) db_one('SELECT COUNT(*) FROM posts WHERE user_id = ? AND status="active"', [$u['id']]);

        // Posts (paginados)
        [$page, $per, $offset, $limit] = paginate(12);
        $posts = db_all(
            'SELECT p.id, p.title, p.images_json, p.views, p.likes, p.dislikes, p.created_at, p.is_promoted
               FROM posts p
              WHERE p.user_id = ? AND p.status="active"
              ORDER BY p.created_at DESC
              LIMIT ? OFFSET ?',
            [$u['id'], $limit, $offset]
        );

        return view('profile/show.php', [
            'title'     => '@' . $u['username'],
            'user'      => $u,
            'stats'     => compact('followers', 'following', 'posts_cnt'),
            'posts'     => $posts,
            'page'      => $page,
            'per'       => $per,
        ]);
    }

    /**
     * GET /dashboard
     * Panel del usuario autenticado (resumen + atajos a edición).
     */
    public function dashboard()
    {
        auth_require();
        $me = current_user();

        // KPIs simples
        $posts_cnt = (int) db_one('SELECT COUNT(*) FROM posts WHERE user_id=? AND status="active"', [$me['id']]);
        $views_cnt = (int) db_one(
            'SELECT COALESCE(SUM(views),0) FROM posts WHERE user_id=? AND status="active"', [$me['id']]
        );
        $followers = (int) db_one('SELECT COUNT(*) FROM follows WHERE followed_id=?', [$me['id']]);
        $following = (int) db_one('SELECT COUNT(*) FROM follows WHERE follower_id=?', [$me['id']]);

        // Últimos 5 posts
        $recent_posts = db_all(
            'SELECT id, title, created_at, views, likes, dislikes
               FROM posts
              WHERE user_id=? AND status="active"
              ORDER BY created_at DESC
              LIMIT 5',
            [$me['id']]
        );

        return view('profile/dashboard.php', [
            'title'        => 'Mi panel',
            'user'         => $me,
            'stats'        => [
                'posts' => $posts_cnt,
                'comments' => 0, // Por ahora no hay comentarios
                'views' => $views_cnt,
                'followers' => $followers,
                'following' => $following
            ],
            'recent_posts' => $recent_posts,
        ]);
    }

    /**
     * GET /notifications
     * Página de notificaciones del usuario.
     */
    public function notifications()
    {
        auth_require();
        
        $me = current_user();
        
        // Por ahora, mostrar notificaciones básicas
        $notifications = [
            [
                'id' => 1,
                'type' => 'welcome',
                'title' => '¡Bienvenido a Sphoria!',
                'message' => 'Tu cuenta ha sido creada exitosamente.',
                'created_at' => now_utc(),
                'read' => false
            ]
        ];
        
        return view('profile/notifications.php', [
            'title' => 'Notificaciones',
            'user' => $me,
            'notifications' => $notifications
        ]);
    }

    /**
     * GET /profile/{username}/edit
     * Formulario de edición (solo dueño o admin).
     */
    public function edit(string $username)
    {
        auth_require();
        $u = $this->findByUsername($username);
        if (!$u) abort(404);
        $this->authorizeOwnerOrAdmin($u['id']);

        return view('profile/edit.php', [
            'title' => 'Editar perfil',
            'user'  => $u,
        ]);
    }

    /**
     * POST /profile/{username}
     * Actualiza perfil: username, email (opcional), bio, links, avatar.
     */
    public function update(string $username)
    {
        auth_require();
        csrf_require_post();

        $u = $this->findByUsername($username);
        if (!$u) abort(404);
        $this->authorizeOwnerOrAdmin($u['id']);

        // Inputs
        $new_username = trim($_POST['username'] ?? $u['username']);
        $email        = trim($_POST['email'] ?? (string)($u['email'] ?? ''));
        $bio          = trim($_POST['bio'] ?? (string)($u['bio'] ?? ''));
        $links        = $this->collectLinksFromRequest($_POST['links'] ?? []);

        // Validación
        $errors = [];
        if (!preg_match('/^[a-z0-9._]{3,20}$/i', $new_username)) {
            $errors[] = 'El username debe tener 3–20 caracteres (letras, números, punto o guion bajo).';
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Email inválido.';
        }
        if (mb_strlen($bio) > 280) {
            $errors[] = 'La bio no puede exceder 280 caracteres.';
        }
        if ($new_username !== $u['username']) {
            $exists = (int) db_one('SELECT COUNT(*) FROM users WHERE username = ? AND id <> ?', [$new_username, $u['id']]);
            if ($exists > 0) $errors[] = 'Ese username ya está en uso.';
        }

        // Avatar (opcional)
        $avatar_path = $u['avatar'] ?? null;
        if (!empty($_FILES['avatar']) && $_FILES['avatar']['error'] !== UPLOAD_ERR_NO_FILE) {
            try {
                ensure_dir(PUBLIC_PATH . '/uploads/avatars');
                // MIME real + tamaño máx 5MB
                $rel = upload_move_validated(
                    $_FILES['avatar'],
                    PUBLIC_PATH . '/uploads/avatars',
                    ['image/jpeg', 'image/png', 'image/webp'],
                    5
                );
                $avatar_path = '/uploads/avatars/' . basename($rel);

                // Procesado opcional (miniaturas/redondeo) si existe ImageService
                if (class_exists('\\App\\Services\\ImageService')) {
                    \App\Services\ImageService::processAvatar(PUBLIC_PATH . $avatar_path);
                }
            } catch (\Throwable $e) {
                $errors[] = 'No pudimos subir tu avatar: ' . $e->getMessage();
            }
        }

        if (!empty($errors)) {
            flash('error', implode(' ', $errors));
            $_SESSION['_old_profile'] = [
                'username' => $new_username,
                'email'    => $email,
                'bio'      => $bio,
                'links'    => $links,
            ];
            return redirect('/profile/' . e($u['username']) . '/edit');
        }

        // Persistencia
        db_exec(
            'UPDATE users
                SET username = ?, email = NULLIF(?, ""),
                    bio = ?, links_json = ?, avatar = ?, updated_at = NOW()
              WHERE id = ?',
            [$new_username, $email, $bio, json_encode($links, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE), $avatar_path, $u['id']]
        );

        // Si cambió username, redirigimos a la nueva URL
        $final_username = $new_username;
        flash('success', 'Perfil actualizado.');
        return redirect('/profile/' . urlencode($final_username));
    }

    /**
     * POST /profile/{username}/follow
     * Seguir a un usuario. Devuelve JSON si es una llamada AJAX, si no redirige.
     */
    public function follow(string $username)
    {
        auth_require();
        csrf_require_post();

        $target = $this->findByUsername($username);
        if (!$target) abort(404);
        $me_id = auth_user_id();
        if ($me_id === $target['id']) return $this->jsonOrBack(['ok' => false, 'error' => 'No puedes seguirte a ti mismo.']);

        // Inserta si no existe ya
        db_exec('INSERT IGNORE INTO follows (follower_id, followed_id, created_at) VALUES (?, ?, NOW())', [$me_id, $target['id']]);

        // Métrica ligera: opcional registrar en audit_logs
        app_log("follow:{$me_id}=>{$target['id']}");

        return $this->jsonOrBack(['ok' => true, 'following' => true]);
    }

    /**
     * POST /profile/{username}/unfollow
     * Dejar de seguir a un usuario.
     */
    public function unfollow(string $username)
    {
        auth_require();
        csrf_require_post();

        $target = $this->findByUsername($username);
        if (!$target) abort(404);
        $me_id = auth_user_id();

        db_exec('DELETE FROM follows WHERE follower_id = ? AND followed_id = ?', [$me_id, $target['id']]);

        app_log("unfollow:{$me_id}!>{$target['id']}");

        return $this->jsonOrBack(['ok' => true, 'following' => false]);
    }

    /**
     * GET /profile/{username}/followers
     */
    public function followers(string $username)
    {
        $u = $this->findByUsername($username);
        if (!$u) abort(404);

        [$page, $per, $offset, $limit] = paginate(24);
        $rows = db_all(
            'SELECT f.follower_id as id, us.username, us.avatar, us.verified, us.membership
               FROM follows f
               JOIN users us ON us.id = f.follower_id
              WHERE f.followed_id = ?
              ORDER BY f.created_at DESC
              LIMIT ? OFFSET ?',
            [$u['id'], $limit, $offset]
        );

        return view('profile/followers.php', [
            'title' => 'Seguidores de @' . $u['username'],
            'user'  => $u,
            'rows'  => $rows,
            'page'  => $page,
            'per'   => $per,
        ]);
    }

    /**
     * GET /profile/{username}/following
     */
    public function following(string $username)
    {
        $u = $this->findByUsername($username);
        if (!$u) abort(404);

        [$page, $per, $offset, $limit] = paginate(24);
        $rows = db_all(
            'SELECT f.followed_id as id, us.username, us.avatar, us.verified, us.membership
               FROM follows f
               JOIN users us ON us.id = f.followed_id
              WHERE f.follower_id = ?
              ORDER BY f.created_at DESC
              LIMIT ? OFFSET ?',
            [$u['id'], $limit, $offset]
        );

        return view('profile/following.php', [
            'title' => 'Siguiendo de @' . $u['username'],
            'user'  => $u,
            'rows'  => $rows,
            'page'  => $page,
            'per'   => $per,
        ]);
    }

    /* ------------------------ Helpers privados ------------------------ */

    private function findByUsername(string $username): ?array
    {
        $username = trim($username);
        if ($username === '') return null;
        $row = db_row('SELECT id, username, wallet_address, email, bio, links_json, avatar, role, membership, creator, verified, strikes_count, created_at, updated_at FROM users WHERE username = ?', [$username]);
        if ($row && !empty($row['links_json'])) {
            $row['links'] = json_decode((string)$row['links_json'], true) ?: [];
        } else {
            $row['links'] = [];
        }
        return $row ?: null;
    }

    private function authorizeOwnerOrAdmin(int $owner_id): void
    {
        $me = current_user();
        if (!$me) abort(403);
        if ($me['role'] === 'admin') return;
        if ($me['id'] !== (int)$owner_id) abort(403, 'No tienes permiso para editar este perfil.');
    }

    private function collectLinksFromRequest(array $links): array
    {
        // Normaliza campos comunes; limpia espacios; elimina vacíos.
        $map = [
            'website', 'x', 'twitter', 'instagram', 'telegram',
            'youtube', 'tiktok', 'github', 'discord'
        ];
        $out = [];
        foreach ($map as $k) {
            if (!isset($links[$k])) continue;
            $v = trim((string)$links[$k]);
            if ($v === '') continue;
            // Asegurar prefijo http(s) cuando aplica (excepto handles)
            if (in_array($k, ['website', 'github', 'youtube', 'tiktok']) && !preg_match('#^https?://#i', $v)) {
                $v = 'https://' . $v;
            }
            $out[$k] = $v;
        }
        return $out;
    }

    private function wantsJson(): bool
    {
        $h = $_SERVER['HTTP_ACCEPT'] ?? '';
        $xhr = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
        return str_contains($h, 'application/json') || strcasecmp($xhr, 'XMLHttpRequest') === 0;
    }

    private function jsonOrBack(array $payload)
    {
        if ($this->wantsJson()) {
            return json($payload);
        }
        if ($payload['ok'] ?? false) {
            flash('success', isset($payload['following']) && $payload['following'] ? 'Ahora sigues a este usuario.' : 'Has dejado de seguir.');
        } else {
            flash('error', $payload['error'] ?? 'Acción no procesada.');
        }
        // Redirige a la referrer segura o al home
        $ref = $_SERVER['HTTP_REFERER'] ?? '/';
        $url = parse_url($ref);
        $safe = $ref && isset($url['path']) ? $url['path'] . (isset($url['query']) ? '?' . $url['query'] : '') : '/';
        return redirect($safe);
    }
}
