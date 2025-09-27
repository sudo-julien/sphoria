<?php
/**
 * CoinSphere – PollService
 * Ruta: /app/services/PollService.php
 *
 * Gestión integral de encuestas (Fase 1, sin Web3 real).
 * - Crear/editar encuestas (gratis/pagadas simuladas)
 * - Entradas A/B con ventana de participación
 * - Cierre automático o forzado
 * - Cálculo de ganador (heurística) y generación de payouts simulados
 * - Marcado de payouts como pagados (mock)
 * - Resúmenes y utilidades de listado
 *
 * Tablas relevantes:
 *   polls { id, creator_id, community_id, question, opt_a, opt_b, type('free'|'paid'), entry_cost, entry_window_ends_at, result_due_at, winner('A'|'B'|NULL), status('open'|'closed'), created_at }
 *   poll_entries { id, poll_id, user_id, choice('A'|'B'), paid(TINYINT), created_at }
 *   poll_payouts { id, poll_id, user_id, amount_simulated DECIMAL(18,8), paid_at DATETIME NULL }
 *
 * Notas:
 * - Solo Admin y Creator pueden crear encuestas de predicción pagadas.
 * - Para Fase 1, el “pago” es un flag booleano en poll_entries.paid (lo setea el endpoint mock /api/pay_poll_entry.php).
 * - Al cerrar, si no se provee ganador y es 'paid', por defecto se elige la opción con más entradas (si empate → winner=NULL y sin payouts hasta resolución admin).
 */

class PollService
{
    // ===================== Creación y edición =====================

    /** Crea una encuesta y devuelve su ID */
    public static function create(array $data, int $creatorId): array
    {
        $pdo = db();
        $now = self::nowUtc();

        $question = trim((string)($data['question'] ?? ''));
        $optA     = trim((string)($data['opt_a'] ?? 'A'));
        $optB     = trim((string)($data['opt_b'] ?? 'B'));
        $type     = strtolower((string)($data['type'] ?? 'free'));
        $type     = in_array($type, ['free','paid'], true) ? $type : 'free';
        $cost     = (float)($data['entry_cost'] ?? 0);
        $commId   = isset($data['community_id']) ? (int)$data['community_id'] : null;
        $entryEnd = self::parseUtc((string)($data['entry_window_ends_at'] ?? '')) ?: (new DateTimeImmutable($now))->modify('+24 hours')->format('Y-m-d H:i:s');
        $resultAt = self::parseUtc((string)($data['result_due_at'] ?? '')) ?: (new DateTimeImmutable($entryEnd))->modify('+24 hours')->format('Y-m-d H:i:s');

        if ($question === '' || $optA === '' || $optB === '') {
            return ['ok'=>false,'error'=>'Campos obligatorios: question, opt_a, opt_b'];
        }
        if ($type === 'paid') {
            if (!self::canCreatePaid($creatorId)) {
                return ['ok'=>false,'error'=>'No tienes permisos para crear encuestas pagadas'];
            }
            if ($cost <= 0) { return ['ok'=>false,'error'=>'Costo de entrada inválido']; }
        } else {
            $cost = 0;
        }
        if ($entryEnd <= $now) { return ['ok'=>false,'error'=>'La ventana de entrada debe ser futura']; }
        if ($resultAt <= $entryEnd) { return ['ok'=>false,'error'=>'La fecha de resultado debe ser posterior a la ventana de entrada']; }

        $st = $pdo->prepare("INSERT INTO polls (creator_id, community_id, question, opt_a, opt_b, type, entry_cost, entry_window_ends_at, result_due_at, winner, status, created_at) VALUES (?,?,?,?,?,?,?,?,?,NULL,'open',?)");
        $st->execute([$creatorId, $commId, $question, $optA, $optB, $type, $cost, $entryEnd, $resultAt, $now]);
        $id = (int)$pdo->lastInsertId();

        return ['ok'=>true,'id'=>$id];
    }

    /** Actualiza campos editables (antes de tener entradas o si eres admin) */
    public static function update(int $pollId, array $changes, int $actorId, bool $isAdmin = false): array
    {
        $pdo = db();
        $poll = self::get($pollId);
        if (!$poll) return ['ok'=>false,'error'=>'Poll no existe'];
        if ($poll['status'] !== 'open') return ['ok'=>false,'error'=>'Encuesta cerrada'];

        // Si ya tiene entradas, solo admin puede editar tiempos y textos
        $hasEntries = self::countEntries($pollId) > 0;
        if ($hasEntries && !$isAdmin) return ['ok'=>false,'error'=>'No puedes editar una encuesta con entradas'];

        $sets = []; $params = [];
        foreach (['question','opt_a','opt_b'] as $k) {
            if (isset($changes[$k])) { $sets[] = "$k = ?"; $params[] = trim((string)$changes[$k]); }
        }
        if (isset($changes['entry_window_ends_at'])) {
            $ts = self::parseUtc((string)$changes['entry_window_ends_at']);
            if ($ts) { $sets[] = 'entry_window_ends_at = ?'; $params[] = $ts; }
        }
        if (isset($changes['result_due_at'])) {
            $ts = self::parseUtc((string)$changes['result_due_at']);
            if ($ts) { $sets[] = 'result_due_at = ?'; $params[] = $ts; }
        }
        if (!$sets) return ['ok'=>true,'updated'=>0];
        $sql = 'UPDATE polls SET '.implode(',', $sets).' WHERE id = ? LIMIT 1';
        $params[] = $pollId;
        $st = $pdo->prepare($sql); $st->execute($params);
        return ['ok'=>true,'updated'=>$st->rowCount()];
    }

