<?php
/**
 * Modal de Promoción de Posts con Crypto
 * Sistema completo de promoción con MATIC
 */
?>

<!-- Modal de Promoción -->
<div id="promotion-modal" class="fixed inset-0 z-50 hidden">
    <div class="fixed inset-0 bg-black bg-opacity-50 backdrop-blur-sm"></div>
    
    <div class="fixed inset-0 flex items-center justify-center p-4">
        <div class="bg-gray-900 border border-gray-700 rounded-2xl max-w-md w-full max-h-[90vh] overflow-y-auto">
            <!-- Header -->
            <div class="flex items-center justify-between p-6 border-b border-gray-700">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-gradient-to-r from-purple-500 to-cyan-500 rounded-lg flex items-center justify-center">
                        <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-white">Promocionar Post</h3>
                        <p class="text-sm text-gray-400">Impulsa tu contenido con crypto</p>
                    </div>
                </div>
                <button onclick="closePromotionModal()" class="text-gray-400 hover:text-white transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <!-- Contenido -->
            <div class="p-6">
                <!-- Información del Post -->
                <div class="mb-6 p-4 bg-gray-800 rounded-lg">
                    <div class="flex items-start gap-3">
                        <img id="promotion-post-image" src="" alt="" class="w-16 h-16 rounded-lg object-cover">
                        <div class="flex-1">
                            <h4 id="promotion-post-title" class="font-medium text-white mb-1"></h4>
                            <p id="promotion-post-body" class="text-sm text-gray-400 line-clamp-2"></p>
                            <div class="flex items-center gap-4 mt-2 text-xs text-gray-500">
                                <span id="promotion-post-views">0 vistas</span>
                                <span id="promotion-post-likes">0 likes</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Opciones de Promoción -->
                <div class="space-y-4">
                    <!-- Tipo de Promoción -->
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-2">Tipo de Promoción</label>
                        <div class="grid grid-cols-2 gap-3">
                            <label class="relative cursor-pointer">
                                <input type="radio" name="promotion_type" value="boost" class="sr-only" checked>
                                <div class="promotion-option p-4 border border-gray-600 rounded-lg hover:border-purple-500 transition-colors">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 bg-purple-500 rounded-lg flex items-center justify-center">
                                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                            </svg>
                                        </div>
                                        <div>
                                            <h4 class="font-medium text-white">Boost</h4>
                                            <p class="text-xs text-gray-400">Aparece más frecuente</p>
                                        </div>
                                    </div>
                                </div>
                            </label>
                            
                            <label class="relative cursor-pointer">
                                <input type="radio" name="promotion_type" value="featured" class="sr-only">
                                <div class="promotion-option p-4 border border-gray-600 rounded-lg hover:border-cyan-500 transition-colors">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 bg-cyan-500 rounded-lg flex items-center justify-center">
                                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                                            </svg>
                                        </div>
                                        <div>
                                            <h4 class="font-medium text-white">Featured</h4>
                                            <p class="text-xs text-gray-400">Posición destacada</p>
                                        </div>
                                    </div>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- Duración -->
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-2">Duración</label>
                        <select id="promotion-duration" class="w-full p-3 bg-gray-800 border border-gray-600 rounded-lg text-white focus:border-purple-500 focus:ring-1 focus:ring-purple-500">
                            <option value="1">1 día - 5 MATIC</option>
                            <option value="3">3 días - 12 MATIC</option>
                            <option value="7">1 semana - 25 MATIC</option>
                            <option value="30">1 mes - 80 MATIC</option>
                        </select>
                    </div>

                    <!-- Presupuesto Adicional -->
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-2">Presupuesto Adicional (MATIC)</label>
                        <div class="relative">
                            <input type="number" id="promotion-budget" min="0" step="0.1" placeholder="0.0" 
                                   class="w-full p-3 pr-12 bg-gray-800 border border-gray-600 rounded-lg text-white focus:border-purple-500 focus:ring-1 focus:ring-purple-500">
                            <span class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400">MATIC</span>
                        </div>
                        <p class="text-xs text-gray-500 mt-1">Presupuesto adicional para mayor alcance</p>
                    </div>

                    <!-- Resumen de Costo -->
                    <div class="p-4 bg-gradient-to-r from-purple-500/10 to-cyan-500/10 border border-purple-500/20 rounded-lg">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-sm text-gray-300">Costo Base:</span>
                            <span id="base-cost" class="font-semibold text-white">5 MATIC</span>
                        </div>
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-sm text-gray-300">Presupuesto Adicional:</span>
                            <span id="additional-cost" class="font-semibold text-white">0 MATIC</span>
                        </div>
                        <div class="border-t border-gray-600 pt-2">
                            <div class="flex items-center justify-between">
                                <span class="font-medium text-white">Total:</span>
                                <span id="total-cost" class="text-lg font-bold text-purple-400">5 MATIC</span>
                            </div>
                        </div>
                    </div>

                    <!-- Wallet Connection -->
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-gray-300">Wallet Conectada:</span>
                            <span id="wallet-status" class="text-sm text-red-400">No conectada</span>
                        </div>
                        
                        <button id="connect-wallet-btn" onclick="connectWallet()" 
                                class="w-full p-3 bg-gradient-to-r from-purple-500 to-cyan-500 text-white rounded-lg font-medium hover:shadow-lg hover:shadow-purple-500/25 transition-all">
                            Conectar Wallet
                        </button>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="flex items-center justify-between p-6 border-t border-gray-700">
                <button onclick="closePromotionModal()" 
                        class="px-4 py-2 text-gray-400 hover:text-white transition-colors">
                    Cancelar
                </button>
                <button id="promote-post-btn" onclick="processPromotion()" disabled
                        class="px-6 py-2 bg-gradient-to-r from-purple-500 to-cyan-500 text-white rounded-lg font-medium hover:shadow-lg hover:shadow-purple-500/25 transition-all disabled:opacity-50 disabled:cursor-not-allowed">
                    Promocionar Post
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal de Creación de Encuesta -->
<div id="poll-modal" class="fixed inset-0 z-50 hidden">
    <div class="fixed inset-0 bg-black bg-opacity-50 backdrop-blur-sm"></div>
    
    <div class="fixed inset-0 flex items-center justify-center p-4">
        <div class="bg-gray-900 border border-gray-700 rounded-2xl max-w-lg w-full max-h-[90vh] overflow-y-auto">
            <!-- Header -->
            <div class="flex items-center justify-between p-6 border-b border-gray-700">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-gradient-to-r from-green-500 to-blue-500 rounded-lg flex items-center justify-center">
                        <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-white">Crear Encuesta</h3>
                        <p class="text-sm text-gray-400">Agrega una encuesta a tu post</p>
                    </div>
                </div>
                <button onclick="closePollModal()" class="text-gray-400 hover:text-white transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <!-- Contenido -->
            <div class="p-6">
                <form id="poll-form">
                    <!-- Pregunta -->
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-300 mb-2">Pregunta</label>
                        <input type="text" id="poll-question" placeholder="¿Cuál es tu opinión sobre...?" required
                               class="w-full p-3 bg-gray-800 border border-gray-600 rounded-lg text-white focus:border-green-500 focus:ring-1 focus:ring-green-500">
                    </div>

                    <!-- Opciones -->
                    <div class="space-y-3 mb-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-2">Opción A</label>
                            <input type="text" id="poll-option-a" placeholder="Primera opción" required
                                   class="w-full p-3 bg-gray-800 border border-gray-600 rounded-lg text-white focus:border-green-500 focus:ring-1 focus:ring-green-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-2">Opción B</label>
                            <input type="text" id="poll-option-b" placeholder="Segunda opción" required
                                   class="w-full p-3 bg-gray-800 border border-gray-600 rounded-lg text-white focus:border-green-500 focus:ring-1 focus:ring-green-500">
                        </div>
                    </div>

                    <!-- Tipo de Encuesta -->
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-300 mb-2">Tipo de Encuesta</label>
                        <div class="space-y-2">
                            <label class="flex items-center gap-3 p-3 border border-gray-600 rounded-lg cursor-pointer hover:border-green-500 transition-colors">
                                <input type="radio" name="poll_type" value="free" class="text-green-500" checked>
                                <div>
                                    <div class="font-medium text-white">Gratuita</div>
                                    <div class="text-xs text-gray-400">Sin apuestas, solo votación</div>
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

                    <!-- Duración (solo para encuestas con apuestas) -->
                    <div id="poll-duration-section" class="mb-4 hidden">
                        <label class="block text-sm font-medium text-gray-300 mb-2">Duración</label>
                        <select id="poll-duration" class="w-full p-3 bg-gray-800 border border-gray-600 rounded-lg text-white focus:border-purple-500 focus:ring-1 focus:ring-purple-500">
                            <option value="1">1 día</option>
                            <option value="3">3 días</option>
                            <option value="7">1 semana</option>
                            <option value="14">2 semanas</option>
                        </select>
                    </div>

                    <!-- Información de Apuestas -->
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
                </form>
            </div>

            <!-- Footer -->
            <div class="flex items-center justify-between p-6 border-t border-gray-700">
                <button onclick="closePollModal()" 
                        class="px-4 py-2 text-gray-400 hover:text-white transition-colors">
                    Cancelar
                </button>
                <button onclick="createPoll()" 
                        class="px-6 py-2 bg-gradient-to-r from-green-500 to-blue-500 text-white rounded-lg font-medium hover:shadow-lg hover:shadow-green-500/25 transition-all">
                    Crear Encuesta
                </button>
            </div>
        </div>
    </div>
