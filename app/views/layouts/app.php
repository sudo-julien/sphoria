<?php
/**
 * Sphoria – Layout Base (FINAL & CORRECTED REDESIGN)
 * Se ha preservado toda la lógica PHP y JavaScript original.
 * El diseño ha sido completamente reconstruido para una experiencia inmersiva y de marca global.
 */

// --- LÓGICA PHP ORIGINAL (100% CONSERVADA) ---
$locale       = $locale ?? 'es';
$baseTitle    = 'Sphoria';
$pageTitle    = isset($title) && $title ? ($title . ' • ' . $baseTitle) : $baseTitle;
$description  = $meta_description ?? 'Sphoria: La nueva dimensión de las redes sociales cripto, construida por y para la comunidad.';
$canonicalUrl = $canonical ?? url($_SERVER['REQUEST_URI'] ?? '/');
$csrfToken    = csrf_token();
// Patrón defensivo: asegurar que $me siempre sea un array válido
$me           = (array)(current_user() ?? []);
?>
<!DOCTYPE html>
<html lang="<?= e($locale) ?>" class="h-full scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">

    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($description) ?>">
    <link rel="canonical" href="<?= e($canonicalUrl) ?>">

    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="<?= e($description) ?>">
    <meta property="og:url" content="<?= e($canonicalUrl) ?>">
    <meta property="og:site_name" content="Sphoria">
    <meta property="og:image" content="<?= e(asset('img/og-default.svg')) ?>">
    <meta name="twitter:card" content="summary_large_image">

    <!-- CSRF Token para JavaScript -->
    <meta name="csrf-token" content="<?= e($csrfToken) ?>">
    <!-- User ID para JavaScript -->
    <meta name="user-id" content="<?= e($me['id'] ?? '') ?>">

    <!-- Theme color (solo para navegadores compatibles) -->
    <meta name="theme-color" content="#0D0C14" media="(prefers-color-scheme: dark)">
    <meta name="theme-color" content="#0D0C14" media="(prefers-color-scheme: light)">

    <!-- Favicons sin sizes attribute para IE compatibility -->
    <link rel="icon" type="image/svg+xml" href="<?= e(asset('img/favicon-32.svg')) ?>">
    <link rel="icon" type="image/svg+xml" href="<?= e(asset('img/favicon-16.svg')) ?>">
    <!-- Fallback para navegadores antiguos -->
    <link rel="shortcut icon" href="<?= e(asset('img/favicon-32.svg')) ?>" type="image/svg+xml">
    <link rel="apple-touch-icon" href="<?= e(asset('img/apple-touch-icon.svg')) ?>">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="<?= e(asset('css/compatibility.css')) ?>">

    <style>
        :root {
            --color-background: #0D0C14;
            --color-primary: #8A2BE2;
            --color-secondary: #00BFFF;
            --color-text: #EAEAFB;
            --color-text-muted: #A0A0C0;
            --glass-bg: rgba(22, 21, 35, 0.5);
            --color-glow: rgba(0, 191, 255, 0.5);
            --font-sans: 'Inter', sans-serif;
        }
        html { font-family: var(--font-sans); }
        body {
            background-color: var(--color-background);
            color: var(--color-text);
            -webkit-font-smoothing: antialiased;
            -moz-osx-smoothing: grayscale;
        }
        ::selection {
            background-color: var(--color-secondary);
            color: var(--color-background);
        }
        /* Aurora Background */
        .aurora-container {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            z-index: -1; overflow: hidden; pointer-events: none;
        }
        .aurora-shape {
            position: absolute; border-radius: 50%; filter: blur(150px);
            will-change: transform;
        }
        .shape1 { background-color: var(--color-primary); width: 600px; height: 600px; top: -150px; left: -150px; opacity: 0.2; animation: move1 25s infinite alternate; }
        .shape2 { background-color: var(--color-secondary); width: 500px; height: 500px; bottom: -100px; right: -100px; opacity: 0.2; animation: move2 30s infinite alternate; }
        @keyframes move1 { from { transform: translate(0, 0) scale(1); } to { transform: translate(100px, 150px) scale(1.2); } }
        @keyframes move2 { from { transform: translate(0, 0) scale(1); } to { transform: translate(-150px, -100px) scale(0.9); } }
    </style>
    
    <meta name="csrf-token" content="<?= e($csrfToken) ?>">
</head>

<body class="min-h-screen <?= isset($body_class) ? e($body_class) : '' ?>">
    <div class="aurora-container">
        <div class="aurora-shape shape1"></div>
        <div class="aurora-shape shape2"></div>
    </div>

    <?php partial('partials/header'); ?>

    <main id="app" class="relative">
        <div class="mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8 py-6">
            <?php if (isset($___viewFile)) { include $___viewFile; } else { echo $content ?? ''; } ?>
        </div>
    </main>

    <?php partial('partials/footer'); ?>

    <div id="toasts" class="fixed inset-x-0 top-4 z-[60] flex flex-col items-center gap-2 px-4 sm:px-6 lg:px-8 pointer-events-none">
        <?php partial('partials/toasts'); ?>
    </div>

    <div id="modals" class="z-[70]">
        <?php partial('partials/modals'); ?>
    </div>

    <script>
    (function(){
        const meta = document.querySelector('meta[name="csrf-token"]');
        const csrf = meta ? meta.getAttribute('content') : '';
        // Usuario mínimo para el front (no exponer datos sensibles)
        const me = <?php if ($me && !empty($me['id'])) {
            echo json_encode([
                'id' => (string)($me['id'] ?? ''),
                'username' => (string)($me['username'] ?? 'user'),
                'membership' => (string)($me['membership'] ?? 'none'),
                'creator' => (bool)($me['creator'] ?? false),
                'verified' => (bool)($me['verified'] ?? false),
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        } else { echo 'null'; } ?>;

        window.App = Object.freeze({
            baseUrl: "<?= e(app_url('/')) ?>",
            csrf: csrf,
            me: me
        });

        // Helper fetch con CSRF y credenciales de sesión
        window.apiFetch = function(url, opts){
            opts = opts || {};
            const headers = Object.assign({
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-Token': csrf,
                'Accept': 'application/json'
            }, opts.headers || {});
            return fetch(url, Object.assign({
                method: opts.method || 'GET',
                credentials: 'same-origin',
                headers
            }, opts));
        };

        // Persistencia de preferencia de tema (oscuro por defecto)
        try {
            const theme = localStorage.getItem('theme') || 'dark';
            document.documentElement.dataset.theme = theme;
        } catch(e) {}
    })();
    </script>

    <script src="<?= e(asset('js/app.js')) ?>" defer></script>
    <script src="<?= e(asset('js/metamask.js')) ?>" defer></script>
    <script>
        // Verificar si MetaMask está disponible
        if (typeof window.ethereum !== 'undefined') {
            console.log('MetaMask está disponible');
        } else {
            console.log('MetaMask no está disponible');
        }
    </script>

    <?php if (!empty($page_scripts)): ?>
        <?= $page_scripts ?>
    <?php endif; ?>
</body>
</html>