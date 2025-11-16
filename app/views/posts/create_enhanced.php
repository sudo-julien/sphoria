<?php
/**
 * Formulario de Creación de Post Mejorado
 * Con integración de encuestas y restricción a comunidades
 */
?>

<style>
    .create-post-container {
        max-width: 800px;
        margin: 0 auto;
        padding: 2rem;
    }

    .form-section {
        background: rgba(20, 21, 26, 0.8);
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 16px;
        padding: 2rem;
        margin-bottom: 2rem;
    }

    .form-section h3 {
        color: #F3F4F6;
        font-size: 1.25rem;
        font-weight: 600;
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .form-input {
        width: 100%;
        padding: 0.875rem 1rem;
        background: rgba(255, 255, 255, 0.05);
        border: 1px solid rgba(255, 255, 255, 0.1);
        border-radius: 12px;
        color: #F3F4F6;
        font-size: 1rem;
        transition: all 0.2s ease;
    }

    .form-input:focus {
        outline: none;
        background: rgba(255, 255, 255, 0.08);
        border-color: rgba(139, 92, 246, 0.5);
        box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.1);
    }

    .form-textarea {
        min-height: 120px;
        resize: vertical;
    }

    .form-select {
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='m6 8 4 4 4-4'/%3e%3c/svg%3e");
        background-position: right 0.75rem center;
        background-repeat: no-repeat;
        background-size: 1.5em 1.5em;
        padding-right: 2.5rem;
    }

    .community-card {
        border: 1px solid rgba(255, 255, 255, 0.1);
        border-radius: 12px;
        padding: 1rem;
        cursor: pointer;
        transition: all 0.2s ease;
        margin-bottom: 0.75rem;
    }

    .community-card:hover {
        border-color: rgba(139, 92, 246, 0.5);
        background: rgba(139, 92, 246, 0.05);
    }

    .community-card.selected {
        border-color: #8B5CF6;
        background: rgba(139, 92, 246, 0.1);
    }

    .poll-section {
        border: 1px solid rgba(34, 197, 94, 0.2);
        background: rgba(34, 197, 94, 0.05);
        border-radius: 12px;
        padding: 1.5rem;
        margin-top: 1rem;
    }

    .poll-toggle {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        margin-bottom: 1rem;
    }

    .toggle-switch {
        position: relative;
        width: 48px;
        height: 24px;
        background: rgba(255, 255, 255, 0.1);
        border-radius: 12px;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .toggle-switch.active {
        background: #22C55E;
    }

    .toggle-switch::after {
        content: '';
        position: absolute;
        top: 2px;
        left: 2px;
        width: 20px;
        height: 20px;
        background: white;
        border-radius: 50%;
        transition: all 0.2s ease;
    }

    .toggle-switch.active::after {
        transform: translateX(24px);
    }

    .image-upload {
        border: 2px dashed rgba(255, 255, 255, 0.2);
        border-radius: 12px;
        padding: 2rem;
        text-align: center;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .image-upload:hover {
        border-color: rgba(139, 92, 246, 0.5);
        background: rgba(139, 92, 246, 0.05);
    }

    .image-upload.dragover {
        border-color: #8B5CF6;
        background: rgba(139, 92, 246, 0.1);
    }

    .image-preview {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
        gap: 1rem;
        margin-top: 1rem;
    }

    .image-preview-item {
        position: relative;
        aspect-ratio: 1;
        border-radius: 8px;
        overflow: hidden;
    }

    .image-preview-item img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .image-preview-item .remove-btn {
        position: absolute;
        top: 0.5rem;
        right: 0.5rem;
        width: 24px;
        height: 24px;
        background: rgba(0, 0, 0, 0.7);
        border: none;
        border-radius: 50%;
        color: white;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .submit-btn {
        background: linear-gradient(135deg, #8B5CF6 0%, #06B6D4 100%);
        color: white;
        border: none;
        border-radius: 12px;
        padding: 1rem 2rem;
        font-size: 1rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s ease;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .submit-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 25px rgba(139, 92, 246, 0.3);
    }

    .submit-btn:disabled {
        opacity: 0.5;
        cursor: not-allowed;
        transform: none;
    }

    .character-count {
        text-align: right;
        font-size: 0.875rem;
        color: #9CA3AF;
        margin-top: 0.5rem;
    }

    .character-count.warning {
        color: #F59E0B;
    }

    .character-count.danger {
        color: #EF4444;
    }
</style>

<div class="create-post-container">
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-white mb-2">Crear Post</h1>
        <p class="text-gray-400">Comparte tu contenido en la comunidad</p>
    </div>

    <form id="create-post-form" enctype="multipart/form-data">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">

        <!-- Selección de Comunidad -->
        <div class="form-section">
            <h3>
                <svg class="w-5 h-5 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                </svg>
                Seleccionar Comunidad
            </h3>
            <p class="text-sm text-gray-400 mb-4">Los posts solo pueden crearse dentro de comunidades</p>
            
            <div id="communities-list">
                <?php foreach ($communities as $community): ?>
                <div class="community-card" data-community-id="<?= $community['id'] ?>">
                    <div class="flex items-center gap-3">
                        <img src="<?= $community['image'] ?? '/assets/img/community-default.svg' ?>" 
                             alt="<?= e($community['title']) ?>"
                             class="w-12 h-12 rounded-lg object-cover">
                        <div class="flex-1">
                            <h4 class="font-medium text-white"><?= e($community['title']) ?></h4>
                            <p class="text-sm text-gray-400">
                                <?= $community['membership_required'] ? 'Membresía requerida' : 'Abierta' ?>
                            </p>
                        </div>
                        <div class="w-4 h-4 border-2 border-gray-400 rounded-full community-radio"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <input type="hidden" name="community_id" id="selected-community" required>
        </div>

        <!-- Contenido del Post -->
        <div class="form-section">
            <h3>
                <svg class="w-5 h-5 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                </svg>
                Contenido del Post
            </h3>
            
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-300 mb-2">Título</label>
                <input type="text" name="title" placeholder="Título de tu post..." required
                       class="form-input" maxlength="200" id="post-title">
                <div class="character-count" id="title-count">0/200</div>
            </div>

            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-300 mb-2">Contenido</label>
                <textarea name="body" placeholder="¿Qué quieres compartir?" required
                          class="form-input form-textarea" maxlength="5000" id="post-body"></textarea>
                <div class="character-count" id="body-count">0/5000</div>
            </div>

            <!-- Subida de Imágenes -->
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-300 mb-2">Imágenes (opcional)</label>
                <div class="image-upload" id="image-upload">
                    <svg class="w-8 h-8 text-gray-400 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    <p class="text-gray-400">Arrastra imágenes aquí o haz clic para seleccionar</p>
                    <p class="text-sm text-gray-500 mt-1">Máximo 5 imágenes, 5MB cada una</p>
                </div>
                <input type="file" name="images[]" multiple accept="image/*" class="hidden" id="image-input">
                <div class="image-preview" id="image-preview"></div>
            </div>
        </div>

        <!-- Encuesta (Opcional) -->
        <div class="form-section">
            <h3>
                <svg class="w-5 h-5 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                </svg>
                Encuesta (Opcional)
            </h3>
            
            <div class="poll-toggle">
                <div class="toggle-switch" id="poll-toggle"></div>
                <span class="text-gray-300">Agregar encuesta a este post</span>
            </div>

            <div class="poll-section hidden" id="poll-section">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-300 mb-2">Pregunta</label>
                    <input type="text" name="poll_question" placeholder="¿Cuál es tu opinión sobre...?"
                           class="form-input" id="poll-question">
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-2">Opción A</label>
                        <input type="text" name="poll_option_a" placeholder="Primera opción"
                               class="form-input" id="poll-option-a">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-2">Opción B</label>
                        <input type="text" name="poll_option_b" placeholder="Segunda opción"
                               class="form-input" id="poll-option-b">
                    </div>
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-300 mb-2">Tipo de Encuesta</label>
                    <div class="space-y-2">
                        <label class="flex items-center gap-3 p-3 border border-gray-600 rounded-lg cursor-pointer hover:border-green-500 transition-colors">
                            <input type="radio" name="poll_type" value="free" class="text-green-500" checked>
                            <div>
                                <div class="font-medium text-white">Gratuita</div>
                                <div class="text-xs text-gray-400">Solo votación, sin apuestas</div>
                            </div>
                        </label>
                        <label class="flex items-center gap-3 p-3 border border-gray-600 rounded-lg cursor-pointer hover:border-purple-500 transition-colors">
                            <input type="radio" name="poll_type" value="paid" class="text-purple-500">
                            <div>
                                <div class="font-medium text-white">Con Apuestas</div>
                                <div class="text-xs text-gray-400">Los usuarios pueden apostar MATIC</div>
                            </div>
                        </label>
                    </div>
                </div>

                <div id="poll-duration-section" class="mb-4 hidden">
                    <label class="block text-sm font-medium text-gray-300 mb-2">Duración</label>
                    <select name="poll_duration" class="form-input form-select" id="poll-duration">
                        <option value="1">1 día</option>
                        <option value="3">3 días</option>
                        <option value="7" selected>1 semana</option>
                        <option value="14">2 semanas</option>
                    </select>
                </div>

                <div id="poll-betting-info" class="p-4 bg-gradient-to-r from-purple-500/10 to-cyan-500/10 border border-purple-500/20 rounded-lg hidden">
                    <div class="flex items-start gap-3">
                        <svg class="w-5 h-5 text-purple-400 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <div>
                            <h4 class="font-medium text-white mb-1">Sistema de Apuestas</h4>
                            <p class="text-sm text-gray-300 mb-2">Los usuarios pueden apostar MATIC en su opción favorita.</p>
                            <div class="text-xs text-gray-400 space-y-1">
                                <div>• Ganadores: 90% del total apostado</div>
                                <div>• Perdedores: 10% del total apostado</div>
                                <div>• Distribución automática al finalizar</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Botón de Envío -->
        <div class="flex justify-end">
            <button type="submit" class="submit-btn" id="submit-btn">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                </svg>
                Publicar Post
            </button>
        </div>
    </form>
</div>

<script>
// Variables globales
let selectedCommunity = null;
let uploadedImages = [];

// Inicialización
document.addEventListener('DOMContentLoaded', function() {
    initializeForm();
    setupEventListeners();
});

function initializeForm() {
    // Configurar contadores de caracteres
    updateCharacterCount('post-title', 'title-count', 200);
    updateCharacterCount('post-body', 'body-count', 5000);
}

function setupEventListeners() {
    // Selección de comunidad
    document.querySelectorAll('.community-card').forEach(card => {
        card.addEventListener('click', function() {
            selectCommunity(this);
        });
    });

    // Contadores de caracteres
    document.getElementById('post-title').addEventListener('input', function() {
        updateCharacterCount('post-title', 'title-count', 200);
    });

    document.getElementById('post-body').addEventListener('input', function() {
        updateCharacterCount('post-body', 'body-count', 5000);
    });

    // Toggle de encuesta
    document.getElementById('poll-toggle').addEventListener('click', function() {
        togglePollSection();
    });

    // Tipo de encuesta
    document.querySelectorAll('input[name="poll_type"]').forEach(radio => {
        radio.addEventListener('change', function() {
            togglePollDuration();
        });
    });

    // Subida de imágenes
    setupImageUpload();

    // Envío del formulario
    document.getElementById('create-post-form').addEventListener('submit', function(e) {
        e.preventDefault();
        submitForm();
    });
}

function selectCommunity(card) {
    // Deseleccionar todas las comunidades
    document.querySelectorAll('.community-card').forEach(c => {
        c.classList.remove('selected');
        c.querySelector('.community-radio').classList.remove('border-purple-500', 'bg-purple-500');
        c.querySelector('.community-radio').classList.add('border-gray-400');
    });

    // Seleccionar la nueva
    card.classList.add('selected');
    const radio = card.querySelector('.community-radio');
    radio.classList.remove('border-gray-400');
    radio.classList.add('border-purple-500', 'bg-purple-500');
    
    selectedCommunity = card.dataset.communityId;
    document.getElementById('selected-community').value = selectedCommunity;
}

function updateCharacterCount(inputId, countId, maxLength) {
    const input = document.getElementById(inputId);
    const count = document.getElementById(countId);
    const current = input.value.length;
    const max = maxLength;
    
    count.textContent = `${current}/${max}`;
    
    count.classList.remove('warning', 'danger');
    if (current > max * 0.8) {
        count.classList.add('warning');
    }
    if (current > max * 0.95) {
        count.classList.add('danger');
    }
}

function togglePollSection() {
    const toggle = document.getElementById('poll-toggle');
    const section = document.getElementById('poll-section');
    
    toggle.classList.toggle('active');
    section.classList.toggle('hidden');
}

function togglePollDuration() {
    const type = document.querySelector('input[name="poll_type"]:checked').value;
    const durationSection = document.getElementById('poll-duration-section');
    const bettingInfo = document.getElementById('poll-betting-info');
    
    if (type === 'paid') {
        durationSection.classList.remove('hidden');
        bettingInfo.classList.remove('hidden');
    } else {
        durationSection.classList.add('hidden');
        bettingInfo.classList.add('hidden');
    }
}

function setupImageUpload() {
    const uploadArea = document.getElementById('image-upload');
    const fileInput = document.getElementById('image-input');
    const preview = document.getElementById('image-preview');

    // Click para seleccionar archivos
    uploadArea.addEventListener('click', () => fileInput.click());

    // Drag and drop
    uploadArea.addEventListener('dragover', (e) => {
        e.preventDefault();
        uploadArea.classList.add('dragover');
    });

    uploadArea.addEventListener('dragleave', () => {
        uploadArea.classList.remove('dragover');
    });

    uploadArea.addEventListener('drop', (e) => {
        e.preventDefault();
        uploadArea.classList.remove('dragover');
        handleFiles(e.dataTransfer.files);
    });

    // Cambio de archivos
    fileInput.addEventListener('change', (e) => {
        handleFiles(e.target.files);
    });
}

function handleFiles(files) {
    Array.from(files).forEach(file => {
        if (file.type.startsWith('image/') && uploadedImages.length < 5) {
            const reader = new FileReader();
            reader.onload = (e) => {
                uploadedImages.push({
                    file: file,
                    url: e.target.result
                });
                updateImagePreview();
            };
            reader.readAsDataURL(file);
        }
    });
}

function updateImagePreview() {
    const preview = document.getElementById('image-preview');
    preview.innerHTML = '';

    uploadedImages.forEach((image, index) => {
        const item = document.createElement('div');
        item.className = 'image-preview-item';
        item.innerHTML = `
            <img src="${image.url}" alt="Preview ${index + 1}">
            <button type="button" class="remove-btn" onclick="removeImage(${index})">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        `;
        preview.appendChild(item);
    });
}

function removeImage(index) {
    uploadedImages.splice(index, 1);
    updateImagePreview();
}

async function submitForm() {
    if (!selectedCommunity) {
        showToast('Selecciona una comunidad', 'error');
        return;
    }

    const formData = new FormData();
    const form = document.getElementById('create-post-form');
    
    // Agregar datos del formulario
    formData.append('_csrf', form.querySelector('input[name="_csrf"]').value);
    formData.append('community_id', selectedCommunity);
    formData.append('title', form.querySelector('input[name="title"]').value);
    formData.append('body', form.querySelector('textarea[name="body"]').value);

    // Agregar datos de encuesta si está activa
    const pollToggle = document.getElementById('poll-toggle');
    if (pollToggle.classList.contains('active')) {
        formData.append('poll_question', form.querySelector('input[name="poll_question"]').value);
        formData.append('poll_option_a', form.querySelector('input[name="poll_option_a"]').value);
        formData.append('poll_option_b', form.querySelector('input[name="poll_option_b"]').value);
        formData.append('poll_type', form.querySelector('input[name="poll_type"]:checked').value);
        
        const pollType = form.querySelector('input[name="poll_type"]:checked').value;
        if (pollType === 'paid') {
            formData.append('poll_duration', form.querySelector('select[name="poll_duration"]').value);
        }
    }

    // Agregar imágenes
    uploadedImages.forEach((image, index) => {
        formData.append(`images[${index}]`, image.file);
    });

    try {
        showLoading();
        
        const response = await fetch('/posts', {
            method: 'POST',
            body: formData
        });

        const result = await response.json();

        if (response.ok) {
            showToast('Post creado exitosamente!', 'success');
            // Redirigir a la comunidad
            window.location.href = result.redirect_url || '/communities';
        } else {
            throw new Error(result.error || 'Error al crear post');
        }

    } catch (error) {
        showToast(error.message, 'error');
    } finally {
        hideLoading();
    }
}

// Funciones de utilidad
function showToast(message, type) {
    console.log(`${type.toUpperCase()}: ${message}`);
    // Implementar sistema de toasts
}

function showLoading() {
    const btn = document.getElementById('submit-btn');
    btn.disabled = true;
    btn.innerHTML = `
        <svg class="w-5 h-5 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
        </svg>
        Publicando...
    `;
}

function hideLoading() {
    const btn = document.getElementById('submit-btn');
    btn.disabled = false;
    btn.innerHTML = `
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
        </svg>
        Publicar Post
    `;
}
</script>
