<?php
/**
 * Test de configuración de base de datos
 * Verifica que config('db') devuelve la configuración correcta
 */

declare(strict_types=1);

echo "=== TEST DE CONFIGURACIÓN DB ===\n";

// Definir constantes
if (!defined('APP_PATH')) {
    define('APP_PATH', __DIR__ . '/app');
    define('BASE_PATH', __DIR__);
}

try {
    // Incluir bootstrap para tener config()
    require_once __DIR__ . '/app/core/bootstrap.php';
    echo "✅ bootstrap.php cargado\n";
    
    // Test de configuración
    $dbConfig = config('db');
    
    if ($dbConfig === null) {
        echo "❌ config('db') devuelve null\n";
        echo "🔍 Intentando config('database')...\n";
        $dbConfig = config('database');
    }
    
    if (is_array($dbConfig)) {
        echo "✅ Configuración DB encontrada\n";
        echo "📋 Configuración:\n";
        echo "   - Host: " . ($dbConfig['host'] ?? 'N/A') . "\n";
        echo "   - Database: " . ($dbConfig['database'] ?? 'N/A') . "\n";
        echo "   - Username: " . ($dbConfig['username'] ?? 'N/A') . "\n";
        echo "   - Charset: " . ($dbConfig['charset'] ?? 'N/A') . "\n";
        
        // Test de función db_make_dsn si existe
        if (function_exists('db_make_dsn')) {
            require_once __DIR__ . '/app/core/db.php';
            $dsn = db_make_dsn($dbConfig);
            echo "✅ DSN generado: " . $dsn . "\n";
        }
        
    } else {
        echo "❌ Configuración DB no es un array\n";
        echo "🔍 Valor actual: ";
        var_dump($dbConfig);
        
        // Mostrar toda la configuración disponible
        echo "\n📋 Claves de configuración disponibles:\n";
        $allConfig = config('');
        if (is_array($allConfig)) {
            foreach (array_keys($allConfig) as $key) {
                echo "   - {$key}\n";
            }
        }
    }
    
    echo "\n=== RESULTADO ===\n";
    if (is_array($dbConfig) && isset($dbConfig['host'])) {
        echo "✅ Configuración DB correcta - Listo para Hostinger\n";
    } else {
        echo "❌ Configuración DB incorrecta - Necesita corrección\n";
    }
    
} catch (Error $e) {
    echo "❌ ERROR: " . $e->getMessage() . "\n";
} catch (Exception $e) {
    echo "❌ EXCEPCIÓN: " . $e->getMessage() . "\n";
}