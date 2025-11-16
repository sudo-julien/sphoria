<?php
declare(strict_types=1);
/**
 * CoinSphere – /app/core/bootstrap.php
 *
 * Arranca la app: constantes de paths, carga de config, autoload,
 * seguridad básica, sesión, timezone/locale y conexión a DB (vía db.php).
 */

// =========================
//  RUTAS BASE / CONSTANTES
// =========================
if (!defined('APP_PATH')) {
    define('APP_PATH', realpath(__DIR__ . '/..'));
}
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(APP_PATH));
}
if (!defined('PUBLIC_PATH')) {
    define('PUBLIC_PATH', BASE_PATH . '/public');
}
if (!defined('STORAGE_PATH')) {
    define('STORAGE_PATH', APP_PATH . '/storage');
}

ini_set('display_errors','1'); error_reporting(E_ALL);
date_default_timezone_set('America/Mexico_City');

// =========================
//  AUTOLOAD SENCILLO (PSR-4 light)
// =========================
spl_autoload_register(function (string $class): void {
    // Soporte PSR-4 ligero para el namespace base 'App\\'
    $prefix = 'App\\';
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) === 0) {
        $relative = substr($class, $len); // e.g. 'Controllers\\HomeController'

        // Mapea primer segmento a directorios en minúsculas para compatibilidad
        $segments = explode('\\', $relative);
        if (!empty($segments)) {
            $segments[0] = strtolower($segments[0]); // Controllers -> controllers
        }
        $mapped = implode(DIRECTORY_SEPARATOR, $segments) . '.php';
        $file = APP_PATH . DIRECTORY_SEPARATOR . $mapped;
        if (is_file($file)) { require $file; return; }
    }
    // Fallback: sin namespace, busca por carpetas conocidas
    $simple = str_replace('\\', DIRECTORY_SEPARATOR, $class) . '.php';
    foreach (['models','controllers','services','core'] as $dir) {
        $file = APP_PATH . DIRECTORY_SEPARATOR . $dir . DIRECTORY_SEPARATOR . $simple;
        if (is_file($file)) { require $file; return; }
    }
});

// =========================
//  UTILS BÁSICOS GLOBALES
// =========================
if (!function_exists('base_path')) {
    function base_path(string $path = ''): string { return rtrim(BASE_PATH . '/' . ltrim($path, '/'), '/'); }
}
if (!function_exists('app_path')) {
    function app_path(string $path = ''): string { return rtrim(APP_PATH . '/' . ltrim($path, '/'), '/'); }
}
if (!function_exists('public_path')) {
    function public_path(string $path = ''): string { return rtrim(PUBLIC_PATH . '/' . ltrim($path, '/'), '/'); }
}
if (!function_exists('storage_path')) {
    function storage_path(string $path = ''): string { return rtrim(STORAGE_PATH . '/' . ltrim($path, '/'), '/'); }
}

// =========================
//  CARGA DE CONFIGURACIONES
// =========================
$__config = require app_path('config/env.php');        // retorna array $config
$__mail   = require app_path('config/mail.php');       // retorna array $mail
$__plans  = require app_path('config/plans.php');      // retorna array $plans

// Merge simple bajo llaves dedicadas
$__config['mail']  = $__mail;
$__config['plans'] = $__plans;

// Helper global para acceder a config
if (!function_exists('config')) {
    function config(string $key, $default = null) {
        global $__config;
        $ref = $__config;
        foreach (explode('.', $key) as $segment) {
            if (is_array($ref) && array_key_exists($segment, $ref)) {
                $ref = $ref[$segment];
            } else {
                return $default;
            }
        }
        return $ref;
    }
}

// =========================
//  ERROR REPORTING / DEBUG
// =========================
$debug = (bool) config('app.debug', false);
error_reporting($debug ? E_ALL : E_ALL & ~E_NOTICE & ~E_STRICT & ~E_DEPRECATED);
ini_set('display_errors', $debug ? '1' : '0');

// Convierte warnings/notices en excepciones (mejor para try/catch)
set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) { return false; }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

// =========================
//  TIMEZONE / ENCODING / LOCALE
// =========================
@date_default_timezone_set((string) config('app.timezone', 'America/Mexico_City'));
if (function_exists('mb_internal_encoding')) { @mb_internal_encoding('UTF-8'); }

// =========================
//  CABECERAS DE SEGURIDAD Y RENDIMIENTO
// =========================
// Cabeceras de seguridad (evita enviarlas en CLI o si ya se enviaron)
if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

// CSP moderna y segura (reemplaza X-Frame-Options)
// CSP: permite inline/eval en debug, sugiere endurecer en producción
if (PHP_SAPI !== 'cli' && !headers_sent()) {
    $isDebug = (bool) config('app.debug', false);
    $csp = $isDebug
        ? "frame-ancestors 'none'; object-src 'none'; base-uri 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.tailwindcss.com; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data: https:; connect-src 'self';"
        : "frame-ancestors 'none'; object-src 'none'; base-uri 'self'; script-src 'self' https://cdn.tailwindcss.com; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data: https:; connect-src 'self';";
    header("Content-Security-Policy: $csp");
}

// Cabeceras de rendimiento y cache
if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('Cache-Control: public, max-age=3600, s-maxage=7200');
    header('Content-Type: text/html; charset=utf-8');
}

// Remover cabeceras problemáticas si existen
if (function_exists('header_remove')) {
    if (PHP_SAPI !== 'cli') {
        @header_remove('X-Powered-By');
        @header_remove('X-XSS-Protection');
        @header_remove('Expires');
        @header_remove('Pragma');
    }
}