</div>

<style>
/* Estilos para los modales */
.promotion-option {
    transition: all 0.2s ease;
}

.promotion-option:hover {
    transform: translateY(-1px);
}

input[type="radio"]:checked + .promotion-option {
    border-color: var(--accent-primary);
    background: rgba(139, 92, 246, 0.1);
}

input[type="radio"]:checked + .promotion-option .border-gray-600 {
    border-color: var(--accent-primary);
}

/* Animaciones */
@keyframes modalSlideIn {
    from {
        opacity: 0;
        transform: scale(0.9) translateY(-20px);
    }
    to {
        opacity: 1;
        transform: scale(1) translateY(0);
    }
}

#promotion-modal.active,
#poll-modal.active {
    display: flex !important;
    animation: modalSlideIn 0.3s ease;
}
</style>

<script>
// Variables globales
let currentPostId = null;
let walletConnected = false;
let userWallet = null;

// Funciones de Modal de Promoción
function openPromotionModal(postId) {
    currentPostId = postId;
    const modal = document.getElementById('promotion-modal');
    modal.classList.remove('hidden');
    modal.classList.add('active');
    
    // Cargar datos del post
    loadPostData(postId);
    
    // Verificar estado de wallet
    checkWalletStatus();
}

function closePromotionModal() {
    const modal = document.getElementById('promotion-modal');
    modal.classList.add('hidden');
    modal.classList.remove('active');
    currentPostId = null;
}

