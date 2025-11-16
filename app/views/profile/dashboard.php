<?php
/**
 * Sphoria - Profile Dashboard
 * Vista del dashboard del perfil del usuario con manejo seguro de sesiones
 */

// Aplicar patrón defensivo para evitar errores fatales
$me = safe_current_user();
$meId = safe_user_id();
$isLoggedIn = $meId > 0;

// Verificar que el usuario está autenticado para acceder al dashboard
if (!$isLoggedIn) {
    header('Location: ' . app_url('/login'));
    exit;
}

// Variables del dashboard (deberían venir del controlador)
$stats = $stats ?? [
    'posts' => 0,
    'comments' => 0,
    'likes_received' => 0,
    'followers' => 0
];

$recent_posts = $recent_posts ?? [];
$recent_comments = $recent_comments ?? [];
$title = 'Mi Dashboard';
?>

<div class="max-w-7xl mx-auto px-4 py-8">
    <header class="mb-8">
        <div class="flex items-center gap-4 mb-6">
            <img src="<?= e(($me['avatar'] ?? null) ? asset('uploads/avatars/' . ltrim($me['avatar'], '/')) : asset('img/avatar-default.svg')) ?>" 
                 alt="Mi Avatar" 
                 class="w-20 h-20 rounded-full object-cover border-4 border-purple-500/30">
            <div>
                <h1 class="text-3xl font-bold text-white">¡Hola, @<?= e($me['username'] ?? 'user') ?>!</h1>
                <p class="text-slate-400">Bienvenido a tu dashboard personal</p>
                <div class="flex items-center gap-4 mt-2">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-purple-100 text-purple-800">
                        <?= e($me['membership'] ?? 'Free') ?> Member
                    </span>
                    <?php if ($me['creator'] ?? false): ?>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                        Creator
                    </span>
                    <?php endif; ?>
                    <?php if ($me['verified'] ?? false): ?>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                        ✓ Verificado
                    </span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="flex flex-wrap gap-3">
            <a href="<?= e(app_url('/posts/create')) ?>" 
               class="inline-flex items-center px-4 py-2 bg-gradient-to-r from-purple-600 to-blue-500 text-white font-semibold rounded-lg hover:from-purple-700 hover:to-blue-600 transition-all">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
                Crear Post
            </a>
            <a href="<?= e(app_url('/profile/' . urlencode($me['username'] ?? 'user') . '/edit')) ?>" 
               class="inline-flex items-center px-4 py-2 bg-slate-700 text-slate-300 font-semibold rounded-lg hover:bg-slate-600 hover:text-white transition-all">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                </svg>
                Editar Perfil
            </a>
            <a href="<?= e(app_url('/profile/' . urlencode($me['username'] ?? 'user'))) ?>" 
               class="inline-flex items-center px-4 py-2 bg-slate-700 text-slate-300 font-semibold rounded-lg hover:bg-slate-600 hover:text-white transition-all">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                </svg>
                Ver Mi Perfil Público
            </a>
        </div>
    </header>

    <!-- Estadísticas -->
    <section class="mb-8">
        <h2 class="text-xl font-bold text-white mb-4">Estadísticas</h2>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="glass-card p-6 text-center">
                <div class="text-2xl font-bold text-purple-400"><?= num_shorten((int)$stats['posts']) ?></div>
                <div class="text-sm text-slate-400">Posts</div>
            </div>
            <div class="glass-card p-6 text-center">
                <div class="text-2xl font-bold text-blue-400"><?= num_shorten((int)$stats['comments']) ?></div>
                <div class="text-sm text-slate-400">Comentarios</div>
            </div>
            <div class="glass-card p-6 text-center">
                <div class="text-2xl font-bold text-pink-400"><?= num_shorten((int)$stats['likes_received']) ?></div>
                <div class="text-sm text-slate-400">Likes recibidos</div>
            </div>
            <div class="glass-card p-6 text-center">
                <div class="text-2xl font-bold text-green-400"><?= num_shorten((int)$stats['followers']) ?></div>
                <div class="text-sm text-slate-400">Seguidores</div>
            </div>
        </div>
    </section>

    <div class="grid lg:grid-cols-2 gap-8">
        <!-- Posts Recientes -->
        <section>
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-xl font-bold text-white">Mis Posts Recientes</h2>
                <a href="<?= e(app_url('/profile/' . urlencode($me['username'] ?? 'user') . '/posts')) ?>" 
                   class="text-blue-400 hover:text-blue-300 text-sm font-medium">Ver todos</a>
            </div>
            
            <?php if (empty($recent_posts)): ?>
            <div class="glass-card p-8 text-center">
                <div class="mb-4">
                    <img src="<?= e(asset('img/Orbit/Creator-orbit.svg')) ?>" 
                         alt="Sin posts" 
                         class="w-16 h-16 mx-auto opacity-50">
                </div>
                <p class="text-slate-400 mb-4">Aún no has creado ningún post</p>
                <a href="<?= e(app_url('/posts/create')) ?>" 
                   class="inline-flex items-center px-4 py-2 bg-purple-600 text-white font-semibold rounded-lg hover:bg-purple-700 transition-colors">
                    Crear mi primer post
                </a>
            </div>
            <?php else: ?>
            <div class="space-y-4">
                <?php foreach (array_slice($recent_posts, 0, 3) as $post): 
                    $post = (array)$post;
                    $postId = (int)($post['id'] ?? 0);
                ?>
                <div class="glass-card p-4 hover:bg-slate-800/50 transition-colors">
                    <div class="flex justify-between items-start">
                        <div class="flex-1">
                            <h3 class="font-semibold text-white mb-1">
                                <a href="<?= e(app_url('/posts/' . $postId)) ?>" 
                                   class="hover:text-blue-400 transition-colors">
                                    <?= e($post['title'] ?? 'Sin título') ?>
                                </a>
                            </h3>
                            <p class="text-slate-400 text-sm mb-2">
                                <?= str_limit(strip_tags($post['body'] ?? ''), 100) ?>
                            </p>
                            <div class="flex items-center gap-4 text-xs text-slate-500">
                                <span><?= e(time_ago($post['created_at'] ?? 'now')) ?></span>
                                <span>👍 <?= (int)($post['likes'] ?? 0) ?></span>
                                <span>💬 <?= (int)($post['comments'] ?? 0) ?></span>
                            </div>
                        </div>
                        <div class="flex gap-2 ml-4">
                            <a href="<?= e(app_url('/posts/' . $postId . '/edit')) ?>" 
                               class="text-slate-400 hover:text-blue-400 transition-colors" 
                               title="Editar">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                </svg>
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </section>

        <!-- Comentarios Recientes -->
        <section>
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-xl font-bold text-white">Comentarios Recientes</h2>
                <a href="<?= e(app_url('/profile/' . urlencode($me['username'] ?? 'user') . '/comments')) ?>" 
                   class="text-blue-400 hover:text-blue-300 text-sm font-medium">Ver todos</a>
            </div>
            
            <?php if (empty($recent_comments)): ?>
            <div class="glass-card p-8 text-center">
                <div class="mb-4">
                    <img src="<?= e(asset('img/Orbit/Votacion-Orbit.svg')) ?>" 
                         alt="Sin comentarios" 
                         class="w-16 h-16 mx-auto opacity-50">
                </div>
                <p class="text-slate-400">Aún no has hecho comentarios</p>
            </div>
            <?php else: ?>
            <div class="space-y-4">
                <?php foreach (array_slice($recent_comments, 0, 5) as $comment): 
                    $comment = (array)$comment;
                    $post = (array)($comment['post'] ?? []);
                ?>
                <div class="glass-card p-4">
                    <p class="text-slate-300 mb-2"><?= str_limit(strip_tags($comment['body'] ?? ''), 120) ?></p>
                    <div class="text-xs text-slate-500">
                        En: <a href="<?= e(app_url('/posts/' . ((int)($post['id'] ?? 0)))) ?>" 
                               class="text-blue-400 hover:text-blue-300">
                            <?= e($post['title'] ?? 'Post sin título') ?>
                        </a>
                        • <?= e(time_ago($comment['created_at'] ?? 'now')) ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </section>
    </div>

    <!-- Acciones Rápidas -->
    <section class="mt-8">
        <h2 class="text-xl font-bold text-white mb-4">Acciones Rápidas</h2>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <a href="<?= e(app_url('/communities')) ?>" 
               class="glass-card p-6 text-center hover:bg-slate-800/50 transition-colors group">
                <div class="text-purple-400 mb-2 group-hover:scale-110 transition-transform">
                    <svg class="w-8 h-8 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                    </svg>
                </div>
                <div class="text-sm font-medium text-white">Comunidades</div>
            </a>
            
            <a href="<?= e(app_url('/polls')) ?>" 
               class="glass-card p-6 text-center hover:bg-slate-800/50 transition-colors group">
                <div class="text-blue-400 mb-2 group-hover:scale-110 transition-transform">
                    <svg class="w-8 h-8 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                    </svg>
                </div>
                <div class="text-sm font-medium text-white">Encuestas</div>
            </a>
            
            <a href="<?= e(app_url('/messages')) ?>" 
               class="glass-card p-6 text-center hover:bg-slate-800/50 transition-colors group">
                <div class="text-green-400 mb-2 group-hover:scale-110 transition-transform">
                    <svg class="w-8 h-8 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path>
                    </svg>
                </div>
                <div class="text-sm font-medium text-white">Mensajes</div>
            </a>
            
            <a href="<?= e(app_url('/memberships')) ?>" 
               class="glass-card p-6 text-center hover:bg-slate-800/50 transition-colors group">
                <div class="text-yellow-400 mb-2 group-hover:scale-110 transition-transform">
                    <svg class="w-8 h-8 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"></path>
                    </svg>
                </div>
                <div class="text-sm font-medium text-white">Membresías</div>
            </a>
        </div>
    </section>
