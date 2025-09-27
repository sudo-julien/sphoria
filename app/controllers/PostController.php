<?php
declare(strict_types=1);

namespace App\Controllers;

class PostController
{
    /**
     * GET /posts
     * Listado cronológico con paginación y filtros simples (?q=, ?hashtag=, ?promoted=1, ?user=).
     */
    public function index()
    {
        [$page, $per, $offset, $limit] = paginate(20);

        $params = [];
        $wheres = ['p.status = "active"'];

        if (isset($_GET['promoted']) && $_GET['promoted'] == '1') {
            $wheres[] = '(p.is_promoted = 1 AND (p.promoted_until IS NULL OR p.promoted_until > NOW()))';
        }

        if (!empty($_GET['hashtag'])) {
            $tag = mb_strtolower(trim((string)$_GET['hashtag']));
            $wheres[] = 'JSON_SEARCH(p.hashtags_json, "one", ?) IS NOT NULL';
            $params[] = $tag;
        }

        if (!empty($_GET['user'])) {
            $username = trim((string)$_GET['user']);
            $wheres[] = 'u.username = ?';
            $params[] = $username;
        }

        if (!empty($_GET['q'])) {
            $q = '%' . trim((string)$_GET['q']) . '%';
            $wheres[] = '(p.title LIKE ? OR p.body LIKE ?)';
            $params[] = $q; $params[] = $q;
        }

        $whereSql = implode(' AND ', $wheres);

        $rows = db_all(
            "SELECT p.id, p.title, p.images_json, p.views, p.likes, p.dislikes, p.is_promoted, p.created_at,
                    u.username, u.avatar, u.membership, u.verified
               FROM posts p
               JOIN users u ON u.id = p.user_id
              WHERE $whereSql
              ORDER BY p.created_at DESC
              LIMIT ? OFFSET ?",
            array_merge($params, [$limit, $offset])
        );

        return view('posts/list.php', [
            'title' => 'Posts',
            'rows'  => $rows,
            'page'  => $page,
            'per'   => $per,
        ]);
    }

    /**
     * GET /posts/{id}
     * Muestra un post y registra vista única (por user o IP).
     */
    public function show(int $id)
    {
        $post = $this->findPost($id, mustBeActive: true);
        if (!$post) abort(404, 'Post no encontrado');

        // Registrar vista única (ventana: 24h)
        $viewerId = auth_user_id();
        $ipHash   = ip_hash();
        $exists = (int) db_one(
            'SELECT COUNT(*) FROM post_views
              WHERE post_id=? AND ( (user_id IS NOT NULL AND user_id = ?) OR (user_id IS NULL AND ip_hash = ?) )
                AND created_at >= (NOW() - INTERVAL 24 HOUR)',
            [$post['id'], $viewerId ?? 0, $ipHash]
        );

        if ($exists === 0) {
            db_exec('INSERT INTO post_views (post_id, user_id, ip_hash, created_at) VALUES (?, ?, ?, NOW())',
                [$post['id'], $viewerId, $viewerId ? null : $ipHash]
            );
            db_exec('UPDATE posts SET views = views + 1 WHERE id = ?', [$post['id']]);
            $post['views']++;
        }

        // Reacciones del usuario actual
        $myReaction = null;
        if ($viewerId) {
            $myReaction = db_one('SELECT type FROM post_reactions WHERE post_id=? AND user_id=?', [$post['id'], $viewerId]) ?: null;
        }

        // Comentarios
        [$page, $per, $offset, $limit] = paginate(25);
        $comments = db_all(
            'SELECT c.id, c.body, c.created_at, u.username, u.avatar, u.verified, u.membership
               FROM comments c
               JOIN users u ON u.id = c.user_id
              WHERE c.post_id = ?
              ORDER BY c.created_at ASC
              LIMIT ? OFFSET ?',
            [$post['id'], $limit, $offset]
        );

        return view('posts/show.php', [
            'title'      => $post['title'],
            'post'       => $post,
            'myReaction' => $myReaction,
            'comments'   => $comments,
            'page'       => $page,
            'per'        => $per,
        ]);
    }

