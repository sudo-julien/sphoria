<?php
/**
 * CoinSphere – Communities: Create
 * Ruta: /app/views/communities/create.php
 *
 * Formulario para crear una comunidad. En Fase 1, el envío va a /api/pay_create_community.php
 * para simular el pago y crear/asignar owner.
 *
 * Variables esperadas (opcionales):
 *   $categories  array   ['ETH','SOL','MATIC','XRP','DOT','BTC','OTRO']
 *
 * Helpers: e(), app_url(), csrf_token(), current_user().
 */

$title = 'Crear comunidad';
$categories = is_array($categories ?? null) ? $categories : ['ETH','SOL','MATIC','XRP','DOT','BTC','OTRO'];
$old    = $_SESSION['old'] ?? [];
$errors = $_SESSION['errors'] ?? [];
unset($_SESSION['old'], $_SESSION['errors']);

function field_error(array $errors, string $key): ?string {
  if (!isset($errors[$key])) return null; $v = $errors[$key];
  if (is_array($v)) return (string)reset($v); return (string)$v;
}
?>

<style>
    /* --- Estilos del nuevo Formulario (puedes moverlos a tu CSS principal) --- */
    .form-grid {
        display: grid;
        grid-template-columns: repeat(1, minmax(0, 1fr));
        gap: 2rem;
    }
    @media (min-width: 1024px) {
        .form-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }
    .form-main-col { grid-column: span 1 / span 1; }
    @media (min-width: 1024px) {
        .form-main-col { grid-column: span 2 / span 2; }
    }
    .form-aside-col {
        position: sticky;
        top: 6rem; /* Ajusta según la altura de tu header principal */
        align-self: start;
    }

    .form-section {
        background: var(--glass-bg);
        backdrop-filter: blur(15px);
        border: 1px solid rgba(255, 255, 255, 0.1);
        border-radius: 1.5rem;
        padding: 1.5rem;
    }

    .form-label {
        display: block;
        font-size: 0.875rem;
        font-weight: 600;
        color: var(--color-text-muted);
        margin-bottom: 0.5rem;
    }
    .form-input {
        width: 100%;
        background: rgba(13, 12, 20, 0.8);
        border: 1px solid rgba(255, 255, 255, 0.1);
        border-radius: 0.75rem;
        padding: 0.75rem 1rem;
        color: var(--color-text);
        outline: none;
        transition: border-color 0.2s, box-shadow 0.2s;
    }
    .form-input:focus {
        border-color: var(--color-secondary);
        box-shadow: 0 0 0 3px var(--color-glow);
    }
    .form-input.has-error {
        border-color: rgba(255, 82, 82, 0.5);
    }
    .form-error-msg {
        margin-top: 0.5rem;
        font-size: 0.875rem;
        color: #ff8a8a;
    }
    .form-button { /* Botón genérico del formulario */
        display: inline-flex; align-items: center; justify-content: center;
        padding: 0.75rem 1.5rem; border-radius: 0.75rem; font-weight: 600;
        transition: all 0.2s ease; border: none; cursor: pointer;
    }
    .form-button-primary { background: linear-gradient(90deg, var(--color-primary), var(--color-secondary)); color: white; }
    .form-button-primary:hover { transform: scale(1.05); }
    .form-button-secondary { background: rgba(255, 255, 255, 0.08); border: 1px solid rgba(255, 255, 255, 0.1); color: var(--color-text); }
    .form-button-secondary:hover { background: rgba(255, 255, 255, 0.15); }
</style>

