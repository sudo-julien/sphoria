<?php
declare(strict_types=1);

namespace App\Controllers;

class CreatorController
{
    /**
     * GET /creator/apply
     * Muestra formulario/brief con métricas actuales del usuario y requisitos sugeridos (plans.php).
     */
    public function applyForm()
    {
        auth_require();
        $me = current_user();

        $metrics = $this->computeMetrics((int)$me['id']);
        $reqs    = $this->creatorRequirements();
        $status  = $this->myCurrentStatus((int)$me['id']); // pending/approved/rejected/none
        $cooldownDays = $this->reapplyDays();

        return view('creator/apply.php', [
            'title'   => 'Solicitud de Creator',
            'user'    => $me,
            'metrics' => $metrics,
            'requirements' => $reqs,
            'status'  => $status,
            'cooldown_days' => $cooldownDays,
        ]);
    }

    /**
     * POST /creator/apply
     * Crea una solicitud "pending" si no hay una pendiente/reciente. Métricas se calculan server-side.
     */
    public function apply()
    {
        auth_require();
        csrf_require_post();

        $meId = auth_user_id();
        $me   = current_user();

        // Si ya es creator, no aplica.
        if (!empty($me['creator'])) {
            flash('warning', 'Ya tienes estatus de Creator.');
            return redirect('/dashboard');
        }

        // ¿Solicitud pendiente?
        $pending = db_one('SELECT COUNT(*) FROM creator_requests WHERE user_id=? AND status="pending"', [$meId]);
        if ((int)$pending > 0) {
            flash('warning', 'Ya tienes una solicitud pendiente.');
            return redirect('/creator/status');
        }

        // Si fue rechazada recientemente, aplica cooldown
        $last = db_row('SELECT status, created_at FROM creator_requests WHERE user_id=? ORDER BY created_at DESC LIMIT 1', [$meId]);
        if ($last && $last['status'] === 'rejected') {
            $reapply = $this->reapplyDays();
            $nextOk  = (new \DateTime($last['created_at'], new \DateTimeZone('UTC')))->modify('+' . $reapply . ' days');
            $now     = new \DateTime('now', new \DateTimeZone('UTC'));
            if ($now < $nextOk) {
                $left = $nextOk->diff($now);
                $daysLeft = max(1, (int)$left->format('%a'));
                flash('error', "Debes esperar ~{$daysLeft} día(s) para volver a postular.");
                return redirect('/creator/apply');
            }
        }

        // Métricas actuales
        $metrics = $this->computeMetrics($meId);

        // Crea solicitud
        db_exec(
            'INSERT INTO creator_requests (user_id, avg_post_views, followers_count, status, reviewed_by, created_at)
             VALUES (?, ?, ?, "pending", NULL, NOW())',
            [$meId, $metrics['avg_post_views'], $metrics['followers_count']]
        );

        flash('success', 'Tu solicitud fue enviada. Recibirás una respuesta pronto.');
        return redirect('/creator/status');
    }

    /**
     * GET /creator/status
     * Estado del usuario: flag actual, última solicitud y listado de solicitudes.
     */
    public function status()
    {
        auth_require();
        [$page, $per, $offset, $limit] = paginate(20);

        $meId = auth_user_id();
        $me = current_user();

        $rows = db_all(
            'SELECT id, avg_post_views, followers_count, status, reviewed_by, created_at
               FROM creator_requests
              WHERE user_id=?
              ORDER BY created_at DESC
              LIMIT ? OFFSET ?',
            [$meId, $limit, $offset]
        );

        $metrics = $this->computeMetrics($meId);
        $reqs    = $this->creatorRequirements();
        $status  = $this->myCurrentStatus($meId);

        return view('creator/status.php', [
            'title'   => 'Mi estatus de Creator',
            'user'    => $me,
            'rows'    => $rows,
            'metrics' => $metrics,
            'requirements' => $reqs,
            'status'  => $status,
            'page'    => $page,
            'per'     => $per,
        ]);
    }

