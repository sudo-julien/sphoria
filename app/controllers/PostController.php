<?php
declare(strict_types=1);

namespace App\Controllers;

class PostController
{
    /**
     * GET /posts
     * Listado de posts con restricción a comunidades
     */
    public function index()
    {
        auth_require();
        
        [$page, $per, $offset, $limit] = paginate(20);
        $params = [];
        $wheres = ['p.status = "active"', 'p.community_id IS NOT NULL']; // Solo posts en comunidades

        // Filtros
        if (isset($_GET['promoted']) && $_GET['promoted'] == '1') {
            $wheres[] = '(p.is_promoted = 1 AND (p.promoted_until IS NULL OR p.promoted_until > NOW()))';
        }

        if (!empty($_GET['community'])) {
            $communitySlug = trim((string)$_GET['community']);
            $wheres[] = 'c.slug = ?';
            $params[] = $communitySlug;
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
            "SELECT p.id, p.title, p.body, p.images_json, p.views, p.likes, p.dislikes, p.is_promoted, p.created_at,
                    u.username, u.avatar, u.membership, u.verified,
                    c.title as community_title, c.slug as community_slug, c.image as community_image
               FROM posts p
               JOIN users u ON u.id = p.user_id
               JOIN communities c ON c.id = p.community_id
              WHERE $whereSql
              ORDER BY p.created_at DESC
              LIMIT ? OFFSET ?",
            array_merge($params, [$limit, $offset])
        );

        // Cargar encuestas para posts que las tengan
        foreach ($rows as &$row) {
            $row['poll'] = $this->getPostPoll($row['id']);
            $row['images'] = json_decode($row['images_json'] ?? '[]', true);
        }

        $total = db_one("SELECT COUNT(*) FROM posts p JOIN communities c ON c.id = p.community_id WHERE $whereSql", $params);

        return view('posts/list.php', [
            'title' => 'Posts',
            'posts' => $rows,
            'pagination' => [
                'page' => $page,
                'per' => $per,
                'total' => $total,
                'pages' => ceil($total / $per)
            ]
        ]);
    }

    /**
     * GET /posts/create
     * Formulario de creación de post (solo en comunidades)
     */
    public function create()
    {
        auth_require();
        
        // Obtener comunidades del usuario
        $communities = db_all(
            "SELECT c.id, c.title, c.slug, c.image, c.membership_required
             FROM communities c
             LEFT JOIN community_members cm ON cm.community_id = c.id AND cm.user_id = ?
             WHERE c.status = 'active' AND (c.membership_required = 0 OR cm.id IS NOT NULL)
             ORDER BY c.title",
            [auth_user_id()]
        );

        if (empty($communities)) {
            flash('error', 'Debes unirte a una comunidad para crear posts.');
            return redirect('/communities');
        }

        return view('posts/create.php', [
            'title' => 'Crear Post',
            'communities' => $communities
        ]);
    }

    /**
     * POST /posts
     * Crear nuevo post (solo en comunidades)
     */
    public function store()
    {
        auth_require();
        csrf_require_post();

        $validator = validator($_POST);
        $validator
            ->required('title', 'El título es requerido')
            ->required('body', 'El contenido es requerido')
            ->required('community_id', 'Debes seleccionar una comunidad')
            ->min('title', 5, 'El título debe tener al menos 5 caracteres')
            ->max('title', 200, 'El título no puede exceder 200 caracteres')
            ->min('body', 10, 'El contenido debe tener al menos 10 caracteres')
            ->max('body', 5000, 'El contenido no puede exceder 5000 caracteres');

        if ($validator->hasErrors()) {
            flash('error', implode(' ', $validator->getErrors()));
            $_SESSION['old'] = $_POST;
            return redirect('/posts/create');
        }

        $communityId = (int)$_POST['community_id'];
        $userId = auth_user_id();

        // Verificar que el usuario pertenece a la comunidad
        $membership = db_row(
            "SELECT id FROM community_members WHERE community_id = ? AND user_id = ?",
            [$communityId, $userId]
        );

        if (!$membership) {
            flash('error', 'No perteneces a esta comunidad.');
            return redirect('/posts/create');
        }

        try {
            $postId = bin2hex(random_bytes(16));
            
            // Procesar hashtags
            $hashtags = $this->extractHashtags($_POST['body'] ?? '');
            
            // Procesar imágenes
            $images = $this->processImages($_FILES['images'] ?? []);

            db_exec(
                "INSERT INTO posts (id, user_id, community_id, title, body, images_json, hashtags_json, status, created_at, updated_at) 
                 VALUES (?, ?, ?, ?, ?, ?, ?, 'active', ?, ?)",
                [
                    $postId,
                    $userId,
                    $communityId,
                    trim($_POST['title']),
                    trim($_POST['body']),
                    json_encode($images),
                    json_encode($hashtags),
                    now_utc(),
                    now_utc()
                ]
            );

            // Crear encuesta si se especificó
            if (!empty($_POST['poll_question']) && !empty($_POST['poll_option_a']) && !empty($_POST['poll_option_b'])) {
                $this->createPollForPost($postId, $_POST);
            }

            flash('success', 'Post creado exitosamente.');
            return redirect('/c/' . db_one("SELECT slug FROM communities WHERE id = ?", [$communityId]));

        } catch (Exception $e) {
            error_log("Error creating post: " . $e->getMessage());
            flash('error', 'Error al crear el post. Inténtalo de nuevo.');
            return redirect('/posts/create');
        }
    }

