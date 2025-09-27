<?php
/**
 * Sphoria – Modals (FINAL & CORRECTED REDESIGN)
 * Se ha preservado toda la lógica PHP y la API de JavaScript original.
 * El diseño ha sido completamente reconstruido para una experiencia premium y de marca.
 */
?>

<style>
    .modal {
        opacity: 0;
        visibility: hidden;
        transition: opacity 0.3s ease, visibility 0.3s ease;
    }
    .modal.open {
        opacity: 1;
        visibility: visible;
    }
    .modal .modal-panel {
        transform: scale(0.95);
        transition: transform 0.3s ease;
    }
    .modal.open .modal-panel {
        transform: scale(1);
    }
    .form-button { display: inline-flex; align-items: center; justify-content: center; padding: 0.6rem 1.2rem; border-radius: 0.75rem; font-weight: 600; font-size: 0.875rem; transition: all 0.2s ease; border: none; cursor: pointer; }
    .form-button-primary { background: linear-gradient(90deg, var(--color-primary, #8A2BE2), var(--color-secondary, #00BFFF)); color: white; }
    .form-button-primary:hover { transform: scale(1.05); }
    .form-button-secondary { background: rgba(255, 255, 255, 0.08); border: 1px solid rgba(255, 255, 255, 0.1); color: var(--color-text, #EAEAFB); }
    .form-button-secondary:hover { background: rgba(255, 255, 255, 0.15); }
    .form-button-danger { background: rgba(255, 82, 82, 0.15); border: 1px solid rgba(255, 82, 82, 0.2); color: #ff8a8a; }
    .form-button-danger:hover { background: rgba(255, 82, 82, 0.25); color: white; }
</style>

<div id="modal-confirm" class="modal fixed inset-0 z-[80] hidden items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="modal-confirm-title">
    <div class="modal-backdrop absolute inset-0 bg-black/70 backdrop-blur-sm" data-modal-close></div>
    <div class="modal-panel relative w-full max-w-md rounded-2xl bg-[#100F1A] border border-white/10 shadow-2xl">
        <div class="p-6">
            <h3 id="modal-confirm-title" class="text-lg font-bold text-white">Confirmar Acción</h3>
            <div class="modal-body mt-2 text-sm text-slate-400">
                <p>Esta acción no se puede deshacer.</p>
            </div>
        </div>
        <div class="flex items-center justify-end gap-3 rounded-b-2xl bg-slate-800/50 px-6 py-4">
            <button class="btn-cancel form-button form-button-secondary" data-modal-close>Cancelar</button>
            <button class="btn-confirm form-button">Confirmar</button>
        </div>
    </div>
</div>

<div id="modal-alert" class="modal fixed inset-0 z-[80] hidden items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="modal-alert-title">
    <div class="modal-backdrop absolute inset-0 bg-black/70 backdrop-blur-sm" data-modal-close></div>
    <div class="modal-panel relative w-full max-w-sm rounded-2xl bg-[#100F1A] border border-white/10 shadow-2xl">
        <div class="p-6">
            <h3 id="modal-alert-title" class="text-lg font-bold text-white">Aviso</h3>
            <div class="modal-body mt-2 text-sm text-slate-400">
                <p>Operación realizada.</p>
            </div>
        </div>
        <div class="flex items-center justify-end gap-3 rounded-b-2xl bg-slate-800/50 px-6 py-4">
            <button class="btn-ok form-button form-button-primary" data-modal-close>Aceptar</button>
        </div>
    </div>
</div>

<div id="modal-image" class="modal fixed inset-0 z-[90] hidden items-center justify-center p-4" role="dialog" aria-modal="true" aria-label="Imagen">
    <div class="modal-backdrop absolute inset-0 bg-black/80 backdrop-blur-md" data-modal-close></div>
    <figure class="modal-panel relative max-h-[90vh] w-auto max-w-[90vw]">
        <img class="block h-full w-full object-contain rounded-lg" src="" alt="" id="modal-image-el"/>
        <figcaption id="modal-image-cap" class="mt-2 text-center text-sm text-slate-400"></figcaption>
    </figure>
    <button class="absolute top-4 right-4 icon-button bg-black/50" data-modal-close aria-label="Cerrar">
        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
    </button>
</div>

<div id="modal-remote" class="modal fixed inset-0 z-[85] hidden items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="modal-remote-title">
    <div class="modal-backdrop absolute inset-0 bg-black/70 backdrop-blur-sm" data-modal-close></div>
    <div class="modal-panel relative w-full max-w-2xl rounded-2xl bg-[#100F1A] border border-white/10 shadow-2xl flex flex-col max-h-[90vh]">
        <header class="flex-shrink-0 flex items-center justify-between gap-3 border-b border-white/10 px-6 py-4">
            <h3 id="modal-remote-title" class="text-lg font-bold text-white">Cargando...</h3>
            <button class="icon-button !w-8 !h-8" data-modal-close aria-label="Cerrar"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
        </header>
        <div class="modal-body p-6 overflow-y-auto">
            <div class="flex items-center justify-center gap-3 text-slate-400 py-12">
                <svg class="h-6 w-6 animate-spin" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m8.66-15.66l-.707.707M4.04 19.96l-.707.707M21 12h-1M4 12H3m15.96.04l-.707-.707M4.04 4.04l-.707-.707"/></svg>
                <span>Cargando contenido...</span>
            </div>
        </div>
        </div>
</div>

<script>
(function(){
    const DOC = document;
    const $ = (s, r=DOC) => r.querySelector(s);
    const $$ = (s, r=DOC) => Array.from(r.querySelectorAll(s));

    const stack = [];
    const isOpen = (el) => el.classList.contains('open');

    function getFocusable(container){
        return $$('a[href], button, textarea, input, select, details, [tabindex]:not([tabindex="-1"])', container)
            .filter(el => !el.hasAttribute('disabled') && !el.getAttribute('aria-hidden'));
    }

    function open(id, opts){
        const el = DOC.getElementById(id);
        if (!el) return;
        const panel = el.querySelector('.modal-panel');
        const title = el.querySelector('h3');
        if (opts && opts.title && title) title.textContent = String(opts.title);

        if (opts && opts.size && panel){
            panel.classList.remove('max-w-sm','max-w-md','max-w-lg','max-w-xl','max-w-2xl','max-w-3xl');
            const map = { sm:'max-w-sm', md:'max-w-md', lg:'max-w-lg', xl:'max-w-xl', '2xl':'max-w-2xl', '3xl':'max-w-3xl' };
            panel.classList.add(map[opts.size] || 'max-w-2xl');
        }

        el.classList.remove('hidden');
        setTimeout(() => el.classList.add('open'), 10); // Para animación
        document.body.style.overflow = 'hidden';

        const focusables = getFocusable(panel);
        (opts && opts.focus) ? opts.focus.focus() : (focusables[0]?.focus());

        const esc = (ev) => {
            if (ev.key === 'Escape' && !el.hasAttribute('data-modal-static')) close(id);
        };
        DOC.addEventListener('keydown', esc);

        stack.push({ id, esc });

        $$('.modal-backdrop', el).forEach(bd => bd.addEventListener('click', () => {
            if (!el.hasAttribute('data-modal-static')) close(id);
        }, { once: true }));

        panel.addEventListener('keydown', (e)=>{
            if (e.key !== 'Tab') return;
            const f = getFocusable(panel);
            if (!f.length) { e.preventDefault(); return; }
            const first = f[0], last = f[f.length-1];
            if (e.shiftKey && document.activeElement === first){
                last.focus(); e.preventDefault();
            } else if (!e.shiftKey && document.activeElement === last){
                first.focus(); e.preventDefault();
            }
        });
    }

    function close(id){
        const el = typeof id === 'string' ? DOC.getElementById(id) : id;
        if (!el || !isOpen(el)) return;
        el.classList.remove('open');
        setTimeout(() => el.classList.add('hidden'), 300); // Espera a la animación
        const top = stack.pop();
        if (top && top.esc) DOC.removeEventListener('keydown', top.esc);
        if (stack.length === 0) document.body.style.overflow = '';
    }

    DOC.addEventListener('click', (e)=>{
        const t = e.target.closest('[data-modal-target]');
        if (t){ e.preventDefault(); open(t.getAttribute('data-modal-target')); }
        const c = e.target.closest('[data-modal-close]');
        if (c){ e.preventDefault(); const modal = e.target.closest('.modal'); if (modal) close(modal); }
    });

    window.modal = {
        open, close,
        confirm(opts){
            opts = opts || {}; const el = $('#modal-confirm');
            if (!el) return Promise.resolve(false);
            const title = $('#modal-confirm-title', el);
            const body = $('.modal-body', el);
            const btnOk = $('.btn-confirm', el);
            const btnCancel = $('.btn-cancel', el);
            if (opts.title) title.textContent = String(opts.title);
            body.innerHTML = `<p>${opts.text ? String(opts.text) : '¿Confirmas esta acción?'}</p>`;
            btnOk.textContent = String(opts.confirmText || 'Confirmar');
            btnCancel.textContent = String(opts.cancelText || 'Cancelar');
            
            btnOk.className = 'btn-confirm form-button'; // Reset classes
            if (opts.danger) {
                btnOk.classList.add('form-button-danger');
            } else {
                btnOk.classList.add('form-button-primary');
            }

            open('modal-confirm', { focus: btnOk });
            return new Promise((resolve)=>{
                const onOk = () => { cleanup(); resolve(true); };
                const onCancel = () => { cleanup(); resolve(false); };
                function cleanup(){
                    btnOk.removeEventListener('click', onOk);
                    btnCancel.removeEventListener('click', onCancel);
                    close('modal-confirm');
                }
                btnOk.addEventListener('click', onOk, { once:true });
                btnCancel.addEventListener('click', onCancel, { once:true });
            });
        },
        alert(opts){
            opts = opts || {}; const el = $('#modal-alert');
            if (!el) return; const title = $('#modal-alert-title', el);
            const body = $('.modal-body', el);
            const btn = $('.btn-ok', el);
            if (opts.title) title.textContent = String(opts.title);
            body.innerHTML = `<p>${opts.text ? String(opts.text) : ''}</p>`;
            btn.textContent = String(opts.okText || 'Aceptar');
            open('modal-alert', { focus: btn });
        },
        image(src, alt){
            const el = $('#modal-image'); if (!el) return;
            const img = $('#modal-image-el', el); const cap = $('#modal-image-cap', el);
            img.src = String(src||''); img.alt = String(alt||''); cap.textContent = String(alt||'');
            open('modal-image', { focus: el.querySelector('[data-modal-close]') });
        },
        async remote(opts){
            opts = opts || {}; const el = $('#modal-remote'); if (!el) return;
            const body = $('.modal-body', el); const title = $('#modal-remote-title', el);
            open('modal-remote', opts);
            if (opts.title) title.textContent = String(opts.title);
            try {
                const res = await (window.apiFetch||fetch)(opts.url, { headers: { 'Accept': 'text/html' } });
                if (!res.ok) throw new Error(`HTTP error! status: ${res.status}`);
                const html = await res.text();
                body.innerHTML = html;
            } catch(err){
                console.error("Error loading remote modal:", err);
                body.innerHTML = `<div class="text-rose-400">Ha ocurrido un error al cargar el contenido. Por favor, inténtalo de nuevo.</div>`;
            }
        }
    };
})();
</script>