</div>
?>

<style>
    :root { /* Asegúrate que estas variables estén disponibles globalmente */
        --color-background: #0D0C14; --color-primary: #8A2BE2; --color-secondary: #00BFFF;
        --color-text: #EAEAFB; --color-text-muted: #A0A0C0; --glass-bg: rgba(22, 21, 35, 0.5);
        --color-glow: rgba(0, 191, 255, 0.5);
    }
    .main-header {
        backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px);
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        background-color: rgba(13, 12, 20, 0.7);
    }
    .nav-link {
        padding: 0.5rem 1rem; border-radius: 0.75rem; font-weight: 500;
        color: var(--color-text-muted); transition: background-color 0.2s, color 0.2s;
    }
    .nav-link:hover { color: var(--color-text); }
    .nav-link.active { color: var(--color-text); background-color: rgba(255, 255, 255, 0.08); }
    
    .form-input-search {
        width: 100%; background: rgba(255, 255, 255, 0.05);
        border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 99px;
        padding: 0.6rem 1rem 0.6rem 2.75rem; color: var(--color-text);
        outline: none; transition: border-color 0.2s, box-shadow 0.2s;
    }
    .form-input-search:focus {
        border-color: var(--color-secondary);
        box-shadow: 0 0 0 3px var(--color-glow);
    }
    .icon-button {
        display: inline-flex; align-items: center; justify-content: center;
        height: 40px; width: 40px; border-radius: 99px;
        background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1);
        color: var(--color-text-muted); transition: all 0.2s ease;
    }
    .icon-button:hover { color: var(--color-text); border-color: var(--color-secondary); }
    .form-button { display: inline-flex; align-items: center; justify-content: center; padding: 0.6rem 1.2rem; border-radius: 0.75rem; font-weight: 600; font-size: 0.875rem; transition: all 0.2s ease; border: none; cursor: pointer; }
    .form-button-primary { background: linear-gradient(90deg, var(--color-primary), var(--color-secondary)); color: white; }
    .form-button-secondary { background: rgba(255, 255, 255, 0.08); border: 1px solid rgba(255, 255, 255, 0.1); color: var(--color-text); }
    
    /* Estilos del Menú Móvil */
    #mobilePanel { transition: opacity 0.3s ease; }
    #mobilePanel.hidden { pointer-events: none; opacity: 0; }
    #mobilePanelContent { transition: transform 0.3s ease; transform: translateX(-100%); }
    #mobilePanel.open #mobilePanelContent { transform: translateX(0); }
