<?php
/**
 * CoinSphere – RewardService
 * Ruta: /app/services/RewardService.php
 *
 * Recompensas simuladas por impresiones de anuncios (Fase 1, sin Web3).
 * - Registro de impresiones (ad_impressions) con dedupe simple por ip_hash/usuario
 * - Cálculo diario de recompensas por owner (ads.owner_id) → ad_rewards
 * - Tasa configurable (KOS por 1000 impresiones)
 * - Flujo de solicitud y pago simulado (requested → paid)
 * - Listados y estadísticas por periodo
 * - Preparado para cron diario: process_rewards.php
 *
 * Tablas relevantes:
 *   ads { id, owner_id, placement, image, url, active }
 *   ad_impressions { id, ad_id, user_id NULL, ip_hash, created_at }
 *   ad_rewards { id, owner_id, period VARCHAR, impressions BIGINT, kos_estimate_simulated DECIMAL(18,8), status ENUM('accrued','requested','paid'), requested_at DATETIME NULL, paid_at DATETIME NULL }
 *
 * Índices sugeridos:
 *   ALTER TABLE ad_impressions ADD INDEX(ad_id, created_at), ADD INDEX(ip_hash, created_at), ADD INDEX(user_id, created_at);
 *   ALTER TABLE ad_rewards ADD UNIQUE KEY uniq_owner_period (owner_id, period), ADD INDEX(status, period);
 *
 * Config (app/config/plans.php o env):
 *   ads.kos_per_mille = 10         // 10 KOS cada 1000 impresiones
 *   ads.min_request_kos = 5        // opcional: mínimo para poder solicitar
 */

class RewardService
{
    // ===================== Registro de impresiones =====================

    /** Registra una impresión, con dedupe por (ad_id, ip_hash) dentro de $windowSec segundos. */
    public static function recordImpression(int $adId, ?int $userId = null, ?string $ipHash = null, int $windowSec = 60): bool
    {
        $pdo = db();
        // Verifica que el ad exista y esté activo
        $st = $pdo->prepare('SELECT active FROM ads WHERE id=? LIMIT 1');
        $st->execute([$adId]);
        $active = (int)($st->fetchColumn() ?: 0);
        if ($active !== 1) return false;

        $now = self::nowUtc();
        if ($ipHash) {
            // Dedupe simple: evita contar múltiples impresiones de la misma IP muy seguidas para el mismo ad
            $st = $pdo->prepare('SELECT 1 FROM ad_impressions WHERE ad_id=? AND ip_hash=? AND created_at >= DATE_SUB(?, INTERVAL ? SECOND) LIMIT 1');
            $st->execute([$adId, $ipHash, $now, max(5, $windowSec)]);
            if ($st->fetchColumn()) return true; // se considera vista, pero no se duplica el registro
        }
        $ins = $pdo->prepare('INSERT INTO ad_impressions (ad_id, user_id, ip_hash, created_at) VALUES (?,?,?,?)');
        return $ins->execute([$adId, $userId, $ipHash, $now]);
    }

    /** Conteo de impresiones por ad (rango UTC) */
    public static function impressionsForAd(int $adId, string $fromUtc, string $toUtc): int
    {
        $st = db()->prepare('SELECT COUNT(*) FROM ad_impressions WHERE ad_id=? AND created_at>=? AND created_at<?');
        $st->execute([$adId, $fromUtc, $toUtc]);
        return (int)$st->fetchColumn();
    }

    // ===================== Cálculo de recompensas =====================

