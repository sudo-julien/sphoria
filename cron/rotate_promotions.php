<?php
declare(strict_types=1);

/**
 * /cron/rotate_promotions.php — Expirar y rotar promociones activas
 *
 * Objetivos (Fase 1):
 * 1) Marcar como EXPIRED las promociones vencidas.
 * 2) Sincronizar flags en posts/communities (is_promoted / promoted_until).
 * 3) (Opcional) Construir una caché rotada para el Home: promotion_active (orden aleatorio por corrida).
 *
 * Cron: cada 5 minutos.
 *
 * Dependencias core:
 *   require APP_PATH.'/core/bootstrap.php';
 *   require APP_PATH.'/core/db.php';
 *   require APP_PATH.'/core/helpers.php';
 *
 * Tablas:
 *   promotions(id, type ENUM('post','community'), ref_id, user_id, started_at, ends_at, status ENUM('active','expired'))
 *   posts(id, is_promoted TINYINT, promoted_until DATETIME, status)
 *   communities(id, is_promoted TINYINT, promoted_until DATETIME)
 *   promotion_active(type, ref_id, ends_at, order_key, updated_at)  <-- caché opcional para UI
 */

@set_time_limit(300);
@ini_set('memory_limit', '512M');

require_once __DIR__ . '/../app/core/bootstrap.php';
require_once APP_PATH . '/core/db.php';
require_once APP_PATH . '/core/helpers.php';

$nowUtc = new DateTimeImmutable('now', new DateTimeZone('UTC'));
$nowStr = $nowUtc->format('Y-m-d H:i:s');

// 1) Expirar promociones vencidas
$expired = (int)db_run('UPDATE promotions SET status = "expired" WHERE status = "active" AND ends_at <= ?', [$nowStr])->rowCount();

// 2) Sincronizar flags en posts/communities
// 2.a) Apagar banderas vencidas por timestamp
@db_run('UPDATE posts SET is_promoted = 0 WHERE is_promoted = 1 AND (promoted_until IS NULL OR promoted_until <= ?)', [$nowStr]);
@db_run('UPDATE communities SET is_promoted = 0 WHERE is_promoted = 1 AND (promoted_until IS NULL OR promoted_until <= ?)', [$nowStr]);

// 2.b) Asegurar banderas activas según tabla promotions
// POSTS -> si hay alguna promoción activa, setear is_promoted=1 y promoted_until = MAX(ends_at)
@db_run('UPDATE posts p 
         JOIN (
           SELECT ref_id, MAX(ends_at) AS max_until
           FROM promotions
           WHERE type = "post" AND status = "active" AND ends_at > ?
           GROUP BY ref_id
         ) a ON a.ref_id = p.id
         SET p.is_promoted = 1,
             p.promoted_until = GREATEST(COALESCE(p.promoted_until, "1970-01-01 00:00:00"), a.max_until)', [$nowStr]);

// COMMUNITIES -> idem
@db_run('UPDATE communities c 
         JOIN (
           SELECT ref_id, MAX(ends_at) AS max_until
           FROM promotions
           WHERE type = "community" AND status = "active" AND ends_at > ?
           GROUP BY ref_id
         ) a ON a.ref_id = c.id
         SET c.is_promoted = 1,
             c.promoted_until = GREATEST(COALESCE(c.promoted_until, "1970-01-01 00:00:00"), a.max_until)', [$nowStr]);

// 3) (Opcional) Cache de rotación para el Home
//    Esta tabla permite mostrar las promociones activas en orden "mezclado", y se regenera en cada corrida.
@db_run('CREATE TABLE IF NOT EXISTS promotion_active (
  type ENUM("post","community") NOT NULL,
  ref_id INT UNSIGNED NOT NULL,
  ends_at DATETIME NOT NULL,
  order_key DOUBLE NOT NULL,
  updated_at DATETIME NOT NULL,
  UNIQUE KEY uniq_type_ref (type, ref_id),
  KEY idx_order (order_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

// Limpiar caché previa
@db_run('DELETE FROM promotion_active');

// Insertar promociones activas con orden aleatorio
@db_run('INSERT INTO promotion_active (type, ref_id, ends_at, order_key, updated_at)
         SELECT type, ref_id, ends_at, RAND(), ?
         FROM promotions
         WHERE status = "active" AND ends_at > ?', [$nowStr, $nowStr]);

// Métrica de activas
$activeCount = (int)db_one('SELECT COUNT(1) FROM promotion_active');

// Salida para logs de cron
echo sprintf('[rotate_promotions] Expiradas: %d | Activas cacheadas: %d | %s UTC\n', $expired, $activeCount, $nowStr);
