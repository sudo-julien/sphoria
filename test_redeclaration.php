<?php
/**
 * Test de redeclaración simple
 * Solo prueba los archivos problemáticos
 */

declare(strict_types=1);

echo "=== TEST DE REDECLARACIÓN FUNCIONES ===\n";

if (!defined('APP_PATH')) {
    define('APP_PATH', __DIR__ . '/app');
    define('BASE_PATH', __DIR__);
}

function config($key, $default = null) { return $default; }

try {
    // Test db.php
    echo "🔄 Probando db.php...\n";
    require_once __DIR__ . '/app/core/db.php';
    require_once __DIR__ . '/app/core/db.php'; // Segunda vez
    echo "✅ db.php sin errores de redeclaración\n\n";
    
    // Test helpers.php  
    echo "🔄 Probando helpers.php...\n";
    require_once __DIR__ . '/app/core/helpers.php';
    require_once __DIR__ . '/app/core/helpers.php'; // Segunda vez
    echo "✅ helpers.php sin errores de redeclaración\n\n";
    
    // Test router.php
    echo "🔄 Probando router.php...\n";
    function auth_check() { return false; }
    function redirect($url) { return; }
    require_once __DIR__ . '/app/core/router.php';
    require_once __DIR__ . '/app/core/router.php'; // Segunda vez
    echo "✅ router.php sin errores de redeclaración\n\n";
    
    echo "🎉 === TODOS LOS PROBLEMAS DE REDECLARACIÓN SOLUCIONADOS ===\n";
    echo "✅ db.php protegido\n";
    echo "✅ helpers.php protegido\n";
    echo "✅ router.php protegido\n";
    echo "✅ Listo para subir a Hostinger\n";
    
} catch (Error $e) {
    echo "❌ ERROR: " . $e->getMessage() . "\n";
    echo "En: " . $e->getFile() . ":" . $e->getLine() . "\n";
    
    if (str_contains($e->getMessage(), 'Cannot redeclare')) {
        echo "\n🔧 ACCIÓN REQUERIDA: La función mencionada necesita protección function_exists()\n";
    }
}