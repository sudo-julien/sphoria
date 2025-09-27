<?php
/**
 * Sphoria – Landing Page Principal (FINAL & CORRECTED REDESIGN)
 * Se ha preservado toda la lógica PHP y la funcionalidad.
 * El diseño ha sido completamente reconstruido para una experiencia inmersiva y de marca.
 */

$title = $title ?? 'Sphoria - La Nueva Dimensión de las Redes Sociales Cripto';

// --- Datos de ejemplo (para que el diseño se vea completo) ---
$user = $user ?? null; // o ['username' => 'testuser'] para ver la vista de usuario logueado
$stats = $stats ?? ['total_users' => 12530, 'total_posts' => 89402, 'total_communities' => 1402, 'total_polls' => 15321];
$communities = $communities ?? [
    ['title' => 'Traders de Solana', 'slug' => 'solana-traders', 'description' => 'Análisis, noticias y estrategias para el ecosistema de Solana.', 'category' => 'SOL'],
    ['title' => 'NFT Artists Guild', 'slug' => 'nft-artists', 'description' => 'Un espacio para artistas digitales, coleccionistas y entusiastas de los NFTs.', 'category' => 'NFTS'],
    ['title' => 'DeFi Degens Zone', 'slug' => 'defi-degens', 'description' => 'Explorando los protocolos más arriesgados y con mayor potencial de DeFi.', 'category' => 'DEFI'],
    ['title' => 'Bitcoin Maximalists', 'slug' => 'btc-maxis', 'description' => 'Discusión y análisis desde la perspectiva de la red más segura y descentralizada.', 'category' => 'BTC'],
];
$promoted_posts = $promoted_posts ?? [
    ['id' => 1, 'title' => 'Análisis Técnico Semanal: ¿BTC a 100k?', 'body' => 'Revisamos los indicadores clave y las proyecciones de precio para Bitcoin en el próximo trimestre...', 'username' => 'CryptoAnalyst', 'avatar' => null, 'verified' => true, 'membership' => 'DIAMANTE', 'created_at' => '2025-09-25', 'views' => 12500, 'likes' => 2300],
    ['id' => 2, 'title' => 'El Futuro del Gaming en Web3 es Ahora', 'body' => 'Exploramos los 5 proyectos de gaming con mayor potencial de adopción masiva en la blockchain...', 'username' => 'Web3Gamer', 'avatar' => 'avatar1.png', 'verified' => true, 'membership' => 'ORO', 'created_at' => '2025-09-24', 'views' => 9800, 'likes' => 1800],
];
$popular_posts = $popular_posts ?? $promoted_posts; // Usamos los mismos datos para el ejemplo
?>