    /**
     * GET /posts/{id}
     * Ver post individual
     */
    public function show(string $id)
    {
        $post = db_row(
            "SELECT p.*, u.username, u.avatar, u.membership, u.verified,
                    c.title as community_title, c.slug as community_slug, c.image as community_image
             FROM posts p
             JOIN users u ON u.id = p.user_id
             JOIN communities c ON c.id = p.community_id
             WHERE p.id = ? AND p.status = 'active'",
            [$id]
        );

        if (!$post) {
            return abort(404);
        }

        // Incrementar vistas
        db_exec("UPDATE posts SET views = views + 1 WHERE id = ?", [$id]);

        // Cargar encuesta
        $post['poll'] = $this->getPostPoll($id);
        $post['images'] = json_decode($post['images_json'] ?? '[]', true);

        return view('posts/show.php', [
            'title' => $post['title'],
            'post' => $post
        ]);
    }

    /**
     * POST /posts/{id}/react
     * Reaccionar a un post
     */
    public function react(string $id)
    {
        auth_require();
        csrf_require_post();

        $type = $_POST['type'] ?? 'like';
        $userId = auth_user_id();

        if (!in_array($type, ['like', 'dislike'])) {
            return json_response(['error' => 'Tipo de reacción inválido'], 400);
        }

        try {
            // Verificar si ya reaccionó
            $existing = db_row(
                "SELECT id, type FROM post_reactions WHERE post_id = ? AND user_id = ?",
                [$id, $userId]
            );

            if ($existing) {
                if ($existing['type'] === $type) {
                    // Quitar reacción
                    db_exec("DELETE FROM post_reactions WHERE id = ?", [$existing['id']]);
                    db_exec("UPDATE posts SET {$type}s = {$type}s - 1 WHERE id = ?", [$id]);
                } else {
                    // Cambiar reacción
                    db_exec("UPDATE post_reactions SET type = ? WHERE id = ?", [$type, $existing['id']]);
                    $otherType = $type === 'like' ? 'dislike' : 'like';
                    db_exec("UPDATE posts SET {$otherType}s = {$otherType}s - 1, {$type}s = {$type}s + 1 WHERE id = ?", [$id]);
                }
            } else {
                // Nueva reacción
                db_exec(
                    "INSERT INTO post_reactions (post_id, user_id, type, created_at) VALUES (?, ?, ?, ?)",
                    [$id, $userId, $type, now_utc()]
                );
                db_exec("UPDATE posts SET {$type}s = {$type}s + 1 WHERE id = ?", [$id]);
            }

            // Obtener nuevos conteos
            $counts = db_row("SELECT likes, dislikes FROM posts WHERE id = ?", [$id]);

            return json_response([
                'success' => true,
                'likes' => $counts['likes'],
                'dislikes' => $counts['dislikes']
            ]);

        } catch (Exception $e) {
            error_log("Error reacting to post: " . $e->getMessage());
            return json_response(['error' => 'Error al procesar reacción'], 500);
        }
    }

    /**
     * POST /posts/{id}/delete
     * Eliminar post
     */
    public function destroy(string $id)
    {
        auth_require();
        csrf_require_post();

        $userId = auth_user_id();
        
        // Verificar que el usuario es el autor
        $post = db_row("SELECT user_id FROM posts WHERE id = ?", [$id]);
        
        if (!$post || $post['user_id'] !== $userId) {
            return json_response(['error' => 'No tienes permisos para eliminar este post'], 403);
        }

        try {
            db_exec("UPDATE posts SET status = 'deleted' WHERE id = ?", [$id]);
            
            return json_response(['success' => true, 'message' => 'Post eliminado exitosamente']);

        } catch (Exception $e) {
            error_log("Error deleting post: " . $e->getMessage());
            return json_response(['error' => 'Error al eliminar post'], 500);
        }
    }

