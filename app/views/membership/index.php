<?php
/**
 * Sphoria – Membership: Index (FINAL & CORRECTED REDESIGN)
 * Se ha preservado toda la lógica PHP y JavaScript original.
 * El diseño ha sido completamente reconstruido para una experiencia premium y de marca.
 */

// --- LÓGICA PHP ORIGINAL (100% CONSERVADA) ---
$me = (array)($user ?? current_user() ?? []);
$title = 'Membresías';
$username = (string)($me['username'] ?? 'user');
$planNow  = strtolower((string)($me['membership'] ?? 'none'));
$endsAt   = (string)($me['membership_ends_at'] ?? '');

function badge_membership(?string $m): string {
    $m = strtolower($m ?? '');
    return match ($m) {
        'gold' => '<span class="ml-2 px-2 py-1 text-xs font-bold text-amber-900 bg-amber-400 rounded-full">GOLD</span>',
        'diamond' => '<span class="ml-2 px-2 py-1 text-xs font-bold text-sky-900 bg-sky-400 rounded-full">DIAMOND</span>',
        'platinum' => '<span class="ml-2 px-2 py-1 text-xs font-bold text-slate-900 bg-slate-300 rounded-full">PLATINUM</span>',
        default => '<span class="ml-2 px-2 py-1 text-xs font-semibold text-slate-300 bg-slate-700/50 rounded-full">FREE</span>'
    };
}
?>