function loadPostData(postId) {
    // Simular carga de datos del post
    // En implementación real, hacer fetch al backend
    document.getElementById('promotion-post-image').src = '/assets/img/default-post.jpg';
    document.getElementById('promotion-post-title').textContent = 'Título del Post';
    document.getElementById('promotion-post-body').textContent = 'Contenido del post...';
    document.getElementById('promotion-post-views').textContent = '1.2K vistas';
    document.getElementById('promotion-post-likes').textContent = '45 likes';
}

// Funciones de Modal de Encuesta
function openPollModal(postId) {
    currentPostId = postId;
    const modal = document.getElementById('poll-modal');
    modal.classList.remove('hidden');
    modal.classList.add('active');
}

function closePollModal() {
    const modal = document.getElementById('poll-modal');
    modal.classList.add('hidden');
    modal.classList.remove('active');
    currentPostId = null;
}

// Funciones de Wallet
async function connectWallet() {
    if (typeof window.ethereum !== 'undefined') {
        try {
            const accounts = await window.ethereum.request({ method: 'eth_requestAccounts' });
            userWallet = accounts[0];
            walletConnected = true;
            
            document.getElementById('wallet-status').textContent = 'Conectada';
            document.getElementById('wallet-status').className = 'text-sm text-green-400';
            document.getElementById('connect-wallet-btn').textContent = 'Wallet Conectada';
            document.getElementById('connect-wallet-btn').disabled = true;
            document.getElementById('promote-post-btn').disabled = false;
            
            showToast('Wallet conectada exitosamente', 'success');
        } catch (error) {
            showToast('Error al conectar wallet', 'error');
        }
    } else {
        showToast('MetaMask no está instalado', 'error');
    }
}

function checkWalletStatus() {
    if (typeof window.ethereum !== 'undefined' && window.ethereum.selectedAddress) {
        userWallet = window.ethereum.selectedAddress;
        walletConnected = true;
        document.getElementById('wallet-status').textContent = 'Conectada';
        document.getElementById('wallet-status').className = 'text-sm text-green-400';
        document.getElementById('connect-wallet-btn').textContent = 'Wallet Conectada';
        document.getElementById('connect-wallet-btn').disabled = true;
        document.getElementById('promote-post-btn').disabled = false;
    }
}

