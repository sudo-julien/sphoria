<?php
declare(strict_types=1);

namespace App\Controllers;

/**
 * Sphoria - Controlador de Cierre de Sesión
 * Maneja el cierre de sesión de forma segura
 */
class LogoutController
{
    /**
     * GET /logout
     * Cierra la sesión del usuario
     */
    public function logout()
    {
        // Verificar si hay sesión activa
        if (auth_check()) {
            // Cerrar sesión usando la función del core
            logout_user();
            
            // Limpiar mensajes flash
            unset($_SESSION['old']);
            
            // Limpiar URL intended
            unset($_SESSION['intended_url']);
            
            // Mensaje de confirmación
            flash('success', 'Sesión cerrada correctamente.');
        } else {
            // Si no hay sesión, mostrar mensaje informativo
            flash('info', 'No hay sesión activa.');
        }
        
        // Redirigir al login
        redirect('/login');
    }
    
    /**
     * POST /logout
     * Cierra la sesión del usuario (con verificación CSRF)
     */
    public function logoutPost()
    {
        // Verificar CSRF para POST
        csrf_require_post();
        
        // Cerrar sesión
        $this->logout();
    }
    
    /**
     * GET /logout/confirm
     * Muestra página de confirmación de cierre de sesión
     */
    public function confirm()
    {
        if (!auth_check()) {
            flash('info', 'No hay sesión activa.');
            redirect('/login');
        }
        
        return view('auth/logout_confirm', [
            'title' => 'Cerrar Sesión',
            'user' => current_user()
        ]);
    }
    
    /**
     * POST /logout/confirm
     * Procesa la confirmación de cierre de sesión
     */
    public function confirmPost()
    {
        csrf_require_post();
        
        if (!auth_check()) {
            flash('info', 'No hay sesión activa.');
            redirect('/login');
        }
        
        // Verificar que el usuario confirme el cierre
        $confirm = $_POST['confirm'] ?? false;
        
        if ($confirm) {
            $this->logout();
        } else {
            flash('error', 'Debes confirmar el cierre de sesión.');
            redirect('/logout/confirm');
        }
    }
    
    /**
     * GET /logout/all
     * Cierra todas las sesiones del usuario
     */
    public function logoutAll()
    {
        if (!auth_check()) {
            flash('info', 'No hay sesión activa.');
            redirect('/login');
        }
        
        // Cerrar sesión actual
        logout_user();
        
        // Limpiar todas las variables de sesión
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
        
        flash('success', 'Todas las sesiones han sido cerradas.');
        redirect('/login');
    }
    
    /**
     * GET /logout/force
     * Fuerza el cierre de sesión (para administradores)
     */
    public function forceLogout()
    {
        if (!auth_check()) {
            flash('info', 'No hay sesión activa.');
            redirect('/login');
        }
        
        // Verificar si es administrador
        if (!isAdmin()) {
            flash('error', 'No tienes permisos para esta acción.');
            redirect('/');
        }
        
        // Cerrar sesión forzada
        $this->logout();
    }
}
