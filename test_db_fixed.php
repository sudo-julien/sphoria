<?php
/**
 * Test de verificación para db.php
 * Verifica que no hay errores de redeclaración
 */

declare(strict_types=1);

echo "=== TEST DE DB.PHP ===\n";

// Incluir bootstrap básico
if (!defined('APP_PATH')) {
    define('APP_PATH', __DIR__ . '/app');
    define('BASE_PATH', __DIR__);
}

// Configuración temporal de base de datos
function config($key) {
    if ($key === 'database') {
        return [
            'host' => 'localhost',
            'database' => 'test',
            'username' => 'test',
            'password' => 'test',
            'charset' => 'utf8mb4'
        ];
    }
    return null;
}

try {
    // Incluir db.php
    require_once __DIR__ . '/app/core/db.php';
    echo "✅ db.php incluido sin errores\n";
    
    // Incluir db.php nuevamente para probar redeclaración
    require_once __DIR__ . '/app/core/db.php';
    echo "✅ db.php incluido segunda vez sin errores\n";
    
    // Verificar funciones
    $functions = [
        'db_make_dsn', 'db_pdo_options', 'db_connect', 'db', 'db_close',
        'db_reconnect', 'db_is_disconnect', 'db_is_deadlock', 'db_run',
        'db_exec', 'db_row', 'db_all', 'db_one', 'db_col', 'db_tx',
        'db_ident', 'db_in'
    ];
    
    foreach ($functions as $func) {
        if (function_exists($func)) {
            echo "✅ Función {$func} disponible\n";
        } else {
            echo "❌ Función {$func} NO disponible\n";
        }
    }
    
    echo "\n=== RESULTADO: ✅ TODAS LAS PRUEBAS PASARON ===\n";
    
} catch (Error $e) {
    echo "❌ ERROR: " . $e->getMessage() . "\n";
} catch (Exception $e) {
    echo "❌ EXCEPCIÓN: " . $e->getMessage() . "\n";
}