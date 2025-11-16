<?php
// Compatibilidad/alias con convención unificada (_csrf, X-CSRF-Token)
if (!function_exists('csrf_field')) {
    function csrf_field(): string {
        return '<input type="hidden" name="_csrf" value="' . htmlspecialchars((string)csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
    }
}

if (!function_exists('csrf_require_post')) {
    function csrf_require_post(): void {
        $token = $_POST['_csrf']
            ?? $_SERVER['HTTP_X_CSRF_TOKEN']
            ?? $_SERVER['HTTP_X_CSRF']
            ?? '';
        if (!csrf_verify($token)) {
            http_response_code(419);
            exit('Token CSRF inválido');
        }
    }
}