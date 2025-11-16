<?php
/**
 * Sphoria – Página Protegida de Ejemplo
 * Ejemplo de cómo implementar una página que requiere autenticación
 */

// Incluir verificación de sesión
require_once APP_PATH . '/core/session_check.php';

// Verificar si está logueado
if (!isLoggedIn()) {
    // Guardar la URL actual para redirigir después del login
    setIntendedUrl($_SERVER['REQUEST_URI'] ?? '/');
    
    // Redirigir al login
    header('Location: ' . app_url('/login'));
    exit;
}

// Obtener datos del usuario
$user = getCurrentUser();
$title = 'Página Protegida';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> - Sphoria</title>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body>
    <div class="min-h-screen bg-gradient-to-br from-purple-900 via-blue-900 to-indigo-900">
        <!-- Header -->
        <header class="bg-slate-900/50 backdrop-blur-sm border-b border-slate-700">
            <div class="max-w-7xl mx-auto px-4 py-4">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-4">
                        <a href="<?= e(app_url('/')) ?>" class="text-2xl font-bold text-white">
                            Sphoria
                        </a>
                    </div>
                    
                    <div class="flex items-center space-x-4">
                        <span class="text-slate-300">
                            Hola, <span class="text-purple-400 font-semibold"><?= e($user['username']) ?></span>
                        </span>
                        <a href="<?= e(app_url('/logout')) ?>" 
                           class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg transition-colors">
                            Cerrar Sesión
                        </a>
                    </div>
                </div>
            </div>
        </header>

        <!-- Contenido principal -->
        <main class="max-w-7xl mx-auto px-4 py-8">
            <div class="glass-card p-8">
                <h1 class="text-3xl font-bold text-white mb-6"><?= e($title) ?></h1>
                
                <!-- Información del usuario -->
                <div class="bg-slate-800/50 rounded-lg p-6 mb-6">
                    <h2 class="text-xl font-semibold text-white mb-4">Información de tu cuenta</h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="text-slate-400 text-sm">Usuario:</label>
                            <p class="text-white font-medium"><?= e($user['username']) ?></p>
                        </div>
                        <div>
                            <label class="text-slate-400 text-sm">ID:</label>
                            <p class="text-white font-medium"><?= e($user['id']) ?></p>
                        </div>
                        <div>
                            <label class="text-slate-400 text-sm">Wallet:</label>
                            <p class="text-white font-medium"><?= e($user['wallet_address'] ?: 'No conectada') ?></p>
                        </div>
                        <div>
                            <label class="text-slate-400 text-sm">Membresía:</label>
                            <p class="text-white font-medium"><?= e($user['membership']) ?></p>
                        </div>
                    </div>
                </div>
                
                <!-- Verificaciones de permisos -->
                <div class="bg-slate-800/50 rounded-lg p-6 mb-6">
                    <h2 class="text-xl font-semibold text-white mb-4">Permisos y Accesos</h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="flex items-center space-x-2">
                            <span class="text-2xl"><?= canCreateContent() ? '✅' : '❌' ?></span>
                            <span class="text-white">Crear contenido</span>
                        </div>
                        <div class="flex items-center space-x-2">
                            <span class="text-2xl"><?= canPromote() ? '✅' : '❌' ?></span>
                            <span class="text-white">Promocionar contenido</span>
                        </div>
                        <div class="flex items-center space-x-2">
                            <span class="text-2xl"><?= canCreatePolls() ? '✅' : '❌' ?></span>
                            <span class="text-white">Crear encuestas</span>
                        </div>
                        <div class="flex items-center space-x-2">
                            <span class="text-2xl"><?= canBet() ? '✅' : '❌' ?></span>
                            <span class="text-white">Apostar</span>
                        </div>
                        <div class="flex items-center space-x-2">
                            <span class="text-2xl"><?= hasPremiumAccess() ? '✅' : '❌' ?></span>
                            <span class="text-white">Acceso premium</span>
                        </div>
                        <div class="flex items-center space-x-2">
                            <span class="text-2xl"><?= hasVIPAccess() ? '✅' : '❌' ?></span>
                            <span class="text-white">Acceso VIP</span>
                        </div>
                    </div>
                </div>
                
                <!-- Nivel de acceso -->
                <div class="bg-slate-800/50 rounded-lg p-6 mb-6">
                    <h2 class="text-xl font-semibold text-white mb-4">Nivel de Acceso</h2>
                    <div class="flex items-center space-x-4">
                        <span class="text-slate-400">Tu nivel actual:</span>
                        <span class="px-4 py-2 bg-purple-600 text-white rounded-lg font-semibold">
                            <?= e(ucfirst(getUserAccessLevel())) ?>
                        </span>
                    </div>
                </div>
                
                <!-- Enlaces de navegación -->
                <div class="flex flex-wrap gap-4">
                    <a href="<?= e(app_url('/dashboard')) ?>" 
                       class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg transition-colors">
                        Mi Dashboard
                    </a>
                    <a href="<?= e(app_url('/communities')) ?>" 
                       class="bg-green-600 hover:bg-green-700 text-white px-6 py-3 rounded-lg transition-colors">
                        Comunidades
                    </a>
                    <a href="<?= e(app_url('/posts/create')) ?>" 
                       class="bg-purple-600 hover:bg-purple-700 text-white px-6 py-3 rounded-lg transition-colors">
                        Crear Post
                    </a>
                    <a href="<?= e(app_url('/polls')) ?>" 
                       class="bg-orange-600 hover:bg-orange-700 text-white px-6 py-3 rounded-lg transition-colors">
                        Encuestas
                    </a>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