    /**
     * GET /posts/create
     * Formulario de nuevo post (enforce cooldown por plan).
     */
    public function create()
    {
        auth_require();
        $this->enforcePostCooldown(current_user());
        return view('posts/create.php', [
            'title' => 'Crear post',
        ]);
    }

    /**
     * POST /posts
     * Crea un post con imágenes (opcionales) y hashtags extraídos del body/título.
     */
    public function store()
    {
        auth_require();
        csrf_require_post();
        $me = current_user();
        $this->enforcePostCooldown($me);

        $title        = trim($_POST['title'] ?? '');
        $body         = trim($_POST['body'] ?? '');
        $community_id = isset($_POST['community_id']) && $_POST['community_id'] !== '' ? (int)$_POST['community_id'] : null;

        $errors = [];
        if ($title === '' || mb_strlen($title) < 3) $errors[] = 'El título debe tener al menos 3 caracteres.';
        if (mb_strlen($title) > 120) $errors[] = 'El título no puede exceder 120 caracteres.';
        if (mb_strlen($body) > 5000) $errors[] = 'El contenido no puede exceder 5000 caracteres.';
        if ($community_id !== null) {
            $c = db_one('SELECT COUNT(*) FROM communities WHERE id=?', [$community_id]);
            if ((int)$c === 0) $errors[] = 'La comunidad seleccionada no existe.';
        }

        // Subida de imágenes (múltiple, opcional)
        $images = [];
        if (!empty($_FILES['images']) && is_array($_FILES['images']['name'])) {
            $maxFiles = 6;
            $count = min(count($_FILES['images']['name']), $maxFiles);
            ensure_dir(PUBLIC_PATH . '/uploads/posts');

            for ($i = 0; $i < $count; $i++) {
                $file = [
                    'name'     => $_FILES['images']['name'][$i],
                    'type'     => $_FILES['images']['type'][$i],
                    'tmp_name' => $_FILES['images']['tmp_name'][$i],
                    'error'    => $_FILES['images']['error'][$i],
                    'size'     => $_FILES['images']['size'][$i],
                ];
                if ($file['error'] === UPLOAD_ERR_NO_FILE) continue;
                try {
                    $rel = upload_move_validated(
                        $file,
                        PUBLIC_PATH . '/uploads/posts',
                        ['image/jpeg', 'image/png', 'image/webp', 'image/gif'],
                        8 // MB por archivo
                    );
                    $stored = '/uploads/posts/' . basename($rel);

                    // Procesado opcional (thumbnails) si existe ImageService
                    if (class_exists('\\App\\Services\\ImageService')) {
                        $meta = \App\Services\ImageService::processPostImage(PUBLIC_PATH . $stored);
                        $images[] = array_merge(['src' => $stored], $meta ?: []);
                    } else {
                        $images[] = ['src' => $stored];
                    }
                } catch (\Throwable $e) {
                    $errors[] = 'No pudimos subir una imagen: ' . $e->getMessage();
                }
            }
        }

        if (!empty($errors)) {
            flash('error', implode(' ', $errors));
            $_SESSION['_old_post'] = ['title' => $title, 'body' => $body, 'community_id' => $community_id];
            return redirect('/posts/create');
        }

        // Hashtags
        $tags = array_values(array_unique(array_map('mb_strtolower', extract_hashtags($title . ' ' . $body))));

        // Inserción
        db_tx(function () use ($me, $community_id, $title, $body, $images, $tags) {
            db_exec(
                'INSERT INTO posts (community_id, user_id, title, body, images_json, hashtags_json, views, likes, dislikes, is_promoted, status, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, 0, 0, 0, 0, "active", NOW())',
                [$community_id, $me['id'], $title, $body, json_encode($images, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE), json_encode($tags)]
            );
            // Actualiza cooldown del usuario
            db_exec('UPDATE users SET last_post_at = NOW() WHERE id = ?', [$me['id']]);

            // (Opcional) actualizar métricas de hashtags (tabla aparte) si la tienes
            // foreach ($tags as $t) { db_exec('INSERT INTO hashtags (tag, uses) VALUES (?,1) ON DUPLICATE KEY UPDATE uses=uses+1', [$t]); }
        });

        flash('success', '¡Post publicado!');
        // Redirige al listado; si quieres, busca el id con LAST_INSERT_ID() y manda a /posts/{id}
        return redirect('/posts');
    }

