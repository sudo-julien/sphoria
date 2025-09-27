<?php
declare(strict_types=1);
/**
 * CoinSphere – /app/config/plans.php
 *
 * Configuración de planes, cooldowns y "economía" simulada (Fase 1).
 * En producción usa variables de entorno para sobreescribir lo necesario.
 */

// Helper para leer variables de entorno con fallback y casteo básico
if (!function_exists('env_val')) {
    function env_val(string $key, $default = null) {
        $v = getenv($key);
        if ($v === false) return $default;
        if (is_string($v)) {
            $vl = strtolower($v);
            if (in_array($vl, ['true','false','on','off','yes','no'], true)) {
                return in_array($vl, ['true','on','yes'], true);
            }
            if (is_numeric($v)) {
                return (strpos($v, '.') !== false) ? (float)$v : (int)$v;
            }
        }
        return $v;
    }
}

$currency = (string) env_val('SIM_CURRENCY', 'USD');
$priceMultiplier = (float) env_val('SIM_PRICE_MULTIPLIER', 1.00); // multiplicador global para precios simulados

$plans = [
    'meta' => [
        'currency' => $currency, // etiqueta visual de moneda (solo informativa en Fase 1)
        'price_multiplier' => $priceMultiplier,
        'notes' => 'Todos los cobros son simulados en Fase 1; sólo activan acciones en la BD.'
    ],

    // === Membresías ===
    'memberships' => [
        'order' => ['free', 'gold', 'diamond', 'platinum'],
        'free' => [
            'name' => 'Free',
            'badge' => null,
            'color_hex' => null,
            'cooldowns' => [
                'post_minutes' => 5,   // Especificado por el owner
                'dm_minutes'   => 5,
            ],
            'perks' => [
                'reduced_cooldowns' => false,
                'instant_message_available' => true, // con pago simulado
            ],
            'can_create_paid_polls' => false,
            'simulated_price_per_month' => 0.0,
        ],
        'gold' => [
            'name' => 'Gold',
            'badge' => 'Gold',
            'color_hex' => '#F6C90E',
            'cooldowns' => [
                'post_minutes' => 3,   // Especificado por el owner
                'dm_minutes'   => 3,
            ],
            'perks' => [
                'reduced_cooldowns' => true,
                'instant_message_available' => true,
            ],
            'can_create_paid_polls' => false,
            'simulated_price_per_month' => round(4.99 * $priceMultiplier, 2),
        ],
        'diamond' => [
            'name' => 'Diamond',
            'badge' => 'Diamond',
            'color_hex' => '#3B82F6', // azul con brillo
            'cooldowns' => [
                'post_minutes' => 1,   // Especificado por el owner
                'dm_minutes'   => 1,
            ],
            'perks' => [
                'reduced_cooldowns' => true,
                'instant_message_available' => true,
            ],
            'can_create_paid_polls' => false,
            'simulated_price_per_month' => round(9.99 * $priceMultiplier, 2),
        ],
        'platinum' => [
            'name' => 'Platinum',
            'badge' => 'Platinum',
            'color_hex' => '#C0C0C0',
            'cooldowns' => [
                'post_minutes' => 2,   // Especificado por el owner
                'dm_minutes'   => 2,
            ],
            'perks' => [
                'reduced_cooldowns' => true,
                'instant_message_available' => true,
            ],
            'can_create_paid_polls' => false,
            'simulated_price_per_month' => round(14.99 * $priceMultiplier, 2),
        ],
    ],

    // === Creators ===
    'creator' => [
        'can_create_paid_polls' => true, // Sólo si el usuario tiene flag creator=true o es admin
        'application_requirements' => [
            // Valores por defecto; el Admin decide en la revisión final
            'min_followers' => (int) env_val('CREATOR_MIN_FOLLOWERS', 100),
            'min_avg_post_views' => (int) env_val('CREATOR_MIN_AVG_VIEWS', 300),
        ],
    ],

    // === Promociones (simuladas) ===
    'promotions' => [
        'home_slots' => [
            'posts' => 8,
            'communities' => 8,
        ],
        'limits' => [
            'max_active_per_user' => 3,
        ],
        'post' => [
            // Duraciones sugeridas y costos simulados
            ['duration_hours' => 6,  'price' => round(2.99 * $priceMultiplier, 2)],
            ['duration_hours' => 12, 'price' => round(4.99 * $priceMultiplier, 2)],
            ['duration_hours' => 24, 'price' => round(8.99 * $priceMultiplier, 2)],
        ],
        'community' => [
            ['duration_hours' => 24, 'price' => round(9.99 * $priceMultiplier, 2)],
            ['duration_hours' => 72, 'price' => round(24.99 * $priceMultiplier, 2)],
        ],
    ],

    // === Comunidades ===
    'communities' => [
        'creation' => [
            'simulated_price' => round(3.99 * $priceMultiplier, 2),
        ],
    ],

    // === Mensaje instantáneo (salta cooldown) ===
    'instant_message' => [
        'simulated_price' => round(0.49 * $priceMultiplier, 2),
        'phase2_kos' => 10, // En Fase 2 será 10 KOS reales
    ],

    // === Encuestas ===
    'polls' => [
        'free' => [
            'enabled' => true, // cualquier usuario
        ],
        'paid' => [
            'enabled' => true, // sólo Creator/Admin pueden CREAR
            'creator_only' => true,
            'min_entry_cost' => round(0.50 * $priceMultiplier, 2), // costo mínimo de entrada (simulado)
            'max_entry_cost' => round(100.00 * $priceMultiplier, 2),
            'entry_window_max_hours' => 72,  // ventana máxima para entrar
            'result_due_max_days' => 14,     // fecha límite para resultado
            'platform_fee_percent' => 0.0,   // 0 en Fase 1 (simulada)
        ],
        'payouts' => [
            'mode' => 'simulated_split', // Reparto proporcional a ganadores
            'min_payout_display' => round(0.01 * $priceMultiplier, 2),
        ],
    ],

    // === Recompensas por anuncios ===
    'ad_rewards' => [
        'estimate_kos_per_1k_impressions' => 10, // Del enunciado
        'min_request_threshold_impressions' => 1000,
        'request_cooldown_days' => 7, // El owner puede ajustarlo
    ],
];

return $plans;

