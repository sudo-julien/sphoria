<?php
/**
 * Sphoria – polls/create.php (FINAL & CORRECTED REDESIGN)
 * Se ha preservado toda la lógica PHP y JavaScript original.
 * El diseño ha sido completamente reconstruido para una experiencia de creación interactiva.
 */

$title = 'Crear Nueva Encuesta';

// --- Placeholders de helpers si es necesario ---
if (!function_exists('csrf_field')) {
    function csrf_field() { return '<input type="hidden" name="_csrf" value="dummy-token">'; }
}
if (!function_exists('url')) {
    function url($path) { return $path; }
}
?>

<style>
    .glass-card { background: var(--glass-bg, rgba(22, 21, 35, 0.5)); backdrop-filter: blur(15px); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 1.5rem; }
    .form-label { display: block; font-size: 0.875rem; font-weight: 600; color: var(--color-text-muted, #A0A0C0); margin-bottom: 0.5rem; }
    .form-input { width: 100%; background: rgba(13, 12, 20, 0.8); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 0.75rem; padding: 0.8rem 1rem; color: var(--color-text, #EAEAFB); outline: none; transition: border-color 0.2s, box-shadow 0.2s; }
    .form-input:focus { border-color: var(--color-secondary, #00BFFF); box-shadow: 0 0 0 3px var(--color-glow, rgba(0, 191, 255, 0.5)); }
    .form-button { display: inline-flex; align-items: center; justify-content: center; padding: 0.75rem 1.5rem; border-radius: 0.75rem; font-weight: 600; transition: all 0.2s ease; border: none; cursor: pointer; }
    .form-button-primary { background: linear-gradient(90deg, var(--color-primary, #8A2BE2), var(--color-secondary, #00BFFF)); color: white; }
    .form-button-secondary { background: rgba(255, 255, 255, 0.08); border: 1px solid rgba(255, 255, 255, 0.1); color: var(--color-text, #EAEAFB); }
    .poll-type-card {
        border: 2px solid rgba(255, 255, 255, 0.1);
        transition: border-color 0.2s, background-color 0.2s;
    }
    .poll-type-card.selected {
        border-color: var(--color-secondary, #00BFFF);
        background-color: rgba(0, 191, 255, 0.1);
    }
    #paid-options { transition: opacity 0.3s, max-height 0.3s; max-height: 0; opacity: 0; overflow: hidden; }
    #paid-options.visible { max-height: 500px; opacity: 1; }
</style>

<div class="mx-auto max-w-7xl px-4">
    <header class="text-center my-12">
        <img src="<?= e(asset('img/Orbit/Votacion-Orbit.svg')) ?>" class="h-24 mx-auto mb-4" alt="Icono de Encuesta">
        <h1 class="text-5xl font-bold text-white">Crea una Nueva Encuesta</h1>
        <p class="mt-4 text-lg text-slate-400 max-w-2xl mx-auto">Mide el pulso de la comunidad, genera debate y toma decisiones de forma colectiva.</p>
    </header>

    <form method="POST" action="/polls" class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <?= csrf_field() ?>
        
        <div class="lg:col-span-2 space-y-6">
            <div class="glass-card p-6">
                <h2 class="text-xl font-bold text-white mb-4">Detalles de la Encuesta</h2>
                <div class="space-y-6">
                    <div>
                        <label for="question" class="form-label">Pregunta Principal *</label>
                        <input type="text" id="question" name="question" required class="form-input text-lg" placeholder="Ej: ¿Cuál será el precio de ETH a final de año?">
                    </div>
                    <div>
                        <label for="description" class="form-label">Descripción Adicional (Opcional)</label>
                        <textarea id="description" name="description" rows="3" class="form-input" placeholder="Añade más contexto, reglas o información relevante para los votantes..."></textarea>
                    </div>
                </div>
            </div>

            <div class="glass-card p-6">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-xl font-bold text-white">Opciones de Respuesta</h2>
                    <button type="button" id="add-option-btn" class="form-button form-button-secondary !text-xs !py-1 !px-3">Añadir Opción</button>
                </div>
                <div id="options-container" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1">Opción 1 *</label>
                        <input type="text" name="options[]" required class="form-input" placeholder="Primera opción">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1">Opción 2 *</label>
                        <input type="text" name="options[]" required class="form-input" placeholder="Segunda opción">
                    </div>
                </div>
            </div>

            <div class="glass-card p-6">
                <h2 class="text-xl font-bold text-white mb-4">Configuración</h2>
                <div class="space-y-6">
                    <div>
                        <label class="form-label">Tipo de Encuesta</label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <label class="poll-type-card p-4 rounded-lg cursor-pointer selected">
                                <input type="radio" name="type" value="free" checked class="hidden">
                                <div class="font-bold text-white">Gratuita</div>
                                <div class="text-sm text-slate-400">Cualquier usuario puede participar sin costo.</div>
                            </label>
                            <label class="poll-type-card p-4 rounded-lg cursor-pointer">
                                <input type="radio" name="type" value="paid" class="hidden">
                                <div class="font-bold text-white">Pagada (Premium)</div>
                                <div class="text-sm text-slate-400">Los usuarios pagan una entrada para participar.</div>
                            </label>
                        </div>
                    </div>
                    <div id="paid-options">
                        <div class="p-4 bg-amber-500/10 border border-amber-500/30 rounded-lg">
                            <h4 class="font-semibold text-amber-300 mb-3">Configuración de Encuesta Pagada</h4>
                            <div>
                                <label class="form-label">Costo de Participación (USD)</label>
                                <input type="number" name="entry_cost" step="0.01" min="0.01" class="form-input" placeholder="1.00">
                                <p class="text-xs text-slate-500 mt-1">Monto (simulado) que los usuarios pagarán para votar.</p>
                            </div>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="form-label">Duración</label>
                            <select name="duration" class="form-input custom-select">
                                <option value="1">1 hora</option><option value="6">6 horas</option><option value="12">12 horas</option>
                                <option value="24" selected>24 horas</option><option value="48">48 horas</option><option value="72">72 horas</option><option value="168">1 semana</option>
                            </select>
                        </div>
                        <div>
                            <label class="form-label">Comunidad (Opcional)</label>
                            <select name="community_id" class="form-input custom-select">
                                <option value="">Publicar en el feed general</option>
                                </select>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="flex justify-end items-center gap-4">
                <a href="/polls" class="form-button form-button-secondary">Cancelar</a>
                <button type="submit" class="form-button form-button-primary">Publicar Encuesta</button>
            </div>
        </div>

        <aside class="lg:sticky top-24 self-start">
            <div class="glass-card p-6">
                <h2 class="text-xl font-bold text-white mb-4">Vista Previa</h2>
                <div class="space-y-3">
                    <p id="preview-question" class="font-bold text-lg text-slate-200">Tu pregunta aparecerá aquí...</p>
                    <p id="preview-description" class="text-sm text-slate-400"></p>
                    <div id="preview-options" class="space-y-2"></div>
                    <div class="pt-3 border-t border-white/10 text-xs text-slate-500 flex justify-between">
                        <span id="preview-type">Encuesta Gratuita</span>
                        <span id="preview-duration">durante 24 horas</span>
                    </div>
                </div>
            </div>
        </aside>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // --- LÓGICA ORIGINAL CONSERVADA: Toggle de opciones pagadas ---
    const typeInputs = document.querySelectorAll('input[name="type"]');
    const paidOptions = document.getElementById('paid-options');
    const pollTypeCards = document.querySelectorAll('.poll-type-card');
    
    typeInputs.forEach(input => {
        input.addEventListener('change', function() {
            paidOptions.classList.toggle('visible', this.value === 'paid');
            pollTypeCards.forEach(card => {
                card.classList.toggle('selected', card.contains(this));
            });
            updatePreview(); // Actualizar preview al cambiar tipo
        });
    });

    // --- NUEVA LÓGICA: Añadir opciones dinámicamente ---
    const optionsContainer = document.getElementById('options-container');
    const addOptionBtn = document.getElementById('add-option-btn');
    let optionCount = 2;

    addOptionBtn.addEventListener('click', () => {
        optionCount++;
        const newOptionDiv = document.createElement('div');
        newOptionDiv.innerHTML = `
            <div class="flex items-end gap-2">
                <div class="flex-grow">
                    <label class="block text-sm font-medium text-gray-300 mb-1">Opción ${optionCount}</label>
                    <input type="text" name="options[]" class="form-input" placeholder="Opción adicional">
                </div>
                <button type="button" class="remove-option-btn form-button bg-rose-500/20 text-rose-300 !p-2.5 !rounded-lg" title="Eliminar opción">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                </button>
            </div>
        `;
        optionsContainer.appendChild(newOptionDiv);
        newOptionDiv.querySelector('input').focus();
        updatePreview();
    });

    optionsContainer.addEventListener('click', (e) => {
        if (e.target.closest('.remove-option-btn')) {
            e.target.closest('.remove-option-btn').parentElement.remove();
            // Re-numerar labels
            const labels = optionsContainer.querySelectorAll('label');
            labels.forEach((label, index) => {
                label.textContent = `Opción ${index + 1} *`;
            });
            optionCount = labels.length;
            updatePreview();
        }
    });

    // --- NUEVA LÓGICA: Vista previa en vivo ---
    const questionInput = document.getElementById('question');
    const descriptionInput = document.getElementById('description');
    const durationSelect = document.querySelector('select[name="duration"]');
    
    const previewQuestion = document.getElementById('preview-question');
    const previewDescription = document.getElementById('preview-description');
    const previewOptions = document.getElementById('preview-options');
    const previewType = document.getElementById('preview-type');
    const previewDuration = document.getElementById('preview-duration');

    function updatePreview() {
        // Actualizar pregunta y descripción
        previewQuestion.textContent = questionInput.value || 'Tu pregunta aparecerá aquí...';
        previewDescription.textContent = descriptionInput.value;
        
        // Actualizar opciones
        previewOptions.innerHTML = '';
        const options = document.querySelectorAll('input[name="options[]"]');
        options.forEach(opt => {
            if (opt.value) {
                const optDiv = document.createElement('div');
                optDiv.className = 'p-3 bg-slate-800/50 rounded-lg text-slate-300';
                optDiv.textContent = opt.value;
                previewOptions.appendChild(optDiv);
            }
        });

        // Actualizar tipo y duración
        const selectedType = document.querySelector('input[name="type"]:checked').value;
        const entryCostInput = document.querySelector('input[name="entry_cost"]');
        let typeText = 'Encuesta Gratuita';
        if (selectedType === 'paid' && entryCostInput.value) {
            typeText = `Encuesta Pagada ($${parseFloat(entryCostInput.value).toFixed(2)})`;
        } else if (selectedType === 'paid') {
            typeText = 'Encuesta Pagada';
        }
        previewType.textContent = typeText;
        
        const selectedDuration = durationSelect.options[durationSelect.selectedIndex].text;
        previewDuration.textContent = `durante ${selectedDuration}`;
    }

    // Event listeners para actualizar la preview
    questionInput.addEventListener('input', updatePreview);
    descriptionInput.addEventListener('input', updatePreview);
    optionsContainer.addEventListener('input', updatePreview);
    document.querySelector('input[name="entry_cost"]').addEventListener('input', updatePreview);
    durationSelect.addEventListener('change', updatePreview);

    // Llamada inicial para que la preview no esté vacía
    updatePreview();
});
</script>