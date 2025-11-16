<?php
/**
 * CoinSphere – Front Controller
 * Ruta pública: /public/index.php
 * PHP 8.2 – Hostinger (Apache)
 *
 * Responsabilidades:
 *  - Bootstrapping del mini‑MVC (/app/core/bootstrap.php)
 *  - Detección de entorno (debug), zona horaria y sesión
 *  - Seguridad básica (headers) y método override (_method)
 *  - Enrutamiento a:
 *      • /api/*.php (endpoints mock)  → incluye archivos en /api
 *      • Router app (vistas/controladores) → /app/core/router.php
 *  - Compatibilidad con el servidor embebido (php -S) para servir assets
 */

// ================== Paths base ==================
const BASE_PATH   = __DIR__ . '/..';
const PUBLIC_PATH = __DIR__;
const APP_PATH    = BASE_PATH . '/app';

// ================== Server embebido: servir archivos estáticos ==================
if (php_sapi_name() === 'cli-server') {
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $file = realpath(PUBLIC_PATH . $path);
    if ($file && is_file($file) && str_starts_with($file, realpath(PUBLIC_PATH))) {
        return false; // deja que el server embebido lo entregue
    }
}

// ================== Bootstrap ==================
// Carga helpers, DB, autoload, sesiones, etc.
require_once APP_PATH . '/core/bootstrap.php';

// Zona horaria (por si el core no la fijó)
if (function_exists('config')) {
    $tz = config('app.timezone') ?? 'UTC';
    @date_default_timezone_set($tz);
} else {
    @date_default_timezone_set('UTC');
}

// Sesión y CSRF (mínimo)
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); }

// Debug y errores
$debug = function_exists('config') ? (bool)(config('app.debug') ?? false) : false;
if ($debug) { ini_set('display_errors', '1'); error_reporting(E_ALL); }
else { ini_set('display_errors', '0'); error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED & ~E_STRICT); }

// Encabezados de seguridad básicos (ajusta CSP según necesites)
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer-when-downgrade');
// header("Content-Security-Policy: default-src 'self' 'unsafe-inline' 'unsafe-eval' data: https:");

// ================== Método override ==================
if (isset($_POST['_method'])) {
    $m = strtoupper((string)$_POST['_method']);
    if (in_array($m, ['PUT','PATCH','DELETE'])) {
        $_SERVER['REQUEST_METHOD'] = $m;
    }
}

// ================== Utilidades de request ==================
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$uri    = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$uri    = rtrim($uri, '/') ?: '/';

// Normaliza base URL si existe config
$baseUrl = function_exists('config') ? (config('app.base_url') ?? '') : '';

// Modo mantenimiento (opcional): crea BASE_PATH.'/storage/down'
if (is_file(BASE_PATH . '/storage/down')) {
    http_response_code(503);
    header('Retry-After: 60');
    echo '<!doctype html><meta charset="utf-8"><title>Mantenimiento</title><body style="font-family:system-ui;background:#0B0E11;color:#E5E7EB;display:grid;place-items:center;height:100vh"><div><h1>Volvemos en breve</h1><p>CoinSphere está en mantenimiento. Intenta más tarde.</p></div></body>';
    exit;
}

// ================== Rutas especiales ==================
// Salud simple
if ($uri === '/health') {
    header('Content-Type: application/json');
    echo json_encode(['ok'=>true,'time'=>gmdate('c')]);
    exit;
}

// /uploads: normalmente Apache sirve directo; aquí solo protegemos traversal
if (str_starts_with($uri, '/uploads/')) {
    $path = realpath(PUBLIC_PATH . $uri);
    if ($path && is_file($path) && str_starts_with($path, realpath(PUBLIC_PATH . '/uploads'))) {
        // Para Apache no hará falta; para CLI-server ya se devolvió arriba
        return false;
    }
}

// ================== Endpoints /api (mock pagos, etc.) ==================
if (str_starts_with($uri, '/api/')) {
    $apiRel = substr($uri, 5); // quita '/api/'
    $apiRel = preg_replace('~[^a-zA-Z0-9_\-/\.]+~', '', $apiRel); // sanitize
    $apiRel = trim($apiRel, '/');
    if ($apiRel === '') { http_response_code(404); echo 'API: ruta no encontrada'; exit; }

    $apiFile = realpath(BASE_PATH . '/api/' . $apiRel);
    // Fuerza que esté dentro de /api y sea archivo .php
    if ($apiFile && is_file($apiFile) && str_starts_with($apiFile, realpath(BASE_PATH . '/api')) && str_ends_with($apiFile, '.php')) {
        // Algunas APIs esperan sesión/CSRF; ya están activas arriba
        require $apiFile;
        exit;
    }
    http_response_code(404);
    echo 'API: archivo no encontrado';
    exit;
}

// ================== Despacho al Router de la app ==================
try {
    // La implementación del router es libre. Apoyamos dos convenciones:
    //  1) función global router_dispatch($method,$uri)
    //  2) clase Router con método estático dispatch($method,$uri)
    $rPath = APP_PATH . '/core/router.php';
    if (is_file($rPath)) { require_once $rPath; }

    $dispatched = false;
    if (function_exists('router_dispatch')) {
        router_dispatch($method, $uri);
        $dispatched = true;
    } elseif (class_exists('Router')) {
        Router::dispatch($method, $uri);
        $dispatched = true;
    } elseif (function_exists('dispatch')) {
        // Soporta el router simple basado en funciones
        dispatch();
        $dispatched = true;
    }

    if (!$dispatched) {
        // Fallback mínimo: redirige a HomeController@index si existe, o muestra 404
        if (class_exists('HomeController')) {
            $c = new HomeController();
            if (method_exists($c, 'index')) { $c->index(); exit; }
        }
        http_response_code(404);
        echo view_exists('errors/404') ? view('errors/404') : '<!doctype html><meta charset="utf-8"><title>404</title><body style="font-family:system-ui;background:#0B0E11;color:#E5E7EB;display:grid;place-items:center;height:100vh"><div><h1>404</h1><p>No se encontró la ruta: '.htmlspecialchars($uri).'</p></div></body>';
    }
} catch (Throwable $e) {
    if ($debug) {
        http_response_code(500);
        echo '<pre style="background:#111827;color:#E5E7EB;padding:16px;border-radius:12px;">';
        echo '⚠️ Uncaught Exception: '.get_class($e).'\n'. $e->getMessage().'\n\n'.$e->getTraceAsString();
        echo '</pre>';
    } else {
        http_response_code(500);
        // vista de error si existe
        if (function_exists('view_exists') && view_exists('errors/500')) { echo view('errors/500'); }
        else { echo '<!doctype html><meta charset="utf-8"><title>Error</title><body style="font-family:system-ui;background:#0B0E11;color:#E5E7EB;display:grid;place-items:center;height:100vh"><div><h1>Ocurrió un error</h1><p>Intenta de nuevo más tarde.</p></div></body>'; }
    }
}

// ================== Helpers de vistas mínimos (por si no están en helpers.php) ==================
if (!function_exists('view')) {
    function view(string $name, array $data = []): string {
        $path = APP_PATH . '/views/' . trim(str_replace('..','',$name), '/').'.php';
        if (!is_file($path)) return '';
        extract($data, EXTR_SKIP);
        ob_start(); include $path; return ob_get_clean();
    }
}
if (!function_exists('view_exists')) {
    function view_exists(string $name): bool {
        $path = APP_PATH . '/views/' . trim(str_replace('..','',$name), '/').'.php';
        return is_file($path);
    }
}
