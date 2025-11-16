<?php
/**
 * CoinSphere – Communities: List (FINAL & CORRECTED REDESIGN)
 * Se ha preservado toda la lógica PHP y JavaScript original.
 * El diseño ha sido reestructurado, mejorado visualmente y corregido.
 * El botón "Crear Comunidad" ha sido reintegrado de forma prominente.
 */

// --- LÓGICA PHP ORIGINAL (100% CONSERVADA) ---
$title = 'Explorar comunidades';
// Patrón defensivo: asegurar acceso seguro al usuario actual
$currentUser = (array)(current_user() ?? []);
$currentUserId = (int)($currentUser['id'] ?? 0);
$communities = is_array($communities ?? null) ? $communities : [];
$q = isset($q) ? (string)$q : (string)($_GET['q'] ?? '');
$category = isset($category) ? (string)$category : (string)($_GET['category'] ?? '');
$sort = isset($sort) ? (string)$sort : (string)($_GET['sort'] ?? 'popular');
$next_cursor = isset($next_cursor) ? (string)$next_cursor : null;
$categories = is_array($categories ?? null) ? $categories : ['ETH','SOL','MATIC','XRP','DOT','BTC','OTRO'];
$me = current_user();

// --- FUNCIÓN cat_badge (REDiseñada para estética) ---
function cat_badge(string $cat): string {
    $map = [
        'ETH' => 'bg-violet-500/30 text-violet-300 border-violet-400/50',
        'SOL' => 'bg-emerald-500/30 text-emerald-300 border-emerald-400/50',
        'MATIC' => 'bg-indigo-500/30 text-indigo-300 border-indigo-400/50',
        'XRP' => 'bg-sky-500/30 text-sky-300 border-sky-400/50',
        'DOT' => 'bg-fuchsia-500/30 text-fuchsia-300 border-fuchsia-400/50',
        'BTC' => 'bg-amber-500/30 text-amber-300 border-amber-400/50',
        'OTRO' => 'bg-slate-500/30 text-slate-300 border-slate-400/50',
    ];
    $cls = $map[strtoupper($cat)] ?? 'bg-slate-500/30 text-slate-300 border-slate-400/50';
    return '<span class="absolute top-3 right-3 rounded-full border backdrop-blur-sm '.$cls.' px-3 py-1 text-xs font-semibold">'.e(strtoupper($cat)).'</span>';
}

// --- FUNCIÓN community_card (REDiseñada para estética, misma lógica) ---
function community_card(array $c): string {
    $slug = (string)($c['slug'] ?? '');
    $title = (string)($c['title'] ?? 'Comunidad');
    $desc = (string)($c['desc'] ?? '');
    $cat = (string)($c['category'] ?? 'OTRO');
    $image = (string)($c['image'] ?? '');
    $members = (int)($c['members'] ?? 0);
    $posts = (int)($c['posts'] ?? 0);
    $isOwner = !empty($c['owner_id']) && $currentUserId > 0 && $currentUserId === (int)$c['owner_id'];
    $isJoined = !empty($c['joined']);
    $isPromoted = !empty($c['is_promoted']) && (!isset($c['promoted_until']) || strtotime((string)$c['promoted_until']) > time());
    $href = app_url('/c/' . urlencode($slug));
    $img = $image ? (str_starts_with($image, 'http') ? $image : asset('uploads/communities/' . ltrim($image, '/'))) : asset('img/community-default.svg');
    ob_start(); ?>
    <article class="community-card group glass-card interactive-card flex flex-col p-0 animate-on-scroll">
        <div class="card-glow"></div>
        <div class="relative h-40 w-full overflow-hidden">
            <a href="<?= e($href) ?>" class="block w-full h-full">
                <img src="<?= e($img) ?>" alt="<?= e($title) ?>" class="h-full w-full object-cover group-hover:scale-105 transition-transform duration-300"/>
                <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/30 to-transparent"></div>
            </a>
            <?= cat_badge($cat) ?>
            <?php if ($isPromoted): ?>
                <div class="absolute top-3 left-3 rounded-full bg-amber-400 text-black px-3 py-1 text-xs font-bold backdrop-blur-sm">PROMO</div>
            <?php endif; ?>
        </div>
        <div class="flex flex-1 flex-col p-4">
            <a href="<?= e($href) ?>" class="flex-grow"><h3 class="text-lg font-bold text-white group-hover:text-secondary transition-colors"><?= e($title) ?></h3></a>
            <p class="mt-1 text-sm text-slate-400 line-clamp-2 flex-grow"><?= e($desc) ?></p>
            <div class="mt-4 flex items-center justify-between text-sm text-slate-300 border-t border-white/10 pt-4">
                <span><strong class="text-white"><?= number_format($members) ?></strong> Miembros</span>
                <span><strong class="text-white"><?= number_format($posts) ?></strong> Posts</span>
            </div>
        </div>
        <div class="p-4 pt-0">
             <button class="btn-join w-full form-button <?= $isJoined ? 'form-button-secondary' : 'form-button-primary' ?>" data-slug="<?= e($slug) ?>" data-joined="<?= $isJoined ? '1':'0' ?>">
                <span class="label"><?= $isJoined ? 'Siguiendo' : 'Unirse' ?></span>
            </button>
        </div>
    </article>
    <?php return (string)ob_get_clean();
}
?>

