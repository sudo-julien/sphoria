<?php
/**
 * Sphoria – Formulario de Registro de Ejemplo
 * Ejemplo de cómo implementar un formulario de registro con validación
 */

// Incluir verificación de sesión
require_once APP_PATH . '/core/session_check.php';

// Si ya está logueado, redirigir
if (isLoggedIn()) {
    header('Location: ' . app_url('/'));
    exit;
}

// Obtener mensajes de error y datos antiguos
$errors = $_SESSION['register_errors'] ?? [];
$oldData = $_SESSION['old'] ?? [];

// Limpiar mensajes después de mostrarlos
unset($_SESSION['register_errors'], $_SESSION['old']);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear Cuenta - Sphoria</title>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body>
    <div class="min-h-screen bg-gradient-to-br from-purple-900 via-blue-900 to-indigo-900 flex items-center justify-center px-4">
        <div class="max-w-md w-full">
            <!-- Card de registro -->
            <div class="glass-card p-8">
                <!-- Header -->
                <div class="text-center mb-8">
                    <h1 class="text-3xl font-bold text-white mb-2">Crear Cuenta</h1>
                    <p class="text-slate-400">Únete a la comunidad de Sphoria</p>
                </div>
                
                <!-- Mensajes de error -->
                <?php if (!empty($errors)): ?>
                    <div class="mb-6 p-4 bg-red-500/20 border border-red-500/30 rounded-lg">
                        <div class="flex items-center space-x-2 mb-2">
                            <svg class="w-5 h-5 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <span class="text-red-400 font-semibold">Error</span>
                        </div>
                        <ul class="text-red-300 text-sm space-y-1">
                            <?php foreach ($errors as $error): ?>
                                <li>• <?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                
                <!-- Formulario de registro -->
                <form method="POST" action="<?= e(app_url('/register')) ?>" class="space-y-6">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    
                    <!-- Campo de username -->
                    <div>
                        <label for="username" class="block text-sm font-medium text-slate-300 mb-2">
                            Nombre de Usuario
                        </label>
                        <input type="text" 
                               id="username" 
                               name="username" 
                               value="<?= e($oldData['username'] ?? '') ?>"
                               class="w-full px-4 py-3 bg-slate-800 border border-slate-600 rounded-lg text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent"
                               placeholder="Tu nombre de usuario"
                               required>
                        <p class="text-slate-500 text-xs mt-1">Solo letras, números y guiones bajos</p>
                    </div>
                    
                    <!-- Campo de wallet -->
                    <div>
                        <label for="wallet_address" class="block text-sm font-medium text-slate-300 mb-2">
                            Dirección de Wallet
                        </label>
                        <input type="text" 
                               id="wallet_address" 
                               name="wallet_address" 
                               value="<?= e($oldData['wallet_address'] ?? '') ?>"
                               class="w-full px-4 py-3 bg-slate-800 border border-slate-600 rounded-lg text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent"
                               placeholder="0x..."
                               required>
                        <p class="text-slate-500 text-xs mt-1">Tu dirección de wallet de Polygon</p>
                    </div>
                    
                    <!-- Campo de PIN -->
                    <div>
                        <label for="pin" class="block text-sm font-medium text-slate-300 mb-2">
                            PIN
                        </label>
                        <input type="password" 
                               id="pin" 
                               name="pin" 
                               class="w-full px-4 py-3 bg-slate-800 border border-slate-600 rounded-lg text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent"
                               placeholder="Tu PIN de 4-6 dígitos"
                               required>
                        <p class="text-slate-500 text-xs mt-1">Mínimo 4, máximo 6 dígitos</p>
                    </div>
                    
                    <!-- Campo de confirmación de PIN -->
                    <div>
                        <label for="pin_confirmation" class="block text-sm font-medium text-slate-300 mb-2">
                            Confirmar PIN
                        </label>
                        <input type="password" 
                               id="pin_confirmation" 
                               name="pin_confirmation" 
                               class="w-full px-4 py-3 bg-slate-800 border border-slate-600 rounded-lg text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent"
                               placeholder="Confirma tu PIN"
                               required>
                    </div>
                    
                    <!-- Campo de email (opcional) -->
                    <div>
                        <label for="email" class="block text-sm font-medium text-slate-300 mb-2">
                            Email (opcional)
                        </label>
                        <input type="email" 
                               id="email" 
                               name="email" 
                               value="<?= e($oldData['email'] ?? '') ?>"
                               class="w-full px-4 py-3 bg-slate-800 border border-slate-600 rounded-lg text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent"
                               placeholder="tu@email.com">
                        <p class="text-slate-500 text-xs mt-1">Para recuperación de cuenta</p>
                    </div>
                    
                    <!-- Checkbox de términos -->
                    <div class="flex items-start space-x-3">
                        <input type="checkbox" 
                               id="accept_tos" 
                               name="accept_tos" 
                               class="mt-1 w-4 h-4 text-purple-600 bg-slate-800 border-slate-600 rounded focus:ring-purple-500"
                               required>
                        <label for="accept_tos" class="text-sm text-slate-300">
                            Acepto los <a href="#" class="text-purple-400 hover:text-purple-300">términos de servicio</a> 
                            y la <a href="#" class="text-purple-400 hover:text-purple-300">política de privacidad</a>
                        </label>
                    </div>
                    
                    <!-- Botón de submit -->
                    <button type="submit" 
                            class="w-full bg-purple-600 hover:bg-purple-700 text-white font-semibold py-3 px-4 rounded-lg transition-colors duration-200">
                        Crear Cuenta
                    </button>
                </form>
                
                <!-- Enlaces adicionales -->
                <div class="mt-8 text-center">
                    <p class="text-slate-400 mb-4">¿Ya tienes cuenta?</p>
                    <a href="<?= e(app_url('/login')) ?>" 
                       class="text-purple-400 hover:text-purple-300 font-medium">
                        Iniciar sesión
                    </a>
                </div>
            </div>
            
            <!-- Información adicional -->
            <div class="mt-6 text-center">
                <p class="text-slate-500 text-sm">
                    🔒 Tu información está protegida y encriptada
                </p>
            </div>
        </div>
    </div>
</body>
</html>
