<?php
$title = $title ?? 'Sphoria — Forja el Futuro de la Web Descentralizada';
?>

<style>
    :root {
        --color-background: #0D0C14; /* Negro espacial con un toque de azul */
        --color-primary: #8A2BE2; /* Azul Violeta Intenso */
        --color-secondary: #00BFFF; /* Azul Eléctrico (DeepSkyBlue) */
        --color-text: #EAEAFB; /* Blanco lavanda, fácil de leer */
        --color-text-muted: #A0A0C0; /* Gris azulado para texto secundario */
        --color-glow: rgba(0, 191, 255, 0.5);
        --color-glow-secondary: rgba(138, 43, 226, 0.5);
        --glass-bg: rgba(22, 21, 35, 0.5); /* Fondo para efecto de cristal */
    }

    /* --- Base y Fondos --- */
    body {
        background-color: var(--color-background);
        color: var(--color-text);
        overflow-x: hidden;
    }

    .main-container {
        position: relative;
        z-index: 2;
    }
    
    #dynamic-bg {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        z-index: 1;
        background: var(--color-background);
        overflow: hidden;
    }

    .aurora-shape {
        position: absolute;
        border-radius: 50%;
        filter: blur(120px);
        opacity: 0.25;
        will-change: transform;
    }
    
    .shape1 { background-color: var(--color-primary); width: 600px; height: 600px; top: -150px; left: -150px; animation: move1 25s infinite alternate; }
    .shape2 { background-color: var(--color-secondary); width: 500px; height: 500px; bottom: -100px; right: -100px; animation: move2 30s infinite alternate; }
    .shape3 { background-color: #FF1493; width: 400px; height: 400px; bottom: 50%; right: 20%; animation: move3 20s infinite alternate; }

    @keyframes move1 { from { transform: translate(0, 0) scale(1); } to { transform: translate(100px, 150px) scale(1.2); } }
    @keyframes move2 { from { transform: translate(0, 0) scale(1); } to { transform: translate(-150px, -100px) scale(0.9); } }
    @keyframes move3 { from { transform: rotate(0deg) scale(1); } to { transform: rotate(180deg) scale(1.3); } }

    /* --- Tipografía y Títulos --- */
    .hero-title {
        font-size: clamp(2.8rem, 6vw, 5.5rem);
        font-weight: 800;
        letter-spacing: -0.04em;
        line-height: 1.1;
        text-shadow: 0 0 30px var(--color-glow-secondary);
    }
    
    .section-title {
        font-size: clamp(2.5rem, 5vw, 4rem);
        font-weight: 700;
        letter-spacing: -0.03em;
        line-height: 1.2;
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

    /* --- Botones --- */
    .cta-button {
        padding: 1rem 2.5rem;
        border-radius: 50px;
        font-weight: 700;
        font-size: 1.1rem;
        color: white;
        text-transform: uppercase;
        letter-spacing: 1px;
        background: linear-gradient(90deg, var(--color-primary), var(--color-secondary));
        border: none;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        box-shadow: 0 0 25px var(--color-glow);
    }
    .cta-button:hover {
        transform: scale(1.05) translateY(-3px);
        box-shadow: 0 0 45px var(--color-glow);
    }

    /* --- Tarjetas y Efectos --- */
    .glass-card {
        background: var(--glass-bg);
        backdrop-filter: blur(15px);
        border-radius: 2rem;
        border: 1px solid rgba(255, 255, 255, 0.1);
        padding: 2.5rem;
        transition: transform 0.3s ease, background 0.3s ease;
        will-change: transform;
    }
    
    .interactive-card {
        position: relative;
        overflow: hidden;
    }

    .interactive-card:hover {
        background: rgba(30, 29, 48, 0.7);
    }
    
    .interactive-card .card-glow {
        position: absolute;
        top: 0; left: 0;
        width: 150px; height: 150px;
        background: radial-gradient(circle, var(--color-glow) 0%, transparent 70%);
        opacity: 0;
        transition: opacity 0.3s ease;
        pointer-events: none;
    }
    
    .interactive-card:hover .card-glow {
        opacity: 1;
    }
    
    /* --- Animaciones de Scroll --- */
    .animate-on-scroll {
        opacity: 0;
        transition: opacity 1s ease-out, transform 1s ease-out;
    }
    .fade-in { transform: translateY(50px); }
    .slide-in-left { transform: translateX(-50px); }
    .slide-in-right { transform: translateX(50px); }
    .zoom-in { transform: scale(0.9); }
    
    .animate-on-scroll.is-visible {
        opacity: 1;
        transform: translate(0, 0) scale(1);
    }
</style>

<div id="dynamic-bg">
    <div class="aurora-shape shape1"></div>
    <div class="aurora-shape shape2"></div>
    <div class="aurora-shape shape3"></div>
</div>

<main class="main-container">

    <section class="min-h-screen flex items-center justify-center text-center px-4 py-24">
        <div class="max-w-4xl mx-auto">
            <img src="<?= e(asset('img/Orbit/Saludar-Orbit.svg')) ?>" alt="Orbit, la mascota de Sphoria" class="w-48 mx-auto mb-8 animate-on-scroll fade-in" style="filter: drop-shadow(0 0 25px var(--color-glow));">
            <h1 class="hero-title animate-on-scroll fade-in" style="transition-delay: 200ms;">
                La Web3 te esperaba. <span class="gradient-text">Nosotros la construimos.</span>
            </h1>
            <p class="max-w-2xl mx-auto mt-8 text-xl text-slate-300 animate-on-scroll fade-in" style="transition-delay: 400ms;">
                Sphoria no es otra red social. Es tu pasaporte a una economía de creadores descentralizada, donde tu voz tiene valor y tu comunidad tiene el poder.
            </p>
            <div class="mt-12 animate-on-scroll fade-in" style="transition-delay: 600ms;">
                <a href="/register" class="cta-button">Ingresa al Ecosistema</a>
            </div>
        </div>
    </section>

    <section class="py-24 px-4">
        <div class="max-w-6xl mx-auto grid lg:grid-cols-2 gap-16 items-center">
            <div class="animate-on-scroll slide-in-left">
                <h2 class="section-title">El Caos es Temporal.<br><span class="gradient-text">La Comunidad es Eterna.</span></h2>
                <p class="mt-6 text-lg text-slate-300">El espacio cripto está lleno de ruido. Proyectos que prometen la luna y entregan poco. Sphoria nace para cambiar eso. Creamos un santuario de información curada, debate inteligente y colaboración genuina, todo gobernado por la propia comunidad a través de la tecnología blockchain.</p>
                <p class="mt-4 text-lg text-slate-300">Nuestra misión es devolverle el poder a los usuarios y creadores, permitiéndoles monetizar su pasión y conocimiento sin intermediarios.</p>
            </div>
            <div class="animate-on-scroll zoom-in">
                <div class="glass-card">
                    <img src="<?= e(asset('img/Orbit/TraderBitcoin-orbit.svg')) ?>" alt="Orbit analizando el futuro cripto" class="w-full">
                </div>
            </div>
        </div>
    </section>

    <section class="py-24 px-4">
        <div class="max-w-6xl mx-auto text-center">
            <h2 class="section-title animate-on-scroll fade-in">Tu Viaje en Tres Simples Fases</h2>
            <div class="grid md:grid-cols-3 gap-8 mt-16">
                <div class="glass-card text-center animate-on-scroll fade-in" style="transition-delay: 200ms;">
                    <img src="<?= e(asset('img/Orbit/Creator-orbit.svg')) ?>" class="h-32 mx-auto mb-6" alt="">
                    <h3 class="text-2xl font-bold mb-2">1. CREA</h3>
                    <p class="text-slate-300">Aporta valor. Publica análisis, arte, memes o inicia debates. Construye tu reputación y tu audiencia en una comunidad que premia la calidad.</p>
                </div>
                <div class="glass-card text-center animate-on-scroll fade-in" style="transition-delay: 400ms;">
                    <img src="<?= e(asset('img/Orbit/Votacion-Orbit.svg')) ?>" class="h-32 mx-auto mb-6" alt="">
                    <h3 class="text-2xl font-bold mb-2">2. INFLUYE</h3>
                    <p class="text-slate-300">Participa en la gobernanza. Vota en encuestas que moldean el futuro de tu comunidad y de la plataforma. Tu voz es tu poder.</p>
                </div>
                <div class="glass-card text-center animate-on-scroll fade-in" style="transition-delay: 600ms;">
                    <img src="<?= e(asset('img/Orbit/Tesoro-Orbit.svg')) ?>" class="h-32 mx-auto mb-6" alt="">
                    <h3 class="text-2xl font-bold mb-2">3. GANA</h3>
                    <p class="text-slate-300">Cosecha las recompensas. Tu actividad, influencia y contenido de calidad te generan ingresos pasivos a través del token $SPHE.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="py-24 px-4">
        <div class="max-w-6xl mx-auto">
            <h2 class="section-title text-center animate-on-scroll fade-in">Un Arsenal de Herramientas Descentralizadas</h2>
            <div class="grid md:grid-cols-2 gap-8 mt-16">
                <div class="glass-card interactive-card animate-on-scroll slide-in-left">
                    <div class="card-glow"></div>
                    <img src="<?= e(asset('img/Orbit/Podcast-Orbit.svg')) ?>" class="h-20 mb-4" alt="">
                    <h3 class="text-2xl font-bold mb-2">Comunidades Autónomas</h3>
                    <p class="text-slate-300">Crea o únete a "Orbits", comunidades temáticas con sus propias reglas, tesorería y sistema de gobernanza.</p>
                </div>
                <div class="glass-card interactive-card animate-on-scroll slide-in-right">
                    <div class="card-glow"></div>
                    <img src="<?= e(asset('img/Orbit/Diamon-Orbit.svg')) ?>" class="h-20 mb-4" alt="">
                    <h3 class="text-2xl font-bold mb-2">Tokenomics Robusto ($SPHE)</h3>
                    <p class="text-slate-300">Nuestro token es el corazón del ecosistema. Úsalo para staking, gobernanza, propinas a creadores y acceso a funciones premium.</p>
                </div>
                <div class="glass-card interactive-card animate-on-scroll slide-in-left">
                    <div class="card-glow"></div>
                    <img src="<?= e(asset('img/Orbit/Casino-Orbit.svg')) ?>" class="h-20 mb-4" alt="">
                    <h3 class="text-2xl font-bold mb-2">Gamificación y Recompensas</h3>
                    <p class="text-slate-300">Sube de nivel, gana insignias y desbloquea beneficios. Cada interacción cuenta y es recompensada.</p>
                </div>
                <div class="glass-card interactive-card animate-on-scroll slide-in-right">
                    <div class="card-glow"></div>
                    <img src="<?= e(asset('img/Orbit/Dinero-Orbit.svg')) ?>" class="h-20 mb-4" alt="">
                    <h3 class="text-2xl font-bold mb-2">Mercado de Creadores</h3>
                    <p class="text-slate-300">Un futuro marketplace para vender contenido exclusivo, NFTs y servicios directamente a tu comunidad, sin comisiones abusivas.</p>
                </div>
            </div>
        </div>
    </section>
    
    <section class="py-32 px-4 text-center">
        <div class="max-w-4xl mx-auto">
            <h2 class="text-5xl font-bold animate-on-scroll fade-in">Tu Legado Digital Comienza Hoy.</h2>
            <p class="text-xl text-slate-300 mt-6 max-w-2xl mx-auto animate-on-scroll fade-in" style="transition-delay: 200ms;">
                No seas un espectador en la revolución Web3. Sé un arquitecto. Únete a Sphoria y empieza a construir.
            </p>
            <div class="mt-12 animate-on-scroll zoom-in" style="transition-delay: 400ms;">
                <a href="/register" class="cta-button text-lg">Reclamar mi Lugar</a>
            </div>
        </div>
    </section>

</main>

<script>
document.addEventListener('DOMContentLoaded', () => {
    // --- ANIMACIONES DE SCROLL ---
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.1 });

    document.querySelectorAll('.animate-on-scroll').forEach(el => {
        observer.observe(el);
    });

    // --- EFECTO DE LUZ EN TARJETAS INTERACTIVAS ---
    const interactiveCards = document.querySelectorAll('.interactive-card');
    interactiveCards.forEach(card => {
        const glow = card.querySelector('.card-glow');
        if (glow) {
            card.addEventListener('mousemove', (e) => {
                const rect = card.getBoundingClientRect();
                const x = e.clientX - rect.left;
                const y = e.clientY - rect.top;
                
                glow.style.transform = `translate(${x - glow.offsetWidth / 2}px, ${y - glow.offsetHeight / 2}px)`;
            });
        }
    });
});
</script>