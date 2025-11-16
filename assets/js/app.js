// Sphoria - Optimized JavaScript Application
console.log('🚀 Sphoria app loaded');

// =========================
//  UTILIDADES GLOBALES
// =========================
const $ = (sel) => document.querySelector(sel);
const $$ = (sel) => document.querySelectorAll(sel);
const DOC = document;

// =========================
//  FUNCIONES DE POSTS
// =========================
function togglePostMenu(postId) {
    const menu = $(`#post-menu-${postId}`);
    if (menu) {
        menu.classList.toggle('hidden');
    }
}

async function deletePost(postId) {
    if (!confirm('¿Estás seguro de que quieres eliminar este post?')) {
        return;
    }
    
    try {
        const response = await fetch(`/posts/${postId}/delete`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.content || ''
            }
        });
        
        if (response.ok) {
            location.reload();
        } else {
            alert('Error al eliminar el post');
        }
    } catch (error) {
        console.error('Error:', error);
        alert('Error de conexión');
    }
}

// =========================
//  FUNCIONES DE REACCIONES
// =========================
async function reactToPost(postId, type) {
    try {
        const response = await fetch(`/posts/${postId}/react`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.content || ''
            },
            body: JSON.stringify({ type: type })
        });
        
        if (response.ok) {
            const data = await response.json();
            updateReactionCounts(postId, data);
        }
    } catch (error) {
        console.error('Error al reaccionar:', error);
    }
}

function updateReactionCounts(postId, data) {
    const likeBtn = $(`#like-${postId}`);
    const dislikeBtn = $(`#dislike-${postId}`);
    
    if (likeBtn) likeBtn.textContent = data.likes || 0;
    if (dislikeBtn) dislikeBtn.textContent = data.dislikes || 0;
}

// =========================
//  FUNCIONES DE SEGUIMIENTO
// =========================
async function toggleFollow(username) {
    try {
        const response = await fetch(`/u/${username}/follow`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.content || ''
            }
        });
        
        if (response.ok) {
            const data = await response.json();
            const followBtn = $('#follow-btn');
            if (followBtn) {
                followBtn.textContent = data.following ? 'Siguiendo' : 'Seguir';
                followBtn.className = data.following ? 
                    'btn-secondary' : 'btn-primary';
            }
        }
    } catch (error) {
        console.error('Error al seguir:', error);
    }
}

// =========================
//  FUNCIONES DE MODALES
// =========================
function openModal(modalId) {
    const modal = $(`#${modalId}`);
    if (modal) {
        modal.classList.remove('hidden');
        document.body.classList.add('modal-open');
    }
}

function closeModal(modalId) {
    const modal = $(`#${modalId}`);
    if (modal) {
        modal.classList.add('hidden');
        document.body.classList.remove('modal-open');
    }
}

// =========================
//  FUNCIONES DE TOAST
// =========================
function toast(message, options = {}) {
    const { type = 'info', duration = 3000 } = options;
    
    const toastContainer = $('#toast-container') || createToastContainer();
    
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `
        <div class="toast-content">
            <span>${message}</span>
            <button class="toast-close">&times;</button>
        </div>
    `;
    
    toastContainer.appendChild(toast);
    
    // Auto-remove
    setTimeout(() => {
        toast.remove();
    }, duration);
    
    // Close button
    toast.querySelector('.toast-close')?.addEventListener('click', () => {
        toast.remove();
    });
}

function createToastContainer() {
    const container = document.createElement('div');
    container.id = 'toast-container';
    container.className = 'fixed top-4 right-4 z-50 space-y-2';
    document.body.appendChild(container);
    return container;
}

// =========================
//  FUNCIONES DE VALIDACIÓN
// =========================
function validateForm(formElement) {
    const inputs = formElement.querySelectorAll('input[required], textarea[required]');
    let isValid = true;
    
    inputs.forEach(input => {
        if (!input.value.trim()) {
            input.classList.add('has-error');
            isValid = false;
        } else {
            input.classList.remove('has-error');
        }
    });
    
    return isValid;
}