<style>
    .glass-card { background: var(--glass-bg, rgba(22, 21, 35, 0.5)); backdrop-filter: blur(15px); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 1.5rem; }
    .form-input { width: 100%; background: rgba(13, 12, 20, 0.8); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 0.75rem; padding: 0.75rem 1rem; color: var(--color-text, #EAEAFB); outline: none; transition: border-color 0.2s, box-shadow 0.2s; }
    .form-input:focus { border-color: var(--color-secondary, #00BFFF); box-shadow: 0 0 0 3px var(--color-glow, rgba(0, 191, 255, 0.5)); }
    .form-button { display: inline-flex; align-items: center; justify-content: center; padding: 0.8rem 1.5rem; border-radius: 0.75rem; font-weight: 600; font-size: 1rem; transition: all 0.2s ease; border: none; cursor: pointer; }
    .animate-on-scroll { opacity: 0; transform: translateY(30px); transition: opacity 0.8s, transform 0.8s; }
    .animate-on-scroll.is-visible { opacity: 1; transform: translateY(0); }
    .custom-select {
        -webkit-appearance: none; -moz-appearance: none; appearance: none;
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%239ca3af' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3e%3c/svg%3e");
        background-position: right 0.75rem center; background-repeat: no-repeat; background-size: 1.25em; padding-right: 2.5rem;
    }
    .plan-card {
        border-width: 2px;
        transition: transform 0.3s ease, border-color 0.3s ease;
    }
    .plan-card:hover { transform: translateY(-10px); }
    .faq details { background: rgba(255,255,255,0.05); border-radius: 1rem; padding: 1rem; }
    .faq summary { cursor: pointer; font-weight: 600; color: white; }
</style>

<div class="mx-auto max-w-7xl px-4">
    <header class="text-center my-12">
        <h1 class="text-5xl font-bold text-white">Potencia tu Experiencia en Sphoria</h1>
        <p class="mt-4 text-lg text-slate-400 max-w-3xl mx-auto">Desbloquea beneficios exclusivos, acelera tus interacciones y destaca en la comunidad con una membresía premium.</p>
    </header>

    <section class="mb-12 glass-card p-6 animate-on-scroll">
        <div class="flex flex-col md:flex-row justify-between items-center gap-4">
            <div>
                <h2 class="text-slate-400">Tu Estado Actual</h2>
                <div class="text-2xl font-bold text-white flex items-center">
                    <span>@<?= e($username) ?></span> <?= badge_membership($planNow ?: 'free') ?>
                </div>
                <?php if ($endsAt): ?><div class="text-sm text-slate-500">Tu plan vence <time datetime="<?= e($endsAt) ?>" data-timeago><?= e($endsAt) ?></time>.</div><?php endif; ?>
            </div>
            <a href="#plans" class="form-button bg-slate-700/50 hover:bg-slate-600/50 text-white w-full md:w-auto">Gestionar Membresía</a>
        </div>
    </section>

    <section id="plans" class="mb-12">
        <div class="flex flex-col md:flex-row justify-between items-center gap-4 mb-8">
            <h2 class="text-3xl font-bold text-white">Elige tu Mejora</h2>
            <div class="flex items-center gap-3 bg-slate-800/50 p-2 rounded-full">
                <label for="sel-months" class="text-slate-400 pl-2">Duración:</label>
                <select id="sel-months" class="form-input custom-select bg-slate-900/80 !rounded-full !py-2">
                    <option value="1">1 Mes</option><option value="3">3 Meses</option><option value="6">6 Meses</option><option value="12">12 Meses</option>
                </select>
            </div>
        </div>

        <div id="plan-cards" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            <article class="plan-card glass-card p-6 flex flex-col border-amber-500/50 hover:border-amber-400 animate-on-scroll" data-plan="gold" style="transition-delay: 100ms;">
                <img src="<?= e(asset('img/Orbit/Gold-Orbit.svg')) ?>" class="h-24 mx-auto mb-4" alt="Membresía Gold">
                <h3 class="text-2xl font-bold text-center text-amber-300">GOLD</h3>
                <p class="text-slate-400 text-center text-sm mb-6">El balance perfecto entre velocidad y estilo.</p>
                <div class="text-center mb-6"><span class="text-5xl font-bold text-white">$<span class="price">—</span></span><span class="text-slate-400">/mes</span></div>
                <ul class="space-y-3 text-slate-300 mb-8 flex-grow">
                    <li class="flex gap-3"><span class="text-amber-400">✓</span><span>Cooldown de Posts: <strong class="cd-post">—</strong></span></li>
                    <li class="flex gap-3"><span class="text-amber-400">✓</span><span>Cooldown de DMs: <strong class="cd-dm">—</strong></span></li>
                    <li class="flex gap-3"><span class="text-amber-400">✓</span><span>Insignia y tema de perfil DORADO.</span></li>
                </ul>
                <button class="btn-buy form-button bg-amber-400 text-amber-900 font-bold" data-plan="gold">Seleccionar</button>
                <div class="mt-3 text-center text-sm text-slate-500">Total: <strong class="text-slate-400 total">—</strong></div>
            </article>

            <article class="plan-card glass-card p-6 flex flex-col border-sky-500/50 hover:border-sky-400 animate-on-scroll ring-2 ring-sky-400 shadow-2xl shadow-sky-500/20" data-plan="diamond" style="transition-delay: 200ms;">
                <div class="text-center mb-4"><span class="px-3 py-1 text-xs font-bold text-sky-900 bg-sky-300 rounded-full">MÁS POPULAR</span></div>
                <img src="<?= e(asset('img/Orbit/Diamon-Orbit.svg')) ?>" class="h-24 mx-auto mb-4" alt="Membresía Diamond">
                <h3 class="text-2xl font-bold text-center text-sky-300">DIAMOND</h3>
                <p class="text-slate-400 text-center text-sm mb-6">Para creadores y usuarios que exigen la máxima velocidad.</p>
                <div class="text-center mb-6"><span class="text-5xl font-bold text-white">$<span class="price">—</span></span><span class="text-slate-400">/mes</span></div>
                <ul class="space-y-3 text-slate-300 mb-8 flex-grow">
                    <li class="flex gap-3"><span class="text-sky-400">✓</span><span>Cooldown de Posts: <strong class="cd-post">—</strong></span></li>
                    <li class="flex gap-3"><span class="text-sky-400">✓</span><span>Cooldown de DMs: <strong class="cd-dm">—</strong></span></li>
                    <li class="flex gap-3"><span class="text-sky-400">✓</span><span>Insignia y tema de perfil DIAMANTE.</span></li>
                </ul>
                <button class="btn-buy form-button bg-sky-400 text-sky-900 font-bold" data-plan="diamond">Seleccionar</button>
                <div class="mt-3 text-center text-sm text-slate-500">Total: <strong class="text-slate-400 total">—</strong></div>
            </article>

            <article class="plan-card glass-card p-6 flex flex-col border-slate-500/50 hover:border-slate-400 animate-on-scroll" data-plan="platinum" style="transition-delay: 300ms;">
                <img src="<?= e(asset('img/Orbit/Platino-Orbit.svg')) ?>" class="h-24 mx-auto mb-4" alt="Membresía Platinum">
                <h3 class="text-2xl font-bold text-center text-slate-300">PLATINUM</h3>
                <p class="text-slate-400 text-center text-sm mb-6">El máximo estatus con un estilo único y elegante.</p>
                <div class="text-center mb-6"><span class="text-5xl font-bold text-white">$<span class="price">—</span></span><span class="text-slate-400">/mes</span></div>
                <ul class="space-y-3 text-slate-300 mb-8 flex-grow">
                    <li class="flex gap-3"><span class="text-slate-400">✓</span><span>Cooldown de Posts: <strong class="cd-post">—</strong></span></li>
                    <li class="flex gap-3"><span class="text-slate-400">✓</span><span>Cooldown de DMs: <strong class="cd-dm">—</strong></span></li>
                    <li class="flex gap-3"><span class="text-slate-400">✓</span><span>Insignia y tema de perfil PLATINO.</span></li>
                </ul>
                <button class="btn-buy form-button bg-slate-300 text-slate-900 font-bold" data-plan="platinum">Seleccionar</button>
                <div class="mt-3 text-center text-sm text-slate-500">Total: <strong class="text-slate-400 total">—</strong></div>
            </article>
        </div>
    </section>

    <section class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-12">
        <div class="glass-card p-6 animate-on-scroll">
            <h2 class="text-xl font-bold text-white mb-4">Comparativa Rápida</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="text-slate-400"><tr><th class="p-2">Beneficio</th><th class="p-2 text-center">Free</th><th class="p-2 text-center">Gold</th><th class="p-2 text-center">Diamond</th><th class="p-2 text-center">Platinum</th></tr></thead>
                    <tbody class="divide-y divide-white/10">
                        <tr class="text-slate-300">
                            <td class="p-2">Cooldown Post</td><td class="p-2 text-center">5 min</td><td class="p-2 text-center font-semibold text-amber-300" data-cd-gold-post>—</td><td class="p-2 text-center font-semibold text-sky-300" data-cd-diamond-post>—</td><td class="p-2 text-center font-semibold text-slate-300" data-cd-platinum-post>—</td>
                        </tr>
                        <tr class="text-slate-300">
                            <td class="p-2">Cooldown DM</td><td class="p-2 text-center">5 min</td><td class="p-2 text-center font-semibold text-amber-300" data-cd-gold-dm>—</td><td class="p-2 text-center font-semibold text-sky-300" data-cd-diamond-dm>—</td><td class="p-2 text-center font-semibold text-slate-300" data-cd-platinum-dm>—</td>
                        </tr>
                        <tr class="text-slate-300">
                            <td class="p-2">Insignia Especial</td><td class="p-2 text-center">❌</td><td class="p-2 text-center text-amber-300">✓</td><td class="p-2 text-center text-sky-300">✓</td><td class="p-2 text-center text-slate-300">✓</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="faq space-y-4 animate-on-scroll">
            <h2 class="text-xl font-bold text-white">Preguntas Frecuentes</h2>
            <details><summary>¿Cómo funciona el pago en Fase 1?</summary><p class="mt-2 text-slate-400 text-sm">El pago es <strong>simulado</strong>. Al seleccionar un plan, tu cuenta se actualizará en nuestra base de datos al instante, pero no se realizará ningún cobro real. En Fase 2, integraremos pagos on-chain.</p></details>
            <details><summary>¿Puedo cambiar o mejorar mi plan?</summary><p class="mt-2 text-slate-400 text-sm">Sí. Si eliges un plan superior al actual, el botón indicará "Actualizar". La duración restante de tu plan actual se convertirá y se sumará a tu nueva membresía.</p></details>
            <details><summary>¿Las membresías se renuevan automáticamente?</summary><p class="mt-2 text-slate-400 text-sm">No. En Sphoria creemos en el control total del usuario. Deberás renovar tu membresía manualmente desde esta página cuando desees.</p></details>
        </div>
    </section>
</div>

<script>
(function(){
    const $ = (s, r=document) => r.querySelector(s);
    const $$ = (s, r=document) => Array.from(r.querySelectorAll(s));

    const planOrder = { none:0, free:0, gold:1, diamond:3, platinum:2 }; // Diamond es el más alto
    const currentPlan = <?= json_encode($planNow ?: 'none') ?>;

    const FALLBACK = {
        gold:     { price_month: 5,  cd_post_min: 3, cd_dm_min: 3 },
        diamond:  { price_month: 15, cd_post_min: 1, cd_dm_min: 1 },
        platinum: { price_month: 9,  cd_post_min: 2, cd_dm_min: 2 },
    };
    const PLANS = { ...FALLBACK };

    (async function loadPlans(){
        try{
            const r = await (window.apiFetch||fetch)("<?= e(app_url('/api/membership_plans.php')) ?>", { headers:{ 'Accept':'application/json' }});
            const d = await r.json();
            if (d && d.items){
                d.items.forEach(p=>{ const k=(p.plan||'').toLowerCase(); if(k && PLANS[k]) PLANS[k] = {
                    price_month: Number(p.price_month||FALLBACK[k].price_month),
                    cd_post_min: Number(p.cooldown_post_min||FALLBACK[k].cd_post_min),
                    cd_dm_min:   Number(p.cooldown_dm_min||FALLBACK[k].cd_dm_min),
                }; });
            }
        } catch(e) { console.warn("Could not load membership plans from API, using fallback."); }
        render();
    })();

    const monthsSel = $('#sel-months');
    monthsSel.addEventListener('change', render);

    function render(){
        const months = Number(monthsSel.value||1);
        $$('#plan-cards [data-plan]').forEach(card => {
            const key = card.getAttribute('data-plan');
            const p = PLANS[key]; if (!p) return;
            const price = (p.price_month||0);
            card.querySelector('.price').textContent = price.toLocaleString();
            card.querySelector('.cd-post').textContent = (p.cd_post_min||'—') + ' min';
            card.querySelector('.cd-dm').textContent   = (p.cd_dm_min||'—')   + ' min';
            const total = price * months;
            card.querySelector('.total').textContent = total.toLocaleString(undefined, { style:'currency', currency:'USD' });

            const now = planOrder[currentPlan] ?? 0;
            const mine = (key === currentPlan);
            const higher = (planOrder[key] ?? 0) > now;
            const btn = card.querySelector('.btn-buy');
            btn.textContent = mine ? 'Renovar Plan' : (higher ? 'Actualizar Plan' : 'Activar Plan');
        });

        $('[data-cd-gold-post]')?.textContent = (PLANS.gold.cd_post_min||'—') + ' min';
        $('[data-cd-diamond-post]')?.textContent = (PLANS.diamond.cd_post_min||'—') + ' min';
        $('[data-cd-platinum-post]')?.textContent = (PLANS.platinum.cd_post_min||'—') + ' min';
        $('[data-cd-gold-dm]')?.textContent = (PLANS.gold.cd_dm_min||'—') + ' min';
        $('[data-cd-diamond-dm]')?.textContent = (PLANS.diamond.cd_dm_min||'—') + ' min';
        $('[data-cd-platinum-dm]')?.textContent = (PLANS.platinum.cd_dm_min||'—') + ' min';
    }

    document.addEventListener('click', (e)=>{
        const btn = e.target.closest('.btn-buy'); if (!btn) return;
        const plan = btn.getAttribute('data-plan');
        const months = Number(monthsSel.value||1);
        if (window.modal && modal.remote){
            const url = `<?= e(app_url('/api/pay_membership.php')) ?>?plan=${encodeURIComponent(plan)}&months=${encodeURIComponent(months)}`;
            modal.remote({ url, title: 'Confirmar plan '+plan.charAt(0).toUpperCase()+plan.slice(1), size: 'md' });
        } else {
            fetch(`<?= e(app_url('/api/pay_membership.php')) ?>`, { method:'POST', headers:{ 'Content-Type':'application/json' }, body: JSON.stringify({ plan, months }) })
                .then(r=>r.json()).then(d=>{ if(d&&d.ok){ toast&&toast('Membership activado',{type:'success'}); location.reload(); } else { throw 0; } })
                .catch(()=> toast&&toast('No se pudo activar el plan',{type:'error'}));
        }
    });

    (function timeago(){
        const els = $$('time[data-timeago]'); if (!els.length) return;
        const rtf = new Intl.RelativeTimeFormat(document.documentElement.lang||'es', { numeric:'auto' });
        function fmt(date){ const d = new Date(date); const s = (Date.now()-d.getTime())/1000; const u=[['year',31536000],['month',2592000],['week',604800],['day',86400],['hour',3600],['minute',60],['second',1]]; for(const [x,v] of u){ if(s>=v||x==='second') return rtf.format(-Math.round(s/v),x);} }
        const render = () => els.forEach(el => { const dt = el.getAttribute('datetime'); if (dt) el.textContent = fmt(dt); });
        render(); setInterval(render, 60000);
    })();
    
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