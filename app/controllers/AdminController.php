<?php
declare(strict_types=1);

namespace App\Controllers;

class AdminController
{
    /* =========================== DASHBOARD =========================== */

    /**
     * GET /admin
     * KPIs rápidos para el panel.
     */
    public function dashboard()
    {
        require_admin();

        $users_total      = (int) db_one('SELECT COUNT(*) FROM users');
        $users_creators   = (int) db_one('SELECT COUNT(*) FROM users WHERE creator=1');
        $posts_active     = (int) db_one('SELECT COUNT(*) FROM posts WHERE status="active"');
        $comments_total   = (int) db_one('SELECT COUNT(*) FROM comments');
        $promos_active    = (int) db_one('SELECT COUNT(*) FROM promotions WHERE status="active"');
        $reports_open     = (int) db_one('SELECT COUNT(*) FROM reports WHERE status="open"');
        $polls_open       = (int) db_one('SELECT COUNT(*) FROM polls WHERE status="open"');
        $creator_pending  = (int) db_one('SELECT COUNT(*) FROM creator_requests WHERE status="pending"');
        $ads_active       = (int) db_one('SELECT COUNT(*) FROM ads WHERE active=1');

        // Últimos 7 días: usuarios y posts por día
        $users_7d = db_all(
            "SELECT DATE(created_at) d, COUNT(*) c FROM users
              WHERE created_at >= (UTC_TIMESTAMP() - INTERVAL 7 DAY)
              GROUP BY d ORDER BY d ASC"
        );
        $posts_7d = db_all(
            "SELECT DATE(created_at) d, COUNT(*) c FROM posts
              WHERE created_at >= (UTC_TIMESTAMP() - INTERVAL 7 DAY)
              GROUP BY d ORDER BY d ASC"
        );

        // Top 5 posts recientes por score simple (vistas + 3*likes - 2*dislikes)
        $top_posts = db_all(
            'SELECT p.id, p.title, p.views, p.likes, p.dislikes,
                    (p.views + 3*p.likes - 2*p.dislikes) AS score,
                    u.username
               FROM posts p
               JOIN users u ON u.id = p.user_id
              WHERE p.created_at >= (UTC_TIMESTAMP() - INTERVAL 14 DAY) AND p.status="active"
              ORDER BY score DESC
              LIMIT 5'
        );

        return view('admin/dashboard.php', [
            'title' => 'Panel de administración',
            'kpi'   => compact(
                'users_total','users_creators','posts_active','comments_total',
                'promos_active','reports_open','polls_open','creator_pending','ads_active'
            ),
            'users_7d' => $users_7d,
            'posts_7d' => $posts_7d,
            'top_posts'=> $top_posts,
        ]);
    }

    /* =========================== REPORTES =========================== */

    /**
     * GET /admin/reports
     * Lista de reportes con filtros (?status=open|closed, ?type=post|comment|user, ?q=).
     */
    public function reports()
    {
        require_admin();
        [$page, $per, $offset, $limit] = paginate(30);

        $w = ['1=1'];
        $p = [];

        if (!empty($_GET['status']) && in_array($_GET['status'], ['open','closed'], true)) {
            $w[] = 'r.status = ?'; $p[] = $_GET['status'];
        }
        if (!empty($_GET['type']) && in_array($_GET['type'], ['post','comment','user'], true)) {
            $w[] = 'r.target_type = ?'; $p[] = $_GET['type'];
        }
        if (!empty($_GET['q'])) {
            $q = '%' . trim((string)$_GET['q']) . '%';
            // Búsqueda básica por razón o username del reportante
            $w[] = '(r.reason LIKE ? OR (SELECT username FROM users WHERE id = r.reporter_id) LIKE ?)';
            $p[] = $q; $p[] = $q;
        }

        $rows = db_all(
            "SELECT r.id, r.target_type, r.target_id, r.reporter_id, r.reason, r.status, r.created_at,
                    r.resolved_by, r.resolution
               FROM reports r
              WHERE " . implode(' AND ', $w) . "
              ORDER BY r.status='open' DESC, r.created_at DESC
              LIMIT ? OFFSET ?",
            array_merge($p, [$limit, $offset])
        );

        // Cargar un mini-resumen del target
        foreach ($rows as &$r) {
            if ($r['target_type'] === 'post') {
                $r['target'] = db_row('SELECT id, title, status FROM posts WHERE id=?', [$r['target_id']]);
            } elseif ($r['target_type'] === 'comment') {
                $r['target'] = db_row('SELECT id, body FROM comments WHERE id=?', [$r['target_id']]);
            } elseif ($r['target_type'] === 'user') {
                $r['target'] = db_row('SELECT id, username, strikes_count, verified, membership FROM users WHERE id=?', [$r['target_id']]);
            }
            $r['reporter'] = db_row('SELECT id, username FROM users WHERE id=?', [$r['reporter_id']]);
        }

        return view('admin/reports.php', [
            'title' => 'Reportes',
            'rows'  => $rows,
            'page'  => $page,
            'per'   => $per,
        ]);
    }

