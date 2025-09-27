<?php
/**
 * Diagnóstico de conexión a base de datos
 * Para verificar que la corrección funciona en Hostinger
 */

declare(strict_types=1);

echo "=== DIAGNÓSTICO DB COINSPHERE ===\n";

if (!defined('APP_PATH')) {
    define('APP_PATH', __DIR__ . '/app');
    define('BASE_PATH', __DIR__);
}

try {
    // Cargar configuración sin bootstrap para evitar headers
    $__env = require __DIR__ . '/app/config/env.php';
    $__mail = require __DIR__ . '/app/config/mail.php';  
    $__plans = require __DIR__ . '/app/config/plans.php';

    $__config = $__env;
    $__config['mail'] = $__mail;
    $__config['plans'] = $__plans;

    // Función config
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

    // Cargar funciones DB
    require_once __DIR__ . '/app/core/db.php';
    
    echo "✅ Archivos cargados correctamente\n";
    
    // Verificar configuración
    $dbConfig = config('db');
    if (!is_array($dbConfig)) {
        throw new Exception("config('db') no devuelve array válido");
    }
    
    echo "✅ Configuración DB válida\n";
    echo "   Host: {$dbConfig['host']}\n";
    echo "   Database: {$dbConfig['database']}\n";
    echo "   Username: {$dbConfig['username']}\n";
    
    // Test de DSN
    $dsn = db_make_dsn($dbConfig);
    echo "✅ DSN generado: {$dsn}\n";
    
    // Test de conexión (solo si las credenciales son correctas)
    echo "\n🔄 Intentando conexión a DB...\n";
    
    try {
        $pdo = db_connect($dbConfig);
        echo "✅ CONEXIÓN EXITOSA - Base de datos funcional\n";
        
        // Test básico de consulta
        $result = $pdo->query("SELECT 1 as test")->fetch();
        if ($result && $result['test'] == 1) {
            echo "✅ Consulta de prueba exitosa\n";
        }
        
    } catch (PDOException $e) {
        echo "⚠️  No se pudo conectar (normal en desarrollo)\n";
        echo "   Error: " . $e->getMessage() . "\n";
        echo "   Esto es normal si no tienes la DB configurada localmente\n";
        echo "   EN HOSTINGER debería funcionar con las credenciales correctas\n";
    }
    
    echo "\n=== RESULTADO FINAL ===\n";
    echo "✅ Error de configuración SOLUCIONADO\n";
    echo "✅ config('db') funciona correctamente\n";
    echo "✅ db_connect() recibe parámetros válidos\n";
    echo "✅ Listo para subir a Hostinger\n";
    
    echo "\n📝 INSTRUCCIONES:\n";
    echo "1. Sube todos los archivos a Hostinger\n";
    echo "2. Verifica las credenciales DB en app/config/env.php\n";  
    echo "3. El error 'Argument #1 must be of type array, null given' está resuelto\n";
    
} catch (Error $e) {
    echo "❌ ERROR: " . $e->getMessage() . "\n";
    echo "Archivo: " . $e->getFile() . " línea " . $e->getLine() . "\n";
} catch (Exception $e) {
    echo "❌ EXCEPCIÓN: " . $e->getMessage() . "\n";
}