// Procesar Promoción
async function processPromotion() {
    if (!walletConnected) {
        showToast('Conecta tu wallet primero', 'error');
        return;
    }
    
    const duration = document.getElementById('promotion-duration').value;
    const budget = document.getElementById('promotion-budget').value;
    const type = document.querySelector('input[name="promotion_type"]:checked').value;
    
    const totalCost = calculateTotalCost(duration, budget);
    
    try {
        showLoading();
        
        // En implementación real, enviar transacción a smart contract
        const txHash = await sendPromotionTransaction(totalCost, currentPostId, type, duration);
        
        showToast('Post promocionado exitosamente!', 'success');
        closePromotionModal();
        
    } catch (error) {
        showToast('Error al promocionar post', 'error');
    } finally {
        hideLoading();
    }
}

// Crear Encuesta
async function createPoll() {
    const question = document.getElementById('poll-question').value;
    const optionA = document.getElementById('poll-option-a').value;
    const optionB = document.getElementById('poll-option-b').value;
    const type = document.querySelector('input[name="poll_type"]:checked').value;
    const duration = document.getElementById('poll-duration').value;
    
    if (!question || !optionA || !optionB) {
        showToast('Completa todos los campos', 'error');
        return;
    }
    
    try {
        showLoading();
        
        const pollData = {
            post_id: currentPostId,
            question: question,
            option_a: optionA,
            option_b: optionB,
            type: type,
            duration: type === 'paid' ? duration : null
        };
        
        // En implementación real, enviar al backend
        const response = await fetch('/api/polls/create', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify(pollData)
        });
        
        if (response.ok) {
            showToast('Encuesta creada exitosamente!', 'success');
            closePollModal();
            // Recargar el post para mostrar la encuesta
            location.reload();
        } else {
            throw new Error('Error al crear encuesta');
        }
        
    } catch (error) {
        showToast('Error al crear encuesta', 'error');
    } finally {
        hideLoading();
    }
}

// Funciones de Utilidad
function calculateTotalCost(duration, budget) {
    const baseCosts = { 1: 5, 3: 12, 7: 25, 30: 80 };
    const baseCost = baseCosts[duration] || 5;
    const additionalCost = parseFloat(budget) || 0;
    return baseCost + additionalCost;
}

function updateCostDisplay() {
    const duration = document.getElementById('promotion-duration').value;
    const budget = document.getElementById('promotion-budget').value;
    const totalCost = calculateTotalCost(duration, budget);
    
    const baseCosts = { 1: 5, 3: 12, 7: 25, 30: 80 };
    const baseCost = baseCosts[duration] || 5;
    
    document.getElementById('base-cost').textContent = `${baseCost} MATIC`;
    document.getElementById('additional-cost').textContent = `${budget || 0} MATIC`;
    document.getElementById('total-cost').textContent = `${totalCost} MATIC`;
}

// Event Listeners
document.addEventListener('DOMContentLoaded', function() {
    // Actualizar costos cuando cambien los valores
    document.getElementById('promotion-duration').addEventListener('change', updateCostDisplay);
    document.getElementById('promotion-budget').addEventListener('input', updateCostDisplay);
    
    // Mostrar/ocultar sección de duración para encuestas pagas
    document.querySelectorAll('input[name="poll_type"]').forEach(radio => {
        radio.addEventListener('change', function() {
            const durationSection = document.getElementById('poll-duration-section');
            const bettingInfo = document.getElementById('poll-betting-info');
            
            if (this.value === 'paid') {
                durationSection.classList.remove('hidden');
                bettingInfo.classList.remove('hidden');
            } else {
                durationSection.classList.add('hidden');
                bettingInfo.classList.add('hidden');
            }
        });
    });
    
    // Cerrar modales al hacer click fuera
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('fixed') && e.target.classList.contains('inset-0')) {
            closePromotionModal();
            closePollModal();
        }
    });
});

// Funciones de utilidad (implementar según necesidad)
function showToast(message, type) {
    console.log(`${type.toUpperCase()}: ${message}`);
    // Implementar sistema de toasts
}

function showLoading() {
    console.log('Mostrando loading...');
    // Implementar loading overlay
}

function hideLoading() {
    console.log('Ocultando loading...');
    // Implementar ocultar loading
}

async function sendPromotionTransaction(cost, postId, type, duration) {
    // Implementar transacción real con smart contract
    console.log(`Enviando ${cost} MATIC para promocionar post ${postId}`);
    return '0x123...'; // Hash simulado
}
</script>
