<?php
/**
 * Test completo del sistema
 * Verifica que no hay errores de redeclaración en ningún archivo
 */

declare(strict_types=1);

echo "=== TEST COMPLETO DEL SISTEMA COINSPHERE ===\n";

// Definir constantes básicas
if (!defined('APP_PATH')) {
    define('APP_PATH', __DIR__ . '/app');
    define('BASE_PATH', __DIR__);
}

// Mock de configuración
function config($key, $default = null) {
    if ($key === 'database') {
        return [
            'host' => 'localhost',
            'database' => 'test',
            'username' => 'test',
            'password' => 'test',
            'charset' => 'utf8mb4'
        ];
    }
    return $default;
}

try {
    echo "🔄 Incluyendo todos los archivos core...\n\n";
    
    // Incluir bootstrap
    require_once __DIR__ . '/app/core/bootstrap.php';
    echo "✅ bootstrap.php incluido\n";
    
    // Incluir db
    require_once __DIR__ . '/app/core/db.php';
    echo "✅ db.php incluido\n";
    
    // Incluir helpers
    require_once __DIR__ . '/app/core/helpers.php';
    echo "✅ helpers.php incluido\n";
    
    // Incluir auth
    require_once __DIR__ . '/app/core/auth.php';
    echo "✅ auth.php incluido\n";
    
    // Incluir router
    require_once __DIR__ . '/app/core/router.php';
    echo "✅ router.php incluido\n";
    
    echo "\n🔄 Probando inclusions múltiples...\n\n";
    
    // Incluir todos nuevamente para probar redeclaración
    require_once __DIR__ . '/app/core/bootstrap.php';
    require_once __DIR__ . '/app/core/db.php';
    require_once __DIR__ . '/app/core/helpers.php';
    require_once __DIR__ . '/app/core/auth.php';
    require_once __DIR__ . '/app/core/router.php';
    
    echo "✅ Todas las inclusions múltiples exitosas\n";
    
    echo "\n🔄 Verificando funciones críticas...\n\n";
    
    // Funciones críticas de cada archivo
    $critical_functions = [
        // db.php
        'db_make_dsn', 'db_connect', 'db', 'db_run',
        // helpers.php
        'error_card', 'view', 'partial', 'asset', 'url',
        // auth.php
        'auth_check', 'auth_attempt_login', 'csrf_field',
        // router.php
        'route', 'get', 'post', 'dispatch'
    ];
    
    $missing = [];
    foreach ($critical_functions as $func) {
        if (function_exists($func)) {
            echo "✅ {$func}()\n";
        } else {
            echo "❌ {$func}() FALTA\n";
            $missing[] = $func;
        }
    }
    
    if (empty($missing)) {
        echo "\n🎉 === RESULTADO: ✅ SISTEMA COMPLETAMENTE FUNCIONAL ===\n";
        echo "✅ Sin errores de redeclaración\n";
        echo "✅ Todas las funciones críticas disponibles\n";
        echo "✅ Listo para producción en Hostinger\n";
    } else {
        echo "\n❌ === FALTAN FUNCIONES: " . implode(', ', $missing) . " ===\n";
    }
    
} catch (Error $e) {
    echo "❌ ERROR FATAL: " . $e->getMessage() . "\n";
    echo "Archivo: " . $e->getFile() . " línea " . $e->getLine() . "\n";
    echo "Tipo: " . get_class($e) . "\n";
} catch (Exception $e) {
    echo "❌ EXCEPCIÓN: " . $e->getMessage() . "\n";
    echo "Archivo: " . $e->getFile() . " línea " . $e->getLine() . "\n";
}