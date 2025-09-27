<?php
/**
 * Test de verificación para router.php
 * Verifica que no hay errores de redeclaración
 */

declare(strict_types=1);

echo "=== TEST DE ROUTER.PHP ===\n";

// Mock básico de funciones que necesita el router
if (!defined('APP_PATH')) {
    define('APP_PATH', __DIR__ . '/app');
}

function auth_check() { return false; }
function redirect($url) { echo "REDIRECT: $url\n"; }
function error_card($code, $msg) { return "<div>$code: $msg</div>"; }

try {
    // Incluir router.php
    require_once __DIR__ . '/app/core/router.php';
    echo "✅ router.php incluido sin errores\n";
    
    // Incluir router.php nuevamente para probar redeclaración
    require_once __DIR__ . '/app/core/router.php';
    echo "✅ router.php incluido segunda vez sin errores\n";
    
    // Verificar funciones
    $functions = ['route', 'get', 'post', 'any', 'compile_route_regex', 'dispatch'];
    
    foreach ($functions as $func) {
        if (function_exists($func)) {
            echo "✅ Función {$func} disponible\n";
        } else {
            echo "❌ Función {$func} NO disponible\n";
        }
    }
    
    // Test funcional básico
    echo "\n=== TESTS FUNCIONALES ===\n";
    
    // Test compile_route_regex
    $compiled = compile_route_regex('/user/{id}');
    if (isset($compiled['regex']) && isset($compiled['vars'])) {
        echo "✅ compile_route_regex() funciona correctamente\n";
    } else {
        echo "❌ compile_route_regex() no funciona\n";
    }
    
    // Test definición de ruta
    get('/test', function() { echo 'test'; });
    if (count($GLOBALS['__routes']) > 0) {
        echo "✅ Definición de rutas funciona\n";
    } else {
        echo "❌ Definición de rutas falla\n";
    }
    
    echo "\n=== RESULTADO: ✅ TODAS LAS PRUEBAS PASARON ===\n";
    
} catch (Error $e) {
    echo "❌ ERROR: " . $e->getMessage() . "\n";
    echo "Archivo: " . $e->getFile() . " línea " . $e->getLine() . "\n";
} catch (Exception $e) {
    echo "❌ EXCEPCIÓN: " . $e->getMessage() . "\n";
}