    /**
     * POST /admin/reports/{id}/resolve
     * Acciones: dismiss | remove_post | remove_comment | strike_user | ban_user
     * Campos: action, reason (opcional), strike_reason (si aplica), ban_reason (si aplica)
     */
    public function resolveReport(int $id)
    {
        require_admin();
        csrf_require_post();

        $r = db_row('SELECT * FROM reports WHERE id=?', [$id]);
        if (!$r) abort(404);
        if ($r['status'] !== 'open') {
            flash('warning', 'El reporte ya está cerrado.');
            return redirect('/admin/reports');
        }

        $action = trim((string)($_POST['action'] ?? ''));
        $reason = trim((string)($_POST['reason'] ?? ''));

        db_tx(function () use ($r, $action, $reason) {
            // Ejecuta acción
            switch ($action) {
                case 'dismiss':
                    // nada más
                    break;

                case 'remove_post':
                    if ($r['target_type'] !== 'post') abort(400, 'Reporte no apunta a un post.');
                    db_exec('UPDATE posts SET status="removed", updated_at=NOW() WHERE id=?', [$r['target_id']]);
                    break;

                case 'remove_comment':
                    if ($r['target_type'] !== 'comment') abort(400, 'Reporte no apunta a un comentario.');
                    db_exec('DELETE FROM comments WHERE id=?', [$r['target_id']]);
                    break;

                case 'strike_user':
                    // strike al usuario target (si es user; si el reporte fue sobre post/comment, buscamos al autor)
                    $uid = $this->resolveUserIdFromReportTarget($r);
                    if (!$uid) abort(400, 'No se pudo identificar al usuario.');
                    $this->addStrikeInternal($uid, $reason !== '' ? $reason : 'Strike por contenido reportado', null);
                    break;

                case 'ban_user':
                    $uid = $this->resolveUserIdFromReportTarget($r);
                    if (!$uid) abort(400, 'No se pudo identificar al usuario.');
                    $this->banUserInternal($uid, $reason !== '' ? $reason : 'Ban por violaciones graves');
                    break;

                default:
                    abort(400, 'Acción inválida.');
            }

            // Cierra reporte
            db_exec(
                'UPDATE reports SET status="closed", resolved_by=?, resolution=?, created_at=created_at WHERE id=?',
                [auth_user_id(), $action . ($reason ? (': ' . $reason) : ''), $r['id']]
            );

            // Auditoría
            db_exec('INSERT INTO audit_logs (action, actor_id, payload_json, created_at) VALUES (?,?,?,NOW())',
                ['report.resolve', auth_user_id(),
                 json_encode(['report_id'=>$r['id'],'action'=>$action,'reason'=>$reason], JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE)]
            );
        });

        flash('success', 'Reporte resuelto.');
        return redirect('/admin/reports');
    }

    /* =========================== STRIKES =========================== */