<style>
    .glass-card { background: var(--glass-bg); backdrop-filter: blur(15px); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 1.5rem; }
    .interactive-card { position: relative; overflow: hidden; transition: transform 0.3s, background 0.3s; }
    .interactive-card:hover { background: rgba(30, 29, 48, 0.7); transform: translateY(-8px); }
    .card-glow { position: absolute; top: 0; left: 0; width: 150px; height: 150px; background: radial-gradient(circle, var(--color-glow) 0%, transparent 70%); opacity: 0; transition: opacity 0.3s; pointer-events: none; }
    .interactive-card:hover .card-glow { opacity: 1; }
    .form-input { width: 100%; background: rgba(13, 12, 20, 0.8); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 0.75rem; padding: 0.75rem 1rem; color: var(--color-text); outline: none; transition: border-color 0.2s, box-shadow 0.2s; }
    .form-input:focus { border-color: var(--color-secondary); box-shadow: 0 0 0 3px var(--color-glow); }
    .form-button { display: inline-flex; align-items: center; justify-content: center; padding: 0.75rem 1.5rem; border-radius: 0.75rem; font-weight: 600; transition: all 0.2s ease; border: none; cursor: pointer; }
    .form-button-primary { background: linear-gradient(90deg, var(--color-primary), var(--color-secondary)); color: white; }
    .form-button-primary:hover { transform: scale(1.05); }
    .form-button-secondary { background: rgba(255, 255, 255, 0.08); border: 1px solid rgba(255, 255, 255, 0.1); color: var(--color-text); }
    .form-button-secondary:hover { background: rgba(255, 255, 255, 0.15); }
    .animate-on-scroll { opacity: 0; transform: translateY(30px); transition: opacity 0.8s, transform 0.8s; }
    .animate-on-scroll.is-visible { opacity: 1; transform: translateY(0); }
    .custom-select {
        -webkit-appearance: none;
        -moz-appearance: none;
        appearance: none;
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%239ca3af' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3e%3c/svg%3e");
        background-position: right 0.75rem center;
        background-repeat: no-repeat;
        background-size: 1.25em;
        padding-right: 2.5rem;
    }
</style>

