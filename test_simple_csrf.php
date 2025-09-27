<?php
/**
 * Test simple CSRF
 */

// Solo cargar las funciones CSRF específicas
if (!function_exists('csrf_token')) {
    function csrf_token(): string {
        if (!isset($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf_token'];
    }
}

if (!function_exists('csrf_verify')) {
    function csrf_verify(?string $token): bool {
        if (!$token) return false;
        return isset($_SESSION['_csrf_token']) && hash_equals($_SESSION['_csrf_token'], $token);
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string {
        $t = htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8');
        return '<input type="hidden" name="_csrf" value="' . $t . '">';
    }
}

session_start();

echo "=== Test Simple CSRF ===\n";

// Generar token
$token = csrf_token();
echo "Token generado: " . substr($token, 0, 16) . "...\n";

// Verificar token correcto
if (csrf_verify($token)) {
    echo "✓ Token válido verificado correctamente\n";
} else {
    echo "✗ ERROR: Token válido rechazado\n";
}

// Verificar token incorrecto
if (!csrf_verify('invalid_token')) {
    echo "✓ Token inválido rechazado correctamente\n";
} else {
    echo "✗ ERROR: Token inválido aceptado\n";
}

// Generar campo para formulario
$field = csrf_field();
echo "Campo CSRF: " . $field . "\n";

echo "=== Test completado exitosamente ===\n";