<style>
    :root {
        --color-background: #0D0C14;
        --color-primary: #8A2BE2;
        --color-secondary: #00BFFF;
        --color-text: #EAEAFB;
        --color-text-muted: #A0A0C0;
        --glass-bg: rgba(22, 21, 35, 0.5);
        --color-glow: rgba(0, 191, 255, 0.5);
    }
    .glass-card { background: var(--glass-bg); backdrop-filter: blur(15px); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 1.5rem; }
    .form-button { display: inline-flex; align-items: center; justify-content: center; padding: 0.8rem 2rem; border-radius: 99px; font-weight: 600; transition: all 0.2s ease; border: none; cursor: pointer; }
    .form-button-primary { background: linear-gradient(90deg, var(--color-primary), var(--color-secondary)); color: #0D0C14; }
    .form-button-primary:hover { transform: scale(1.05); box-shadow: 0 0 25px var(--color-glow); }
    .form-button-secondary { background: rgba(255, 255, 255, 0.08); border: 1px solid rgba(255, 255, 255, 0.1); color: var(--color-text); }
    .form-button-secondary:hover { background: rgba(255, 255, 255, 0.15); }
    .gradient-text { background: linear-gradient(90deg, var(--color-secondary), var(--color-primary)); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
    .animate-on-scroll { opacity: 0; transform: translateY(30px); transition: opacity 0.8s, transform 0.8s; }
    .animate-on-scroll.is-visible { opacity: 1; transform: translateY(0); }
</style>

<section class="relative min-h-screen flex items-center justify-center text-center overflow-hidden">
    <div class="absolute inset-0 z-0">
        <div class="absolute top-0 left-0 w-full h-full bg-gradient-to-b from-slate-900 to-[var(--color-background)]"></div>
        <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2">
            <div class="absolute -translate-x-[40%] -translate-y-[20%] w-[800px] h-[800px] rounded-full bg-[var(--color-primary)] opacity-20 blur-[150px]"></div>
            <div class="absolute translate-x-[40%] translate-y-[20%] w-[700px] h-[700px] rounded-full bg-[var(--color-secondary)] opacity-20 blur-[150px]"></div>
        </div>
    </div>
    <div class="relative z-10 mx-auto max-w-4xl px-4">
        <img src="<?= e(asset('img/logo.svg')) ?>" class="mx-auto h-24 mb-8 animate-on-scroll" alt="Logo de Sphoria">
        <h1 class="text-5xl md:text-7xl font-extrabold text-white leading-tight tracking-tighter mb-6 animate-on-scroll" style="transition-delay: 100ms;">
            La Red Social <span class="gradient-text">Construida por la Comunidad</span>
        </h1>
        <p class="text-lg md:text-xl text-slate-400 max-w-2xl mx-auto mb-10 animate-on-scroll" style="transition-delay: 200ms;">
            Sphoria es el punto de encuentro para entusiastas cripto donde tus ideas, votos y contenido no solo se escuchan, sino que generan valor real.
        </p>
        <div class="flex flex-wrap justify-center gap-4 animate-on-scroll" style="transition-delay: 300ms;">
            <?php if ($user): ?>
                <a href="/communities" class="form-button form-button-primary">Explorar Ecosistema</a>
                <a href="/posts/create" class="form-button form-button-secondary">Crear Contenido</a>
            <?php else: ?>
                <a href="/register" class="form-button form-button-primary">Únete a la Revolución</a>
                <a href="/communities" class="form-button form-button-secondary">Explorar sin cuenta</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="py-16">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <div class="glass-card text-center animate-on-scroll"><div class="text-4xl font-bold gradient-text"><?= number_format($stats['total_users']) ?></div><div class="text-slate-400 mt-1">Miembros</div></div>
            <div class="glass-card text-center animate-on-scroll" style="transition-delay: 100ms;"><div class="text-4xl font-bold gradient-text"><?= number_format($stats['total_posts']) ?></div><div class="text-slate-400 mt-1">Publicaciones</div></div>
            <div class="glass-card text-center animate-on-scroll" style="transition-delay: 200ms;"><div class="text-4xl font-bold gradient-text"><?= number_format($stats['total_communities']) ?></div><div class="text-slate-400 mt-1">Comunidades</div></div>
            <div class="glass-card text-center animate-on-scroll" style="transition-delay: 300ms;"><div class="text-4xl font-bold gradient-text"><?= number_format($stats['total_polls']) ?></div><div class="text-slate-400 mt-1">Decisiones Tomadas</div></div>
        </div>
    </div>
</section>

<section class="py-24">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-16">
            <h2 class="text-4xl md:text-5xl font-bold text-white">Un Ecosistema, Infinitas Posibilidades</h2>
            <p class="mt-4 text-lg text-slate-400 max-w-3xl mx-auto">Más que una red social, Sphoria es un conjunto de herramientas para la nueva economía digital.</p>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <div class="glass-card p-8 text-center animate-on-scroll"><img src="<?= e(asset('img/Orbit/Comunidades-Orbit.svg')) ?>" class="h-24 mx-auto mb-6" alt=""><h3 class="text-xl font-bold text-white mb-2">Comunidades Soberanas</h3><p class="text-slate-400">Crea o únete a "Orbits", espacios descentralizados con sus propias reglas y tesorerías.</p></div>
            <div class="glass-card p-8 text-center animate-on-scroll" style="transition-delay: 150ms;"><img src="<?= e(asset('img/Orbit/Votacion-Orbit.svg')) ?>" class="h-24 mx-auto mb-6" alt=""><h3 class="text-xl font-bold text-white mb-2">Gobernanza Real</h3><p class="text-slate-400">Tu voz cuenta. Participa en encuestas que definen el futuro de tus comunidades y de la plataforma.</p></div>
            <div class="glass-card p-8 text-center animate-on-scroll" style="transition-delay: 300ms;"><img src="<?= e(asset('img/Orbit/Tesoro-Orbit.svg')) ?>" class="h-24 mx-auto mb-6" alt=""><h3 class="text-xl font-bold text-white mb-2">Recompensas por Contribuir</h3><p class="text-slate-400">Gana tokens $SPHE por crear contenido de calidad, participar activamente y aportar valor.</p></div>
        </div>
    </div>
</section>

<?php if (!empty($communities)): ?>
<section class="py-24 bg-slate-900/50">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-16">
            <h2 class="text-4xl md:text-5xl font-bold text-white">Universos en Expansión</h2>
            <p class="mt-4 text-lg text-slate-400 max-w-3xl mx-auto">Explora algunas de las comunidades más activas y vibrantes del ecosistema Sphoria.</p>
        </div>
        <div class="grid md:grid-cols-2 lg:grid-cols-4 gap-6">
            <?php foreach (array_slice($communities, 0, 4) as $index => $community): ?>
                <a href="/communities/<?= e($community['slug'] ?? '') ?>" class="glass-card p-6 group hover:border-secondary transition-colors duration-300 animate-on-scroll" style="transition-delay: <?= $index * 100 ?>ms;">
                    <div class="flex items-center gap-4 mb-4">
                        <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-primary to-secondary flex items-center justify-center text-white font-bold text-xl flex-shrink-0"><?= e(strtoupper(substr($community['title'] ?? 'C', 0, 1))) ?></div>
                        <div><h4 class="font-bold text-white group-hover:text-secondary transition-colors truncate"><?= e($community['title'] ?? 'Comunidad') ?></h4><span class="px-2 py-1 bg-primary/20 text-primary text-xs rounded-full"><?= e($community['category'] ?? 'General') ?></span></div>
                    </div>
                    <p class="text-sm text-slate-400 line-clamp-2"><?= e($community['description'] ?? 'Una comunidad increíble para conectar y aprender') ?></p>
                </a>
            <?php endforeach; ?>
        </div>
        <div class="text-center mt-12">
            <a href="/communities" class="form-button form-button-secondary">Ver Todas las Comunidades</a>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if (!empty($promoted_posts)): ?>
<section class="py-24">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-16">
            <h2 class="text-4xl md:text-5xl font-bold text-white">Últimas Transmisiones</h2>
            <p class="mt-4 text-lg text-slate-400 max-w-3xl mx-auto">Descubre el contenido más relevante y popular que está impulsando la conversación en Sphoria.</p>
        </div>
        <div class="grid md:grid-cols-2 gap-8">
            <?php foreach (array_slice($promoted_posts, 0, 2) as $index => $post): ?>
                <a href="/posts/<?= $post['id'] ?>" class="glass-card p-6 group hover:border-secondary transition-colors duration-300 animate-on-scroll" style="transition-delay: <?= $index * 100 ?>ms;">
                    <div class="flex items-start justify-between gap-4 mb-4">
                        <div class="flex items-center gap-3">
                            <img src="<?= e(asset('uploads/avatars/' . ($post['avatar'] ?? 'default.png'))) ?>" alt="<?= e($post['username']) ?>" class="w-10 h-10 rounded-full object-cover">
                            <div>
                                <span class="font-semibold text-white">@<?= e($post['username']) ?></span>
                                <div class="text-xs text-slate-400"><?= date('j M, Y', strtotime($post['created_at'])) ?></div>
                            </div>
                        </div>
                        <div class="text-xs font-semibold px-2 py-1 rounded-md bg-amber-500/20 text-amber-300">PROMO</div>
                    </div>
                    <h4 class="text-xl font-bold text-white mb-2 group-hover:text-secondary transition-colors line-clamp-2"><?= e($post['title'] ?? 'Post sin título') ?></h4>
                    <p class="text-slate-400 text-sm mb-4 line-clamp-3"><?= e(strip_tags($post['body'] ?? '')) ?></p>
                    <div class="flex items-center gap-6 text-sm text-slate-400 border-t border-white/10 pt-4">
                        <span><strong class="text-white"><?= number_format($post['views']) ?></strong> Vistas</span>
                        <span><strong class="text-white"><?= number_format($post['likes']) ?></strong> Likes</span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="py-24">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="glass-card p-12 text-center relative overflow-hidden">
            <div class="absolute -top-24 -right-24 w-72 h-72 rounded-full bg-primary opacity-20 blur-[100px]"></div>
            <div class="absolute -bottom-24 -left-24 w-72 h-72 rounded-full bg-secondary opacity-20 blur-[100px]"></div>
            <div class="relative z-10">
                <h2 class="text-4xl md:text-5xl font-bold text-white">¿Listo para Forjar el Futuro?</h2>
                <p class="mt-4 text-lg text-slate-400 max-w-2xl mx-auto">Tu viaje en la economía digital descentralizada comienza ahora. Crea tu cuenta, únete a una comunidad y empieza a construir.</p>
                <div class="mt-8">
                    <a href="/register" class="form-button form-button-primary text-lg">Crear Mi Cuenta en Sphoria</a>
                </div>
            </div>
        </div>
    </div>
</section>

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
});
</script>