    /**
     * GET /admin/strikes
     * Lista strikes; filtro ?user=username
     */
    public function strikes()
    {
        require_admin();
        [$page, $per, $offset, $limit] = paginate(30);

        $w = ['1=1']; $p = [];
        if (!empty($_GET['user'])) {
            $w[] = 'u.username = ?'; $p[] = trim((string)$_GET['user']);
        }

        $rows = db_all(
            "SELECT s.id, s.user_id, s.reason, s.created_at, s.expires_at,
                    u.username, u.strikes_count
               FROM strikes s
               JOIN users u ON u.id = s.user_id
              WHERE " . implode(' AND ', $w) . "
              ORDER BY s.created_at DESC
              LIMIT ? OFFSET ?",
            array_merge($p, [$limit, $offset])
        );

        return view('admin/strikes.php', [
            'title' => 'Strikes',
            'rows'  => $rows,
            'page'  => $page,
            'per'   => $per,
        ]);
    }

    /**
     * POST /admin/strikes/add
     * Campos: username, reason, days (opcional)
     */
    public function strikeAdd()
    {
        require_admin();
        csrf_require_post();

        $username = trim((string)($_POST['username'] ?? ''));
        $reason   = trim((string)($_POST['reason'] ?? ''));
        $days     = isset($_POST['days']) ? (int)$_POST['days'] : null;

        if ($username === '' || $reason === '') {
            flash('error', 'Username y razón son requeridos.');
            return redirect('/admin/strikes');
        }

        $u = db_row('SELECT id FROM users WHERE username=?', [$username]);
        if (!$u) {
            flash('error', 'Usuario no encontrado.');
            return redirect('/admin/strikes');
        }

        $this->addStrikeInternal($u['id'], $reason, $days);
        flash('success', 'Strike agregado.');
        return redirect('/admin/strikes');
    }

    /**
     * POST /admin/strikes/{id}/remove
     */
    public function strikeRemove(int $id)
    {
        require_admin();
        csrf_require_post();

        $s = db_row('SELECT id, user_id FROM strikes WHERE id=?', [$id]);
        if (!$s) abort(404);

        db_tx(function () use ($s) {
            db_exec('DELETE FROM strikes WHERE id=?', [$s['id']]);
            // Ajusta contador
            db_exec('UPDATE users SET strikes_count = GREATEST(strikes_count-1,0) WHERE id=?', [$s['user_id']]);
        });

        flash('success', 'Strike eliminado.');
        return redirect('/admin/strikes');
    }

    /* =========================== USUARIOS =========================== */

    /**
     * GET /admin/users
     * Listado con filtros (?q=, ?role=user|admin, ?membership=, ?creator=1, ?verified=1)
     */
    public function users()
    {
        require_admin();
        [$page, $per, $offset, $limit] = paginate(30);

        $w = ['1=1']; $p = [];
        if (!empty($_GET['q'])) {
            $q = '%' . trim((string)$_GET['q']) . '%';
            $w[] = '(u.username LIKE ? OR u.wallet_address LIKE ? OR u.email LIKE ?)';
            $p[] = $q; $p[] = $q; $p[] = $q;
        }
        if (!empty($_GET['role']) && in_array($_GET['role'], ['user','admin'], true)) {
            $w[] = 'u.role = ?'; $p[] = $_GET['role'];
        }
        if (!empty($_GET['membership'])) {
            $w[] = 'u.membership = ?'; $p[] = $_GET['membership'];
        }
        if (isset($_GET['creator']) && $_GET['creator'] === '1') {
            $w[] = 'u.creator = 1';
        }
        if (isset($_GET['verified']) && $_GET['verified'] === '1') {
            $w[] = 'u.verified = 1';
        }

        $rows = db_all(
            "SELECT u.id, u.username, u.wallet_address, u.email, u.role, u.membership,
                    u.creator, u.verified, u.strikes_count, u.created_at
               FROM users u
              WHERE " . implode(' AND ', $w) . "
              ORDER BY u.created_at DESC
              LIMIT ? OFFSET ?",
            array_merge($p, [$limit, $offset])
        );

        return view('admin/users.php', [
            'title' => 'Usuarios',
            'rows'  => $rows,
            'page'  => $page,
            'per'   => $per,
        ]);
    }

    /**
     * POST /admin/users/{id}/role
     * Campos: role=user|admin
     */
    public function userSetRole(int $id)
    {
        require_admin();
        csrf_require_post();

        $role = trim((string)($_POST['role'] ?? ''));
        // DESACTIVADO: columna 'role' no existe en la tabla users
        // Usar 'status' para roles: 'active' (user), 'suspended' (moderado), 'banned' (baneado)
        $status = $role === 'admin' ? 'active' : 'active'; // mapear roles a status
        db_exec('UPDATE users SET status=? WHERE id=?', [$status, $id]);
        return $this->jsonOrBack(['ok'=>true, 'msg'=>'Estatus actualizado.'], '/admin/users');
    }

