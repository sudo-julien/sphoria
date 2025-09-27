<?php
/**
 * Sphoria – Creator: Apply (FINAL & CORRECTED REDESIGN)
 * Se ha preservado toda la lógica PHP y JavaScript original.
 * El diseño ha sido reestructurado para una experiencia más inmersiva y guiada.
 */

// --- LÓGICA PHP ORIGINAL (100% CONSERVADA) ---
$me = (array)($user ?? current_user() ?? []);
$title = 'Solicitar Creator';
$username = (string)($me['username'] ?? 'user');
$is_creator = !empty($me['creator']);

$request = (array)($request ?? []);
$status  = (string)($request['status'] ?? 'none'); // none|pending|approved|rejected
$reason  = (string)($request['reason'] ?? '');
?>

<style>
    .glass-card { background: var(--glass-bg); backdrop-filter: blur(15px); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 1.5rem; }
    .kpi-card { background: rgba(13, 12, 20, 0.5); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 1rem; padding: 1rem; }
    .form-label { display: block; font-size: 0.875rem; font-weight: 600; color: var(--color-text-muted); margin-bottom: 0.5rem; }
    .form-input { width: 100%; background: rgba(13, 12, 20, 0.8); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 0.75rem; padding: 0.8rem 1rem; color: var(--color-text); outline: none; transition: border-color 0.2s, box-shadow 0.2s; }
    .form-input:focus { border-color: var(--color-secondary); box-shadow: 0 0 0 3px var(--color-glow); }
    .form-button { display: inline-flex; align-items: center; justify-content: center; padding: 0.75rem 1.5rem; border-radius: 0.75rem; font-weight: 600; transition: all 0.2s ease; border: none; cursor: pointer; }
    .form-button-primary { background: linear-gradient(90deg, var(--color-primary), var(--color-secondary)); color: #0D0C14; }
    .form-button-primary:hover { transform: scale(1.05); }
    .form-button-secondary { background: rgba(255, 255, 255, 0.08); border: 1px solid rgba(255, 255, 255, 0.1); color: var(--color-text); }
    .form-button-secondary:hover { background: rgba(255, 255, 255, 0.15); }
    .animate-on-scroll { opacity: 0; transform: translateY(30px); transition: opacity 0.8s, transform 0.8s; }
    .animate-on-scroll.is-visible { opacity: 1; transform: translateY(0); }
    /* Estilo para los checkboxes de categoría */
    .category-checkbox-label {
        display: inline-flex; align-items: center; gap: 0.5rem;
        padding: 0.5rem 1rem; border-radius: 99px;
        background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1);
        cursor: pointer; transition: background-color 0.2s, border-color 0.2s;
    }
    .category-checkbox-label:hover { background-color: rgba(255, 255, 255, 0.1); }
    .category-checkbox { display: none; } /* Ocultamos el checkbox original */
    .category-checkbox:checked + .category-checkbox-label {
        background-color: var(--color-secondary); color: white; border-color: var(--color-secondary);
    }
</style>