</style>

<header class="main-header sticky top-0 z-50">
    <div class="mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex h-20 items-center justify-between gap-4">
            <div class="flex items-center gap-6">
                <a href="<?= e(app_url('/')) ?>" class="flex items-center gap-3 flex-shrink-0">
                    <img src="<?= e(asset('img/logo.svg')) ?>" alt="Sphoria Logo" class="h-8"/>
                </a>
                <nav class="hidden lg:flex items-center gap-2">
                    <a href="<?= e(app_url('/communities')) ?>" class="nav-link <?= nav_active($uriPath, ['/communities','/c/']) ? 'active' : '' ?>">Comunidades</a>
                    <a href="<?= e(app_url('/memberships')) ?>" class="nav-link <?= nav_active($uriPath, '/memberships') ? 'active' : '' ?>">Membresías</a>
                    <a href="<?= e(app_url('/polls')) ?>" class="nav-link <?= nav_active($uriPath, '/polls') ? 'active' : '' ?>">Encuestas</a>
                </nav>
            </div>

            <div class="hidden md:flex flex-1 max-w-md mx-4">
                <form action="<?= e(app_url('/search')) ?>" method="get" class="w-full">
                    <label for="q_desktop" class="sr-only">Buscar</label>
                    <div class="relative"><div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none"><svg class="h-5 w-5 text-slate-400" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.452 4.391l3.328 3.329a.75.75 0 11-1.06 1.06l-3.329-3.328A7 7 0 012 9z" clip-rule="evenodd" /></svg></div><input id="q" name="q" type="search" placeholder="Buscar en Sphoria..." value="<?= isset($_GET['q']) ? e((string)$_GET['q']) : '' ?>" class="form-input-search"/></div>
                </form>
            </div>

            <div class="flex items-center gap-3">
                <?php if ($me): ?>
                    <a href="<?= e(app_url('/posts/create')) ?>" class="form-button form-button-primary hidden sm:inline-flex !rounded-xl !px-4 !py-2">Crear Post</a>
                    <a href="<?= e(app_url('/notifications')) ?>" class="icon-button hidden sm:inline-flex" title="Notificaciones"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6 6 0 10-12 0v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg></a>
                    <div class="relative">
                        <button id="btnUser" class="flex items-center gap-2"><img src="<?= e($me['avatar'] ? asset('uploads/avatars/' . ltrim($me['avatar'], '/')) : asset('img/avatar-default.svg')) ?>" alt="Avatar" class="h-10 w-10 rounded-full object-cover border-2 border-slate-700 hover:border-secondary transition"/></button>
                        <div id="menuUser" class="absolute right-0 mt-3 w-64 origin-top-right rounded-xl glass-card p-2 hidden">
                            <div class="p-2 border-b border-white/10"><div class="font-bold text-white">@<?= e($me['username'] ?? 'user') ?></div><div class="text-sm text-slate-400"><?= e($me['membership'] ?? 'Free') ?> Member</div></div>
                            <div class="py-2">
                                <a href="<?= e(app_url('/profile/' . urlencode($me['username'] ?? 'me'))) ?>" class="block rounded-lg px-3 py-2 text-sm text-slate-200 hover:bg-white/5">Mi Perfil</a>
                                <a href="<?= e(app_url('/messages')) ?>" class="block rounded-lg px-3 py-2 text-sm text-slate-200 hover:bg-white/5">Mensajes</a>
                                <a href="<?= e(app_url('/dashboard')) ?>" class="block rounded-lg px-3 py-2 text-sm text-slate-200 hover:bg-white/5">Dashboard</a>
                            </div>
                            <div class="pt-2 border-t border-white/10"><form action="<?= e(app_url('/logout')) ?>" method="post"><input type="hidden" name="_csrf" value="<?= e($csrf) ?>"><button type="submit" class="w-full text-left rounded-lg px-3 py-2 text-sm text-rose-400 hover:bg-rose-500/10">Cerrar Sesión</button></form></div>
                        </div>
                    </div>
                <?php else: ?>
                    <nav class="hidden lg:flex items-center gap-2"><a href="<?= e(app_url('/messages')) ?>" class="nav-link <?= nav_active($uriPath, '/messages') ? 'active' : '' ?>">Mensajes</a></nav>
                    <a href="<?= e(app_url('/login')) ?>" class="form-button form-button-secondary hidden sm:inline-flex !rounded-xl !px-5 !py-2">Entrar</a>
                    <a href="<?= e(app_url('/register')) ?>" class="form-button form-button-primary !rounded-xl !px-5 !py-2">Crear Cuenta</a>
                <?php endif; ?>
                <button id="btnMobile" class="icon-button lg:hidden"><svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" /></svg></button>
            </div>
        </div>
    </div>

    <div id="mobilePanel" class="hidden fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true">
        <div id="mobileBackdrop" class="fixed inset-0 bg-black/60 backdrop-blur-sm"></div>
        <div id="mobilePanelContent" class="fixed top-0 left-0 w-full max-w-xs h-full bg-[var(--color-background)] p-6 flex flex-col">
            <div class="flex items-center justify-between mb-8">
                <a href="<?= e(app_url('/')) ?>"><img src="<?= e(asset('img/logo.svg')) ?>" alt="Sphoria Logo" class="h-8"/></a>
                <button id="btnCloseMobile" class="icon-button"><svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg></button>
            </div>
            
            <form action="<?= e(app_url('/search')) ?>" method="get" class="mb-4">
                <label for="q_m" class="sr-only">Buscar</label>
                <div class="relative"><div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none"><svg class="h-5 w-5 text-slate-400" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.452 4.391l3.328 3.329a.75.75 0 11-1.06 1.06l-3.329-3.328A7 7 0 012 9z" clip-rule="evenodd" /></svg></div><input id="q_m" name="q" type="search" placeholder="Buscar..." class="form-input-search"/></div>
            </form>
            
            <nav class="flex flex-col gap-2">
                <a href="<?= e(app_url('/')) ?>" class="nav-link <?= nav_active($uriPath, '/') ? 'active' : '' ?>">Inicio</a>
                <a href="<?= e(app_url('/communities')) ?>" class="nav-link <?= nav_active($uriPath, '/communities') ? 'active' : '' ?>">Comunidades</a>
                <a href="<?= e(app_url('/polls')) ?>" class="nav-link <?= nav_active($uriPath, '/polls') ? 'active' : '' ?>">Encuestas</a>
                <a href="<?= e(app_url('/messages')) ?>" class="nav-link <?= nav_active($uriPath, '/messages') ? 'active' : '' ?>">Mensajes</a>
                <a href="<?= e(app_url('/memberships')) ?>" class="nav-link <?= nav_active($uriPath, '/memberships') ? 'active' : '' ?>">Membresías</a>
                <?php if ($me): ?>
                    <a href="<?= e(app_url('/creator/apply')) ?>" class="nav-link <?= nav_active($uriPath, '/creator/apply') ? 'active' : '' ?>">Ser Creator</a>
                <?php endif; ?>
            </nav>
            
            <div class="mt-auto pt-6 border-t border-white/10">
                <?php if ($me): ?>
                    <div class="flex items-center gap-3 mb-4">
                        <img src="<?= e($me['avatar'] ? asset('uploads/avatars/' . ltrim($me['avatar'], '/')) : asset('img/avatar-default.svg')) ?>" alt="Avatar" class="h-10 w-10 rounded-full object-cover">
                        <div>
                            <div class="font-semibold text-white">@<?= e($me['username']) ?></div>
                            <a href="<?= e(app_url('/profile/'.urlencode($me['username']))) ?>" class="text-xs text-secondary hover:underline">Ver Perfil</a>
                        </div>
                    </div>
                    <form action="<?= e(app_url('/logout')) ?>" method="post"><input type="hidden" name="_csrf" value="<?= e($csrf) ?>"><button type="submit" class="w-full text-center form-button bg-rose-500/20 text-rose-300 !rounded-xl">Cerrar Sesión</button></form>
                <?php else: ?>
                    <div class="grid grid-cols-2 gap-3">
                        <a href="<?= e(app_url('/login')) ?>" class="form-button form-button-secondary !rounded-xl">Entrar</a>
                        <a href="<?= e(app_url('/register')) ?>" class="form-button form-button-primary !rounded-xl">Crear Cuenta</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</header>

