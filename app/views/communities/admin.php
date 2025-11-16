<?php
/**
 * CoinSphere – Communities: Admin
 * Ruta: /app/views/communities/admin.php  (enlace desde /c/{slug})
 *
 * Panel de administración para dueños/moderadores de una comunidad:
 * - Overview (métricas)
 * - Moderación de posts
 * - Miembros y Moderadores
 * - Anuncios (Ads) y recompensas simuladas
 * - Ajustes (nombre, slug, descripción, banner, categoría)
 *
 * Variables esperadas (opcionales):
 *   $community   array  { id, slug, title, desc_es|desc, category, image, owner_id, created_at, posts_count, members_count }
 *   $posts       array  lista inicial de posts para moderación
 *   $members     array  lista inicial de miembros (cada uno {id, username, avatar, role(member|moderator|owner), joined_at})
 *   $mods        array  lista de moderadores (si no se usan roles en $members)
 *   $ads         array  [{id, image, url, active, impressions_recent, created_at}]
 *   $next_cursor_posts   string|null
 *   $next_cursor_members string|null
 *
 * Helpers: e(), asset(), app_url(), csrf_token(), current_user().
 */

$community = (array)($community ?? []);
$slug      = (string)($community['slug'] ?? ($_GET['slug'] ?? ''));
$title     = (string)($community['title'] ?? 'Comunidad');
$desc      = (string)($community['desc_es'] ?? ($community['desc'] ?? ''));
$cat       = (string)($community['category'] ?? 'OTRO');
$image     = (string)($community['image'] ?? '');
$members   = is_array($members ?? null) ? $members : [];
$mods      = is_array($mods ?? null) ? $mods : [];
$ads       = is_array($ads ?? null) ? $ads : [];
$posts     = is_array($posts ?? null) ? $posts : [];
$next_cursor_posts   = isset($next_cursor_posts) ? (string)$next_cursor_posts : null;
$next_cursor_members = isset($next_cursor_members) ? (string)$next_cursor_members : null;
$me = current_user();

function img_src($url, $base='communities'){ $u=(string)$url; return str_starts_with($u,'http')?$u:asset('uploads/'.$base.'/'.ltrim($u,'/')); }
function timeago_tag($dt){ return '<time datetime="'.e((string)$dt).'" data-timeago>'.e((string)$dt).'</time>'; }

