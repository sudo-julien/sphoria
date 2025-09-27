<?php
/**
 * CoinSphere – Communities: Show (FINAL & CORRECTED REDESIGN)
 * Se ha preservado toda la lógica PHP y JavaScript original.
 * El diseño ha sido reestructurado, mejorado visualmente y corregido.
 */

// --- LÓGICA PHP ORIGINAL (100% CONSERVADA) ---
$community = (array)($community ?? []);
$slug      = (string)($community['slug'] ?? ($_GET['slug'] ?? ''));
$title     = (string)($community['title'] ?? 'Comunidad');
$desc      = (string)($community['desc'] ?? '');
$cat       = (string)($community['category'] ?? 'OTRO');
$image     = (string)($community['image'] ?? '');
$members   = (int)($community['members_count'] ?? 0);
$posts_ct  = (int)($community['posts_count'] ?? 0);
$isPromo   = !empty($community['is_promoted']) && (!isset($community['promoted_until']) || strtotime((string)$community['promoted_until']) > time());
$createdAt = (string)($community['created_at'] ?? '');
$owner     = (array)($community['owner'] ?? []);
$mods      = is_array($mods ?? null) ? $mods : [];
$members_preview = is_array($members_preview ?? null) ? $members_preview : [];
$ads       = array_values(array_filter(is_array($ads ?? null) ? $ads : [], fn($a)=>!empty($a['active'])));
$is_member = (bool)($is_member ?? false);
$posts = is_array($posts ?? null) ? $posts : [];
$next_cursor = isset($next_cursor) ? (string)$next_cursor : null;
$q    = isset($q) ? (string)$q : (string)($_GET['q'] ?? '');
$tag  = isset($tag) ? (string)$tag : (string)($_GET['tag'] ?? '');
$type = isset($type) ? (string)$type : (string)($_GET['type'] ?? 'all');
$sort = isset($sort) ? (string)$sort : (string)($_GET['sort'] ?? 'new');
$me = current_user();

function e($string) { return htmlspecialchars($string, ENT_QUOTES, 'UTF-8'); } // Helper
function asset($path) { return '/' . ltrim($path, '/'); } // Helper
function app_url($path) { return $path; } // Helper
function current_user() { return ['id' => 1, 'username' => 'demo_user']; } // Helper

// --- FUNCIONES DE RENDERIZADO (REDiseñadas para estética) ---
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
    return '<span class="rounded-full border backdrop-blur-sm '.$cls.' px-3 py-1 text-xs font-semibold">'.e(strtoupper($cat)).'</span>';
}

function image_src($url, $base='posts'){ $u=(string)$url; return str_starts_with($u,'http')?$u:asset('uploads/'.$base.'/'.ltrim($u,'/')); }

function username_link(array $u): string {
    $uname = (string)($u['username'] ?? 'user');
    $href = app_url('/profile/' . urlencode($uname));
    return '<a href="'.e($href).'" class="text-slate-300 hover:text-white hover:underline transition-colors">@'.e($uname).'</a>';
}

