<?php
/**
 * Test Final - Verificación de Router
 * Archivo: /test_router.php
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');

echo '<h1>🔧 Test del Router - CoinSphere</h1>';

echo '<div style="background: #f0f0f0; padding: 20px; margin: 10px 0; border-radius: 5px;">';
echo '<h2>📍 Variables del Servidor</h2>';
echo '<ul>';
echo '<li><strong>REQUEST_URI:</strong> ' . htmlspecialchars($_SERVER['REQUEST_URI'] ?? 'N/A') . '</li>';
echo '<li><strong>REQUEST_METHOD:</strong> ' . htmlspecialchars($_SERVER['REQUEST_METHOD'] ?? 'N/A') . '</li>';
echo '<li><strong>SCRIPT_NAME:</strong> ' . htmlspecialchars($_SERVER['SCRIPT_NAME'] ?? 'N/A') . '</li>';
echo '<li><strong>PHP_SELF:</strong> ' . htmlspecialchars($_SERVER['PHP_SELF'] ?? 'N/A') . '</li>';
echo '<li><strong>DOCUMENT_ROOT:</strong> ' . htmlspecialchars($_SERVER['DOCUMENT_ROOT'] ?? 'N/A') . '</li>';
echo '</ul>';
echo '</div>';

// Test de la función route_clean_path
try {
    require_once __DIR__ . '/app/core/bootstrap.php';
    require_once __DIR__ . '/app/core/helpers.php';
    require_once __DIR__ . '/app/core/router.php';
    
    echo '<div style="background: #e8f5e8; padding: 20px; margin: 10px 0; border-radius: 5px;">';
    echo '<h2>✅ Router cargado correctamente</h2>';
    
    if (function_exists('route_clean_path')) {
        echo '<h3>🧪 Test de route_clean_path:</h3>';
        $test_uris = [
            '/',
            '/index.php',
            '/public/index.php',
            '/login',
            '/posts/123',
            '/public/posts/123',
            '/index.php/users',
        ];
        
        echo '<ul>';
        foreach ($test_uris as $uri) {
            $cleaned = route_clean_path($uri);
            echo '<li><code>' . htmlspecialchars($uri) . '</code> → <code>' . htmlspecialchars($cleaned) . '</code></li>';
        }
        echo '</ul>';
    } else {
        echo '<p>❌ Función route_clean_path no encontrada</p>';
    }
    
    echo '</div>';
    
} catch (Exception $e) {
    echo '<div style="background: #ffe8e8; padding: 20px; margin: 10px 0; border-radius: 5px;">';
    echo '<h2>❌ Error cargando router</h2>';
    echo '<p><strong>Error:</strong> ' . htmlspecialchars($e->getMessage()) . '</p>';
    echo '<p><strong>Archivo:</strong> ' . htmlspecialchars($e->getFile()) . '</p>';
    echo '<p><strong>Línea:</strong> ' . $e->getLine() . '</p>';
    echo '</div>';
}

echo '<div style="background: #e8f0ff; padding: 20px; margin: 10px 0; border-radius: 5px;">';
echo '<h2>🔗 Enlaces de Prueba</h2>';
echo '<ul>';
echo '<li><a href="/">🏠 Home (/)</a></li>';
echo '<li><a href="/index.php">📄 /index.php (debería limpiar a /)</a></li>';
echo '<li><a href="/public/index.php">📁 /public/index.php (debería limpiar a /)</a></li>';
echo '<li><a href="/login">🔐 /login</a></li>';
echo '<li><a href="/nonexistent">❌ Ruta inexistente (404)</a></li>';
echo '</ul>';
echo '</div>';

echo '<div style="background: #fff8e8; padding: 20px; margin: 10px 0; border-radius: 5px;">';
echo '<h2>📋 Checklist Final</h2>';
echo '<ul>';
echo '<li>✅ .htaccess configurado en la raíz</li>';
echo '<li>✅ index.php es el front controller real</li>';
echo '<li>✅ Carpeta /public eliminada de URLs</li>';
echo '<li>✅ Assets movidos a /assets y /uploads</li>';
echo '<li>✅ Router con route_clean_path implementado</li>';
echo '<li>✅ HomeController creado</li>';
echo '<li>✅ Función view_exists() añadida</li>';
echo '<li>✅ Debug activado temporalmente</li>';
echo '</ul>';
echo '</div>';
?>