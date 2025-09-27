<?php
declare(strict_types=1);
/**
 * CoinSphere – /app/core/db.php
 *
 * Conector PDO para MySQL con:
 * - DSN a partir de /app/config/env.php (se carga en bootstrap)
 * - Opciones seguras (ERRMODE_EXCEPTION, utf8mb4, sin emulación)
 * - Reintentos en desconexión/timeout
 * - Helpers de consulta y transacciones con retry en deadlocks
 */

// Nota: Este archivo es incluido por bootstrap.php DESPUÉS de cargar config().

/** Construye DSN MySQL */
if (!function_exists('db_make_dsn')) {
function db_make_dsn(array $cfg): string {
    $host = (string)($cfg['host'] ?? '127.0.0.1');
    $port = (int)($cfg['port'] ?? 3306);
    $dbname = (string)($cfg['database'] ?? '');
    $charset = (string)($cfg['charset'] ?? 'utf8mb4');
    return "mysql:host={$host};port={$port};dbname={$dbname};charset={$charset}";
}
}

/** Devuelve opciones PDO combinando defaults con config */
if (!function_exists('db_pdo_options')) {
function db_pdo_options(array $cfg): array {
    $defaults = [
        \PDO::ATTR_ERRMODE            => \PDO::ERRMODE_EXCEPTION,
        \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
        \PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $opts = (array)($cfg['options'] ?? []);
    // Permite desactivar persistente por defecto
    if (isset($cfg['persistent'])) {
        $defaults[PDO::ATTR_PERSISTENT] = (bool)$cfg['persistent'];
    }
    // Merge conservando claves numéricas de PDO attrs
    foreach ($opts as $k => $v) { $defaults[$k] = $v; }
    // SSL opcional
    if (!empty($cfg['ssl']) && is_array($cfg['ssl'])) {
        $ssl = $cfg['ssl'];
        if (!empty($ssl['ca']))   { $defaults[\PDO::MYSQL_ATTR_SSL_CA]   = $ssl['ca']; }
        if (!empty($ssl['cert'])) { $defaults[\PDO::MYSQL_ATTR_SSL_CERT] = $ssl['cert']; }
        if (!empty($ssl['key']))  { $defaults[\PDO::MYSQL_ATTR_SSL_KEY]  = $ssl['key']; }
        if (array_key_exists('verify', $ssl)) { $defaults[\PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = (bool)$ssl['verify']; }
    }
    return $defaults;
}
}

/** Conecta y devuelve un PDO listo para usar. */
if (!function_exists('db_connect')) {
function db_connect(array $dbConfig): \PDO {
    $dsn  = db_make_dsn($dbConfig);
    $user = (string)($dbConfig['username'] ?? '');
    $pass = (string)($dbConfig['password'] ?? '');
    $opts = db_pdo_options($dbConfig);

    $pdo = new \PDO($dsn, $user, $pass, $opts);

    // Inicialización de sesión MySQL
    $collation = (string)($dbConfig['collation'] ?? 'utf8mb4_unicode_ci');
    $sqlMode   = "STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION";
    if (($dbConfig['strict'] ?? false) === false) {
        $sqlMode = "ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION";
    }

    $pdo->exec("SET NAMES utf8mb4 COLLATE {$collation}");
    $pdo->exec("SET sql_mode = '{$sqlMode}'");
    $pdo->exec("SET time_zone = '+00:00'"); // UTC

    return $pdo;
}
}

// =========================
//  SINGLETON Y CONEXIÓN GLOBAL
// =========================

/** PDO singleton */
$GLOBALS['__db_pdo'] = null;

/** Conexión principal */
if (!function_exists('db')) {
function db(): \PDO {
    if ($GLOBALS['__db_pdo'] === null) {
        $cfg = config('database');
        $GLOBALS['__db_pdo'] = db_connect($cfg);
    }
    return $GLOBALS['__db_pdo'];
}
}

/** Cierra conexión */
if (!function_exists('db_close')) {
function db_close(): void {
    $GLOBALS['__db_pdo'] = null;
}
}

/** Reconecta */
if (!function_exists('db_reconnect')) {
function db_reconnect(): \PDO {
    db_close();
    return db();
}
}

// =========================
//  DETECCIÓN DE ERRORES
// =========================

/** ¿Es un error de desconexión? */
if (!function_exists('db_is_disconnect')) {
function db_is_disconnect(\PDOException $e): bool {
    $code = (int) $e->getCode();
    $msg  = strtolower((string) $e->getMessage());

    // Códigos típicos de desconexión MySQL
    if (in_array($code, [2006, 2013], true)) return true;

    // Mensajes típicos
    $disconnectTerms = ['gone away', 'lost connection', 'connection was killed', 'timeout'];
    foreach ($disconnectTerms as $term) {
        if (str_contains($msg, $term)) return true;
    }
    return false;
}
}

/** ¿Es un deadlock? */
if (!function_exists('db_is_deadlock')) {
function db_is_deadlock(\PDOException $e): bool {
    $code = (int) $e->getCode();
    $msg  = strtolower((string) $e->getMessage());

    // 1213 = Deadlock, 1205 = Lock wait timeout
    if (in_array($code, [1213, 1205], true)) return true;
    return str_contains($msg, 'deadlock') || str_contains($msg, 'lock wait timeout');
}
}

// =========================
//  CONSULTAS CON RETRY
// =========================

/** Ejecuta con retry en desconexión */
if (!function_exists('db_run')) {
function db_run(string $sql, array $params = [], int $retries = 1): \PDOStatement {
    $attempts = 0;
    while (true) {
        try {
            $stmt = db()->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (\PDOException $e) {
            $attempts++;

            if (db_is_disconnect($e) && $attempts <= $retries) {
                db_reconnect();
                continue;
            }

            throw $e; // Re-lanza si no es desconexión o se agotaron retries
        }
    }
}
}

/** Ejecuta y devuelve rows affected */
if (!function_exists('db_exec')) {
function db_exec(string $sql, array $params = [], int $retries = 1): int {
    return db_run($sql, $params, $retries)->rowCount();
}
}

/** Una fila o null */
if (!function_exists('db_row')) {
function db_row(string $sql, array $params = [], int $retries = 1): ?array {
    $row = db_run($sql, $params, $retries)->fetch();
    return $row ?: null;
}
}

/** Todas las filas */
if (!function_exists('db_all')) {
function db_all(string $sql, array $params = [], int $retries = 1): array {
    return db_run($sql, $params, $retries)->fetchAll();
}
}

/** Un valor escalar */
if (!function_exists('db_one')) {
function db_one(string $sql, array $params = [], int $retries = 1) {
    $value = db_run($sql, $params, $retries)->fetchColumn();
    return $value === false ? null : $value;
}
}

/** Una columna completa */
if (!function_exists('db_col')) {
function db_col(string $sql, array $params = [], int $retries = 1): array {
    $stmt = db_run($sql, $params, $retries);
    $col = [];
    while (($value = $stmt->fetchColumn()) !== false) {
        $col[] = $value;
    }
    return $col;
}
}

// =========================
//  TRANSACCIONES
// =========================

/** Transacción con retry en deadlock */
if (!function_exists('db_tx')) {
function db_tx(callable $fn, int $retries = 2) {
    $attempts = 0;
    while (true) {
        try {
            db()->beginTransaction();
            $result = $fn();
            db()->commit();
            return $result;
        } catch (\PDOException $e) {
            db()->rollBack();
            $attempts++;

            if (db_is_deadlock($e) && $attempts <= $retries) {
                // Esperar un poco antes de reintentar deadlock
                usleep(random_int(10000, 50000)); // 10-50ms
                continue;
            } elseif (db_is_disconnect($e) && $attempts <= $retries) {
                db_reconnect();
                continue;
            }

            throw $e;
        } catch (\Throwable $e) {
            db()->rollBack();
            throw $e;
        }
    }
}
}

// =========================
//  HELPERS DE SQL
// =========================

/** Escapa identificadores */
if (!function_exists('db_ident')) {
function db_ident(string $name): string {
    return '`' . str_replace('`', '``', $name) . '`';
}
}

/** Genera placeholders para IN () */
if (!function_exists('db_in')) {
function db_in(string $column, array $values): array {
    if (empty($values)) {
        return ["1 = 0", []]; // Nunca coincide
    }
    $placeholders = str_repeat('?,', count($values) - 1) . '?';
    return ["{$column} IN ({$placeholders})", $values];
}
}