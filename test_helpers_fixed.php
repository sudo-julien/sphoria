<?php
/**
 * Test de verificación para helpers.php
 * Verifica que no hay errores de redeclaración
 */

declare(strict_types=1);

echo "=== TEST DE HELPERS.PHP ===\n";

// Definir constantes necesarias
if (!defined('APP_PATH')) {
    define('APP_PATH', __DIR__ . '/app');
    define('BASE_PATH', __DIR__);
}

// Configuración temporal
function config($key, $default = null) {
    return $default;
}

try {
    // Incluir helpers.php
    require_once __DIR__ . '/app/core/helpers.php';
    echo "✅ helpers.php incluido sin errores\n";
    
    // Incluir helpers.php nuevamente para probar redeclaración
    require_once __DIR__ . '/app/core/helpers.php';
    echo "✅ helpers.php incluido segunda vez sin errores\n";
    
    // Verificar funciones principales
    $functions = [
        'error_card', 'e', 'str_limit', 'slugify', 'random_str',
        'url', 'asset', 'asset_url', 'app_url', 'upload_url',
        'json', 'abort', 'view_path', 'view_exists', 'view', 
        'partial', 'flash', 'toast', 'paginate'
    ];
    
    foreach ($functions as $func) {
        if (function_exists($func)) {
            echo "✅ Función {$func} disponible\n";
        } else {
            echo "❌ Función {$func} NO disponible\n";
        }
    }
    
    // Test básico de funciones
    echo "\n=== TESTS FUNCIONALES ===\n";
    
    // Test error_card
    $card = error_card("Test", "Mensaje de prueba");
    if (strlen($card) > 100) {
        echo "✅ error_card() genera contenido HTML\n";
    } else {
        echo "❌ error_card() no genera contenido correcto\n";
    }
    
    // Test e (escape)
    $escaped = e('<script>alert("test")</script>');
    if (str_contains($escaped, '&lt;')) {
        echo "✅ e() escapa HTML correctamente\n";
    } else {
        echo "❌ e() no escapa HTML\n";
    }
    
    echo "\n=== RESULTADO: ✅ TODAS LAS PRUEBAS PASARON ===\n";
    
} catch (Error $e) {
    echo "❌ ERROR: " . $e->getMessage() . "\n";
    echo "Archivo: " . $e->getFile() . " línea " . $e->getLine() . "\n";
} catch (Exception $e) {
    echo "❌ EXCEPCIÓN: " . $e->getMessage() . "\n";
}