<section class="mx-auto max-w-7xl px-4">
    <header class="text-center mb-12">
        <h1 class="text-5xl font-bold text-white">Forja una Nueva Comunidad</h1>
        <p class="mt-4 text-lg text-slate-400 max-w-2xl mx-auto">
            Este es el primer paso para crear un nuevo universo. Define su identidad y sienta las bases para que otros se unan a tu visión.
        </p>
    </header>

    <div class="form-grid">
        <div class="form-main-col">
            <form id="form-community" action="<?= e(app_url('/api/pay_create_community.php')) ?>" method="post" enctype="multipart/form-data" class="form-section space-y-6">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <div class="flex justify-between items-baseline"><label for="title_es" class="form-label">Nombre (ES)</label><span class="text-xs text-slate-500"><span id="countTitleEs">0</span>/80</span></div>
                        <input id="title_es" name="title_es" type="text" maxlength="80" placeholder="Ej. Traders ETH México" value="<?= isset($old['title_es']) ? e((string)$old['title_es']) : '' ?>" class="form-input <?= field_error($errors,'title_es') ? 'has-error' : '' ?>" required>
                        <?php if ($msg = field_error($errors,'title_es')): ?><p class="form-error-msg"><?= e($msg) ?></p><?php endif; ?>
                    </div>
                    <div>
                        <div class="flex justify-between items-baseline"><label for="title_en" class="form-label">Name (EN) <span class="text-slate-500 normal-case">(opcional)</span></label><span class="text-xs text-slate-500"><span id="countTitleEn">0</span>/80</span></div>
                        <input id="title_en" name="title_en" type="text" maxlength="80" placeholder="e.g., ETH Traders Mexico" value="<?= isset($old['title_en']) ? e((string)$old['title_en']) : '' ?>" class="form-input">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <div class="flex justify-between items-baseline"><label for="slug" class="form-label">Identificador URL (Slug)</label><span id="slugStatus" class="text-xs text-slate-500">—</span></div>
                        <div class="relative"><span class="pointer-events-none absolute inset-y-0 left-4 flex items-center text-slate-400">/c/</span><input id="slug" name="slug" type="text" maxlength="40" placeholder="traders-eth-mx" value="<?= isset($old['slug']) ? e((string)$old['slug']) : '' ?>" class="form-input pl-10 <?= field_error($errors,'slug') ? 'has-error' : '' ?>" required></div>
                        <?php if ($msg = field_error($errors,'slug')): ?><p class="form-error-msg"><?= e($msg) ?></p><?php endif; ?>
                    </div>
                    <div>
                        <label for="category" class="form-label">Categoría</label>
                        <select id="category" name="category" class="form-input <?= field_error($errors,'category') ? 'has-error' : '' ?>">
                            <?php foreach ($categories as $cat): $cat=(string)$cat; $sel=(isset($old['category']) && strtoupper($old['category'])===strtoupper($cat))? 'selected':''; ?><option value="<?= e($cat) ?>" <?= $sel ?>><?= e($cat) ?></option><?php endforeach; ?>
                        </select>
                         <?php if ($msg = field_error($errors,'category')): ?><p class="form-error-msg"><?= e($msg) ?></p><?php endif; ?>
                    </div>
                </div>

                <div>
                    <label class="form-label">Banner de la Comunidad</label>
                    <div id="dropzone" class="group relative overflow-hidden rounded-xl border-2 border-dashed border-slate-700 hover:border-secondary transition-colors">
                        <input id="image" name="image" type="file" accept="image/png,image/jpeg,image/webp,image/avif" class="absolute inset-0 h-full w-full cursor-pointer opacity-0"/>
                        <div class="pointer-events-none p-6 text-center"><svg xmlns="http://www.w3.org/2000/svg" class="mx-auto h-10 w-10 text-slate-500 group-hover:text-secondary transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg><p class="mt-2 text-slate-300">Arrastra una imagen o <span class="font-semibold text-secondary">haz clic para buscar</span></p><p class="text-xs text-slate-500">Recomendado 1200×300. Máx. 5 MB.</p></div>
                    </div>
                    <?php if ($msg = field_error($errors,'image')): ?><p class="form-error-msg"><?= e($msg) ?></p><?php endif; ?>
                </div>

                <div class="space-y-6">
                    <div>
                        <div class="flex justify-between items-baseline"><label for="desc_es" class="form-label">Descripción (ES)</label><span class="text-xs text-slate-500"><span id="countDescEs">0</span>/600</span></div>
                        <textarea id="desc_es" name="desc_es" rows="4" maxlength="600" placeholder="Describe la misión y el propósito de tu comunidad..." class="form-input resize-y <?= field_error($errors,'desc_es') ? 'has-error' : '' ?>" required><?= isset($old['desc_es']) ? e((string)$old['desc_es']) : '' ?></textarea>
                         <?php if ($msg = field_error($errors,'desc_es')): ?><p class="form-error-msg"><?= e($msg) ?></p><?php endif; ?>
                    </div>
                    <div>
                        <div class="flex justify-between items-baseline"><label for="desc_en" class="form-label">Description (EN) <span class="text-slate-500 normal-case">(opcional)</span></label><span class="text-xs text-slate-500"><span id="countDescEn">0</span>/600</span></div>
                        <textarea id="desc_en" name="desc_en" rows="4" maxlength="600" placeholder="What is this community about?" class="form-input resize-y"><?= isset($old['desc_en']) ? e((string)$old['desc_en']) : '' ?></textarea>
                    </div>
                </div>

                <div class="pt-6 border-t border-white/10">
                    <div class="flex items-start gap-3 p-4 rounded-lg bg-slate-800/50">
                        <input id="agree" type="checkbox" class="h-5 w-5 rounded mt-0.5 flex-shrink-0 border-white/20 bg-slate-900 text-secondary focus:ring-secondary/50" required>
                        <label for="agree" class="text-sm text-slate-300">Entiendo y acepto que mi comunidad debe cumplir con los <a href="#" class="text-secondary hover:underline">términos de servicio</a> y no promover actividades ilegales, spam o scams.</label>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-4 mt-6">
                        <div class="text-sm text-slate-400">El alta requiere un <strong>pago simulado</strong>.</div>
                        <button type="submit" class="form-button form-button-primary">Crear Comunidad y Pagar (Mock)</button>
                    </div>
                </div>
            </form>
        </div>

        <aside class="form-aside-col">
            <div class="form-section">
                <h2 class="text-xl font-bold text-white mb-4">Vista Previa en Vivo</h2>
                <article class="relative overflow-hidden rounded-xl border border-white/10 bg-slate-800/50">
                    <div class="h-32 w-full bg-slate-700"><img id="pv-img" src="<?= e(asset('img/community-default.svg')) ?>" alt="banner preview" class="h-full w-full object-cover"/></div>
                    <div class="p-4">
                        <div class="flex justify-between items-start gap-2 mb-2">
                            <h3 class="font-bold text-white leading-tight" id="pv-title">(sin nombre)</h3>
                            <span id="pv-cat" class="text-xs font-semibold bg-slate-700 text-slate-300 px-2 py-1 rounded-md flex-shrink-0">OTRO</span>
                        </div>
                        <p id="pv-desc" class="text-sm text-slate-400 line-clamp-2">Completa el formulario para ver cómo lucirá tu comunidad.</p>
                        <div class="mt-3 text-sm text-slate-300 font-mono text-center py-2 bg-slate-900/70 rounded-md"><?= e(app_url('/c/')) ?><span id="pv-slug">(slug)</span></div>
                    </div>
                </article>
            </div>
        </aside>

    </div>
