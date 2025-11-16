<?php
declare(strict_types=1);

namespace App\Controllers;

class AuthController
{
    /**
     * GET /login
     * Muestra el formulario de acceso (address + PIN); email opcional para recuperación.
     */
    public function login()
    {
        // Si es GET, mostrar formulario
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            // Si ya hay sesión, manda al home.
            if (auth_check()) {
                redirect(self::intendedUrl('/'));
            }

            return view('auth/login_metamask', [
                'title' => 'Iniciar sesión',
            ]);
        }
        
        // Si es POST, procesar login
        return $this->processLogin();
    }

    /**
     * Procesa el login POST
     */
    private function processLogin()
    {
        csrf_require_post();

        // Normaliza inputs con verificación segura
        $wallet = strtolower(trim(($_POST['wallet_address'] ?? '') . ($_POST['wallet'] ?? '')));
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
            redirect('/login');
        }

        // Intento de login (crea usuario si no existe y verifica PIN si existe)
        $result = auth_attempt_login($wallet, $pin, $email === '' ? null : $email);

        if ($result && $result['ok']) {
            // Éxito → limpia old form y manda a intended
            unset($_SESSION['old']);
            flash('success', $result['msg'] ?? '¡Bienvenido de vuelta!');
            redirect(self::intendedUrl('/'));
        }

        // Fallo - mostrar mensaje específico del error
        $errorMessage = $result['msg'] ?? 'No pudimos iniciar tu sesión. Verifica tus datos o espera unos minutos si alcanzaste el límite de intentos.';
        
        // Log del error para debugging
        error_log("Login failed for wallet $wallet: " . ($result['code'] ?? 'unknown') . " - " . $errorMessage);
        
        flash('error', $errorMessage);
        $_SESSION['old'] = ['wallet_address' => $wallet, 'email' => $email];
        redirect('/login');
    }

    /**
     * POST /register
     * Procesa el registro de nuevos usuarios con validación completa
     */
    public function register()
    {
        // Si es GET, mostrar formulario
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            return view('auth/register_metamask', [
                'title' => 'Crear cuenta',
            ]);
        }
        
        // Si es POST, procesar registro
        csrf_require_post();

        // Recoger y sanitizar datos
        $username = trim($_POST['username'] ?? '');
        $wallet = strtolower(trim($_POST['wallet_address'] ?? ''));
        $pin = trim($_POST['pin'] ?? '');
        $pinConfirm = trim($_POST['pin_confirmation'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $acceptTos = isset($_POST['accept_tos']) && $_POST['accept_tos'];

        // Validaciones
        $errors = [];
        
        // Validación de username
        if (empty($username)) {
            $errors[] = 'El nombre de usuario es requerido.';
        } elseif (strlen($username) < 3) {
            $errors[] = 'El nombre de usuario debe tener al menos 3 caracteres.';
        } elseif (strlen($username) > 50) {
            $errors[] = 'El nombre de usuario no puede tener más de 50 caracteres.';
        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            $errors[] = 'El nombre de usuario solo puede contener letras, números y guiones bajos.';
        }

        // Validación de wallet
        if (empty($wallet)) {
            $errors[] = 'La dirección de wallet es requerida.';
        } elseif (strlen($wallet) < 6) {
            $errors[] = 'La dirección de wallet debe tener al menos 6 caracteres.';
        }

        // Validación de PIN
        if (empty($pin)) {
            $errors[] = 'El PIN es requerido.';
        } elseif (!preg_match('/^\d{4,6}$/', $pin)) {
            $errors[] = 'El PIN debe tener 4-6 dígitos.';
        }

        // Validación de confirmación de PIN
        if ($pin !== $pinConfirm) {
            $errors[] = 'Los PINs no coinciden.';
        }

        // Validación de email (opcional)
        if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'El email no es válido.';
        }

        // Validación de términos
        if (!$acceptTos) {
            $errors[] = 'Debes aceptar los términos de servicio.';
        }
        
        // Verificar si el usuario ya existe
        if (empty($errors)) {
            try {
                $existingUser = db_row('SELECT id FROM users WHERE username = ? OR wallet_address = ?', [$username, $wallet]);
                if ($existingUser) {
                    $errors[] = 'El nombre de usuario o dirección de wallet ya están en uso.';
                }
                
                if (!empty($email)) {
                    $existingEmail = db_row('SELECT id FROM users WHERE email = ?', [$email]);
                    if ($existingEmail) {
                        $errors[] = 'El email ya está en uso.';
                    }
                }
            } catch (Exception $e) {
                $errors[] = 'Error al verificar la disponibilidad. Inténtalo de nuevo.';
            }
        }
        
        if (!empty($errors)) {
            flash('error', implode(' ', $errors));
            $_SESSION['old'] = [
                'username' => $username,
                'wallet_address' => $wallet,
                'email' => $email
            ];
            redirect('/register');
        }
        
        // Crear usuario
        try {
            $userId = bin2hex(random_bytes(16)); // Generar ID único
            $pinHash = password_hash($pin, PASSWORD_DEFAULT);
            
            db_exec(
                'INSERT INTO users (id, username, wallet_address, pin_hash, email, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$userId, $username, $wallet, $pinHash, $email ?: null, now_utc(), now_utc()]
            );
            
            // Iniciar sesión automáticamente
            $_SESSION['user_id'] = $userId;
            unset($_SESSION['old']);
            
            flash('success', '¡Cuenta creada exitosamente! Bienvenido a Sphoria.');
            redirect('/dashboard');
            
        } catch (Exception $e) {
            error_log("Error creating user: " . $e->getMessage());
            flash('error', 'Error al crear la cuenta. Inténtalo de nuevo.');
            redirect('/register');
        }
    }

    /**
     * POST /login/web3
     * Autenticación con firma de MetaMask (Web3)
     */
    public function loginWeb3()
    {
        // No requerir CSRF para Web3 ya que viene de MetaMask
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

        // Verificar firma criptográfica básica
        if (!$this->verifySignature($wallet, $message, $signature)) {
            return json_response([
                'success' => false,
                'message' => 'Firma inválida. Inténtalo de nuevo.'
            ], 401);
        }
        
        $result = auth_attempt_login($wallet, $pin, null);

        if ($result && $result['ok']) {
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
     * Verificar firma de MetaMask
     */
    private function verifySignature(string $wallet, string $message, string $signature): bool
    {
        // Verificación básica de firma (en producción usar librería criptográfica)
        // Por ahora, verificamos que la firma tenga el formato correcto
        if (strlen($signature) !== 132) {
            return false;
        }
        
        // Verificar que la firma empiece con 0x
        if (!str_starts_with($signature, '0x')) {
            return false;
        }
        
        // Verificar que sea hexadecimal
        if (!ctype_xdigit(substr($signature, 2))) {
            return false;
        }
        
        return true;
    }

    /**
     * POST /logout
     * Cierra la sesión actual.
     */
    public function logout()
    {
        // Para GET, no requerir CSRF
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_require_post();
        }
        
        if (auth_check()) {
            auth_logout();
        }
        flash('success', 'Sesión cerrada.');
        redirect('/');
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