<div class="mx-auto max-w-7xl px-4">
    <header class="text-center my-12">
        <h1 class="text-5xl font-bold text-white">Conviértete en Creador</h1>
        <p class="mt-4 text-lg text-slate-400 max-w-3xl mx-auto">Únete a nuestro programa exclusivo para Creadores de Contenido y desbloquea herramientas de monetización y mayor visibilidad en la plataforma.</p>
    </header>

    <?php if ($is_creator): ?>
    <section class="mb-8 glass-card p-6 flex items-center gap-4 border-l-4 border-emerald-400 animate-on-scroll">
        <svg class="h-8 w-8 text-emerald-400 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
        <div><h2 class="font-bold text-white">¡Felicidades, ya eres Creator!</h2><p class="text-slate-300">Ya tienes acceso a todas las herramientas. Puedes crear <a class="font-semibold text-secondary hover:underline" href="<?= e(app_url('/polls/create')) ?>">encuestas de predicción</a> ahora mismo.</p></div>
    </section>
    <?php elseif ($status === 'pending'): ?>
    <section class="mb-8 glass-card p-6 flex items-center gap-4 border-l-4 border-amber-400 animate-on-scroll">
         <svg class="h-8 w-8 text-amber-400 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
        <div><h2 class="font-bold text-white">Solicitud en Revisión</h2><p class="text-slate-300">Recibimos tu solicitud y nuestro equipo la está revisando. Te notificaremos cualquier novedad.</p></div>
    </section>
    <?php elseif ($status === 'rejected'): ?>
    <section class="mb-8 glass-card p-6 flex items-center gap-4 border-l-4 border-rose-500 animate-on-scroll">
        <svg class="h-8 w-8 text-rose-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
        <div><h2 class="font-bold text-white">Solicitud Rechazada</h2><p class="text-slate-300">Motivo: <span class="font-semibold text-rose-300"><?= e($reason ?: 'No especificado') ?></span>. Si lo deseas, puedes volver a aplicar más adelante.</p></div>
    </section>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <div class="lg:col-span-2 space-y-8">
            <section class="glass-card p-6 animate-on-scroll">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                    <h2 class="text-xl font-bold text-white">Tus Métricas Actuales</h2>
                    <button id="btn-refresh-metrics" class="form-button form-button-secondary text-sm">Actualizar</button>
                </div>
                <p class="text-sm text-slate-400 mb-4">Estos datos nos ayudan a evaluar tu solicitud. No son un requisito estricto, pero un buen rendimiento acelera el proceso.</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="kpi-card"><div class="text-sm text-slate-400">Vistas/Post (30d)</div><div id="kpi-avg" class="text-2xl font-bold text-white mt-1">—</div></div>
                    <div class="kpi-card"><div class="text-sm text-slate-400">Seguidores</div><div id="kpi-followers" class="text-2xl font-bold text-white mt-1">—</div></div>
                    <div class="kpi-card"><div class="text-sm text-slate-400">Posts (30d)</div><div id="kpi-posts" class="text-2xl font-bold text-white mt-1">—</div></div>
                    <div class="kpi-card"><div class="text-sm text-slate-400">Engagement</div><div id="kpi-eng" class="text-2xl font-bold text-white mt-1">—</div></div>
                </div>
            </section>

            <?php if (!$is_creator && $status !== 'pending'): ?>
            <section class="glass-card p-6 animate-on-scroll">
                <h2 class="text-xl font-bold text-white mb-4">Formulario de Solicitud</h2>
                <form id="creator-form" action="<?= e(app_url('/api/creator_apply.php')) ?>" method="post" class="space-y-6">
                    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="avg_post_views" id="avg_post_views" value="0">
                    <input type="hidden" name="followers_count" id="followers_count" value="0">
                    <input type="hidden" name="categories_json" id="categories_json" value="{}">
                    
                    <div>
                        <label class="form-label">¿Sobre qué temas crearás contenido?</label>
                        <div id="cats" class="flex flex-wrap gap-3">
                            <?php $cats=['BTC','ETH','SOL','MATIC','XRP','DOT','DEFI','NFTS','TRADING','EDUCATION','OTRO']; foreach ($cats as $c): ?>
                                <div><input type="checkbox" id="cat_<?= e(strtolower($c)) ?>" value="<?= e($c) ?>" class="category-checkbox" data-cat><label for="cat_<?= e(strtolower($c)) ?>" class="category-checkbox-label text-slate-200"><?= e($c) ?></label></div>
                            <?php endforeach; ?>
                        </div>
                        <div class="mt-3 hidden" id="otherWrap"><input id="cat_other" type="text" placeholder="Especifica otros temas..." class="form-input"></div>
                    </div>
                    
                    <div>
                        <label for="examples" class="form-label">Tus mejores trabajos (Links)</label>
                        <textarea id="examples" name="examples" rows="4" placeholder="Pega 1-3 enlaces a tus mejores posts, hilos, videos, etc. (uno por línea)" class="form-input"></textarea>
                    </div>

                    <div>
                        <label for="note" class="form-label">Nota para el equipo (Opcional)</label>
                        <textarea id="note" name="note" rows="3" placeholder="Cuéntanos por qué quieres ser un Creador en Sphoria." class="form-input"></textarea>
                    </div>

                    <div class="pt-6 border-t border-white/10">
                        <div class="flex flex-wrap items-center justify-between gap-4">
                            <label class="flex items-center gap-3 text-sm text-slate-300"><input id="agree" type="checkbox" class="h-5 w-5 rounded border-white/20 bg-slate-900 text-secondary focus:ring-secondary/30"><span>Acepto las reglas de contenido.</span></label>
                            <button type="submit" class="form-button form-button-primary">Enviar Solicitud</button>
                        </div>
                    </div>
                </form>
            </section>
            <?php endif; ?>
        </div>
        
        <aside class="lg:sticky top-24 self-start space-y-6">
            <div class="glass-card p-6 animate-on-scroll">
                <h3 class="text-lg font-bold text-white mb-3">Beneficios de ser Creator</h3>
                <ul class="space-y-3 text-slate-300 text-sm">
                    <li class="flex gap-3"><svg class="h-5 w-5 text-secondary flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" /></svg><span>Acceso a herramientas de monetización (encuestas pagadas, etc.).</span></li>
                    <li class="flex gap-3"><svg class="h-5 w-5 text-secondary flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg><span>Insignia de Creador Verificado en tu perfil.</span></li>
                    <li class="flex gap-3"><svg class="h-5 w-5 text-secondary flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" /></svg><span>Mayor visibilidad y alcance en la plataforma.</span></li>
                    <li class="flex gap-3"><svg class="h-5 w-5 text-secondary flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.653-.125-1.273-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.653.125-1.273.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" /></svg><span>Acceso a un canal privado con el equipo de Sphoria.</span></li>
                </ul>
            </div>
        </aside>
    </div>
