<?php
/**
 * Sphoria – Messages: Inbox (FINAL & CORRECTED REDESIGN)
 * Se ha preservado toda la lógica PHP y JavaScript original.
 * El diseño ha sido completamente reconstruido para una experiencia de mensajería premium.
 */

// --- LÓGICA PHP ORIGINAL (100% CONSERVADA) ---
$title = 'Bandeja de entrada';
$me = current_user();
$threads = is_array($threads ?? null) ? $threads : [];
$q = isset($q) ? (string)$q : (string)($_GET['q'] ?? '');
$filter = isset($filter) ? (string)$filter : (string)($_GET['filter'] ?? 'all');
$next_cursor = isset($next_cursor) ? (string)$next_cursor : null;

// --- HELPERS (Funcionalidad original) ---
function avatar_src($a){ return $a ? asset('uploads/avatars/'.ltrim((string)$a,'/')) : asset('img/avatar-default.svg'); }
function badge_membership(?string $m): string {
    $m = strtolower($m ?? '');
    return match ($m) {
        'gold' => '<span class="ml-1.5 px-2 py-0.5 text-xs font-bold text-amber-900 bg-amber-400 rounded-full">G</span>',
        'diamond' => '<span class="ml-1.5 px-2 py-0.5 text-xs font-bold text-sky-900 bg-sky-400 rounded-full">D</span>',
        'platinum' => '<span class="ml-1.5 px-2 py-0.5 text-xs font-bold text-slate-900 bg-slate-300 rounded-full">P</span>',
        default => ''
    };
}

// --- FUNCIÓN thread_item (REDiseñada para estética) ---
function thread_item(array $t): string {
    $other = (array)($t['other'] ?? []);
    $last  = (array)($t['last'] ?? []);
    $id    = (int)($t['id'] ?? 0);
    $unread= (int)($t['unread_count_for_me'] ?? 0);
    $lastAt= (string)($t['last_msg_at'] ?? '');
    $isInstant = !empty($last['is_instant']);
    ob_start(); ?>
    <a href="<?= e(app_url('/messages/' . $id)) ?>" class="thread group glass-card flex items-center gap-4 p-4 transition-all duration-200 hover:border-secondary" data-thread-id="<?= $id ?>">
        <div class="relative flex-shrink-0">
            <img src="<?= e(avatar_src($other['avatar'] ?? null)) ?>" alt="avatar" class="h-14 w-14 rounded-full object-cover border-2 border-slate-700"/>
            <?php if ($unread > 0): ?><span class="absolute -top-1 -right-1 flex h-6 w-6 items-center justify-center rounded-full bg-secondary font-bold text-xs text-black"><?= (int)$unread ?></span><?php endif; ?>
        </div>
        <div class="min-w-0 flex-1">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center min-w-0">
                    <span class="truncate font-bold text-white group-hover:text-secondary">@<?= e((string)($other['username'] ?? 'user')) ?></span>
                    <?php if (!empty($other['verified'])): ?><svg class="ml-1.5 h-4 w-4 text-secondary flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" /></svg><?php endif; ?>
                    <?= badge_membership((string)($other['membership'] ?? '')) ?>
                </div>
                <time class="shrink-0 text-xs text-slate-500" datetime="<?= e($lastAt) ?>" data-timeago><?= e($lastAt) ?></time>
            </div>
            <div class="mt-1 flex items-center gap-2 text-sm text-slate-400">
                <?php if ($isInstant): ?><span class="rounded-full bg-secondary/20 px-2 py-0.5 text-[10px] font-semibold text-secondary">INSTANT</span><?php endif; ?>
                <p class="line-clamp-1 grow text-sm <?= $unread > 0 ? 'text-slate-200 font-semibold' : 'text-slate-400' ?>"><?= e((string)($last['body'] ?? '...')) ?></p>
            </div>
        </div>
        <div class="absolute right-4 top-1/2 -translate-y-1/2 flex shrink-0 items-center gap-2 opacity-0 transition-opacity group-hover:opacity-100">
            <button class="btn-instant form-button bg-emerald-500/20 text-emerald-300 text-xs p-2 rounded-full" data-id="<?= $id ?>" title="Enviar Mensaje Instantáneo">⚡</button>
            <button class="btn-delete form-button bg-rose-500/20 text-rose-300 text-xs p-2 rounded-full" data-id="<?= $id ?>" title="Eliminar Hilo">🗑️</button>
        </div>
    </a>
    <?php return (string)ob_get_clean();
}
?>