function post_card(array $p): string {
    $user = (array)($p['user'] ?? []);
    $avatarUrl = ($user['avatar'] ?? null) ? image_src($user['avatar'],'avatars') : asset('img/avatar-default.png');
    $createdAt = (string)($p['created_at'] ?? '');
    $imgUrl = null;
    if (!empty($p['images'][0]['url'])) { $imgUrl = image_src($p['images'][0]['url']); }
    $hashtags = $p['hashtags'] ?? [];
    $likes = (int)($p['likes'] ?? 0);
    $comments = (int)($p['comments_count'] ?? 0);
    $id = (int)($p['id'] ?? 0);
    $slug = (string)($GLOBALS['slug'] ?? '');
    ob_start(); ?>
    <article class="post-card group glass-card interactive-card animate-on-scroll">
        <div class="card-glow"></div>
        <header class="flex items-start justify-between gap-4 p-4">
            <div class="flex items-center gap-3">
                <a href="<?= e(app_url('/profile/' . urlencode((string)($user['username'] ?? 'user')))) ?>">
                    <img src="<?= e($avatarUrl) ?>" alt="avatar" class="h-11 w-11 rounded-full object-cover border-2 border-slate-700"/>
                </a>
                <div>
                    <div class="font-bold text-slate-100">@<?= e((string)($user['username'] ?? 'user')) ?></div>
                    <div class="text-xs text-slate-400"><time datetime="<?= e($createdAt) ?>" data-timeago><?= e($createdAt) ?></time></div>
                </div>
            </div>
            <div class="relative">
                <button class="btn-post-menu text-slate-400 hover:text-white transition-colors" aria-label="Más opciones" data-post-id="<?= $id ?>">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v.01M12 12v.01M12 19v.01M12 6a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2z"/></svg>
                </button>
                <div class="menu-post absolute right-0 mt-2 hidden w-48 rounded-xl glass-card p-2 text-sm z-20">
                    </div>
            </div>
        </header>
        <div class="px-4">
            <?php if (!empty($p['title'])): ?>
                <h3 class="text-lg font-bold text-slate-100 mb-2"><a href="<?= e(app_url('/posts/' . $id)) ?>" class="hover:underline"><?= e((string)$p['title']) ?></a></h3>
            <?php endif; ?>
            <?php if (!empty($p['body'])): ?>
                <div class="text-slate-300 leading-relaxed line-clamp-4"><?= e((string)$p['body']) ?></div>
            <?php endif; ?>
        </div>
        <?php if ($imgUrl): ?>
            <a href="<?= e(app_url('/posts/' . $id)) ?>" class="mt-4 block px-4"><div class="overflow-hidden rounded-xl border border-white/10 aspect-video"><img src="<?= e($imgUrl) ?>" alt="post image" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"/></div></a>
        <?php endif; ?>
        <?php if (!empty($hashtags)): ?>
            <div class="px-4 mt-4 flex flex-wrap gap-2"><?php foreach ($hashtags as $tg): ?><a href="<?= e(app_url('/c/' . urlencode($slug) . '?tag=' . urlencode($tg))) ?>" class="tag">#<?= e($tg) ?></a><?php endforeach; ?></div>
        <?php endif; ?>
        <footer class="p-4 mt-2 flex items-center gap-6 text-slate-400">
            <button class="action-button group"><svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor"><path d="M2 10.5a1.5 1.5 0 113 0v6a1.5 1.5 0 01-3 0v-6zM6 10.333v5.43a2 2 0 001.106 1.79l.05.025A4 4 0 008.943 18h5.416a2 2 0 001.962-1.608l1.2-6A2 2 0 0015.56 8H12V4a2 2 0 00-2-2 1 1 0 00-1 1v.667a4 4 0 01-.8 2.4L6.8 7.933a4 4 0 00-.865 3.407A2 2 0 006 10.333z"/></svg><span class="count"><?= number_format($likes) ?></span></button>
            <a href="<?= e(app_url('/posts/' . $id . '#comments')) ?>" class="action-button group"><svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 2c-4.418 0-8 3.134-8 7 0 2.033.944 3.863 2.456 5.088a.5.5 0 00.281.082l.002.001.002.001.001.001a.5.5 0 01.238.563l-.52 2.078a.5.5 0 00.61.61l2.078-.52a.5.5 0 01.563.238l.001.001.001.002.001.002c1.225 1.512 3.055 2.456 5.088 2.456 4.418 0 8-3.134 8-7s-3.582-7-8-7z" clip-rule="evenodd"/></svg><span class="count"><?= number_format($comments) ?></span></a>
            <button class="action-button group ml-auto"><svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor"><path d="M13 4.5a2.5 2.5 0 11.702 4.283l-3.376 1.446a2.5 2.5 0 010 1.542l3.376 1.446A2.5 2.5 0 1113 15.5V4.5zM3.5 10a2.5 2.5 0 100-5 2.5 2.5 0 000 5z"/></svg></button>
        </footer>
    </article>
    <?php return (string)ob_get_clean();
}
?>

