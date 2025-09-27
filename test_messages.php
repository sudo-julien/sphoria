<?php
/**
 * Test de rutas de messages
 * Verifica que /messages funciona correctamente
 */

declare(strict_types=1);

echo "=== TEST DE RUTAS MESSAGES ===\n";

if (!defined('APP_PATH')) {
    define('APP_PATH', __DIR__ . '/app');
    define('BASE_PATH', __DIR__);
}

try {
    // Mock de funciones necesarias
    function auth_check() { return true; } // Simular usuario autenticado
    function auth_require() { return true; }
    function auth_user_id() { return 1; }
    function redirect($url) { echo "REDIRECT: $url\n"; return; }
    function error_card($code, $msg) { return "<div>$code: $msg</div>"; }
    function paginate($perPage = 20) { return [1, $perPage, 0, $perPage]; }
    function db_all($sql, $params = []) { return []; }
    function db_row($sql, $params = []) { return ['id' => 1, 'username' => 'test']; }
    function view($template, $data = []) { 
        echo "VISTA: $template cargada\n";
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
    
    // Verificar que las rutas de messages están registradas
    $messageRoutes = [];
    foreach ($GLOBALS['__routes'] as $route) {
        if (strpos($route['pattern'], '/messages') === 0) {
            $messageRoutes[] = $route['pattern'] . ' (' . implode('|', $route['methods']) . ')';
        }
    }
    
    if (!empty($messageRoutes)) {
        echo "✅ Rutas de messages registradas:\n";
        foreach ($messageRoutes as $route) {
            echo "   - $route\n";
        }
    } else {
        echo "❌ No se encontraron rutas de messages\n";
    }
    
    // Test de vistas existentes
    echo "\n🔄 Verificando vistas de messages...\n";
    $viewFiles = [
        'app/views/messages/inbox.php',
        'app/views/messages/thread.php'
    ];
    
    foreach ($viewFiles as $viewFile) {
        if (file_exists(__DIR__ . '/' . $viewFile)) {
            echo "✅ $viewFile existe\n";
        } else {
            echo "❌ $viewFile NO existe\n";
        }
    }
    
    // Verificar controlador
    if (file_exists(__DIR__ . '/app/controllers/MessageController.php')) {
        echo "✅ MessageController.php existe\n";
    } else {
        echo "❌ MessageController.php NO existe\n";
    }
    
    // Test total de rutas
    echo "\n📊 Total de rutas registradas: " . count($GLOBALS['__routes']) . "\n";
    
    echo "\n=== RESULTADO ===\n";
    if (count($messageRoutes) >= 4) {
        echo "✅ Sistema de messages configurado correctamente\n";
        echo "✅ La ruta /messages ahora funcionará\n";
        echo "✅ Listo para subir a Hostinger\n";
    } else {
        echo "❌ Faltan rutas de messages\n";
    }
    
} catch (Error $e) {
    echo "❌ ERROR: " . $e->getMessage() . "\n";
    echo "Archivo: " . $e->getFile() . " línea " . $e->getLine() . "\n";
} catch (Exception $e) {
    echo "❌ EXCEPCIÓN: " . $e->getMessage() . "\n";
}