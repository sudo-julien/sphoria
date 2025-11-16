<?php
declare(strict_types=1);
/**
 * CoinSphere – /app/core/helpers.php
 *
 * Utilidades genéricas para vistas, URLs, respuestas, validación,
 * fechas, strings, archivos y UX (toasts/flash), pensadas para
 * el mini-MVC descrito en la estructura del proyecto.
 */

// No requerimos bootstrap aquí para evitar bucles de inclusión

if (!function_exists('error_card')) {
function error_card(string $title, string $msg): string {
  return '<div style="display:flex;align-items:center;justify-content:center;height:100vh;background:#0b1220;color:#cfd6e4;">
    <div style="background:#0e1628;border:1px solid #1f2a44;border-radius:12px;padding:28px 36px;max-width:680px;box-shadow:0 10px 30px rgba(0,0,0,.35);">
      <h1 style="margin:0 0 10px;font:600 28px/1.2 system-ui;">Sphoria</h1>
      <div style="opacity:.9">'.$title.'</div>
      <div style="opacity:.7;margin-top:8px">'.$msg.'</div>
      <div style="margin-top:16px"><a href="/" style="display:inline-block;padding:10px 14px;border-radius:8px;background:#16a085;color:#fff;text-decoration:none;">Volver al inicio</a></div>
    </div>
  </div>';
}
}

