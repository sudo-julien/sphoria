<?php
declare(strict_types=1);

/**
 * /cron/cleanup.php — Mantenimiento y limpieza (BD + archivos huérfanos)
 *
 * Tareas (seguras para Fase 1):
 *  1) Podar tablas de logs/temporales según retención.
 *  2) Expurgar promociones expiradas muy antiguas.
 *  3) Refrescar caché de promociones activas (limpieza suave).
 *  4) Borrar archivos huérfanos en /public/uploads (avatars, posts, ads) no referenciados en BD.
 *
 * Cron recomendado: diario a las 03:15 UTC.
 *
 * Dependencias core:
 *   require APP_PATH.'/core/bootstrap.php';
 *   require APP_PATH.'/core/db.php';
 *   require APP_PATH.'/core/helpers.php';
 */

@set_time_limit(1200);
@ini_set('memory_limit', '512M');

require_once __DIR__ . '/../app/core/bootstrap.php';
require_once APP_PATH . '/core/db.php';
require_once APP_PATH . '/core/helpers.php';

$nowUtc = new DateTimeImmutable('now', new DateTimeZone('UTC'));

// --- Configuraciones de retención (con fallbacks) ---
$viewsDays       = (int)config('cleanup.retention.views_days', 60);        // post_views
$auditDays       = (int)config('cleanup.retention.audit_days', 180);       // audit_logs
$reportsDays     = (int)config('cleanup.retention.closed_reports_days', 180);
$promosDays      = (int)config('cleanup.retention.expired_promotions_days', 90);
$protectHoursNew = (int)config('cleanup.protect_new_upload_hours', 24);    // no borrar archivos muy recientes

$cutViews   = $nowUtc->modify('-' . $viewsDays . ' days');
$cutAudit   = $nowUtc->modify('-' . $auditDays . ' days');
$cutReports = $nowUtc->modify('-' . $reportsDays . ' days');
$cutPromos  = $nowUtc->modify('-' . $promosDays . ' days');
$cutUploads = $nowUtc->modify('-' . $protectHoursNew . ' hours');

$publicPath = realpath(__DIR__ . '/../public');
$uploadsDir = $publicPath ? ($publicPath . '/uploads') : null;

if (!$publicPath || !is_dir($publicPath)) {
    echo "[cleanup] ERROR: No se pudo resolver PUBLIC_PATH.\n";
    exit(1);
}

// --- 1) Podar tablas ---
$deletedViews = (int)db_run('DELETE FROM post_views WHERE created_at < ?', [$cutViews->format('Y-m-d H:i:s')])->rowCount();
$deletedAudit = (int)db_run('DELETE FROM audit_logs WHERE created_at < ?', [$cutAudit->format('Y-m-d H:i:s')])->rowCount();
$deletedReports = (int)db_run('DELETE FROM reports WHERE status = "closed" AND created_at < ?', [$cutReports->format('Y-m-d H:i:s')])->rowCount();

// --- 2) Promociones expiradas muy antiguas ---
$deletedPromos = (int)db_run('DELETE FROM promotions WHERE status = "expired" AND ends_at < ?', [$cutPromos->format('Y-m-d H:i:s')])->rowCount();

// --- 3) Limpiar caché de promociones activas muy vieja (se reconstruye en rotate_promotions) ---
@db_run('DELETE FROM promotion_active WHERE updated_at < ?', [$nowUtc->modify('-1 day')->format('Y-m-d H:i:s')]);

// --- 4) Archivos huérfanos en /public/uploads ---
$deletedFiles = 0; $keptFiles = 0; $skippedNew = 0; $errors = 0; $scanned = 0;
$referenced = [];

