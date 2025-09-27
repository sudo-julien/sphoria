<?php
declare(strict_types=1);

/**
 * /cron/end_polls.php — Cerrar encuestas vencidas y liquidar pagos simulados (si aplica)
 *
 * Comportamiento:
 *   - Encuentra polls con status='open' y result_due_at <= ahora.
 *   - Cambia status a 'closed'.
 *   - Si type='paid' y hay winner (A/B), calcula y registra payouts simulados para ganadores.
 *   - Si no hay winner, sólo cierra y deja constancia en audit_logs.
 *
 * Cron: cada hora.
 *
 * Dependencias (core):
 *   require APP_PATH.'/core/bootstrap.php';
 *   require APP_PATH.'/core/db.php';
 *   require APP_PATH.'/core/helpers.php';
 *
 * Tablas:
 *   polls(id, creator_id, type, entry_cost, winner, status, result_due_at)
 *   poll_entries(poll_id, user_id, choice, paid)
 *   poll_payouts(poll_id, user_id, amount_simulated, paid_at)
 *   audit_logs(action, actor_id, payload_json, created_at)
 */

@set_time_limit(600);
@ini_set('memory_limit', '512M');

require_once __DIR__ . '/../app/core/bootstrap.php';
require_once APP_PATH . '/core/db.php';
require_once APP_PATH . '/core/helpers.php';

$nowUtc = new DateTimeImmutable('now', new DateTimeZone('UTC'));
$batch  = (int)config('cron.polls.batch_size', 200);

$currency     = (string)config('plans.SIM_CURRENCY', 'KOS');
$includeStake = (bool)config('plans.polls.include_stake_in_payout', true);
$feePercent   = (float)config('plans.polls.fee_percent', 0.0);
$feePercent   = max(0.0, min($feePercent, 100.0));

// Seleccionar encuestas a cerrar
$polls = db_run(
    'SELECT id, creator_id, type, entry_cost, winner, status, result_due_at\n'
  . 'FROM polls\n'
  . 'WHERE status = "open" AND result_due_at IS NOT NULL AND result_due_at <= ?\n'
  . 'ORDER BY result_due_at ASC\n'
  . 'LIMIT ' . (int)$batch,
    [$nowUtc->format('Y-m-d H:i:s')]
)->fetchAll(PDO::FETCH_ASSOC);

if (!$polls) {
    echo "[end_polls] No hay encuestas para cerrar.\n";
    exit(0);
}

$closed = 0; $paidPolls = 0; $skippedNoWinner = 0;

foreach ($polls as $poll) {
    $pollId     = (int)$poll['id'];
    $type       = strtolower((string)$poll['type']);
    $entryCost  = (float)($poll['entry_cost'] ?? 0.0);
    $winner     = strtoupper((string)$poll['winner']);

    // Cerrar encuesta
    db_run('UPDATE polls SET status = "closed" WHERE id = ? AND status = "open"', [$pollId]);
    $closed++;

    // Payouts sólo si es pagada y tiene ganador
    if ($type !== 'paid') {
        continue;
    }

    if (!in_array($winner, ['A','B'], true)) {
        $skippedNoWinner++;
        // Auditoría: cerrado sin winner
        @db_run('INSERT INTO audit_logs (action, actor_id, payload_json, created_at) VALUES (?,?,?,?)', [
            'poll_closed_no_winner',
            (int)$poll['creator_id'],
            json_encode(['poll_id' => $pollId], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            $nowUtc->format('Y-m-d H:i:s'),
        ]);
        continue;
    }

    // Contar ganadores y perdedores (pagados)
    $winnersCount = (int)db_one('SELECT COUNT(1) FROM poll_entries WHERE poll_id = ? AND choice = ? AND paid = 1', [$pollId, $winner]);
    $loserChoice  = $winner === 'A' ? 'B' : 'A';
    $losersCount  = (int)db_one('SELECT COUNT(1) FROM poll_entries WHERE poll_id = ? AND choice = ? AND paid = 1', [$pollId, $loserChoice]);

    if ($winnersCount <= 0) {
        // Nada que pagar
        @db_run('INSERT INTO audit_logs (action, actor_id, payload_json, created_at) VALUES (?,?,?,?)', [
            'poll_liquidation_skipped_no_winners',
            (int)$poll['creator_id'],
            json_encode(['poll_id' => $pollId], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            $nowUtc->format('Y-m-d H:i:s'),
        ]);
        continue;
    }

    $losersPot         = $losersCount * $entryCost;
    $losersPotAfterFee = $losersPot * (1.0 - ($feePercent / 100.0));
    $share             = $winnersCount > 0 ? ($losersPotAfterFee / $winnersCount) : 0.0;
    $perWinner         = ($includeStake ? $entryCost : 0.0) + $share;
    $amountStore       = round($perWinner, 6);

    try {
        db_tx(function () use ($pollId, $winner, $amountStore, $nowUtc) {
            // Insertar payouts faltantes
            db_run(
                'INSERT INTO poll_payouts (poll_id, user_id, amount_simulated, paid_at)\n'
              . 'SELECT e.poll_id, e.user_id, ?, ? FROM poll_entries e\n'
              . 'LEFT JOIN poll_payouts p ON p.poll_id = e.poll_id AND p.user_id = e.user_id\n'
              . 'WHERE e.poll_id = ? AND e.choice = ? AND e.paid = 1 AND p.id IS NULL',
                [
                    $amountStore,
                    $nowUtc->format('Y-m-d H:i:s'),
                    $pollId,
                    $winner,
                ]
            );

            // Asegurar actualización de todos los ganadores
            db_run(
                'UPDATE poll_payouts p\n'
              . 'JOIN poll_entries e ON e.poll_id = p.poll_id AND e.user_id = p.user_id\n'
              . 'SET p.amount_simulated = ?, p.paid_at = ?\n'
              . 'WHERE p.poll_id = ? AND e.choice = ? AND e.paid = 1',
                [
                    $amountStore,
                    $nowUtc->format('Y-m-d H:i:s'),
                    $pollId,
                    $winner,
                ]
            );

            // Auditoría
            @db_run('INSERT INTO audit_logs (action, actor_id, payload_json, created_at) VALUES (?,?,?,?)', [
                'poll_liquidation_cron',
                (int)db_one('SELECT creator_id FROM polls WHERE id = ? LIMIT 1', [$pollId]) ?: 0,
                json_encode([
                    'poll_id'    => $pollId,
                    'winner'     => $winner,
                    'per_winner' => $amountStore,
                ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                $nowUtc->format('Y-m-d H:i:s'),
            ]);
        });
        $paidPolls++;
    } catch (Throwable $e) {
        error_log('[end_polls] error liquidando poll ' . $pollId . ': ' . $e->getMessage());
        @db_run('INSERT INTO audit_logs (action, actor_id, payload_json, created_at) VALUES (?,?,?,?)', [
            'poll_liquidation_error',
            (int)$poll['creator_id'],
            json_encode(['poll_id' => $pollId, 'error' => $e->getMessage()], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            $nowUtc->format('Y-m-d H:i:s'),
        ]);
    }
}

echo sprintf(
    "[end_polls] Cerradas: %d | Liquidadas: %d | Sin ganador: %d | %s UTC\n",
    $closed,
    $paidPolls,
    $skippedNoWinner,
    $nowUtc->format('Y-m-d H:i:s')
);
