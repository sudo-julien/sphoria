<?php
/**
 * Partial: Safe User Initialization
 * 
 * Este partial debe ser incluido al inicio de las vistas principales para 
 * establecer un patrón defensivo uniforme para el acceso al usuario actual.
 * 
 * Variables definidas después de incluir este partial:
 * - $me: array - Usuario actual (siempre array, vacío si no autenticado)
 * - $meId: int - ID del usuario actual (0 si no autenticado)
 * - $isLoggedIn: bool - true si hay usuario autenticado
 */

// Patrón defensivo: asegurar que $me siempre sea un array válido
if (!isset($me)) {
    $me = (array)(current_user() ?? []);
}

// Variables auxiliares comunes
$meId = (int)($me['id'] ?? 0);
$isLoggedIn = $meId > 0;
$meUsername = (string)($me['username'] ?? 'user');
$meAvatar = ($me['avatar'] ?? null) ? 
    asset('uploads/avatars/' . ltrim($me['avatar'], '/')) : 
    asset('img/avatar-default.svg');