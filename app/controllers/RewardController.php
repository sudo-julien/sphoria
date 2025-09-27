<?php
declare(strict_types=1);

namespace App\Controllers;

class RewardController
{
    /**
     * GET /rewards
     * Panel del creador: ver recompensas por alcance (perfil o comunidades que administra).
     * Filtros: ?scope=profile|community&status=accrued|requested|paid&period=YYYY-MM
     */
    public function index()
    {
        auth_require();
        [$page, $per, $offset, $limit] = paginate(20);

        $meId   = auth_user_id();
        $scope  = ($_GET['scope'] ?? 'profile') === 'community' ? 'community' : 'profile';
        $status = $_GET['status'] ?? '';
        $period = trim((string)($_GET['period'] ?? ''));

        // Dueños válidos según el alcance
        $ownerIds = $scope === 'profile'
            ? [$meId]
            : $this->myCommunityIds($meId);

        if (empty($ownerIds)) {
            return view('rewards/index.php', [
                'title' => 'Recompensas',
                'rows'  => [],
                'scope' => $scope,
                'filters' => compact('status','period'),
                'summary' => ['total'=>0,'accrued'=>0,'requested'=>0,'paid'=>0,'eligible'=>0],
            ]);
        }

        [$in, $p] = db_in($ownerIds);
        $w = ["owner_id IN $in"]; $params = $p;

        if ($status !== '' && in_array($status, ['accrued','requested','paid'], true)) {
            $w[] = 'status = ?'; $params[] = $status;
        }
        if ($period !== '') {
            $w[] = 'period = ?'; $params[] = $period;
        }

        $rows = db_all(
            'SELECT id, owner_id, period, impressions, kos_estimate_simulated, status, requested_at, paid_at
               FROM ad_rewards
              WHERE ' . implode(' AND ', $w) . '
              ORDER BY FIELD(status,"accrued","requested","paid"), period DESC
              LIMIT ? OFFSET ?',
            array_merge($params, [$limit, $offset])
        );

        // Enriquecer con metadatos del owner y elegibilidad
        $minKos = (float) (config('plans.ad_rewards.min_kos_to_request') ?? 5.0);
        foreach ($rows as &$r) {
            $r['owner'] = $this->resolveOwnerMeta((int)$r['owner_id']);
            $r['eligible'] = $this->isEligibleToRequest($r, $minKos);
        }

        // Resumen
        $summary = [
            'total'     => (int) db_one('SELECT COUNT(*) FROM ad_rewards WHERE ' . implode(' AND ', $w), $params),
            'accrued'   => (int) db_one('SELECT COUNT(*) FROM ad_rewards WHERE ' . implode(' AND ', $w) . ' AND status="accrued"', $params),
            'requested' => (int) db_one('SELECT COUNT(*) FROM ad_rewards WHERE ' . implode(' AND ', $w) . ' AND status="requested"', $params),
            'paid'      => (int) db_one('SELECT COUNT(*) FROM ad_rewards WHERE ' . implode(' AND ', $w) . ' AND status="paid"', $params),
            'eligible'  => (int) db_one('SELECT COUNT(*) FROM ad_rewards WHERE ' . implode(' AND ', $w) . ' AND status="accrued" AND kos_estimate_simulated >= ?', array_merge($params, [$minKos])),
        ];

        return view('rewards/index.php', [
            'title'   => 'Recompensas',
            'rows'    => $rows,
            'scope'   => $scope,
            'filters' => compact('status','period'),
            'summary' => $summary,
            'min_kos_to_request' => $minKos,
        ]);
    }

    /**
     * GET /rewards/{id}
     * Detalle de un período de recompensas.
     */
    public function show(int $id)
    {
        auth_require();
        $row = db_row('SELECT * FROM ad_rewards WHERE id=?', [$id]);
        if (!$row) abort(404);

        $this->authorizeOwner((int)$row['owner_id']); // perfil o comunidad administrada

        $row['owner'] = $this->resolveOwnerMeta((int)$row['owner_id']);
        $row['eligible'] = $this->isEligibleToRequest($row, (float)(config('plans.ad_rewards.min_kos_to_request') ?? 5.0));

        // Intento de desglose (si el cron guardó impresiones por período, aquí solo mostramos cabeceras)
        return view('rewards/show.php', [
            'title' => 'Periodo ' . $row['period'],
            'reward'=> $row,
        ]);
    }

