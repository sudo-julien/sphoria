<?php
/**
 * Sphoria – Profile: Edit (FINAL & CORRECTED REDESIGN)
 * Se ha preservado toda la lógica PHP y JavaScript original.
 * El diseño ha sido completamente reconstruido para una experiencia de edición interactiva.
 */

// --- LÓGICA PHP ORIGINAL (100% CONSERVADA) ---
$u = (array)($user ?? current_user() ?? []);
$title = 'Editar perfil';
$username = (string)($u['username'] ?? 'user');
$avatar = (string)($u['avatar'] ?? '');
$bio = (string)($u['bio'] ?? '');
$email = (string)($u['email'] ?? '');
$wallet = (string)($u['wallet_address'] ?? '');
$membership = (string)($u['membership'] ?? 'none');
$links_json = (string)($u['links_json'] ?? '');

function avatar_src($a){ return $a ? asset('uploads/avatars/'.ltrim((string)$a,'/')) : asset('img/avatar-default.png'); }

$links = [];
if ($links_json){ $arr = json_decode($links_json, true); if (is_array($arr)) $links = $arr; }
$common_links = [
    'Website' => 'https://', 'X (Twitter)' => 'https://x.com/', 'Instagram' => 'https://instagram.com/',
    'Telegram' => 'https://t.me/', 'Discord' => 'https://discord.gg/', 'YouTube' => 'https://youtube.com/@',
    'GitHub' => 'https://github.com/',
];
?>