    /**
     * POST /posts/{id}/promote
     * Promocionar post con crypto
     */
    public function promote(string $id)
    {
        auth_require();
        csrf_require_post();

        $userId = auth_user_id();
        
        // Verificar que el usuario es el autor
        $post = db_row("SELECT user_id FROM posts WHERE id = ?", [$id]);
        
        if (!$post || $post['user_id'] !== $userId) {
            return json_response(['error' => 'No tienes permisos para promocionar este post'], 403);
        }

        $validator = validator($_POST);
        $validator
            ->required('type', 'Tipo de promoción requerido')
            ->required('duration', 'Duración requerida')
            ->required('budget', 'Presupuesto requerido')
            ->required('tx_hash', 'Hash de transacción requerido');

        if ($validator->hasErrors()) {
            return json_response(['error' => implode(' ', $validator->getErrors())], 400);
        }

        try {
            $type = $_POST['type'];
            $duration = (int)$_POST['duration'];
            $budget = (float)$_POST['budget'];
            $txHash = $_POST['tx_hash'];

            // Calcular fecha de fin
            $promotedUntil = date('Y-m-d H:i:s', strtotime("+{$duration} days"));

            db_exec(
                "UPDATE posts SET is_promoted = 1, promoted_until = ?, promotion_type = ?, promotion_budget = ?, promotion_tx = ? WHERE id = ?",
                [$promotedUntil, $type, $budget, $txHash, $id]
            );

            return json_response([
                'success' => true,
                'message' => 'Post promocionado exitosamente',
                'promoted_until' => $promotedUntil
            ]);

        } catch (Exception $e) {
            error_log("Error promoting post: " . $e->getMessage());
            return json_response(['error' => 'Error al promocionar post'], 500);
        }
    }

    /**
     * Obtener encuesta de un post
     */
    private function getPostPoll(string $postId): ?array
    {
        $poll = db_row(
            "SELECT * FROM polls WHERE post_id = ? AND status = 'active'",
            [$postId]
        );

        if (!$poll) {
            return null;
        }

        // Calcular porcentajes
        $totalVotes = $poll['votes_a'] + $poll['votes_b'];
        
        if ($totalVotes > 0) {
            $poll['percent_a'] = round(($poll['votes_a'] / $totalVotes) * 100, 1);
            $poll['percent_b'] = round(($poll['votes_b'] / $totalVotes) * 100, 1);
        } else {
            $poll['percent_a'] = 0;
            $poll['percent_b'] = 0;
        }

        // Calcular tiempo restante
        $poll['time_remaining'] = $this->calculateTimeRemaining($poll['ends_at']);

        return $poll;
    }

    /**
     * Crear encuesta para un post
     */
    private function createPollForPost(string $postId, array $data): void
    {
        $pollId = bin2hex(random_bytes(16));
        $type = $data['poll_type'] ?? 'free';
        $duration = $type === 'paid' ? (int)($data['poll_duration'] ?? 7) : null;
        
        $endsAt = $duration ? date('Y-m-d H:i:s', strtotime("+{$duration} days")) : null;

        db_exec(
            "INSERT INTO polls (id, post_id, question, option_a, option_b, type, ends_at, created_at) 
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $pollId,
                $postId,
                trim($data['poll_question']),
                trim($data['poll_option_a']),
                trim($data['poll_option_b']),
                $type,
                $endsAt,
                now_utc()
            ]
        );
    }

    /**
     * Procesar imágenes subidas
     */
    private function processImages(array $files): array
    {
        $images = [];
        
        if (empty($files['name'][0])) {
            return $images;
        }

        $uploadDir = APP_PATH . '/uploads/posts/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        for ($i = 0; $i < count($files['name']); $i++) {
            if ($files['error'][$i] === UPLOAD_ERR_OK) {
                $extension = pathinfo($files['name'][$i], PATHINFO_EXTENSION);
                $filename = bin2hex(random_bytes(16)) . '.' . $extension;
                $filepath = $uploadDir . $filename;
                
                if (move_uploaded_file($files['tmp_name'][$i], $filepath)) {
                    $images[] = '/uploads/posts/' . $filename;
                }
            }
        }

        return $images;
    }

    /**
     * Extraer hashtags del texto
     */
    private function extractHashtags(string $text): array
    {
        preg_match_all('/#(\w+)/', $text, $matches);
        return array_unique(array_map('strtolower', $matches[1]));
    }

    /**
     * Calcular tiempo restante
     */
    private function calculateTimeRemaining(string $endsAt): string
    {
        $now = new DateTime();
        $end = new DateTime($endsAt);
        $diff = $now->diff($end);

        if ($diff->invert) {
            return 'Finalizada';
        }

        if ($diff->days > 0) {
            return $diff->days . ' días restantes';
        } elseif ($diff->h > 0) {
            return $diff->h . ' horas restantes';
        } else {
            return $diff->i . ' minutos restantes';
        }
    }
}
