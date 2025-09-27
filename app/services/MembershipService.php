<?php
/**
 * CoinSphere – MembershipService
 * Ruta: /app/services/MembershipService.php
 *
 * Gestión de membresías (Free / Gold / Diamond / Platinum) para Fase 1.
 * - Cálculo de cooldowns por plan (postear y enviar mensajes)
 * - Alta/renovación de órdenes (tabla memberships_orders)
 * - Sincronización rápida contra users.membership (para checks simples)
 * - Utilidades para saber si el usuario puede postear/mensajear según cooldown
 * - Designed for Hostinger (PHP 8.2) usando PDO (helper db())
 *
 * Esquema relevante:
 *   users { id, membership (none|gold|diamond|platinum), last_post_at, last_msg_at, ... }
 *   memberships_orders { id, user_id, plan, started_at, ends_at, paid }
 *
 * Config opcional (app/config/plans.php):
 *   return [
 *     'memberships' => [
 *        'gold'     => ['post_cooldown_sec'=>180, 'dm_cooldown_sec'=>180, 'default_months'=>1],
 *        'diamond'  => ['post_cooldown_sec'=>60,  'dm_cooldown_sec'=>60,  'default_months'=>1],
 *        'platinum' => ['post_cooldown_sec'=>120, 'dm_cooldown_sec'=>120, 'default_months'=>1],
 *        'free'     => ['post_cooldown_sec'=>300, 'dm_cooldown_sec'=>300],
 *     ]
 *   ];
 */

class MembershipService
{
    /** Planes soportados */
    public const PLANS = ['none','gold','diamond','platinum'];

    /** Devuelve configuración de planes (merge con defaults). */
    public static function plans(): array
    {
        $defaults = [
            'free'     => ['post_cooldown_sec'=>300, 'dm_cooldown_sec'=>300, 'label'=>'Free'],
            'gold'     => ['post_cooldown_sec'=>180, 'dm_cooldown_sec'=>180, 'default_months'=>1, 'label'=>'Gold'],
            'diamond'  => ['post_cooldown_sec'=>60,  'dm_cooldown_sec'=>60,  'default_months'=>1, 'label'=>'Diamond'],
            'platinum' => ['post_cooldown_sec'=>120, 'dm_cooldown_sec'=>120, 'default_months'=>1, 'label'=>'Platinum'],
        ];
        if (function_exists('config')) {
            $cfg = (array)config('plans.memberships');
            if ($cfg) {
                // merge superficial por keys
                foreach ($cfg as $k=>$v) {
                    if (!isset($defaults[$k])) { $defaults[$k] = $v; }
                    else { $defaults[$k] = array_merge($defaults[$k], (array)$v); }
                }
            }
        }
        return $defaults;
    }

    /** Normaliza un plan a los valores soportados */
    public static function normalizePlan(string $plan): string
    {
        $p = strtolower(trim($plan));
        if ($p === 'free') $p = 'none';
        return in_array($p, self::PLANS, true) ? $p : 'none';
    }

    /** Obtiene cooldown en segundos por acción y plan (post|dm). */
    public static function cooldownSeconds(string $plan, string $action): int
    {
        $plan = self::normalizePlan($plan);
        $P = self::plans();
        $key = ($action === 'dm') ? 'dm_cooldown_sec' : 'post_cooldown_sec';
        if ($plan === 'none') return (int)($P['free'][$key] ?? 300);
        return (int)($P[$plan][$key] ?? ($P['free'][$key] ?? 300));
    }

    /** Calcula la fecha de fin sumando $months a partir de $from (UTC). */
    public static function calcEndsAt(?string $from = null, int $months = 1): string
    {
        $base = new DateTimeImmutable($from ? $from : 'now', new DateTimeZone('UTC'));
        $end  = $base->modify("+{$months} month");
        return $end->format('Y-m-d H:i:s');
    }

