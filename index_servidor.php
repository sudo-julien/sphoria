<?php
declare(strict_types=1);

// Front Controller para sphereforum.com
// Este archivo debe estar en la RAIZ del dominio (public_html/)

define('BASE_PATH', __DIR__);
define('PUBLIC_PATH', BASE_PATH);
define('APP_PATH', BASE_PATH . '/app');

// Debug temporal para ver qué está pasando
echo "<!-- DEBUG: Cargando front controller -->\n";
echo "<!-- REQUEST_URI: " . ($_SERVER['REQUEST_URI'] ?? 'N/A') . " -->\n";

try {
    require APP_PATH . '/core/bootstrap.php';
    require APP_PATH . '/core/auth.php';
    require APP_PATH . '/core/helpers.php';
    require APP_PATH . '/core/router.php';

    echo "<!-- DEBUG: Archivos cargados, llamando dispatch() -->\n";
    dispatch();
} catch (Exception $e) {
    echo "<!-- ERROR: " . $e->getMessage() . " -->\n";
    echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Error</title></head><body>';
    echo '<h1>Error del Sistema</h1>';
    echo '<p>Error: ' . htmlspecialchars($e->getMessage()) . '</p>';
    echo '<p>Archivo: ' . htmlspecialchars($e->getFile()) . '</p>';
    echo '<p>Línea: ' . $e->getLine() . '</p>';
    echo '</body></html>';
}