    /**
     * POST /admin/users/{id}/verify
     * Alterna verificación (palomita).
     */
    public function userToggleVerified(int $id)
    {
        require_admin();
        csrf_require_post();

        db_exec('UPDATE users SET verified = IF(verified=1,0,1) WHERE id=?', [$id]);
        return $this->jsonOrBack(['ok'=>true, 'msg'=>'Estatus de verificación actualizado.'], '/admin/users');
    }

    /**
     * POST /admin/users/{id}/ban
     * "Ban" simple: agrega strike permanente y deja strikes_count>=3.
     * (Fase 1: no hay columna banned; usamos strikes como política.)
     */
    public function userBan(int $id)
    {
        require_admin();
        csrf_require_post();

        $this->banUserInternal($id, 'Ban administrativo');
        return $this->jsonOrBack(['ok'=>true, 'msg'=>'Usuario baneado (strikes>=3).'], '/admin/users');
    }

    /**
     * POST /admin/users/{id}/unban
     * Quita strikes hasta quedar en 0.
     */
    public function userUnban(int $id)
    {
        require_admin();
        csrf_require_post();

        db_tx(function () use ($id) {
            db_exec('DELETE FROM strikes WHERE user_id=?', [$id]);
            db_exec('UPDATE users SET strikes_count = 0 WHERE id=?', [$id]);
        });

        return $this->jsonOrBack(['ok'=>true, 'msg'=>'Usuario desbaneado.'], '/admin/users');
    }

    /* =========================== POLLS (moderación) =========================== */

    /**
     * GET /admin/polls
     * Lista de encuestas con filtros (?status=open|closed, ?type=free|paid)
     */
    public function polls()
    {
        require_admin();
        [$page, $per, $offset, $limit] = paginate(30);

        $w = ['1=1']; $p = [];
        if (!empty($_GET['status']) && in_array($_GET['status'], ['open','closed'], true)) {
            $w[] = 'p.status = ?'; $p[] = $_GET['status'];
        }
        if (!empty($_GET['type']) && in_array($_GET['type'], ['free','paid'], true)) {
            $w[] = 'p.type = ?'; $p[] = $_GET['type'];
        }

        $rows = db_all(
            "SELECT p.id, p.question, p.type, p.entry_cost, p.entry_window_ends_at,
                    p.result_due_at, p.status, p.winner, p.created_at,
                    u.username AS creator_username
               FROM polls p
               JOIN users u ON u.id = p.creator_id
              WHERE " . implode(' AND ', $w) . "
              ORDER BY p.status='open' DESC, p.created_at DESC
              LIMIT ? OFFSET ?",
            array_merge($p, [$limit, $offset])
        );

        return view('admin/polls.php', [
            'title' => 'Encuestas',
            'rows'  => $rows,
            'page'  => $page,
            'per'   => $per,
        ]);
    }

    /**
     * POST /admin/polls/{id}/close
     * Fuerza cierre; opcional winner=A|B.
     */
    public function pollClose(int $id)
    {
        require_admin();
        csrf_require_post();

        $winner = strtoupper(trim((string)($_POST['winner'] ?? '')));
        if ($winner !== '' && !in_array($winner, ['A','B'], true)) {
            flash('error', 'Ganador inválido.');
            return redirect('/admin/polls');
        }

        db_exec('UPDATE polls SET status="closed", winner = NULLIF(?, ""), updated_at=NOW() WHERE id=?', [$winner, $id]);
        flash('success', 'Encuesta cerrada.');
        return redirect('/admin/polls');
    }

    /* =========================== ADS =========================== */