    /* ========================= ADMIN ========================= */

    /**
     * GET /admin/creators
     * Listado para revisión. Filtros: ?status=pending|approved|rejected, ?user={username}
     */
    public function adminIndex()
    {
        require_admin();
        [$page, $per, $offset, $limit] = paginate(30);

        $wheres = ['1=1'];
        $params = [];

        if (!empty($_GET['status']) && in_array($_GET['status'], ['pending','approved','rejected'], true)) {
            $wheres[] = 'cr.status = ?';
            $params[] = $_GET['status'];
        }
        if (!empty($_GET['user'])) {
            $wheres[] = 'u.username = ?';
            $params[] = trim((string)$_GET['user']);
        }

        $rows = db_all(
            "SELECT cr.id, cr.user_id, cr.avg_post_views, cr.followers_count, cr.status, cr.reviewed_by, cr.created_at,
                    u.username, u.avatar, u.membership, u.creator, u.verified
               FROM creator_requests cr
               JOIN users u ON u.id = cr.user_id
              WHERE " . implode(' AND ', $wheres) . "
              ORDER BY FIELD(cr.status,'pending','approved','rejected'), cr.created_at DESC
              LIMIT ? OFFSET ?",
            array_merge($params, [$limit, $offset])
        );

        return view('admin/creators.php', [
            'title' => 'Solicitudes de Creator',
            'rows'  => $rows,
            'page'  => $page,
            'per'   => $per,
        ]);
    }

    /**
     * GET /admin/creators/{id}
     * Vista de una solicitud individual.
     */
    public function adminShow(int $id)
    {
        require_admin();
        $row = db_row(
            'SELECT cr.*, u.username, u.avatar, u.membership, u.creator, u.verified
               FROM creator_requests cr
               JOIN users u ON u.id = cr.user_id
              WHERE cr.id = ?',
            [$id]
        );
        if (!$row) abort(404);

        // Métricas actuales (por si cambiaron desde que envió)
        $metricsNow = $this->computeMetrics((int)$row['user_id']);

        return view('admin/creator_show.php', [
            'title'      => 'Revisión de Creator',
            'req'        => $row,
            'metricsNow' => $metricsNow,
            'requirements' => $this->creatorRequirements(),
        ]);
    }

    /**
     * POST /admin/creators/{id}/approve
     * Marca la solicitud como "approved" y asigna flags (users.creator=1, users.verified=1).
     */
    public function approve(int $id)
    {
        require_admin();
        csrf_require_post();

        $req = db_row('SELECT id, user_id, status FROM creator_requests WHERE id=?', [$id]);
        if (!$req) abort(404);
        if ($req['status'] !== 'pending') {
            flash('warning', 'La solicitud no está pendiente.');
            return redirect('/admin/creators');
        }

        $adminId = auth_user_id();

        db_tx(function () use ($req, $adminId) {
            db_exec('UPDATE creator_requests SET status="approved", reviewed_by=?, created_at=created_at WHERE id=?', [$adminId, $req['id']]);
            db_exec('UPDATE users SET creator=1, verified=1 WHERE id=?', [$req['user_id']]);
            // Auditoría básica
            db_exec('INSERT INTO audit_logs (action, actor_id, payload_json, created_at) VALUES (?,?,?,NOW())',
                ['creator.approve', $adminId, json_encode(['request_id'=>$req['id'],'user_id'=>$req['user_id']], JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE)]
            );
        });

        flash('success', 'Usuario aprobado como Creator.');
        return redirect('/admin/creators');
    }