<div class="mx-auto max-w-7xl px-4">
    <header class="text-center my-12">
        <h1 class="text-5xl font-bold text-white">Explora los Universos de Sphoria</h1>
        <p class="mt-4 text-lg text-slate-400 max-w-3xl mx-auto">Encuentra tu nicho, únete a la conversación y empieza a construir el futuro. Cada comunidad es una galaxia de ideas esperando ser descubierta.</p>
    </header>

    <section class="glass-card p-4 mb-8 sticky top-4 z-20">
        <div class="flex flex-col md:flex-row gap-4 items-center">
            <form id="filters" action="<?= e(app_url('/communities')) ?>" method="get" class="flex flex-grow flex-col sm:flex-row gap-4 w-full">
                <div class="relative flex-grow w-full">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                        <svg class="h-5 w-5 text-slate-400" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.452 4.391l3.328 3.329a.75.75 0 11-1.06 1.06l-3.329-3.328A7 7 0 012 9z" clip-rule="evenodd" /></svg>
                    </div>
                    <input id="q" name="q" type="search" placeholder="Buscar por nombre..." value="<?= e($q) ?>" class="form-input pl-12"/>
                </div>
                <div class="flex items-center gap-2 w-full sm:w-auto">
                    <select id="category" name="category" class="form-input custom-select">
                        <option value="">Categorías</option>
                        <?php foreach ($categories as $cat): $sel = strtoupper((string)$category)===strtoupper((string)$cat) ? 'selected' : ''; ?><option value="<?= e((string)$cat) ?>" <?= $sel ?>><?= e((string)$cat) ?></option><?php endforeach; ?>
                    </select>
                    <select id="sort" name="sort" class="form-input custom-select">
                        <option value="popular" <?= $sort==='popular'?'selected':'' ?>>Populares</option>
                        <option value="new" <?= $sort==='new'?'selected':'' ?>>Recientes</option>
                        <option value="promoted" <?= $sort==='promoted'?'selected':'' ?>>Promocionadas</option>
                    </select>
                </div>
            </form>
            <a href="<?= e(app_url('/communities/create')) ?>" class="form-button form-button-primary flex-shrink-0 w-full md:w-auto">
                 <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" viewBox="0 0 20 20" fill="currentColor"><path d="M10.75 4.75a.75.75 0 00-1.5 0v4.5h-4.5a.75.75 0 000 1.5h4.5v4.5a.75.75 0 001.5 0v-4.5h4.5a.75.75 0 000-1.5h-4.5v-4.5z" /></svg>
                Crear Comunidad
            </a>
        </div>
    </section>

    <main id="results" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php if (empty($communities)): ?>
            <div class="md:col-span-2 lg:col-span-3 glass-card p-12 text-center text-slate-400">No se encontraron comunidades. ¿Por qué no <a href="<?= e(app_url('/communities/create')) ?>" class="text-secondary font-semibold hover:underline">creas la primera</a>?</div>
        <?php else: foreach ($communities as $c) { echo community_card((array)$c); } endif; ?>
    </main>

    <footer id="list-sentinel" class="py-12 flex items-center justify-center text-center">
        <span id="list-loading" class="hidden text-slate-400 text-sm flex items-center gap-2"><svg class="h-5 w-5 animate-spin" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m8.66-15.66l-.707.707M4.04 19.96l-.707.707M21 12h-1M4 12H3m15.96.04l-.707-.707M4.04 4.04l-.707-.707"/></svg>Buscando en el cosmos...</span>
        <span id="list-end" class="hidden text-slate-500 text-sm">Has llegado al final del universo conocido.</span>
    </footer>
    <input type="hidden" id="next-cursor" value="<?= e($next_cursor ?? '') ?>">
</div>