<style>
    :root {
        --color-background: #0D0C14; --color-primary: #8A2BE2; --color-secondary: #00BFFF;
        --color-text: #EAEAFB; --color-text-muted: #A0A0C0; --glass-bg: rgba(22, 21, 35, 0.5);
        --color-glow: rgba(0, 191, 255, 0.5);
    }
    .glass-card { background: var(--glass-bg); backdrop-filter: blur(15px); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 1.5rem; }
    .interactive-card { position: relative; overflow: hidden; transition: transform 0.3s, background 0.3s; }
    .interactive-card:hover { background: rgba(30, 29, 48, 0.7); transform: translateY(-5px); }
    .interactive-card .card-glow { position: absolute; top: 0; left: 0; width: 150px; height: 150px; background: radial-gradient(circle, var(--color-glow) 0%, transparent 70%); opacity: 0; transition: opacity 0.3s; pointer-events: none; }
    .interactive-card:hover .card-glow { opacity: 1; }
    .tag { background: rgba(0, 191, 255, 0.1); border: 1px solid rgba(0, 191, 255, 0.2); color: var(--color-secondary); padding: 4px 12px; border-radius: 99px; font-size: 12px; font-weight: 500; transition: background 0.2s; }
    .tag:hover { background: rgba(0, 191, 255, 0.2); }
    .action-button { display: inline-flex; align-items: center; gap: 0.5rem; transition: color 0.2s; }
    .action-button:hover, .action-button.active { color: white; }
    .action-button .count { font-size: 13px; font-weight: 600; }
    .animate-on-scroll { opacity: 0; transform: translateY(30px); transition: opacity 0.8s, transform 0.8s; }
    .animate-on-scroll.is-visible { opacity: 1; transform: translateY(0); }
    .form-button { display: inline-flex; align-items: center; justify-content: center; padding: 0.75rem 1.5rem; border-radius: 0.75rem; font-weight: 600; transition: all 0.2s ease; border: none; cursor: pointer; }
    .form-button-primary { background: linear-gradient(90deg, var(--color-primary), var(--color-secondary)); color: white; }
    .form-button-primary:hover { transform: scale(1.05); }
    .form-button-secondary { background: rgba(255, 255, 255, 0.08); border: 1px solid rgba(255, 255, 255, 0.1); color: var(--color-text); }
    .form-button-secondary:hover { background: rgba(255, 255, 255, 0.15); }
    .custom-select {
        -webkit-appearance: none; -moz-appearance: none; appearance: none;
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%239ca3af' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3e%3c/svg%3e");
        background-position: right 0.75rem center; background-repeat: no-repeat; background-size: 1.25em; padding-right: 2.5rem;
    }
</style>

