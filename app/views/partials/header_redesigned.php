<?php
// Lógica PHP original conservada
$me = safe_current_user();
$meId = safe_user_id();
$isLoggedIn = !empty($meId);
$csrf = csrf_token();
$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

if (!function_exists('nav_active')) {
    function nav_active(string $path, $patterns): bool {
        foreach ((array)$patterns as $p) {
            if ($p === '/' && $path === '/') return true;
            if ($p !== '/' && str_starts_with($path, $p)) return true;
        }
        return false;
    }
}
?>

<style>
    /* Header Mejorado */
    .header-main {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        z-index: 1000;
        background: rgba(10, 11, 14, 0.95);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        transition: all 0.3s ease;
    }

    .header-main.scrolled {
        background: rgba(10, 11, 14, 0.98);
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
    }

    /* Logo Mejorado */
    .logo-container {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        text-decoration: none;
        transition: transform 0.2s ease;
    }

    .logo-container:hover {
        transform: scale(1.05);
    }

    .logo-text {
        font-size: 1.5rem;
        font-weight: 800;
        background: linear-gradient(135deg, #8B5CF6 0%, #06B6D4 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    /* Navegación Desktop */
    .nav-desktop {
        display: none;
    }

    @media (min-width: 1024px) {
        .nav-desktop {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
    }

    .nav-link {
        padding: 0.625rem 1rem;
        border-radius: 10px;
        color: #9CA3AF;
        font-weight: 500;
        transition: all 0.2s ease;
        position: relative;
        overflow: hidden;
    }

    .nav-link:hover {
        color: #F3F4F6;
        background: rgba(139, 92, 246, 0.1);
    }

    .nav-link.active {
        color: #F3F4F6;
        background: rgba(139, 92, 246, 0.15);
    }

    .nav-link.active::before {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        height: 2px;
        background: linear-gradient(90deg, #8B5CF6, #06B6D4);
    }

    /* Búsqueda Mejorada */
    .search-container {
        position: relative;
        max-width: 400px;
        margin: 0 auto;
    }

    .search-input {
        width: 100%;
        padding: 0.625rem 1rem 0.625rem 2.75rem;
        background: rgba(255, 255, 255, 0.05);
        border: 1px solid rgba(255, 255, 255, 0.1);
        border-radius: 12px;
        color: #F3F4F6;
        font-size: 0.875rem;
        transition: all 0.2s ease;
    }

    .search-input:focus {
        outline: none;
        background: rgba(255, 255, 255, 0.08);
        border-color: rgba(139, 92, 246, 0.5);
        box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.1);
    }

    .search-icon {
        position: absolute;
        left: 0.875rem;
        top: 50%;
        transform: translateY(-50%);
        color: #6B7280;
    }

    /* Menú Usuario Mejorado */
    .user-menu {
        position: relative;
    }

    .user-menu-button {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.5rem 1rem;
        background: rgba(139, 92, 246, 0.1);
        border: 1px solid rgba(139, 92, 246, 0.2);
        border-radius: 12px;
        color: #F3F4F6;
        transition: all 0.2s ease;
        cursor: pointer;
    }

    .user-menu-button:hover {
        background: rgba(139, 92, 246, 0.2);
        border-color: rgba(139, 92, 246, 0.4);
        transform: translateY(-1px);
    }

    .user-avatar {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        object-fit: cover;
        border: 2px solid rgba(139, 92, 246, 0.5);
    }

    /* Menú Hamburguesa Mejorado */
    .mobile-menu-button {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 44px;
        height: 44px;
        border-radius: 10px;
        background: rgba(255, 255, 255, 0.05);
        border: 1px solid rgba(255, 255, 255, 0.1);
        color: #F3F4F6;
        transition: all 0.2s ease;
        cursor: pointer;
    }

    .mobile-menu-button:hover {
        background: rgba(139, 92, 246, 0.1);
        border-color: rgba(139, 92, 246, 0.3);
    }

    @media (min-width: 1024px) {
        .mobile-menu-button {
            display: none;
        }
    }

    /* Panel Móvil Mejorado */
    .mobile-panel {
        position: fixed;
        top: 0;
        right: -100%;
        width: 100%;
        max-width: 320px;
        height: 100vh;
        background: #0A0B0E;
        box-shadow: -10px 0 30px rgba(0, 0, 0, 0.5);
        transition: right 0.3s ease;
        z-index: 1100;
        overflow-y: auto;
    }

    .mobile-panel.active {
        right: 0;
    }

    .mobile-panel-header {
        padding: 1.5rem;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .mobile-panel-close {
        width: 36px;
        height: 36px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 8px;
        background: rgba(255, 255, 255, 0.05);
        color: #9CA3AF;
        transition: all 0.2s ease;
        cursor: pointer;
    }

    .mobile-panel-close:hover {
        background: rgba(239, 68, 68, 0.1);
        color: #EF4444;
    }

    .mobile-nav {
        padding: 1rem;
    }

    .mobile-nav-link {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.875rem 1rem;
        border-radius: 10px;
        color: #9CA3AF;
        text-decoration: none;
        transition: all 0.2s ease;
        margin-bottom: 0.25rem;
    }

    .mobile-nav-link:hover {
        background: rgba(139, 92, 246, 0.1);
        color: #F3F4F6;
        transform: translateX(4px);
    }

    .mobile-nav-link.active {
        background: rgba(139, 92, 246, 0.15);
        color: #8B5CF6;
    }

    /* Overlay */
    .mobile-overlay {
        position: fixed;
        inset: 0;
        background: rgba(0, 0, 0, 0.5);
        backdrop-filter: blur(4px);
        opacity: 0;
        visibility: hidden;
        transition: all 0.3s ease;
        z-index: 1050;
    }

    .mobile-overlay.active {
        opacity: 1;
        visibility: visible;
    }

    /* Dropdown Mejorado */
    .dropdown-menu {
        position: absolute;
        top: calc(100% + 0.5rem);
        right: 0;
        min-width: 240px;
        background: #131418;
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 12px;
        padding: 0.5rem;
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.5);
        opacity: 0;
        visibility: hidden;
        transform: translateY(-10px);
        transition: all 0.2s ease;
    }

    .dropdown-menu.active {
        opacity: 1;
        visibility: visible;
        transform: translateY(0);
    }

    .dropdown-item {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.75rem 1rem;
        border-radius: 8px;
        color: #9CA3AF;
        text-decoration: none;
        transition: all 0.2s ease;
    }

    .dropdown-item:hover {
        background: rgba(139, 92, 246, 0.1);
        color: #F3F4F6;
    }

    .dropdown-divider {
        height: 1px;
        background: rgba(255, 255, 255, 0.08);
        margin: 0.5rem 0;
    }
</style>

<header class="header-main" id="main-header">
    <div class="container mx-auto px-4">
        <div class="flex items-center justify-between h-16">
            <!-- Logo -->
            <a href="/" class="logo-container">
                <img src="<?= asset('img/Logo/LogoSphoria.svg') ?>" alt="Sphoria" class="h-10 w-10">
                <span class="logo-text">Sphoria</span>
            </a>

            <!-- Navegación Desktop -->
            <nav class="nav-desktop">
                <a href="/" class="nav-link <?= nav_active($uriPath, ['/']) ? 'active' : '' ?>">
                    Inicio
                </a>
                <a href="/communities" class="nav-link <?= nav_active($uriPath, ['/communities', '/c/']) ? 'active' : '' ?>">
                    Comunidades
                </a>
                <?php if ($isLoggedIn): ?>
                <a href="/messages" class="nav-link <?= nav_active($uriPath, ['/messages']) ? 'active' : '' ?>">
                    Mensajes
                </a>
                <a href="/memberships" class="nav-link <?= nav_active($uriPath, ['/memberships']) ? 'active' : '' ?>">
                    Membresías
                </a>
                <?php endif; ?>
            </nav>

            <!-- Búsqueda -->
            <div class="search-container hidden lg:block flex-1 max-w-md mx-8">
                <form action="/search" method="get">
                    <div class="relative">
                        <svg class="search-icon w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <input type="search" name="q" placeholder="Buscar en Sphoria..." 
                               class="search-input" value="<?= e($_GET['q'] ?? '') ?>">
                    </div>
                </form>
            </div>

            <!-- Acciones Usuario -->
            <div class="flex items-center gap-3">
                <?php if ($isLoggedIn): ?>
                <!-- Usuario Logueado -->
                <div class="user-menu">
                    <button class="user-menu-button" onclick="toggleUserMenu()">
                        <img src="<?= $me['avatar'] ?? asset('img/avatar-default.svg') ?>" 
                             alt="<?= e($me['username'] ?? 'Usuario') ?>" 
                             class="user-avatar">
                        <span class="hidden md:block font-medium"><?= e($me['username'] ?? 'Usuario') ?></span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <!-- Dropdown Menu -->
                    <div class="dropdown-menu" id="user-dropdown">
                        <a href="/u/<?= e($me['username'] ?? '') ?>" class="dropdown-item">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                            </svg>
                            Mi Perfil
                        </a>
                        <a href="/dashboard" class="dropdown-item">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                            </svg>
                            Dashboard
                        </a>
                        <a href="/rewards" class="dropdown-item">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            Recompensas
                        </a>
                        <div class="dropdown-divider"></div>
                        <a href="/u/<?= e($me['username'] ?? '') ?>/edit" class="dropdown-item">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                            Configuración
                        </a>
                        <div class="dropdown-divider"></div>
                        <form action="/logout" method="post" class="m-0">
                            <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                            <button type="submit" class="dropdown-item w-full text-left text-red-400 hover:text-red-300 hover:bg-red-500/10">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                                </svg>
                                Cerrar Sesión
                            </button>
                        </form>
                    </div>
                </div>
                <?php else: ?>
                <!-- Usuario No Logueado -->
                <a href="/login" class="hidden md:inline-flex items-center gap-2 px-4 py-2 text-gray-300 hover:text-white transition-colors">
                    Iniciar Sesión
                </a>
                <a href="/register" class="hidden md:inline-flex items-center gap-2 px-4 py-2 bg-gradient-to-r from-purple-500 to-cyan-500 text-white rounded-lg font-medium hover:shadow-lg hover:shadow-purple-500/25 transition-all">
                    Crear Cuenta
                </a>
                <?php endif; ?>

                <!-- Botón Menú Móvil -->
                <button class="mobile-menu-button" onclick="toggleMobileMenu()">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
            </div>
        </div>
    </div>
</header>

<!-- Panel Móvil Mejorado -->
<div class="mobile-overlay" id="mobile-overlay" onclick="closeMobileMenu()"></div>

<div class="mobile-panel" id="mobile-panel">
    <div class="mobile-panel-header">
        <span class="logo-text">Sphoria</span>
        <button class="mobile-panel-close" onclick="closeMobileMenu()">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>

    <!-- Búsqueda Móvil -->
    <div class="p-4">
        <form action="/search" method="get">
            <div class="relative">
                <svg class="search-icon w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input type="search" name="q" placeholder="Buscar..." 
                       class="search-input" value="<?= e($_GET['q'] ?? '') ?>">
            </div>
        </form>
    </div>

    <!-- Navegación Móvil -->
    <nav class="mobile-nav">
        <a href="/" class="mobile-nav-link <?= nav_active($uriPath, ['/']) ? 'active' : '' ?>">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
            </svg>
            Inicio
        </a>
        <a href="/communities" class="mobile-nav-link <?= nav_active($uriPath, ['/communities', '/c/']) ? 'active' : '' ?>">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
            </svg>
            Comunidades
        </a>

        <?php if ($isLoggedIn): ?>
        <a href="/messages" class="mobile-nav-link <?= nav_active($uriPath, ['/messages']) ? 'active' : '' ?>">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
            </svg>
            Mensajes
        </a>
        <a href="/dashboard" class="mobile-nav-link <?= nav_active($uriPath, ['/dashboard']) ? 'active' : '' ?>">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
            </svg>
            Dashboard
        </a>
        <a href="/memberships" class="mobile-nav-link <?= nav_active($uriPath, ['/memberships']) ? 'active' : '' ?>">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            Membresías
        </a>
        <a href="/rewards" class="mobile-nav-link">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/>
            </svg>
            Recompensas
        </a>

        <div class="h-px bg-gray-800 my-4"></div>

        <a href="/u/<?= e($me['username'] ?? '') ?>" class="mobile-nav-link">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
            </svg>
            Mi Perfil
        </a>
        <a href="/u/<?= e($me['username'] ?? '') ?>/edit" class="mobile-nav-link">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
            Configuración
        </a>

        <div class="h-px bg-gray-800 my-4"></div>

        <form action="/logout" method="post" class="m-0">
            <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
            <button type="submit" class="mobile-nav-link w-full text-red-400 hover:text-red-300 hover:bg-red-500/10">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                </svg>
                Cerrar Sesión
            </button>
        </form>
        <?php else: ?>
        <a href="/login" class="mobile-nav-link">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
            </svg>
            Iniciar Sesión
        </a>
        <a href="/register" class="mobile-nav-link">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
            </svg>
            Crear Cuenta
        </a>
        <?php endif; ?>
    </nav>
</div>

<!-- Spacer para compensar el header fijo -->
<div class="h-16"></div>

<script>
// Funciones mejoradas del header
function toggleMobileMenu() {
    const panel = document.getElementById('mobile-panel');
    const overlay = document.getElementById('mobile-overlay');
    const body = document.body;
    
    panel.classList.toggle('active');
    overlay.classList.toggle('active');
    body.classList.toggle('overflow-hidden');
}

function closeMobileMenu() {
    const panel = document.getElementById('mobile-panel');
    const overlay = document.getElementById('mobile-overlay');
    const body = document.body;
    
    panel.classList.remove('active');
    overlay.classList.remove('active');
    body.classList.remove('overflow-hidden');
}

function toggleUserMenu() {
    const dropdown = document.getElementById('user-dropdown');
    dropdown.classList.toggle('active');
}

// Cerrar dropdown al hacer click fuera
document.addEventListener('click', function(e) {
    if (!e.target.closest('.user-menu')) {
        document.getElementById('user-dropdown')?.classList.remove('active');
    }
});

// Efecto scroll del header
let lastScroll = 0;
window.addEventListener('scroll', function() {
    const header = document.getElementById('main-header');
    const currentScroll = window.pageYOffset;
    
    if (currentScroll > 50) {
        header.classList.add('scrolled');
    } else {
        header.classList.remove('scrolled');
    }
    
    lastScroll = currentScroll;
});
</script>
