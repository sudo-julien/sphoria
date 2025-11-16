<?php
/**
 * Sphoria – Register (FINAL & CORRECTED REDESIGN)
 * Se ha preservado toda la lógica PHP y JavaScript original.
 * El diseño ha sido reestructurado para una experiencia más inmersiva y guiada.
 */

// --- LÓGICA PHP ORIGINAL (100% CONSERVADA) ---
$title  = 'Crear cuenta';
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
    .register-container {
        display: flex;
        min-height: calc(100vh - 100px);
        align-items: center;
        justify-content: center;
        padding: 2rem;
    }
    .register-card {
        max-width: 480px;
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
    .form-button-disabled {
        background: rgba(255, 255, 255, 0.08);
        border: 1px solid rgba(255, 255, 255, 0.1);
        color: var(--color-text-muted);
        cursor: not-allowed;
    }
</style>

<section class="register-container">
    <div class="register-card">
        <div class="mb-8 text-center">
            <img src="<?= e(asset('img/logo-mark.png')) ?>" alt="Sphoria" class="mx-auto h-12 w-12 mb-4"/>
            <h1 class="text-3xl font-bold text-white">Únete al Ecosistema</h1>
            <p class="mt-2 text-slate-400">Crea tu identidad en la nueva web descentralizada.</p>
            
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

        <form action="<?= e(app_url('/register')) ?>" method="post" novalidate>
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">

            <div class="space-y-6">
                <div>
                    <label for="username" class="form-label">Username</label>
                    <div class="relative">
                        <input type="text" id="username" name="username" inputmode="text" autocapitalize="off" autocomplete="username" placeholder="TuAliasDigital" minlength="3" maxlength="20" pattern="^[A-Za-z0-9_\.]{3,20}$" value="<?= isset($old['username']) ? e((string)$old['username']) : '' ?>" class="form-input pr-28 <?= field_error($errors,'username') ? 'has-error' : '' ?>" required>
                        <div id="userState" class="absolute inset-y-0 right-0 flex items-center pr-4 text-sm text-slate-500 pointer-events-none"></div>
                    </div>
                    <?php if ($msg = field_error($errors,'username')): ?><p class="form-error-msg"><?= e($msg) ?></p><?php else: ?><p class="mt-2 text-xs text-slate-500">3-20 caracteres. Solo letras, números, _ y .</p><?php endif; ?>
                </div>

                <div>
                    <label for="wallet_address" class="form-label">Wallet Address</label>
                    <input type="text" id="wallet_address" name="wallet_address" inputmode="text" autocapitalize="off" autocomplete="off" placeholder="0x... o tu dirección de Solana" value="<?= isset($old['wallet_address']) ? e((string)$old['wallet_address']) : '' ?>" class="form-input <?= field_error($errors,'wallet_address') ? 'has-error' : '' ?>" pattern="(^0x[a-fA-F0-9]{40}$)|(^[1-9A-HJ-NP-Za-km-z]{32,44}$)" title="EVM 0x + 40 hex o Base58 32-44 caracteres" required>
                    <?php if ($msg = field_error($errors,'wallet_address')): ?><p class="form-error-msg"><?= e($msg) ?></p><?php endif; ?>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="pin" class="form-label">PIN (6 dígitos)</label>
                        <div class="relative"><input type="password" id="pin" name="pin" inputmode="numeric" autocomplete="new-password" placeholder="••••••" minlength="6" maxlength="6" pattern="\d{6}" class="form-input pr-12 <?= field_error($errors,'pin') ? 'has-error' : '' ?>" required><button type="button" id="togglePin" class="absolute inset-y-0 right-0 flex items-center justify-center h-full w-12 text-slate-400 hover:text-white" tabindex="-1" aria-label="Mostrar PIN"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2 12s3.8-7 10-7 10 7 10 7-3.8 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg></button></div>
                        <?php if ($msg = field_error($errors,'pin')): ?><p class="form-error-msg"><?= e($msg) ?></p><?php endif; ?>
                    </div>
                    <div>
                        <label for="pin_confirmation" class="form-label">Confirmar PIN</label>
                        <div class="relative"><input type="password" id="pin_confirmation" name="pin_confirmation" inputmode="numeric" autocomplete="new-password" placeholder="••••••" minlength="6" maxlength="6" pattern="\d{6}" class="form-input pr-12 <?= field_error($errors,'pin_confirmation') ? 'has-error' : '' ?>" required><button type="button" id="togglePin2" class="absolute inset-y-0 right-0 flex items-center justify-center h-full w-12 text-slate-400 hover:text-white" tabindex="-1" aria-label="Mostrar PIN"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2 12s3.8-7 10-7 10 7 10 7-3.8 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg></button></div>
                        <?php if ($msg = field_error($errors,'pin_confirmation')): ?><p class="form-error-msg"><?= e($msg) ?></p><?php endif; ?>
                    </div>
                </div>

                <div>
                    <label for="email" class="form-label">Email (Opcional)</label>
                    <input type="email" id="email" name="email" autocomplete="email" placeholder="Para recuperación de cuenta" value="<?= isset($old['email']) ? e((string)$old['email']) : '' ?>" class="form-input <?= field_error($errors,'email') ? 'has-error' : '' ?>">
                    <?php if ($msg = field_error($errors,'email')): ?><p class="form-error-msg"><?= e($msg) ?></p><?php endif; ?>
                </div>
            </div>

            <div class="mt-6 pt-6 border-t border-white/10">
                <label class="flex items-start gap-3">
                    <input type="checkbox" name="accept_tos" value="1" class="h-5 w-5 mt-0.5 flex-shrink-0 rounded border-white/20 bg-slate-900 text-secondary focus:ring-secondary/30" required>
                    <span class="text-sm text-slate-400">He leído y acepto los <a class="text-secondary hover:underline" href="<?= e(app_url('/terms')) ?>" target="_blank">Términos de Servicio</a> y la <a class="text-secondary hover:underline" href="<?= e(app_url('/privacy')) ?>" target="_blank">Política de Privacidad</a>.</span>
                </label>
                <?php if ($msg = field_error($errors,'accept_tos')): ?><p class="form-error-msg mt-2"><?= e($msg) ?></p><?php endif; ?>
            </div>

            <div class="mt-8">
                <button type="submit" class="form-button form-button-primary">
                    Crear mi Cuenta
                </button>
            </div>
            <p class="mt-6 text-center text-sm text-slate-400">¿Ya tienes una cuenta? <a class="font-semibold text-secondary hover:underline" href="<?= e(app_url('/login')) ?>">Inicia sesión</a></p>
        </form>
    </div>
</section>

<script>
(function(){
    const $  = (s, r=document) => r.querySelector(s);
    const on = (el, ev, fn) => el && el.addEventListener(ev, fn);

    const u = $('#username');
    const us = $('#userState');
    const pin = $('#pin');
    const pin2 = $('#pin_confirmation');

    // Toggle visibilidad PIN
    on($('#togglePin'), 'click', ()=> pin.setAttribute('type', pin.getAttribute('type')==='password'?'text':'password'));
    on($('#togglePin2'), 'click', ()=> pin2.setAttribute('type', pin2.getAttribute('type')==='password'?'text':'password'));

    // Match en caliente
    function checkMatch(){
        const ok = pin.value && pin.value === pin2.value && /^\d{6}$/.test(pin.value);
        pin2.classList.toggle('border-emerald-500/50', ok); // Esta clase puede que no exista, pero no causa error
        pin2.classList.toggle('border-rose-500/50', pin2.value && !ok);
    }
    on(pin, 'input', checkMatch);
    on(pin2, 'input', checkMatch);

    // Disponibilidad de username
    let t = null;
    on(u, 'input', function(){
        clearTimeout(t);
        us.innerHTML = '<svg class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m8.66-15.66l-.707.707M4.04 19.96l-.707.707M21 12h-1M4 12H3m15.96.04l-.707-.707M4.04 4.04l-.707-.707"/></svg>';
        us.className = 'absolute inset-y-0 right-0 flex items-center pr-4 text-slate-400';
        const val = u.value.trim();
        if (!val) { us.innerHTML = ''; return; }
        t = setTimeout(async ()=>{
            try {
                const res = await (window.apiFetch||fetch)('<?= e(app_url('/api/check_username.php')) ?>?u='+encodeURIComponent(val));
                const data = await res.json();
                if (data && data.available){
                    us.innerHTML = '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>';
                    us.className = 'absolute inset-y-0 right-0 flex items-center pr-4 text-emerald-400';
                } else {
                    us.innerHTML = '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>';
                    us.className = 'absolute inset-y-0 right-0 flex items-center pr-4 text-rose-400';
                }
            } catch(e){ us.innerHTML = '?'; }
        }, 350);
    });

    // Botón conectar wallet (Fase 2) - Lógica original conservada
    on($('#btnConnectWallet'), 'click', ()=>{
        if (window.modal && modal.alert) {
            modal.alert({ title: 'Conectar wallet', text: 'La conexión y firma SIWE se activará en la Fase 2. Por ahora, escribe tu address.', okText: 'Ok' });
        } else if (window.toast) {
            toast('Conectar wallet llegará en Fase 2.', { type: 'info' });
        }
    });
})();
</script>