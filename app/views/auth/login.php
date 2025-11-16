<?php
/**
 * Sphoria – Login (FINAL & CORRECTED REDESIGN)
 * Se ha preservado toda la lógica PHP y JavaScript original.
 * El diseño ha sido reestructurado para una experiencia más inmersiva.
 */

// --- LÓGICA PHP ORIGINAL (100% CONSERVADA) ---
$title = 'Iniciar sesión';
$old    = $_SESSION['old'] ?? [];
$errors = $_SESSION['errors'] ?? [];
unset($_SESSION['old'], $_SESSION['errors']);

// Mensajes flash
$flash_messages = [];
if (function_exists('get_all_flash')) {
    $flash_messages = get_all_flash();
}

function field_error(array $errors, string $key): ?string {
    if (!isset($errors[$key])) return null;
    $v = $errors[$key];
    if (is_array($v)) return (string)reset($v);
    return (string)$v;
}
?>

<style>
    .login-container {
        display: flex;
        min-height: calc(100vh - 100px); /* Ajusta 100px a la altura de tu header/footer si existen */
        align-items: center;
        justify-content: center;
        padding: 2rem;
    }
    .login-card {
        max-width: 450px;
        width: 100%;
        background: var(--glass-bg);
        backdrop-filter: blur(15px);
        border: 1px solid rgba(255, 255, 255, 0.1);
        border-radius: 1.5rem;
        padding: 2.5rem;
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
        padding: 0.8rem 1rem;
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
    .form-button {
        display: inline-flex;
        width: 100%;
        align-items: center;
        justify-content: center;
        padding: 0.8rem 1.5rem;
        border-radius: 0.75rem;
        font-weight: 600;
        font-size: 1rem;
        transition: all 0.2s ease;
        border: none;
        cursor: pointer;
    }
    .form-button-primary {
        background: linear-gradient(90deg, var(--color-primary), var(--color-secondary));
        color: #0D0C14;
    }
    .form-button-primary:hover {
        transform: scale(1.03);
        box-shadow: 0 0 20px var(--color-glow);
    }
</style>

<section class="login-container">
    <div class="login-card">
        <div class="mb-8 text-center">
            <img src="<?= e(asset('img/logo-mark.png')) ?>" alt="Sphoria" class="mx-auto h-12 w-12 mb-4"/>
            <h1 class="text-3xl font-bold text-white">Bienvenido de Vuelta</h1>
            <p class="mt-2 text-slate-400">Ingresa al ecosistema de Sphoria.</p>
            
            <?php if (!empty($flash_messages)): ?>
                <div class="mt-4 space-y-2">
                    <?php foreach ($flash_messages as $type => $messages): ?>
                        <?php foreach ((array)$messages as $message): ?>
                            <div class="px-4 py-3 rounded-lg <?= $type === 'error' ? 'bg-red-500/20 text-red-300 border border-red-500/30' : 'bg-green-500/20 text-green-300 border border-green-500/30' ?>">
                                <?= e($message) ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <button type="button" id="btnConnectWallet" class="form-button form-button-primary mb-6">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12a9 9 0 11-6.219-8.56"/></svg>
            <span id="walletBtnText">Conectar con MetaMask</span>
        </button>

        <div class="relative mb-6">
            <div class="absolute inset-0 flex items-center" aria-hidden="true"><div class="w-full border-t border-white/10"></div></div>
            <div class="relative flex justify-center"><span class="bg-slate-800/50 px-3 text-sm text-slate-400 backdrop-blur-sm">o ingresa manualmente</span></div>
        </div>

        <form action="<?= e(app_url('/login')) ?>" method="post" novalidate>
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">

            <div class="space-y-6">
                <div>
                    <label for="wallet_address" class="form-label">Wallet Address</label>
                    <input type="text" id="wallet_address" name="wallet_address" inputmode="text" autocapitalize="off" autocomplete="username" placeholder="0x... o tu dirección de Solana" value="<?= isset($old['wallet_address']) ? e((string)$old['wallet_address']) : '' ?>" class="form-input <?= field_error($errors,'wallet_address') ? 'has-error' : '' ?>" pattern="(^0x[a-fA-F0-9]{40}$)|(^[1-9A-HJ-NP-Za-km-z]{32,44}$)" title="EVM 0x + 40 hex o Base58 32-44 caracteres" required>
                    <?php if ($msg = field_error($errors,'wallet_address')): ?><p class="form-error-msg"><?= e($msg) ?></p><?php endif; ?>
                </div>

                <div>
                    <div class="flex items-center justify-between"><label for="pin" class="form-label">PIN de Seguridad</label><a href="<?= e(app_url('/recover')) ?>" class="text-sm text-sky-400 hover:text-sky-300">¿Lo olvidaste?</a></div>
                    <div class="relative">
                        <input type="password" id="pin" name="pin" inputmode="numeric" autocomplete="current-password" placeholder="••••••" minlength="6" maxlength="6" pattern="\d{6}" value="" class="form-input pr-12 <?= field_error($errors,'pin') ? 'has-error' : '' ?>" required>
                        <button type="button" id="togglePin" class="absolute inset-y-0 right-0 flex items-center justify-center h-full w-12 text-slate-400 hover:text-white" tabindex="-1" aria-label="Mostrar u ocultar PIN">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2 12s3.8-7 10-7 10 7 10 7-3.8 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                    <?php if ($msg = field_error($errors,'pin')): ?><p class="form-error-msg"><?= e($msg) ?></p><?php endif; ?>
                </div>
            </div>

            <div class="mt-6 flex items-center justify-between">
                <label class="inline-flex items-center gap-2 text-sm text-slate-300">
                    <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-white/20 bg-slate-900 text-secondary focus:ring-secondary/30">
                    Recordarme
                </label>
                <a href="<?= e(app_url('/register')) ?>" class="text-sm text-slate-300 hover:text-white">Crear cuenta <span class="text-secondary">&rarr;</span></a>
            </div>

            <div class="mt-8">
                <button type="submit" class="form-button form-button-primary">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 1a4.5 4.5 0 00-4.5 4.5V9H5a2 2 0 00-2 2v6a2 2 0 002 2h10a2 2 0 002-2v-6a2 2 0 00-2-2h-.5V5.5A4.5 4.5 0 0010 1zm3 8V5.5a3 3 0 10-6 0V9h6z" clip-rule="evenodd" /></svg>
                    Iniciar Sesión
                </button>
            </div>
        </form>
    </div>
</section>

<script>
(function(){
    // --- Selectores (IDs originales conservados) ---
    const pin = document.getElementById('pin');
    const toggle = document.getElementById('togglePin');
    const connect = document.getElementById('btnConnectWallet');
    const walletInput = document.getElementById('wallet_address');
    const btnText = document.getElementById('walletBtnText');
    
    // --- Toggle PIN visibility (Lógica original intacta) ---
    toggle?.addEventListener('click', ()=>{
        const t = pin.getAttribute('type') === 'password' ? 'text' : 'password';
        pin.setAttribute('type', t);
    });

    // --- Web3 Wallet Connection (Lógica original intacta) ---
    connect?.addEventListener('click', async ()=>{
        try {
            if (typeof window.ethereum === 'undefined') {
                if (window.modal && modal.alert) {
                    modal.alert({ title: 'MetaMask no detectado', text: 'Por favor instala MetaMask para conectar tu wallet.', okText: 'Entendido' });
                } else {
                    alert('Por favor instala MetaMask para conectar tu wallet.');
                }
                return;
            }

            btnText.textContent = 'Conectando...';
            connect.disabled = true;

            const accounts = await window.ethereum.request({ method: 'eth_requestAccounts' });

            if (accounts.length === 0) {
                throw new Error('No hay cuentas conectadas');
            }

            const address = accounts[0];
            btnText.textContent = 'Conectado: ' + address.substring(0,6) + '...' + address.substring(38);
            
            if (walletInput) {
                walletInput.value = address;
                walletInput.dispatchEvent(new Event('input'));
            }
            
            const message = `Sphoria Login\nAddress: ${address}\nTime: ${new Date().toISOString()}`;
            
            try {
                const signature = await window.ethereum.request({ method: 'personal_sign', params: [message, address] });
                const pin = prompt('¡Wallet conectada! Ingresa tu PIN de 6 dígitos para continuar:');
                
                if (pin && /^\d{6}$/.test(pin)) {
                    btnText.textContent = 'Autenticando...';
                    const formData = new FormData();
                    formData.append('_csrf', '<?= e(csrf_token()) ?>');
                    formData.append('wallet', address);
                    formData.append('signature', signature);
                    formData.append('message', message);
                    formData.append('pin', pin);
                    
                    const response = await fetch('<?= e(app_url('/login/web3')) ?>', { method: 'POST', body: formData });
                    const result = await response.json();
                    
                    if (result.success) {
                        if (window.toast) { toast('¡Autenticación exitosa! Redirigiendo...', { type: 'success' }); }
                        setTimeout(() => { window.location.href = result.redirect || '/'; }, 1000);
                    } else {
                        btnText.textContent = 'Conectar con MetaMask';
                        connect.disabled = false;
                        if (window.toast) { toast(result.message || 'Error de autenticación', { type: 'error' }); } 
                        else { alert(result.message || 'Error de autenticación'); }
                    }
                } else if (pin !== null) {
                    if (window.toast) { toast('PIN inválido. Debe tener 6 dígitos.', { type: 'error' }); }
                    btnText.textContent = 'Conectar con MetaMask';
                    connect.disabled = false;
                } else {
                    btnText.textContent = 'Conectar con MetaMask';
                    connect.disabled = false;
                }
            } catch (signError) {
                console.log('Usuario canceló la firma:', signError);
                btnText.textContent = 'Conectar con MetaMask';
                connect.disabled = false;
                if (window.toast) { toast('Se canceló la conexión de wallet.', { type: 'info' }); }
            }
        } catch (error) {
            console.error('Error conectando wallet:', error);
            btnText.textContent = 'Conectar con MetaMask';
            connect.disabled = false;
            if (window.modal && modal.alert) {
                modal.alert({ title: 'Error de conexión', text: 'No se pudo conectar con MetaMask: ' + error.message, okText: 'Reintentar' });
            } else {
                alert('Error conectando wallet: ' + error.message);
            }
        }
    });

    // --- Listeners de MetaMask (Lógica original intacta) ---
    if (window.ethereum) {
        window.ethereum.on('accountsChanged', function (accounts) {
            if (accounts.length === 0) {
                btnText.textContent = 'Conectar con MetaMask';
                connect.disabled = false;
                if (walletInput) walletInput.value = '';
            } else {
                const address = accounts[0];
                btnText.textContent = 'Conectado: ' + address.substring(0,6) + '...' + address.substring(38);
                if (walletInput) walletInput.value = address;
            }
        });

        window.ethereum.on('chainChanged', function (chainId) {
            console.log('Red cambiada a:', chainId);
        });

        // Auto-conectar si ya hay permisos
        window.ethereum.request({method: 'eth_accounts'})
            .then(accounts => {
                if (accounts.length > 0) {
                    const address = accounts[0];
                    btnText.textContent = 'Conectado: ' + address.substring(0,6) + '...' + address.substring(38);
                    if (walletInput) walletInput.value = address;
                }
            })
            .catch(console.error);
    }
})();
</script>