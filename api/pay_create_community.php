<?php
declare(strict_types=1);

/**
 * /api/pay_create_community.php — Mock de pago para CREAR una comunidad
 *
 * Requisitos previos (del core):
 * - require APP_PATH.'/core/bootstrap.php';
 * - require APP_PATH.'/core/auth.php';
 * - require APP_PATH.'/core/helpers.php';
 * - require APP_PATH.'/core/db.php';
 *
 * Asume helpers:
 * - auth_require(), current_user(), csrf_require_post(), toast($type,$msg)
 * - config($key, $default = null)
 * - db_row(), db_one(), db_run(), db_tx(callable)
 *
 * Tablas usadas:
 * - communities (id, owner_id, title_es, title_en, desc_es, desc_en, category, slug, is_promoted, promoted_until, created_at)
 * - community_admins (community_id, user_id, role ENUM('owner','moderator'))
 * - audit_logs (opcional)
 *
 * Comportamiento:
 * - Solo acepta POST (con CSRF) y usuario autenticado.
 * - Valida título/categoría, genera slug ÚNICO.
 * - Inserta la comunidad (dueño = usuario actual) y lo agrega como 'owner' en community_admins.
 * - Muestra toast de éxito con costo simulado y redirige a /c/{slug}.
 */

// Método permitido
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo 'Method Not Allowed';
    exit;
}

require_once __DIR__ . '/../app/core/bootstrap.php';
require_once APP_PATH . '/core/auth.php';
require_once APP_PATH . '/core/helpers.php';
require_once APP_PATH . '/core/db.php';

auth_require();
csrf_require_post();

$user = current_user();

// -------- Entradas --------
$title = trim((string)($_POST['title'] ?? ''));
$description = trim((string)($_POST['description'] ?? ''));
$category = strtoupper(trim((string)($_POST['category'] ?? 'OTRO')));

$allowedCats = ['ETH','SOL','MATIC','XRP','DOT','BTC','OTRO'];
if (!in_array($category, $allowedCats, true)) {
    $category = 'OTRO';
}

// Validaciones simples
if (mb_strlen($title) < 3 || mb_strlen($title) > 80) {
    toast('error', 'El título debe tener entre 3 y 80 caracteres.');
    header('Location: /communities/create');
    exit;
}
if ($description !== '' && mb_strlen($description) > 1000) {
    toast('error', 'La descripción no puede exceder 1000 caracteres.');
    header('Location: /communities/create');
    exit;
}

// -------- Slug único --------
if (!function_exists('slugify')) {
    function slugify(string $text): string {
        $text = preg_replace('~[\x{00C0}-\x{017F}]~u', '', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text));
        $text = preg_replace('~[^\pL\d]+~u', '-', $text);
        $text = trim($text, '-');
        $text = strtolower($text);
        $text = preg_replace('~[^-a-z0-9]+~', '', $text);
        return $text !== '' ? $text : 'comunidad';
    }
}

$baseSlug = slugify($title);
$slug = $baseSlug;
$counter = 1;
while (db_one('SELECT 1 FROM communities WHERE slug = ? LIMIT 1', [$slug])) {
    $counter++;
    $slug = $baseSlug . '-' . $counter;
}

$nowUtc = new DateTimeImmutable('now', new DateTimeZone('UTC'));

// Coste simulado (solo para UI)
$currency = (string)config('plans.SIM_CURRENCY', 'KOS');
$createPrice = (float)config('plans.community.create_price', 25.00);

try {
    db_tx(function () use ($user, $title, $description, $category, $slug, $nowUtc) {
        // Insertar comunidad
        db_run('INSERT INTO communities (owner_id, title_es, title_en, desc_es, desc_en, category, slug, is_promoted, promoted_until, created_at) VALUES (?,?,?,?,?,?,?,?,?,?)', [
            (int)$user['id'],
            $title,
            $title,           // duplicamos a EN por ahora
            $description,
            $description,     // duplicamos a EN por ahora
            $category,
            $slug,
            0,
            null,
            $nowUtc->format('Y-m-d H:i:s'),
        ]);

        // Obtener id por slug (compatible con distintos drivers)
        $communityId = (int)db_one('SELECT id FROM communities WHERE slug = ? LIMIT 1', [$slug]);

        // Asignar owner en tabla de admins locales
        db_run('INSERT INTO community_admins (community_id, user_id, role) VALUES (?,?,?)', [
            $communityId,
            (int)$user['id'],
            'owner',
        ]);

        // Auditoría opcional
        @db_run('INSERT INTO audit_logs (action, actor_id, payload_json, created_at) VALUES (?,?,?,?)', [
            'create_community',
            (int)$user['id'],
            json_encode([
                'community_id' => $communityId,
                'slug' => $slug,
                'category' => $category,
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            $nowUtc->format('Y-m-d H:i:s'),
        ]);
    });
} catch (Throwable $e) {
    error_log('[pay_create_community] ' . $e->getMessage());
    toast('error', 'No se pudo crear la comunidad. Inténtalo de nuevo.');
    header('Location: /communities/create');
    exit;
}

// Redirección y toast
$priceFmt = number_format($createPrice, 2);
toast('success', '¡Comunidad creada! (cargo simulado ' . $priceFmt . ' ' . $currency . ').');
header('Location: /c/' . $slug);
exit;
