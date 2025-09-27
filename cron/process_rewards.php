<?php
declare(strict_types=1);

/**
 * /cron/process_rewards.php — Acumular recompensas por impresiones de anuncios (simulado)
 *
 * Descripción (Fase 1):
 *  - Agrega impresiones de /ads por OWNER y por DÍA (UTC) y las traduce a KOS estimado.
 *  - Upsert en ad_rewards con UNIQUE (owner_id, period).
 *  - No paga nada on-chain; sólo deja el monto estimado y estado 'accrued' salvo que ya esté 'requested' o 'paid'.
 *
 * Cron: diario (recomendado a las 00:10 UTC).
 *
 * Dependencias core:
 *   require APP_PATH.'/core/bootstrap.php';
 *   require APP_PATH.'/core/db.php';
 *   require APP_PATH.'/core/helpers.php';
 *
 * Tablas:
 *   ads(id, owner_id, placement, image, url, active)
 *   ad_impressions(id, ad_id, user_id NULL, ip_hash, created_at)
 *   ad_rewards(id, owner_id, period DATE, impressions INT, kos_estimate_simulated DECIMAL(20,6),
 *              status ENUM('accrued','requested','paid'), requested_at DATETIME NULL, paid_at DATETIME NULL,
 *              created_at DATETIME, updated_at DATETIME, UNIQUE (owner_id, period))
 */

@set_time_limit(600);
@ini_set('memory_limit', '512M');

require_once __DIR__ . '/../app/core/bootstrap.php';
require_once APP_PATH . '/core/db.php';
require_once APP_PATH . '/core/helpers.php';

// --- Config ---
$CPM           = (float)config('ads.rewards.kos_per_1000', 10.0); // KOS por 1000 impresiones
$minImps       = (int)config('ads.rewards.min_impressions_for_accrual', 1); // evita filas vacías
$batchOwners   = (int)config('ads.rewards.batch_owners', 10000); // seguridad

$nowUtc   = new DateTimeImmutable('now', new DateTimeZone('UTC'));
$periodIn = null;

// Permitir override de periodo vía CLI o query: YYYY-MM-DD
if (PHP_SAPI === 'cli' && isset($argv) && is_array($argv)) {
    foreach ($argv as $arg) {
        if (preg_match('~^--period=(\d{4}-\d{2}-\d{2})$~', $arg, $m)) {
            $periodIn = $m[1];
            break;
        }
    }
} elseif (!empty($_GET['period']) && preg_match('~^\d{4}-\d{2}-\d{2}$~', (string)$_GET['period'])) {
    $periodIn = (string)$_GET['period'];
}

$targetDate = $periodIn ? new DateTimeImmutable($periodIn, new DateTimeZone('UTC'))
                        : $nowUtc->modify('-1 day'); // AYER UTC por defecto
$periodStr  = $targetDate->format('Y-m-d');
$start      = $targetDate->setTime(0,0,0);
$end        = $start->modify('+1 day');

// Asegurar tabla ad_rewards (idempotente)
@db_run('CREATE TABLE IF NOT EXISTS ad_rewards (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  owner_id INT UNSIGNED NOT NULL,
  period DATE NOT NULL,
  impressions INT UNSIGNED NOT NULL DEFAULT 0,
  kos_estimate_simulated DECIMAL(20,6) NOT NULL DEFAULT 0.000000,
  status ENUM("accrued","requested","paid") NOT NULL DEFAULT "accrued",
  requested_at DATETIME NULL,
  paid_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  UNIQUE KEY uniq_owner_period (owner_id, period),
  KEY idx_owner (owner_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

// Agregar impresiones por owner para el periodo
$sql = 'SELECT a.owner_id, COUNT(*) AS imps
        FROM ad_impressions i
        JOIN ads a ON a.id = i.ad_id
        WHERE i.created_at >= ? AND i.created_at < ?
        GROUP BY a.owner_id
        ORDER BY a.owner_id
        LIMIT ' . (int)$batchOwners;

$rows = db_run($sql, [
    $start->format('Y-m-d H:i:s'),
    $end->format('Y-m-d H:i:s'),
])->fetchAll(PDO::FETCH_ASSOC);

if (!$rows) {
    echo sprintf('[process_rewards] No hay impresiones para %s.\n', $periodStr);
    exit(0);
}

$inserted = 0; $updated = 0; $skipped = 0;

foreach ($rows as $r) {
    $ownerId = (int)$r['owner_id'];
    $imps    = (int)$r['imps'];

    if ($imps < $minImps) {
        $skipped++;
        continue;
    }

    $kos = round(($imps / 1000.0) * $CPM, 6);

    // Upsert manteniendo status 'paid' si ya fue pagado
    $res = db_run(
        'INSERT INTO ad_rewards (owner_id, period, impressions, kos_estimate_simulated, status, created_at, updated_at)
         VALUES (?,?,?,?,"accrued",?,?)
         ON DUPLICATE KEY UPDATE
           impressions = VALUES(impressions),
           kos_estimate_simulated = VALUES(kos_estimate_simulated),
           updated_at = VALUES(updated_at),
           status = CASE WHEN status = "paid" THEN status ELSE status END',
        [
            $ownerId,
            $periodStr,
            $imps,
            $kos,
            $nowUtc->format('Y-m-d H:i:s'),
            $nowUtc->format('Y-m-d H:i:s'),
        ]
    );

    // Heurística simple para saber si insertó o actualizó (MySQL no provee flag directo aquí)
    if ($res && method_exists($res, 'rowCount') && $res->rowCount() === 2) {
        // ON DUPLICATE KEY suele contar como 2 filas afectadas en UPDATE
        $updated++;
    } else {
        $inserted++;
    }
}

echo sprintf('[process_rewards] Periodo %s | Inserts: %d | Updates: %d | Skipped:<%d | CPM: %.4f KOS | %s UTC\n',
    $periodStr, $inserted, $updated, $skipped, $CPM, $nowUtc->format('Y-m-d H:i:s'));
