<?php
declare(strict_types=1);
/**
 * Sphoria – /app/config/env.php
 *
 * Archivo de configuración base. NO pongas secretos reales en el repo.
 * En producción usa variables de entorno (hPanel > Advanced > Environment) y
 * deja aquí valores por defecto/placeholder para desarrollo.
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

$appEnv = (string) env_val('APP_ENV', 'production');

$config = [
    'app' => [
        'name' => 'Sphoria',
        'env' => $appEnv,
        'debug' => true, // Activado temporalmente para debugging
        'url' => (string) env_val('APP_URL', 'https://sphereforum.com'),
        'timezone' => (string) env_val('APP_TZ', 'America/Mexico_City'),
        'locale' => (string) env_val('APP_LOCALE', 'es'),

        'cookie' => [
            'name' => (string) env_val('COOKIE_NAME', 'sphoria_sid'),
            'secure' => (bool) env_val('COOKIE_SECURE', true),
            'httponly' => true,
            'samesite' => (string) env_val('COOKIE_SAMESITE', 'Lax'), // Lax/Strict/None
        ],

        'session' => [
            'name' => (string) env_val('SESSION_NAME', 'SPHORIASESSID'),
            'lifetime_minutes' => (int) env_val('SESSION_LIFETIME', 60 * 24 * 30), // 30 días
        ],

        'csrf' => [
            // Cambia por una cadena aleatoria segura (32+ chars)
            'key' => (string) env_val('CSRF_KEY', 'cambia-esta-clave-larga-y-aleatoria'),
        ],

        // Si decides usar JWT para APIs internas
        'jwt' => [
            'secret' => (string) env_val('JWT_SECRET', 'cambia-este-secreto-jwt'),
            'algo' => (string) env_val('JWT_ALGO', 'HS256'),
            'ttl_minutes' => (int) env_val('JWT_TTL', 60),
        ],

        'uploads' => [
            'base_path' => realpath(__DIR__ . '/../../uploads') ?: (__DIR__ . '/../../uploads'),
            'base_url' => (string) env_val('UPLOADS_BASE_URL', '/uploads'),
            'max_mb' => (int) env_val('UPLOAD_MAX_MB', 5),
            'allowed_mimes' => ['image/jpeg', 'image/png', 'image/webp', 'image/gif'],
        ],

        'pagination' => [
            'per_page' => (int) env_val('PER_PAGE', 20),
        ],

        'security' => [
            'password_algo' => (string) env_val('PASSWORD_ALGO', 'argon2id'), // argon2id o bcrypt
            'argon2' => [
                'memory_cost' => (int) env_val('ARGON2_MEMORY', 1 << 17), // 128 MB
                'time_cost' => (int) env_val('ARGON2_TIME', 4),
                'threads' => (int) env_val('ARGON2_THREADS', 2),
            ],
            'bcrypt_cost' => (int) env_val('BCRYPT_COST', 12),
            'login' => [
                'max_attempts' => (int) env_val('LOGIN_MAX_ATTEMPTS', 5),
                'lockout_minutes' => (int) env_val('LOGIN_LOCKOUT_MIN', 15),
            ],
        ],
    ],

    'db' => [
        'driver' => 'mysql',
        'host' => (string) env_val('DB_HOST', 'localhost'),
        'port' => (int) env_val('DB_PORT', 3306),
        'database' => (string) env_val('DB_NAME', 'u910345901_sphoria'),
        'username' => (string) env_val('DB_USER', 'u910345901_sphoria'),
        'password' => (string) env_val('DB_PASS', 'Julia_2008!'),
        'charset' => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci',
        // Opciones recomendadas para PDO; se aplican en /app/core/db.php
        'options' => [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ],
    ],

    'redis' => [
        'enabled' => (bool) env_val('REDIS_ENABLED', false),
        'host' => (string) env_val('REDIS_HOST', '127.0.0.1'),
        'port' => (int) env_val('REDIS_PORT', 6379),
        'password' => env_val('REDIS_PASSWORD', null),
        'prefix' => (string) env_val('REDIS_PREFIX', 'cs:'),
    ],

    // Flags para Fase 2 (Web3)
    'web3' => [
        'enable_sign_in' => (bool) env_val('WEB3_ENABLE_SIWE', false),
        'chains' => [
            'evm' => [
                'default_chain_id' => (int) env_val('EVM_CHAIN_ID', 1),
                'rpc_url' => (string) env_val('EVM_RPC_URL', ''),
            ],
        ],
        'kos' => [
            'contract' => (string) env_val('KOS_CONTRACT', ''),
            'decimals' => (int) env_val('KOS_DECIMALS', 18),
        ],
        'nft' => [
            'gold_contract' => (string) env_val('NFT_GOLD', ''),
            'diamond_contract' => (string) env_val('NFT_DIAMOND', ''),
            'platinum_contract' => (string) env_val('NFT_PLATINUM', ''),
        ],
    ],

    // Protección simple para rutas cron (/cron/*.php)
    'cron' => [
        'secret' => (string) env_val('CRON_SECRET', 'cambia-esta-clave-cron'),
    ],
];

// Permite overrides locales sin tocar este archivo (útil para dev)
$localOverride = __DIR__ . '/env.local.php';
if (is_file($localOverride)) {
    $override = require $localOverride;
    if (is_array($override)) {
        $config = array_replace_recursive($config, $override);
    }
}

return $config;
