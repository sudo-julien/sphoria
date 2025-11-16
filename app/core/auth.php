<?php
declare(strict_types=1);
/**
 * CoinSphere – /app/core/auth.php
 *
 * Middleware y helpers de autenticación:
 * - Login con wallet_address (texto) + PIN (hash)
 * - Creación de usuario nuevo si no existe (email opcional)
 * - Rate limit + lockout por dirección e IP
 * - Helpers: current_user(), auth_require(), require_admin(), etc.
 */

require_once __DIR__ . '/bootstrap.php';

// =========================
//  NORMALIZACIÓN Y VALIDACIONES
// =========================
if (!function_exists('normalize_wallet')) {
    function normalize_wallet(string $addr): string {
        $addr = trim($addr);
        // Acepta EVM 0x..., Solana base58, o cualquier id alfanum (con _ - . : )
        // Para indexar de forma consistente usamos lowercase (no afecta checksums)
        return strtolower($addr);
    }
}
if (!function_exists('valid_wallet')) {
    function valid_wallet(string $addr): bool {
        $addr = trim($addr);
        // Reglas flexibles: 4-128 chars, visible, sin espacios internos
        if ($addr === '' || strlen($addr) < 4 || strlen($addr) > 128) return false;
        if (preg_match('/\s/', $addr)) return false;
        return true;
    }
}

// =========================
//  HASHING DE PIN
// =========================
if (!function_exists('hash_pin')) {
    function hash_pin(string $pin): string {
        $algo = config('app.security.password_algo', 'argon2id');
        if ($algo === 'argon2id' && defined('PASSWORD_ARGON2ID')) {
            return password_hash($pin, PASSWORD_ARGON2ID, [
                'memory_cost' => (int)config('app.security.argon2.memory_cost', 1 << 17),
                'time_cost'   => (int)config('app.security.argon2.time_cost', 4),
                'threads'     => (int)config('app.security.argon2.threads', 2),
            ]);
        }
        // Fallback a bcrypt
        $cost = (int) config('app.security.bcrypt_cost', 12);
        return password_hash($pin, PASSWORD_BCRYPT, ['cost' => max(10, $cost)]);
    }
}

// =========================
//  RATE LIMIT / LOCKOUT (archivo en storage)
// =========================
if (!function_exists('login_bucket_key')) {
    function login_bucket_key(string $wallet, string $ip): string {
        $h = hash('sha256', $wallet . '|' . $ip);
        return storage_path('auth/atk-' . $h . '.json');
    }
}
if (!function_exists('login_bucket_read')) {
    function login_bucket_read(string $wallet, string $ip): array {
        $f = login_bucket_key($wallet, $ip);
        if (!is_file($f)) return ['attempts' => 0, 'locked_until' => 0];
        $raw = @file_get_contents($f);
        $data = json_decode((string)$raw, true) ?: ['attempts' => 0, 'locked_until' => 0];
        return ['attempts' => (int)($data['attempts'] ?? 0), 'locked_until' => (int)($data['locked_until'] ?? 0)];
    }
}
if (!function_exists('login_bucket_write')) {
    function login_bucket_write(string $wallet, string $ip, array $data): void {
        $dir = storage_path('auth');
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        $f = login_bucket_key($wallet, $ip);
        @file_put_contents($f, json_encode($data, JSON_UNESCAPED_SLASHES));
    }
}
if (!function_exists('login_is_locked')) {
    function login_is_locked(string $wallet, string $ip): bool {
        $b = login_bucket_read($wallet, $ip);
        return time() < (int)$b['locked_until'];
    }
}
if (!function_exists('login_register_fail')) {
    function login_register_fail(string $wallet, string $ip): array {
        $b = login_bucket_read($wallet, $ip);
        $b['attempts'] = (int)$b['attempts'] + 1;
        $max = (int) config('app.security.login.max_attempts', 5);
        if ($b['attempts'] >= $max) {
            $minutes = (int) config('app.security.login.lockout_minutes', 15);
            $b['locked_until'] = time() + ($minutes * 60);
            $b['attempts'] = 0; // reinicia post-lock
        }
        login_bucket_write($wallet, $ip, $b);
        return $b;
    }
}
if (!function_exists('login_reset_bucket')) {
    function login_reset_bucket(string $wallet, string $ip): void {
        login_bucket_write($wallet, $ip, ['attempts' => 0, 'locked_until' => 0]);
    }
}

// =========================
//  SESIÓN / USUARIO ACTUAL
// =========================
if (!function_exists('auth_check')) {
    function auth_check(): bool {
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    }
}

