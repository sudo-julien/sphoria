<?php
$title = $title ?? 'Sphoria — Reddit meets Discord for Crypto';

// Cargar datos para la página principal
try {
    // Posts trending/populares
    $trending_posts = db_all(
        'SELECT p.id, p.title, p.body, p.created_at,
                u.username, u.avatar, u.verified, u.membership,
                (SELECT COUNT(*) FROM post_reactions pr WHERE pr.post_id = p.id AND pr.type = "like") as likes,
                (SELECT COUNT(*) FROM post_reactions pr WHERE pr.post_id = p.id AND pr.type = "dislike") as dislikes
         FROM posts p
         JOIN users u ON u.id = p.user_id
         ORDER BY likes DESC, p.created_at DESC
         LIMIT 10'
    );
} catch (\Exception $e) {
    $trending_posts = [];
}

try {
    // Comunidades populares
    $popular_communities = db_all(
        'SELECT c.id, c.slug, c.title, c.description, c.category, c.created_at,
                COUNT(p.id) as post_count
         FROM communities c
         LEFT JOIN posts p ON p.community_id = c.id
         GROUP BY c.id
         ORDER BY post_count DESC, c.created_at DESC
         LIMIT 8'
    );
} catch (\Exception $e) {
    $popular_communities = [];
}

// Usuario actual
$user = current_user();
?>

