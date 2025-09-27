<?php
/**
 * Diagnóstico de Servidor - sphereforum.com
 * Subir este archivo al servidor para ver qué está pasando
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');

echo '<!DOCTYPE html>';
echo '<html><head><meta charset="UTF-8"><title>Diagnóstico - sphereforum.com</title>';
echo '<style>body{font-family:monospace;background:#0B0E11;color:#E5E7EB;margin:20px;}';
echo '.box{background:rgba(255,255,255,0.05);padding:20px;margin:10px 0;border-radius:8px;}';
echo '.error{background:#dc2626;}.success{background:#059669;}.warning{background:#d97706;}';
echo '</style></head><body>';

echo '<h1>🔍 Diagnóstico del Servidor - sphereforum.com</h1>';

// 1. Variables del servidor
echo '<div class="box">';
echo '<h2>📍 Variables del Servidor</h2>';
echo '<ul>';
echo '<li><strong>REQUEST_URI:</strong> ' . htmlspecialchars($_SERVER['REQUEST_URI'] ?? 'N/A') . '</li>';
echo '<li><strong>REQUEST_METHOD:</strong> ' . htmlspecialchars($_SERVER['REQUEST_METHOD'] ?? 'N/A') . '</li>';
echo '<li><strong>SCRIPT_NAME:</strong> ' . htmlspecialchars($_SERVER['SCRIPT_NAME'] ?? 'N/A') . '</li>';
echo '<li><strong>PHP_SELF:</strong> ' . htmlspecialchars($_SERVER['PHP_SELF'] ?? 'N/A') . '</li>';
echo '<li><strong>DOCUMENT_ROOT:</strong> ' . htmlspecialchars($_SERVER['DOCUMENT_ROOT'] ?? 'N/A') . '</li>';
echo '<li><strong>SERVER_NAME:</strong> ' . htmlspecialchars($_SERVER['SERVER_NAME'] ?? 'N/A') . '</li>';
echo '<li><strong>HTTPS:</strong> ' . (isset($_SERVER['HTTPS']) ? 'ON' : 'OFF') . '</li>';
echo '</ul>';
echo '</div>';

// 2. Archivos en el directorio actual
echo '<div class="box">';
echo '<h2>📁 Archivos en el Directorio Actual (' . __DIR__ . ')</h2>';
$files = scandir(__DIR__);
echo '<ul>';
foreach ($files as $file) {
    if ($file === '.' || $file === '..') continue;
    $path = __DIR__ . '/' . $file;
    $type = is_dir($path) ? '📁 DIR' : '📄 FILE';
    $size = is_file($path) ? ' (' . number_format(filesize($path)) . ' bytes)' : '';
    echo '<li>' . $type . ' <strong>' . htmlspecialchars($file) . '</strong>' . $size . '</li>';
}
echo '</ul>';
echo '</div>';

// 3. Verificar estructura esperada
echo '<div class="box">';
echo '<h2>🔧 Verificación de Estructura</h2>';
$expected_files = [
    '.htaccess' => 'Configuración de Apache',
    'index.php' => 'Front controller principal', 
    'app/core/bootstrap.php' => 'Bootstrap de la aplicación',
    'app/core/router.php' => 'Router principal',
    'app/config/env.php' => 'Configuración de entorno',
    'public/index.php' => 'Archivo anterior (debería eliminarse)',
];

echo '<ul>';
foreach ($expected_files as $file => $desc) {
    $exists = file_exists(__DIR__ . '/' . $file);
    $status = $exists ? '✅' : '❌';
    $class = $exists ? 'success' : 'error';
    echo '<li><span class="' . $class . '">' . $status . '</span> <strong>' . $file . '</strong> - ' . $desc . '</li>';
}
echo '</ul>';
echo '</div>';

// 4. Contenido del .htaccess si existe
echo '<div class="box">';
echo '<h2>⚙️ Contenido del .htaccess</h2>';
$htaccess_path = __DIR__ . '/.htaccess';
if (file_exists($htaccess_path)) {
    echo '<pre style="background:#111;padding:10px;border-radius:4px;overflow:auto;">';
    echo htmlspecialchars(file_get_contents($htaccess_path));
    echo '</pre>';
} else {
    echo '<p class="error">❌ Archivo .htaccess NO encontrado</p>';
}
echo '</div>';

// 5. Contenido del index.php si existe
echo '<div class="box">';
echo '<h2>🚀 Contenido del index.php principal</h2>';
$index_path = __DIR__ . '/index.php';
if (file_exists($index_path)) {
    echo '<pre style="background:#111;padding:10px;border-radius:4px;overflow:auto;">';
    echo htmlspecialchars(file_get_contents($index_path));
    echo '</pre>';
} else {
    echo '<p class="error">❌ Archivo index.php NO encontrado</p>';
}
echo '</div>';

// 6. Test de función route_clean_path si existe
echo '<div class="box">';
echo '<h2>🧪 Test de route_clean_path()</h2>';
try {
    // Intentar cargar el router
    if (file_exists(__DIR__ . '/app/core/bootstrap.php')) {
        require_once __DIR__ . '/app/core/bootstrap.php';
    }
    if (file_exists(__DIR__ . '/app/core/router.php')) {
        require_once __DIR__ . '/app/core/router.php';
    }
    
    if (function_exists('route_clean_path')) {
        echo '<p class="success">✅ Función route_clean_path() disponible</p>';
        
        $test_uris = [
            '/public/index.php',
            '/index.php', 
            '/',
            '/login',
            '/public/login'
        ];
        
        echo '<ul>';
        foreach ($test_uris as $uri) {
            $cleaned = route_clean_path($uri);
            echo '<li><code>' . htmlspecialchars($uri) . '</code> → <code>' . htmlspecialchars($cleaned) . '</code></li>';
        }
        echo '</ul>';
    } else {
        echo '<p class="error">❌ Función route_clean_path() NO disponible</p>';
    }
} catch (Exception $e) {
    echo '<p class="error">❌ Error: ' . htmlspecialchars($e->getMessage()) . '</p>';
}
echo '</div>';

// 7. Información de PHP
echo '<div class="box">';
echo '<h2>🐘 Información de PHP</h2>';
echo '<ul>';
echo '<li><strong>Versión PHP:</strong> ' . phpversion() . '</li>';
echo '<li><strong>mod_rewrite:</strong> ' . (function_exists('apache_get_modules') && in_array('mod_rewrite', apache_get_modules()) ? '✅ Disponible' : '❓ Desconocido') . '</li>';
echo '<li><strong>Error reporting:</strong> ' . error_reporting() . '</li>';
echo '<li><strong>Display errors:</strong> ' . ini_get('display_errors') . '</li>';
echo '</ul>';
echo '</div>';

echo '<div class="box warning">';
echo '<h2>📝 Instrucciones de Corrección</h2>';
echo '<ol>';
echo '<li>Si falta .htaccess, crear el archivo con el contenido correcto</li>';
echo '<li>Si falta index.php, crear el front controller</li>';
echo '<li>Si existe public/index.php, eliminarlo o renombrarlo</li>';
echo '<li>Verificar que app/core/router.php tenga route_clean_path() actualizada</li>';
echo '<li>Reiniciar PHP desde el panel de Hostinger</li>';
echo '</ol>';
echo '</div>';

echo '</body></html>';
?>