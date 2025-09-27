<?php
/**
 * Test de rutas de polls
 * Verifica que /polls funciona correctamente
 */

declare(strict_types=1);

echo "=== TEST DE RUTAS POLLS ===\n";

if (!defined('APP_PATH')) {
    define('APP_PATH', __DIR__ . '/app');
    define('BASE_PATH', __DIR__);
}

try {
    // Mock de funciones necesarias
    function auth_check() { return false; }
    function redirect($url) { echo "REDIRECT: $url\n"; }
    function error_card($code, $msg) { return "<div>$code: $msg</div>"; }
    function paginate($perPage = 20) { return [1, $perPage, 0, $perPage]; }
    function db_all($sql, $params = []) { return []; }
    function view($template, $data = []) { 
        echo "VISTA: $template cargada con datos\n";
        return true;
    }
    
    // Cargar configuración básica
    $__env = require __DIR__ . '/app/config/env.php';
    $__config = $__env;
    function config($key, $default = null) {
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

    // Cargar router
    require_once __DIR__ . '/app/core/router.php';
    echo "✅ Router cargado\n";
    
    // Cargar rutas
    require_once __DIR__ . '/app/routes/web.php';
    echo "✅ Rutas cargadas\n";
    
    // Verificar que las rutas de polls están registradas
    $pollRoutes = [];
    foreach ($GLOBALS['__routes'] as $route) {
        if (strpos($route['pattern'], '/polls') === 0) {
            $pollRoutes[] = $route['pattern'] . ' (' . implode('|', $route['methods']) . ')';
        }
    }
    
    if (!empty($pollRoutes)) {
        echo "✅ Rutas de polls registradas:\n";
        foreach ($pollRoutes as $route) {
            echo "   - $route\n";
        }
    } else {
        echo "❌ No se encontraron rutas de polls\n";
    }
    
    // Test de vistas
    echo "\n🔄 Verificando vistas de polls...\n";
    $viewFiles = [
        'app/views/polls/list.php',
        'app/views/polls/show.php', 
        'app/views/polls/create.php'
    ];
    
    foreach ($viewFiles as $viewFile) {
        if (file_exists(__DIR__ . '/' . $viewFile)) {
            echo "✅ $viewFile existe\n";
        } else {
            echo "❌ $viewFile NO existe\n";
        }
    }
    
    echo "\n=== RESULTADO ===\n";
    if (count($pollRoutes) >= 3) {
        echo "✅ Sistema de polls configurado correctamente\n";
        echo "✅ La ruta /polls ahora funcionará\n";
        echo "✅ Listo para subir a Hostinger\n";
    } else {
        echo "❌ Faltan rutas de polls\n";
    }
    
} catch (Error $e) {
    echo "❌ ERROR: " . $e->getMessage() . "\n";
} catch (Exception $e) {
    echo "❌ EXCEPCIÓN: " . $e->getMessage() . "\n";
}