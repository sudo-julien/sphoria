<?php
/**
 * Archivo de prueba de conexión a base de datos
 * Archivo: /test_db.php
 */

// Error reporting completo
error_reporting(E_ALL);
ini_set('display_errors', '1');

echo '<h1>Test de Conexión a Base de Datos</h1>';

try {
    // Configuración directa
    $host = 'localhost';
    $database = 'u910345901_sphoria';
    $username = 'u910345901_sphoria';
    $password = 'Julia_2008!';
    $charset = 'utf8mb4';
    $port = 3306;

    echo '<h2>Intentando conexión con configuración:</h2>';
    echo '<ul>';
    echo '<li><strong>Host:</strong> ' . htmlspecialchars($host) . '</li>';
    echo '<li><strong>Puerto:</strong> ' . $port . '</li>';
    echo '<li><strong>Base de datos:</strong> ' . htmlspecialchars($database) . '</li>';
    echo '<li><strong>Usuario:</strong> ' . htmlspecialchars($username) . '</li>';
    echo '<li><strong>Contraseña:</strong> ' . (strlen($password) > 0 ? '***' . strlen($password) . ' caracteres***' : 'VACÍA') . '</li>';
    echo '<li><strong>Charset:</strong> ' . htmlspecialchars($charset) . '</li>';
    echo '</ul>';

    // Crear DSN
    $dsn = "mysql:host={$host};port={$port};dbname={$database};charset={$charset}";
    echo '<p><strong>DSN:</strong> ' . htmlspecialchars($dsn) . '</p>';

    // Intentar conexión
    echo '<h2>Creando conexión PDO...</h2>';
    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    echo '<p style="color: green;"><strong>✅ CONEXIÓN EXITOSA!</strong></p>';

    // Probar una consulta simple
    echo '<h2>Probando consulta...</h2>';
    $stmt = $pdo->query('SELECT DATABASE() as current_db, NOW() as current_time, VERSION() as mysql_version');
    $result = $stmt->fetch();

    echo '<ul>';
    echo '<li><strong>Base de datos actual:</strong> ' . htmlspecialchars($result['current_db']) . '</li>';
    echo '<li><strong>Hora actual:</strong> ' . htmlspecialchars($result['current_time']) . '</li>';
    echo '<li><strong>Versión MySQL:</strong> ' . htmlspecialchars($result['mysql_version']) . '</li>';
    echo '</ul>';

    // Verificar si existen las tablas
    echo '<h2>Verificando tablas creadas...</h2>';
    $stmt = $pdo->query('SHOW TABLES');
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (empty($tables)) {
        echo '<p style="color: orange;"><strong>⚠️ No se encontraron tablas en la base de datos.</strong></p>';
        echo '<p>Asegúrate de importar el archivo tablas.sql</p>';
    } else {
        echo '<p style="color: green;"><strong>✅ Se encontraron ' . count($tables) . ' tablas:</strong></p>';
        echo '<ul>';
        foreach ($tables as $table) {
            echo '<li>' . htmlspecialchars($table) . '</li>';
        }
        echo '</ul>';
    }

} catch (PDOException $e) {
    echo '<p style="color: red;"><strong>❌ ERROR DE CONEXIÓN PDO:</strong></p>';
    echo '<ul>';
    echo '<li><strong>Código:</strong> ' . htmlspecialchars($e->getCode()) . '</li>';
    echo '<li><strong>Mensaje:</strong> ' . htmlspecialchars($e->getMessage()) . '</li>';
    echo '<li><strong>Archivo:</strong> ' . htmlspecialchars($e->getFile()) . '</li>';
    echo '<li><strong>Línea:</strong> ' . $e->getLine() . '</li>';
    echo '</ul>';
    
    // Información adicional para debugging
    echo '<h3>Posibles causas:</h3>';
    echo '<ul>';
    echo '<li>Credenciales incorrectas (usuario/contraseña)</li>';
    echo '<li>Base de datos no existe</li>';
    echo '<li>Servidor MySQL no está corriendo</li>';
    echo '<li>Host o puerto incorrectos</li>';
    echo '<li>Permisos de usuario insuficientes</li>';
    echo '</ul>';

} catch (Exception $e) {
    echo '<p style="color: red;"><strong>❌ ERROR GENERAL:</strong></p>';
    echo '<ul>';
    echo '<li><strong>Tipo:</strong> ' . get_class($e) . '</li>';
    echo '<li><strong>Mensaje:</strong> ' . htmlspecialchars($e->getMessage()) . '</li>';
    echo '<li><strong>Archivo:</strong> ' . htmlspecialchars($e->getFile()) . '</li>';
    echo '<li><strong>Línea:</strong> ' . $e->getLine() . '</li>';
    echo '</ul>';
}

echo '<hr>';
echo '<h2>Test usando la configuración de la aplicación</h2>';

try {
    // Cargar la configuración de la aplicación
    require_once __DIR__ . '/app/core/bootstrap.php';
    
    echo '<h3>Configuración desde env.php:</h3>';
    $dbConfig = config('db');
    echo '<pre>';
    $displayConfig = $dbConfig;
    $displayConfig['password'] = '***OCULTA***';
    print_r($displayConfig);
    echo '</pre>';
    
    // Intentar usar las funciones de la aplicación
    if (function_exists('db')) {
        $appDb = db();
        if ($appDb instanceof PDO) {
            echo '<p style="color: green;"><strong>✅ La aplicación tiene conexión activa a la BD!</strong></p>';
            
            // Probar una consulta
            $stmt = $appDb->query('SELECT COUNT(*) as table_count FROM information_schema.tables WHERE table_schema = DATABASE()');
            $result = $stmt->fetch();
            echo '<p>Número de tablas: ' . $result['table_count'] . '</p>';
            
        } else {
            echo '<p style="color: red;"><strong>❌ La aplicación NO tiene conexión activa a la BD</strong></p>';
        }
    } else {
        echo '<p style="color: orange;"><strong>⚠️ Función db() no está disponible</strong></p>';
    }
    
} catch (Exception $e) {
    echo '<p style="color: red;"><strong>❌ ERROR con configuración de la aplicación:</strong></p>';
    echo '<p>' . htmlspecialchars($e->getMessage()) . '</p>';
}

echo '<hr>';
echo '<p><em>Archivo de prueba generado automáticamente</em></p>';
?>