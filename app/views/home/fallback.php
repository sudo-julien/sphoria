<?php
$title = $title ?? 'Centro de Creación — Sphoria';

// Placeholder para la función url() si este archivo se usa de forma aislada
if (!function_exists('url')) {
    function url($path) {
        // Esta es una función de ejemplo, asegúrate de que tu lógica de URL real esté disponible
        return rtrim($_SERVER['BASE_URL'] ?? '', '/') . '/' . ltrim($path, '/');
    }
}
?>

<style>
    /* --- Estilos heredados del diseño principal --- */
    :root {
        --color-background: #0D0C14;
        --color-primary: #8A2BE2;
        --color-secondary: #00BFFF;
        --color-text: #EAEAFB;
        --color-text-muted: #A0A0C0;
        --glass-bg: rgba(22, 21, 35, 0.5);
        --color-glow: rgba(0, 191, 255, 0.5);
    }
    
    /* --- Contenedor principal con fondo de rejilla animado --- */
    .creation-hub {
        min-height: 80vh;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 4rem 1.5rem;
        position: relative;
        overflow: hidden;
    }

    .creation-hub::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-image:
            linear-gradient(rgba(255,255,255,0.03) 1px, transparent 1px),
            linear-gradient(90deg, rgba(255,255,255,0.03) 1px, transparent 1px);
        background-size: 40px 40px;
        animation: pan-grid 30s linear infinite;
        z-index: 0;
    }

    @keyframes pan-grid {
      0% { background-position: 0 0; }
      100% { background-position: 40px 40px; }
    }

    .creation-hub-content {
        position: relative;
        z-index: 1;
    }

    /* --- Tarjeta de Acción Mejorada --- */
    .action-card {
        background: var(--glass-bg);
        backdrop-filter: blur(15px);
        border-radius: 2rem;
        border: 1px solid rgba(255, 255, 255, 0.1);
        padding: 2.5rem;
        text-align: center;
        transition: transform 0.3s ease, box-shadow 0.3s ease, background 0.3s ease;
        position: relative;
        overflow: hidden;
        text-decoration: none;
        color: var(--color-text);
        display: block;
    }

    .action-card::after {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        border-radius: 2rem;
        box-shadow: inset 0 0 0 2px transparent;
        transition: box-shadow 0.4s ease;
        pointer-events: none;
    }

    .action-card:hover {
        transform: translateY(-10px);
        box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
        background: rgba(30, 29, 48, 0.7);
    }
    
    .action-card:hover::after {
        box-shadow: inset 0 0 0 2px var(--color-secondary);
    }
    
    /* --- Icono (ahora es una imagen) --- */
    .action-card-icon-wrapper {
        height: 100px;
        margin-bottom: 1.5rem;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .action-card-icon {
        max-height: 100%;
        max-width: 100%;
        filter: drop-shadow(0 0 15px var(--color-glow));
        transition: transform 0.3s ease;
    }
    
    .action-card:hover .action-card-icon {
        transform: scale(1.1);
    }

    .action-card-title {
        font-size: 1.75rem;
        font-weight: 700;
        margin-bottom: 0.5rem;
    }

    .action-card-description {
        color: var(--color-text-muted);
        min-height: 50px;
    }
    
    .card-glow-effect {
        position: absolute;
        top: 0; left: 0;
        width: 200px; height: 200px;
        background: radial-gradient(circle, var(--color-glow) 0%, transparent 70%);
        opacity: 0;
        transition: opacity 0.4s ease;
        pointer-events: none;
        transform: translate(-50%, -50%);
    }

    .action-card:hover .card-glow-effect {
        opacity: 0.8;
    }

    .gradient-text {
        background: linear-gradient(90deg, var(--color-text), var(--color-secondary), var(--color-primary));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        animation: gradient-flow 8s ease infinite;
        background-size: 200% 200%;
    }

    @keyframes gradient-flow { 
        0%{background-position:0% 50%}
        50%{background-position:100% 50%}
        100%{background-position:0% 50%}
    }

    /* Clases de animación */
    .animate-on-scroll {
        opacity: 0;
        transform: translateY(20px);
        transition: opacity 0.6s ease-out, transform 0.6s ease-out;
    }
    .animate-on-scroll.is-visible {
        opacity: 1;
        transform: translateY(0);
    }
    
</style>

<div class="creation-hub">
    <div class="max-w-5xl mx-auto text-center creation-hub-content">

        <h1 class="text-5xl md:text-6xl font-bold mb-4 animate-on-scroll fade-in">
            Tu Lienzo <span class="gradient-text">Digital</span>
        </h1>

        <p class="text-xl text-slate-300 mb-16 max-w-2xl mx-auto animate-on-scroll fade-in" style="transition-delay: 200ms;">
            Aquí es donde tus ideas cobran vida. Crea, debate y da forma al ecosistema. ¿Qué vas a construir hoy?
        </p>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            
            <a href="<?= url('/posts/create') ?>" class="action-card animate-on-scroll zoom-in" style="transition-delay: 400ms;">
                <div class="card-glow-effect"></div>
                <div class="action-card-icon-wrapper">
                    <img src="<?= e(asset('img/Orbit/Creator-orbit.svg')) ?>" class="action-card-icon" alt="Crear Post">
                </div>
                <h2 class="action-card-title">Crear Post</h2>
                <p class="action-card-description">Comparte un análisis, una noticia de última hora o una idea revolucionaria. El conocimiento es poder.</p>
            </a>

            <a href="<?= url('/communities') ?>" class="action-card animate-on-scroll zoom-in" style="transition-delay: 600ms;">
                <div class="card-glow-effect"></div>
                <div class="action-card-icon-wrapper">
                    <img src="<?= e(asset('img/Orbit/Comunidades-Orbit.svg')) ?>" class="action-card-icon" alt="Explorar Comunidades">
                </div>
                <h2 class="action-card-title">Comunidades</h2>
                <p class="action-card-description">Sumérgete en los "Orbits". Encuentra tu tribu, debate sobre tus proyectos favoritos y colabora.</p>
            </a>
            
            <a href="<?= url('/polls/create') ?>" class="action-card animate-on-scroll zoom-in" style="transition-delay: 800ms;">
                <div class="card-glow-effect"></div>
                <div class="action-card-icon-wrapper">
                    <img src="<?= e(asset('img/Orbit/Votacion-Orbit.svg')) ?>" class="action-card-icon" alt="Iniciar Encuesta">
                </div>
                <h2 class="action-card-title">Iniciar Encuesta</h2>
                <p class="action-card-description">Mide el pulso de la comunidad. Propón una idea y deja que la gobernanza descentralizada decida el camino.</p>
            </a>

        </div>
    </div>
</div>

<script>
// --- TU SCRIPT ORIGINAL, 100% CONSERVADO Y FUNCIONAL ---
document.addEventListener('DOMContentLoaded', () => {
    // --- EFECTO DE LUZ EN TARJETAS ---
    document.querySelectorAll('.action-card').forEach(card => {
        const glow = card.querySelector('.card-glow-effect');
        if (glow) {
            card.addEventListener('mousemove', (e) => {
                const rect = card.getBoundingClientRect();
                const x = e.clientX - rect.left;
                const y = e.clientY - rect.top;
                glow.style.transform = `translate(${x}px, ${y}px)`;
            });
        }
    });

    // --- ANIMACIONES DE SCROLL (si no están ya globales) ---
    // Esta lógica asegura que las animaciones funcionen sin importar si
    // el script ya ha sido declarado en otra parte de la página.
    if (!window.scrollObserver) {
        window.scrollObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    window.scrollObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.1 });
    }
    
    document.querySelectorAll('.animate-on-scroll').forEach(el => {
        window.scrollObserver.observe(el);
    });
});
</script>