<?php
/**
 * Archivo de información de PHP
 * Archivo: /info.php
 */

// Error reporting completo
error_reporting(E_ALL);
ini_set('display_errors', '1');

echo '<h1>Información del Sistema</h1>';

echo '<h2>Información básica</h2>';
echo '<ul>';
echo '<li><strong>Versión PHP:</strong> ' . phpversion() . '</li>';
echo '<li><strong>SAPI:</strong> ' . php_sapi_name() . '</li>';
echo '<li><strong>Sistema Operativo:</strong> ' . PHP_OS . '</li>';
echo '<li><strong>Directorio actual:</strong> ' . __DIR__ . '</li>';
echo '<li><strong>Hora actual:</strong> ' . date('Y-m-d H:i:s') . '</li>';
echo '</ul>';

echo '<h2>Extensiones importantes</h2>';
echo '<ul>';
echo '<li><strong>PDO:</strong> ' . (extension_loaded('pdo') ? '✅ Disponible' : '❌ No disponible') . '</li>';
echo '<li><strong>PDO MySQL:</strong> ' . (extension_loaded('pdo_mysql') ? '✅ Disponible' : '❌ No disponible') . '</li>';
echo '<li><strong>MySQLi:</strong> ' . (extension_loaded('mysqli') ? '✅ Disponible' : '❌ No disponible') . '</li>';
echo '<li><strong>JSON:</strong> ' . (extension_loaded('json') ? '✅ Disponible' : '❌ No disponible') . '</li>';
echo '<li><strong>Session:</strong> ' . (extension_loaded('session') ? '✅ Disponible' : '❌ No disponible') . '</li>';
echo '<li><strong>OpenSSL:</strong> ' . (extension_loaded('openssl') ? '✅ Disponible' : '❌ No disponible') . '</li>';
echo '</ul>';

echo '<h2>Configuración importante</h2>';
echo '<ul>';
echo '<li><strong>error_reporting:</strong> ' . error_reporting() . '</li>';
echo '<li><strong>display_errors:</strong> ' . ini_get('display_errors') . '</li>';
echo '<li><strong>max_execution_time:</strong> ' . ini_get('max_execution_time') . ' segundos</li>';
echo '<li><strong>memory_limit:</strong> ' . ini_get('memory_limit') . '</li>';
echo '<li><strong>upload_max_filesize:</strong> ' . ini_get('upload_max_filesize') . '</li>';
echo '</ul>';

echo '<h2>Variables del servidor ($_SERVER)</h2>';
echo '<ul>';
if (isset($_SERVER['REQUEST_METHOD'])) echo '<li><strong>REQUEST_METHOD:</strong> ' . htmlspecialchars($_SERVER['REQUEST_METHOD']) . '</li>';
if (isset($_SERVER['REQUEST_URI'])) echo '<li><strong>REQUEST_URI:</strong> ' . htmlspecialchars($_SERVER['REQUEST_URI']) . '</li>';
if (isset($_SERVER['SERVER_NAME'])) echo '<li><strong>SERVER_NAME:</strong> ' . htmlspecialchars($_SERVER['SERVER_NAME']) . '</li>';
if (isset($_SERVER['SERVER_PORT'])) echo '<li><strong>SERVER_PORT:</strong> ' . htmlspecialchars($_SERVER['SERVER_PORT']) . '</li>';
if (isset($_SERVER['DOCUMENT_ROOT'])) echo '<li><strong>DOCUMENT_ROOT:</strong> ' . htmlspecialchars($_SERVER['DOCUMENT_ROOT']) . '</li>';
if (isset($_SERVER['HTTP_HOST'])) echo '<li><strong>HTTP_HOST:</strong> ' . htmlspecialchars($_SERVER['HTTP_HOST']) . '</li>';
echo '</ul>';

echo '<h2>Test de archivos de la aplicación</h2>';
$files_to_check = [
    'app/config/env.php',
    'app/core/bootstrap.php', 
    'app/core/db.php',
    'app/core/helpers.php',
    'app/core/router.php',
    'public/index.php',
    'test_db.php',
    'tablas.sql'
];

echo '<ul>';
foreach ($files_to_check as $file) {
    $path = __DIR__ . '/' . $file;
    if (file_exists($path)) {
        echo '<li><strong>' . $file . ':</strong> ✅ Existe (' . number_format(filesize($path)) . ' bytes)</li>';
    } else {
        echo '<li><strong>' . $file . ':</strong> ❌ No existe</li>';
    }
}
echo '</ul>';

echo '<h2>Test de carga de archivos</h2>';
try {
    echo '<p>Intentando cargar bootstrap...</p>';
    require_once __DIR__ . '/app/core/bootstrap.php';
    echo '<p>✅ Bootstrap cargado correctamente</p>';
    
    if (function_exists('config')) {
        echo '<p>✅ Función config() disponible</p>';
        $appName = config('app.name');
        echo '<p><strong>Nombre de la app:</strong> ' . htmlspecialchars($appName) . '</p>';
    } else {
        echo '<p>❌ Función config() no disponible</p>';
    }
    
} catch (Exception $e) {
    echo '<p style="color: red;">❌ Error cargando bootstrap: ' . htmlspecialchars($e->getMessage()) . '</p>';
    echo '<p><strong>Archivo:</strong> ' . htmlspecialchars($e->getFile()) . '</p>';
    echo '<p><strong>Línea:</strong> ' . $e->getLine() . '</p>';
}

echo '<hr>';
echo '<p><em>Archivo de información generado automáticamente</em></p>';
?>