// =========================
//  FUNCIONES DE CARGA
// =========================
function showLoading(element) {
    if (element) {
        element.classList.add('loading');
        element.disabled = true;
    }
}

function hideLoading(element) {
    if (element) {
        element.classList.remove('loading');
        element.disabled = false;
    }
}

// =========================
//  FUNCIONES DE FORMATEO
// =========================
function formatNumber(num) {
    if (num >= 1000000) {
        return (num / 1000000).toFixed(1) + 'M';
    } else if (num >= 1000) {
        return (num / 1000).toFixed(1) + 'K';
    }
    return num.toString();
}

function timeAgo(dateString) {
    const date = new Date(dateString);
    const now = new Date();
    const diffInSeconds = Math.floor((now - date) / 1000);
    
    if (diffInSeconds < 60) return 'hace un momento';
    if (diffInSeconds < 3600) return `hace ${Math.floor(diffInSeconds / 60)}m`;
    if (diffInSeconds < 86400) return `hace ${Math.floor(diffInSeconds / 3600)}h`;
    return `hace ${Math.floor(diffInSeconds / 86400)}d`;
}

// =========================
//  FUNCIONES DE WEB3
// =========================
async function connectWallet() {
    if (typeof window.ethereum !== 'undefined') {
        try {
            const accounts = await window.ethereum.request({ 
                method: 'eth_requestAccounts' 
            });
            
            if (accounts.length > 0) {
                const walletAddress = accounts[0];
                $('#wallet_address').value = walletAddress;
                toast('Wallet conectado exitosamente', { type: 'success' });
                return walletAddress;
            }
        } catch (error) {
            console.error('Error conectando wallet:', error);
            toast('Error al conectar wallet', { type: 'error' });
        }
    } else {
        toast('MetaMask no está instalado', { type: 'warning' });
    }
    return null;
}

// =========================
//  INICIALIZACIÓN
// =========================
document.addEventListener('DOMContentLoaded', function() {
    // Inicializar tooltips
    const tooltips = $$('[data-tooltip]');
    tooltips.forEach(element => {
        element.addEventListener('mouseenter', showTooltip);
        element.addEventListener('mouseleave', hideTooltip);
    });
    
    // Cerrar modales con ESC
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const openModal = $('.modal:not(.hidden)');
            if (openModal) {
                closeModal(openModal.id);
            }
        }
    });
    
    // Cerrar menús al hacer click fuera
    document.addEventListener('click', function(e) {
        const openMenus = $$('.dropdown-menu:not(.hidden)');
        openMenus.forEach(menu => {
            if (!menu.contains(e.target) && !e.target.closest('.dropdown-toggle')) {
                menu.classList.add('hidden');
            }
        });
    });
    
    // Auto-resize textareas
    const textareas = $$('textarea[data-auto-resize]');
    textareas.forEach(textarea => {
        textarea.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = this.scrollHeight + 'px';
        });
    });
});

// =========================
//  FUNCIONES DE TOOLTIP
// =========================
function showTooltip(e) {
    const tooltip = document.createElement('div');
    tooltip.className = 'tooltip';
    tooltip.textContent = e.target.getAttribute('data-tooltip');
    document.body.appendChild(tooltip);
    
    const rect = e.target.getBoundingClientRect();
    tooltip.style.left = rect.left + (rect.width / 2) - (tooltip.offsetWidth / 2) + 'px';
    tooltip.style.top = rect.top - tooltip.offsetHeight - 8 + 'px';
}

function hideTooltip() {
    const tooltip = $('.tooltip');
    if (tooltip) {
        tooltip.remove();
    }
}

// =========================
//  EXPORTAR FUNCIONES GLOBALES
// =========================
window.Sphoria = {
    togglePostMenu,
    deletePost,
    reactToPost,
    toggleFollow,
    openModal,
    closeModal,
    toast,
    validateForm,
    showLoading,
    hideLoading,
    formatNumber,
    timeAgo,
    connectWallet
};