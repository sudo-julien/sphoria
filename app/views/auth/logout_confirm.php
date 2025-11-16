<?php
/**
 * Sphoria – Confirmación de Cierre de Sesión
 * Página de confirmación para cerrar sesión
 */

$user = $user ?? current_user() ?? [];
$title = $title ?? 'Cerrar Sesión';
?>

<div class="min-h-screen bg-gradient-to-br from-purple-900 via-blue-900 to-indigo-900 flex items-center justify-center px-4">
    <div class="max-w-md w-full">
        <!-- Card de confirmación -->
        <div class="glass-card p-8 text-center">
            <!-- Icono -->
            <div class="mb-6">
                <div class="w-16 h-16 mx-auto bg-red-500/20 rounded-full flex items-center justify-center">
                    <svg class="w-8 h-8 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                    </svg>
                </div>
            </div>
            
            <!-- Título -->
            <h1 class="text-2xl font-bold text-white mb-4">¿Cerrar Sesión?</h1>
            
            <!-- Mensaje -->
            <p class="text-slate-300 mb-6">
                Hola <span class="text-purple-400 font-semibold"><?= e($user['username'] ?? 'Usuario') ?></span>, 
                ¿estás seguro de que quieres cerrar tu sesión?
            </p>
            
            <!-- Información adicional -->
            <div class="bg-slate-800/50 rounded-lg p-4 mb-6">
                <p class="text-slate-400 text-sm">
                    <span class="text-yellow-400">⚠️</span> 
                    Tendrás que volver a iniciar sesión para acceder a tu cuenta.
                </p>
            </div>
            
            <!-- Botones de acción -->
            <div class="flex space-x-4">
                <!-- Botón de cancelar -->
                <a href="<?= e(app_url('/')) ?>" 
                   class="flex-1 bg-slate-700 hover:bg-slate-600 text-white px-6 py-3 rounded-lg font-medium transition-colors duration-200">
                    Cancelar
                </a>
                
                <!-- Botón de confirmar -->
                <form method="POST" action="<?= e(app_url('/logout/confirm')) ?>" class="flex-1">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="confirm" value="1">
                    <button type="submit" 
                            class="w-full bg-red-600 hover:bg-red-700 text-white px-6 py-3 rounded-lg font-medium transition-colors duration-200">
                        Cerrar Sesión
                    </button>
                </form>
            </div>
            
            <!-- Enlaces adicionales -->
            <div class="mt-6 pt-6 border-t border-slate-700">
                <div class="flex justify-center space-x-6 text-sm">
                    <a href="<?= e(app_url('/dashboard')) ?>" class="text-blue-400 hover:text-blue-300">
                        Mi Dashboard
                    </a>
                    <a href="<?= e(app_url('/settings')) ?>" class="text-blue-400 hover:text-blue-300">
                        Configuración
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Información de seguridad -->
        <div class="mt-6 text-center">
            <p class="text-slate-500 text-xs">
                🔒 Tu sesión es segura y se cerrará de forma segura
            </p>
        </div>
    </div>
</div>

<!-- Scripts adicionales -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Confirmar antes de enviar el formulario
    const form = document.querySelector('form[action*="logout/confirm"]');
    if (form) {
        form.addEventListener('submit', function(e) {
            if (!confirm('¿Estás seguro de que quieres cerrar tu sesión?')) {
                e.preventDefault();
            }
        });
    }
    
    // Prevenir navegación accidental
    window.addEventListener('beforeunload', function(e) {
        if (document.querySelector('form[action*="logout/confirm"]')) {
            e.preventDefault();
            e.returnValue = '';
        }
    });
});
</script>