    /** Ejecuta el cálculo de recompensas para un día UTC completo (YYYY-MM-DD). Default: ayer UTC. */
    public static function accrueDaily(?string $day = null): array
    {
        $day = $day ?: (new DateTimeImmutable('yesterday', new DateTimeZone('UTC')))->format('Y-m-d');
        [$from, $to] = self::dayBoundsUtc($day);
        $pdo = db();

        // Suma impresiones por owner en el día
        $sql = "SELECT a.owner_id AS owner_id, COUNT(i.id) AS impressions\n                FROM ads a\n                JOIN ad_impressions i ON i.ad_id = a.id\n                WHERE i.created_at >= ? AND i.created_at < ?\n                GROUP BY a.owner_id";
        $st = $pdo->prepare($sql); $st->execute([$from, $to]);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $rate = self::kosPerMille();
        $created = 0; $updated = 0; $out = [];

        foreach ($rows as $r) {
            $owner = (int)$r['owner_id'];
            $impr  = (int)$r['impressions'];
            $kos   = self::estimateKos($impr, $rate);
            $res = self::upsertReward($owner, $day, $impr, $kos);
            $out[] = ['owner_id'=>$owner,'period'=>$day,'impressions'=>$impr,'kos_estimate'=>$kos,'status'=>$res['status']];
            if ($res['action']==='created') $created++; else if ($res['action']==='updated') $updated++;

            // Notifica disponibilidad (mejor esfuerzo)
            if (class_exists('NotificationService')) {
                try { NotificationService::adRewardReady($owner, $day, $impr, (float)$kos); } catch (Throwable $e) { /* ignore */ }
            }
        }
        return ['ok'=>true,'period'=>$day,'created'=>$created,'updated'=>$updated,'items'=>$out];
    }

    /** Inserta/actualiza ad_rewards para (owner, period) manteniendo estado */
    protected static function upsertReward(int $ownerId, string $periodDay, int $impressions, float $kosEstimate): array
    {
        $pdo = db();
        // ¿Existe ya?
        $st = $pdo->prepare('SELECT id, status FROM ad_rewards WHERE owner_id=? AND period=? LIMIT 1');
        $st->execute([$ownerId, $periodDay]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            // Si ya está paid, no tocar montos (por trazabilidad). Si requested, solo actualizar impresiones/kos si lo deseas.
            $status = (string)$row['status'];
            if ($status === 'paid') return ['action'=>'noop','status'=>'paid'];
            $upd = $pdo->prepare('UPDATE ad_rewards SET impressions=?, kos_estimate_simulated=? WHERE owner_id=? AND period=? LIMIT 1');
            $upd->execute([$impressions, $kosEstimate, $ownerId, $periodDay]);
            return ['action'=>'updated','status'=>$status];
        }
        $ins = $pdo->prepare("INSERT INTO ad_rewards (owner_id, period, impressions, kos_estimate_simulated, status, requested_at, paid_at) VALUES (?,?,?,?, 'accrued', NULL, NULL)");
        $ins->execute([$ownerId, $periodDay, $impressions, $kosEstimate]);
        return ['action'=>'created','status'=>'accrued'];
    }

    /** Marca una recompensa como solicitada por el owner */
    public static function request(int $ownerId, string $periodDay): array
    {
        $pdo = db();
        $row = self::get($ownerId, $periodDay);
        if (!$row) return ['ok'=>false,'error'=>'No hay recompensa acumulada para ese periodo'];
        if ($row['status'] === 'paid') return ['ok'=>false,'error'=>'Ese periodo ya fue pagado'];
        $min = self::minRequestKos();
        if ($min !== null && (float)$row['kos_estimate_simulated'] < $min) {
            return ['ok'=>false,'error'=>'Aún no alcanzas el mínimo para solicitar'];
        }
        $st = $pdo->prepare("UPDATE ad_rewards SET status='requested', requested_at=? WHERE owner_id=? AND period=? AND status<>'paid' LIMIT 1");
        $st->execute([self::nowUtc(), $ownerId, $periodDay]);
        return ['ok'=>true,'status'=>'requested'];
    }

    /** Marca una recompensa como pagada (mock de claim en Fase 2). */
    public static function markPaid(int $ownerId, string $periodDay): array
    {
        $pdo = db();
        $st = $pdo->prepare("UPDATE ad_rewards SET status='paid', paid_at=? WHERE owner_id=? AND period=? LIMIT 1");
        $st->execute([self::nowUtc(), $ownerId, $periodDay]);
        return ['ok'=>true,'status'=>'paid'];
    }

