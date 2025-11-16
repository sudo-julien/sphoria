<?php
/**
 * Sphoria - Posts List View
 * Vista segura para listar posts con manejo robusto de sesiones de usuario
 */

// Aplicar patrón defensivo para evitar errores fatales
$me = safe_current_user();
$meId = safe_user_id();
$isLoggedIn = $meId > 0;

// Variables esperadas del controlador
$posts = $posts ?? [];
$pagination = $pagination ?? null;
$title = $title ?? 'Posts';
?>

<div class="max-w-6xl mx-auto px-4 py-8">
    <header class="mb-8">
        <h1 class="text-3xl font-bold text-white mb-4"><?= e($title) ?></h1>
        
        <?php if ($isLoggedIn): ?>
        <div class="flex justify-between items-center">
            <p class="text-slate-400">Descubre contenido increíble de la comunidad</p>
            <a href="<?= e(app_url('/posts/create')) ?>" 
               class="inline-flex items-center px-4 py-2 bg-gradient-to-r from-purple-600 to-blue-500 text-white font-semibold rounded-lg hover:from-purple-700 hover:to-blue-600 transition-all">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
                Crear Post
            </a>
        </div>
        <?php endif; ?>
    </header>

    <main class="space-y-6">
        <?php if (empty($posts)): ?>
            <div class="text-center py-16">
                <div class="mb-6">
                    <img src="<?= e(asset('img/Orbit/Sleep-Orbit.svg')) ?>" 
                         alt="No hay posts" 
                         class="w-32 h-32 mx-auto opacity-50">
                </div>
                <h3 class="text-xl font-semibold text-slate-300 mb-2">No hay posts disponibles</h3>
                <p class="text-slate-500 mb-6">¡Sé el primero en compartir contenido increíble!</p>
                <?php if ($isLoggedIn): ?>
                <a href="<?= e(app_url('/posts/create')) ?>" 
                   class="inline-flex items-center px-6 py-3 bg-gradient-to-r from-purple-600 to-blue-500 text-white font-semibold rounded-lg hover:from-purple-700 hover:to-blue-600 transition-all">
                    Crear el primer post
                </a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="grid gap-6">
                <?php foreach ($posts as $post): 
                    $post = (array)$post;
                    $author = (array)($post['user'] ?? []);
                    $postId = (int)($post['id'] ?? 0);
                    $canEdit = $isLoggedIn && $meId === (int)($author['id'] ?? 0);
                ?>
                <article class="glass-card p-6 hover:bg-slate-800/50 transition-colors">
                    <header class="flex items-start gap-4 mb-4">
                        <a href="<?= e(app_url('/profile/' . urlencode($author['username'] ?? 'user'))) ?>">
                            <img src="<?= e(($author['avatar'] ?? null) ? asset('uploads/avatars/' . ltrim($author['avatar'], '/')) : asset('img/avatar-default.svg')) ?>" 
                                 alt="Avatar" 
                                 class="w-12 h-12 rounded-full object-cover">
                        </a>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2">
                                <a href="<?= e(app_url('/profile/' . urlencode($author['username'] ?? 'user'))) ?>" 
                                   class="font-semibold text-white hover:text-blue-400 transition-colors">
                                    @<?= e($author['username'] ?? 'user') ?>
                                </a>
                                <span class="text-slate-500">•</span>
                                <time class="text-sm text-slate-500" datetime="<?= e($post['created_at'] ?? '') ?>">
                                    <?= e(time_ago($post['created_at'] ?? 'now')) ?>
                                </time>
                            </div>
                        </div>
                        <?php if ($canEdit): ?>
                        <div class="relative">
                            <button class="text-slate-400 hover:text-white p-2 rounded-lg hover:bg-slate-700 transition-colors" 
                                    onclick="togglePostMenu(<?= $postId ?>)">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v.01M12 12v.01M12 19v.01M12 6a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2z"></path>
                                </svg>
                            </button>
                            <div id="menu-<?= $postId ?>" class="absolute right-0 mt-2 w-48 bg-slate-800 border border-slate-700 rounded-lg shadow-xl hidden z-10">
                                <a href="<?= e(app_url('/posts/' . $postId . '/edit')) ?>" 
                                   class="block px-4 py-2 text-sm text-slate-300 hover:bg-slate-700 hover:text-white transition-colors">
                                    Editar
                                </a>
                                <button onclick="deletePost(<?= $postId ?>)" 
                                        class="block w-full text-left px-4 py-2 text-sm text-red-400 hover:bg-red-600/20 hover:text-red-300 transition-colors">
                                    Eliminar
                                </button>
                            </div>
                        </div>
                        <?php endif; ?>
                    </header>

                    <div class="mb-4">
                        <?php if (!empty($post['title'])): ?>
                        <h2 class="text-xl font-bold text-white mb-2">
                            <a href="<?= e(app_url('/posts/' . $postId)) ?>" 
                               class="hover:text-blue-400 transition-colors">
                                <?= e($post['title']) ?>
                            </a>
                        </h2>
                        <?php endif; ?>
                        
                        <div class="text-slate-300 prose prose-invert max-w-none">
                            <?= str_limit(strip_tags($post['body'] ?? ''), 300) ?>
                        </div>
                        
                        <?php if (mb_strlen(strip_tags($post['body'] ?? '')) > 300): ?>
                        <a href="<?= e(app_url('/posts/' . $postId)) ?>" 
                           class="inline-block mt-2 text-blue-400 hover:text-blue-300 text-sm font-medium">
                            Leer más →
                        </a>
                        <?php endif; ?>
                    </div>

                    <footer class="flex items-center gap-6 pt-4 border-t border-slate-700">
                        <div class="flex items-center gap-1 text-slate-400">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path>
                            </svg>
                            <span class="text-sm"><?= num_shorten((int)($post['likes'] ?? 0)) ?></span>
                        </div>
                        
                        <div class="flex items-center gap-1 text-slate-400">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path>
                            </svg>
                            <span class="text-sm"><?= num_shorten((int)($post['comments'] ?? 0)) ?></span>
                        </div>
                        
                        <div class="flex items-center gap-1 text-slate-400">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                            </svg>
                            <span class="text-sm"><?= num_shorten((int)($post['views'] ?? 0)) ?></span>
                        </div>
                    </footer>
                </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($pagination): ?>
        <nav class="flex justify-center mt-8">
            <div class="flex gap-2">
                <?php if ($pagination['page'] > 1): ?>
                <a href="<?= e(app_url('/posts?page=' . ($pagination['page'] - 1))) ?>" 
                   class="px-4 py-2 bg-slate-800 text-slate-300 rounded-lg hover:bg-slate-700 hover:text-white transition-colors">
                    Anterior
                </a>
                <?php endif; ?>
                
                <span class="px-4 py-2 bg-blue-600 text-white rounded-lg">
                    <?= e($pagination['page']) ?>
                </span>
                
                <?php if ($pagination['hasNext']): ?>
                <a href="<?= e(app_url('/posts?page=' . ($pagination['page'] + 1))) ?>" 
                   class="px-4 py-2 bg-slate-800 text-slate-300 rounded-lg hover:bg-slate-700 hover:text-white transition-colors">
                    Siguiente
                </a>
                <?php endif; ?>
            </div>
        </nav>
        <?php endif; ?>
    </main>
</div>

<script>
function togglePostMenu(postId) {
    const menu = document.getElementById('menu-' + postId);
    if (menu) {
        menu.classList.toggle('hidden');
    }
}

function deletePost(postId) {
    if (confirm('¿Estás seguro de que quieres eliminar este post?')) {
        fetch(`<?= e(app_url('/api/posts/')) ?>${postId}`, {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                _csrf: '<?= e(csrf_token()) ?>'
            })
        }).then(response => {
            if (response.ok) {
                location.reload();
            } else {
                alert('Error al eliminar el post');
            }
        });
    }
}

// Cerrar menús al hacer clic fuera
document.addEventListener('click', function(event) {
    if (!event.target.closest('[onclick^="togglePostMenu"]')) {
        const menus = document.querySelectorAll('[id^="menu-"]');
        menus.forEach(menu => menu.classList.add('hidden'));
    }
});
</script>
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