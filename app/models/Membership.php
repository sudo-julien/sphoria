<?php
declare(strict_types=1);

/**
 * CoinSphere – Membership Model (Fase 1)
 *
 * Ubicación: /app/models/Membership.php
 * Dependencias: bootstrap.php (config), db.php (helpers), helpers.php (utils)
 * - db_*: db_row(), db_all(), db_one(), db_exec(), db_tx()
 * - utils: now_utc()
 *
 * Tablas (según especificación):
 * users: membership (none|gold|diamond|platinum)
 * memberships_orders: id, user_id, plan (gold/diamond/platinum), started_at, ends_at, paid (bool_simulado)
 */

namespace App\Models;

use RuntimeException;

class MembershipOrder
{
    public int $id;
    public int $user_id;
    public string $plan;       // gold|diamond|platinum
    public string $started_at; // UTC
    public string $ends_at;    // UTC
    public bool $paid;         // simulado

    public static function fromRow(array $r): self
    {
        $o = new self();
        $o->id         = (int)$r['id'];
        $o->user_id    = (int)$r['user_id'];
        $o->plan       = (string)$r['plan'];
        $o->started_at = (string)$r['started_at'];
        $o->ends_at    = (string)$r['ends_at'];
        $o->paid       = (bool)$r['paid'];
        return $o;
    }

    public function isActive(): bool
    {
        return $this->paid && (time() < strtotime($this->ends_at));
    }

    public function remainingSeconds(): int
    {
        return max(0, strtotime($this->ends_at) - time());
    }

    public function toPublicArray(): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'plan' => $this->plan,
            'started_at' => $this->started_at,
            'ends_at' => $this->ends_at,
            'paid' => $this->paid,
            'active' => $this->isActive(),
            'remaining_seconds' => $this->remainingSeconds(),
        ];
    }
}

class Membership
{
    public const VALID_PLANS = ['gold','diamond','platinum'];

    /* =============================
     * Precios (simulados) y utilidades de fecha
     * ============================= */

    /**
     * Lee el precio mensual simulado del plan desde plans.php (intenta varias keys comunes).
     */
    public static function monthlyPrice(string $plan): float
    {
        $plan = strtolower($plan);
        $cfg = (array)config('plans.memberships');
        $row = $cfg[$plan] ?? null;
        if (!is_array($row)) return 0.0;
        $price = $row['price_month']
              ?? $row['monthly_price']
              ?? $row['price']
              ?? 0.0;
        $mult = (float)(config('plans.SIM_PRICE_MULTIPLIER') ?? 1.0);
        return round((float)$price * $mult, 2);
    }

    /** Calcula el precio por N meses (simulado). */
    public static function priceFor(string $plan, int $months = 1): float
    {
        $months = max(1, $months);
        return round(self::monthlyPrice($plan) * $months, 2);
    }

    /** Suma meses calendario (simple) a una fecha UTC Y-m-d H:i:s. */
    public static function addMonths(string $startUtc, int $months): string
    {
        $dt = strtotime($startUtc);
        return date('Y-m-d H:i:s', strtotime("+{$months} months", $dt));
    }

    /* =============================
     * Lecturas
     * ============================= */

    public static function activeOrderForUser(int $userId): ?MembershipOrder
    {
        $row = db_row('SELECT * FROM memberships_orders WHERE user_id = ? AND paid = 1 AND ends_at > ? ORDER BY ends_at DESC LIMIT 1', [
            $userId, now_utc()
        ]);
        return $row ? MembershipOrder::fromRow($row) : null;
    }

    /** Plan activo calculado por órdenes. */
    public static function currentPlanForUser(int $userId): string
    {
        $row = db_row('SELECT plan FROM memberships_orders WHERE user_id = ? AND paid = 1 AND ends_at > ? ORDER BY ends_at DESC LIMIT 1', [
            $userId, now_utc()
        ]);
        return $row ? (string)$row['plan'] : 'none';
    }

    /** Historial del usuario. @return MembershipOrder[] */
    public static function ordersByUser(int $userId, int $limit = 50, int $offset = 0): array
    {
        $rows = db_all('SELECT * FROM memberships_orders WHERE user_id = ? ORDER BY id DESC LIMIT ? OFFSET ?', [$userId, $limit, $offset]);
        return array_map([MembershipOrder::class, 'fromRow'], $rows);
    }

    /* =============================
     * Compra/activación simulada (Fase 1)
     * ============================= */

