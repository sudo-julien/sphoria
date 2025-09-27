<?php
/**
 * Sphoria – Post: Create (FINAL & CORRECTED REDESIGN)
 * Se ha preservado toda la lógica PHP y JavaScript original.
 * El diseño ha sido completamente reconstruido para una experiencia de creación interactiva.
 */

$title = 'Crear Post';

// --- LÓGICA PHP ORIGINAL (100% CONSERVADA) ---
$old    = $_SESSION['old'] ?? [];
$errors = $_SESSION['errors'] ?? [];
unset($_SESSION['old'], $_SESSION['errors']);

function field_error(array $errors, string $key): ?string {
    if (!isset($errors[$key])) return null; $v = $errors[$key];
    if (is_array($v)) return (string)reset($v); return (string)$v;
}

$communities  = is_array($communities ?? null) ? $communities : [['id'=>1, 'title'=>'General'], ['id'=>2, 'title'=>'Solana Degens']];
$top_hashtags = is_array($top_hashtags ?? null) ? $top_hashtags : ['ETH','BTC','SOL','MATIC','XRP'];
$me = current_user();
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
    <header class="text-center my-12">
        <h1 class="text-5xl font-bold text-white">Crea tu Próxima Publicación</h1>
        <p class="mt-4 text-lg text-slate-400 max-w-2xl mx-auto">Comparte tu conocimiento, arte o ideas. El contenido de calidad es el motor de Sphoria.</p>
    </header>

    <form id="form-post" action="<?= e(app_url('/posts')) ?>" method="post" enctype="multipart/form-data" class="grid grid-cols-1 lg:grid-cols-5 gap-8">
        <div class="lg:col-span-3 space-y-6">
            <div class="glass-card p-6">
                <div class="space-y-6">
                    <div>
                        <label for="title" class="form-label flex justify-between"><span>Título *</span><span class="text-slate-500"><span id="titleCount">0</span>/120</span></label>
                        <input id="title" name="title" type="text" maxlength="120" placeholder="Un titular impactante para tu post..." value="<?= isset($old['title']) ? e((string)$old['title']) : '' ?>" class="form-input text-lg" required>
                        <?php if ($msg = field_error($errors,'title')): ?><p class="mt-1 text-xs text-rose-400"><?= e($msg) ?></p><?php endif; ?>
                    </div>
                    <div>
                        <label for="body" class="form-label flex justify-between"><span>Contenido</span><span class="text-slate-500"><span id="bodyCount">0</span>/2000</span></label>
                        <textarea id="body" name="body" rows="10" maxlength="2000" placeholder="Escribe tu contenido aquí. Puedes usar Markdown básico para dar formato..." class="form-input"><?= isset($old['body']) ? e((string)$old['body']) : '' ?></textarea>
                        <?php if ($msg = field_error($errors,'body')): ?><p class="mt-1 text-xs text-rose-400"><?= e($msg) ?></p><?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="glass-card p-6">
                <h2 class="text-xl font-bold text-white mb-4">Imágenes y Hashtags</h2>
                <div class="space-y-6">
                    <div>
                        <label class="form-label">Imágenes (hasta 6)</label>
                        <div id="dropzone" class="group relative rounded-xl border-2 border-dashed border-slate-700 hover:border-secondary transition-colors p-6 text-center">
                            <input id="images" name="images[]" type="file" accept="image/*" multiple class="absolute inset-0 h-full w-full cursor-pointer opacity-0"/>
                            <div class="pointer-events-none"><p class="text-slate-300">Arrastra tus archivos o <span class="font-semibold text-secondary">haz clic para buscar</span></p><p class="text-xs text-slate-500">Máx. 5 MB por imagen</p></div>
                        </div>
                        <div id="previews" class="mt-4 grid grid-cols-3 gap-4"></div>
                        <?php if ($msg = field_error($errors,'images')): ?><p class="mt-1 text-xs text-rose-400"><?= e($msg) ?></p><?php endif; ?>
                    </div>
                    <div>
                        <label for="hashtags" class="form-label">Hashtags</label>
                        <input id="hashtags" name="hashtags" type="text" placeholder="#ETH #BTC (separados por espacio)" value="<?= isset($old['hashtags']) ? e((string)$old['hashtags']) : '' ?>" class="form-input">
                        <div class="mt-3 flex flex-wrap gap-2">
                            <?php foreach ($top_hashtags as $tag): ?><button type="button" class="btn-add-tag form-button !text-xs !py-1 !px-3 !rounded-full form-button-secondary" data-tag="<?= e($tag) ?>">#<?= e($tag) ?></button><?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <aside class="lg:col-span-2 lg:sticky top-24 self-start space-y-6">
            <div class="glass-card p-6">
                <h2 class="text-xl font-bold text-white mb-4">Configuración y Vista Previa</h2>
                <div class="space-y-6">
                    <div>
                        <label for="community_id" class="form-label">Publicar en Comunidad</label>
                        <select id="community_id" name="community_id" class="form-input custom-select">
                            <option value="">Feed General</option>
                            <?php foreach ($communities as $c): $cid=(int)($c['id']??0); $sel = (isset($old['community_id']) && (int)$old['community_id']===$cid)?'selected':''; ?><option value="<?= $cid ?>" <?= $sel ?>><?= e((string)($c['title'] ?? 'Comunidad')) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="pt-4 border-t border-white/10">
                        <h3 class="font-semibold text-slate-300 mb-2">Vista Previa del Post</h3>
                        <article class="p-4 rounded-lg bg-slate-800/50">
                            <h4 id="pv-title" class="text-lg font-bold text-white">(Sin título)</h4>
                            <div id="pv-body" class="prose prose-sm prose-invert text-slate-300 mt-2 max-w-none"></div>
                            <div id="pv-images" class="mt-4 grid grid-cols-2 gap-2"></div>
                            <div id="pv-tags" class="mt-4 flex flex-wrap gap-2"></div>
                        </article>
                    </div>
                </div>
            </div>
            <div class="glass-card p-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <button type="button" id="btnDraft" class="form-button form-button-secondary">Guardar Borrador</button>
                    <button type="submit" class="form-button form-button-primary flex-grow">Publicar Post</button>
                </div>
                <p class="mt-3 text-center text-xs text-slate-500">Atajo: <kbd class="rounded border border-white/10 bg-white/5 px-1">Ctrl/⌘</kbd> + <kbd class="rounded border border-white/10 bg-white/5 px-1">Enter</kbd></p>
            </div>
        </aside>
    </form>