    /**
     * GET /admin/ads
     * Revisión básica de anuncios.
     */
    public function ads()
    {
        require_admin();
        [$page, $per, $offset, $limit] = paginate(30);

        $rows = db_all(
            "SELECT a.id, a.owner_id, a.placement, a.image, a.url, a.active,
                    u.username AS owner_username
               FROM ads a
               JOIN users u ON u.id = a.owner_id
              ORDER BY a.active DESC, a.id DESC
              LIMIT ? OFFSET ?",
            [$limit, $offset]
        );

        return view('admin/ads.php', [
            'title' => 'Anuncios',
            'rows'  => $rows,
            'page'  => $page,
            'per'   => $per,
        ]);
    }

    /**
     * POST /admin/ads/{id}/approve
     */
    public function adApprove(int $id)
    {
        require_admin();
        csrf_require_post();

        db_exec('UPDATE ads SET active=1 WHERE id=?', [$id]);
        flash('success', 'Anuncio aprobado.');
        return redirect('/admin/ads');
    }

    /**
     * POST /admin/ads/{id}/pause
     */
    public function adPause(int $id)
    {
        require_admin();
        csrf_require_post();

        db_exec('UPDATE ads SET active=0 WHERE id=?', [$id]);
        flash('success', 'Anuncio pausado.');
        return redirect('/admin/ads');
    }

    /* =========================== HELPERS =========================== */

    /** Agrega strike (y aumenta users.strikes_count). $days define expiración; null = sin expiración. */
    private function addStrikeInternal(int $userId, string $reason, ?int $days = null): void
    {
        $expires = null;
        if ($days !== null && $days > 0) {
            $expires = (new \DateTime('now', new \DateTimeZone('UTC')))->modify('+' . $days . ' days')->format('Y-m-d H:i:s');
        }

        db_tx(function () use ($userId, $reason, $expires) {
            db_exec('INSERT INTO strikes (user_id, reason, created_at, expires_at) VALUES (?,?, NOW(), ?)', [$userId, $reason, $expires]);
            db_exec('UPDATE users SET strikes_count = strikes_count + 1 WHERE id=?', [$userId]);
        });
    }

    /** Ban simple vía strikes: pone strikes_count>=3 y agrega strike "Ban". */
    private function banUserInternal(int $userId, string $reason): void
    {
        db_tx(function () use ($userId, $reason) {
            db_exec('INSERT INTO strikes (user_id, reason, created_at, expires_at) VALUES (?,?, NOW(), NULL)', [$userId, 'BAN: ' . $reason]);
            // Empuja contador a 3 si fuera menor
            $count = (int) db_one('SELECT strikes_count FROM users WHERE id=?', [$userId]);
            if ($count < 3) {
                db_exec('UPDATE users SET strikes_count = 3 WHERE id=?', [$userId]);
            }
        });
    }

    /**
     * Dado un reporte, devuelve user_id al que aplicar sanción:
     * - post => autor del post
     * - comment => autor del comentario
     * - user => el mismo target_id
     */
    private function resolveUserIdFromReportTarget(array $report): ?int
    {
        if ($report['target_type'] === 'user') return (int)$report['target_id'];

        if ($report['target_type'] === 'post') {
            $uid = db_one('SELECT user_id FROM posts WHERE id=?', [$report['target_id']]);
            return $uid ? (int)$uid : null;
        }
        if ($report['target_type'] === 'comment') {
            $uid = db_one('SELECT user_id FROM comments WHERE id=?', [$report['target_id']]);
            return $uid ? (int)$uid : null;
        }
        return null;
    }

    /** Respuesta JSON o redirect seguro. */
    private function jsonOrBack(array $payload, string $fallback = '/admin')
    {
        $h = $_SERVER['HTTP_ACCEPT'] ?? '';
        $xhr = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
        $wantsJson = str_contains($h, 'application/json') || strcasecmp($xhr, 'XMLHttpRequest') === 0;

        if ($wantsJson) return json($payload);

        if (($payload['ok'] ?? false) === true) {
            flash('success', $payload['msg'] ?? 'Acción realizada.');
        } else {
            flash('error', $payload['error'] ?? 'No se pudo completar la acción.');
        }

        $ref = $_SERVER['HTTP_REFERER'] ?? $fallback;
        $url = parse_url($ref);
        $safe = $ref && isset($url['path']) ? $url['path'] . (isset($url['query']) ? '?' . $url['query'] : '') : $fallback;
        return redirect($safe);
    }
}
