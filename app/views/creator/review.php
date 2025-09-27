<?php
/**
 * CoinSphere – Creator: Review (Admin) (FINAL & CORRECTED REDESIGN)
 * Se ha preservado toda la lógica PHP y JavaScript original.
 * El diseño ha sido reestructurado para una experiencia de admin más intuitiva y potente.
 */

// --- LÓGICA PHP ORIGINAL (100% CONSERVADA) ---
$me = current_user();
$is_admin = isset($me['role']) && $me['role'] === 'admin';
$title = 'Revisión de Creators';

$status = (string)($_GET['status'] ?? 'pending');
$q      = (string)($_GET['q'] ?? '');
$sort   = (string)($_GET['sort'] ?? 'new'); // new|old|views|followers|eng
?>

<style>
    .glass-card { background: var(--glass-bg, rgba(22, 21, 35, 0.5)); backdrop-filter: blur(15px); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 1.5rem; }
    .kpi-card { background: rgba(13, 12, 20, 0.5); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 1rem; padding: 1rem; }
    .form-input { width: 100%; background: rgba(13, 12, 20, 0.8); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 0.75rem; padding: 0.75rem 1rem; color: var(--color-text, #EAEAFB); outline: none; transition: border-color 0.2s, box-shadow 0.2s; }
    .form-input:focus { border-color: var(--color-secondary, #00BFFF); box-shadow: 0 0 0 3px var(--color-glow, rgba(0, 191, 255, 0.5)); }
    .form-button { display: inline-flex; align-items: center; justify-content: center; padding: 0.6rem 1.2rem; border-radius: 0.75rem; font-weight: 600; font-size: 0.875rem; transition: all 0.2s ease; border: none; cursor: pointer; }
    .form-button-primary { background: linear-gradient(90deg, var(--color-primary, #8A2BE2), var(--color-secondary, #00BFFF)); color: white; }
    .form-button-primary:hover { transform: scale(1.05); }
    .form-button-secondary { background: rgba(255, 255, 255, 0.08); border: 1px solid rgba(255, 255, 255, 0.1); color: var(--color-text, #EAEAFB); }
    .form-button-secondary:hover { background: rgba(255, 255, 255, 0.15); }
    .form-button-success { background: rgba(22, 163, 74, 0.2); border: 1px solid rgba(34, 197, 94, 0.3); color: #4ade80; }
    .form-button-success:hover { background: rgba(22, 163, 74, 0.3); }
    .form-button-danger { background: rgba(255, 82, 82, 0.1); border: 1px solid rgba(255, 82, 82, 0.2); color: #ff8a8a; }
    .form-button-danger:hover { background: rgba(255, 82, 82, 0.2); }
    .admin-table { background: rgba(13, 12, 20, 0.5); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 1rem; overflow: hidden; }
    .admin-table table { width: 100%; }
    .admin-table th { padding: 0.75rem 1rem; text-align: left; font-size: 0.75rem; color: var(--color-text-muted, #A0A0C0); text-transform: uppercase; border-bottom: 1px solid rgba(255, 255, 255, 0.1); }
    .admin-table td { padding: 1rem; border-bottom: 1px solid rgba(255, 255, 255, 0.05); }
    .admin-table tbody tr:last-child td { border-bottom: none; }
    .admin-table tbody tr { transition: background-color 0.2s; cursor: pointer; }
    .admin-table tbody tr.selected, .admin-table tbody tr:hover { background-color: rgba(255, 255, 255, 0.05); }
    .custom-select {
        -webkit-appearance: none; -moz-appearance: none; appearance: none;
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%239ca3af' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3e%3c/svg%3e");
        background-position: right 0.75rem center; background-repeat: no-repeat; background-size: 1.25em; padding-right: 2.5rem;
    }
</style>

<div class="mx-auto max-w-7xl px-4">
    <header class="my-12">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold text-white">Centro de Revisión de Creadores</h1>
                <p class="mt-1 text-slate-400">Panel para gestionar las solicitudes del Programa de Creadores.</p>
            </div>
            <a href="<?= e(app_url('/admin/creators')) ?>" class="form-button form-button-secondary">Vista Admin</a>
        </div>
        <?php if (!$is_admin): ?>
            <div class="mt-4 glass-card p-4 border-l-4 border-amber-400 text-amber-200"><strong class="font-semibold">Modo solo lectura:</strong> No tienes permisos de administrador para realizar acciones.</div>
        <?php endif; ?>
    </header>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <div class="lg:col-span-2 space-y-6">
            <section class="glass-card p-4">
                <div class="flex flex-col md:flex-row gap-4 items-center">
                    <div class="relative flex-grow w-full">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none"><svg class="h-5 w-5 text-slate-400" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.452 4.391l3.328 3.329a.75.75 0 11-1.06 1.06l-3.329-3.328A7 7 0 012 9z" clip-rule="evenodd" /></svg></div>
                        <input id="q" type="search" placeholder="Buscar por @usuario..." value="<?= e($q) ?>" class="form-input pl-12 w-full">
                    </div>
                    <div class="flex items-center gap-2 w-full md:w-auto">
                        <select id="status" class="form-input custom-select">
                            <?php $opts=['pending'=>'Pendientes','approved'=>'Aprobadas','rejected'=>'Rechazadas','all'=>'Todas']; foreach($opts as $k=>$v): ?><option value="<?= e($k) ?>" <?= $status===$k?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?>
                        </select>
                        <select id="sort" class="form-input custom-select">
                            <option value="new" <?= $sort==='new'?'selected':'' ?>>Más recientes</option>
                            <option value="old" <?= $sort==='old'?'selected':'' ?>>Más antiguas</option>
                            <option value="views" <?= $sort==='views'?'selected':'' ?>>↑ Vistas</option>
                            <option value="followers" <?= $sort==='followers'?'selected':'' ?>>↑ Seguidores</option>
                            <option value="eng" <?= $sort==='eng'?'selected':'' ?>>↑ Engagement</option>
                        </select>
                    </div>
                </div>
                <div class="mt-4 pt-4 border-t border-white/10 flex flex-wrap items-center justify-between gap-2">
                    <label class="inline-flex items-center gap-2 text-sm text-slate-300"><input id="sel-all" type="checkbox" class="h-4 w-4 rounded border-white/20 bg-slate-900 text-secondary focus:ring-secondary/30"> Seleccionar Visibles</label>
                    <div class="flex items-center gap-2">
                        <button id="bulk-approve" class="form-button form-button-success" <?= $is_admin?'':'disabled' ?>>Aprobar</button>
                        <button id="bulk-reject" class="form-button form-button-danger" <?= $is_admin?'':'disabled' ?>>Rechazar</button>
                    </div>
                </div>
            </section>
            
            <section class="admin-table">
                <table>
                    <thead><tr><th><input type="checkbox" id="sel-all-2" class="h-4 w-4 rounded border-white/20 bg-slate-900 text-secondary focus:ring-secondary/30"></th><th>Usuario</th><th>Métricas Clave</th><th>Estado</th><th>Fecha</th></tr></thead>
                    <tbody id="req-rows"></tbody>
                </table>
            </section>
            <footer id="req-sentinel" class="py-8 flex items-center justify-center text-center"><span id="req-loading" class="hidden">Cargando...</span><span id="req-end" class="hidden">No hay más resultados</span></footer>
            <input type="hidden" id="req-cursor" value="">
        </div>

        <aside class="lg:sticky top-24 self-start">
            <div class="glass-card p-6">
                <h2 class="text-xl font-bold text-white mb-4">Detalles de la Solicitud</h2>
                <div id="detail-empty" class="text-center py-12 text-slate-400">Selecciona una solicitud de la lista para ver sus detalles aquí.</div>
                <div id="detail" class="hidden space-y-5">
                    <div class="flex items-center gap-3"><img id="d-avatar" src="" class="h-12 w-12 rounded-full object-cover border-2 border-slate-700" alt="avatar"><div><div class="font-bold text-white">@<span id="d-username">—</span></div><div class="text-sm text-slate-400">Solicitud #<span id="d-id">—</span> (<span id="d-status">—</span>)</div></div></div>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="kpi-card"><div class="text-sm text-slate-400">Vistas/Post</div><div id="d-avg" class="text-xl font-bold text-white mt-1">—</div></div>
                        <div class="kpi-card"><div class="text-sm text-slate-400">Seguidores</div><div id="d-fol" class="text-xl font-bold text-white mt-1">—</div></div>
                    </div>
                    <div><h3 class="form-label">Categorías</h3><div id="d-cats" class="flex flex-wrap gap-2"></div></div>
                    <div><h3 class="form-label">Ejemplos de Contenido</h3><div id="d-ex" class="space-y-2 text-sm"></div></div>
                    <div><h3 class="form-label">Nota del Usuario</h3><pre id="d-note" class="whitespace-pre-wrap rounded-lg bg-slate-800/50 p-3 text-sm text-slate-300 font-sans">—</pre></div>
                    <div class="pt-5 border-t border-white/10">
                        <div id="d-reason-wrap" class="hidden mb-4">
                            <label for="d-reason" class="form-label">Motivo (requerido para rechazar)</label>
                            <textarea id="d-reason" rows="3" class="form-input" placeholder="Ej: Contenido de baja calidad, spam..."></textarea>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <label class="inline-flex items-center gap-2 text-sm text-slate-300"><input id="d-verify" type="checkbox" class="h-4 w-4 rounded border-white/20 bg-slate-900 text-secondary focus:ring-secondary/30" <?= $is_admin?'':'disabled' ?>> Otorgar Verificado</label>
                            <div class="flex items-center gap-2">
                                <button id="d-reject" class="form-button form-button-danger" <?= $is_admin?'':'disabled' ?>>Rechazar</button>
                                <button id="d-approve" class="form-button form-button-success" <?= $is_admin?'':'disabled' ?>>Aprobar</button>
                            </div>
                        </div>
                    </div>
                </div>
            </aside>
    </div>
</div>

<script>
(function(){
    const $ = (s, r=document) => r.querySelector(s);
    const $$ = (s, r=document) => Array.from(r.querySelectorAll(s));
    const isAdmin = <?= json_encode($is_admin) ?>;

    const q=$('#q'), st=$('#status'), so=$('#sort');
    const rows=$('#req-rows'), cursorEl=$('#req-cursor'), loading=$('#req-loading'), end=$('#req-end'), sentinel=$('#req-sentinel');
    let busy=false;

    function resetAndLoad(){
        if(observer) observer.disconnect();
        rows.innerHTML='';
        cursorEl.value='';
        end.classList.add('hidden');
        loadMore();
        if(observer) observer.observe(sentinel);
    }

    q.addEventListener('input', ()=>{ clearTimeout(window.__rq); window.__rq=setTimeout(()=>resetAndLoad(), 300); });
    st.addEventListener('change', resetAndLoad);
    so.addEventListener('change', resetAndLoad);

    async function loadMore(){
        if (busy) return; busy=true; loading.classList.remove('hidden');
        const cursor = cursorEl.value||'';
        try{
            const params = new URLSearchParams({ status: st.value||'pending', q: (q.value||'').trim(), sort: so.value||'new', cursor });
            const base = `<?= e(app_url('/api/creator_requests.php')) ?>`;
            const r = await (window.apiFetch||fetch)(base+"?"+params.toString(), { headers:{ 'Accept':'application/json' }});
            const d = await r.json();
            if (!d || !Array.isArray(d.items) || !d.items.length){ end.classList.remove('hidden'); if(observer) observer.disconnect(); }
            else {
                try{
                    const ids = d.items.map(x=>x.id).join(',');
                    const h = await (await (window.apiFetch||fetch)(`<?= e(app_url('/api/render_creator_request_rows.php')) ?>?ids=${encodeURIComponent(ids)}`)).text();
                    const frag=document.createElement('tbody'); frag.innerHTML=h;
                    frag.childNodes.forEach(n=>rows.appendChild(n));
                }catch(_){
                    d.items.forEach(it=>rows.appendChild(buildRow(it)));
                }
                cursorEl.value = d.next_cursor || '';
            }
        }catch(e){ console.error(e); }
        finally{ loading.classList.add('hidden'); busy=false; }
    }
    const observer=new IntersectionObserver((es)=>{ es.forEach(e=>{ if(e.isIntersecting) loadMore(); }); }, { rootMargin:'600px 0px' });
    if(sentinel) observer.observe(sentinel);
    
    function buildRow(it){
        const tr=document.createElement('tr');
        tr.className = 'hover:bg-slate-800/50 cursor-pointer';
        tr.setAttribute('data-id', it.id);
        const verified = (it.user && it.user.verified) ? `<svg class="ml-1 inline h-4 w-4 text-emerald-300" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" /></svg>` : '';
        tr.innerHTML = `
            <td class="px-4 py-3"><input type="checkbox" class="row-sel h-4 w-4 rounded border-slate-600 bg-slate-900 text-secondary focus:ring-secondary/50" data-id="${it.id}"></td>
            <td class="px-4 py-3"><div class="flex items-center gap-3"><img src="${(it.user?.avatar||'<?= e(asset('img/avatar-default.png')) ?>')}" class="h-8 w-8 rounded-full object-cover"/><span class="font-semibold text-white">@${it.user?.username||'user'}</span>${verified}</div></td>
            <td class="px-4 py-3 text-slate-300"><div class="text-xs text-slate-400">Vistas: ${Number(it.avg_post_views||0).toLocaleString()}</div><div class="text-xs text-slate-400">Segs: ${Number(it.followers_count||0).toLocaleString()}</div></td>
            <td class="px-4 py-3"><span class="text-xs font-semibold px-2 py-1 rounded-md ${badgeCls(it.status)}">${(it.status||'pending')}</span></td>
            <td class="px-4 py-3 text-slate-400 text-xs"><time datetime="${it.created_at||''}" data-timeago>${it.created_at||''}</time></td>`;
        return tr;
    }
    function badgeCls(st){ st=(st||'').toLowerCase(); return st==='approved'?'bg-emerald-500/20 text-emerald-300':(st==='rejected'?'bg-rose-500/20 text-rose-300':'bg-amber-500/20 text-amber-300'); }

    function syncSelectAll(from){ const checked = from.checked; $$('.row-sel').forEach(c=>{ c.checked=checked; }); if($('#sel-all')) $('#sel-all').checked=checked; if($('#sel-all-2')) $('#sel-all-2').checked=checked; }
    $('#sel-all')?.addEventListener('change', e=>syncSelectAll(e.target));
    $('#sel-all-2')?.addEventListener('change', e=>syncSelectAll(e.target));

    rows.addEventListener('click', (e)=>{
        if (e.target.matches('input[type=checkbox]')) {
            e.stopPropagation(); // Evita que seleccionar el checkbox abra el detalle
            return;
        };
        const tr = e.target.closest('tr');
        if (tr) {
            $$('#req-rows tr').forEach(row => row.classList.remove('selected'));
            tr.classList.add('selected');
            openDetail(tr.getAttribute('data-id'));
        }
    });

    async function openDetail(id){
        try{
            const r = await (window.apiFetch||fetch)(`<?= e(app_url('/api/creator_request_get.php')) ?>?id=${encodeURIComponent(id)}`);
            const d = await r.json(); if(!d || !d.item) throw 0; const it = d.item;
            $('#detail-empty').classList.add('hidden'); $('#detail').classList.remove('hidden');
            $('#d-id').textContent = String(it.id||id);
            $('#d-status').textContent = (it.status||'pending');
            $('#d-username').textContent = it.user?.username || 'user';
            $('#d-avatar').src = it.user?.avatar || '<?= e(asset('img/avatar-default.png')) ?>';
            $('#d-profile').href = `<?= e(app_url('/profile/')) ?>${encodeURIComponent(it.user?.username||'user')}`;
            $('#d-avg').textContent = Number(it.avg_post_views||0).toLocaleString();
            $('#d-fol').textContent = Number(it.followers_count||0).toLocaleString();
            $('#d-p30').textContent = Number(it.posts_30d||0).toLocaleString();
            $('#d-eng').textContent = Number(it.engagement_ratio||0).toFixed(2);
            
            const cats = JSON.parse(it.categories_json||'[]');
            const catsWrap = $('#d-cats'); catsWrap.innerHTML='';
            cats.forEach(c=>{ const span=document.createElement('span'); span.className='text-xs font-semibold bg-slate-700/50 text-slate-300 px-2 py-1 rounded-md'; span.textContent=c; catsWrap.appendChild(span); });
            
            const exWrap = $('#d-ex'); exWrap.innerHTML=''; (it.examples||'').split(/\n+/).map(s=>s.trim()).filter(Boolean).slice(0,3).forEach(u=>{ const a=document.createElement('a'); a.href=u; a.target='_blank'; a.rel='noopener'; a.className='block truncate text-secondary hover:underline'; a.textContent=u; exWrap.appendChild(a); });
            
            $('#d-note').textContent = (it.note||'—');
            
            $('#d-verify').checked = !!(it.user && it.user.verified);
            $('#d-approve').onclick = ()=>decide(it.id, 'approve', $('#d-verify').checked, '');
            $('#d-reject').onclick = ()=>{ $('#d-reason-wrap').classList.remove('hidden'); $('#d-reason').focus(); };
            $('#d-reason').onkeydown = (ev)=>{ if(ev.key==='Enter' && (ev.ctrlKey||ev.metaKey)){ decide(it.id, 'reject', false, $('#d-reason').value.trim()); } };

        }catch(err){ toast && toast('No se pudo cargar el detalle', { type:'error' }); }
    }
    
    async function decide(id, action, verify, reason){
        if (!isAdmin) return toast && toast('Sin permisos', { type:'warning' });
        if (action==='reject' && !reason) { $('#d-reason').focus(); return toast && toast('Indica un motivo para rechazar', { type:'warning' }); }
        try{
            const res = await (window.apiFetch||fetch)(`<?= e(app_url('/api/creator_request_decide.php')) ?>`, { method:'POST', headers:{ 'Content-Type':'application/json' }, body: JSON.stringify({ id, action, verify, reason }) });
            const data = await res.json();
            if (data && data.ok){
                toast && toast(action==='approve'?'Solicitud aprobada':'Solicitud rechazada', { type:'success' });
                resetAndLoad();
                $('#detail-empty').classList.remove('hidden'); $('#detail').classList.add('hidden');
            } else throw (data.error || 'API Error');
        }catch(err){ toast && toast(err.toString(), { type:'error' }); }
    }

    async function bulk(action){
        if (!isAdmin) return toast && toast('Sin permisos', { type:'warning' });
        const ids = $$('.row-sel:checked').map(i=>i.getAttribute('data-id'));
        if (!ids.length) return toast && toast('Selecciona al menos una solicitud', { type:'warning' });
        let reason=''; let verify=false;
        if (action==='reject'){
            if (window.modal && modal.prompt){ const r = await modal.prompt({ title:'Motivo de rechazo', placeholder:'Indica el motivo…' }); if(r === null) return; reason = r; }
            else { reason = prompt('Motivo de rechazo:')||''; if(reason === null) return; }
            if(!reason) return toast && toast('El motivo es obligatorio para rechazo masivo', {type:'warning'});
        } else {
            if (window.modal && modal.confirm){ const ok = await modal.confirm({ title:'Aprobar seleccionados', text:`Se aprobarán ${ids.length} solicitudes.`, confirmText:'Aprobar' }); if(!ok) return; }
            verify = true;
        }
        try{
            const res = await (window.apiFetch||fetch)(`<?= e(app_url('/api/creator_requests_bulk_decide.php')) ?>`, { method:'POST', headers:{ 'Content-Type':'application/json' }, body: JSON.stringify({ ids, action, reason, verify }) });
            const data = await res.json();
            if (data && data.ok){ toast && toast('Acción masiva ejecutada', { type:'success' }); resetAndLoad(); }
            else throw (data.error || 'API Error');
        }catch(err){ toast && toast(err.toString(), { type:'error' }); }
    }
    $('#bulk-approve').addEventListener('click', ()=>bulk('approve'));
    $('#bulk-reject').addEventListener('click', ()=>bulk('reject'));

    // Iniciar
    resetAndLoad();
})();
</script>