<script>
(function(){
    const $ = (s, r=document) => r.querySelector(s);
    const on = (el, ev, fn) => el && el.addEventListener(ev, fn);

    // Menú de Usuario
    const btnUser = $('#btnUser');
    const menuUser = $('#menuUser');
    on(btnUser, 'click', function(e){
        e.stopPropagation();
        menuUser?.classList.toggle('hidden');
    });
    on(document, 'click', function(e){
        if (menuUser && !menuUser.classList.contains('hidden') && !e.target.closest('#menuUser')) {
            menuUser.classList.add('hidden');
        }
    });

    // Menú Móvil
    const btnMobile = $('#btnMobile');
    const btnCloseMobile = $('#btnCloseMobile');
    const mobilePanel = $('#mobilePanel');
    const mobileBackdrop = $('#mobileBackdrop');

    const openMobileMenu = () => {
        if (!mobilePanel) return;
        mobilePanel.classList.remove('hidden');
        // Pequeño delay para permitir que el CSS aplique el estado inicial antes de la transición
        setTimeout(() => {
            mobilePanel.classList.add('open');
        }, 10);
    };
    const closeMobileMenu = () => {
        if (!mobilePanel) return;
        mobilePanel.classList.remove('open');
        // Espera a que la transición termine para ocultarlo
        setTimeout(() => {
            mobilePanel.classList.add('hidden');
        }, 300);
    };

    on(btnMobile, 'click', openMobileMenu);
    on(btnCloseMobile, 'click', closeMobileMenu);
    on(mobileBackdrop, 'click', closeMobileMenu);

    // No he incluido el botón #btnTheme en el HTML porque no estaba en el script que me pasaste la primera vez.
    // Si quieres recuperarlo, se puede añadir un .icon-button para él y su lógica aquí.
})();
</script>