<div class="main-layout">
    <!-- Sidebar izquierdo - Comunidades -->
    <aside class="sidebar">
        <div class="sidebar-section">
            <h3 class="sidebar-title">🌟 Comunidades Populares</h3>
            <?php if (!empty($popular_communities)): ?>
                <?php foreach ($popular_communities as $community): ?>
                    <a href="/c/<?= e($community['slug']) ?>" class="community-item">
                        <div class="community-icon">
                            <?= e(strtoupper(substr($community['title'] ?? 'C', 0, 1))) ?>
                        </div>
                        <div>
                            <div class="font-medium"><?= e($community['title'] ?? 'Comunidad') ?></div>
                            <div class="text-xs text-secondary"><?= e($community['post_count'] ?? 0) ?> posts</div>
                        </div>
                    </a>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="text-secondary text-sm">No hay comunidades disponibles</p>
            <?php endif; ?>

            <?php if ($user): ?>
                <a href="/communities/create" class="btn btn-primary w-full mt-3">
                    ➕ Crear Comunidad
                </a>
            <?php endif; ?>
        </div>

        <?php if ($user): ?>
        <div class="sidebar-section">
            <h3 class="sidebar-title">⚡ Acciones Rápidas</h3>
            <div class="space-y-2">
                <a href="/posts/create" class="btn btn-secondary w-full">📝 Nuevo Post</a>
                <a href="/polls/create" class="btn btn-secondary w-full">📊 Nueva Encuesta</a>
                <a href="/messages" class="btn btn-ghost w-full">💬 Mensajes</a>
            </div>
        </div>
        <?php endif; ?>
    </aside>

    <!-- Contenido principal - Feed estilo Reddit -->
    <main class="main-content">
        <!-- Header de bienvenida -->
        <div class="card mb-6">
            <div class="text-center py-8">
                <h1 class="text-4xl font-bold mb-4 bg-gradient-to-r from-orange-500 to-blue-500 bg-clip-text text-transparent">
                    🌌 Bienvenido a Sphoria
                </h1>
                <p class="text-secondary text-lg mb-6">
                    La plataforma donde Reddit se encuentra con Discord para la comunidad crypto
                </p>

                <?php if (!$user): ?>
                    <div class="flex gap-3 justify-center flex-wrap">
                        <a href="/register" class="btn btn-primary">🚀 Únete Ahora</a>
                        <a href="/login" class="btn btn-secondary">🔐 Iniciar Sesión</a>
                    </div>
                <?php else: ?>
                    <div class="flex gap-3 justify-center flex-wrap">
                        <a href="/posts/create" class="btn btn-primary">✍️ Crear Post</a>
                        <a href="/communities" class="btn btn-secondary">🌍 Explorar</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Filtros de contenido -->
        <div class="card mb-4">
            <div class="flex gap-2 flex-wrap">
                <button class="btn btn-ghost active" onclick="filterPosts('trending')">🔥 Trending</button>
                <button class="btn btn-ghost" onclick="filterPosts('new')">⚡ Nuevo</button>
                <button class="btn btn-ghost" onclick="filterPosts('top')">⭐ Top</button>
                <button class="btn btn-ghost" onclick="filterPosts('hot')">🚀 Hot</button>
            </div>
        </div>

        <!-- Lista de posts estilo Reddit -->
        <div id="posts-container">
            <?php if (!empty($trending_posts)): ?>
                <?php foreach ($trending_posts as $post): ?>
                    <article class="card post-card fade-in">
                        <!-- Votos estilo Reddit -->
                        <div class="post-votes">
                            <button class="vote-btn" onclick="votePost(<?= $post['id'] ?>, 'up')" title="Upvote">
                                ⬆️
                            </button>
                            <span class="vote-count" id="votes-<?= $post['id'] ?>">
                                <?= ($post['likes'] ?? 0) - ($post['dislikes'] ?? 0) ?>
                            </span>
                            <button class="vote-btn" onclick="votePost(<?= $post['id'] ?>, 'down')" title="Downvote">
                                ⬇️
                            </button>
                        </div>

                        <!-- Contenido del post -->
                        <div class="post-content">
                            <div class="post-meta">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <div class="avatar">
                                        <?= e(strtoupper(substr($post['username'] ?? 'U', 0, 1))) ?>
                                    </div>
                                    <span class="font-medium">u/<?= e($post['username'] ?? 'usuario') ?></span>

                                    <?php if ($post['verified'] ?? false): ?>
                                        <span class="text-blue-400" title="Usuario verificado">✓</span>
                                    <?php endif; ?>

                                    <?php if ($post['membership'] ?? false): ?>
                                        <span class="px-2 py-1 bg-yellow-500/20 text-yellow-300 text-xs rounded-full">
                                            <?= e(strtoupper($post['membership'])) ?>
                                        </span>
                                    <?php endif; ?>

                                    <span class="text-tertiary">•</span>
                                    <span class="text-tertiary"><?= timeAgo($post['created_at']) ?></span>
                                </div>
                            </div>

                            <a href="/posts/<?= $post['id'] ?>" class="post-title">
                                <?= e($post['title'] ?? 'Post sin título') ?>
                            </a>

                            <div class="post-excerpt">
                                <?= e(mb_substr($post['body'] ?? '', 0, 300)) ?>
                                <?php if (mb_strlen($post['body'] ?? '') > 300): ?>...<?php endif; ?>
                            </div>

                            <!-- Acciones del post -->
                            <div class="flex items-center gap-4 text-sm text-secondary">
                                <button class="btn btn-ghost btn-sm" onclick="toggleComments(<?= $post['id'] ?>)">
                                    💬 Comentarios
                                </button>
                                <button class="btn btn-ghost btn-sm" onclick="sharePost(<?= $post['id'] ?>)">
                                    🔗 Compartir
                                </button>
                                <?php if ($user && $user['id'] == $post['user_id']): ?>
                                    <button class="btn btn-ghost btn-sm text-red-400" onclick="deletePost(<?= $post['id'] ?>)">
                                        🗑️ Eliminar
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="card text-center py-12">
                    <div class="text-6xl mb-4">🌟</div>
                    <h3 class="text-xl font-semibold mb-2">¡Sé el primero!</h3>
                    <p class="text-secondary mb-4">No hay posts aún. ¿Por qué no creas el primero?</p>
                    <?php if ($user): ?>
                        <a href="/posts/create" class="btn btn-primary">✍️ Crear Post</a>
                    <?php else: ?>
                        <a href="/register" class="btn btn-primary">🚀 Únete para participar</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Cargar más posts -->
        <div class="text-center mt-6">
            <button id="load-more" class="btn btn-secondary" onclick="loadMorePosts()">
                📄 Cargar más posts
            </button>
        </div>
    </main>

    <!-- Sidebar derecho - Info y widgets -->
    <aside class="sidebar">
        <div class="sidebar-section">
            <h3 class="sidebar-title">📊 Estadísticas</h3>
            <div class="space-y-2 text-sm">
                <div class="flex justify-between">
                    <span>👥 Usuarios:</span>
                    <span class="font-medium"><?= number_format(db_one('SELECT COUNT(*) FROM users') ?? 0) ?></span>
                </div>
                <div class="flex justify-between">
                    <span>📝 Posts:</span>
                    <span class="font-medium"><?= number_format(db_one('SELECT COUNT(*) FROM posts') ?? 0) ?></span>
                </div>
                <div class="flex justify-between">
                    <span>🌍 Comunidades:</span>
                    <span class="font-medium"><?= number_format(db_one('SELECT COUNT(*) FROM communities') ?? 0) ?></span>
                </div>
            </div>
        </div>

        <?php if (!$user): ?>
        <div class="sidebar-section">
            <h3 class="sidebar-title">🚀 Únete a Sphoria</h3>
            <p class="text-sm text-secondary mb-3">
                Crea posts, vota, comenta y construye la comunidad crypto más épica.
            </p>
            <div class="space-y-2">
                <a href="/register" class="btn btn-primary w-full">📝 Registrarse</a>
                <a href="/login" class="btn btn-secondary w-full">🔐 Iniciar Sesión</a>
            </div>
        </div>
        <?php endif; ?>

        <div class="sidebar-section">
            <h3 class="sidebar-title">🔥 Trending Topics</h3>
            <div class="space-y-2">
                <a href="/search?q=bitcoin" class="block text-orange-400 hover:text-orange-300">#Bitcoin</a>
                <a href="/search?q=ethereum" class="block text-blue-400 hover:text-blue-300">#Ethereum</a>
                <a href="/search?q=defi" class="block text-green-400 hover:text-green-300">#DeFi</a>
                <a href="/search?q=nft" class="block text-purple-400 hover:text-purple-300">#NFT</a>
                <a href="/search?q=web3" class="block text-pink-400 hover:text-pink-300">#Web3</a>
            </div>
        </div>
    </aside>