// =========================
//  SESIONES SEGURAS
// =========================
// Config por defecto para entornos de prueba/CLI cuando no está cargada env.php
$cookie = (array) config('app.cookie', [
    'name'     => 'sphoria_sid',
    'secure'   => true,
    'httponly' => true,
    'samesite' => 'Lax',
]);
$session = (array) config('app.session', [
    'name' => 'SPHORIASESSID',
    'lifetime_minutes' => 60 * 24 * 30, // 30 días
]);

// Ajustes de sesión solo si AÚN no está activa (evita errores en tests que inician sesión antes)
if (session_status() !== PHP_SESSION_ACTIVE) {
    try {
        ini_set('session.use_strict_mode', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.gc_maxlifetime', (string) (max(300, (int)($session['lifetime_minutes'] ?? 60)) * 60));

        session_name((string) ($session['name'] ?? 'SPHORIASESSID'));
        session_set_cookie_params([
            'lifetime' => (int) (($session['lifetime_minutes'] ?? 60) * 60),
            'path'     => '/',
            'domain'   => '',
            'secure'   => (bool) ($cookie['secure'] ?? true),
            'httponly' => true,
            'samesite' => (string) ($cookie['samesite'] ?? 'Lax'), // Lax/Strict/None
        ]);

        session_start();
    } catch (Throwable $e) {
        // Si hay error con la sesión, continuar sin ella
        error_log("Session error in bootstrap: " . $e->getMessage());
    }
}

// Regeneración periódica para mitigar fijación de sesión
if (!isset($_SESSION['_csrf']) || !isset($_SESSION['_regen_at']) || time() > (int)$_SESSION['_regen_at']) {
    try { session_regenerate_id(true); } catch (Throwable $e) {}
    $_SESSION['_regen_at'] = time() + 300; // cada 5 minutos
}

// =========================
//  CSRF TOKEN BÁSICO - REMOVIDO (definido en helpers.php)
// =========================
if (!function_exists('csrf_verify')) {
    function csrf_verify(?string $token): bool {
        if (!$token || empty($_SESSION['_csrf'])) return false;
        return hash_equals((string) $_SESSION['_csrf'], (string) $token);
    }
}

// =========================
//  CONTENEDOR APP GLOBAL
// =========================
$GLOBALS['app'] = [
    'start_time' => microtime(true),
    'config' => & $__config,
    'db' => null, // se llenará abajo si existe db.php
];

if (!function_exists('app')) {
    /**
     * Acceso global al contenedor de la app.
     * @return array{start_time:float,config:array,db:PDO|null}
     */
    function app(): array { return $GLOBALS['app']; }
}

// =========================
//  CONEXIÓN BD (vía /app/core/db.php)
// =========================
$dbcPath = __DIR__ . '/db.php';
if (is_file($dbcPath)) {
    require_once $dbcPath; // debe exponer función db_connect(array $dbConfig): PDO
    if (function_exists('db_connect')) {
        try {
            // Fallback para pruebas antiguas: permite config('database')
            $dbCfg = config('db');
            if (!$dbCfg) { $dbCfg = config('database'); }
            $GLOBALS['app']['db'] = db_connect($dbCfg);
        } catch (Throwable $e) {
            // Mostrar error detallado para debugging
            $errorMsg = '[DB] Conexión fallida: ' . $e->getMessage();
            error_log($errorMsg);
            
            // Si estamos en modo debug, mostrar el error completo
            if ($debug && PHP_SAPI !== 'cli') {
                echo '<div style="background: #ff5555; color: white; padding: 20px; font-family: monospace;">';
                echo '<h2>Error de Conexión a Base de Datos</h2>';
                echo '<p><strong>Mensaje:</strong> ' . htmlspecialchars($e->getMessage()) . '</p>';
                echo '<p><strong>Archivo:</strong> ' . htmlspecialchars($e->getFile()) . '</p>';
                echo '<p><strong>Línea:</strong> ' . $e->getLine() . '</p>';
                echo '<h3>Configuración DB:</h3>';
                $dbConfig = config('db');
                echo '<pre>';
                // Ocultar la contraseña en la salida
                $dbConfig['password'] = '***OCULTA***';
                print_r($dbConfig);
                echo '</pre>';
                echo '</div>';
            }
            // En producción podrías redirigir a página de mantenimiento
            $GLOBALS['app']['db'] = null;
        }
    }
}

// =========================
//  HELPERS DE REQUEST/RESPONSE
// =========================
if (!function_exists('request_method')) {
    function request_method(): string { return $_SERVER['REQUEST_METHOD'] ?? 'GET'; }
}
if (!function_exists('is_post')) {
    function is_post(): bool { return strtoupper(request_method()) === 'POST'; }
}
if (!function_exists('redirect')) {
    function redirect(string $url): void {
        header('Location: ' . $url, true, 302);
        exit;
    }
}

// =========================
//  LOGGER SIMPLE A DISCO (opcional)
// =========================
if (!function_exists('app_log')) {
    function app_log(string $message, string $channel = 'app'): void {
        $dir = storage_path('logs');
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        $file = $dir . '/' . $channel . '-' . date('Y-m-d') . '.log';
        @file_put_contents($file, '[' . date('c') . "] " . $message . "\n", FILE_APPEND);
    }
}

// =========================
//  CARGA DE HELPERS ADICIONALES
// =========================
$helpersPath = __DIR__ . '/helpers.php';
if (is_file($helpersPath)) {
    require_once $helpersPath;
}

// Bootstrap listo. Otras piezas (router, helpers adicionales, etc.) se cargan desde index.php.