if (!function_exists('auth_user_id')) {
    function auth_user_id(): ?string {
        return auth_check() ? $_SESSION['user_id'] : null;
    }
}
if (!function_exists('current_user')) {
    function current_user(): ?array {
        static $cache = null; // cache por request
        if ($cache !== null) return $cache;
        $uid = auth_user_id();
        if (!$uid) return null;
        $pdo = $GLOBALS['app']['db'];
        if (!$pdo) return null;
        $stmt = $pdo->prepare('SELECT id, username, wallet_address, email, membership, verified, status, created_at, updated_at FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$uid]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        $cache = $row ?: null;
        return $cache;
    }
}
if (!function_exists('auth_refresh_user_cache')) {
    function auth_refresh_user_cache(): void { $ref = current_user(); /* recalienta cache */ }
}

// =========================
//  LOGIN / LOGOUT
// =========================
if (!function_exists('auth_attempt_login')) {
    /**
     * Intenta login; crea usuario si no existe.
     * @return array{ok:bool, code:string, msg:string}
     */
    function auth_attempt_login(string $walletAddress, string $pin, ?string $email = null): array {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $wallet = normalize_wallet($walletAddress);

        if (!valid_wallet($wallet)) {
            return ['ok' => false, 'code' => 'invalid_wallet', 'msg' => 'Dirección de wallet inválida.'];
        }
        if (!preg_match('/^\d{4,10}$/', $pin)) { // PIN 4-10 dígitos
            return ['ok' => false, 'code' => 'invalid_pin', 'msg' => 'PIN inválido.'];
        }
        if (login_is_locked($wallet, $ip)) {
            return ['ok' => false, 'code' => 'locked', 'msg' => 'Demasiados intentos. Intenta más tarde.'];
        }

        $pdo = $GLOBALS['app']['db'];
        if (!$pdo) {
            return ['ok' => false, 'code' => 'db_down', 'msg' => 'Servicio no disponible (DB).'];
        }

        // Busca usuario por wallet
        $stmt = $pdo->prepare('SELECT id, pin_hash FROM users WHERE wallet_address = ? LIMIT 1');
        $stmt->execute([$wallet]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            // Verifica PIN
            $ok = password_verify($pin, (string)$user['pin_hash']);
            if (!$ok) {
                login_register_fail($wallet, $ip);
                return ['ok' => false, 'code' => 'bad_credentials', 'msg' => 'Credenciales incorrectas.'];
            }
            // Éxito: resetea contador, actualiza sesión
            login_reset_bucket($wallet, $ip);
            try { session_regenerate_id(true); } catch (Throwable $e) {}
            $_SESSION['user_id'] = $user['id'];
            // Opcional: rehash si cambió el costo/algoritmo
            $needRehash = password_needs_rehash((string)$user['pin_hash'], defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT);
            if ($needRehash) {
                $new = hash_pin($pin);
                $up = $pdo->prepare('UPDATE users SET pin_hash = ?, updated_at = NOW() WHERE id = ?');
                $up->execute([$new, $user['id']]);
            }
            return ['ok' => true, 'code' => 'ok', 'msg' => 'Login exitoso.'];
        }

        // Si no existe, crea usuario (registro rápido)
        $username = generate_username($wallet);
        $pinHash = hash_pin($pin);
        $userId = bin2hex(random_bytes(16)); // Generar ID único como string
        $stmt = $pdo->prepare('INSERT INTO users (id, username, wallet_address, pin_hash, email, membership, verified, created_at, updated_at) VALUES (?, ?, ?, ?, ?, "free", 0, NOW(), NOW())');
        try {
            $stmt->execute([$userId, $username, $wallet, $pinHash, $email]);
            try { session_regenerate_id(true); } catch (Throwable $e) {}
            $_SESSION['user_id'] = $userId;
            login_reset_bucket($wallet, $ip);
            return ['ok' => true, 'code' => 'registered', 'msg' => 'Cuenta creada y sesión iniciada.'];
        } catch (Throwable $e) {
            // Puede fallar si wallet existe por conflicto race; intenta buscar de nuevo
            $stmt2 = $pdo->prepare('SELECT id, pin_hash FROM users WHERE wallet_address = ? LIMIT 1');
            $stmt2->execute([$wallet]);
            $user2 = $stmt2->fetch(PDO::FETCH_ASSOC);
            if ($user2 && password_verify($pin, (string)$user2['pin_hash'])) {
                $_SESSION['user_id'] = $user2['id'];
                login_reset_bucket($wallet, $ip);
                return ['ok' => true, 'code' => 'ok', 'msg' => 'Login exitoso.'];
            }
            login_register_fail($wallet, $ip);
            return ['ok' => false, 'code' => 'register_failed', 'msg' => 'No fue posible crear la cuenta.'];
        }
    }
}

if (!function_exists('generate_username')) {
    function generate_username(string $wallet): string {
        $suffix = substr(hash('sha256', $wallet . '|' . microtime(true)), 0, 8);
        return 'user_' . $suffix;
    }
}

if (!function_exists('auth_logout')) {
    function auth_logout(): void {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
    }
}

// =========================
//  MIDDLEWARE / GUARDAS
// =========================
if (!function_exists('auth_require')) {
    function auth_require(): void {
        if (!auth_check()) {
            $target = '/login?redirect=' . rawurlencode($_SERVER['REQUEST_URI'] ?? '/');
            redirect($target);
        }
    }
}
if (!function_exists('require_admin')) {
    function require_admin(): void {
        auth_require();
        $u = current_user();
        if (!$u || ($u['membership'] ?? 'free') !== 'platinum') {
            http_response_code(403);
            exit('Acceso denegado.');
        }
    }
}
if (!function_exists('require_creator_or_admin')) {
    function require_creator_or_admin(): void {
        auth_require();
        $u = current_user();
        $isCreator = (bool)($u['creator'] ?? false);
        $isAdmin = (($u['membership'] ?? 'free') === 'platinum');
        if (!($isCreator || $isAdmin)) {
            http_response_code(403);
            exit('Requiere Creator o Admin.');
        }
    }
}

// =========================
//  HELPERS DE FORM / CSRF
// =========================
// csrf_token: REMOVIDO - Usar implementación de helpers.php
if (!function_exists('csrf_verify')) {
    function csrf_verify(?string $token): bool {
        if (!$token) return false;
        $v = (string)($token ?? '');
        $cur = (string)($_SESSION['_csrf'] ?? '');
        return $cur !== '' && hash_equals($cur, $v);
    }
}
if (!function_exists('csrf_token')) {
    function csrf_token(): string {
        if (!isset($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string {
        $t = htmlspecialchars((string)csrf_token(), ENT_QUOTES, 'UTF-8');
        return '<input type="hidden" name="_csrf" value="' . $t . '">';
    }
}
if (!function_exists('csrf_require_post')) {
    function csrf_require_post(): void {
        // Requiere método POST y acepta token por cuerpo (_csrf) o encabezado (X-CSRF-Token | X-CSRF)
        if (!is_post()) {
            http_response_code(405);
            header('Allow: POST');
            exit('Method Not Allowed');
        }
        $token = $_POST['_csrf']
            ?? $_SERVER['HTTP_X_CSRF_TOKEN']
            ?? $_SERVER['HTTP_X_CSRF']
            ?? null;
        if (!csrf_verify($token)) {
            http_response_code(419); // autenticación expirada / CSRF inválido
            exit('Sesión expirada o CSRF inválido.');
        }
    }
}

// =========================
//  SHORTCUTS PARA VISTAS
// =========================
if (!function_exists('auth_user_role')) {
    function auth_user_role(): string {
        $user = current_user();
        // TEMPORAL: mapear membership a roles
        $membership = $user['membership'] ?? 'free';
        return $membership === 'platinum' ? 'admin' : 'user';
    }
}
if (!function_exists('auth_is_admin')) {
    function auth_is_admin(): bool {
        $user = current_user();
        return ($user['membership'] ?? 'free') === 'platinum';
    }
}
if (!function_exists('auth_is_creator')) {
    function auth_is_creator(): bool { 
        $user = current_user();
        return (bool) ($user['creator'] ?? false); 
    }
}

// =========================
//  HELPERS ADICIONALES PARA ROUTER
// =========================
if (!function_exists('login_user')) {
    function login_user(string $id): void { $_SESSION['user_id']=$id; }
}
if (!function_exists('logout_user')) {
    function logout_user(): void { unset($_SESSION['user_id']); }
}
if (!function_exists('redirect')) {
    function redirect(string $to): void { header('Location: '.url($to)); exit; }
}

// =========================
//  LOGIN HANDLERS (opcionales de referencia)
// =========================
// Puedes incluir estas rutas en tu router simple:
// POST /login -> usa auth_attempt_login($_POST['wallet_address'], $_POST['pin'], $_POST['email'] ?? null)
// GET /logout -> auth_logout(); redirect('/');