    /**
     * POST /admin/creators/{id}/reject
     * Rechaza una solicitud pendiente. Guarda razón en audit_logs.
     *
     * Campos: reason (opcional).
     */
    public function reject(int $id)
    {
        require_admin();
        csrf_require_post();

        $req = db_row('SELECT id, user_id, status FROM creator_requests WHERE id=?', [$id]);
        if (!$req) abort(404);
        if ($req['status'] !== 'pending') {
            flash('warning', 'La solicitud no está pendiente.');
            return redirect('/admin/creators');
        }

        $reason = trim($_POST['reason'] ?? '');
        $adminId = auth_user_id();

        db_tx(function () use ($req, $adminId, $reason) {
            db_exec('UPDATE creator_requests SET status="rejected", reviewed_by=?, created_at=created_at WHERE id=?', [$adminId, $req['id']]);
            db_exec('INSERT INTO audit_logs (action, actor_id, payload_json, created_at) VALUES (?,?,?,NOW())',
                ['creator.reject', $adminId, json_encode(['request_id'=>$req['id'],'user_id'=>$req['user_id'],'reason'=>$reason], JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE)]
            );
        });

        flash('success', 'Solicitud rechazada.');
        return redirect('/admin/creators');
    }

    /**
     * POST /admin/creators/{userId}/revoke
     * Revoca el estatus de Creator al usuario (y opcionalmente verificación si así lo decides).
     *
     * Campos opcionales: keep_verified=1 para mantener la palomita.
     */
    public function revoke(int $userId)
    {
        require_admin();
        csrf_require_post();

        $keepVerified = isset($_POST['keep_verified']) && (int)$_POST['keep_verified'] === 1;

        db_tx(function () use ($userId, $keepVerified) {
            if ($keepVerified) {
                db_exec('UPDATE users SET creator=0 WHERE id=?', [$userId]);
            } else {
                db_exec('UPDATE users SET creator=0, verified=0 WHERE id=?', [$userId]);
            }
            db_exec('INSERT INTO audit_logs (action, actor_id, payload_json, created_at) VALUES (?,?,?,NOW())',
                ['creator.revoke', auth_user_id(), json_encode(['user_id'=>$userId,'keep_verified'=>$keepVerified], JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE)]
            );
        });

        flash('success', 'Estatus de Creator revocado.');
        return redirect('/admin/creators');
    }

    /* ========================= Helpers ========================= */

    /** Calcula métricas simples del usuario (seguidores y promedio de vistas por post activo). */
    private function computeMetrics(int $userId): array
    {
        $followers = (int) db_one('SELECT COUNT(*) FROM follows WHERE followed_id=?', [$userId]);

        $agg = db_row(
            'SELECT COUNT(*) AS posts, COALESCE(SUM(views),0) AS views
               FROM posts WHERE user_id=? AND status="active"',
            [$userId]
        );
        $posts = (int)($agg['posts'] ?? 0);
        $views = (int)($agg['views'] ?? 0);
        $avg   = $posts > 0 ? round($views / $posts, 2) : 0.0;

        return [
            'followers_count' => $followers,
            'avg_post_views'  => $avg,
            'posts_count'     => $posts,
            'total_views'     => $views,
        ];
    }

    /** Requisitos sugeridos desde plans.php (si existen). */
    private function creatorRequirements(): array
    {
        return [
            'min_followers'      => (int)(config('plans.creator.min_followers') ?? 0),
            'min_avg_post_views' => (int)(config('plans.creator.min_avg_post_views') ?? 0),
        ];
    }

    /** Días de cooldown para re-aplicar tras un rechazo. */
    private function reapplyDays(): int
    {
        return (int)(config('plans.creator.reapply_days') ?? 14);
    }

    /** Estado actual del usuario respecto a Creator (basado en última solicitud y flag de usuario). */
    private function myCurrentStatus(int $userId): string
    {
        $u = db_row('SELECT creator FROM users WHERE id=?', [$userId]);
        if ($u && !empty($u['creator'])) return 'approved';

        $last = db_row('SELECT status FROM creator_requests WHERE user_id=? ORDER BY created_at DESC LIMIT 1', [$userId]);
        return $last['status'] ?? 'none';
    }
}
