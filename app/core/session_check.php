<?php
/**
 * Sphoria - Sistema de Verificación de Sesiones
 * Archivo de verificación de sesión para todas las páginas que requieren autenticación
 */

// Iniciar sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Función para verificar si el usuario está logueado
 */
function isLoggedIn(): bool
{
    return isset($_SESSION['logged_in']) && 
           $_SESSION['logged_in'] === true && 
           isset($_SESSION['user_id']) && 
           !empty($_SESSION['user_id']);
}

/**
 * Función para obtener datos del usuario actual
 */
function getCurrentUser(): ?array
{
    if (!isLoggedIn()) {
        return null;
    }
    
    return [
        'id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'] ?? '',
        'wallet_address' => $_SESSION['wallet_address'] ?? '',
        'email' => $_SESSION['email'] ?? '',
        'membership' => $_SESSION['membership'] ?? 'free',
        'verified' => $_SESSION['verified'] ?? false
    ];
}

/**
 * Función para requerir login (redirige si no está logueado)
 */
function requireLogin(string $redirectTo = '/login'): void
{
    if (!isLoggedIn()) {
        $_SESSION['login_message'] = "Debes iniciar sesión para acceder a esta página";
        $_SESSION['intended_url'] = $_SERVER['REQUEST_URI'] ?? '/';
        header("Location: $redirectTo");
        exit;
    }
}

/**
 * Función para cerrar sesión completamente
 */
function logout(): void
{
    // Destruir todas las variables de sesión
    $_SESSION = array();
    
    // Destruir la cookie de sesión
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Destruir la sesión
    session_destroy();
}

/**
 * Función para verificar si el usuario tiene una membresía específica
 */
function hasMembership(string $membership): bool
{
    $user = getCurrentUser();
    return $user && ($user['membership'] === $membership);
}

/**
 * Función para verificar si el usuario está verificado
 */
function isVerified(): bool
{
    $user = getCurrentUser();
    return $user && ($user['verified'] === true);
}

/**
 * Función para obtener el ID del usuario actual
 */
function getCurrentUserId(): ?string
{
    $user = getCurrentUser();
    return $user ? $user['id'] : null;
}

/**
 * Función para verificar si el usuario es administrador
 */
function isAdmin(): bool
{
    return hasMembership('admin') || hasMembership('platinum');
}

/**
 * Función para verificar si el usuario es moderador
 */
function isModerator(): bool
{
    return hasMembership('moderator') || isAdmin();
}

/**
 * Función para verificar si el usuario puede crear contenido
 */
function canCreateContent(): bool
{
    $user = getCurrentUser();
    return $user && in_array($user['membership'], ['free', 'gold', 'diamond', 'platinum', 'admin']);
}

/**
 * Función para verificar si el usuario puede promocionar contenido
 */
function canPromote(): bool
{
    return hasMembership('gold') || hasMembership('diamond') || hasMembership('platinum') || isAdmin();
}

/**
 * Función para verificar si el usuario puede crear encuestas
 */
function canCreatePolls(): bool
{
    return hasMembership('diamond') || hasMembership('platinum') || isAdmin();
}

/**
 * Función para verificar si el usuario puede apostar
 */
function canBet(): bool
{
    return hasMembership('gold') || hasMembership('diamond') || hasMembership('platinum') || isAdmin();
}

/**
 * Función para verificar si el usuario puede acceder a funciones premium
 */
function hasPremiumAccess(): bool
{
    return hasMembership('diamond') || hasMembership('platinum') || isAdmin();
}

/**
 * Función para verificar si el usuario puede acceder a funciones VIP
 */
function hasVIPAccess(): bool
{
    return hasMembership('platinum') || isAdmin();
}

/**
 * Función para obtener el nivel de acceso del usuario
 */
function getUserAccessLevel(): string
{
    $user = getCurrentUser();
    if (!$user) return 'guest';
    
    $membership = $user['membership'];
    
    switch ($membership) {
        case 'admin':
            return 'admin';
        case 'platinum':
            return 'vip';
        case 'diamond':
            return 'premium';
        case 'gold':
            return 'premium';
        case 'moderator':
            return 'moderator';
        case 'free':
            return 'basic';
        default:
            return 'basic';
    }
}

/**
 * Función para verificar si el usuario puede acceder a una función específica
 */
function canAccess(string $feature): bool
{
    switch ($feature) {
        case 'create_posts':
            return canCreateContent();
        case 'create_polls':
            return canCreatePolls();
        case 'promote_content':
            return canPromote();
        case 'bet':
            return canBet();
        case 'premium_features':
            return hasPremiumAccess();
        case 'vip_features':
            return hasVIPAccess();
        case 'admin_panel':
            return isAdmin();
        case 'moderate':
            return isModerator();
        default:
            return false;
    }
}

/**
 * Función para obtener mensajes de sesión
 */
function getSessionMessage(): ?string
{
    $message = $_SESSION['login_message'] ?? null;
    if ($message) {
        unset($_SESSION['login_message']);
    }
    return $message;
}

/**
 * Función para establecer mensaje de sesión
 */
function setSessionMessage(string $message): void
{
    $_SESSION['login_message'] = $message;
}

/**
 * Función para obtener la URL intended
 */
function getIntendedUrl(): string
{
    return $_SESSION['intended_url'] ?? '/';
}

/**
 * Función para establecer la URL intended
 */
function setIntendedUrl(string $url): void
{
    $_SESSION['intended_url'] = $url;
}

/**
 * Función para limpiar la URL intended
 */
function clearIntendedUrl(): void
{
    unset($_SESSION['intended_url']);
}

// Verificación automática (opcional - descomenta si quieres que sea automática)
// requireLogin();

// Función para verificar si el usuario puede usar MetaMask
function canUseMetaMask(): bool
{
    return isset($_SERVER['HTTP_USER_AGENT']) && 
           (strpos($_SERVER['HTTP_USER_AGENT'], 'Chrome') !== false || 
            strpos($_SERVER['HTTP_USER_AGENT'], 'Firefox') !== false ||
            strpos($_SERVER['HTTP_USER_AGENT'], 'Safari') !== false);
}

// Función para obtener información de la sesión actual
function getSessionInfo(): array
{
    return [
        'is_logged_in' => isLoggedIn(),
        'user' => getCurrentUser(),
        'access_level' => getUserAccessLevel(),
        'can_use_metamask' => canUseMetaMask(),
        'session_id' => session_id(),
        'session_name' => session_name()
    ];
}

// Función para verificar si la sesión es válida
function isSessionValid(): bool
{
    if (!isLoggedIn()) {
        return false;
    }
    
    $user = getCurrentUser();
    if (!$user) {
        return false;
    }
    
    // Verificar que el usuario existe en la base de datos
    try {
        $dbUser = db_row('SELECT id FROM users WHERE id = ?', [$user['id']]);
        return $dbUser !== null;
    } catch (Exception $e) {
        return false;
    }
}

// Función para renovar la sesión
function renewSession(): bool
{
    if (!isLoggedIn()) {
        return false;
    }
    
    try {
        session_regenerate_id(true);
        return true;
    } catch (Exception $e) {
        return false;
    }
}