    /**
     * Alta/renovación de membresía (simulada como pagada en Fase 1).
     * - Extiende si existe orden activa; si expirada, inicia desde ahora.
     * - Sincroniza users.membership.
     * @return array { ok, order_id, plan, started_at, ends_at }
     */
    public static function activate(int $userId, string $plan, int $months = 1): array
    {
        $plan = self::normalizePlan($plan);
        if ($plan === 'none') {
            // Downgrade explícito a Free
            self::setUserMembership($userId, 'none');
            return ['ok'=>true,'order_id'=>null,'plan'=>'none','started_at'=>null,'ends_at'=>null];
        }

        $pdo = db();
        $pdo->beginTransaction();
        try {
            $nowUtc = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');

            // ¿Hay orden activa vigente?
            $active = self::getActiveOrder($userId, $pdo);
            if ($active && $active['ends_at'] > $nowUtc) {
                // Extiende desde ends_at
                $started = $active['started_at'];
                $ends    = self::calcEndsAt($active['ends_at'], $months);
            } else {
                // Nueva desde ahora
                $started = $nowUtc;
                $ends    = self::calcEndsAt($nowUtc, $months);
            }

            // Crear orden pagada (simulada)
            $st = $pdo->prepare("INSERT INTO memberships_orders (user_id, plan, started_at, ends_at, paid) VALUES (?,?,?,?,1)");
            $st->execute([$userId, $plan, $started, $ends]);
            $orderId = (int)$pdo->lastInsertId();

            // Sincroniza users.membership
            self::setUserMembership($userId, $plan, $pdo);

            $pdo->commit();
            return ['ok'=>true,'order_id'=>$orderId,'plan'=>$plan,'started_at'=>$started,'ends_at'=>$ends];
        } catch (Throwable $e) {
            $pdo->rollBack();
            return ['ok'=>false,'error'=>$e->getMessage()];
        }
    }

    /** Quita la membresía (vuelve a Free) */
    public static function downgradeToFree(int $userId): bool
    {
        return self::setUserMembership($userId, 'none');
    }

    /**
     * Devuelve el estado actual del usuario: plan visible (users.membership) + orden activa si existe.
     * @return array { plan, active, ends_at|null, order_id|null }
     */
    public static function getStatus(int $userId): array
    {
        $pdo = db();
        $nowUtc = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');
        $userPlan = self::getUserMembershipField($userId, $pdo);
        $active = self::getActiveOrder($userId, $pdo);
        if ($active && $active['ends_at'] > $nowUtc) {
            return [
                'plan'     => $userPlan, // por velocidad
                'active'   => true,
                'ends_at'  => $active['ends_at'],
                'order_id' => (int)$active['id'],
            ];
        }
        // Si no hay orden activa pero el campo users.membership ≠ none, sincroniza a none.
        if ($userPlan !== 'none') self::setUserMembership($userId, 'none', $pdo);
        return ['plan'=>'none','active'=>false,'ends_at'=>null,'order_id'=>null];
    }

    /** Indica si el usuario tiene membresía activa (opcionalmente, de cierto plan o superior). */
    public static function isActive(int $userId, ?string $minPlan = null): bool
    {
        $status = self::getStatus($userId);
        if (!$status['active']) return false;
        if (!$minPlan) return true;
        return self::rank(self::normalizePlan($status['plan'])) >= self::rank(self::normalizePlan($minPlan));
    }