    /**
     * POST /rewards/{id}/request
     * Solicita la recompensa (mock). Cambia status → requested si cumple elegibilidad.
     */
    public function requestOne(int $id)
    {
        auth_require();
        csrf_require_post();

        $row = db_row('SELECT * FROM ad_rewards WHERE id=?', [$id]);
        if (!$row) abort(404);

        $this->authorizeOwner((int)$row['owner_id']);

        if ($row['status'] !== 'accrued') {
            return $this->jsonOrBack(['ok'=>false,'error'=>'El período no está disponible para solicitar.']);
        }

        $minKos = (float)(config('plans.ad_rewards.min_kos_to_request') ?? 5.0);
        if ((float)$row['kos_estimate_simulated'] < $minKos) {
            return $this->jsonOrBack(['ok'=>false,'error'=>'No alcanzas el mínimo para solicitar.']);
        }

        // (Opcional) enfriar solicitudes repetidas: cooldown por owner
        $coolDays = (int)(config('plans.ad_rewards.request_cooldown_days') ?? 0);
        if ($coolDays > 0) {
            $recent = db_one(
                'SELECT COUNT(*) FROM ad_rewards WHERE owner_id=? AND status="requested" AND requested_at >= (UTC_TIMESTAMP() - INTERVAL ? DAY)',
                [$row['owner_id'], $coolDays]
            );
            if ((int)$recent > 0) {
                return $this->jsonOrBack(['ok'=>false,'error'=>"Debes esperar el cooldown de {$coolDays} día(s) para solicitar de nuevo."]);
            }
        }

        db_exec('UPDATE ad_rewards SET status="requested", requested_at=UTC_TIMESTAMP() WHERE id=?', [$id]);
        return $this->jsonOrBack(['ok'=>true,'msg'=>'Solicitud enviada.']);
    }

    /**
     * POST /rewards/request-all
     * Solicitud masiva de todos los períodos elegibles del alcance indicado.
     * Campos: scope=profile|community
     */
    public function requestAll()
    {
        auth_require();
        csrf_require_post();

        $meId  = auth_user_id();
        $scope = ($_POST['scope'] ?? 'profile') === 'community' ? 'community' : 'profile';
        $ownerIds = $scope === 'profile' ? [$meId] : $this->myCommunityIds($meId);
        if (empty($ownerIds)) return $this->jsonOrBack(['ok'=>false,'error'=>'No hay nada que solicitar.']);

        [$in, $p] = db_in($ownerIds);
        $minKos = (float)(config('plans.ad_rewards.min_kos_to_request') ?? 5.0);

        $rows = db_all(
            'SELECT id FROM ad_rewards
              WHERE owner_id IN ' . $in . ' AND status="accrued" AND kos_estimate_simulated >= ?',
            array_merge($p, [$minKos])
        );

        if (empty($rows)) return $this->jsonOrBack(['ok'=>true,'msg'=>'No hay períodos elegibles.']);

        $ids = array_map(fn($r) => (int)$r['id'], $rows);
        [$inIds, $pIds] = db_in($ids);

        db_exec('UPDATE ad_rewards SET status="requested", requested_at=UTC_TIMESTAMP() WHERE id IN ' . $inIds, $pIds);

        return $this->jsonOrBack(['ok'=>true,'msg'=>'Se solicitaron las recompensas elegibles.']);
    }

    /* ============================== ADMIN ============================== */

    /**
     * GET /admin/rewards
     * Vista admin: revisar períodos y filtrar por estado, período y dueño.
     * Filtros: ?status=&period=&owner_id=&owner_type=profile|community
     */
    public function adminIndex()
    {
        require_admin();
        [$page, $per, $offset, $limit] = paginate(30);

        $w = ['1=1']; $p = [];

        if (!empty($_GET['status']) && in_array($_GET['status'], ['accrued','requested','paid'], true)) {
            $w[] = 'status = ?'; $p[] = $_GET['status'];
        }
        if (!empty($_GET['period'])) {
            $w[] = 'period = ?'; $p[] = trim((string)$_GET['period']);
        }
        if (!empty($_GET['owner_id']) && ctype_digit((string)$_GET['owner_id'])) {
            $w[] = 'owner_id = ?'; $p[] = (int)$_GET['owner_id'];
        }

        $rows = db_all(
            'SELECT id, owner_id, period, impressions, kos_estimate_simulated, status, requested_at, paid_at
               FROM ad_rewards
              WHERE ' . implode(' AND ', $w) . '
              ORDER BY FIELD(status,"requested","accrued","paid"), period DESC
              LIMIT ? OFFSET ?',
            array_merge($p, [$limit, $offset])
        );

        // Enriquecer con metadatos de owner
        foreach ($rows as &$r) {
            $r['owner'] = $this->resolveOwnerMeta((int)$r['owner_id']);
        }

        return view('admin/rewards.php', [
            'title' => 'Recompensas por anuncios',
            'rows'  => $rows,
            'page'  => $page,
            'per'   => $per,
        ]);
    }

