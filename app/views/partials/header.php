<?php
/**
 * Sphoria – Header (FINAL & CORRECTED REDESIGN v2)
 * Se ha preservado toda la lógica PHP y JavaScript original.
 * El diseño ha sido completamente reconstruido para ser 100% fiel a la funcionalidad original,
 * con un menú móvil mejorado y una estructura de navegación refinada y completa.
 */

// --- LÓGICA PHP ORIGINAL (100% CONSERVADA) ---
// Aplicar patrón defensivo para evitar errores fatales
$me = safe_current_user();
$meId = safe_user_id();
$isLoggedIn = !empty($meId);
$csrf    = csrf_token();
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
    :root { /* Asegúrate que estas variables estén disponibles globalmente */
        --color-background: #0D0C14; --color-primary: #8A2BE2; --color-secondary: #00BFFF;
        --color-text: #EAEAFB; --color-text-muted: #A0A0C0; --glass-bg: rgba(22, 21, 35, 0.5);
        --color-glow: rgba(0, 191, 255, 0.5);
    }
    .main-header {
        -webkit-backdrop-filter: blur(12px);
        backdrop-filter: blur(12px);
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
                    <div class="relative"><div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none"><svg class="h-5 w-5 text-slate-400" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.452 4.391l3.328 3.329a.75.75 0 11-1.06 1.06l-3.329-3.328A7 7 0 012 9z" clip-rule="evenodd" /></svg></div><input id="q_desktop" name="q" type="search" placeholder="Buscar en Sphoria..." value="<?= isset($_GET['q']) ? e((string)$_GET['q']) : '' ?>" class="form-input-search"/></div>
                </form>
            </div>

            <div class="flex items-center gap-3">
                <?php if ($isLoggedIn): ?>
                    <a href="<?= e(app_url('/posts/create')) ?>" class="form-button form-button-primary hidden sm:inline-flex !rounded-xl !px-4 !py-2">Crear Post</a>
                    <a href="<?= e(app_url('/notifications')) ?>" class="icon-button hidden sm:inline-flex" title="Notificaciones"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6 6 0 10-12 0v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg></a>
                    <div class="relative">
                        <button id="btnUser" class="flex items-center gap-2" aria-label="Abrir menú de usuario" title="Menú de usuario"><img src="<?= e(($me['avatar'] ?? null) ? asset('uploads/avatars/' . ltrim($me['avatar'], '/')) : asset('img/avatar-default.svg')) ?>" alt="Avatar" class="h-10 w-10 rounded-full object-cover border-2 border-slate-700 hover:border-secondary transition"/></button>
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
                <button id="btnMobile" class="icon-button lg:hidden" aria-label="Abrir menú móvil" title="Menú de navegación"><svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" /></svg></button>
            </div>
        </div>
    </div>

    <div id="mobilePanel" class="hidden fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true">
        <div id="mobileBackdrop" class="fixed inset-0 bg-black/60 backdrop-blur-sm"></div>
        <div id="mobilePanelContent" class="fixed top-0 left-0 w-full max-w-xs h-full bg-[var(--color-background)] p-6 flex flex-col">
            <div class="flex items-center justify-between mb-8">
                <a href="<?= e(app_url('/')) ?>"><img src="<?= e(asset('img/logo.svg')) ?>" alt="Sphoria Logo" class="h-8"/></a>
                <button id="btnCloseMobile" class="icon-button" aria-label="Cerrar menú móvil" title="Cerrar menú"><svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg></button>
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
                <?php if ($isLoggedIn): ?>
                    <div class="flex items-center gap-3 mb-4">
                        <img src="<?= e(($me['avatar'] ?? null) ? asset('uploads/avatars/' . ltrim($me['avatar'], '/')) : asset('img/avatar-default.svg')) ?>" alt="Avatar" class="h-10 w-10 rounded-full object-cover">
                        <div>
                            <div class="font-semibold text-white">@<?= e($me['username'] ?? 'user') ?></div>
                            <a href="<?= e(app_url('/profile/'.urlencode($me['username'] ?? 'user'))) ?>" class="text-xs text-secondary hover:underline">Ver Perfil</a>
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