<?php
declare(strict_types=1);

/**
 * /cron/recalc_trending.php — Recalcular "trending score" de posts.
 *
 * Idea base (Fase 1):
 *   score = v24 * Wv1 + v48 * Wv2 + (likes24 - dislikes24) * Wr1 + (likes48 - dislikes48) * Wr2
 *   (v24 = vistas únicas últimas 24h; v48 = vistas únicas entre 24–48h)
 *   (likes/dislikes en las mismas ventanas de tiempo)
 *
 * Salida: upsert en tabla cache `post_trending` (post_id PK) para que Home consuma el ranking.
 *
 * Cron: cada 15 minutos (Hostinger > Tareas Cron).
 *
 * Dependencias:
 *   - require APP_PATH.'/core/bootstrap.php';
 *   - require APP_PATH.'/core/db.php';
 *   - require APP_PATH.'/core/helpers.php';
 *
 * Tablas requeridas:
 *   - posts (id, status, created_at, promoted_until, ...)
 *   - post_views (post_id, user_id NULL, ip_hash, created_at)
 *   - post_reactions (post_id, user_id, type ENUM('like','dislike'), created_at)
 *   - post_trending (post_id PK, score DOUBLE, v24 INT, v48 INT, r24 INT, r48 INT, updated_at DATETIME)
 */

// Permitir ejecución desde CLI o web con token opcional.
@set_time_limit(300);
@ini_set('memory_limit', '512M');

require_once __DIR__ . '/../app/core/bootstrap.php';
require_once APP_PATH . '/core/db.php';
require_once APP_PATH . '/core/helpers.php';

// --- Config por defecto (ajustables en /app/config/plans.php o env.php vía config()) ---
$scanDays   = (int)config('trending.scan_days', 7); // considerar posts creados en últimos N días
$Wv1        = (float)config('trending.weights.views_primary',   1.00);
$Wv2        = (float)config('trending.weights.views_secondary', 0.40);
$Wr1        = (float)config('trending.weights.reacts_primary',  4.00);
$Wr2        = (float)config('trending.weights.reacts_secondary',1.50);
$win1Hours  = (int)config('trending.window_primary_hours', 24);
$win2Hours  = (int)config('trending.window_secondary_hours', 48); // ventana externa superior (24–48h)
$limitMax   = (int)config('trending.max_posts_per_run', 5000);    // seguridad para cron

$nowUtc = new DateTimeImmutable('now', new DateTimeZone('UTC'));
$cut1   = $nowUtc->modify('-' . $win1Hours . ' hours');
$cut2   = $nowUtc->modify('-' . $win2Hours . ' hours');
$cutScan= $nowUtc->modify('-' . $scanDays . ' days');

// Asegurar tabla cache (idempotente)
@db_run('CREATE TABLE IF NOT EXISTS post_trending (
  post_id INT UNSIGNED NOT NULL PRIMARY KEY,
  score DOUBLE NOT NULL DEFAULT 0,
  v24 INT UNSIGNED NOT NULL DEFAULT 0,
  v48 INT UNSIGNED NOT NULL DEFAULT 0,
  r24 INT NOT NULL DEFAULT 0,
  r48 INT NOT NULL DEFAULT 0,
  updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

// Seleccionar candidatos: posts activos recientes o con promoción vigente
$posts = db_run(
  'SELECT id FROM posts 
     WHERE status = "active" 
       AND (created_at >= ? OR (promoted_until IS NOT NULL AND promoted_until > ?))
     ORDER BY id DESC 
     LIMIT ' . (int)$limitMax,
  [$cutScan->format('Y-m-d H:i:s'), $nowUtc->format('Y-m-d H:i:s')]
)->fetchAll(PDO::FETCH_COLUMN);

if (!$posts) {
    echo "[recalc_trending] No hay posts candidatos.\n";
    exit(0);
}

// Helpers SQL
$sqlViewsInRange = function(string $from, string $to, int $postId) {
    // Vistas únicas por usuario o IP (si user_id es NULL)
    return (int)db_one(
        'SELECT COUNT(DISTINCT IF(user_id IS NOT NULL, CONCAT("u:", user_id), CONCAT("i:", ip_hash)))
           FROM post_views WHERE post_id = ? AND created_at >= ? AND created_at < ?',[
            $postId, $from, $to
        ]
    );
};

$sqlReactsInRange = function(string $from, string $to, int $postId) {
    // likes - dislikes
    return (int)db_one(
        'SELECT COALESCE(SUM(CASE WHEN type = "like" THEN 1 WHEN type = "dislike" THEN -1 ELSE 0 END),0)
           FROM post_reactions WHERE post_id = ? AND created_at >= ? AND created_at < ?',[
            $postId, $from, $to
        ]
    );
};

$from2 = $cut2->format('Y-m-d H:i:s');
$to2   = $cut1->format('Y-m-d H:i:s'); // 24–48h
$from1 = $cut1->format('Y-m-d H:i:s');
$to1   = $nowUtc->format('Y-m-d H:i:s'); // 0–24h

$updated = 0;

foreach ($posts as $postId) {
    // Métricas por ventanas
    $v24 = $sqlViewsInRange($from1, $to1, (int)$postId);
    $v48 = $sqlViewsInRange($from2, $to2, (int)$postId);
    $r24 = $sqlReactsInRange($from1, $to1, (int)$postId);
    $r48 = $sqlReactsInRange($from2, $to2, (int)$postId);

    // Score con pesos
    $score = ($v24 * $Wv1) + ($v48 * $Wv2) + ($r24 * $Wr1) + ($r48 * $Wr2);

    // Guardar cache
    db_run('INSERT INTO post_trending (post_id, score, v24, v48, r24, r48, updated_at)
            VALUES (?,?,?,?,?,?,?)
            ON DUPLICATE KEY UPDATE score=VALUES(score), v24=VALUES(v24), v48=VALUES(v48), r24=VALUES(r24), r48=VALUES(r48), updated_at=VALUES(updated_at)', [
        (int)$postId,
        $score,
        $v24,
        $v48,
        $r24,
        $r48,
        $nowUtc->format('Y-m-d H:i:s'),
    ]);

    $updated++;
}

// Limpieza ligera: eliminar entradas antiguas que ya no sean relevantes (post viejo sin promoción)
@db_run('DELETE t FROM post_trending t 
         LEFT JOIN posts p ON p.id = t.post_id 
         WHERE (p.id IS NULL) OR (p.status <> "active") OR (p.created_at < ? AND (p.promoted_until IS NULL OR p.promoted_until <= ?))', [
    $cutScan->format('Y-m-d H:i:s'),
    $nowUtc->format('Y-m-d H:i:s'),
]);

// Salida simple para logs de cron
echo sprintf("[recalc_trending] %d posts actualizados a las %s UTC\n", $updated, $nowUtc->format('Y-m-d H:i:s'));
