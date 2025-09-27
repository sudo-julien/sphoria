<?php
/**
 * Test rápido del sistema de CSRF (sin DB)
 */

// Cargar solo los archivos de auth sin bootstrap completo
session_start();
require_once 'app/core/auth.php';

echo "=== Test del Sistema CSRF ===\n";

// Test 1: Verificar que las funciones CSRF existan
echo "1. Verificando funciones CSRF...\n";
if (function_exists('csrf_token')) {
    echo "   ✓ csrf_token() existe\n";
} else {
    echo "   ✗ csrf_token() NO existe\n";
}

if (function_exists('csrf_verify')) {
    echo "   ✓ csrf_verify() existe\n";
} else {
    echo "   ✗ csrf_verify() NO existe\n";
}

if (function_exists('csrf_field')) {
    echo "   ✓ csrf_field() existe\n";
} else {
    echo "   ✗ csrf_field() NO existe\n";
}

// Test 2: Generar token CSRF
echo "\n2. Generando token CSRF...\n";
$token = csrf_token();
echo "   Token generado: " . substr($token, 0, 20) . "...\n";

// Test 3: Verificar token
echo "\n3. Verificando token CSRF...\n";
if (csrf_verify($token)) {
    echo "   ✓ Token válido\n";
} else {
    echo "   ✗ Token inválido\n";
}

// Test 4: Verificar token incorrecto
echo "\n4. Verificando token incorrecto...\n";
if (csrf_verify('token_falso')) {
    echo "   ✗ Token falso fue aceptado (ERROR)\n";
} else {
    echo "   ✓ Token falso rechazado correctamente\n";
}

// Test 5: Generar campo CSRF
echo "\n5. Generando campo CSRF para formulario...\n";
$field = csrf_field();
echo "   Campo: " . htmlspecialchars($field) . "\n";

// Test 6: Verificar rutas de auth
echo "\n6. Verificando rutas registradas...\n";
include_once 'app/core/router.php';
include_once 'app/routes/web.php';

echo "   Rutas registradas:\n";
echo "   GET /login: " . (array_key_exists('GET /login', $GLOBALS['ROUTES'] ?? []) ? "✓" : "✗") . "\n";
echo "   POST /login: " . (array_key_exists('POST /login', $GLOBALS['ROUTES'] ?? []) ? "✓" : "✗") . "\n";
echo "   GET /register: " . (array_key_exists('GET /register', $GLOBALS['ROUTES'] ?? []) ? "✓" : "✗") . "\n";
echo "   POST /register: " . (array_key_exists('POST /register', $GLOBALS['ROUTES'] ?? []) ? "✓" : "✗") . "\n";

echo "\n=== Test completado ===\n";