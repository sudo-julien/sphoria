<?php
/**
 * Sphoria – Registro con MetaMask
 * Página de registro completamente funcional
 */

$title = $title ?? 'Crear cuenta';
$old = $_SESSION['old'] ?? [];
$flash_messages = [];
$error_message = get_flash('error');
$success_message = get_flash('success');
$info_message = get_flash('info');

if ($error_message) $flash_messages['error'] = [$error_message];
if ($success_message) $flash_messages['success'] = [$success_message];
if ($info_message) $flash_messages['info'] = [$info_message];
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> - Sphoria</title>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <style>
        .metamask-button {
            background: linear-gradient(135deg, #f6851b 0%, #e2761b 100%);
            border: none;
            color: white;
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .metamask-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(246, 133, 27, 0.3);
        }
        .metamask-button:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }
        .wallet-connected {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        }
        .register-form {
            display: none;
        }
        .register-form.show {
            display: block;
        }
    </style>
</head>
<body>
    <div class="min-h-screen bg-gradient-to-br from-purple-900 via-blue-900 to-indigo-900 flex items-center justify-center px-4">
        <div class="max-w-md w-full">
            <!-- Card de registro -->
            <div class="glass-card p-8">
                <!-- Header -->
                <div class="text-center mb-8">
                    <h1 class="text-3xl font-bold text-white mb-2">Crear Cuenta</h1>
                    <p class="text-slate-400">Conecta tu wallet y únete a Sphoria</p>
                </div>
                
                <!-- Mensajes de error -->
                <?php if (!empty($flash_messages)): ?>
                    <div class="mb-6 space-y-2">
                        <?php foreach ($flash_messages as $type => $messages): ?>
                            <?php foreach ((array)$messages as $message): ?>
                                <div class="px-4 py-3 rounded-lg <?= $type === 'error' ? 'bg-red-500/20 text-red-300 border border-red-500/30' : 'bg-green-500/20 text-green-300 border border-green-500/30' ?>">
                                    <?= e($message) ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                
                <!-- Botón de MetaMask -->
                <div id="metamask-section" class="text-center">
                    <button id="connect-metamask" class="metamask-button w-full">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                            <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                            <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.84.81-.81z"/>
                            <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                        </svg>
                        Conectar con MetaMask
                    </button>
                    
                    <div class="mt-4 text-sm text-slate-400">
                        O usa el formulario tradicional
                    </div>
                </div>
                
                <!-- Formulario tradicional -->
                <div class="mt-6">
                    <button id="toggle-form" class="w-full bg-slate-700 hover:bg-slate-600 text-white py-3 px-4 rounded-lg transition-colors">
                        Usar formulario tradicional
                    </button>
                </div>
                
                <!-- Formulario de registro tradicional -->
                <form id="register-form" method="POST" action="<?= e(app_url('/register')) ?>" class="register-form">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    
                    <div class="mt-6 space-y-4">
                        <!-- Campo de username -->
                        <div>
                            <label for="username" class="block text-sm font-medium text-slate-300 mb-2">
                                Nombre de Usuario
                            </label>
                            <input type="text" 
                                   id="username" 
                                   name="username" 
                                   value="<?= e($old['username'] ?? '') ?>"
                                   class="w-full px-4 py-3 bg-slate-800 border border-slate-600 rounded-lg text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent"
                                   placeholder="Tu nombre de usuario"
                                   required>
                            <p class="text-slate-500 text-xs mt-1">Solo letras, números y guiones bajos</p>
                        </div>
                        
                        <!-- Campo de wallet -->
                        <div>
                            <label for="wallet_address" class="block text-sm font-medium text-slate-300 mb-2">
                                Dirección de Wallet
                            </label>
                            <input type="text" 
                                   id="wallet_address" 
                                   name="wallet_address" 
                                   value="<?= e($old['wallet_address'] ?? '') ?>"
                                   class="w-full px-4 py-3 bg-slate-800 border border-slate-600 rounded-lg text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent"
                                   placeholder="0x..."
                                   required>
                            <p class="text-slate-500 text-xs mt-1">Tu dirección de wallet de Polygon</p>
                        </div>
                        
                        <!-- Campo de PIN -->
                        <div>
                            <label for="pin" class="block text-sm font-medium text-slate-300 mb-2">
                                PIN
                            </label>
                            <input type="password" 
                                   id="pin" 
                                   name="pin" 
                                   class="w-full px-4 py-3 bg-slate-800 border border-slate-600 rounded-lg text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent"
                                   placeholder="Tu PIN de 4-6 dígitos"
                                   required>
                            <p class="text-slate-500 text-xs mt-1">Mínimo 4, máximo 6 dígitos</p>
                        </div>
                        
                        <!-- Campo de confirmación de PIN -->
                        <div>
                            <label for="pin_confirmation" class="block text-sm font-medium text-slate-300 mb-2">
                                Confirmar PIN
                            </label>
                            <input type="password" 
                                   id="pin_confirmation" 
                                   name="pin_confirmation" 
                                   class="w-full px-4 py-3 bg-slate-800 border border-slate-600 rounded-lg text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent"
                                   placeholder="Confirma tu PIN"
                                   required>
                        </div>
                        
                        <!-- Campo de email (opcional) -->
                        <div>
                            <label for="email" class="block text-sm font-medium text-slate-300 mb-2">
                                Email (opcional)
                            </label>
                            <input type="email" 
                                   id="email" 
                                   name="email" 
                                   value="<?= e($old['email'] ?? '') ?>"
                                   class="w-full px-4 py-3 bg-slate-800 border border-slate-600 rounded-lg text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent"
                                   placeholder="tu@email.com">
                            <p class="text-slate-500 text-xs mt-1">Para recuperación de cuenta</p>
                        </div>
                        
                        <!-- Checkbox de términos -->
                        <div class="flex items-start space-x-3">
                            <input type="checkbox" 
                                   id="accept_tos" 
                                   name="accept_tos" 
                                   class="mt-1 w-4 h-4 text-purple-600 bg-slate-800 border-slate-600 rounded focus:ring-purple-500"
                                   required>
                            <label for="accept_tos" class="text-sm text-slate-300">
                                Acepto los <a href="#" class="text-purple-400 hover:text-purple-300">términos de servicio</a> 
                                y la <a href="#" class="text-purple-400 hover:text-purple-300">política de privacidad</a>
                            </label>
                        </div>
                        
                        <!-- Botón de submit -->
                        <button type="submit" 
                                class="w-full bg-purple-600 hover:bg-purple-700 text-white font-semibold py-3 px-4 rounded-lg transition-colors duration-200">
                            Crear Cuenta
                        </button>
                    </div>
                </form>
                
                <!-- Enlaces adicionales -->
                <div class="mt-8 text-center">
                    <p class="text-slate-400 mb-4">¿Ya tienes cuenta?</p>
                    <a href="<?= e(app_url('/login')) ?>" 
                       class="text-purple-400 hover:text-purple-300 font-medium">
                        Iniciar sesión
                    </a>
                </div>
            </div>
            
            <!-- Información adicional -->
            <div class="mt-6 text-center">
                <p class="text-slate-500 text-sm">
                    🔒 Tu información está protegida y encriptada
                </p>
            </div>
        </div>
    </div>

    <!-- JavaScript para MetaMask -->
    <script>
        // Verificar si MetaMask está disponible
        const isMetaMaskInstalled = () => {
            return typeof window.ethereum !== 'undefined' && window.ethereum.isMetaMask;
        };

        // Conectar con MetaMask
        async function connectMetaMask() {
            if (!isMetaMaskInstalled()) {
                alert('MetaMask no está instalado. Por favor, instálalo desde https://metamask.io/');
                return;
            }

            try {
                const button = document.getElementById('connect-metamask');
                button.disabled = true;
                button.innerHTML = 'Conectando...';

                // Solicitar acceso a la cuenta
                const accounts = await window.ethereum.request({
                    method: 'eth_requestAccounts'
                });

                if (accounts.length === 0) {
                    throw new Error('No se pudo conectar con MetaMask');
                }

                const walletAddress = accounts[0];
                
                // Generar mensaje para firmar
                const message = `Registrarse en Sphoria\nWallet: ${walletAddress}\nTimestamp: ${Date.now()}`;
                
                // Firmar mensaje
                const signature = await window.ethereum.request({
                    method: 'personal_sign',
                    params: [message, walletAddress]
                });

                // Mostrar formulario de registro
                showRegisterForm(walletAddress, message, signature);

            } catch (error) {
                console.error('Error conectando con MetaMask:', error);
                alert('Error conectando con MetaMask: ' + error.message);
                
                const button = document.getElementById('connect-metamask');
                button.disabled = false;
                button.innerHTML = 'Conectar con MetaMask';
            }
        }

        // Mostrar formulario de registro
        function showRegisterForm(walletAddress, message, signature) {
            const metamaskSection = document.getElementById('metamask-section');
            
            metamaskSection.innerHTML = `
                <div class="bg-green-500/20 border border-green-500/30 rounded-lg p-4 mb-4">
                    <div class="flex items-center space-x-2 mb-2">
                        <svg class="w-5 h-5 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                        </svg>
                        <span class="text-green-400 font-semibold">Wallet Conectada</span>
                    </div>
                    <p class="text-green-300 text-sm">${walletAddress}</p>
                </div>
                
                <form id="metamask-register-form">
                    <div class="space-y-4">
                        <div>
                            <label for="metamask-username" class="block text-sm font-medium text-slate-300 mb-2">
                                Nombre de Usuario
                            </label>
                            <input type="text" 
                                   id="metamask-username" 
                                   name="username" 
                                   class="w-full px-4 py-3 bg-slate-800 border border-slate-600 rounded-lg text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent"
                                   placeholder="Tu nombre de usuario"
                                   required>
                        </div>
                        
                        <div>
                            <label for="metamask-pin" class="block text-sm font-medium text-slate-300 mb-2">
                                PIN
                            </label>
                            <input type="password" 
                                   id="metamask-pin" 
                                   name="pin" 
                                   class="w-full px-4 py-3 bg-slate-800 border border-slate-600 rounded-lg text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent"
                                   placeholder="Tu PIN de 4-6 dígitos"
                                   required>
                        </div>
                        
                        <div>
                            <label for="metamask-pin-confirm" class="block text-sm font-medium text-slate-300 mb-2">
                                Confirmar PIN
                            </label>
                            <input type="password" 
                                   id="metamask-pin-confirm" 
                                   name="pin_confirmation" 
                                   class="w-full px-4 py-3 bg-slate-800 border border-slate-600 rounded-lg text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent"
                                   placeholder="Confirma tu PIN"
                                   required>
                        </div>
                        
                        <div>
                            <label for="metamask-email" class="block text-sm font-medium text-slate-300 mb-2">
                                Email (opcional)
                            </label>
                            <input type="email" 
                                   id="metamask-email" 
                                   name="email" 
                                   class="w-full px-4 py-3 bg-slate-800 border border-slate-600 rounded-lg text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent"
                                   placeholder="tu@email.com">
                        </div>
                        
                        <div class="flex items-start space-x-3">
                            <input type="checkbox" 
                                   id="metamask-accept-tos" 
                                   name="accept_tos" 
                                   class="mt-1 w-4 h-4 text-purple-600 bg-slate-800 border-slate-600 rounded focus:ring-purple-500"
                                   required>
                            <label for="metamask-accept-tos" class="text-sm text-slate-300">
                                Acepto los <a href="#" class="text-purple-400 hover:text-purple-300">términos de servicio</a>
                            </label>
                        </div>
                        
                        <button type="submit" 
                                class="w-full bg-purple-600 hover:bg-purple-700 text-white font-semibold py-3 px-4 rounded-lg transition-colors duration-200">
                            Crear Cuenta con MetaMask
                        </button>
                    </div>
                </form>
            `;

            // Manejar envío del formulario MetaMask
            document.getElementById('metamask-register-form').addEventListener('submit', async (e) => {
                e.preventDefault();
                
                const formData = new FormData(e.target);
                const username = formData.get('username');
                const pin = formData.get('pin');
                const pinConfirm = formData.get('pin_confirmation');
                const email = formData.get('email');
                const acceptTos = formData.get('accept_tos');
                
                // Validaciones básicas
                if (pin !== pinConfirm) {
                    alert('Los PINs no coinciden');
                    return;
                }
                
                if (!acceptTos) {
                    alert('Debes aceptar los términos de servicio');
                    return;
                }
                
                try {
                    const response = await fetch('/register', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: new URLSearchParams({
                            username: username,
                            wallet_address: walletAddress,
                            pin: pin,
                            pin_confirmation: pinConfirm,
                            email: email,
                            accept_tos: acceptTos ? '1' : '0',
                            csrf_token: '<?= e(csrf_token()) ?>'
                        })
                    });

                    if (response.ok) {
                        // Redirigir al dashboard
                        window.location.href = '/dashboard';
                    } else {
                        const result = await response.text();
                        alert('Error en el registro: ' + result);
                    }
                } catch (error) {
                    console.error('Error en registro:', error);
                    alert('Error en el registro: ' + error.message);
                }
            });
        }

        // Event listeners
        document.getElementById('connect-metamask').addEventListener('click', connectMetaMask);
        
        document.getElementById('toggle-form').addEventListener('click', () => {
            const registerForm = document.getElementById('register-form');
            registerForm.classList.toggle('show');
        });

        // Verificar si MetaMask está instalado
        if (!isMetaMaskInstalled()) {
            document.getElementById('connect-metamask').innerHTML = 'MetaMask no instalado';
            document.getElementById('connect-metamask').disabled = true;
        }
    </script>
</body>
</html>