    /** Orden activa (la que cubre ahora). */
    public static function getActiveOrder(int $userId, ?PDO $pdo = null): ?array
    {
        $pdo = $pdo ?: db();
        $now = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');
        $sql = "SELECT * FROM memberships_orders WHERE user_id=? AND paid=1 AND started_at<=? AND ends_at>? ORDER BY ends_at DESC LIMIT 1";
        $st = $pdo->prepare($sql); $st->execute([$userId, $now, $now]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /** Última orden (activa o no), opcionalmente filtrada por plan. */
    public static function getLatestOrder(int $userId, ?string $plan = null): ?array
    {
        $pdo = db();
        if ($plan) {
            $st = $pdo->prepare("SELECT * FROM memberships_orders WHERE user_id=? AND plan=? ORDER BY id DESC LIMIT 1");
            $st->execute([$userId, self::normalizePlan($plan)]);
        } else {
            $st = $pdo->prepare("SELECT * FROM memberships_orders WHERE user_id=? ORDER BY id DESC LIMIT 1");
            $st->execute([$userId]);
        }
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /** Revisa expiración y sincroniza users.membership (usar en cron daily o al iniciar sesión). */
    public static function syncUser(int $userId): void
    {
        $status = self::getStatus($userId); // internamente hace la corrección si caducó
    }

    /**
     * ¿Puede postear o enviar DM ahora? Devuelve detalle con siguiente tiempo permitido.
     * @param string $action 'post'|'dm'
     * @return array { allowed:bool, next_allowed_at:string|null, remaining_sec:int }
     */
    public static function canDo(int $userId, string $action): array
    {
        $action = ($action === 'dm') ? 'dm' : 'post';
        $pdo = db();
        $st = $pdo->prepare("SELECT membership, last_post_at, last_msg_at FROM users WHERE id=? LIMIT 1");
        $st->execute([$userId]);
        $u = $st->fetch(PDO::FETCH_ASSOC) ?: ['membership'=>'none'];
        $plan = self::normalizePlan((string)$u['membership']);
        $cool = self::cooldownSeconds($plan, $action);

        $col = ($action === 'dm') ? 'last_msg_at' : 'last_post_at';
        $last = isset($u[$col]) ? (string)$u[$col] : null;
        $now  = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        if (!$last) return ['allowed'=>true,'next_allowed_at'=>null,'remaining_sec'=>0];
        $lastAt = new DateTimeImmutable($last, new DateTimeZone('UTC'));
        $next   = $lastAt->modify("+{$cool} seconds");
        if ($now >= $next) return ['allowed'=>true,'next_allowed_at'=>null,'remaining_sec'=>0];
        $rem = $next->getTimestamp() - $now->getTimestamp();
        return ['allowed'=>false,'next_allowed_at'=>$next->format('Y-m-d H:i:s'),'remaining_sec'=>$rem];
    }

    /**
     * Marca que el usuario realizó la acción ahora (post o dm), para llevar el cooldown.
     * Usar tras crear post o enviar mensaje (si no fue instantáneo).
     */
    public static function touchAction(int $userId, string $action): void
    {
        $col = ($action === 'dm') ? 'last_msg_at' : 'last_post_at';
        $pdo = db();
        $st = $pdo->prepare("UPDATE users SET {$col}=? WHERE id=? LIMIT 1");
        $st->execute([(new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s'), $userId]);
    }

    // ================= Internos =================

    /** Actualiza el campo users.membership (rápido para checks). */
    protected static function setUserMembership(int $userId, string $plan, ?PDO $pdo = null): bool
    {
        $pdo = $pdo ?: db();
        $plan = self::normalizePlan($plan);
        $st = $pdo->prepare("UPDATE users SET membership=? WHERE id=? LIMIT 1");
        return $st->execute([$plan, $userId]) ? true : false;
    }

    /** Lee users.membership */
    protected static function getUserMembershipField(int $userId, ?PDO $pdo = null): string
    {
        $pdo = $pdo ?: db();
        $st = $pdo->prepare("SELECT membership FROM users WHERE id=? LIMIT 1");
        $st->execute([$userId]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ? self::normalizePlan((string)$row['membership']) : 'none';
    }

    /** Ranking para comparar planes (none<gold<platinum<diamond o según def). */
    protected static function rank(string $plan): int
    {
        // Definimos: none(0) < gold(1) < platinum(2) < diamond(3)
        // Nota: Si prefieres otro orden, ajústalo aquí.
        return match ($plan) {
            'gold' => 1,
            'platinum' => 2,
            'diamond' => 3,
            default => 0,
        };
    }
}