    /**
     * GET /posts/{id}/edit
     * Formulario de edición (solo owner/admin).
     */
    public function edit(int $id)
    {
        auth_require();
        $post = $this->findPost($id, mustBeActive: false);
        if (!$post) abort(404);
        $this->authorizeOwnerOrAdmin($post);

        return view('posts/create.php', [
            'title' => 'Editar post',
            'post'  => $post,
            'is_edit' => true,
        ]);
    }

    /**
     * POST /posts/{id}/update
     * Actualiza título/cuerpo e imágenes (agregar nuevas; no gestionamos borrado individual aquí).
     */
    public function update(int $id)
    {
        auth_require();
        csrf_require_post();

        $post = $this->findPost($id, mustBeActive: false);
        if (!$post) abort(404);
        $this->authorizeOwnerOrAdmin($post);

        $title = trim($_POST['title'] ?? $post['title']);
        $body  = trim($_POST['body'] ?? $post['body']);

        $errors = [];
        if ($title === '' || mb_strlen($title) < 3) $errors[] = 'El título debe tener al menos 3 caracteres.';
        if (mb_strlen($title) > 120) $errors[] = 'El título no puede exceder 120 caracteres.';
        if (mb_strlen($body) > 5000) $errors[] = 'El contenido no puede exceder 5000 caracteres.';

        // Manejo de nuevas imágenes agregadas
        $images = $post['images_json'] ? json_decode($post['images_json'], true) : [];
        if (!empty($_FILES['images']) && is_array($_FILES['images']['name'])) {
            $remaining = max(0, 6 - count($images));
            $count = min(count($_FILES['images']['name']), $remaining);
            ensure_dir(PUBLIC_PATH . '/uploads/posts');

            for ($i = 0; $i < $count; $i++) {
                $file = [
                    'name'     => $_FILES['images']['name'][$i],
                    'type'     => $_FILES['images']['type'][$i],
                    'tmp_name' => $_FILES['images']['tmp_name'][$i],
                    'error'    => $_FILES['images']['error'][$i],
                    'size'     => $_FILES['images']['size'][$i],
                ];
                if ($file['error'] === UPLOAD_ERR_NO_FILE) continue;
                try {
                    $rel = upload_move_validated(
                        $file,
                        PUBLIC_PATH . '/uploads/posts',
                        ['image/jpeg', 'image/png', 'image/webp', 'image/gif'],
                        8
                    );
                    $stored = '/uploads/posts/' . basename($rel);

                    if (class_exists('\\App\\Services\\ImageService')) {
                        $meta = \App\Services\ImageService::processPostImage(PUBLIC_PATH . $stored);
                        $images[] = array_merge(['src' => $stored], $meta ?: []);
                    } else {
                        $images[] = ['src' => $stored];
                    }
                } catch (\Throwable $e) {
                    $errors[] = 'No pudimos subir una imagen: ' . $e->getMessage();
                }
            }
        }

        if (!empty($errors)) {
            flash('error', implode(' ', $errors));
            return redirect('/posts/' . $post['id'] . '/edit');
        }

        // Reextraer hashtags del contenido actualizado
        $tags = array_values(array_unique(array_map('mb_strtolower', extract_hashtags($title . ' ' . $body))));

        db_exec(
            'UPDATE posts SET title=?, body=?, images_json=?, hashtags_json=?, updated_at=NOW() WHERE id=?',
            [$title, $body, json_encode($images, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE), json_encode($tags), $post['id']]
        );

        flash('success', 'Post actualizado.');
        return redirect('/posts/' . $post['id']);
    }

