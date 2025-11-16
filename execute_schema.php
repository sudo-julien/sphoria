<?php
/**
 * Script para ejecutar el esquema de base de datos mejorado
 */

require_once 'app/core/bootstrap.php';
require_once 'app/core/db.php';

try {
    echo "🚀 Ejecutando esquema de base de datos mejorado...\n";
    
    // Leer el archivo SQL
    $sqlFile = 'database_schema_enhanced.sql';
    if (!file_exists($sqlFile)) {
        throw new Exception("Archivo SQL no encontrado: {$sqlFile}");
    }
    
    $sql = file_get_contents($sqlFile);
    if (!$sql) {
        throw new Exception("No se pudo leer el archivo SQL");
    }
    
    // Conectar a la base de datos
    $pdo = db_connect(config('db'));
    echo "✅ Conexión a la base de datos establecida\n";
    
    // Dividir el SQL en declaraciones individuales
    $statements = array_filter(
        array_map('trim', explode(';', $sql)),
        function($stmt) {
            return !empty($stmt) && !preg_match('/^--/', $stmt);
        }
    );
    
    echo "📝 Ejecutando " . count($statements) . " declaraciones SQL...\n";
    
    $successCount = 0;
    $errorCount = 0;
    
    foreach ($statements as $i => $statement) {
        try {
            $pdo->exec($statement);
            $successCount++;
            
            // Mostrar progreso cada 10 declaraciones
            if (($i + 1) % 10 === 0) {
                echo "⏳ Procesadas " . ($i + 1) . " declaraciones...\n";
            }
            
        } catch (PDOException $e) {
            $errorCount++;
            echo "❌ Error en declaración " . ($i + 1) . ": " . $e->getMessage() . "\n";
            
            // Continuar con las siguientes declaraciones
            continue;
        }
    }
    
    echo "\n🎉 Esquema ejecutado exitosamente!\n";
    echo "✅ Declaraciones exitosas: {$successCount}\n";
    echo "❌ Errores: {$errorCount}\n";
    
    if ($errorCount === 0) {
        echo "\n🎯 Todas las tablas y funcionalidades han sido creadas correctamente!\n";
        echo "📊 Sistema de tokens: ✅\n";
        echo "🗳️ Sistema de encuestas: ✅\n";
        echo "🚀 Sistema de promoción: ✅\n";
        echo "🏘️ Restricciones de comunidad: ✅\n";
        echo "💰 Sistema de apuestas: ✅\n";
    } else {
        echo "\n⚠️ Algunas declaraciones fallaron. Revisa los errores arriba.\n";
    }
    
} catch (Exception $e) {
    echo "💥 Error fatal: " . $e->getMessage() . "\n";
    exit(1);
}