</div>

<script>
(function(){
    const $ = (s, r=document) => r.querySelector(s);
    const $$ = (s, r=document) => Array.from(r.querySelectorAll(s));

    const form = $('#form-post');
    const inputTitle = $('#title'), titleCount = $('#titleCount');
    const inputBody = $('#body'), bodyCount = $('#bodyCount');
    const inputTags = $('#hashtags');
    const fileInput = $('#images');
    const previews = $('#previews');
    const pvTitle = $('#pv-title'), pvBody = $('#pv-body'), pvTags = $('#pv-tags'), pvImgs = $('#pv-images');

    const MAX_FILES = 6, MAX_SIZE = 5 * 1024 * 1024;

    function normTags(s){ return (s||'').split(/[,#\s]+/).map(t => t.trim().replace(/^#/,'').toLowerCase()).filter(t => t && /^([a-z0-9_]{1,24})$/.test(t)).slice(0, 10); }

    function renderPreview() {
        pvTitle.textContent = inputTitle.value || '(Sin título)';
        pvBody.textContent = inputBody.value || ''; // Usamos textContent para evitar inyección de HTML
        
        pvTags.innerHTML = '';
        const tags = normTags(inputTags.value);
        tags.forEach(t => {
            const span = document.createElement('span');
            span.className = 'inline-flex items-center rounded-full bg-primary/20 px-2 py-1 text-xs font-medium text-primary';
            span.textContent = '#' + t;
            pvTags.appendChild(span);
        });
    }

    function updateCounts(){ 
        if(titleCount) titleCount.textContent = String(inputTitle.value.length); 
        if(bodyCount) bodyCount.textContent = String(inputBody.value.length); 
    }
    
    inputTitle.addEventListener('input', ()=>{ updateCounts(); renderPreview(); saveDraft(); });
    inputBody.addEventListener('input', ()=>{ updateCounts(); renderPreview(); saveDraft(); });
    inputTags.addEventListener('input', ()=>{ renderPreview(); saveDraft(); });

    document.addEventListener('click', (e)=>{
        const b = e.target.closest('.btn-add-tag'); if (!b) return;
        const tag = b.getAttribute('data-tag');
        const tags = new Set(normTags(inputTags.value));
        if (!tags.has(tag)) { tags.add(tag); }
        inputTags.value = Array.from(tags).map(t => '#' + t).join(' ');
        renderPreview();
        saveDraft();
    });

    let currentFiles = new DataTransfer();
    function updateFileInput() {
        fileInput.files = currentFiles.files;
        renderImagePreviews();
    }

    function renderImagePreviews() {
        previews.innerHTML = '';
        pvImgs.innerHTML = '';
        Array.from(currentFiles.files).forEach((file, index) => {
            const url = URL.createObjectURL(file);
            const cardHTML = `
                <div class="relative group">
                    <img src="${url}" alt="${file.name}" class="h-40 w-full object-cover rounded-lg"/>
                    <div class="absolute inset-0 bg-black/50 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                        <button type="button" class="btn-remove-img h-8 w-8 rounded-full bg-rose-500/80 text-white" data-index="${index}" title="Quitar">&times;</button>
                    </div>
                </div>`;
            previews.insertAdjacentHTML('beforeend', cardHTML);

            const pvImg = document.createElement('img');
            pvImg.src = url;
            pvImg.className = 'h-24 w-full object-cover rounded-md';
            pvImgs.appendChild(pvImg);
        });
    }
    
    fileInput.addEventListener('change', ()=>{
        const files = Array.from(fileInput.files || []);
        if ((currentFiles.files.length + files.length) > MAX_FILES) {
            window.toast && toast(`Solo puedes subir un máximo de ${MAX_FILES} imágenes.`, { type:'warning' });
            return;
        }
        files.forEach(f => {
            if (!/^image\/(png|jpeg|webp|avif)$/.test(f.type)) { window.toast && toast(`Formato no soportado: ${f.name}`, { type:'error' }); return; }
            if (f.size > MAX_SIZE) { window.toast && toast(`Archivo muy grande: ${f.name}`, { type:'error' }); return; }
            currentFiles.items.add(f);
        });
        updateFileInput();
        saveDraft(); // Aunque no guardamos los archivos, el usuario espera que el estado se mantenga
    });

    previews.addEventListener('click', (e)=>{
        const btn = e.target.closest('.btn-remove-img');
        if (!btn) return;
        const indexToRemove = parseInt(btn.dataset.index, 10);
        const newFiles = new DataTransfer();
        Array.from(currentFiles.files).forEach((file, index) => {
            if (index !== indexToRemove) {
                newFiles.items.add(file);
            }
        });
        currentFiles = newFiles;
        updateFileInput();
    });

    const DRAFT_KEY = 'sphoria.post.draft';
    function saveDraft(){
        const data = { title: inputTitle.value, body: inputBody.value, hashtags: inputTags.value, community_id: $('#community_id')?.value||'' };
        try { localStorage.setItem(DRAFT_KEY, JSON.stringify(data)); } catch(e){}
    }
    function loadDraft(){
        try { 
            const raw = localStorage.getItem(DRAFT_KEY); if (!raw) return; 
            const d = JSON.parse(raw||'{}');
            if (!inputTitle.value && d.title) inputTitle.value = d.title;
            if (!inputBody.value && d.body) inputBody.value = d.body;
            if (!inputTags.value && d.hashtags) inputTags.value = d.hashtags;
            if ($('#community_id') && d.community_id) $('#community_id').value = d.community_id;
            updateCounts();
            renderPreview();
        } catch(e){}
    }
    loadDraft();
    $('#btnDraft')?.addEventListener('click', ()=>{ saveDraft(); window.toast && toast('Borrador guardado en este dispositivo', { type:'success' }); });

    form.addEventListener('keydown', (e)=>{ if (e.key === 'Enter' && (e.ctrlKey||e.metaKey)) form.requestSubmit(); });
    form.addEventListener('submit', (e)=>{
        const files = Array.from(fileInput.files||[]);
        if (files.length > MAX_FILES) { e.preventDefault(); return toast && toast(`Máximo ${MAX_FILES} imágenes`, { type:'warning' }); }
        for (const f of files){
            if (!/^image\/(png|jpeg|webp|avif)$/.test(f.type)) { e.preventDefault(); return toast && toast(`Formato no soportado: ${f.name}`, { type:'error' }); }
            if (f.size > MAX_SIZE) { e.preventDefault(); return toast && toast(`Archivo muy grande: ${f.name}`, { type:'error' }); }
        }
        localStorage.removeItem(DRAFT_KEY); // Limpiar borrador al enviar
    });
})();
</script>