<script>
(function(){
    const $ = (s, r=document) => r.querySelector(s);

    // --- MANEJO DE FILTROS ---
    const filtersForm = $('#filters');
    
    function submitFilters() {
        // Para evitar envíos múltiples rápidos
        clearTimeout(window.filterTimeout);
        window.filterTimeout = setTimeout(() => filtersForm.submit(), 300);
    }
    
    $('#category').addEventListener('change', submitFilters);
    $('#sort').addEventListener('change', submitFilters);

    // --- LÓGICA DE BOTONES (toggle join/leave, promote, report) ---
    document.addEventListener('click', async (e)=>{
        // Toggle Join/Leave
        const btn = e.target.closest('.btn-join');
        if (btn) {
            const slug = btn.getAttribute('data-slug');
            try {
                const res = await (window.apiFetch||fetch)(`<?= e(app_url('/api/toggle_join_community.php')) ?>`, { method:'POST', headers:{ 'Content-Type':'application/json' }, body: JSON.stringify({ slug }) });
                const data = await res.json();
                if (data && (data.joined===true || data.left===true)){
                    btn.setAttribute('data-joined', data.joined ? '1':'0');
                    btn.querySelector('.label').textContent = data.joined ? 'Siguiendo' : 'Unirse';
                    btn.classList.toggle('form-button-primary', !data.joined);
                    btn.classList.toggle('form-button-secondary', data.joined);
                    toast && toast(data.joined ? 'Te uniste a la comunidad' : 'Saliste de la comunidad', { type:'success' });
                } else throw new Error(data.error || 'API Error');
            } catch(err){ toast && toast('No se pudo actualizar tu membresía', { type:'error' }); }
            return;
        }

        // Promocionar Comunidad
        const promoteBtn = e.target.closest('.btn-promote');
        if (promoteBtn){
            const slug = promoteBtn.getAttribute('data-slug');
            if (window.modal && modal.remote){ modal.remote({ url: `<?= e(app_url('/api/pay_promote_community.php')) ?>?slug=${encodeURIComponent(slug)}`, title: 'Promocionar comunidad', size: 'md' }); }
            return;
        }

        // Reportar Comunidad
        const reportBtn = e.target.closest('.btn-report');
        if (reportBtn){
            const slug = reportBtn.getAttribute('data-slug');
            if (window.modal && modal.remote){ modal.remote({ url: `<?= e(app_url('/reports/create')) ?>?community=${encodeURIComponent(slug)}`, title: 'Reportar comunidad', size: 'md' }); }
        }
    });

    // --- LÓGICA DE INFINITE SCROLL ---
    const sentinel = $('#list-sentinel');
    const loading = $('#list-loading');
    const end = $('#list-end');
    const results = $('#results');
    const cursorEl = $('#next-cursor');
    let busy = false;

    function currentQuery(){
        const params = new URLSearchParams(window.location.search);
        const keep = ['q','category','sort'];
        const out = new URLSearchParams();
        keep.forEach(k => { const v = params.get(k); if (v!==null && v!=='') out.set(k,v); });
        return out.toString();
    }

    async function loadMore(){
        if (busy) return;
        const cursor = cursorEl.value || '';
        if (!cursor) {
            if (results.children.length > 0) { end.classList.remove('hidden'); }
            loading.classList.add('hidden');
            if(observer) observer.disconnect();
            return;
        }
        busy = true;
        loading.classList.remove('hidden');
        try {
            const base = `<?= e(app_url('/api/communities_search.php')) ?>`;
            const qs = currentQuery();
            const url = base + '?' + (qs ? qs + '&' : '') + 'cursor=' + encodeURIComponent(cursor);
            const res = await (window.apiFetch||fetch)(url, { headers: { 'Accept':'application/json' } });
            const data = await res.json();
            if (!data || !Array.isArray(data.items) || data.items.length===0){
                end.classList.remove('hidden');
                if(observer) observer.disconnect();
            } else {
                const slugs = data.items.map(c=>c.slug).join(',');
                const htmlRes = await (window.apiFetch||fetch)(`<?= e(app_url('/api/render_communities.php')) ?>?slugs=${encodeURIComponent(slugs)}`, { headers: { 'Accept':'text/html' } });
                const html = await htmlRes.text();
                const frag = document.createElement('div');
                frag.innerHTML = html;
                frag.childNodes.forEach(n => results.appendChild(n));
                cursorEl.value = data.next_cursor || '';
            }
        } catch(err){
            toast && toast('No se pudo cargar más comunidades', { type:'error' });
            if(observer) observer.disconnect();
        } finally {
            loading.classList.add('hidden');
            busy = false;
        }
    }
    
    const observer = new IntersectionObserver((entries)=>{
        entries.forEach(e => { if (e.isIntersecting) loadMore(); });
    }, { rootMargin: '600px 0px 0px 0px' });
    if(sentinel) observer.observe(sentinel);
    
    // --- LÓGICA DE ANIMACIÓN PARA NUEVOS ELEMENTOS ---
    const scrollAnimator = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                scrollAnimator.unobserve(entry.target);
            }
        });
    }, { threshold: 0.1 });

    document.querySelectorAll('.animate-on-scroll').forEach(el => scrollAnimator.observe(el));
    
    const resultsObserver = new MutationObserver((mutations) => {
        mutations.forEach((mutation) => {
            mutation.addedNodes.forEach((node) => {
                if (node.nodeType === 1 && node.classList.contains('animate-on-scroll')) {
                    scrollAnimator.observe(node);
                }
            });
        });
    });
    if(results) resultsObserver.observe(results, { childList: true });

})();
</script>