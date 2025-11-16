<?php
$title = $title ?? 'Sphoria — Tu Comunidad Crypto Social';
?>

<style>
    :root {
        --bg-primary: #0A0B0E;
        --bg-secondary: #131418;
        --bg-card: rgba(20, 21, 26, 0.8);
        --accent-primary: #8B5CF6;
        --accent-secondary: #06B6D4;
        --text-primary: #F3F4F6;
        --text-secondary: #9CA3AF;
        --border-color: rgba(255, 255, 255, 0.08);
        --shadow-glow: 0 0 50px rgba(139, 92, 246, 0.3);
    }

    /* Diseño Base Mejorado */
    body {
        background: var(--bg-primary);
        color: var(--text-primary);
        font-family: 'Inter', system-ui, sans-serif;
    }

    /* Hero Section Mejorada */
    .hero-section {
        min-height: 90vh;
        display: flex;
        align-items: center;
        position: relative;
        overflow: hidden;
        background: radial-gradient(ellipse at center top, rgba(139, 92, 246, 0.15), transparent 70%);
    }

    .hero-bg-animation {
        position: absolute;
        inset: 0;
        background-image: 
            radial-gradient(circle at 20% 50%, rgba(139, 92, 246, 0.2) 0%, transparent 50%),
            radial-gradient(circle at 80% 80%, rgba(6, 182, 212, 0.2) 0%, transparent 50%);
        animation: bgFloat 20s ease-in-out infinite;
    }

    @keyframes bgFloat {
        0%, 100% { transform: translateY(0) scale(1); }
        50% { transform: translateY(-20px) scale(1.05); }
    }

    /* Cards Mejoradas con Imágenes Grandes */
    .post-card {
        background: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: 16px;
        overflow: hidden;
        transition: all 0.3s ease;
        height: 100%;
    }

    .post-card:hover {
        transform: translateY(-4px);
        box-shadow: var(--shadow-glow);
        border-color: var(--accent-primary);
    }

    .post-card-image {
        width: 100%;
        height: 280px;
        object-fit: cover;
        transition: transform 0.3s ease;
    }

    .post-card:hover .post-card-image {
        transform: scale(1.05);
    }

    .post-card-content {
        padding: 1.5rem;
    }

    /* Community Cards con Imágenes Grandes */
    .community-card {
        background: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: 20px;
        overflow: hidden;
        transition: all 0.3s ease;
        position: relative;
    }

    .community-card-image {
        width: 100%;
        height: 200px;
        object-fit: cover;
    }

    .community-card-overlay {
        position: absolute;
        inset: 0;
        background: linear-gradient(to top, rgba(0,0,0,0.8) 0%, transparent 60%);
        display: flex;
        flex-direction: column;
        justify-content: flex-end;
        padding: 1.5rem;
        color: white;
    }

    /* Botón de Acción Mejorado */
    .action-button {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.75rem 1.5rem;
        background: var(--accent-primary);
        color: white;
        border-radius: 12px;
        font-weight: 600;
        transition: all 0.3s ease;
        border: none;
        cursor: pointer;
    }

    .action-button:hover {
        background: var(--accent-secondary);
        transform: translateY(-2px);
        box-shadow: 0 10px 25px rgba(139, 92, 246, 0.3);
    }

    /* Menú de 3 puntos mejorado */
    .post-menu {
        position: relative;
    }

    .post-menu-button {
        background: none;
        border: none;
        color: var(--text-secondary);
        padding: 0.5rem;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .post-menu-button:hover {
        background: rgba(255, 255, 255, 0.1);
        color: var(--text-primary);
    }

    .post-menu-dropdown {
        position: absolute;
        right: 0;
        top: 100%;
        margin-top: 0.5rem;
        background: var(--bg-secondary);
        border: 1px solid var(--border-color);
        border-radius: 12px;
        padding: 0.5rem;
        min-width: 200px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
        display: none;
        z-index: 50;
    }

    .post-menu-dropdown.active {
        display: block;
    }

    .post-menu-item {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.75rem 1rem;
        border-radius: 8px;
        color: var(--text-secondary);
        text-decoration: none;
        transition: all 0.2s ease;
        cursor: pointer;
        border: none;
        background: none;
        width: 100%;
        text-align: left;
    }

    .post-menu-item:hover {
        background: rgba(139, 92, 246, 0.1);
        color: var(--accent-primary);
    }

    .post-menu-item.danger {
        color: #EF4444;
    }

    .post-menu-item.danger:hover {
        background: rgba(239, 68, 68, 0.1);
    }

    /* Sistema de Encuestas Integrado */
    .poll-container {
        background: rgba(139, 92, 246, 0.1);
        border: 1px solid rgba(139, 92, 246, 0.3);
        border-radius: 12px;
        padding: 1.5rem;
        margin-top: 1rem;
    }

    .poll-question {
        font-size: 1.125rem;
        font-weight: 600;
        margin-bottom: 1rem;
        color: var(--text-primary);
    }

    .poll-option {
        background: var(--bg-secondary);
        border: 2px solid transparent;
        border-radius: 10px;
        padding: 1rem;
        margin-bottom: 0.75rem;
        cursor: pointer;
        transition: all 0.2s ease;
        position: relative;
        overflow: hidden;
    }

    .poll-option:hover {
        border-color: var(--accent-primary);
        transform: translateX(4px);
    }

    .poll-option.selected {
        border-color: var(--accent-primary);
        background: rgba(139, 92, 246, 0.1);
    }

    .poll-progress {
        position: absolute;
        left: 0;
        top: 0;
        height: 100%;
        background: linear-gradient(90deg, rgba(139, 92, 246, 0.2), rgba(139, 92, 246, 0.1));
        transition: width 0.5s ease;
    }

    .poll-option-content {
        position: relative;
        z-index: 1;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .poll-bet-input {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        margin-top: 1rem;
        padding: 0.75rem;
        background: var(--bg-secondary);
        border-radius: 10px;
    }

    .poll-bet-input input {
        background: transparent;
        border: none;
        color: var(--text-primary);
        font-size: 1rem;
        width: 100px;
        outline: none;
    }

    .poll-timer {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        color: var(--accent-secondary);
        font-size: 0.875rem;
        margin-top: 1rem;
    }

    /* Responsive mejorado */
    @media (max-width: 768px) {
        .post-card-image {
            height: 200px;
        }
        
        .community-card-image {
            height: 150px;
        }
    }
</style>

<div class="min-h-screen bg-gradient-to-b from-gray-900 via-purple-900/10 to-gray-900">
    <!-- Hero Section Mejorada -->
    <section class="hero-section">
        <div class="hero-bg-animation"></div>
        <div class="container mx-auto px-4 relative z-10">
            <div class="max-w-4xl mx-auto text-center">
                <h1 class="text-5xl md:text-7xl font-bold mb-6 bg-gradient-to-r from-purple-400 to-cyan-400 bg-clip-text text-transparent">
                    Bienvenido a Sphoria
                </h1>
                <p class="text-xl md:text-2xl text-gray-300 mb-8">
                    La red social crypto donde tus posts valen dinero real
                </p>
                <div class="flex flex-col sm:flex-row gap-4 justify-center">
                    <a href="/communities" class="action-button text-lg">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        Explorar Comunidades
                    </a>
                    <a href="/register" class="action-button bg-cyan-500 hover:bg-cyan-600 text-lg">
                        Crear Cuenta Gratis
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Posts Destacados con Imágenes Grandes -->
    <section class="py-16 px-4">
        <div class="container mx-auto">
            <h2 class="text-3xl font-bold mb-8">Posts Trending 🔥</h2>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($promoted_posts ?? [] as $post): ?>
                <article class="post-card">
                    <!-- Imagen Grande -->
                    <div class="relative overflow-hidden">
                        <img src="<?= $post['image'] ?? '/assets/img/default-post.jpg' ?>" 
                             alt="<?= e($post['title']) ?>"
                             class="post-card-image">
                        
                        <!-- Badge de Promocionado -->
                        <?php if ($post['is_promoted']): ?>
                        <div class="absolute top-4 left-4">
                            <span class="px-3 py-1 bg-gradient-to-r from-purple-500 to-pink-500 text-white text-xs font-bold rounded-full">
                                PROMOCIONADO
                            </span>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="post-card-content">
                        <!-- Header del Post -->
                        <div class="flex items-start justify-between mb-3">
                            <div class="flex items-center gap-3">
                                <img src="<?= $post['user_avatar'] ?? '/assets/img/avatar-default.svg' ?>" 
                                     alt="<?= e($post['username']) ?>"
                                     class="w-10 h-10 rounded-full">
                                <div>
                                    <h4 class="font-semibold"><?= e($post['username']) ?></h4>
                                    <p class="text-xs text-gray-400"><?= timeAgo($post['created_at']) ?></p>
                                </div>
                            </div>
                            
                            <!-- Menú de 3 puntos -->
                            <div class="post-menu">
                                <button class="post-menu-button" onclick="togglePostMenu(<?= $post['id'] ?>)">
                                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z"/>
                                    </svg>
                                </button>
                                <div class="post-menu-dropdown" id="menu-<?= $post['id'] ?>">
                                    <button class="post-menu-item" onclick="createPoll(<?= $post['id'] ?>)">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                                        </svg>
                                        Crear Encuesta
                                    </button>
                                    <button class="post-menu-item" onclick="promotePost(<?= $post['id'] ?>)">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                        </svg>
                                        Promocionar
                                    </button>
                                    <button class="post-menu-item">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m9.032 4.026a9.001 9.001 0 10-13.432 0M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        </svg>
                                        Compartir
                                    </button>
                                    <?php if (auth_check() && auth_user_id() == $post['user_id']): ?>
                                    <button class="post-menu-item danger" onclick="deletePost(<?= $post['id'] ?>)">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                        Eliminar
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Contenido -->
                        <h3 class="text-xl font-semibold mb-2"><?= e($post['title']) ?></h3>
                        <p class="text-gray-400 mb-4 line-clamp-2"><?= e($post['body']) ?></p>
                        
                        <!-- Poll si existe -->
                        <?php if (!empty($post['poll'])): ?>
                        <div class="poll-container">
                            <h4 class="poll-question"><?= e($post['poll']['question']) ?></h4>
                            
                            <div class="poll-option" onclick="selectPollOption(<?= $post['poll']['id'] ?>, 'A')">
                                <div class="poll-progress" style="width: <?= $post['poll']['percent_a'] ?>%"></div>
                                <div class="poll-option-content">
                                    <span><?= e($post['poll']['option_a']) ?></span>
                                    <span class="font-bold"><?= $post['poll']['percent_a'] ?>%</span>
                                </div>
                            </div>
                            
                            <div class="poll-option" onclick="selectPollOption(<?= $post['poll']['id'] ?>, 'B')">
                                <div class="poll-progress" style="width: <?= $post['poll']['percent_b'] ?>%"></div>
                                <div class="poll-option-content">
                                    <span><?= e($post['poll']['option_b']) ?></span>
                                    <span class="font-bold"><?= $post['poll']['percent_b'] ?>%</span>
                                </div>
                            </div>
                            
                            <?php if ($post['poll']['type'] === 'paid'): ?>
                            <div class="poll-bet-input">
                                <span class="text-sm text-gray-400">Apostar:</span>
                                <input type="number" placeholder="0.00" min="0.01" step="0.01">
                                <span class="text-purple-400">MATIC</span>
                            </div>
                            <?php endif; ?>
                            
                            <div class="poll-timer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <span>Termina en: <?= timeRemaining($post['poll']['ends_at']) ?></span>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Acciones -->
                        <div class="flex items-center justify-between mt-4 pt-4 border-t border-gray-800">
                            <div class="flex items-center gap-4">
                                <button class="flex items-center gap-2 text-gray-400 hover:text-purple-400 transition-colors">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                                    </svg>
                                    <span><?= formatNumber($post['likes']) ?></span>
                                </button>
                                <button class="flex items-center gap-2 text-gray-400 hover:text-cyan-400 transition-colors">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                                    </svg>
                                    <span><?= formatNumber($post['comments']) ?></span>
                                </button>
                            </div>
                            <span class="text-sm text-gray-500"><?= formatNumber($post['views']) ?> vistas</span>
                        </div>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Comunidades Destacadas -->
    <section class="py-16 px-4 bg-gray-900/50">
        <div class="container mx-auto">
            <h2 class="text-3xl font-bold mb-8">Comunidades Activas 🚀</h2>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <?php foreach ($top_communities ?? [] as $community): ?>
                <div class="community-card">
                    <img src="<?= $community['image'] ?? '/assets/img/community-default.jpg' ?>" 
                         alt="<?= e($community['title']) ?>"
                         class="community-card-image">
                    <div class="community-card-overlay">
                        <h3 class="text-xl font-bold mb-1"><?= e($community['title']) ?></h3>
                        <p class="text-sm text-gray-300 mb-3"><?= formatNumber($community['members']) ?> miembros</p>
                        <a href="/c/<?= $community['slug'] ?>" class="action-button w-full justify-center">
                            Unirse
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
</div>

<script>
// Funciones mejoradas para el menú y las interacciones
function togglePostMenu(postId) {
    const menu = document.getElementById(`menu-${postId}`);
    const allMenus = document.querySelectorAll('.post-menu-dropdown');
    
    // Cerrar todos los otros menús
    allMenus.forEach(m => {
        if (m !== menu) m.classList.remove('active');
    });
    
    menu.classList.toggle('active');
}

// Cerrar menús al hacer click fuera
document.addEventListener('click', function(e) {
    if (!e.target.closest('.post-menu')) {
        document.querySelectorAll('.post-menu-dropdown').forEach(menu => {
            menu.classList.remove('active');
        });
    }
});

// Función para crear encuesta en un post
async function createPoll(postId) {
    // Abrir modal para crear encuesta
    openPollModal(postId);
}

// Función para promocionar post
async function promotePost(postId) {
    // Abrir modal de promoción
    openPromotionModal(postId);
}

// Función para seleccionar opción en encuesta
async function selectPollOption(pollId, option) {
    // Lógica para votar en encuesta
    console.log('Votando en encuesta', pollId, 'opción', option);
}

// Helpers
function formatNumber(num) {
    if (num >= 1000000) return (num / 1000000).toFixed(1) + 'M';
    if (num >= 1000) return (num / 1000).toFixed(1) + 'K';
    return num.toString();
}

function timeAgo(date) {
    // Implementar lógica de tiempo relativo
    return 'hace 2h';
}

function timeRemaining(endDate) {
    // Implementar lógica de tiempo restante
    return '2 días, 14 horas';
}
</script>