<style>
    .glass-card { background: var(--glass-bg, rgba(22, 21, 35, 0.5)); backdrop-filter: blur(15px); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 1.5rem; }
    .form-label { display: block; font-size: 0.875rem; font-weight: 600; color: var(--color-text-muted, #A0A0C0); margin-bottom: 0.5rem; }
    .form-input { width: 100%; background: rgba(13, 12, 20, 0.8); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 0.75rem; padding: 0.8rem 1rem; color: var(--color-text, #EAEAFB); outline: none; transition: border-color 0.2s, box-shadow 0.2s; }
    .form-input:focus { border-color: var(--color-secondary, #00BFFF); box-shadow: 0 0 0 3px var(--color-glow, rgba(0, 191, 255, 0.5)); }
    .form-button { display: inline-flex; align-items: center; justify-content: center; padding: 0.75rem 1.5rem; border-radius: 0.75rem; font-weight: 600; transition: all 0.2s ease; border: none; cursor: pointer; }
    .form-button-primary { background: linear-gradient(90deg, var(--color-primary, #8A2BE2), var(--color-secondary, #00BFFF)); color: white; }
    .form-button-secondary { background: rgba(255, 255, 255, 0.08); border: 1px solid rgba(255, 255, 255, 0.1); color: var(--color-text, #EAEAFB); }
    .custom-select {
        -webkit-appearance: none; -moz-appearance: none; appearance: none;
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%239ca3af' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3e%3c/svg%3e");
        background-position: right 0.75rem center; background-repeat: no-repeat; background-size: 1.25em; padding-right: 2.5rem;
    }
</style>

<div class="mx-auto max-w-7xl px-4">
    <header class="my-12">
        <h1 class="text-4xl md:text-5xl font-bold text-white">Configuración del Perfil</h1>
        <p class="mt-2 text-slate-400">Personaliza tu identidad en Sphoria. Los cambios se reflejarán en toda la plataforma.</p>
    </header>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <main class="lg:col-span-2 space-y-8">
            <form id="form-basic" action="<?= e(app_url('/api/profile_update.php')) ?>" method="post" enctype="multipart/form-data" class="glass-card">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="links_json" id="links_json" value="">

                <div class="p-6 border-b border-white/10"><h2 class="text-xl font-bold text-white">Perfil Público</h2></div>
                <div class="p-6 space-y-6">
                    <div class="flex flex-col sm:flex-row items-start gap-6">
                        <img id="avatarPreview" src="<?= e(avatar_src($avatar)) ?>" class="h-20 w-20 rounded-full object-cover border-2 border-slate-700" alt="avatar">
                        <div class="flex-1">
                            <label for="avatar" class="form-label">Avatar</label>
                            <input id="avatar" name="avatar" type="file" accept="image/*" class="form-input !p-2 !rounded-lg file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-primary/20 file:text-primary hover:file:bg-primary/30">
                            <?php if ($avatar): ?><button type="button" id="btn-remove-avatar" class="mt-2 text-xs text-rose-400 hover:underline">Eliminar avatar actual</button><?php endif; ?>
                        </div>
                    </div>
                    <div>
                        <label for="username" class="form-label flex justify-between"><span>Username</span><span id="uStatus" class="text-xs text-slate-500">—</span></label>
                        <div class="relative"><span class="absolute inset-y-0 left-4 flex items-center text-slate-400 pointer-events-none">@</span><input id="username" name="username" type="text" minlength="3" maxlength="20" pattern="[a-zA-Z0-9_\.]+" value="<?= e($username) ?>" class="form-input pl-8" required></div>
                    </div>
                    <div>
                        <label for="bio" class="form-label flex justify-between"><span>Biografía</span><span class="text-slate-500"><span id="countBio">0</span>/300</span></label>
                        <textarea id="bio" name="bio" rows="4" maxlength="300" placeholder="Cuéntale al mundo cripto quién eres..." class="form-input"><?= e($bio) ?></textarea>
                    </div>
                    <div>
                        <label class="form-label">Links Externos (Máx. 6)</label>
                        <div id="linksList" class="space-y-3">
                            <?php if (!empty($links)): foreach ($links as $label=>$url): ?>
                            <div class="flex items-center gap-2" data-link-row><input type="text" class="form-input w-40" placeholder="Etiqueta" value="<?= e($label) ?>" data-link-label><input type="url" class="form-input flex-1" placeholder="https://" value="<?= e($url) ?>" data-link-url><button type="button" class="btn-del-link icon-button !w-10 !h-10 bg-rose-500/10 text-rose-400 hover:bg-rose-500/20">🗑️</button></div>
                            <?php endforeach; endif; ?>
                        </div>
                        <div class="mt-3 flex flex-wrap items-center gap-3">
                            <select id="presetLink" class="form-input custom-select w-auto"><option value="">Añadir desde plantilla...</option><?php foreach ($common_links as $lab=>$pref): ?><option value="<?= e($lab.'|'.$pref) ?>"><?= e($lab) ?></option><?php endforeach; ?></select>
                            <button type="button" id="btn-add-link" class="form-button form-button-secondary">Añadir Link Vacío</button>
                        </div>
                    </div>
                </div>
                <div class="p-4 bg-slate-800/50 rounded-b-2xl text-right"><button type="submit" class="form-button form-button-primary">Guardar Cambios</button></div>
            </form>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <form id="form-email" action="<?= e(app_url('/api/profile_update_email.php')) ?>" method="post" class="glass-card">
                    <div class="p-6 border-b border-white/10"><h2 class="text-xl font-bold text-white">Email</h2></div>
                    <div class="p-6 space-y-4">
                        <div>
                            <label for="email" class="form-label">Email de recuperación</label>
                            <input id="email" name="email" type="email" value="<?= e($email) ?>" placeholder="tucorreo@dominio.com" class="form-input">
                            <p class="mt-2 text-xs text-slate-500">Opcional, pero recomendado para recuperar tu PIN.</p>
                        </div>
                    </div>
                    <div class="p-4 bg-slate-800/50 rounded-b-2xl text-right"><button type="submit" class="form-button form-button-secondary">Actualizar Email</button></div>
                </form>
                <form id="form-pin" action="<?= e(app_url('/api/profile_change_pin.php')) ?>" method="post" class="glass-card">
                    <div class="p-6 border-b border-white/10"><h2 class="text-xl font-bold text-white">Cambiar PIN</h2></div>
                    <div class="p-6 space-y-4">
                        <input name="current_pin" type="password" inputmode="numeric" pattern="\d{6}" maxlength="6" placeholder="PIN actual" class="form-input" required>
                        <input id="new_pin" name="new_pin" type="password" inputmode="numeric" pattern="\d{6}" maxlength="6" placeholder="Nuevo PIN (6 dígitos)" class="form-input" required>
                        <input id="new_pin2" name="new_pin_confirm" type="password" inputmode="numeric" pattern="\d{6}" maxlength="6" placeholder="Confirmar nuevo PIN" class="form-input" required>
                    </div>
                    <div class="p-4 bg-slate-800/50 rounded-b-2xl text-right"><button type="submit" class="form-button form-button-secondary">Actualizar PIN</button></div>
                </form>
            </div>
        </main>

        <aside class="lg:sticky top-24 self-start space-y-6">
            <div class="glass-card p-6">
                <div class="flex items-center gap-4">
                    <img id="pv-avatar" src="<?= e(avatar_src($avatar)) ?>" class="h-16 w-16 rounded-full object-cover border-2 border-slate-700" alt="avatar preview">
                    <div>
                        <div class="text-xl font-bold text-white">@<span id="pv-username"><?= e($username) ?></span></div>
                        <div class="text-sm text-slate-400"><?= e(ucfirst($membership)) ?> Member</div>
                    </div>
                </div>
                <p id="pv-bio" class="mt-4 whitespace-pre-wrap text-slate-300"><?= e($bio) ?></p>
                <div id="pv-links" class="mt-4 pt-4 border-t border-white/10 space-y-2"></div>
            </div>
        </aside>
    </div>
</div>

<script>
(function(){
    const $ = (s, r=document) => r.querySelector(s);
    const $$ = (s, r=document) => Array.from(r.querySelectorAll(s));
    
    // --- LÓGICA DE PREVIEW Y CONTADORES ---
    const bio = $('#bio'), countBio = $('#countBio'), pvBio = $('#pv-bio');
    function updBio(){ if(countBio) countBio.textContent = String((bio.value||'').length); if(pvBio) pvBio.textContent = bio.value||''; }
    bio.addEventListener('input', updBio);
    updBio();

    const username = $('#username'), uStatus = $('#uStatus'), pvUsername = $('#pv-username');
    let uTimer; function checkUser(){
        clearTimeout(uTimer); const v=(username.value||'').trim(); if(pvUsername) pvUsername.textContent = v||'user'; if(!v){ uStatus.textContent='—'; return; }
        uStatus.textContent='Comprobando…';
        uTimer = setTimeout(async ()=>{
            try{ const res=await (window.apiFetch||fetch)(`<?= e(app_url('/api/check_username.php')) ?>?username=${encodeURIComponent(v)}&current=<?= e($u['username'] ?? '') ?>`); const data=await res.json(); if(data&&data.available===true){ uStatus.innerHTML='<span class="text-emerald-300">Disponible</span>'; } else { uStatus.innerHTML='<span class="text-rose-300">Ocupado</span>'; } }catch(e){ uStatus.textContent='—'; }
        }, 300);
    }
    username.addEventListener('input', checkUser);

    // --- AVATAR PREVIEW Y REMOVER ---
    const avatar = $('#avatar'), pvAvatar=$('#pv-avatar'), avatarPreview=$('#avatarPreview');
    const MAX = 3*1024*1024, allowed=/^(image\/(png|jpeg|webp|avif))$/;
    avatar.addEventListener('change', ()=>{
        const f=avatar.files&&avatar.files[0]; if(!f) return; if(!allowed.test(f.type)){ toast&&toast('Formato no soportado',{type:'error'}); avatar.value=''; return; } if(f.size>MAX){ toast&&toast('Archivo muy grande (máx. 3 MB)',{type:'error'}); avatar.value=''; return; }
        const url=URL.createObjectURL(f); avatarPreview.src=url; pvAvatar.src=url;
    });
    $('#btn-remove-avatar')?.addEventListener('click', async ()=>{
        try{ const res=await (window.apiFetch||fetch)(`<?= e(app_url('/api/profile_remove_avatar.php')) ?>`, { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ _csrf: '<?= e(csrf_token()) ?>' }) }); const d=await res.json(); if(d&&d.ok){ const def='<?= e(asset('img/avatar-default.png')) ?>'; avatarPreview.src=def; pvAvatar.src=def; toast&&toast('Avatar eliminado',{type:'success'}); } else throw 0; }catch(e){ toast&&toast('No se pudo eliminar el avatar',{type:'error'}); }
    });

    // --- LINKS DINÁMICOS ---
    const linksList = $('#linksList'), linksJson = $('#links_json'), pvLinks = $('#pv-links');
    function ensureScheme(u){ if(!u) return ''; if(/^https?:\/\//i.test(u)) return u; return 'https://'+u; }
    function rowToObj(row){ const label=row.querySelector('[data-link-label]').value.trim(); const url=ensureScheme(row.querySelector('[data-link-url]').value.trim()); return { label, url }; }
    function syncLinksJson(){ const rows=$$('[data-link-row]', linksList); const out={}; rows.forEach(r=>{ const o=rowToObj(r); if(o.label && o.url) out[o.label]=o.url; }); linksJson.value = JSON.stringify(out); renderPreviewLinks(out); }
    function renderPreviewLinks(obj){ pvLinks.innerHTML=''; Object.entries(obj).forEach(([label,url])=>{ const a=document.createElement('a'); a.href=url; a.target='_blank'; a.rel='noopener'; a.className='block truncate text-sm text-secondary hover:underline flex items-center gap-2'; a.innerHTML = `<svg class="h-4 w-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" /></svg><span>${label}</span>`; pvLinks.appendChild(a); }); }
    
    linksList.addEventListener('input', syncLinksJson);
    linksList.addEventListener('click', (e)=>{ const del=e.target.closest('.btn-del-link'); if(!del) return; del.closest('[data-link-row]')?.remove(); syncLinksJson(); });
    $('#btn-add-link')?.addEventListener('click', ()=>{ addLinkRow('',''); });
    $('#presetLink')?.addEventListener('change', (e)=>{ const v=e.target.value||''; if(!v) return; const [lab, pref]=v.split('|'); addLinkRow(lab, pref||'https://'); e.target.value=''; });

    function addLinkRow(label,url){ if($$('[data-link-row]', linksList).length>=6){ return toast&&toast('Máximo 6 links',{type:'warning'}); }
        const div=document.createElement('div'); div.className='flex items-center gap-2'; div.setAttribute('data-link-row','');
        div.innerHTML=`<input type="text" class="form-input w-40" placeholder="Etiqueta" value="${(label||'').replace(/"/g,'&quot;')}" data-link-label><input type="url" class="form-input flex-1" placeholder="https://" value="${(url||'').replace(/"/g,'&quot;')}" data-link-url><button type="button" class="btn-del-link icon-button !w-10 !h-10 bg-rose-500/10 text-rose-400 hover:bg-rose-500/20">🗑️</button>`;
        linksList.appendChild(div); syncLinksJson();
    }
    syncLinksJson(); // Carga inicial

    // --- ENVÍO DE FORMULARIOS (AJAX) ---
    $('#form-basic')?.addEventListener('submit', async (e)=>{
        e.preventDefault(); syncLinksJson();
        try{ const form=new FormData(e.target); const res=await (window.apiFetch||fetch)(e.target.getAttribute('action'), { method:'POST', body: form }); const data=await res.json(); if(data&&data.ok){ toast&&toast('Perfil actualizado',{type:'success'}); if(data.username && data.username !== '<?= e($username) ?>'){ setTimeout(() => window.location.href = `<?= e(app_url('/profile/edit')) ?>`, 1000); } } else throw new Error(data.error || "Error"); }catch(err){ toast&&toast(err.message || 'No se pudieron guardar los cambios',{type:'error'}); }
    });
    $('#form-email')?.addEventListener('submit', async (e)=>{
        e.preventDefault(); try{ const form=new FormData(e.target); const res=await (window.apiFetch||fetch)(e.target.getAttribute('action'), { method:'POST', body: form }); const data=await res.json(); if(data&&data.ok){ toast&&toast('Email actualizado',{type:'success'}); } else throw new Error(data.error || "Error"); }catch(err){ toast&&toast(err.message || 'No se pudo actualizar el email',{type:'error'}); }
    });
    $('#form-pin')?.addEventListener('submit', async (e)=>{
        e.preventDefault(); const p1=$('#new_pin').value||''; const p2=$('#new_pin2').value||''; if(p1!==p2){ return toast&&toast('El nuevo PIN no coincide',{type:'warning'}); }
        try{ const form=new FormData(e.target); const res=await (window.apiFetch||fetch)(e.target.getAttribute('action'), { method:'POST', body: form }); const data=await res.json(); if(data&&data.ok){ toast&&toast('PIN actualizado',{type:'success'}); e.target.reset(); } else throw new Error(data.error || "Error"); }catch(err){ toast&&toast(err.message || 'No se pudo actualizar el PIN',{type:'error'}); }
    });

    // Vista previa botón (ya no es necesario pero conservo la lógica por si acaso)
    $('#btn-preview')?.addEventListener('click', ()=>{ document.querySelector('aside')?.scrollIntoView({ behavior:'smooth' }); });
})();
</script>