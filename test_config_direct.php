<?php
/**
 * Test directo de configuración DB
 */

declare(strict_types=1);

if (!defined('APP_PATH')) {
    define('APP_PATH', __DIR__ . '/app');
    define('BASE_PATH', __DIR__);
}

// Cargar configuración directamente
$__env = require __DIR__ . '/app/config/env.php';
$__mail = require __DIR__ . '/app/config/mail.php';  
$__plans = require __DIR__ . '/app/config/plans.php';

$__config = $__env;
$__config['mail'] = $__mail;
$__config['plans'] = $__plans;

// Función config simplificada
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

echo "=== TEST DIRECTO CONFIG DB ===\n";

// Test config('db')
$dbConfig = config('db');
echo "config('db'): ";
var_dump($dbConfig);

// Test config('database')
$dbConfig2 = config('database');
echo "\nconfig('database'): ";
var_dump($dbConfig2);

// Mostrar estructura de configuración
echo "\n=== CLAVES PRINCIPALES ===\n";
foreach (array_keys($__config) as $key) {
    echo "- {$key}\n";
}

if (is_array($dbConfig)) {
    echo "\n✅ config('db') funciona correctamente\n";
    echo "Host: " . $dbConfig['host'] . "\n";
    echo "Database: " . $dbConfig['database'] . "\n";
} else {
    echo "\n❌ config('db') no funciona\n";
}