<style>
    .glass-card { background: var(--glass-bg, rgba(22, 21, 35, 0.5)); backdrop-filter: blur(15px); border: 1px solid rgba(255, 255, 255, 0.1); }
    .form-input { width: 100%; background: rgba(13, 12, 20, 0.8); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 99px; padding: 0.75rem 1rem; color: var(--color-text, #EAEAFB); outline: none; transition: border-color 0.2s, box-shadow 0.2s; }
    .form-input:focus { border-color: var(--color-secondary, #00BFFF); box-shadow: 0 0 0 3px var(--color-glow, rgba(0, 191, 255, 0.5)); }
    .form-button { display: inline-flex; align-items: center; justify-content: center; padding: 0.75rem 1.5rem; border-radius: 99px; font-weight: 600; transition: all 0.2s ease; border: none; cursor: pointer; }
    .form-button-primary { background: linear-gradient(90deg, var(--color-primary, #8A2BE2), var(--color-secondary, #00BFFF)); color: white; }
    .form-button-primary:hover { transform: scale(1.05); }
    .form-button-secondary { background: rgba(255, 255, 255, 0.08); border: 1px solid rgba(255, 255, 255, 0.1); color: var(--color-text, #EAEAFB); }
    .form-button-secondary:hover { background: rgba(255, 255, 255, 0.15); }
    .animate-on-scroll { opacity: 0; transform: translateY(30px); transition: opacity 0.8s, transform 0.8s; }
    .animate-on-scroll.is-visible { opacity: 1; transform: translateY(0); }
    .filter-toggle {
        padding: 0.5rem 1rem; border-radius: 99px; font-size: 0.875rem; font-weight: 500;
        background-color: transparent; color: var(--color-text-muted);
        transition: background-color 0.2s, color 0.2s;
    }
    .filter-toggle.active, .filter-toggle:hover {
        background-color: var(--color-secondary); color: #0D0C14;
    }
</style>

<div class="mx-auto max-w-4xl">
    <header class="my-12 flex flex-col md:flex-row justify-between items-center gap-6">
        <div>
            <h1 class="text-4xl font-bold text-white">Bandeja de Entrada</h1>
            <p class="mt-1 text-slate-400">Comunícate de forma privada y segura dentro del ecosistema.</p>
        </div>
        <button id="btn-new" class="form-button form-button-primary w-full md:w-auto">
            <svg class="h-5 w-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" /></svg>
            Nuevo Mensaje
        </button>
    </header>

    <section class="glass-card p-4 mb-6 sticky top-4 z-20">
        <form id="filters" action="<?= e(app_url('/messages')) ?>" method="get" class="flex flex-col md:flex-row gap-4 items-center">
            <div class="relative flex-grow w-full">
                <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none"><svg class="h-5 w-5 text-slate-400" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.452 4.391l3.328 3.329a.75.75 0 11-1.06 1.06l-3.329-3.328A7 7 0 012 9z" clip-rule="evenodd" /></svg></div>
                <input id="q" name="q" type="search" placeholder="Buscar por @usuario o mensaje..." value="<?= e($q) ?>" class="form-input pl-12 w-full"/>
            </div>
            <div class="flex items-center gap-2 p-1 bg-slate-800/50 rounded-full">
                <a href="<?= e(app_url('/messages?'.http_build_query(['q'=>$q,'filter'=>'all']))) ?>" class="filter-toggle <?= $filter==='all' ? 'active' : '' ?>">Todos</a>
                <a href="<?= e(app_url('/messages?'.http_build_query(['q'=>$q,'filter'=>'unread']))) ?>" class="filter-toggle <?= $filter==='unread' ? 'active' : '' ?>">No Leídos</a>
            </div>
        </form>
    </section>

    <main id="threads" class="space-y-3">
        <?php if (empty($threads)): ?>
            <div class="glass-card p-12 text-center text-slate-400">Tu bandeja de entrada está vacía. <button id="btn-new-inline" class="font-semibold text-secondary hover:underline">Inicia una nueva conversación</button>.</div>
        <?php else: foreach ($threads as $t) { echo thread_item((array)$t); } endif; ?>
    </main>

    <footer id="list-sentinel" class="py-12 flex items-center justify-center text-center">
        <span id="list-loading" class="hidden text-slate-400 text-sm">Cargando...</span>
        <span id="list-end" class="hidden text-slate-500 text-sm">No hay más conversaciones.</span>
    </footer>
    <input type="hidden" id="next-cursor" value="<?= e($next_cursor ?? '') ?>">
</div>

<script>
(function(){
    const $ = (s, r=document) => r.querySelector(s);
    const $$ = (s, r=document) => Array.from(r.querySelectorAll(s));

    // Time ago (Lógica original intacta)
    (function timeago(){
        const els = $$('time[data-timeago]'); if (!els.length) return;
        const rtf = new Intl.RelativeTimeFormat(document.documentElement.lang||'es', { numeric:'auto' });
        function fmt(date){ const d = new Date(date); const s = (Date.now()-d.getTime())/1000; const u=[['year',31536000],['month',2592000],['week',604800],['day',86400],['hour',3600],['minute',60],['second',1]]; for(const [x,v] of u){ if(s>=v||x==='second') return rtf.format(-Math.round(s/v),u);} }
        const render = () => els.forEach(el => { const dt = el.getAttribute('datetime'); if (dt) el.textContent = fmt(dt); });
        render(); setInterval(render, 60000);
    })();

    // Modales (Lógica original intacta)
    $('#learn-instant')?.addEventListener('click', ()=>{
        if (window.modal && modal.open){ modal.open({ title:'Mensaje instantáneo', size:'md', body:`<div class="text-sm text-slate-200 space-y-2"><p><strong>Enviar ahora</strong> salta el cooldown de tu plan y empuja el mensaje al inicio del chat del destinatario.</p><p>En Fase 1 es un <em>pago simulado</em>. En Fase 2 se cobrará en tokens.</p></div>` }); }
    });
    function openNewChat(){ if(window.modal && modal.remote) modal.remote({ url: `<?= e(app_url('/api/message_new.php')) ?>`, title: 'Nuevo chat', size: 'md' }); }
    $('#btn-new')?.addEventListener('click', openNewChat);
    $('#btn-new-inline')?.addEventListener('click', openNewChat);

    // Acciones de hilos (Lógica original intacta con mejora de UX)
    document.addEventListener('click', async (e)=>{
        const instantBtn = e.target.closest('.btn-instant');
        const deleteBtn = e.target.closest('.btn-delete');
        if (instantBtn){
            e.preventDefault(); e.stopPropagation(); // Evita navegar al hacer clic en el botón
            const id = instantBtn.getAttribute('data-id');
            if (window.modal && modal.remote) modal.remote({ url: `<?= e(app_url('/api/pay_instant_message.php')) ?>?thread_id=${encodeURIComponent(id)}`, title: 'Enviar mensaje instantáneo', size: 'md' });
        }
        if (deleteBtn){
            e.preventDefault(); e.stopPropagation(); // Evita navegar al hacer clic en el botón
            const id = deleteBtn.getAttribute('data-id');
            const ok = window.modal ? await modal.confirm({ title: 'Eliminar chat', text: 'Esta conversación se eliminará solo para ti. La otra persona aún la verá.', confirmText: 'Eliminar', danger: true }) : confirm('¿Eliminar chat?');
            if (!ok) return;
            try {
                const res = await (window.apiFetch||fetch)(`<?= e(app_url('/api/messages_delete_thread.php')) ?>`, { method:'POST', headers:{ 'Content-Type':'application/json' }, body: JSON.stringify({ thread_id: id }) });
                const data = await res.json();
                if (data && data.ok){
                    const threadElement = deleteBtn.closest('.thread');
                    if(threadElement) {
                        threadElement.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
                        threadElement.style.opacity = '0';
                        threadElement.style.transform = 'scale(0.95)';
                        setTimeout(() => threadElement.remove(), 300);
                    }
                    toast && toast('Hilo eliminado', { type:'success' });
                } else throw new Error(data.error || 'API Error');
            } catch(err){ toast && toast('No se pudo eliminar', { type:'error' }); }
        }
    });
    
    // Marcar como leído al abrir (Lógica original intacta)
    document.addEventListener('click', async (e)=>{
        const card = e.target.closest('.thread'); if (!card) return;
        if(e.target.closest('button')) return; // No ejecutar si se hizo clic en un botón de acción
        const link = card.closest('a');
        if (link && link.getAttribute('href')?.includes('/messages/')){
            const id = card.getAttribute('data-thread-id');
            try{ await (window.apiFetch||fetch)(`<?= e(app_url('/api/messages_mark_read.php')) ?>`, { method:'POST', headers:{ 'Content-Type':'application/json' }, body: JSON.stringify({ thread_id: id }) }); }catch(err){}
        }
    });

    // Infinite scroll (Lógica original intacta)
    const sentinel = $('#list-sentinel'), loading = $('#list-loading'), end = $('#list-end'), list = $('#threads'), cursorEl = $('#next-cursor');
    let busy = false;
    function currentQuery(){
        const params = new URLSearchParams(window.location.search);
        const keep = ['q','filter'];
        const out = new URLSearchParams();
        keep.forEach(k => { const v = params.get(k); if (v!==null && v!=='') out.set(k,v); });
        return out.toString();
    }
    async function loadMore(){
        if (busy) return;
        const cursor = cursorEl.value || '';
        if (!cursor) { if(list.children.length > 0) end.classList.remove('hidden'); loading.classList.add('hidden'); observer.disconnect(); return; }
        busy = true; loading.classList.remove('hidden');
        try {
            const base = `<?= e(app_url('/api/messages_inbox.php')) ?>`;
            const qs = currentQuery();
            const url = base + '?' + (qs ? qs + '&' : '') + 'cursor=' + encodeURIComponent(cursor);
            const res = await (window.apiFetch||fetch)(url, { headers: { 'Accept':'application/json' } });
            const data = await res.json();
            if (!data || !Array.isArray(data.items) || data.items.length===0){ end.classList.remove('hidden'); observer.disconnect(); }
            else {
                const ids = data.items.map(t=>t.id).join(',');
                const htmlRes = await (window.apiFetch||fetch)(`<?= e(app_url('/api/render_threads.php')) ?>?ids=${encodeURIComponent(ids)}`, { headers: { 'Accept':'text/html' } });
                const html = await htmlRes.text();
                const frag = document.createElement('div');
                frag.innerHTML = html;
                frag.childNodes.forEach(n => list.appendChild(n));
                cursorEl.value = data.next_cursor || '';
            }
        } catch(err) { toast && toast('No se pudo cargar más hilos', { type:'error' }); observer.disconnect(); }
        finally { loading.classList.add('hidden'); busy = false; }
    }
    const observer = new IntersectionObserver((entries)=>{ entries.forEach(e => { if (e.isIntersecting) loadMore(); }); }, { rootMargin: '600px 0px 0px 0px' });
    if(sentinel) observer.observe(sentinel);

    // Refrescar (Lógica original intacta)
    $('#btn-refresh')?.addEventListener('click', ()=>{ location.reload(); });
})();
</script>