    /**
     * Compra/activa una membresía por N meses (simulado). Si el usuario ya tiene una orden activa del **mismo** plan,
     * la nueva se encadena desde su `ends_at`. Si es un plan distinto, comienza **ahora** y sobrescribe el plan del usuario.
     *
     * @return array{order:MembershipOrder, created:bool}
     */
    public static function purchase(int $userId, string $plan, int $months = 1, bool $markPaid = true): array
    {
        $plan = strtolower(trim($plan));
        if (!in_array($plan, self::VALID_PLANS, true)) {
            throw new RuntimeException('Plan inválido.');
        }
        $months = max(1, $months);
        if (!(bool)db_one('SELECT 1 FROM users WHERE id = ?', [$userId])) {
            throw new RuntimeException('Usuario no existe.');
        }

        $now = now_utc();
        // ¿Tiene activa?
        $active = db_row('SELECT * FROM memberships_orders WHERE user_id = ? AND paid = 1 AND ends_at > ? ORDER BY ends_at DESC LIMIT 1', [$userId, $now]);
        $startUtc = $now;
        if ($active) {
            if (strtolower((string)$active['plan']) === $plan) {
                // mismo plan: encadenar
                $startUtc = (string)$active['ends_at'];
            } else {
                // plan distinto: empieza ahora y "pisará" visualmente a la anterior por cálculo de currentPlan
                $startUtc = $now;
            }
        }
        $endsUtc = self::addMonths($startUtc, $months);

        $orderId = db_tx(function () use ($userId, $plan, $startUtc, $endsUtc, $markPaid) {
            db_exec('INSERT INTO memberships_orders (user_id, plan, started_at, ends_at, paid) VALUES (?, ?, ?, ?, ?)', [
                $userId, $plan, $startUtc, $endsUtc, $markPaid ? 1 : 0
            ]);
            return (int)db_one('SELECT LAST_INSERT_ID()');
        });

        // Sincronizar columna denormalizada users.membership
        self::syncUserMembership($userId);

        $row = db_row('SELECT * FROM memberships_orders WHERE id = ?', [$orderId]);
        return ['order' => MembershipOrder::fromRow($row), 'created' => true];
    }

    /** Marca una orden como pagada (simulado) y re-sincroniza membership del usuario. */
    public static function markPaid(int $orderId): void
    {
        $row = db_row('SELECT user_id FROM memberships_orders WHERE id = ?', [$orderId]);
        if (!$row) throw new RuntimeException('Orden no encontrada.');
        db_exec('UPDATE memberships_orders SET paid = 1 WHERE id = ?', [$orderId]);
        self::syncUserMembership((int)$row['user_id']);
    }

    /**
     * Otorga una prueba gratuita en días (simulado) – crea orden paid=1 desde ahora.
     */
    public static function grantTrial(int $userId, string $plan, int $days = 7): MembershipOrder
    {
        $plan = strtolower($plan);
        if (!in_array($plan, self::VALID_PLANS, true)) throw new RuntimeException('Plan inválido.');
        $days = max(1, $days);
        $start = now_utc();
        $ends  = date('Y-m-d H:i:s', time() + $days * 86400);
        $id = db_tx(function () use ($userId, $plan, $start, $ends) {
            db_exec('INSERT INTO memberships_orders (user_id, plan, started_at, ends_at, paid) VALUES (?, ?, ?, ?, 1)', [
                $userId, $plan, $start, $ends
            ]);
            return (int)db_one('SELECT LAST_INSERT_ID()');
        });
        self::syncUserMembership($userId);
        $row = db_row('SELECT * FROM memberships_orders WHERE id = ?', [$id]);
        return MembershipOrder::fromRow($row);
    }

    /* =============================
     * Sincronización user.membership
     * ============================= */

    /**
     * Recalcula el plan activo del usuario a partir de memberships_orders y lo guarda en users.membership.
     * Si no hay orden activa pagada, escribe 'none'.
     */
    public static function syncUserMembership(int $userId): string
    {
        $plan = self::currentPlanForUser($userId);
        db_exec('UPDATE users SET membership = ?, updated_at = ? WHERE id = ?', [$plan, now_utc(), $userId]);
        return $plan;
    }

    /** Re-sincroniza para todos los usuarios con órdenes. Útil para cron diario. */
    public static function syncAllUsers(): void
    {
        $ids = db_all('SELECT DISTINCT user_id FROM memberships_orders');
        foreach ($ids as $r) {
            self::syncUserMembership((int)$r['user_id']);
        }
    }

    /* =============================
     * Consultas varias
     * ============================= */

    public static function userHasActivePlan(int $userId, string $plan): bool
    {
        $plan = strtolower($plan);
        return (bool)db_one('SELECT 1 FROM memberships_orders WHERE user_id = ? AND plan = ? AND paid = 1 AND ends_at > ? LIMIT 1', [
            $userId, $plan, now_utc()
        ]);
    }

    public static function remainingSeconds(int $userId): int
    {
        $row = db_row('SELECT ends_at FROM memberships_orders WHERE user_id = ? AND paid = 1 AND ends_at > ? ORDER BY ends_at DESC LIMIT 1', [
            $userId, now_utc()
        ]);
        return $row ? max(0, strtotime((string)$row['ends_at']) - time()) : 0;
    }
}