</div>

<script>
// Funciones específicas para la página principal
function votePost(postId, direction) {
    if (!postId) return;

    fetch(`/api/posts/${postId}/react`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.content || ''
        },
        body: JSON.stringify({ type: direction === 'up' ? 'like' : 'dislike' })
    })
    .then(response => response.json())
    .then(data => {
        if (data.ok) {
            // Actualizar contador de votos
            const counter = document.getElementById(`votes-${postId}`);
            if (counter && data.votes !== undefined) {
                counter.textContent = data.votes;
            }
        }
    })
    .catch(error => console.error('Error voting:', error));
}

function filterPosts(filter) {
    // Remover clase active de todos los botones
    document.querySelectorAll('.btn').forEach(btn => btn.classList.remove('active'));

    // Agregar clase active al botón clickeado
    event.target.classList.add('active');

    // Aquí implementarías la lógica de filtrado
    console.log(`Filtering posts by: ${filter}`);
}

function toggleComments(postId) {
    // Implementar sistema de comentarios
    console.log(`Toggle comments for post ${postId}`);
}

function sharePost(postId) {
    const url = `${window.location.origin}/posts/${postId}`;
    if (navigator.share) {
        navigator.share({
            title: 'Post de Sphoria',
            url: url
        });
    } else {
        navigator.clipboard.writeText(url);
        toast('¡Enlace copiado!', { type: 'success' });
    }
}

let postsPage = 1;
function loadMorePosts() {
    const button = document.getElementById('load-more');
    button.classList.add('loading');
    button.textContent = '⏳ Cargando...';

    // Simular carga (reemplazar con llamada real a la API)
    setTimeout(() => {
        button.classList.remove('loading');
        button.textContent = '📄 Cargar más posts';
        postsPage++;
    }, 1500);
}

// Utilidad para mostrar tiempo relativo
function timeAgo(dateString) {
    const date = new Date(dateString);
    const now = new Date();
    const diffInSeconds = Math.floor((now - date) / 1000);

    if (diffInSeconds < 60) return 'hace un momento';
    if (diffInSeconds < 3600) return `hace ${Math.floor(diffInSeconds / 60)}m`;
    if (diffInSeconds < 86400) return `hace ${Math.floor(diffInSeconds / 3600)}h`;
    return `hace ${Math.floor(diffInSeconds / 86400)}d`;
}
</script>

<style>
/* Estilos específicos para la página principal optimizada */
.main-layout {
    display: grid;
    grid-template-columns: 1fr;
    gap: 1rem;
    max-width: 1400px;
    margin: 0 auto;
    padding: 1rem;
}

@media (min-width: 1024px) {
    .main-layout {
        grid-template-columns: 280px 1fr 320px;
        gap: 2rem;
    }
}

.post-card {
    transition: all 0.2s ease;
}

.post-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.3);
}

.vote-count {
    font-weight: 600;
    color: var(--text-primary);
    font-size: 0.875rem;
}

.post-votes button:hover {
    transform: scale(1.1);
}

.btn.active {
    background: var(--accent-primary);
    color: white;
}

.space-y-2 > * + * {
    margin-top: 0.5rem;
}

.space-y-3 > * + * {
    margin-top: 0.75rem;
}

.w-full {
    width: 100%;
}

.btn-sm {
    padding: 0.25rem 0.5rem;
    font-size: 0.75rem;
}

/* Gradiente para el título */
.bg-gradient-to-r {
    background: linear-gradient(to right, var(--accent-primary), var(--accent-secondary));
}

.bg-clip-text {
    -webkit-background-clip: text;
    background-clip: text;
}

.text-transparent {
    color: transparent;
}
</style>