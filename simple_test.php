<?php
/**
 * Archivo de prueba simple
 * Archivo: /simple_test.php
 */

// Error reporting completo
error_reporting(E_ALL);
ini_set('display_errors', '1');

echo '<!DOCTYPE html>';
echo '<html><head><meta charset="UTF-8"><title>Test Simple</title></head><body>';
echo '<h1>🔍 Test Simple - CoinSphere</h1>';

echo '<div style="background: #f0f0f0; padding: 20px; margin: 10px 0; border-radius: 5px;">';
echo '<h2>✅ PHP está funcionando</h2>';
echo '<p><strong>Versión PHP:</strong> ' . phpversion() . '</p>';
echo '<p><strong>Fecha y hora:</strong> ' . date('Y-m-d H:i:s') . '</p>';
echo '<p><strong>Directorio:</strong> ' . __DIR__ . '</p>';
echo '</div>';

// Test de extensiones básicas
echo '<div style="background: #e8f5e8; padding: 20px; margin: 10px 0; border-radius: 5px;">';
echo '<h2>🔌 Extensiones PHP</h2>';
$extensions = ['pdo', 'pdo_mysql', 'json', 'session', 'openssl'];
foreach ($extensions as $ext) {
    $status = extension_loaded($ext) ? '✅' : '❌';
    echo "<p>{$status} <strong>{$ext}:</strong> " . (extension_loaded($ext) ? 'Disponible' : 'No disponible') . '</p>';
}
echo '</div>';

// Test de conexión simple a MySQL
echo '<div style="background: #e8f0ff; padding: 20px; margin: 10px 0; border-radius: 5px;">';
echo '<h2>🗄️ Test de Base de Datos</h2>';

try {
    $pdo = new PDO(
        'mysql:host=localhost;dbname=u910345901_sphoria;charset=utf8mb4',
        'u910345901_sphoria',
        'Julia_2008!',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    
    echo '<p>✅ <strong>Conexión exitosa a la base de datos</strong></p>';
    
    $stmt = $pdo->query('SELECT DATABASE() as db, NOW() as time');
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo '<p><strong>Base de datos:</strong> ' . htmlspecialchars($result['db']) . '</p>';
    echo '<p><strong>Hora del servidor:</strong> ' . htmlspecialchars($result['time']) . '</p>';
    
    // Contar tablas
    $stmt = $pdo->query('SHOW TABLES');
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo '<p><strong>Número de tablas:</strong> ' . count($tables) . '</p>';
    
    if (count($tables) > 0) {
        echo '<p><strong>Primeras tablas:</strong> ' . implode(', ', array_slice($tables, 0, 5)) . '</p>';
    }
    
} catch (PDOException $e) {
    echo '<p>❌ <strong>Error de conexión:</strong> ' . htmlspecialchars($e->getMessage()) . '</p>';
    echo '<p><strong>Código:</strong> ' . $e->getCode() . '</p>';
}
echo '</div>';

// Test de archivos de la aplicación
echo '<div style="background: #fff8e8; padding: 20px; margin: 10px 0; border-radius: 5px;">';
echo '<h2>📁 Archivos de la Aplicación</h2>';
$files = [
    'app/config/env.php',
    'app/core/bootstrap.php',
    'app/core/db.php',
    'public/index.php',
    'tablas.sql'
];

foreach ($files as $file) {
    $exists = file_exists(__DIR__ . '/' . $file);
    $status = $exists ? '✅' : '❌';
    echo "<p>{$status} <strong>{$file}</strong>";
    if ($exists) {
        echo ' (' . number_format(filesize(__DIR__ . '/' . $file)) . ' bytes)';
    }
    echo '</p>';
}
echo '</div>';

echo '<div style="background: #f8f8f8; padding: 20px; margin: 10px 0; border-radius: 5px;">';
echo '<h2>🔗 Enlaces de Prueba</h2>';
echo '<ul>';
echo '<li><a href="/info.php">📊 Información completa de PHP</a></li>';
echo '<li><a href="/test_db.php">🗄️ Test detallado de base de datos</a></li>';
echo '<li><a href="/public/index.php">🏠 Página principal de la aplicación</a></li>';
echo '<li><a href="/public/">🌐 Directorio público</a></li>';
echo '</ul>';
echo '</div>';

echo '</body></html>';
?>