    /** Obtiene un periodo de ad_rewards */
    public static function get(int $ownerId, string $periodDay): ?array
    {
        $st = db()->prepare('SELECT * FROM ad_rewards WHERE owner_id=? AND period=? LIMIT 1');
        $st->execute([$ownerId, $periodDay]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /** Lista recompensas (con filtros opcionales) */
    public static function list(array $filters = [], int $limit = 100, int $offset = 0): array
    {
        $pdo = db();
        $where = ['1=1']; $params = [];
        if (!empty($filters['owner_id'])) { $where[]='owner_id=?'; $params[]=(int)$filters['owner_id']; }
        if (!empty($filters['status'])) { $where[]='status=?'; $params[]= (string)$filters['status']; }
        if (!empty($filters['from'])) { $where[]='period>=?'; $params[]=(string)$filters['from']; }
        if (!empty($filters['to'])) { $where[]='period<=?'; $params[]=(string)$filters['to']; }
        $sql = 'SELECT * FROM ad_rewards WHERE '.implode(' AND ',$where).' ORDER BY period DESC LIMIT '.$limit.' OFFSET '.$offset;
        $st = $pdo->prepare($sql); $st->execute($params);
        return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /** Estadísticas resumidas para un owner en un rango (suma impresiones/KOS por estado) */
    public static function ownerSummary(int $ownerId, ?string $from = null, ?string $to = null): array
    {
        $pdo = db();
        $where = 'owner_id=?'; $params = [$ownerId];
        if ($from) { $where.=' AND period>=?'; $params[]=$from; }
        if ($to) { $where.=' AND period<=?'; $params[]=$to; }
        $sql = "SELECT status, SUM(impressions) AS impressions, SUM(kos_estimate_simulated) AS kos FROM ad_rewards WHERE $where GROUP BY status";
        $st = $pdo->prepare($sql); $st->execute($params);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $out = ['accrued'=>['impressions'=>0,'kos'=>0.0],'requested'=>['impressions'=>0,'kos'=>0.0],'paid'=>['impressions'=>0,'kos'=>0.0]];
        foreach ($rows as $r) {
            $s = $r['status'];
            if (isset($out[$s])) { $out[$s]['impressions']=(int)$r['impressions']; $out[$s]['kos']=(float)$r['kos']; }
        }
        return $out;
    }

    // ===================== Helpers de periodo/tasa =====================

    /** Devuelve [fromUTC, toUTC) para un día YYYY-MM-DD en UTC */
    public static function dayBoundsUtc(string $day): array
    {
        $d = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $day.' 00:00:00', new DateTimeZone('UTC'))
           ?: new DateTimeImmutable($day.' 00:00:00', new DateTimeZone('UTC'));
        $from = $d->format('Y-m-d H:i:s');
        $to   = $d->modify('+1 day')->format('Y-m-d H:i:s');
        return [$from, $to];
    }

    /** KOS por 1000 impresiones (configurable) */
    public static function kosPerMille(): float
    {
        if (function_exists('config')) {
            $v = config('ads.kos_per_mille');
            if ($v !== null) return (float)$v;
        }
        return 10.0; // default
    }

    /** Mínimo en KOS para poder solicitar (configurable). Devuelve null si no aplica */
    public static function minRequestKos(): ?float
    {
        if (function_exists('config')) {
            $v = config('ads.min_request_kos');
            if ($v !== null) return (float)$v;
        }
        return null;
    }

    /** Estimación KOS por impresiones */
    public static function estimateKos(int $impressions, float $perMille): float
    { return round(($impressions / 1000.0) * $perMille, 8); }

    // ===================== Cron helpers =====================

    /** Cron: procesa el día de ayer y devuelve resumen. Usar en /cron/process_rewards.php */
    public static function cronProcessYesterday(): array
    { return self::accrueDaily(null); }

    /** Recalcula un rango de días [fromDay, toDay] inclusive. */
    public static function recalcRange(string $fromDay, string $toDay): array
    {
        $from = new DateTimeImmutable($fromDay, new DateTimeZone('UTC'));
        $to   = new DateTimeImmutable($toDay,   new DateTimeZone('UTC'));
        if ($to < $from) return ['ok'=>false,'error'=>'Rango inválido'];
        $d = $from; $agg = ['ok'=>true,'days'=>0,'created'=>0,'updated'=>0];
        while ($d <= $to) {
            $res = self::accrueDaily($d->format('Y-m-d'));
            $agg['days']++;
            $agg['created'] += (int)($res['created'] ?? 0);
            $agg['updated'] += (int)($res['updated'] ?? 0);
            $d = $d->modify('+1 day');
        }
        return $agg;
    }

    // ===================== Utils =====================

    protected static function nowUtc(): string
    { return (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s'); }
}