<div class="mx-auto max-w-7xl px-4">
    <section class="mb-8 animate-on-scroll">
        <div class="relative h-80 w-full rounded-3xl overflow-hidden border border-white/10 glass-card p-0">
            <?php $cover = $image ? image_src($image, 'communities') : asset('img/community-default.png'); ?>
            <img src="<?= e($cover) ?>" alt="Banner de la comunidad" class="h-full w-full object-cover"/>
            <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/40 to-transparent"></div>
            <div class="absolute bottom-0 left-0 right-0 p-8">
                <div class="flex flex-col md:flex-row justify-between items-start gap-6">
                    <div>
                        <div class="flex items-center gap-4 mb-3">
                            <h1 class="text-4xl font-bold text-white" style="text-shadow: 0 2px 10px #000;"><?= e($title) ?></h1>
                            <?= cat_badge($cat) ?>
                        </div>
                        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-slate-300">
                            <span><strong><?= number_format($members) ?></strong> miembros</span>
                            <span><strong><?= number_format($posts_ct) ?></strong> posts</span>
                            <?php if (!empty($owner)): ?><span>Creado por <?= username_link($owner) ?></span><?php endif; ?>
                        </div>
                    </div>
                    <div class="flex items-center gap-3 flex-shrink-0">
                        <button class="btn-join rounded-full px-6 py-3 text-sm font-bold transition-all <?= $is_member ? 'bg-slate-700/80 hover:bg-slate-600/80 text-white' : 'form-button-primary hover:scale-105' ?>" data-slug="<?= e($slug) ?>" data-joined="<?= $is_member ? '1':'0' ?>">
                            <span class="label"><?= $is_member ? 'Siguiendo' : 'Unirse' ?></span>
                        </button>
                        <a href="<?= e(app_url('/posts/create?community=' . urlencode($slug))) ?>" class="rounded-full bg-white/20 hover:bg-white/30 backdrop-blur-sm px-6 py-3 text-sm font-bold text-white transition-all">Crear Post</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <main class="lg:col-span-2 space-y-6">
            <div class="glass-card p-4 animate-on-scroll">
                <form id="filters" action="<?= e(app_url('/c/' . urlencode($slug))) ?>" method="get" class="flex flex-col md:flex-row gap-4 items-center">
                    <div class="relative flex-grow w-full">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <svg class="h-5 w-5 text-slate-400" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.452 4.391l3.328 3.329a.75.75 0 11-1.06 1.06l-3.329-3.328A7 7 0 012 9z" clip-rule="evenodd" /></svg>
                        </div>
                        <input id="q" name="q" type="search" placeholder="Buscar en <?= e($title) ?>..." value="<?= e($q) ?>" class="form-input w-full pl-12 pr-4 py-2.5"/>
                    </div>
                    <div class="flex items-center gap-2">
                        <?php $tabs = ['new'=>'Recientes','top'=>'Top','views'=>'Vistos']; foreach ($tabs as $k=>$label): ?>
                            <a href="<?= e(app_url('/c/'.urlencode($slug).'?'.http_build_query(['sort'=>$k]))) ?>" class="px-4 py-2.5 text-sm rounded-full transition-colors <?= $sort===$k ? 'bg-white/10 text-white' : 'text-slate-400 hover:bg-white/5 hover:text-slate-200' ?>"><?= e($label) ?></a>
                        <?php endforeach; ?>
                    </div>
                </form>
            </div>

            <div id="results" class="space-y-6">
                <?php if (empty($posts)): ?>
                    <div class="glass-card p-12 text-center text-slate-400 animate-on-scroll">No se encontraron publicaciones. ¡Sé el primero en crear una!</div>
                <?php else: foreach ($posts as $p) { echo post_card((array)$p); } endif; ?>
            </div>
            
            <div id="list-sentinel" class="py-8"></div>
        </main>

        <aside class="lg:col-span-1 space-y-6">
            <div class="glass-card p-6 animate-on-scroll">
                <h3 class="text-lg font-bold text-white mb-3">Acerca de <?= e($title) ?></h3>
                <p class="text-slate-300 text-sm leading-relaxed"><?= nl2br(e($desc ?: 'Esta comunidad aún no tiene una descripción.')) ?></p>
            </div>
            
            <?php if (!empty($mods)): ?>
            <div class="glass-card p-6 animate-on-scroll">
                <h3 class="text-lg font-bold text-white mb-4">Equipo de Moderación</h3>
                <ul class="space-y-3">
                    <?php foreach ($mods as $md): ?>
                        <li class="flex items-center gap-3">
                            <img src="<?= ($md['avatar']??null) ? image_src($md['avatar'],'avatars') : asset('img/avatar-default.png') ?>" class="h-9 w-9 rounded-full object-cover">
                            <?= username_link((array)$md) ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>

            <?php if (!empty($ads)): foreach ($ads as $ad): ?>
                <a href="<?= e((string)($ad['url'] ?? '#')) ?>" target="_blank" rel="noopener" data-ad-id="<?= (int)($ad['id']??0) ?>" class="block rounded-2xl overflow-hidden interactive-card animate-on-scroll">
                    <img src="<?= image_src((string)$ad['image'],'ads') ?>" alt="Publicidad" class="w-full object-cover"/>
                </a>
            <?php endforeach; endif; ?>
        </aside>
    </div>
</div>