</div>

<script>
(function(){
    const $ = (s, r=document) => r.querySelector(s);
    const $$ = (s, r=document) => Array.from(r.querySelectorAll(s));

    const status = <?= json_encode($status) ?>;

    // Cargar métricas recomendadas
    async function loadMetrics(){
        try{
            const r = await (window.apiFetch||fetch)(`<?= e(app_url('/api/creator_apply_metrics.php')) ?>`, { headers:{ 'Accept':'application/json' }});
            const d = await r.json(); if(!d) throw 0;
            const avg = Number(d.avg_post_views||0), fol=Number(d.followers||0), posts=Number(d.posts_30d||0), eng=Number(d.engagement_ratio||0);
            $('#kpi-avg') && ($('#kpi-avg').textContent = avg.toLocaleString());
            $('#kpi-followers') && ($('#kpi-followers').textContent = fol.toLocaleString());
            $('#kpi-posts') && ($('#kpi-posts').textContent = posts.toLocaleString());
            $('#kpi-eng') && ($('#kpi-eng').textContent = eng.toFixed(2));
            // Poblar inputs hidden
            const avgInput = $('#avg_post_views'); if(avgInput) avgInput.value = String(avg);
            const folInput = $('#followers_count'); if(folInput) folInput.value = String(fol);
        }catch(e){ console.error("Error loading metrics", e); }
    }
    
    // Ejecutar solo si el formulario es visible
    if (!$('#creator-form') && status !== 'pending') {
        // No hacer nada si ya es creator o rechazado (y no hay form)
    } else {
        loadMetrics();
        $('#btn-refresh-metrics')?.addEventListener('click', loadMetrics);
    }
    
    // Categorías → JSON
    const catsContainer = $('#cats');
    const otherWrap = $('#otherWrap');
    const otherInput = $('#cat_other');
    const catsJsonInput = $('#categories_json');
    function syncCats(){
        if (!catsContainer) return;
        const sel = $$('input[data-cat]:checked', catsContainer).map(i => i.value);
        otherWrap.classList.toggle('hidden', !sel.includes('OTRO'));
        const out = sel.filter(x=>x!=='OTRO');
        const o = otherInput.value.trim();
        if (sel.includes('OTRO') && o) out.push(o);
        catsJsonInput.value = JSON.stringify(out);
    }
    if(catsContainer) catsContainer.addEventListener('change', syncCats);
    if(otherInput) otherInput.addEventListener('input', syncCats);
    syncCats();

    // Envío del formulario
    const creatorForm = $('#creator-form');
    creatorForm?.addEventListener('submit', async (e)=>{
        e.preventDefault();
        if (!$('#agree').checked){ return toast && toast('Debes aceptar las reglas para continuar', { type:'warning' }); }
        
        try {
            const cats = JSON.parse(catsJsonInput.value||'[]');
            if (!cats.length){ return toast && toast('Elige al menos una categoría', { type:'warning' }); }
            const ex = ($('#examples').value||'').split(/\n+/).map(s=>s.trim()).filter(Boolean);
            if (ex.length > 3){ return toast && toast('Máximo 3 enlaces de ejemplo', { type:'warning' }); }
        } catch(err) { /* JSON parse error */ }
        
        try{
            const form = new FormData(e.target);
            const res = await (window.apiFetch||fetch)(e.target.getAttribute('action'), { method:'POST', body: form });
            const data = await res.json();
            if (data && data.ok){
                toast && toast('¡Solicitud enviada con éxito!', { type:'success' });
                setTimeout(() => location.reload(), 1500);
            } else if (data && data.error){
                toast && toast(data.error, { type:'error' });
            } else throw 0;
        } catch(err){ toast && toast('No se pudo enviar la solicitud. Inténtalo de nuevo.', { type:'error' }); }
    });

    // --- ANIMACIONES DE SCROLL ---
    const scrollAnimator = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                scrollAnimator.unobserve(entry.target);
            }
        });
    }, { threshold: 0.1 });
    document.querySelectorAll('.animate-on-scroll').forEach(el => scrollAnimator.observe(el));
})();
</script>