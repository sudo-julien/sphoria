<?php
declare(strict_types=1);

namespace App\Controllers;

class MembershipController
{
    /**
     * GET /memberships
     * Página de planes: muestra tiers desde plans.php y tu estado actual.
     */
    public function index()
    {
        auth_require();

        $me = current_user();
        // Sincroniza el campo users.membership con la orden activa (por si un cron o el mock lo cambió)
        $this->refreshUserMembership((int)$me['id']);
        $me = current_user(); // recarga

        $plans = $this->plans(); // desde config(plans.memberships)
        $active = $this->currentActiveOrder((int)$me['id']);

        return view('membership/index.php', [
            'title'      => 'Planes y beneficios',
            'plans'      => $plans,
            'active'     => $active,
            'me'         => $me,
            'allowed_months' => $this->allowedMonths(),
        ]);
    }

    /**
     * GET /membership
     * Vista de gestión (detalle del plan actual, fechas, acciones rápidas).
     */
    public function manage()
    {
        auth_require();

        $me = current_user();
        $this->refreshUserMembership((int)$me['id']);
        $me = current_user();

        $active = $this->currentActiveOrder((int)$me['id']);

        return view('profile/dashboard.php', [
            'title'  => 'Mi membresía',
            'user'   => $me,
            'active_membership' => $active,
            // Si prefieres, crea una vista dedicada: membership/manage.php
        ]);
    }

    /**
     * POST /memberships/purchase
     * Valida plan y meses; guarda payload y redirige al mock /api/pay_membership.php.
     * Soporta compra nueva, renovación o upgrade (el mock hará la lógica final en BD).
     *
     * Campos: plan (gold|diamond|platinum), months (1|3|6|12...)
     */
    public function purchase()
    {
        auth_require();
        csrf_require_post();

        $plan   = strtolower(trim($_POST['plan'] ?? ''));
        $months = (int)($_POST['months'] ?? 0);

        $this->validatePlanOrFail($plan);
        $this->validateMonthsOrFail($months);

        $me = current_user();

        // Guardamos un payload por si el endpoint mock desea leerlo de sesión
        $_SESSION['pending_membership_order'] = [
            'user_id' => $me['id'],
            'plan'    => $plan,
            'months'  => $months,
        ];

        $qs = '?plan=' . urlencode($plan) . '&months=' . $months;
        return redirect('/api/pay_membership.php' . $qs);
    }

    /**
     * POST /memberships/cancel
     * Cancelación anticipada simulada: acorta la orden activa a NOW().
     * (Útil para pruebas o soporte; en Fase 2 podrías definir política de reembolsos on-chain.)
     */
    public function cancel()
    {
        auth_require();
        csrf_require_post();

        $meId = auth_user_id();
        $active = $this->currentActiveOrder($meId);

        if (!$active) {
            return $this->jsonOrBack(['ok' => false, 'error' => 'No tienes una membresía activa.']);
        }

        db_tx(function () use ($active, $meId) {
            // Corta la orden activa
            db_exec('UPDATE memberships_orders SET ends_at = NOW() WHERE id = ?', [$active['id']]);
            // Actualiza el campo users.membership
            $this->refreshUserMembership($meId);
        });

        return $this->jsonOrBack(['ok' => true, 'msg' => 'Tu membresía se canceló desde ahora.']);
    }

    /**
     * GET /memberships/history
     * Historial de órdenes de membresía del usuario autenticado.
     */
    public function history()
    {
        auth_require();
        [$page, $per, $offset, $limit] = paginate(20);

        $meId = auth_user_id();
        $rows = db_all(
            'SELECT id, plan, started_at, ends_at, paid
               FROM memberships_orders
              WHERE user_id = ?
              ORDER BY started_at DESC
              LIMIT ? OFFSET ?',
            [$meId, $limit, $offset]
        );

        return view('membership/history.php', [
            'title' => 'Historial de membresías',
            'rows'  => $rows,
            'page'  => $page,
            'per'   => $per,
        ]);
    }

    /* ============================ Helpers ============================ */

    /** Obtiene el mapa de planes desde config('plans.memberships'). */
    private function plans(): array
    {
        $plans = config('plans.memberships');
        return is_array($plans) ? $plans : [];
    }

    /** Valida que el plan exista en config; si no, corta flujo con flash y back. */
    private function validatePlanOrFail(string $plan): void
    {
        $plans = $this->plans();
        if ($plan === 'free') {
            flash('error', 'El plan Free no requiere compra.');
            $this->back('/memberships');
        }
        if (!isset($plans[$plan])) {
            flash('error', 'Plan inválido.');
            $this->back('/memberships');
        }
    }

    /** Meses permitidos (desde config o fallback). */
    private function allowedMonths(): array
    {
        $cfg = config('plans.memberships.allowed_months');
        if (is_array($cfg) && !empty($cfg)) {
            return array_values(array_unique(array_map('intval', $cfg)));
        }
        return [1, 3, 6, 12]; // fallback sensato
    }

    /** Valida meses contra allowedMonths; si no, flash + back. */
    private function validateMonthsOrFail(int $months): void
    {
        $allowed = $this->allowedMonths();
        if (!in_array($months, $allowed, true)) {
            flash('error', 'Elige una duración válida.');
            $this->back('/memberships');
        }
        if ($months <= 0) {
            flash('error', 'La duración debe ser mayor que 0.');
            $this->back('/memberships');
        }
    }

    /**
     * Devuelve la orden activa (paid=1 y ends_at > NOW()) del usuario, o null.
     */
    private function currentActiveOrder(int $userId): ?array
    {
        $row = db_row(
            'SELECT id, user_id, plan, started_at, ends_at, paid
               FROM memberships_orders
              WHERE user_id = ? AND paid = 1 AND ends_at > NOW()
              ORDER BY ends_at DESC
              LIMIT 1',
            [$userId]
        );
        return $row ?: null;
    }

    /**
     * Sincroniza users.membership según la orden activa más reciente.
     * Si no hay activa, deja "none".
     */
    private function refreshUserMembership(int $userId): void
    {
        $active = $this->currentActiveOrder($userId);
        $plan = $active ? strtolower((string)$active['plan']) : 'none';
        db_exec('UPDATE users SET membership = ? WHERE id = ?', [$plan, $userId]);
    }

    /** Redirección "back" segura. */
    private function back(string $fallback = '/'): void
    {
        $ref = $_SERVER['HTTP_REFERER'] ?? $fallback;
        $url = parse_url($ref);
        $safe = $ref && isset($url['path']) ? $url['path'] . (isset($url['query']) ? '?' . $url['query'] : '') : $fallback;
        redirect($safe);
        exit;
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

        $this->back('/memberships');
    }
}
