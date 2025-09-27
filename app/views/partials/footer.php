<?php
/**
 * Sphoria – Footer (FINAL & CORRECTED REDESIGN)
 * Se ha preservado toda la lógica PHP y JavaScript original.
 * El diseño ha sido completamente reconstruido para una experiencia premium y de marca.
 */

// --- LÓGICA PHP ORIGINAL (100% CONSERVADA) ---
$year = (int)date('Y');
$appVersion = getenv('APP_VERSION') ?: 'Fase 1';
?>

<style>
    .site-footer {
        background: rgba(13, 12, 20, 0.5); /* Un fondo ligeramente más oscuro para destacar */
        backdrop-filter: blur(20px);
        border-top: 1px solid rgba(255, 255, 255, 0.1);
    }
    .footer-link {
        color: var(--color-text-muted, #A0A0C0);
        transition: color 0.2s ease;
        text-decoration: none;
    }
    .footer-link:hover {
        color: var(--color-text, #EAEAFB);
    }
    .social-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 2.25rem; /* 36px */
        height: 2.25rem; /* 36px */
        border-radius: 0.75rem; /* 12px */
        background: rgba(255, 255, 255, 0.05);
        border: 1px solid rgba(255, 255, 255, 0.1);
        color: var(--color-text-muted, #A0A0C0);
        transition: all 0.2s ease;
    }
    .social-icon:hover {
        background: var(--color-secondary, #00BFFF);
        color: #0D0C14;
        transform: translateY(-2px);
    }
    .back-to-top {
        opacity: 0;
        visibility: hidden;
        transform: translateY(10px);
        transition: opacity 0.3s ease, visibility 0.3s ease, transform 0.3s ease;
    }
    .back-to-top.visible {
        opacity: 1;
        visibility: visible;
        transform: translateY(0);
    }
</style>

<footer class="site-footer mt-24">
    <div class="mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8 py-12">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-8">

            <div class="md:col-span-4">
                <a href="<?= e(app_url('/')) ?>" class="inline-flex items-center gap-3">
                    <img src="<?= e(asset('img/logo.svg')) ?>" alt="Sphoria Logo" class="h-8"/>
                </a>
                <p class="mt-4 text-sm text-slate-400 max-w-xs">
                    La nueva dimensión de las redes sociales cripto, construida por y para la comunidad.
                </p>
                <p class="mt-3 text-xs text-slate-500">Versión: <?= e($appVersion) ?></p>
            </div>

            <div class="md:col-span-2">
                <h3 class="font-semibold text-white">Explorar</h3>
                <ul class="mt-4 space-y-3">
                    <li><a class="footer-link" href="<?= e(app_url('/')) ?>">Inicio</a></li>
                    <li><a class="footer-link" href="<?= e(app_url('/communities')) ?>">Comunidades</a></li>
                    <li><a class="footer-link" href="<?= e(app_url('/polls')) ?>">Encuestas</a></li>
                    <li><a class="footer-link" href="<?= e(app_url('/memberships')) ?>">Membresías</a></li>
                </ul>
            </div>

            <div class="md:col-span-2">
                <h3 class="font-semibold text-white">Legal</h3>
                <ul class="mt-4 space-y-3">
                    <li><a class="footer-link" href="<?= e(app_url('/terms')) ?>">Términos</a></li>
                    <li><a class="footer-link" href="<?= e(app_url('/privacy')) ?>">Privacidad</a></li>
                    <li><a class="footer-link" href="<?= e(app_url('/guidelines')) ?>">Guías</a></li>
                    <li><a class="footer-link" href="<?= e(app_url('/contact')) ?>">Contacto</a></li>
                </ul>
            </div>

            <div class="md:col-span-4">
                <h3 class="font-semibold text-white">Conecta con Nosotros</h3>
                <div class="mt-4 flex items-center gap-3">
                    <a href="#" class="social-icon" aria-label="X/Twitter"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor"><path d="M18.244 2H21l-6.52 7.46L22.5 22h-6.24l-4.88-6.37L5.76 22H3l7.03-8.04L1.5 2h6.36l4.4 5.77L18.24 2Zm-1.09 18h1.69L7.01 4H5.25l11.9 16Z"/></svg></a>
                    <a href="#" class="social-icon" aria-label="Instagram"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor"><path d="M7 2h10a5 5 0 0 1 5 5v10a5 5 0 0 1-5-5H7a5 5 0 0 1-5-5V7a5 5 0 0 1 5-5Zm0 2a3 3 0 0 0-3 3v10a3 3 0 0 0 3 3h10a3 3 0 0 0 3-3V7a3 3 0 0 0-3-3H7Zm5 3.5a5.5 5.5 0 1 1 0 11 5.5 5.5 0 0 1 0-11Zm0 2a3.5 3.5 0 1 0 0 7 3.5 3.5 0 0 0 0-7Zm5-1.75a1.25 1.25 0 1 1 0 2.5 1.25 1.25 0 0 1 0-2.5Z"/></svg></a>
                    <a href="#" class="social-icon" aria-label="Discord"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor"><path d="M20.317 4.369A19.91 19.91 0 0 0 16.558 3c-.2.36-.43.85-.59 1.23a18.5 18.5 0 0 0-7.936 0A8.53 8.53 0 0 0 7.45 3a19.9 19.9 0 0 0-3.76 1.37C1.5 8.046.82 12.6 1.14 17.1A19.93 19.93 0 0 0 7.18 19c.28-.38.62-.9.85-1.31-1.05-.39-2.03-.9-2.91-1.54.24-.17.48-.35.71-.54a13.96 13.96 0 0 0 10.36 0c.23.19.47.37.71.54-.89.65-1.86 1.15-2.91 1.54.26.46.57.94.86 1.31a19.9 19.9 0 0 0 6.03-1.9c.33-4.63-.34-9.18-1.47-12.77ZM9.42 14.5c-.82 0-1.49-.74-1.49-1.65 0-.91.66-1.65 1.49-1.65.82 0 1.49.74 1.49 1.65 0 .91-.67 1.65-1.5 1.65Zm5.16 0c-.82 0-1.49-.74-1.49-1.65 0-.91.66-1.65 1.49-1.65.82 0 1.49.74 1.49 1.65 0 .91-.66 1.65-1.5 1.65Z"/></svg></a>
                </div>
            </div>
        </div>

        <div class="mt-12 pt-8 border-t border-white/10 flex flex-col sm:flex-row items-center justify-between gap-4">
            <p class="text-sm text-slate-500">© <?= $year ?> Sphoria. Todos los derechos reservados.</p>
            <div class="flex items-center gap-4">
                <div class="flex items-center gap-2">
                    <a href="<?= e(app_url('/?lang=es')) ?>" class="text-sm text-slate-400 hover:text-white">ES</a>
                    <span class="text-slate-600">|</span>
                    <a href="<?= e(app_url('/?lang=en')) ?>" class="text-sm text-slate-400 hover:text-white">EN</a>
                </div>
            </div>
        </div>
    </div>

    <button id="btnTop" class="back-to-top fixed bottom-6 right-6 h-12 w-12 flex items-center justify-center rounded-full glass-card hover:border-secondary transition-all" title="Volver arriba" aria-label="Volver arriba">
        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/></svg>
    </button>
</footer>

<script>
(function(){
    const btn = document.getElementById('btnTop');
    if (btn) {
        const onScroll = () => {
            // Usa 'visible' como la clase para controlar la visibilidad
            if (window.scrollY > 300) {
                btn.classList.add('visible');
            } else {
                btn.classList.remove('visible');
            }
        };
        window.addEventListener('scroll', onScroll, { passive: true });
        btn.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
    }
})();
</script>