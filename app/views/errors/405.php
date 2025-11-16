<?php
// --- Funcionalidad PHP Esencial (100% CONSERVADA) ---
http_response_code(405);

// --- Helpers (Placeholders si este archivo es independiente) ---
function e($string) { return htmlspecialchars($string, ENT_QUOTES, 'UTF-8'); }
// Alinear con la convención global: todos los assets viven bajo /assets/
function asset($path) { return '/assets/' . ltrim($path, '/'); }
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <script src="https://cdn.tailwindcss.com"></script>
    <title>405 • Ruta No Válida</title>
    <style>
        /* --- ESTILOS GLOBALES DE SPHERIA --- */
        :root {
            --color-background: #0D0C14;
            --color-primary: #8A2BE2;
            --color-secondary: #00BFFF;
            --color-text: #EAEAFB;
            --color-glow: rgba(138, 43, 226, 0.5); /* Usamos un glow morado para errores */
        }

        /* --- Fondo Animado (Aurora) --- */
        body {
            background-color: var(--color-background);
            color: var(--color-text);
            position: relative;
            overflow: hidden;
        }

        .aurora-container {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 1;
        }

        .aurora-shape {
            position: absolute;
            border-radius: 50%;
            filter: blur(150px);
            opacity: 0.2;
        }

        .shape1 { background-color: var(--color-primary); width: 600px; height: 600px; top: -150px; left: -150px; animation: move1 25s infinite alternate; }
        .shape2 { background-color: #FF1493; width: 500px; height: 500px; bottom: -100px; right: -100px; animation: move2 30s infinite alternate; }

        @keyframes move1 { from { transform: translate(0, 0) scale(1); } to { transform: translate(100px, 150px) scale(1.2); } }
        @keyframes move2 { from { transform: translate(0, 0) scale(1); } to { transform: translate(-150px, -100px) scale(0.9); } }

        /* --- Contenido Principal --- */
        .content-wrapper {
            position: relative;
            z-index: 2;
            display: grid;
            place-items: center;
            min-height: 100vh;
            padding: 1.5rem;
        }

        /* --- Botón --- */
        .home-button {
            display: inline-block;
            padding: 0.8rem 2rem;
            border-radius: 99px;
            font-weight: 600;
            color: #0D0C14;
            background: linear-gradient(90deg, var(--color-primary), var(--color-secondary));
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            box-shadow: 0 0 25px var(--color-glow);
        }
        .home-button:hover {
            transform: scale(1.05);
            box-shadow: 0 0 45px var(--color-glow);
        }
    </style>
</head>
<body>
    <div class="aurora-container">
        <div class="aurora-shape shape1"></div>
        <div class="aurora-shape shape2"></div>
    </div>

    <div class="content-wrapper">
        <div class="max-w-lg text-center">
            
            <img src="<?= e(asset('img/Orbit/Sleep-Orbit.svg')) ?>" alt="Orbit, la mascota de Sphoria, indicando un error" class="mx-auto h-48 w-48 mb-8" style="filter: drop-shadow(0 0 25px var(--color-glow));">

            <h1 class="text-6xl font-bold text-white tracking-tighter">405</h1>
            <h2 class="mt-4 text-3xl font-semibold text-slate-200">Protocolo Incorrecto</h2>
            <p class="mt-4 text-slate-400 max-w-sm mx-auto">
                Has intentado acceder a esta ruta estelar de una forma no permitida. Nuestros sistemas han denegado el acceso para mantener la integridad del universo.
            </p>
            <a class="mt-10 home-button" href="/">Regresar a una Ruta Segura</a>
        </div>
    </div>
</body>
</html>