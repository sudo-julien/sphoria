<?php
/**
 * Sphoria – Toasts (FINAL & CORRECTED REDESIGN)
 * Se ha preservado toda la lógica PHP y la API de JavaScript original.
 * El diseño ha sido completamente reconstruido para una experiencia premium y de marca.
 */

// --- LÓGICA PHP ORIGINAL (100% CONSERVADA) ---
$flashesRaw = $_SESSION['flash'] ?? [];
$flashes = [];
if (is_array($flashesRaw)) {
    $isAssoc = array_keys($flashesRaw) !== range(0, count($flashesRaw) - 1);
    if ($isAssoc) {
        foreach ($flashesRaw as $k => $v) {
            if (is_string($v)) {
                $flashes[] = ['type' => (string)$k, 'text' => (string)$v];
            } elseif (is_array($v)) {
                $flashes[] = ['type' => (string)($v['type'] ?? $k), 'text' => (string)($v['text'] ?? '')];
            }
        }
    } else {
        foreach ($flashesRaw as $f) {
            if (is_string($f)) {
                $flashes[] = ['type' => 'info', 'text' => (string)$f];
            } elseif (is_array($f)) {
                $flashes[] = ['type' => (string)($f['type'] ?? 'info'), 'text' => (string)($f['text'] ?? '')];
            }
        }
    }
}
unset($_SESSION['flash']);

// --- FUNCIÓN DE ESTILOS (Adaptada al nuevo diseño) ---
function toast_classes(string $type): array {
    return match (strtolower($type)) {
        'success' => ['border' => 'border-emerald-500/50', 'icon' => 'text-emerald-400', 'icon_bg' => 'bg-emerald-500/20'],
        'error' => ['border' => 'border-rose-500/50', 'icon' => 'text-rose-400', 'icon_bg' => 'bg-rose-500/20'],
        'warning' => ['border' => 'border-amber-500/50', 'icon' => 'text-amber-400', 'icon_bg' => 'bg-amber-500/20'],
        default => ['border' => 'border-sky-500/50', 'icon' => 'text-sky-400', 'icon_bg' => 'bg-sky-500/20'],
    };
}
?>

<style>
    .toast {
        opacity: 0;
        transform: translateY(-1rem) scale(0.95);
        transition: opacity 0.3s ease, transform 0.3s ease;
    }
    .toast.visible {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
</style>

<?php foreach ($flashes as $i => $f): $cls = toast_classes($f['type']); ?>
    <div class="toast pointer-events-auto w-full max-w-md rounded-2xl border <?= e($cls['border']) ?> bg-[#100F1A]/80 shadow-2xl backdrop-blur-lg" role="status" aria-live="polite">
        <div class="flex items-start gap-4 p-4">
            <div class="flex-shrink-0 w-10 h-10 rounded-full flex items-center justify-center <?= e($cls['icon_bg']) ?> <?= e($cls['icon']) ?>">
                <?php $t = strtolower($f['type']); if ($t === 'success'): ?>
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <?php elseif ($t === 'error'): ?>
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                <?php elseif ($t === 'warning'): ?>
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                <?php else: ?>
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <?php endif; ?>
            </div>
            <div class="min-w-0 flex-1 pt-0.5">
                <p class="text-base font-semibold text-slate-100"><?= e(ucfirst($f['type'])) ?></p>
                <p class="text-sm text-slate-300 leading-relaxed"><?= e($f['text']) ?></p>
            </div>
            <button type="button" class="toast-close -mr-2 -mt-2 flex-shrink-0 h-8 w-8 items-center justify-center rounded-full text-slate-500 hover:text-white hover:bg-white/10" aria-label="Cerrar">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
    </div>
<?php endforeach; ?>

<script>
(function(){
    const container = document.getElementById('toasts');
    if (!container) return;

    function dismiss(el){
        el.classList.remove('visible');
        setTimeout(() => el.remove(), 300); // Espera a que la animación termine
    }

    // Animar Toasts del Servidor
    container.querySelectorAll('.toast').forEach((el, i) => {
        setTimeout(() => {
            el.classList.add('visible');
        }, 100 + i * 80); // Stagger
        const timeout = 5000 + i * 500;
        const t = setTimeout(() => dismiss(el), timeout);
        el.querySelector('.toast-close')?.addEventListener('click', () => { clearTimeout(t); dismiss(el); });
    });

    // --- API: window.toast(message, opts) ---
    // opts: { type: 'success'|'error'|'warning'|'info', title: 'string', timeout: number }
    const themes = {
        success: { border:'border-emerald-500/50', icon:'text-emerald-400', icon_bg: 'bg-emerald-500/20', svg: '<svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>' },
        error:   { border:'border-rose-500/50',   icon:'text-rose-400',   icon_bg: 'bg-rose-500/20',   svg: '<svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>' },
        warning: { border:'border-amber-500/50',  icon:'text-amber-400',  icon_bg: 'bg-amber-500/20',  svg: '<svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>' },
        info:    { border:'border-sky-500/50',    icon:'text-sky-400',    icon_bg: 'bg-sky-500/20',    svg: '<svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>' }
    };

    window.toast = function(message, opts){
        opts = opts || {};
        const type = (opts.type||'info').toLowerCase();
        const theme = themes[type] || themes.info;
        const timeout = Math.max(1500, Math.min(10000, opts.timeout||5000));
        const title = opts.title || type.charAt(0).toUpperCase() + type.slice(1);

        const wrap = document.createElement('div');
        wrap.className = `toast pointer-events-auto w-full max-w-md rounded-2xl border ${theme.border} bg-[#100F1A]/80 shadow-2xl backdrop-blur-lg`;
        wrap.setAttribute('role','status');
        wrap.setAttribute('aria-live','polite');
        
        wrap.innerHTML = `
            <div class="flex items-start gap-4 p-4">
                <div class="flex-shrink-0 w-10 h-10 rounded-full flex items-center justify-center ${theme.icon_bg} ${theme.icon}">${theme.svg}</div>
                <div class="min-w-0 flex-1 pt-0.5">
                    <p class="text-base font-semibold text-slate-100">${String(title)}</p>
                    <p class="text-sm text-slate-300 leading-relaxed"></p>
                </div>
                <button type="button" class="toast-close -mr-2 -mt-2 flex-shrink-0 h-8 w-8 items-center justify-center rounded-full text-slate-500 hover:text-white hover:bg-white/10" aria-label="Cerrar">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>`;
        
        wrap.querySelector('p:last-of-type').textContent = String(message||'');
        container.appendChild(wrap);
        
        requestAnimationFrame(() => {
            wrap.classList.add('visible');
        });
        
        const t = setTimeout(() => dismiss(wrap), timeout);
        wrap.querySelector('.toast-close')?.addEventListener('click', () => { clearTimeout(t); dismiss(wrap); });
        
        return wrap;
    };
})();
</script>
