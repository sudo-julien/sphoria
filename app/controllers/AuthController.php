<?php
declare(strict_types=1);

namespace App\Controllers;

class AuthController
{
    /**
     * GET /login
     * Muestra el formulario de acceso (address + PIN); email opcional para recuperación.
     */
    public function showLogin()
    {
        // Si ya hay sesión, manda al home.
        if (auth_check()) {
            return redirect(self::intendedUrl('/'));
        }

        return view('auth/login', [
            'title' => 'Iniciar sesión',
        ]);
    }

    /**
     * POST /login
     * Autentica con wallet address + PIN. Si el usuario no existe se crea automáticamente.
     * Aplica rate-limit/lockout definido en auth.php. Email (opcional) se guarda si llega.
     */
    public function login()
    {
        csrf_require_post();

        // Normaliza inputs
        $wallet = strtolower(trim($_POST['wallet_address'] ?? $_POST['wallet'] ?? ''));
        $pin    = trim($_POST['pin'] ?? '');
        $email  = trim($_POST['email'] ?? '');

        // Validaciones mínimas (las fuertes/lockout viven en auth_attempt_login)
        $errors = [];
        if ($wallet === '' || strlen($wallet) < 6) {
            $errors[] = 'Ingresa tu dirección de wallet (mín. 6 caracteres).';
        }
        if ($pin === '' || !preg_match('/^\d{4,6}$/', $pin)) {
            $errors[] = 'El PIN debe tener 4–6 dígitos.';
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'El email no es válido.';
        }

        if (!empty($errors)) {
            flash('error', implode(' ', $errors));
            // Guarda campos no sensibles para re-llenado básico del form
            $_SESSION['old'] = ['wallet_address' => $wallet, 'email' => $email];
            return redirect('/login');
        }

        // Intento de login (crea usuario si no existe y verifica PIN si existe)
        // Implementado en /app/core/auth.php según lo acordado.
        $user = auth_attempt_login($wallet, $pin, $email === '' ? null : $email);

        if ($user) {
            // Éxito → limpia old form y manda a intended
            unset($_SESSION['old']);
            flash('success', '¡Bienvenido de vuelta!');
            return redirect(self::intendedUrl('/'));
        }

        // Fallo (PIN inválido o bloqueado por intentos)
        flash('error', 'No pudimos iniciar tu sesión. Verifica tus datos o espera unos minutos si alcanzaste el límite de intentos.');
        $_SESSION['old'] = ['wallet_address' => $wallet, 'email' => $email];
        return redirect('/login');
    }

    /**
     * POST /register
     * Procesa el registro de nuevos usuarios (mismo flujo que login - crea automáticamente)
     */
    public function register()
    {
        // Por ahora, el registro es igual al login
        return $this->login();
    }

    /**
     * POST /login/web3
     * Autenticación con firma de MetaMask (Web3)
     */
    public function loginWeb3()
    {
        csrf_require_post();

        $wallet = strtolower(trim($_POST['wallet'] ?? ''));
        $signature = trim($_POST['signature'] ?? '');
        $message = trim($_POST['message'] ?? '');
        $pin = trim($_POST['pin'] ?? '');

        // Validaciones básicas
        $errors = [];
        if ($wallet === '' || !preg_match('/^0x[a-fA-F0-9]{40}$/', $wallet)) {
            $errors[] = 'Address de wallet inválida.';
        }
        if ($signature === '') {
            $errors[] = 'Firma requerida.';
        }
        if ($pin === '' || !preg_match('/^\d{4,6}$/', $pin)) {
            $errors[] = 'PIN requerido (4-6 dígitos).';
        }

        if (!empty($errors)) {
            return json_response(['success' => false, 'errors' => $errors], 400);
        }

        // TODO: Verificar firma criptográfica aquí
        // Por ahora, simulamos verificación exitosa y usamos el flujo normal
        
        $user = auth_attempt_login($wallet, $pin, null);

        if ($user) {
            return json_response([
                'success' => true,
                'message' => '¡Autenticación exitosa!',
                'redirect' => self::intendedUrl('/')
            ]);
        }

        return json_response([
            'success' => false,
            'message' => 'No se pudo autenticar. Verifica tu PIN.'
        ], 401);
    }

    /**
     * POST /logout
     * Cierra la sesión actual.
     */
    public function logout()
    {
        csrf_require_post();
        if (auth_check()) {
            auth_logout();
        }
        flash('success', 'Sesión cerrada.');
        return redirect('/');
    }

    /**
     * GET /register (opcional)
     * En esta fase, el "registro" es el mismo formulario que login:
     * si no existe el usuario, se crea automáticamente al hacer login.
     * Lo dejamos por compatibilidad de rutas.
     */
    public function showRegister()
    {
        return $this->showLogin();
    }

    /**
     * Utilidad: devuelve la URL "intended" (si la guardó un middleware) o
     * el parámetro 'r' (si viene de un redirect query), validando que sea
     * una ruta interna para evitar open-redirects.
     */
    private static function intendedUrl(string $fallback = '/'): string
    {
        $r = $_SESSION['intended_url'] ?? ($_POST['r'] ?? ($_GET['r'] ?? ''));
        if (!$r) return $fallback;

        // Solo permitimos rutas internas (path absoluto sin esquema/host)
        $parsed = parse_url($r);
        $isInternal =
            isset($parsed['path']) &&
            str_starts_with($parsed['path'], '/') &&
            !isset($parsed['scheme']) &&
            !isset($parsed['host']);

        return $isInternal ? $r : $fallback;
    }

    /**
     * Método para login simulado (compatibilidad con router)
     */
    public function doLogin()
    {
        // Login simulado - crear usuario ficticio
        login_user(1);
        redirect('/posts/create');
    }
}
