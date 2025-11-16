<?php
/**
 * Sphoria – Formulario de Login de Ejemplo
 * Ejemplo de cómo implementar un formulario de login con validación
 */

// Incluir verificación de sesión
require_once APP_PATH . '/core/session_check.php';

// Si ya está logueado, redirigir
if (isLoggedIn()) {
    header('Location: ' . app_url('/'));
    exit;
}

// Obtener mensajes de error y datos antiguos
$errors = $_SESSION['login_errors'] ?? [];
$oldData = $_SESSION['old'] ?? [];
$message = getSessionMessage();

// Limpiar mensajes después de mostrarlos
unset($_SESSION['login_errors'], $_SESSION['old']);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión - Sphoria</title>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body>
    <div class="min-h-screen bg-gradient-to-br from-purple-900 via-blue-900 to-indigo-900 flex items-center justify-center px-4">
        <div class="max-w-md w-full">
            <!-- Card de login -->
            <div class="glass-card p-8">
                <!-- Header -->
                <div class="text-center mb-8">
                    <h1 class="text-3xl font-bold text-white mb-2">Iniciar Sesión</h1>
                    <p class="text-slate-400">Accede a tu cuenta de Sphoria</p>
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
                
                <!-- Mensaje informativo -->
                <?php if ($message): ?>
                    <div class="mb-6 p-4 bg-blue-500/20 border border-blue-500/30 rounded-lg">
                        <div class="flex items-center space-x-2">
                            <svg class="w-5 h-5 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <span class="text-blue-300"><?= e($message) ?></span>
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- Formulario de login -->
                <form method="POST" action="<?= e(app_url('/login')) ?>" class="space-y-6">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    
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
                    </div>
                    
                    <!-- Botón de submit -->
                    <button type="submit" 
                            class="w-full bg-purple-600 hover:bg-purple-700 text-white font-semibold py-3 px-4 rounded-lg transition-colors duration-200">
                        Iniciar Sesión
                    </button>
                </form>
                
                <!-- Enlaces adicionales -->
                <div class="mt-8 text-center">
                    <p class="text-slate-400 mb-4">¿No tienes cuenta?</p>
                    <a href="<?= e(app_url('/register')) ?>" 
                       class="text-purple-400 hover:text-purple-300 font-medium">
                        Crear cuenta nueva
                    </a>
                </div>
            </div>
            
            <!-- Información adicional -->
            <div class="mt-6 text-center">
                <p class="text-slate-500 text-sm">
                    🔒 Tu sesión es segura y encriptada
                </p>
            </div>
        </div>
    </div>
</body>
</html>
