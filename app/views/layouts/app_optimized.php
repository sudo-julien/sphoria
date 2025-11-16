<?php
/**
 * Sphoria – Layout Optimizado (PERFORMANCE FIRST)
 * Reddit/Discord style, optimizado para velocidad y UX
 */

$locale = $locale ?? 'es';
$baseTitle = 'Sphoria';
$pageTitle = isset($title) && $title ? ($title . ' • ' . $baseTitle) : $baseTitle;
$description = $meta_description ?? 'Sphoria: La plataforma donde Reddit se encuentra con Discord para la comunidad crypto.';
$canonicalUrl = $canonical ?? url($_SERVER['REQUEST_URI'] ?? '/');
$csrfToken = csrf_token();
$me = current_user();
?>
<!DOCTYPE html>
<html lang="<?= e($locale) ?>" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($description) ?>">

    <!-- CSRF Token para JavaScript -->
    <meta name="csrf-token" content="<?= e($csrfToken) ?>">

    <!-- User ID para JavaScript -->
    <meta name="user-id" content="<?= e($me['id'] ?? '') ?>">

    <!-- Canonical URL -->
    <link rel="canonical" href="<?= e($canonicalUrl) ?>">

    <!-- Open Graph -->
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="<?= e($description) ?>">
    <meta property="og:url" content="<?= e($canonicalUrl) ?>">
    <meta property="og:site_name" content="Sphoria">
    <meta property="og:image" content="<?= e(asset('img/og-sphoria.png')) ?>">
    <meta property="og:type" content="website">
    <meta name="twitter:card" content="summary_large_image">

    <!-- Theme colors optimizados -->
    <meta name="theme-color" content="#0B0D10">
    <meta name="msapplication-TileColor" content="#FF4500">

    <!-- Favicons optimizados -->
    <link rel="icon" type="image/svg+xml" href="<?= e(asset('img/favicon.svg')) ?>">
    <link rel="icon" type="image/png" href="<?= e(asset('img/favicon-32x32.png')) ?>">
    <link rel="apple-touch-icon" href="<?= e(asset('img/apple-touch-icon.png')) ?>">

    <!-- CSS crítico inline para performance -->
    <style>
        /* Critical CSS - Reddit/Discord theme */
        :root {
            --bg-primary: #0B0D10;
            --bg-secondary: #161B22;
            --bg-tertiary: #21262D;
            --accent-primary: #FF4500;
            --accent-secondary: #5865F2;
            --text-primary: #F0F6FC;
            --text-secondary: #8B949E;
            --border-color: #30363D;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        html { font-size: 16px; scroll-behavior: smooth; }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', sans-serif;
            background: var(--bg-primary);
            color: var(--text-primary);
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
        }

        /* Loading state */
        .loading-skeleton {
            background: linear-gradient(90deg, var(--bg-secondary) 25%, var(--bg-tertiary) 50%, var(--bg-secondary) 75%);
            background-size: 200% 100%;
            animation: loading 1.5s infinite;
        }

        @keyframes loading {
            0% { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }
    </style>

    <!-- Preload de fuentes críticas -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <!-- CSS principal (non-blocking) -->
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>" media="print" onload="this.media='all'; this.onload=null;">
    <noscript><link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>"></noscript>
</head>
<body>
    <!-- Header optimizado -->
    <header class="header">
        <div class="container">
            <div class="header-content">
                <!-- Logo -->
                <a href="/" class="logo">
                    <svg width="32" height="32" viewBox="0 0 32 32" fill="currentColor">
                        <circle cx="16" cy="16" r="14" fill="var(--accent-primary)"/>
                        <path d="M12 10h8v2h-8zm0 4h8v2h-8zm0 4h6v2h-6z" fill="white"/>
                    </svg>
                    <span>Sphoria</span>
                </a>

                <!-- Navegación principal -->
                <nav class="nav-links">
                    <a href="/" class="nav-link">🏠 Inicio</a>
                    <a href="/communities" class="nav-link">🌍 Comunidades</a>
                    <a href="/posts" class="nav-link">📝 Posts</a>
                    <?php if ($me): ?>
                        <a href="/messages" class="nav-link">💬 Mensajes</a>
                    <?php endif; ?>
                </nav>

                <!-- Búsqueda -->
                <div class="search-container">
                    <form action="/search" method="GET" class="search-form">
                        <input type="search"
                               name="q"
                               placeholder="Buscar en Sphoria..."
                               class="search-input"
                               value="<?= e($_GET['q'] ?? '') ?>">
                        <button type="submit" class="search-btn" aria-label="Buscar">🔍</button>
                    </form>
                </div>

                <!-- Usuario -->
                <div class="user-menu">
                    <?php if ($me): ?>
                        <div class="user-dropdown">
                            <button class="user-button" onclick="toggleUserMenu()">
                                <div class="avatar">
                                    <?= e(strtoupper(substr($me['username'] ?? 'U', 0, 1))) ?>
                                </div>
                                <span class="user-name hidden md:inline"><?= e($me['username']) ?></span>
                                <span class="dropdown-arrow">▼</span>
                            </button>

                            <div class="user-dropdown-menu" id="user-menu">
                                <a href="/u/<?= e($me['username']) ?>" class="dropdown-item">
                                    👤 Mi Perfil
                                </a>
                                <a href="/dashboard" class="dropdown-item">
                                    📊 Dashboard
                                </a>
                                <a href="/settings" class="dropdown-item">
                                    ⚙️ Configuración
                                </a>
                                <hr class="dropdown-divider">
                                <form action="/logout" method="POST" class="dropdown-form">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <button type="submit" class="dropdown-item text-red-400">
                                        🚪 Cerrar Sesión
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="auth-buttons">
                            <a href="/login" class="btn btn-ghost">🔐 Iniciar Sesión</a>
                            <a href="/register" class="btn btn-primary">🚀 Registrarse</a>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Menú móvil -->
                <button class="mobile-menu-btn md:hidden" onclick="toggleMobileMenu()" aria-label="Menú">
                    ☰
                </button>
            </div>
        </div>

        <!-- Menú móvil desplegable -->
        <div class="mobile-menu" id="mobile-menu">
            <div class="mobile-menu-content">
                <a href="/" class="mobile-menu-item">🏠 Inicio</a>
                <a href="/communities" class="mobile-menu-item">🌍 Comunidades</a>
                <a href="/posts" class="mobile-menu-item">📝 Posts</a>
                <?php if ($me): ?>
                    <a href="/messages" class="mobile-menu-item">💬 Mensajes</a>
                    <a href="/dashboard" class="mobile-menu-item">📊 Dashboard</a>
                    <hr class="mobile-menu-divider">
                    <form action="/logout" method="POST">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <button type="submit" class="mobile-menu-item text-red-400">🚪 Cerrar Sesión</button>
                    </form>
                <?php else: ?>
                    <a href="/login" class="mobile-menu-item">🔐 Iniciar Sesión</a>
                    <a href="/register" class="mobile-menu-item">🚀 Registrarse</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- Contenido principal -->
    <main id="main-content" class="main-wrapper">
        <?php echo $content ?? ''; ?>
    </main>

    <!-- Footer minimalista -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-left">
                    <span>&copy; <?= date('Y') ?> Sphoria. Construido para la comunidad crypto.</span>
                </div>
                <div class="footer-right">
                    <a href="/docs" class="footer-link">📚 Docs</a>
                    <a href="/support" class="footer-link">🛠️ Soporte</a>
                    <a href="/privacy" class="footer-link">🔐 Privacidad</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Toast notifications container -->
    <div id="toast-container" class="toast-container"></div>

    <!-- JavaScript optimizado -->
    <script>
        // Critical JS inline para performance
        const $ = (sel) => document.querySelector(sel);
        const $$ = (sel) => document.querySelectorAll(sel);

        // Toggle user menu
        function toggleUserMenu() {
            const menu = $('#user-menu');
            if (menu) {
                menu.classList.toggle('hidden');
            }
        }

        // Toggle mobile menu
        function toggleMobileMenu() {
            const menu = $('#mobile-menu');
            if (menu) {
                menu.classList.toggle('open');
            }
        }

        // Close menus when clicking outside
        document.addEventListener('click', (e) => {
            const userMenu = $('#user-menu');
            const userButton = $('.user-button');
            const mobileMenu = $('#mobile-menu');
            const mobileButton = $('.mobile-menu-btn');

            if (userMenu && !userButton?.contains(e.target)) {
                userMenu.classList.add('hidden');
            }

            if (mobileMenu && !mobileButton?.contains(e.target)) {
                mobileMenu.classList.remove('open');
            }
        });

        // Service Worker para PWA
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js')
                    .catch(err => console.log('SW registration failed'));
            });
        }

        // Theme toggle (persiste en localStorage)
        try {
            const theme = localStorage.getItem('theme') || 'dark';
            document.documentElement.dataset.theme = theme;
        } catch(e) {}
    </script>

    <!-- JavaScript principal (defer para performance) -->
    <script src="<?= e(asset('js/app.js')) ?>" defer></script>

    <!-- Scripts de página específicos -->
    <?php if (!empty($page_scripts)): ?>
        <?= $page_scripts ?>
    <?php endif; ?>

    <!-- Analytics (solo en producción) -->
    <?php if (config('app.env') === 'production'): ?>
    <script>
        // Google Analytics o tu servicio de analytics aquí
        console.log('Analytics loaded');
    </script>
    <?php endif; ?>