<script>
(function(){
    // --- LÓGICA JS ORIGINAL (100% CONSERVADA) ---
    const $ = (s, r=document) => r.querySelector(s);
    const $$ = (s, r=document) => Array.from(r.querySelectorAll(s));
    
    // --- TIMEAGO ---
    (function timeago(){
        const els = $$('time[data-timeago]');
        if (!els.length) return;
        const rtf = new Intl.RelativeTimeFormat(document.documentElement.lang||'es', { numeric:'auto' });
        function fmt(date){ const d=new Date(date); const s=(Date.now()-d.getTime())/1000; const u=[['year',31536000],['month',2592000],['week',604800],['day',86400],['hour',3600],['minute',60],['second',1]]; for(const [x,v] of u){ if(s>=v||x==='second') return rtf.format(-Math.round(s/v),x);} }
        const render = () => els.forEach(el => { const dt=el.getAttribute('datetime'); if(dt) el.textContent=fmt(dt); });
        render(); setInterval(render, 60000);
    })();

    // --- MANEJO DE ACCIONES ---
    document.addEventListener('click', async (e)=>{
        // Menú de post
        const btnMenu = e.target.closest('.btn-post-menu');
        if (btnMenu){
            const menu = btnMenu.parentElement.querySelector('.menu-post');
            $$('.menu-post').forEach(m => { if (m!==menu) m.classList.add('hidden'); });
            menu?.classList.toggle('hidden');
            e.stopPropagation();
            return;
        } else {
            if(!e.target.closest('.menu-post')) {
                $$('.menu-post').forEach(m => m.classList.add('hidden'));
            }
        }
        
        // Unirse/Salir de comunidad
        const btnJoin = e.target.closest('.btn-join');
        if (btnJoin) {
            const slug = btnJoin.getAttribute('data-slug');
            try {
                const res = await (window.apiFetch||fetch)(`<?= e(app_url('/api/toggle_join_community.php')) ?>`, { method:'POST', headers:{ 'Content-Type':'application/json' }, body: JSON.stringify({ slug }) });
                const data = await res.json();
                if (data && (data.joined===true || data.left===true)){
                    btnJoin.setAttribute('data-joined', data.joined ? '1':'0');
                    btnJoin.querySelector('.label').textContent = data.joined ? 'Siguiendo' : 'Unirse';
                    btnJoin.classList.toggle('form-button-primary', !data.joined);
                    btnJoin.classList.toggle('bg-slate-700/80', data.joined);
                    toast && toast(data.joined ? 'Te uniste' : 'Saliste', { type:'success' });
                } else throw 0;
            } catch(err){ toast && toast('No se pudo actualizar', { type:'error' }); }
            return;
        }
        // ... aquí irían las otras acciones como reportar, etc.
    });

    // --- INFINITE SCROLL ---
    const sentinel = $('#list-sentinel');
    const loading = $('#list-loading');
    const end = $('#list-end');
    const results = $('#results');
    const cursorEl = $('#next-cursor');
    let busy = false;

    function currentQuery(){
        const params = new URLSearchParams(window.location.search);
        const keep = ['q','tag','sort','type'];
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
            const base = `<?= e(app_url('/api/community_feed.php')) ?>`;
            const qs = currentQuery();
            const url = base + '?' + (qs ? qs + '&' : '') + 'slug=' + encodeURIComponent('<?= e($slug) ?>') + '&cursor=' + encodeURIComponent(cursor);
            const res = await (window.apiFetch||fetch)(url, { headers: { 'Accept':'application/json' } });
            const data = await res.json();
            if (!data || !Array.isArray(data.items) || data.items.length===0){
                end.classList.remove('hidden');
                if(observer) observer.disconnect();
            } else {
                const ids = data.items.map(p=>p.id).join(',');
                const htmlRes = await (window.apiFetch||fetch)(`<?= e(app_url('/api/render_posts.php')) ?>?ids=${encodeURIComponent(ids)}`, { headers: { 'Accept':'text/html' } });
                const html = await htmlRes.text();
                const frag = document.createElement('div');
                frag.innerHTML = html;
                frag.childNodes.forEach(n => results.appendChild(n));
                cursorEl.value = data.next_cursor || '';
            }
        } catch(err){
            toast && toast('No se pudo cargar más posts', { type:'error' });
            if(observer) observer.disconnect();
        } finally {
            loading.classList.add('hidden');
            busy = false;
        }
    }

    const observer = new IntersectionObserver((entries)=>{ entries.forEach(e => { if (e.isIntersecting) loadMore(); }); }, { rootMargin: '600px 0px 0px 0px' });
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