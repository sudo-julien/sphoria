<?php
// DEBUG DE SESIONES SPHORIA
require __DIR__ . '/app/core/bootstrap.php';

echo '<html><head><meta charset="UTF-8"><title>Debug Sesión</title></head><body>';
echo '<h1>🔍 Debug de Sesión - Sphoria</h1>';

echo '<h2>📋 Información de Sesión</h2>';
echo '<pre>';
echo 'Session ID: ' . session_id() . "\n";
echo 'Session Status: ' . session_status() . "\n";
echo 'Session Variables: ' . print_r($_SESSION, true) . "\n";
echo '</pre>';

echo '<h2>🔐 Estado de Autenticación</h2>';
echo '<pre>';
echo 'auth_check(): ' . (auth_check() ? 'TRUE' : 'FALSE') . "\n";
echo 'auth_user_id(): ' . (auth_user_id() ?? 'NULL') . "\n";
echo '</pre>';

echo '<h2>👤 Usuario Actual</h2>';
try {
    $user = current_user();
    if ($user) {
        echo '<pre>';
        echo print_r($user, true);
        echo '</pre>';
    } else {
        echo '<p style="color: red;">❌ No hay usuario logueado</p>';
    }
} catch (Exception $e) {
    echo '<p style="color: red;">⚠️ Error al obtener usuario: ' . htmlspecialchars($e->getMessage()) . '</p>';
}

echo '<h2>🗄️ Base de Datos</h2>';
echo '<pre>';
$db = $GLOBALS['app']['db'] ?? null;
echo 'DB Connection: ' . ($db ? 'CONECTADA' : 'NO CONECTADA') . "\n";
if ($db) {
    try {
        $count = db_one('SELECT COUNT(*) FROM users');
        echo 'Total usuarios en DB: ' . $count . "\n";
    } catch (Exception $e) {
        echo 'Error consultando DB: ' . $e->getMessage() . "\n";
    }
}
echo '</pre>';

echo '<h2>⚙️ Acciones de Debug</h2>';
echo '<a href="/login" style="background: #4CAF50; color: white; padding: 10px; text-decoration: none; margin: 5px;">🔐 Ir a Login</a>';
echo '<a href="/logout" style="background: #f44336; color: white; padding: 10px; text-decoration: none; margin: 5px;">🚪 Logout</a>';
echo '<a href="/" style="background: #2196F3; color: white; padding: 10px; text-decoration: none; margin: 5px;">🏠 Ir a Home</a>';

echo '</body></html>';
?>