</body>
</html>

<style>
/* Estilos específicos del layout optimizado */
.header {
    background: var(--bg-secondary);
    border-bottom: 1px solid var(--border-color);
    position: sticky;
    top: 0;
    z-index: 1000;
    backdrop-filter: blur(10px);
}

.header-content {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    padding: 0.75rem 0;
}

.search-container {
    flex: 1;
    max-width: 400px;
}

.search-form {
    display: flex;
    align-items: center;
    background: var(--bg-tertiary);
    border: 1px solid var(--border-color);
    border-radius: 0.5rem;
    overflow: hidden;
}

.search-input {
    flex: 1;
    padding: 0.5rem 0.75rem;
    background: transparent;
    border: none;
    color: var(--text-primary);
    outline: none;
}

.search-input::placeholder {
    color: var(--text-secondary);
}

.search-btn {
    padding: 0.5rem;
    background: transparent;
    border: none;
    color: var(--text-secondary);
    cursor: pointer;
}

.user-dropdown {
    position: relative;
}

.user-button {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    background: transparent;
    border: none;
    color: var(--text-primary);
    cursor: pointer;
    padding: 0.5rem;
    border-radius: 0.5rem;
    transition: background 0.2s;
}

.user-button:hover {
    background: var(--bg-tertiary);
}