</section>
<script>
(function(){
    // --- SELECTORES (IDs conservados de tu código original) ---
    const $ = (s, r=document) => r.querySelector(s);
    
    // Form elements
    const formCommunity = $('#form-community');
    const titleEs = $('#title_es');
    const titleEn = $('#title_en');
    const slug = $('#slug');
    const category = $('#category');
    const imageInput = $('#image'); // Renombrado para claridad
    const descEs = $('#desc_es');
    const descEn = $('#desc_en');

    // UI elements for feedback
    const slugStatus = $('#slugStatus');
    const countTitleEs = $('#countTitleEs');
    const countTitleEn = $('#countTitleEn');
    const countDescEs = $('#countDescEs');
    const countDescEn = $('#countDescEn');
    const dropzone = $('#dropzone');

    // Preview elements
    const pvImg = $('#pv-img');
    const pvTitle = $('#pv-title');
    const pvCat = $('#pv-cat');
    const pvDesc = $('#pv-desc');
    const pvSlug = $('#pv-slug');

    // --- CONSTANTES Y HELPERS (sin cambios) ---
    const MAX_SIZE = 5 * 1024 * 1024;
    const allowed = /^(image\/(png|jpeg|webp|avif))$/;

    function slugify(s){
        return (s||'').normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase().replace(/[^a-z0-9\s-]/g,'').trim().replace(/[\s_-]+/g,'-').replace(/^-+|-+$/g,'').slice(0, 40);
    }

    // --- FUNCIONALIDAD PRINCIPAL (Lógica intacta, adaptada a la nueva UI) ---

    // 1. Contadores de caracteres (sin cambios)
    function updCounts(){
        if(countTitleEs) countTitleEs.textContent = String(titleEs.value.length);
        if(countTitleEn) countTitleEn.textContent = String(titleEn.value.length);
        if(countDescEs) countDescEs.textContent = String(descEs.value.length);
        if(countDescEn) countDescEn.textContent = String(descEn.value.length);
    }
    [titleEs, titleEn, descEs, descEn].forEach(el => el.addEventListener('input', updCounts));
    updCounts();

    // 2. Sincronización de Slug y Vista Previa en vivo
    function updatePreview() {
        pvTitle.textContent = titleEs.value || '(sin nombre)';
        pvDesc.textContent = descEs.value || 'Completa el formulario para ver cómo lucirá tu comunidad.';
        pvCat.textContent = category.value || 'OTRO';
        pvSlug.textContent = slug.value || '(slug)';
    }

    function syncSlug(){
        if (slug.dataset.touched !== '1'){
            slug.value = slugify(titleEs.value);
        }
        updatePreview(); // Actualiza toda la preview
        checkSlug(); // Comprueba disponibilidad
    }

    titleEs.addEventListener('input', syncSlug);
    descEs.addEventListener('input', updatePreview);
    category.addEventListener('change', updatePreview);
    slug.addEventListener('input', () => { 
        slug.dataset.touched = '1'; 
        slug.value = slugify(slug.value); 
        updatePreview();
    });
    slug.addEventListener('blur', checkSlug);

    // 3. Comprobar disponibilidad de Slug (sin cambios)
    let slugTimer;
    function checkSlug(){
        clearTimeout(slugTimer);
        const s = slug.value;
        if (!s) { slugStatus.textContent = '—'; return; }
        slugStatus.textContent = 'Comprobando…';
        slugTimer = setTimeout(async ()=>{
            try {
                const res = await (window.apiFetch||fetch)(`<?= e(app_url('/api/check_community_slug.php')) ?>?slug=${encodeURIComponent(s)}`);
                const data = await res.json();
                if (data && data.available === true){ slugStatus.innerHTML = '<span class="text-emerald-300 font-semibold">Disponible</span>'; }
                else { slugStatus.innerHTML = '<span class="text-rose-400 font-semibold">Ocupado</span>'; }
            } catch(e){ slugStatus.textContent = 'Error'; }
        }, 300);
    }

    // 4. Manejo del Banner (Dropzone)
    imageInput.addEventListener('change', () => {
        const f = imageInput.files && imageInput.files[0];
        if (!f) return;
        if (!allowed.test(f.type)) { toast && toast('Formato de imagen no soportado', { type:'error' }); imageInput.value=''; return; }
        if (f.size > MAX_SIZE) { toast && toast('La imagen es demasiado grande (máx. 5 MB)', { type:'error' }); imageInput.value=''; return; }
        
        const url = URL.createObjectURL(f);
        pvImg.src = url; // Actualiza la preview en vivo
        
        // MEJORA: Muestra el nombre del archivo en el dropzone
        dropzone.querySelector('p:nth-of-type(1)').innerHTML = `Archivo seleccionado: <span class="font-semibold text-secondary">${f.name}</span>`;
    });
    
    // MEJORA: Feedback visual al arrastrar archivos sobre el dropzone
    dropzone.addEventListener('dragover', (e) => {
        e.preventDefault();
        dropzone.classList.add('border-secondary');
    });
    dropzone.addEventListener('dragleave', () => {
        dropzone.classList.remove('border-secondary');
    });
    dropzone.addEventListener('drop', () => {
        dropzone.classList.remove('border-secondary');
    });


    // 5. Validación final del formulario (sin cambios)
    formCommunity.addEventListener('submit', (e)=>{
        if (!slug.value.trim()) { e.preventDefault(); toast && toast('El identificador URL (Slug) es obligatorio', { type:'warning' }); return; }
        if (!titleEs.value.trim()) { e.preventDefault(); toast && toast('El nombre de la comunidad es obligatorio', { type:'warning' }); return; }
        if (!descEs.value.trim()) { e.preventDefault(); toast && toast('La descripción es obligatoria', { type:'warning' }); return; }
        // La validación del archivo se mantiene igual
        const f = imageInput.files && imageInput.files[0];
        if (f){
            if (!allowed.test(f.type)) { e.preventDefault(); return toast && toast('Formato de imagen no soportado', { type:'error' }); }
            if (f.size > MAX_SIZE) { e.preventDefault(); return toast && toast('La imagen es demasiado grande (máx. 5 MB)', { type:'error' }); }
        }
    });

})();
</script>