    /**
     * POST /posts/{id}/delete
     * Borrado lógico (status=removed) por owner o admin.
     */
    public function destroy(int $id)
    {
        auth_require();
        csrf_require_post();

        $post = $this->findPost($id, mustBeActive: false);
        if (!$post) abort(404);
        $this->authorizeOwnerOrAdmin($post);

        db_exec('UPDATE posts SET status="removed", updated_at=NOW() WHERE id=?', [$post['id']]);
        flash('success', 'Post eliminado.');
        return redirect('/posts');
    }

    /**
     * POST /posts/{id}/react
     * Toggle like/dislike; elimina reacción si repite la misma.
     * Devuelve JSON si es AJAX.
     */
    public function react(int $id)
    {
        auth_require();
        csrf_require_post();

        $post = $this->findPost($id, mustBeActive: true);
        if (!$post) abort(404);
        $userId = auth_user_id();

        $type = strtolower(trim($_POST['type'] ?? ''));
        if (!in_array($type, ['like', 'dislike'], true)) {
            return $this->jsonOrBack(['ok' => false, 'error' => 'Tipo de reacción inválido.']);
        }

        $cur = db_row('SELECT id, type FROM post_reactions WHERE post_id=? AND user_id=?', [$post['id'], $userId]);

        db_tx(function () use ($cur, $type, $post, $userId) {
            if (!$cur) {
                db_exec('INSERT INTO post_reactions (post_id, user_id, type, created_at) VALUES (?,?,?,NOW())',
                    [$post['id'], $userId, $type]
                );
            } elseif ($cur['type'] === $type) {
                db_exec('DELETE FROM post_reactions WHERE id=?', [$cur['id']]);
            } else {
                db_exec('UPDATE post_reactions SET type=?, created_at=NOW() WHERE id=?', [$type, $cur['id']]);
            }

            // Recalcular conteos agregados
            $likes = (int) db_one('SELECT COUNT(*) FROM post_reactions WHERE post_id=? AND type="like"', [$post['id']]);
            $dislikes = (int) db_one('SELECT COUNT(*) FROM post_reactions WHERE post_id=? AND type="dislike"', [$post['id']]);
            db_exec('UPDATE posts SET likes=?, dislikes=? WHERE id=?', [$likes, $dislikes, $post['id']]);
        });

        // Respuesta
        $likes = (int) db_one('SELECT likes FROM posts WHERE id=?', [$post['id']]);
        $dislikes = (int) db_one('SELECT dislikes FROM posts WHERE id=?', [$post['id']]);
        return $this->jsonOrBack(['ok' => true, 'likes' => $likes, 'dislikes' => $dislikes, 'type' => $type]);
    }

    /**
     * POST /posts/{id}/comment
     * Crea comentario (texto plano).
     */
    public function commentStore(int $id)
    {
        auth_require();
        csrf_require_post();

        $post = $this->findPost($id, mustBeActive: true);
        if (!$post) abort(404);

        $body = trim($_POST['body'] ?? '');
        if ($body === '' || mb_strlen($body) < 2) {
            return $this->jsonOrBack(['ok' => false, 'error' => 'Escribe un comentario (mín. 2 caracteres).']);
        }
        if (mb_strlen($body) > 1000) {
            return $this->jsonOrBack(['ok' => false, 'error' => 'El comentario no puede exceder 1000 caracteres.']);
        }

        db_exec('INSERT INTO comments (post_id, user_id, body, created_at) VALUES (?, ?, ?, NOW())',
            [$post['id'], auth_user_id(), $body]
        );

        return $this->jsonOrBack(['ok' => true]);
    }