.user-dropdown-menu {
    position: absolute;
    right: 0;
    top: 100%;
    background: var(--bg-secondary);
    border: 1px solid var(--border-color);
    border-radius: 0.5rem;
    padding: 0.5rem;
    min-width: 200px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.5);
    z-index: 1001;
}

.user-dropdown-menu.hidden {
    display: none;
}

.dropdown-item {
    display: block;
    padding: 0.5rem 0.75rem;
    color: var(--text-primary);
    text-decoration: none;
    border-radius: 0.25rem;
    transition: background 0.2s;
    border: none;
    background: none;
    width: 100%;
    text-align: left;
    cursor: pointer;
}

.dropdown-item:hover {
    background: var(--bg-tertiary);
}

.dropdown-divider {
    border: none;
    border-top: 1px solid var(--border-color);
    margin: 0.5rem 0;
}

.mobile-menu-btn {
    display: none;
    background: none;
    border: none;
    color: var(--text-primary);
    font-size: 1.25rem;
    padding: 0.5rem;
    cursor: pointer;
}

.mobile-menu {
    display: none;
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    background: var(--bg-secondary);
    border-bottom: 1px solid var(--border-color);
    z-index: 999;
}

.mobile-menu.open {
    display: block;
}

.mobile-menu-content {
    padding: 1rem;
}

.mobile-menu-item {
    display: block;
    padding: 0.75rem;
    color: var(--text-primary);
    text-decoration: none;
    border-radius: 0.5rem;
    margin-bottom: 0.25rem;
    background: none;
    border: none;
    width: 100%;
    text-align: left;
    cursor: pointer;
    font-size: 1rem;
}

.mobile-menu-item:hover {
    background: var(--bg-tertiary);
}

.mobile-menu-divider {
    border: none;
    border-top: 1px solid var(--border-color);
    margin: 0.5rem 0;
}

.main-wrapper {
    min-height: calc(100vh - 140px);
    padding: 1rem 0;
}

.footer {
    background: var(--bg-secondary);
    border-top: 1px solid var(--border-color);
    padding: 1rem 0;
    margin-top: 2rem;
}

.footer-content {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
}

.footer-link {
    color: var(--text-secondary);
    text-decoration: none;
    margin-left: 1rem;
}

.footer-link:hover {
    color: var(--text-primary);
}

@media (max-width: 767px) {
    .mobile-menu-btn {
        display: block;
    }

    .nav-links, .search-container {
        display: none;
    }

    .footer-content {
        flex-direction: column;
        text-align: center;
    }

    .footer-link {
        margin: 0 0.5rem;
    }
}

/* Toast notifications */
.toast-container {
    position: fixed;
    top: 1rem;
    right: 1rem;
    z-index: 2000;
}
</style>