// Normalizar a ruta absoluta dentro de /public
$toAbs = function(string $p) use ($publicPath): ?string {
    $p = trim($p);
    if ($p === '' || str_starts_with($p, 'http://') || str_starts_with($p, 'https://')) {
        return null; // ignorar URLs absolutas externas
    }
    // quitar prefijo / si existe, y prefijo public/ si fue guardado así
    $p = ltrim($p, '/');
    if (str_starts_with($p, 'public/')) {
        $p = substr($p, 7);
    }
    $abs = $publicPath . '/' . $p;
    $real = realpath($abs);
    return $real ?: $abs; // si no existe, devolvemos camino esperado
};

// 4.a) Avatares de usuarios
foreach (db_run('SELECT avatar FROM users WHERE avatar IS NOT NULL AND avatar <> ""') as $row) {
    $abs = $toAbs((string)$row['avatar']);
    if ($abs) { $referenced[$abs] = true; }
}

// 4.b) Imágenes de posts (images_json)
$stmt = db_run('SELECT images_json FROM posts WHERE images_json IS NOT NULL AND images_json <> ""');
while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $json = (string)$r['images_json'];
    $arr  = json_decode($json, true);
    if (is_array($arr)) {
        foreach ($arr as $path) {
            if (!is_string($path)) continue;
            $abs = $toAbs($path);
            if ($abs) { $referenced[$abs] = true; }
        }
    }
}

// 4.c) Imágenes de anuncios
foreach (db_run('SELECT image FROM ads WHERE image IS NOT NULL AND image <> ""') as $row) {
    $abs = $toAbs((string)$row['image']);
    if ($abs) { $referenced[$abs] = true; }
}

// (Opcional) si más adelante agregas imágenes en communities, inclúyelas aquí.

// Seguridad: sólo operamos dentro de /public/uploads
if ($uploadsDir && is_dir($uploadsDir)) {
    $rii = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($uploadsDir, FilesystemIterator::SKIP_DOTS));
    foreach ($rii as $fileInfo) {
        /** @var SplFileInfo $fileInfo */
        if (!$fileInfo->isFile()) { continue; }
        $scanned++;
        $path = $fileInfo->getPathname();

        // No tocar archivos especiales
        $base = $fileInfo->getBasename();
        if ($base === '.gitignore' || $base === 'index.html') { $keptFiles++; continue; }

        // Proteger archivos muy recientes (podrían no estar todavía referenciados)
        $mtime = $fileInfo->getMTime();
        if ($mtime !== false && $mtime > $cutUploads->getTimestamp()) { $skippedNew++; continue; }

        // Si está referenciado por BD, conservar
        if (isset($referenced[$path])) { $keptFiles++; continue; }

        // Borrar con seguridad (verificar que realmente esté dentro de /uploads)
        if (!str_starts_with($path, $uploadsDir)) { $keptFiles++; continue; }
        try {
            if (@unlink($path)) { $deletedFiles++; } else { $errors++; }
        } catch (Throwable $e) { $errors++; }
    }

    // Eliminar directorios vacíos
    $dirs = [];
    $rii2 = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($uploadsDir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($rii2 as $fi) {
        if ($fi->isDir()) { $dirs[] = $fi->getPathname(); }
    }
    foreach ($dirs as $d) {
        @rmdir($d); // ignorar fallos
    }
}

// Salida resumen
$lines = [
    sprintf('[cleanup] post_views: -%d (< %s)', $deletedViews, $cutViews->format('Y-m-d')),
    sprintf('[cleanup] audit_logs: -%d (< %s)', $deletedAudit, $cutAudit->format('Y-m-d')),
    sprintf('[cleanup] reports CLOSED: -%d (< %s)', $deletedReports, $cutReports->format('Y-m-d')),
    sprintf('[cleanup] promotions expired purged: -%d (< %s)', $deletedPromos, $cutPromos->format('Y-m-d')),
    sprintf('[cleanup] uploads scanned=%d kept=%d deleted=%d skipped_recent=%d errors=%d', $scanned, $keptFiles, $deletedFiles, $skippedNew, $errors),
    sprintf('[cleanup] done at %s UTC', $nowUtc->format('Y-m-d H:i:s')),
];

echo implode("\n", $lines) . "\n";
