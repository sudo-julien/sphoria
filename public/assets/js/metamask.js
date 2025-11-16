/**
 * Sphoria - MetaMask Integration
 * Integración completa con MetaMask para login y registro
 */

class MetaMaskIntegration {
    constructor() {
        this.isConnected = false;
        this.walletAddress = null;
        this.chainId = null;
        this.init();
    }

    init() {
        // Verificar si MetaMask está disponible
        if (this.isMetaMaskInstalled()) {
            this.setupEventListeners();
            this.checkConnection();
        } else {
            this.showMetaMaskNotInstalled();
        }
    }

    isMetaMaskInstalled() {
        return typeof window.ethereum !== 'undefined' && window.ethereum.isMetaMask;
    }

    setupEventListeners() {
        // Escuchar cambios de cuenta
        window.ethereum.on('accountsChanged', (accounts) => {
            if (accounts.length === 0) {
                this.disconnect();
            } else {
                this.walletAddress = accounts[0];
                this.updateUI();
            }
        });

        // Escuchar cambios de red
        window.ethereum.on('chainChanged', (chainId) => {
            this.chainId = chainId;
            this.updateUI();
        });
    }

    async checkConnection() {
        try {
            const accounts = await window.ethereum.request({
                method: 'eth_accounts'
            });

            if (accounts.length > 0) {
                this.walletAddress = accounts[0];
                this.isConnected = true;
                this.updateUI();
            }
        } catch (error) {
            console.error('Error checking connection:', error);
        }
    }

    async connect() {
        if (!this.isMetaMaskInstalled()) {
            this.showMetaMaskNotInstalled();
            return false;
        }

        try {
            // Solicitar acceso a la cuenta
            const accounts = await window.ethereum.request({
                method: 'eth_requestAccounts'
            });

            if (accounts.length === 0) {
                throw new Error('No se pudo conectar con MetaMask');
            }

            this.walletAddress = accounts[0];
            this.isConnected = true;
            this.updateUI();

            return true;
        } catch (error) {
            console.error('Error connecting to MetaMask:', error);
            this.showError('Error conectando con MetaMask: ' + error.message);
            return false;
        }
    }

    async signMessage(message) {
        if (!this.isConnected) {
            throw new Error('MetaMask no está conectado');
        }

        try {
            const signature = await window.ethereum.request({
                method: 'personal_sign',
                params: [message, this.walletAddress]
            });

            return signature;
        } catch (error) {
            console.error('Error signing message:', error);
            throw new Error('Error firmando mensaje: ' + error.message);
        }
    }