    // ===================== Consultas =====================

    public static function get(int $pollId): ?array
    {
        $st = db()->prepare('SELECT * FROM polls WHERE id=? LIMIT 1');
        $st->execute([$pollId]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function countEntries(int $pollId): int
    {
        $st = db()->prepare('SELECT COUNT(*) FROM poll_entries WHERE poll_id=?');
        $st->execute([$pollId]);
        return (int)$st->fetchColumn();
    }

    public static function summary(int $pollId): array
    {
        $pdo = db();
        $st = $pdo->prepare("SELECT choice, COUNT(*) c FROM poll_entries WHERE poll_id=? GROUP BY choice");
        $st->execute([$pollId]);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $a = 0; $b = 0;
        foreach ($rows as $r) { if (($r['choice'] ?? 'A') === 'A') $a = (int)$r['c']; else $b = (int)$r['c']; }
        $cost = (float)($pdo->query('SELECT entry_cost FROM polls WHERE id='.(int)$pollId)->fetchColumn() ?: 0);
        $paid = (int)($pdo->query('SELECT COUNT(*) FROM poll_entries WHERE poll_id='.(int)$pollId.' AND paid=1')->fetchColumn() ?: 0);
        $pot  = $paid * $cost;
        return ['A'=>$a,'B'=>$b,'paid_entries'=>$paid,'entry_cost'=>$cost,'pot'=>$pot];
    }

    // ===================== Entradas =====================

    /** Agrega una entrada A | B (si está dentro de la ventana). paid se marca desde endpoint mock. */
    public static function addEntry(int $pollId, int $userId, string $choice, bool $markPaid = false): array
    {
        $choice = strtoupper(trim($choice)) === 'B' ? 'B' : 'A';
        $pdo = db();
        $poll = self::get($pollId);
        if (!$poll) return ['ok'=>false,'error'=>'Encuesta no encontrada'];
        if ($poll['status'] !== 'open') return ['ok'=>false,'error'=>'Encuesta cerrada'];
        $now = self::nowUtc();
        if ($poll['entry_window_ends_at'] <= $now) return ['ok'=>false,'error'=>'La ventana de entrada ya cerró'];

        // Evita duplicado por usuario
        $st = $pdo->prepare('SELECT id FROM poll_entries WHERE poll_id=? AND user_id=? LIMIT 1');
        $st->execute([$pollId, $userId]);
        if ($st->fetchColumn()) return ['ok'=>false,'error'=>'Ya participaste en esta encuesta'];

        $paid = ($poll['type'] === 'paid' && $markPaid) ? 1 : 0;
        $ins = $pdo->prepare('INSERT INTO poll_entries (poll_id,user_id,choice,paid,created_at) VALUES (?,?,?,?,?)');
        $ins->execute([$pollId, $userId, $choice, $paid, $now]);
        return ['ok'=>true,'entry_id'=>(int)$pdo->lastInsertId(),'choice'=>$choice,'paid'=>$paid];
    }

    /** Marca una entrada como pagada (usado por /api/pay_poll_entry.php) */
    public static function markEntryPaid(int $pollId, int $userId): bool
    {
        $st = db()->prepare('UPDATE poll_entries SET paid=1 WHERE poll_id=? AND user_id=? LIMIT 1');
        return $st->execute([$pollId, $userId]);
    }

    // ===================== Cierre y payouts =====================

    /** Cierra una encuesta; si $winner es null y type='paid', aplica heurística (mayoría). */
    public static function close(int $pollId, ?string $winner = null, bool $force = false): array
    {
        $pdo = db();
        $poll = self::get($pollId);
        if (!$poll) return ['ok'=>false,'error'=>'Encuesta no encontrada'];
        if ($poll['status'] === 'closed') return ['ok'=>true,'note'=>'Ya estaba cerrada'];

        $now = self::nowUtc();
        if (!$force && $poll['result_due_at'] > $now) {
            return ['ok'=>false,'error'=>'Aún no vence la fecha de resultado'];
        }

        // Determinar ganador si no fue provisto
        $win = self::normalizeWinner($winner);
        if (!$win && $poll['type'] === 'paid') {
            $sum = self::summary($pollId); $a=$sum['A']; $b=$sum['B'];
            if ($a > $b) $win = 'A'; elseif ($b > $a) $win = 'B'; else $win = null; // empate
        }

        // Cerrar y fijar winner (puede ser NULL)
        $st = $pdo->prepare("UPDATE polls SET status='closed', winner=? WHERE id=? LIMIT 1");
        $st->execute([$win, $pollId]);

        $payouts = [];
        if ($poll['type'] === 'paid' && $win) {
            $payouts = self::generatePayouts($pollId, $win);
        }

        // Notifica al creador
        if (class_exists('NotificationService')) {
            try { NotificationService::pollClosed((int)$poll['creator_id'], $pollId, $win); } catch (Throwable $e) { /* ignore */ }
        }
        return ['ok'=>true,'winner'=>$win,'payouts_created'=>count($payouts),'payouts'=>$payouts];
    }

    /** Genera payouts simulados para la opción ganadora; devuelve lista de {user_id, amount}. */
    public static function generatePayouts(int $pollId, string $winner): array
    {
        $pdo = db();
        $winner = self::normalizeWinner($winner) ?: 'A';
        $sum = self::summary($pollId);
        $pot = (float)$sum['pot'];

        // Ganadores = entradas pagadas que eligieron $winner
        $st = $pdo->prepare("SELECT user_id FROM poll_entries WHERE poll_id=? AND paid=1 AND choice=?");
        $st->execute([$pollId, $winner]);
        $winners = $st->fetchAll(PDO::FETCH_COLUMN) ?: [];
        if (!$winners) return [];
        $perUser = $pot / max(1, count($winners));

        $pdo->beginTransaction();
        try {
            $ins = $pdo->prepare('INSERT INTO poll_payouts (poll_id, user_id, amount_simulated) VALUES (?,?,?)');
            foreach ($winners as $uid) { $ins->execute([$pollId, (int)$uid, $perUser]); }
            $pdo->commit();
        } catch (Throwable $e) { $pdo->rollBack(); throw $e; }

        $out = [];
        foreach ($winners as $uid) {
            $out[] = ['user_id'=>(int)$uid, 'amount_simulated'=>$perUser];
            if (class_exists('NotificationService')) {
                try { NotificationService::notify((int)$uid, 'poll.closed', 'Ganaste en una encuesta', 'Tu participación resultó ganadora. Revisa tus payouts.', ['poll_id'=>$pollId,'amount'=>$perUser]); } catch (Throwable $e) { /* ignore */ }
            }
        }
        return $out;
    }

    /** Marca como pagados todos los payouts de una encuesta (mock de /api/pay_poll_payout.php) */
    public static function markPayoutsPaid(int $pollId): int
    {
        $st = db()->prepare("UPDATE poll_payouts SET paid_at = ? WHERE poll_id=? AND paid_at IS NULL");
        $st->execute([self::nowUtc(), $pollId]);
        return $st->rowCount();
    }

    // ===================== Cron helpers =====================

    /** Cierra todas las encuestas vencidas (result_due_at <= now) que sigan abiertas. */
    public static function closeExpired(int $batchSize = 100): array
    {
        $pdo = db();
        $now = self::nowUtc();
        $st = $pdo->prepare("SELECT id FROM polls WHERE status='open' AND result_due_at<=? ORDER BY result_due_at ASC LIMIT ".$batchSize);
        $st->execute([$now]);
        $ids = $st->fetchAll(PDO::FETCH_COLUMN) ?: [];
        $n = 0; $errors = [];
        foreach ($ids as $id) {
            try { $res = self::close((int)$id, null, true); if (!empty($res['ok'])) $n++; } catch (Throwable $e) { $errors[] = ['id'=>(int)$id,'e'=>$e->getMessage()]; }
        }
        return ['ok'=>true,'closed'=>$n,'errors'=>$errors];
    }

    /** Devuelve encuestas cuya ventana de entrada cierra pronto (para avisos). */
    public static function entryClosingSoon(int $minutes = 60, int $limit = 50): array
    {
        $pdo = db();
        $now = new DateTimeImmutable(self::nowUtc());
        $to  = $now->modify('+'.$minutes.' minutes')->format('Y-m-d H:i:s');
        $st = $pdo->prepare("SELECT id, creator_id, question, entry_window_ends_at FROM polls WHERE status='open' AND entry_window_ends_at BETWEEN ? AND ? ORDER BY entry_window_ends_at ASC LIMIT ".$limit);
        $st->execute([$now->format('Y-m-d H:i:s'), $to]);
        return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    // ===================== Utilidades =====================

    protected static function canCreatePaid(int $userId): bool
    {
        try {
            $st = db()->prepare('SELECT role, creator FROM users WHERE id=? LIMIT 1');
            $st->execute([$userId]); $u = $st->fetch(PDO::FETCH_ASSOC) ?: [];
            if (($u['role'] ?? '') === 'admin') return true;
            return (int)($u['creator'] ?? 0) === 1;
        } catch (Throwable $e) { return false; }
    }

    protected static function normalizeWinner(?string $winner): ?string
    { if (!$winner) return null; $w = strtoupper(trim($winner)); return ($w === 'A' || $w === 'B') ? $w : null; }

    protected static function parseUtc(?string $s): ?string
    {
        if (!$s) return null; try { $d = new DateTimeImmutable($s, new DateTimeZone('UTC')); return $d->format('Y-m-d H:i:s'); } catch (Throwable $e) { return null; }
    }

    protected static function nowUtc(): string
    { return (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s'); }
}