    /**
     * POST /posts/{postId}/comment/{commentId}/delete
     * Borra comentario propio o si eres owner del post o admin.
     */
    public function commentDestroy(int $postId, int $commentId)
    {
        auth_require();
        csrf_require_post();

        $post = $this->findPost($postId, mustBeActive: false);
        if (!$post) abort(404);

        $c = db_row('SELECT id, user_id FROM comments WHERE id=? AND post_id=?', [$commentId, $post['id']]);
        if (!$c) abort(404);

        $me = current_user();
        $can =
            $me['role'] === 'admin' ||
            (int)$c['user_id'] === (int)$me['id'] ||
            (int)$post['user_id'] === (int)$me['id'];

        if (!$can) abort(403, 'No puedes borrar este comentario.');

        db_exec('DELETE FROM comments WHERE id=?', [$c['id']]);
        return $this->jsonOrBack(['ok' => true]);
    }

    /**
     * POST /posts/{id}/report
     * Reporta un post con una razón.
     */
    public function report(int $id)
    {
        auth_require();
        csrf_require_post();

        $post = $this->findPost($id, mustBeActive: false);
        if (!$post) abort(404);

        $reason = trim($_POST['reason'] ?? '');
        if ($reason === '' || mb_strlen($reason) < 5) {
            return $this->jsonOrBack(['ok' => false, 'error' => 'Describe la razón (mín. 5 caracteres).']);
        }

        db_exec(
            'INSERT INTO reports (target_type, target_id, reporter_id, reason, status, created_at)
             VALUES ("post", ?, ?, ?, "open", NOW())',
            [$post['id'], auth_user_id(), $reason]
        );

        flash('success', 'Gracias, revisaremos este contenido.');
        return $this->jsonOrBack(['ok' => true]);
    }

    /* ============================ Helpers ============================ */

    private function findPost(int $id, bool $mustBeActive = true): ?array
    {
        $sql =
            'SELECT p.id, p.user_id, p.community_id, p.title, p.body, p.images_json, p.hashtags_json,
                    p.views, p.likes, p.dislikes, p.is_promoted, p.promoted_until, p.status, p.created_at, p.updated_at,
                    u.username, u.avatar, u.membership, u.verified
               FROM posts p
               JOIN users u ON u.id = p.user_id
              WHERE p.id = ?';
        $row = db_row($sql, [$id]);
        if (!$row) return null;
        if ($mustBeActive && $row['status'] !== 'active') return null;
        return $row;
    }

    private function authorizeOwnerOrAdmin(array $post): void
    {
        $me = current_user();
        if (!$me) abort(403);
        if ($me['role'] === 'admin') return;
        if ((int)$me['id'] !== (int)$post['user_id']) abort(403, 'No tienes permiso para esta acción.');
    }

    private function enforcePostCooldown(array $user): void
    {
        // Busca minutos por plan desde config/plans.php
        $plan   = strtolower((string)($user['membership'] ?? 'free'));
        $plans  = config('plans.memberships') ?: [];
        $cool   = $plans[$plan]['cooldowns']['post'] ?? 5; // fallback 5 min
        $last   = $user['last_post_at'] ?? null;

        if (!$last) return;

        $remaining = $this->minutesRemaining($last, (int)$cool);
        if ($remaining > 0) {
            $msg = sprintf('Debes esperar %d min antes de volver a postear con tu plan %s.', $remaining, ucfirst($plan));
            flash('error', $msg);
            redirect('/dashboard');
            exit;
        }
    }

    private function minutesRemaining(string $lastAt, int $cooldownMin): int
    {
        try {
            $last = new \DateTime($lastAt, new \DateTimeZone('UTC'));
        } catch (\Throwable $e) {
            return 0;
        }
        $now  = new \DateTime('now', new \DateTimeZone('UTC'));
        $diff = ($now->getTimestamp() - $last->getTimestamp()) / 60;
        $remain = (int)ceil($cooldownMin - $diff);
        return max(0, $remain);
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
        if (($payload['ok'] ?? false) === true) {
            flash('success', 'Acción realizada.');
        } else {
            flash('error', $payload['error'] ?? 'No se pudo completar la acción.');
        }
        $ref = $_SERVER['HTTP_REFERER'] ?? '/';
        $url = parse_url($ref);
        $safe = $ref && isset($url['path']) ? $url['path'] . (isset($url['query']) ? '?' . $url['query'] : '') : '/';
        return redirect($safe);
    }
}