    /**
     * POST /admin/rewards/{id}/mark-paid
     * Marca un período como pagado (simulado).
     */
    public function adminMarkPaid(int $id)
    {
        require_admin();
        csrf_require_post();

        $row = db_row('SELECT id, status FROM ad_rewards WHERE id=?', [$id]);
        if (!$row) abort(404);

        if ($row['status'] === 'paid') {
            flash('warning', 'Ese período ya está pagado.');
            return redirect('/admin/rewards');
        }

        db_tx(function () use ($id) {
            db_exec('UPDATE ad_rewards SET status="paid", paid_at=UTC_TIMESTAMP() WHERE id=?', [$id]);
            db_exec('INSERT INTO audit_logs (action, actor_id, payload_json, created_at) VALUES (?,?,?,UTC_TIMESTAMP())',
                ['ad_rewards.mark_paid', auth_user_id(), json_encode(['reward_id'=>$id], JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE)]
            );
        });

        flash('success', 'Período marcado como pagado.');
        return redirect('/admin/rewards');
    }

    /* ============================ HELPERS ============================ */

    private function isEligibleToRequest(array $row, float $minKos): bool
    {
        return ($row['status'] === 'accrued') && ((float)$row['kos_estimate_simulated'] >= $minKos);
    }

    private function authorizeOwner(int $ownerId): void
    {
        $me = current_user();
        if (!$me) abort(403);
        if ($me['role'] === 'admin') return;

        // ¿Es su perfil?
        if ((int)$me['id'] === $ownerId) return;

        // ¿Administra la comunidad con ese ID?
        $isOwner = (int) db_one('SELECT COUNT(*) FROM communities WHERE id=? AND owner_id=?', [$ownerId, $me['id']]) > 0;
        if ($isOwner) return;
        $isMod = (int) db_one('SELECT COUNT(*) FROM community_admins WHERE community_id=? AND user_id=?', [$ownerId, $me['id']]) > 0;
        if ($isMod) return;

        abort(403, 'No tienes permisos sobre este owner.');
    }

    private function resolveOwnerMeta(int $ownerId): array
    {
        // Intenta comunidad primero
        $c = db_row('SELECT id, slug, title_es AS title FROM communities WHERE id=?', [$ownerId]);
        if ($c) {
            return [
                'type'    => 'community',
                'id'      => $c['id'],
                'label'   => $c['title'],
                'url'     => '/c/' . $c['slug'],
            ];
        }
        // Si no, perfil de usuario
        $u = db_row('SELECT id, username FROM users WHERE id=?', [$ownerId]);
        if ($u) {
            return [
                'type'    => 'profile',
                'id'      => $u['id'],
                'label'   => '@' . $u['username'],
                'url'     => '/profile/' . $u['username'],
            ];
        }
        // Desconocido (no debería pasar)
        return ['type'=>'unknown','id'=>$ownerId,'label'=>'#' . $ownerId,'url'=>'#'];
    }

    /** IDs de comunidades donde el usuario es owner o moderator. */
    private function myCommunityIds(int $userId): array
    {
        $rows = db_all(
            'SELECT c.id FROM communities c WHERE c.owner_id = ?
              UNION
             SELECT ca.community_id AS id FROM community_admins ca WHERE ca.user_id = ?',
            [$userId, $userId]
        );
        return array_map(fn($r) => (int)$r['id'], $rows ?: []);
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

        $ref = $_SERVER['HTTP_REFERER'] ?? '/rewards';
        $url = parse_url($ref);
        $safe = $ref && isset($url['path']) ? $url['path'] . (isset($url['query']) ? '?' . $url['query'] : '') : '/rewards';
        return redirect($safe);
    }
}