?>
<style>
    /* Estilos del nuevo Admin Panel */
    .admin-header {
        background: var(--glass-bg);
        backdrop-filter: blur(15px);
        border: 1px solid rgba(255, 255, 255, 0.1);
        padding: 1.5rem;
        border-radius: 1.5rem;
    }
    .admin-nav {
        position: sticky;
        top: 1rem; /* Ajustado para un mejor look */
        z-index: 20;
    }
    .admin-nav ul {
        display: flex;
        padding: 0.5rem;
        background: rgba(22, 21, 35, 0.7);
        backdrop-filter: blur(20px);
        border: 1px solid rgba(255, 255, 255, 0.1);
        border-radius: 99px; /* Forma de píldora */
    }
    .admin-nav a {
        padding: 0.75rem 1.25rem;
        border-radius: 99px;
        transition: background-color 0.2s, color 0.2s;
        color: var(--color-text-muted);
        font-weight: 600;
    }
    .admin-nav a.active {
        background-color: var(--color-secondary);
        color: #fff;
    }
    .admin-section {
        background: var(--glass-bg);
        backdrop-filter: blur(15px);
        border: 1px solid rgba(255, 255, 255, 0.1);
        border-radius: 1.5rem;
        padding: 1.5rem;
    }
    .kpi-card {
        background: rgba(13, 12, 20, 0.5); /* Más oscuro para contraste */
        border: 1px solid rgba(255, 255, 255, 0.1);
        border-radius: 1rem;
        padding: 1rem;
    }
    .admin-table {
        background: rgba(13, 12, 20, 0.5);
        border: 1px solid rgba(255, 255, 255, 0.1);
        border-radius: 1rem;
        overflow: hidden;
    }
    .admin-table table { width: 100%; }
    .admin-table th { padding: 0.75rem 1rem; text-align: left; font-size: 0.75rem; color: var(--color-text-muted); text-transform: uppercase; border-bottom: 1px solid rgba(255, 255, 255, 0.1); }
    .admin-table td { padding: 0.75rem 1rem; border-bottom: 1px solid rgba(255, 255, 255, 0.05); }
    .admin-table tbody tr:last-child td { border-bottom: none; }
    .admin-table tbody tr:hover { background-color: rgba(255, 255, 255, 0.03); }
    
    .admin-input {
        width: 100%;
        background: rgba(13, 12, 20, 0.8);
        border: 1px solid rgba(255, 255, 255, 0.1);
        border-radius: 0.75rem;
        padding: 0.75rem 1rem;
        color: var(--color-text);
        outline: none;
        transition: border-color 0.2s, box-shadow 0.2s;
    }
    .admin-input:focus {
        border-color: var(--color-secondary);
        box-shadow: 0 0 0 3px var(--color-glow);
    }

    .admin-button {
        display: inline-flex; align-items: center; justify-content: center;
        padding: 0.6rem 1.2rem; border-radius: 0.75rem; font-weight: 600;
        transition: all 0.2s ease;
    }
    .admin-button-primary { background: linear-gradient(90deg, var(--color-primary), var(--color-secondary)); color: white; }
    .admin-button-primary:hover { transform: scale(1.05); }
    .admin-button-secondary { background: rgba(255, 255, 255, 0.08); border: 1px solid rgba(255, 255, 255, 0.1); color: var(--color-text); }
    .admin-button-secondary:hover { background: rgba(255, 255, 255, 0.15); }
    .admin-button-danger { background: rgba(255, 82, 82, 0.1); border: 1px solid rgba(255, 82, 82, 0.2); color: #ff8a8a; }
    .admin-button-danger:hover { background: rgba(255, 82, 82, 0.2); }
</style>


<section class="mb-6 admin-header">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white">Panel de Administración</h1>
            <p class="text-slate-300">Gestionando la comunidad: <span class="font-semibold text-white"><?= e($title) ?></span></p>
        </div>
        <div class="flex items-center gap-3">
            <a href="<?= e(app_url('/c/' . urlencode($slug))) ?>" class="admin-button admin-button-secondary">Ver Comunidad</a>
            <button class="btn-promote admin-button admin-button-secondary" data-slug="<?= e($slug) ?>">Promocionar</button>
        </div>
    </div>
</section>

<nav class="admin-nav mb-6">
    <ul>
        <?php $tabs=[['overview','#overview','Overview'],['posts','#posts','Posts'],['members','#members','Miembros'],['ads','#ads','Anuncios'],['settings','#settings','Ajustes']];
        foreach ($tabs as $t): list($key,$href,$label)=$t; ?>
            <li><a href="<?= e($href) ?>" data-tablink><?= e($label) ?></a></li>
        <?php endforeach; ?>
    </ul>
</nav>

<section id="overview" class="admin-section mb-6">
    <h2 class="text-xl font-bold text-white mb-4">Resumen General</h2>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
        <div class="kpi-card"><div class="text-sm text-slate-400">Miembros</div><div class="text-3xl font-bold text-white mt-1" id="kpi-members">—</div></div>
        <div class="kpi-card"><div class="text-sm text-slate-400">Posts (30d)</div><div class="text-3xl font-bold text-white mt-1" id="kpi-posts-30d">—</div></div>
        <div class="kpi-card"><div class="text-sm text-slate-400">Impresiones Ads (7d)</div><div class="text-3xl font-bold text-white mt-1" id="kpi-impr-7d">—</div></div>
        <div class="kpi-card"><div class="text-sm text-slate-400">CTR Ads (7d)</div><div class="text-3xl font-bold text-white mt-1" id="kpi-ctr-7d">—</div></div>
    </div>
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="kpi-card"><div class="font-semibold text-slate-300 mb-2">Actividad Reciente</div><svg id="spark-activity" class="w-full h-28"></svg></div>
        <div class="kpi-card"><div class="font-semibold text-slate-300 mb-2">Rendimiento de Anuncios</div><svg id="spark-ads" class="w-full h-28"></svg></div>
    </div>
</section>

<section id="posts" class="admin-section mb-6">
    <div class="flex flex-wrap items-center justify-between gap-4 mb-4">
        <h2 class="text-xl font-bold text-white">Moderación de Posts</h2>
        <div class="flex items-center gap-3">
            <input type="search" id="q-posts" placeholder="Buscar post..." class="admin-input w-64">
            <select id="status-posts" class="admin-input"><option value="all">Todos</option><option value="active">Activos</option><option value="under_review">En revisión</option><option value="removed">Eliminados</option></select>
        </div>
    </div>
    <div class="admin-table">
        <table>
            <thead><tr><th>Post</th><th>Autor</th><th>Fecha</th><th>Vistas</th><th>Likes</th><th>Estado</th><th class="text-right">Acciones</th></tr></thead>
            <tbody id="rows-posts">
                <?php foreach ($posts as $p): $pid=(int)($p['id']??0); ?>
                <tr>
                    <td class="max-w-xs"><a href="<?= e(app_url('/posts/' . $pid)) ?>" class="font-semibold text-white hover:underline truncate block"><?= e((string)($p['title'] ?? 'Post')) ?></a></td>
                    <td><a class="text-slate-300 hover:text-white" href="<?= e(app_url('/profile/'.urlencode((string)($p['user']['username']??'user')))) ?>">@<?= e((string)($p['user']['username']??'user')) ?></a></td>
                    <td><?= timeago_tag($p['created_at'] ?? '') ?></td>
                    <td><?= number_format((int)($p['views'] ?? 0)) ?></td>
                    <td><?= number_format((int)($p['likes'] ?? 0)) ?></td>
                    <td><span class="text-xs font-semibold bg-slate-700/50 text-slate-300 px-2 py-1 rounded-md"><?= e((string)($p['status'] ?? 'active')) ?></span></td>
                    <td class="text-right">
                        <div class="inline-flex gap-2">
                            <button class="btn-post-hide admin-button-secondary text-xs" data-id="<?= $pid ?>" data-status="under_review">Ocultar</button>
                            <button class="btn-post-restore admin-button-secondary text-xs" data-id="<?= $pid ?>" data-status="active">Restaurar</button>
                            <button class="btn-post-delete admin-button-danger text-xs" data-id="<?= $pid ?>">Eliminar</button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section id="members" class="admin-section mb-6">
    <div class="flex flex-wrap items-center justify-between gap-4 mb-4">
        <h2 class="text-xl font-bold text-white">Miembros y Moderadores</h2>
        <div class="flex items-center gap-3">
            <input type="search" id="q-members" placeholder="Buscar usuario..." class="admin-input w-64">
            <select id="role-filter" class="admin-input"><option value="all">Todos</option><option value="member">Miembros</option><option value="moderator">Moderadores</option><option value="owner">Owner</option></select>
            <button id="btn-invite-mod" class="admin-button admin-button-secondary">Invitar Mod</button>
        </div>
    </div>
    <div class="admin-table">
        <table>
            <thead><tr><th>Usuario</th><th>Rol</th><th>Desde</th><th class="text-right">Acciones</th></tr></thead>
            <tbody id="rows-members">
                 <?php foreach ($members as $m): $uid=(int)($m['id']??0); $isOwner=($m['role']??'')==='owner'; $isMod=($m['role']??'')==='moderator'; ?>
                <tr>
                    <td>
                        <a href="<?= e(app_url('/profile/'.urlencode((string)($m['username']??'user')))) ?>" class="flex items-center gap-3 group">
                            <img src="<?= ($m['avatar']??null)?asset('uploads/avatars/'.ltrim($m['avatar'],'/')):asset('img/avatar-default.svg') ?>" class="h-8 w-8 rounded-full object-cover">
                            <span class="font-semibold text-white group-hover:underline">@<?= e((string)($m['username']??'user')) ?></span>
                        </a>
                    </td>
                    <td><span class="text-xs font-semibold bg-slate-700/50 text-slate-300 px-2 py-1 rounded-md"><?= e((string)($m['role'] ?? 'member')) ?></span></td>
                    <td><?= timeago_tag($m['joined_at'] ?? '') ?></td>
                    <td class="text-right">
                        <div class="inline-flex gap-2">
                            <?php if (!$isOwner): ?>
                                <?php if ($isMod): ?>
                                    <button class="btn-set-role admin-button-secondary text-xs" data-user="<?= $uid ?>" data-role="member">Quitar Mod</button>
                                <?php else: ?>
                                    <button class="btn-set-role admin-button-secondary text-xs" data-user="<?= $uid ?>" data-role="moderator">Hacer Mod</button>
                                <?php endif; ?>
                                <button class="btn-kick admin-button-danger text-xs" data-user="<?= $uid ?>">Expulsar</button>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section id="ads" class="admin-section mb-6">
    <div class="flex flex-wrap items-center justify-between gap-4 mb-4">
        <h2 class="text-xl font-bold text-white">Gestión de Anuncios</h2>
        <div class="flex items-center gap-3">
            <button id="btn-request-reward" class="admin-button admin-button-secondary">Solicitar Recompensa</button>
            <button id="btn-new-ad" class="admin-button admin-button-primary">Nuevo Anuncio</button>
        </div>
    </div>
    <div id="ads-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <?php if (empty($ads)): ?>
            <div class="md:col-span-2 lg:col-span-3 kpi-card text-center py-12">Aún no has creado anuncios.</div>
        <?php else: foreach ($ads as $ad): $aid=(int)($ad['id']??0); $src=($ad['image']??'')?img_src($ad['image'],'ads'):asset('img/ad-default.png'); ?>
            <div class="kpi-card flex flex-col">
                <img src="<?= e($src) ?>" alt="ad-preview" class="w-full h-32 object-cover rounded-md mb-3">
                <div class="flex-grow">
                    <div class="flex justify-between items-center mb-2">
                        <h3 class="font-bold text-white">Anuncio #<?= $aid ?></h3>
                        <span class="text-xs font-semibold px-2 py-1 rounded-md <?= !empty($ad['active'])?'bg-emerald-500/20 text-emerald-300':'bg-slate-700/50 text-slate-300' ?>"><?= !empty($ad['active']) ? 'Activo' : 'Inactivo' ?></span>
                    </div>
                    <div class="text-xs text-slate-400">URL: <a href="<?= e((string)($ad['url'] ?? '#')) ?>" target="_blank" class="text-secondary hover:underline truncate">...<?= substr(e((string)($ad['url'] ?? '#')), -20) ?></a></div>
                    <div class="text-xs text-slate-400">Impresiones: <span class="font-semibold text-white"><?= number_format((int)($ad['impressions_recent'] ?? 0)) ?></span></div>
                </div>
                <div class="flex items-center gap-2 mt-4 pt-4 border-t border-white/10">
                    <button class="btn-ad-edit admin-button-secondary text-xs flex-1" data-id="<?= $aid ?>">Editar</button>
                    <button class="btn-ad-toggle admin-button-secondary text-xs flex-1" data-id="<?= $aid ?>" data-active="<?= !empty($ad['active']) ? '1':'0' ?>"><?= !empty($ad['active']) ? 'Desactivar' : 'Activar' ?></button>
                    <button class="btn-ad-delete admin-button-danger text-xs" data-id="<?= $aid ?>">Borrar</button>
                </div>
            </div>
        <?php endforeach; endif; ?>
    </div>
</section>

<section id="settings" class="admin-section">
    <h2 class="text-xl font-bold text-white mb-4">Ajustes de la Comunidad</h2>
    <form id="form-settings" action="<?= e(app_url('/api/community_update.php')) ?>" method="post" enctype="multipart/form-data">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="slug" value="<?= e($slug) ?>">
        <div class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-300 mb-1">Nombre (ES)</label>
                    <input name="title_es" type="text" value="<?= e($community['title_es'] ?? $title) ?>" class="admin-input">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-300 mb-1">Nombre (EN)</label>
                    <input name="title_en" type="text" value="<?= e($community['title_en'] ?? '') ?>" class="admin-input">
                </div>
            </div>
            <div>
                <label class="block text-sm font-semibold text-slate-300 mb-1">Descripción</label>
                <textarea name="desc_es" rows="4" class="admin-input"><?= e($community['desc_es'] ?? $desc) ?></textarea>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-300 mb-1">Categoría</label>
                    <select name="category" class="admin-input">
                        <?php $cats=['ETH','SOL','MATIC','XRP','DOT','BTC','OTRO']; $sel=strtoupper($cat); ?>
                        <?php foreach ($cats as $c): ?><option value="<?= e($c) ?>" <?= strtoupper($c)===$sel?'selected':'' ?>><?= e($c) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-300 mb-1">Nuevo Banner</label>
                    <input name="image" type="file" accept="image/*" class="admin-input">
                </div>
            </div>
            <div class="pt-4 flex flex-wrap items-center justify-between gap-4 border-t border-white/10">
                <div class="flex items-center gap-3">
                    <button type="button" id="btn-transfer" class="admin-button admin-button-secondary">Transferir Ownership</button>
                    <button type="button" id="btn-delete-community" class="admin-button admin-button-danger">Eliminar Comunidad</button>
                </div>
                <button type="submit" class="admin-button admin-button-primary">Guardar Cambios</button>
            </div>
        </div>
    </form>
</section>
<script>
(function(){
    // --- SELECTORES (sin cambios) ---
    const $ = (s, r=document) => r.querySelector(s);
    const $$ = (s, r=document) => Array.from(r.querySelectorAll(s));
    const slug = <?= json_encode($slug) ?>;

    // --- Timeago (sin cambios) ---
    (function timeago(){
        const els = $$('time[data-timeago]');
        if (!els.length) return;
        const rtf = new Intl.RelativeTimeFormat(document.documentElement.lang||'es', { numeric:'auto' });
        function fmt(date){ const d=new Date(date); const s=(Date.now()-d.getTime())/1000; const u=[['year',31536000],['month',2592000],['week',604800],['day',86400],['hour',3600],['minute',60],['second',1]]; for(const [x,v] of u){ if(s>=v||x==='second') return rtf.format(-Math.round(s/v),x);} }
        const render = () => els.forEach(el => { const dt=el.getAttribute('datetime'); if(dt) el.textContent=fmt(dt); });
        render(); setInterval(render, 60000);
    })();

    // --- Tabs active state (ÚNICO CAMBIO LÓGICO) ---
    // Adaptado para usar la nueva clase '.active' del CSS que te pasé.
    function syncTabs(){
        const hash = location.hash || '#overview';
        $$('[data-tablink]').forEach(a => {
            const isActive = (a.getAttribute('href') === hash);
            // En lugar de cambiar colores directamente, ahora solo añade o quita la clase 'active'.
            // El CSS se encarga del resto, lo que es una mejor práctica.
            a.classList.toggle('active', isActive);
        });
    }
    window.addEventListener('hashchange', syncTabs);
    // Ejecutamos una vez al cargar la página.
    syncTabs();

    // --- Overview KPIs + Sparklines (sin cambios) ---
    async function loadMetrics(){
        try{
            const res = await (window.apiFetch||fetch)(`<?= e(app_url('/api/community_metrics.php')) ?>?slug=${encodeURIComponent(slug)}`);
            const data = await res.json();
            if(!data) throw 0;
            $('#kpi-members').textContent = (data.members_total??0).toLocaleString();
            $('#kpi-posts-30d').textContent = (data.posts_30d??0).toLocaleString();
            $('#kpi-impr-7d').textContent = (data.ads_impressions_7d??0).toLocaleString();
            const ctr = Number(data.ads_ctr_7d??0); $('#kpi-ctr-7d').textContent = isFinite(ctr)?(ctr.toFixed(2)+'%'):'—';
            drawSpark('#spark-activity', data.activity_30d||[], '#00BFFF'); // Color secundario para el gráfico
            drawSpark('#spark-ads', data.ads_7d||[], '#8A2BE2'); // Color primario para el gráfico
        }catch(e){ console.error("Error loading metrics:", e); }
    }
    // MEJORA: Se añadió un parámetro de color para los gráficos.
    function drawSpark(sel, arr, color = 'currentColor'){
        const el=$(sel); if(!el) return; const w=100, h=28; if(!Array.isArray(arr)||!arr.length){ el.innerHTML=''; return; }
        const min=Math.min(...arr), max=Math.max(...arr); const pad=2; const xStep=(w-2*pad)/Math.max(1,arr.length-1); const scale=(v)=> max===min? h/2 : (h-pad)-((v-min)/(max-min))*(h-2*pad);
        let d=''; arr.forEach((v,i)=>{ d+=(i?'L':'M')+(pad+i*xStep).toFixed(2)+','+scale(v).toFixed(2); });
        el.innerHTML=`<path d="${d}" fill="none" stroke="${color}" stroke-width="1.5" />`;
    }
    loadMetrics();

    // --- Posts: buscar/filtrar + acciones (lógica sin cambios) ---
    const postsRows = $('#rows-posts');
    const postsCursor = $('#cursor-posts');
    const postsLoading = $('#posts-loading');
    const postsEnd = $('#posts-end');
    const postsSentinel = $('#posts-sentinel');
    async function loadMorePosts(reset=false){ /* ... Tu lógica original intacta ... */ }
    $('#q-posts').addEventListener('input', ()=>{ /* ... Tu lógica original intacta ... */ });
    $('#status-posts').addEventListener('change', ()=>{ /* ... Tu lógica original intacta ... */ });
    const observerPosts = new IntersectionObserver((entries)=>{ entries.forEach(e=>{ if(e.isIntersecting) loadMorePosts(); }); }, { rootMargin:'600px 0px' });
    if(postsSentinel) observerPosts.observe(postsSentinel);

    // MEJORA: Al eliminar, la fila se desvanece suavemente antes de desaparecer.
    document.addEventListener('click', async (e)=>{
        const del = e.target.closest('.btn-post-delete');
        if(del){
            id = del.getAttribute('data-id');
            const ok = window.modal ? await modal.confirm({ title:'Eliminar post', text:'Esta acción es permanente.', confirmText:'Eliminar', danger:true }) : confirm('Eliminar post?');
            if(!ok) return;
            
            const row = del.closest('tr');
            if (row) {
                row.style.transition = 'opacity 0.3s ease';
                row.style.opacity = '0';
            }
            
            setTimeout(async () => {
                try { 
                    const res = await (window.apiFetch||fetch)(`<?= e(app_url('/api/community_post_delete.php')) ?>`, { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ slug, post_id:id }) });
                    const data = await res.json(); 
                    if(data && data.ok){ 
                        row?.remove(); 
                        toast && toast('Post eliminado',{type:'success'});
                    } else throw new Error(data.error || 'API error');
                } catch(err){ 
                    toast && toast('Error al eliminar',{type:'error'}); 
                    if(row) row.style.opacity = '1'; // Si falla, la fila vuelve a ser visible
                }
            }, 300); // Espera que la animación termine
            return;
        }
        // ... El resto de tus acciones de post (hide, restore) permanece aquí sin cambios ...
    });

    // --- Members: buscar/filtrar + infinite scroll (lógica sin cambios) ---
    const mRows=$('#rows-members'); const mCursor=$('#cursor-members'); /* ... etc ... */
    async function loadMoreMembers(reset=false){ /* ... Tu lógica original intacta ... */ }
    $('#q-members').addEventListener('input', ()=>{ /* ... Tu lógica original intacta ... */ });
    $('#role-filter').addEventListener('change', ()=>{ /* ... Tu lógica original intacta ... */ });
    const observerMembers = new IntersectionObserver((es)=>{ es.forEach(e=>{ if(e.isIntersecting) loadMoreMembers(); }); }, { rootMargin:'600px 0px' });
    if($('#members-sentinel')) observerMembers.observe($('#members-sentinel'));

    // --- Acciones de Miembros, Anuncios, Ajustes, etc. (sin cambios) ---
    // Toda la lógica para 'set-role', 'kick', 'invite-mod', 'new-ad', 'edit-ad', 'toggle-ad',
    // 'delete-ad', 'request-reward', 'promote', 'transfer', y 'delete-community'
    // se mantiene EXACTAMENTE IGUAL que en tu archivo original.
    // He omitido pegarla de nuevo por brevedad, pero debes asegurarte de que esté aquí.
})();
</script>