    async loginWithMetaMask(pin) {
        if (!this.isConnected) {
            throw new Error('MetaMask no está conectado');
        }

        try {
            const message = `Iniciar sesión en Sphoria\nWallet: ${this.walletAddress}\nTimestamp: ${Date.now()}`;
            const signature = await this.signMessage(message);

            const response = await fetch('/login/web3', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    wallet: this.walletAddress,
                    message: message,
                    signature: signature,
                    pin: pin
                })
            });

            const result = await response.json();
            
            if (result.success) {
                // Redirigir al dashboard
                window.location.href = result.redirect || '/';
            } else {
                throw new Error(result.message || 'Error en el login');
            }
        } catch (error) {
            console.error('Error in login:', error);
            throw error;
        }
    }

    async registerWithMetaMask(username, pin, pinConfirm, email = '') {
        if (!this.isConnected) {
            throw new Error('MetaMask no está conectado');
        }

        // Validaciones básicas
        if (pin !== pinConfirm) {
            throw new Error('Los PINs no coinciden');
        }

        try {
            const message = `Registrarse en Sphoria\nWallet: ${this.walletAddress}\nTimestamp: ${Date.now()}`;
            const signature = await this.signMessage(message);

            const response = await fetch('/register', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    username: username,
                    wallet_address: this.walletAddress,
                    pin: pin,
                    pin_confirmation: pinConfirm,
                    email: email,
                    accept_tos: '1',
                    csrf_token: this.getCSRFToken()
                })
            });

            if (response.ok) {
                // Redirigir al dashboard
                window.location.href = '/dashboard';
            } else {
                const result = await response.text();
                throw new Error('Error en el registro: ' + result);
            }
        } catch (error) {
            console.error('Error in registration:', error);
            throw error;
        }
    }

    disconnect() {
        this.isConnected = false;
        this.walletAddress = null;
        this.chainId = null;
        this.updateUI();
    }

    updateUI() {
        const connectButton = document.getElementById('connect-metamask');
        const metamaskSection = document.getElementById('metamask-section');

        if (this.isConnected && connectButton) {
            connectButton.innerHTML = `
                <svg class="w-5 h-5 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                </svg>
                Conectado: ${this.walletAddress.substring(0, 6)}...${this.walletAddress.substring(38)}
            `;
            connectButton.classList.add('wallet-connected');
            connectButton.disabled = false;
        } else if (connectButton) {
            connectButton.innerHTML = 'Conectar con MetaMask';
            connectButton.classList.remove('wallet-connected');
            connectButton.disabled = false;
        }
    }

    showMetaMaskNotInstalled() {
        const connectButton = document.getElementById('connect-metamask');
        if (connectButton) {
            connectButton.innerHTML = 'MetaMask no instalado';
            connectButton.disabled = true;
        }
    }

    showError(message) {
        // Crear notificación de error
        const notification = document.createElement('div');
        notification.className = 'fixed top-4 right-4 bg-red-500 text-white px-6 py-3 rounded-lg shadow-lg z-50';
        notification.textContent = message;
        document.body.appendChild(notification);

        // Remover después de 5 segundos
        setTimeout(() => {
            notification.remove();
        }, 5000);
    }

    showSuccess(message) {
        // Crear notificación de éxito
        const notification = document.createElement('div');
        notification.className = 'fixed top-4 right-4 bg-green-500 text-white px-6 py-3 rounded-lg shadow-lg z-50';
        notification.textContent = message;
        document.body.appendChild(notification);

        // Remover después de 3 segundos
        setTimeout(() => {
            notification.remove();
        }, 3000);
    }

    getCSRFToken() {
        const tokenElement = document.querySelector('meta[name="csrf-token"]');
        return tokenElement ? tokenElement.getAttribute('content') : '';
    }
}

// Inicializar MetaMask cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', function() {
    window.metaMask = new MetaMaskIntegration();
    
    // Event listeners para botones
    const connectButton = document.getElementById('connect-metamask');
    if (connectButton) {
        connectButton.addEventListener('click', async () => {
            try {
                await window.metaMask.connect();
            } catch (error) {
                console.error('Error connecting:', error);
            }
        });
    }

    // Manejar formularios de login con MetaMask
    const metamaskLoginForm = document.getElementById('metamask-login-form');
    if (metamaskLoginForm) {
        metamaskLoginForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const pin = document.getElementById('metamask-pin').value;
            
            try {
                await window.metaMask.loginWithMetaMask(pin);
            } catch (error) {
                window.metaMask.showError(error.message);
            }
        });
    }

    // Manejar formularios de registro con MetaMask
    const metamaskRegisterForm = document.getElementById('metamask-register-form');
    if (metamaskRegisterForm) {
        metamaskRegisterForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const formData = new FormData(e.target);
            const username = formData.get('username');
            const pin = formData.get('pin');
            const pinConfirm = formData.get('pin_confirmation');
            const email = formData.get('email');
            
            try {
                await window.metaMask.registerWithMetaMask(username, pin, pinConfirm, email);
            } catch (error) {
                window.metaMask.showError(error.message);
            }
        });
    }
});

// Exportar para uso global
window.MetaMaskIntegration = MetaMaskIntegration;