// =========================
//  STRINGS / ESCAPES / SLUGS
// =========================
if (!function_exists('e')) {
    function e(?string $v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('str_limit')) {
    function str_limit(string $v, int $max = 140, string $end = '…'): string {
        if (mb_strlen($v) <= $max) return $v;
        return rtrim(mb_substr($v, 0, max(0, $max - mb_strlen($end)))) . $end;
    }
}
if (!function_exists('slugify')) {
    function slugify(string $text): string {
        $text = trim(mb_strtolower($text));
        $text = preg_replace('~[\p{Zs}\s]+~u', '-', $text) ?? $text; // espacios -> -
        $text = preg_replace('~[^a-z0-9\-_.]~u', '', $text) ?? $text;  // permitido básico
        $text = preg_replace('~-+~', '-', $text) ?? $text;             // colapsa --
        return trim($text, '-_.');
    }
}
if (!function_exists('random_str')) {
    function random_str(int $len = 32): string { return bin2hex(random_bytes((int) max(4, $len/2))); }
}

// =========================
//  URLS / ASSETS
// =========================
if (!function_exists('url')) {
    function url(string $rel=''): string {
        $base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
        return $base . '/' . ltrim($rel, '/');
    }
}
if (!function_exists('asset')) {
    function asset(string $rel='', bool $cacheBust = true): string {
        $base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
        $url = $base . '/assets/' . ltrim($rel, '/');

        // Cache busting para archivos estáticos
        if ($cacheBust && $rel && defined('BASE_PATH')) {
            $filePath = BASE_PATH . '/public/assets/' . ltrim($rel, '/');
            if (is_file($filePath)) {
                $mtime = filemtime($filePath);
                $url .= '?v=' . $mtime;
            }
        }

        return $url;
    }
}
if (!function_exists('asset_url')) {
    function asset_url(string $path): string {
        return '/assets/' . ltrim($path, '/');
    }
}
// Legacy support
if (!function_exists('app_url')) {
    function app_url(string $path = ''): string { return url($path); }
}
if (!function_exists('upload_url')) {
    function upload_url(string $path): string {
        $base = rtrim((string) config('app.uploads.base_url', '/uploads'), '/');
        return $base . '/' . ltrim($path, '/');
    }
}

// =========================
//  RESPUESTAS HTTP
// =========================
if (!function_exists('json')) {
    function json($data, int $status = 200): void {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}
if (!function_exists('abort')) {
    function abort(int $status = 404, string $message = 'Not found'): void {
        http_response_code($status);
        echo e($message);
        exit;
    }
}

// =========================
//  VISTAS / RENDER
// =========================
if (!function_exists('view_path')) {
    function view_path(string $rel): string { return app_path('views/' . ltrim($rel, '/')); }
}
if (!function_exists('view_exists')) {
    function view_exists(string $rel): bool {
        $viewFile = view_path($rel . '.php');
        return is_file($viewFile);
    }
}
if (!function_exists('view')) {
    /**
     * Renderiza una vista PHP con variables. Si $layout es null, solo incluye la vista.
     * Si la vista no existe, muestra un fallback mínimo (no rompe producción).
     */
    function view(string $relView, array $vars = [], ?string $layout = 'layouts/app.php'): void {
        $rel = ltrim($relView, '/');
        if (!str_ends_with($rel, '.php')) $rel .= '.php';
        $viewFile = view_path($rel);
        if (!is_file($viewFile)) {
            http_response_code(404);
            echo error_card("Vista no encontrada: {$rel}", "Crea el archivo en app/views/{$rel}");
            return;
        }
        extract($vars, EXTR_SKIP);
        if ($layout) { $___viewFile = $viewFile; include view_path($layout); }
        else { include $viewFile; }
    }
}
if (!function_exists('partial')) {
    function partial(string $relView, array $vars=[]): void {
        $rel = ltrim($relView, '/');
        if (!str_ends_with($rel, '.php')) $rel .= '.php';
        $file = view_path($rel);
        if (!is_file($file)) { echo "<!-- partial '{$rel}' no encontrado -->"; return; }
        extract($vars, EXTR_SKIP);
        include $file;
    }
}

// =========================
//  FLASH / TOASTS (session)
// =========================
if (!function_exists('flash')) {
    function flash(string $key, ?string $val = null) {
        if (!isset($_SESSION['_flash'])) $_SESSION['_flash'] = [];
        if ($val === null) { // getter (y consume)
            $v = $_SESSION['_flash'][$key] ?? null;
            unset($_SESSION['_flash'][$key]);
            return $v;
        }
        $_SESSION['_flash'][$key] = $val; // setter
    }
}
if (!function_exists('toast')) {
    // level: success|info|warning|error
    function toast(string $msg, string $level = 'success'): void { flash('toast', json_encode(['msg' => $msg, 'level' => $level])); }
}

// =========================
// =========================
//  PAGINACIÓN
// =========================
if (!function_exists('paginate')) {
    /**
     * Simple paginate function - returns [page, per, offset, limit] for controllers
     * @param int $perPage Items per page
     * @param int|null $page Current page (from $_GET['page'])  
     */
    function paginate(int $perPage = 20, ?int $page = null): array {
        $p = max(1, (int)($page ?? (int)($_GET['page'] ?? 1)));
        $pp = max(1, $perPage);
        $offset = ($p - 1) * $pp;
        return [$p, $pp, $offset, $pp]; // [page, per, offset, limit]
    }
}

// =========================
//  VALIDACIÓN SENCILLA
// =========================
if (!function_exists('validate')) {
    /**
     * @param array $data  Datos de entrada (p.ej. $_POST)
     * @param array $rules Reglas: ['campo' => 'required|min:3|max:10|email']
     * @return array{ok:bool, errors:array}
     */
    function validate(array $data, array $rules): array {
        $errors = [];
        foreach ($rules as $field => $pipe) {
            $val = $data[$field] ?? '';
            $rulesArr = array_filter(explode('|', (string)$pipe));
            foreach ($rulesArr as $rule) {
                [$name, $param] = array_pad(explode(':', $rule, 2), 2, null);
                $name = trim($name);
                switch ($name) {
                    case 'required': if ($val === '' || $val === null) $errors[$field][] = 'requerido'; break;
                    case 'email': if ($val !== '' && !filter_var($val, FILTER_VALIDATE_EMAIL)) $errors[$field][] = 'email inválido'; break;
                    case 'int': if ($val !== '' && filter_var($val, FILTER_VALIDATE_INT) === false) $errors[$field][] = 'entero inválido'; break;
                    case 'numeric': if ($val !== '' && !is_numeric($val)) $errors[$field][] = 'numérico inválido'; break;
                    case 'min': if (mb_strlen((string)$val) < (int)$param) $errors[$field][] = 'mín ' . (int)$param; break;
                    case 'max': if (mb_strlen((string)$val) > (int)$param) $errors[$field][] = 'máx ' . (int)$param; break;
                    case 'regex': if ($val !== '' && !preg_match('#' . $param . '#', (string)$val)) $errors[$field][] = 'formato inválido'; break;
                    case 'in': $allowed = array_map('trim', explode(',', (string)$param)); if (!in_array((string)$val, $allowed, true)) $errors[$field][] = 'valor inválido'; break;
                }
            }
        }
        return ['ok' => empty($errors), 'errors' => $errors];
    }
}

// =========================
//  FECHAS / TIEMPOS
// =========================
if (!function_exists('now_utc')) {
    function now_utc(): DateTimeImmutable { return new DateTimeImmutable('now', new DateTimeZone('UTC')); }
}
if (!function_exists('to_app_tz')) {
    function to_app_tz($dt): DateTimeImmutable {
        if (!$dt instanceof DateTimeInterface) $dt = new DateTimeImmutable((string)$dt);
        $tz = new DateTimeZone((string) config('app.timezone', 'America/Mexico_City'));
        return (new DateTimeImmutable($dt->format('c')))->setTimezone($tz);
    }
}
if (!function_exists('time_ago')) {
    function time_ago($dt): string {
        $d = $dt instanceof DateTimeInterface ? $dt : new DateTimeImmutable((string)$dt);
        $now = new DateTimeImmutable('now');
        $diff = $now->getTimestamp() - $d->getTimestamp();
        if ($diff < 60) return $diff . 's';
        if ($diff < 3600) return floor($diff/60) . 'm';
        if ($diff < 86400) return floor($diff/3600) . 'h';
        return floor($diff/86400) . 'd';
    }
}

// =========================
//  CONTADORES / FORMATO
// =========================
if (!function_exists('num_shorten')) {
    function num_shorten($n): string {
        $n = (float)$n;
        $units = ['', 'K', 'M', 'B', 'T'];
        $i = 0;
        while ($n >= 1000 && $i < count($units)-1) { $n /= 1000; $i++; }
        return rtrim(rtrim(number_format($n, 1, '.', ''), '0'), '.') . $units[$i];
    }
}

// =========================
//  ARCHIVOS / UPLOADS
// =========================
if (!function_exists('ensure_dir')) {
    function ensure_dir(string $dir): void { if (!is_dir($dir)) @mkdir($dir, 0775, true); }
}
if (!function_exists('safe_filename')) {
    function safe_filename(string $name): string {
        $ext = pathinfo($name, PATHINFO_EXTENSION);
        $base = pathinfo($name, PATHINFO_FILENAME);
        $base = slugify($base);
        return $base . '-' . substr(hash('sha256', $name . '|' . microtime(true)), 0, 10) . ($ext ? '.' . strtolower($ext) : '');
    }
}
if (!function_exists('upload_move_validated')) {
    /**
     * Valida y mueve un archivo subido.
     * @param array $file tal cual viene de $_FILES['x']
     * @param string $destDir directorio absoluto destino
     * @param array $allowedMimes lista de MIME permitidos
     * @param int $maxMb límite en MB
     * @return array{ok:bool, path?:string, error?:string, mime?:string, size?:int}
     */
    function upload_move_validated(array $file, string $destDir, array $allowedMimes, int $maxMb = 5): array {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) return ['ok' => false, 'error' => 'error_subida'];
        $size = (int)($file['size'] ?? 0);
        $tmp  = (string)($file['tmp_name'] ?? '');
        $name = (string)($file['name'] ?? 'file');
        if ($size <= 0 || !is_uploaded_file($tmp)) return ['ok' => false, 'error' => 'archivo_inválido'];
        if ($size > $maxMb * 1024 * 1024) return ['ok' => false, 'error' => 'max_' . $maxMb . 'mb'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $tmp) ?: 'application/octet-stream';
        finfo_close($finfo);
        if (!in_array($mime, $allowedMimes, true)) return ['ok' => false, 'error' => 'mime_no_permitido'];
        ensure_dir($destDir);
        $safe = safe_filename($name);
        $dest = rtrim($destDir, '/\\') . DIRECTORY_SEPARATOR . $safe;
        if (!@move_uploaded_file($tmp, $dest)) return ['ok' => false, 'error' => 'no_se_pudo_mover'];
        return ['ok' => true, 'path' => $safe, 'mime' => $mime, 'size' => $size];
    }
}

// =========================
//  HASHTAGS / TEXTO
// =========================
if (!function_exists('extract_hashtags')) {
    function extract_hashtags(string $text): array {
        preg_match_all('/(^|\s)#([\p{L}\p{N}_]{2,32})/u', $text, $m);
        $tags = array_values(array_unique(array_map('mb_strtolower', $m[2] ?? [])));
        return array_slice($tags, 0, 20);
    }
}

// =========================
//  SEGURIDAD / PRIVACIDAD
// =========================
if (!function_exists('ip_hash')) {
    function ip_hash(?string $ip = null): string {
        $ip = $ip ?? ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
        $salt = (string) config('app.csrf.key', 'salt');
        return hash('sha256', $ip . '|' . $salt);
    }
}
if (!function_exists('mask_email')) {
    function mask_email(string $email): string {
        if (!strpos($email, '@')) return $email;
        [$u, $d] = explode('@', $email, 2);
        $u = mb_substr($u, 0, 2) . str_repeat('•', max(0, mb_strlen($u)-2));
        return $u . '@' . $d;
    }
}

// =========================
//  RESPUESTAS JSON / API
// =========================
if (!function_exists('json_response')) {
    function json_response(array $data, int $status = 200): void {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}

// =========================
//  HELPERS SEGUROS PARA AUTH
// =========================
if (!function_exists('safe_current_user')) {
    /**
     * Versión segura de current_user() que siempre retorna un array
     * Previene errores fatales cuando se accede a índices de un valor null
     */
    function safe_current_user(): array {
        return (array)(current_user() ?? []);
    }
}

if (!function_exists('safe_user_id')) {
    /**
     * Obtiene el ID del usuario actual de forma segura
     * Retorna 0 si no hay usuario autenticado
     */
    function safe_user_id(): ?string {
        $user = safe_current_user();
        return $user['id'] ?? null;
    }
}

// =========================
//  REDIRECCIÓN
// =========================
if (!function_exists('redirect')) {
    function redirect(string $to): void {
        header('Location: ' . $to);
        exit;
    }
}

// =========================
//  AUTENTICACIÓN - Se definen en auth.php
// =========================

// =========================
//  BASE DE DATOS
// =========================
if (!function_exists('db_one')) {
    function db_one(string $sql, array $params = []) {
        global $app;
        if (!isset($app['db'])) {
            throw new Exception('Database connection not available');
        }
        
        $stmt = $app['db']->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    }
}

if (!function_exists('db_row')) {
    function db_row(string $sql, array $params = []): ?array {
        global $app;
        if (!isset($app['db'])) {
            throw new Exception('Database connection not available');
        }
        
        $stmt = $app['db']->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: null;
    }
}

if (!function_exists('db_all')) {
    function db_all(string $sql, array $params = []): array {
        global $app;
        if (!isset($app['db'])) {
            throw new Exception('Database connection not available');
        }
        
        $stmt = $app['db']->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

if (!function_exists('db_exec')) {
    function db_exec(string $sql, array $params = []): bool {
        global $app;
        if (!isset($app['db'])) {
            throw new Exception('Database connection not available');
        }
        
        $stmt = $app['db']->prepare($sql);
        return $stmt->execute($params);
    }
}

// =========================
//  FLASH MESSAGES
// =========================
if (!function_exists('get_flash')) {
    function get_flash(string $key): ?string {
        if (!isset($_SESSION['flash'][$key])) {
            return null;
        }

        $message = $_SESSION['flash'][$key];
        unset($_SESSION['flash'][$key]);
        return $message;
    }
}

if (!function_exists('get_all_flash')) {
    function get_all_flash(): array {
        if (!isset($_SESSION['_flash'])) {
            return [];
        }

        $messages = $_SESSION['_flash'];
        $_SESSION['_flash'] = [];
        return $messages;
    }
}

// =========================
//  CSRF PROTECTION - Se definen en auth.php
// =========================

// =========================
//  ABORT FUNCTIONS
// =========================

// =========================

// Fin helpers.php
