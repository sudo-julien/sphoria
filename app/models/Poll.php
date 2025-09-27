<?php
declare(strict_types=1);

/**
 * CoinSphere – Poll Model (Fase 1)
 *
 * Ubicación: /app/models/Poll.php
 * Dependencias: bootstrap.php (config), db.php (helpers), helpers.php (utils)
 * - db_*: db_row(), db_all(), db_one(), db_exec(), db_run(), db_tx()
 * - utils: now_utc()
 */

namespace App\Models;

use RuntimeException;

class Poll
{
    public int $id;
    public int $creator_id;           // user id (Creator/Admin)
    public ?int $community_id = null; // opcional
    public string $question;
    public string $opt_a;
    public string $opt_b;
    public string $type = 'free';     // free|paid
    public float $entry_cost = 0.0;   // simulado (solo paid)
    public ?string $entry_window_ends_at = null; // UTC – hasta cuándo se puede entrar
    public ?string $result_due_at = null;        // UTC – fecha objetivo de resultado
    public ?string $winner = null;    // 'A'|'B'|null
    public string $status = 'open';   // open|closed
    public string $created_at;        // UTC

    /* =============================
     * Hydratación
     * ============================= */
    public static function fromRow(array $row): self
    {
        $p = new self();
        $p->id                    = (int)$row['id'];
        $p->creator_id            = (int)$row['creator_id'];
        $p->community_id          = $row['community_id'] !== null ? (int)$row['community_id'] : null;
        $p->question              = (string)$row['question'];
        $p->opt_a                 = (string)$row['opt_a'];
        $p->opt_b                 = (string)$row['opt_b'];
        $p->type                  = (string)$row['type'];
        $p->entry_cost            = (float)$row['entry_cost'];
        $p->entry_window_ends_at  = $row['entry_window_ends_at'] !== null ? (string)$row['entry_window_ends_at'] : null;
        $p->result_due_at         = $row['result_due_at'] !== null ? (string)$row['result_due_at'] : null;
        $p->winner                = $row['winner'] !== null ? (string)$row['winner'] : null;
        $p->status                = (string)$row['status'];
        $p->created_at            = (string)$row['created_at'];
        return $p;
    }

    public static function find(int $id): ?self
    {
        $row = db_row('SELECT * FROM polls WHERE id = ?', [$id]);
        return $row ? self::fromRow($row) : null;
    }

    /* =============================
     * Creación / Edición
     * ============================= */

    /**
     * Crea una encuesta. Para type=paid, si no pasas entry_cost toma default de plans.php (polls.default_paid_cost).
     * @param array{creator_id:int, question:string, opt_a:string, opt_b:string, type?:string, entry_cost?:float|null, community_id?:int|null, entry_window_ends_at?:string|null, result_due_at?:string|null} $data
     */
    public static function create(array $data): self
    {
        $creator_id = (int)$data['creator_id'];
        $q = trim((string)$data['question']);
        $a = trim((string)$data['opt_a']);
        $b = trim((string)$data['opt_b']);
        if ($q === '' || $a === '' || $b === '') {
            throw new RuntimeException('Pregunta y opciones no pueden estar vacías.');
        }
        if (mb_strlen($q) > 240) {
            throw new RuntimeException('Pregunta demasiado larga (máx 240).');
        }
        $type = isset($data['type']) && strtolower((string)$data['type']) === 'paid' ? 'paid' : 'free';
        $entry_cost = (float)($data['entry_cost'] ?? 0);
        if ($type === 'paid' && $entry_cost <= 0) {
            $entry_cost = (float)(config('plans.polls.default_paid_cost') ?? 10.0);
        }
        $community_id = array_key_exists('community_id', $data)
            ? ($data['community_id'] !== null ? (int)$data['community_id'] : null)
            : null;
        $entry_window_ends_at = $data['entry_window_ends_at'] ?? null; // 'Y-m-d H:i:s' UTC
        $result_due_at        = $data['result_due_at'] ?? null;        // 'Y-m-d H:i:s' UTC

        $now = now_utc();
        db_exec('INSERT INTO polls (creator_id, community_id, question, opt_a, opt_b, type, entry_cost, entry_window_ends_at, result_due_at, winner, status, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, "open", ?)', [
            $creator_id,
            $community_id,
            $q,
            $a,
            $b,
            $type,
            $entry_cost,
            $entry_window_ends_at,
            $result_due_at,
            $now,
        ]);
        $id = (int)db_one('SELECT LAST_INSERT_ID()');
        $row = db_row('SELECT * FROM polls WHERE id = ?', [$id]);
        if (!$row) throw new RuntimeException('No se pudo crear la encuesta.');
        return self::fromRow($row);
    }

    /**
     * Edita campos de redacción y tiempos sólo cuando la encuesta no tiene entradas.
     * @param array{question?:string,opt_a?:string,opt_b?:string,entry_window_ends_at?:string|null,result_due_at?:string|null} $data
     */
    public function updateInfo(array $data): bool
    {
        if ($this->entriesCountTotal() > 0) {
            throw new RuntimeException('No se puede editar una encuesta con entradas.');
        }
        $fields = [];
        $params = [];
        if (array_key_exists('question', $data)) {
            $q = trim((string)$data['question']);
            if ($q === '' || mb_strlen($q) > 240) throw new RuntimeException('Pregunta inválida.');
            $fields[] = 'question = ?';
            $params[] = $q;
            $this->question = $q;
        }
        if (array_key_exists('opt_a', $data)) {
            $a = trim((string)$data['opt_a']);
            if ($a === '') throw new RuntimeException('Opción A inválida.');
            $fields[] = 'opt_a = ?';
            $params[] = $a;
            $this->opt_a = $a;
        }
        if (array_key_exists('opt_b', $data)) {
            $b = trim((string)$data['opt_b']);
            if ($b === '') throw new RuntimeException('Opción B inválida.');
            $fields[] = 'opt_b = ?';
            $params[] = $b;
            $this->opt_b = $b;
        }
        if (array_key_exists('entry_window_ends_at', $data)) {
            $fields[] = 'entry_window_ends_at = ?';
            $params[] = $data['entry_window_ends_at'];
            $this->entry_window_ends_at = $data['entry_window_ends_at'];
        }
        if (array_key_exists('result_due_at', $data)) {
            $fields[] = 'result_due_at = ?';
            $params[] = $data['result_due_at'];
            $this->result_due_at = $data['result_due_at'];
        }
        if (!$fields) return true;
        $params[] = $this->id;
        $sql = 'UPDATE polls SET '.implode(', ', $fields).' WHERE id = ?';
        db_exec($sql, $params);
        return true;
    }

    /* =============================
     * Entradas (votes)
     * ============================= */

    public function isOpenForEntries(): bool
    {
        if ($this->status !== 'open') return false;
        if ($this->entry_window_ends_at === null) return true;
        return time() < strtotime($this->entry_window_ends_at);
    }

    public function userHasEntry(int $userId): bool
    {
        return (bool)db_one('SELECT 1 FROM poll_entries WHERE poll_id = ? AND user_id = ?', [$this->id, $userId]);
    }

    /**
     * Crea una entrada (gratis o pagada según $paid). Único por usuario.
     * @return array{ok:bool, created:bool, reason?:string}
     */
    public function createEntry(int $userId, string $choice, bool $paid = false): array
    {
        if (!$this->isOpenForEntries()) {
            return ['ok' => false, 'created' => false, 'reason' => 'Cerrada para entradas'];
        }
        $choice = strtoupper($choice) === 'B' ? 'B' : 'A';
        if ($this->userHasEntry($userId)) {
            return ['ok' => true, 'created' => false];
        }
        // Si es de pago, normalmente este método será invocado desde /api/pay_poll_entry.php con $paid=true
        if ($this->type === 'paid' && !$paid) {
            // Permitimos creación no pagada, pero marcada como 0; la API de pago puede actualizar luego
            // Si prefieres bloquear, cambia a return ['ok'=>false,...]
        }
        db_exec('INSERT INTO poll_entries (poll_id, user_id, choice, paid, created_at) VALUES (?, ?, ?, ?, ?)', [
            $this->id, $userId, $choice, $paid ? 1 : 0, now_utc()
        ]);
        return ['ok' => true, 'created' => true];
    }

    public function markUserEntryPaid(int $userId): void
    {
        db_exec('UPDATE poll_entries SET paid = 1 WHERE poll_id = ? AND user_id = ?', [$this->id, $userId]);
    }

    public function entriesCountTotal(): int
    {
        return (int)db_one('SELECT COUNT(*) FROM poll_entries WHERE poll_id = ?', [$this->id]);
    }

    /** @return array{A:int,B:int,total:int,paid:int} */
    public function entriesBreakdown(): array
    {
        $a = (int)db_one('SELECT COUNT(*) FROM poll_entries WHERE poll_id = ? AND choice = "A"', [$this->id]);
        $b = (int)db_one('SELECT COUNT(*) FROM poll_entries WHERE poll_id = ? AND choice = "B"', [$this->id]);
        $paid = (int)db_one('SELECT COUNT(*) FROM poll_entries WHERE poll_id = ? AND paid = 1', [$this->id]);
        return ['A' => $a, 'B' => $b, 'total' => $a + $b, 'paid' => $paid];
    }

    /* =============================
     * Cierre y liquidación (simulado)
     * ============================= */

    public function close(string $winner): void
    {
        $winner = strtoupper($winner) === 'B' ? 'B' : 'A';
        db_exec('UPDATE polls SET status = "closed", winner = ? WHERE id = ?', [$winner, $this->id]);
        $this->status = 'closed';
        $this->winner = $winner;
    }

    /**
     * Calcula y genera payouts simulados para los ganadores (solo encuestas pagadas).
     * Reparto: los ganadores se reparten por partes iguales el monto de los perdedores.
     * No incluye devolución de stake a ganadores (según tu especificación: "ganan el dinero de los que perdieron").
     *
     * Devuelve resumen con montos.
     * @return array{total_paid_entries:int, winners:int, losers:int, pool_winners:float, pool_losers:float, amount_each?:float}
     */
    public function settlePayouts(): array
    {
        if ($this->status !== 'closed' || ($this->winner !== 'A' && $this->winner !== 'B')) {
            throw new RuntimeException('La encuesta debe estar cerrada y con ganador para liquidar.');
        }
        if ($this->type !== 'paid') {
            return [
                'total_paid_entries' => $this->entriesCountTotal(),
                'winners' => 0,
                'losers' => 0,
                'pool_winners' => 0.0,
                'pool_losers' => 0.0,
            ];
        }

        return db_tx(function () {
            // Bloquear potencial doble liquidación: verifica si ya hay payouts
            $existing = (int)db_one('SELECT COUNT(*) FROM poll_payouts WHERE poll_id = ?', [$this->id]);
            if ($existing > 0) {
                // Ya liquidadas – devuelve sumario actual
                $winners = (int)db_one('SELECT COUNT(*) FROM poll_payouts WHERE poll_id = ?', [$this->id]);
                $amount_each = (float)db_one('SELECT amount_simulated FROM poll_payouts WHERE poll_id = ? LIMIT 1', [$this->id]);
                $paidEntries = (int)db_one('SELECT COUNT(*) FROM poll_entries WHERE poll_id = ? AND paid = 1', [$this->id]);
                $losers = max(0, $paidEntries - $winners);
                return [
                    'total_paid_entries' => $paidEntries,
                    'winners' => $winners,
                    'losers' => $losers,
                    'pool_winners' => $amount_each * $winners,
                    'pool_losers' => $amount_each * $winners, // aproximado; ya repartido
                    'amount_each' => $amount_each,
                ];
            }

            $paidEntries = (int)db_one('SELECT COUNT(*) FROM poll_entries WHERE poll_id = ? AND paid = 1', [$this->id]);
            if ($paidEntries === 0) {
                return [
                    'total_paid_entries' => 0,
                    'winners' => 0,
                    'losers' => 0,
                    'pool_winners' => 0.0,
                    'pool_losers' => 0.0,
                ];
            }

            $winners = (int)db_one('SELECT COUNT(*) FROM poll_entries WHERE poll_id = ? AND paid = 1 AND choice = ?', [$this->id, $this->winner]);
            $losers  = (int)db_one('SELECT COUNT(*) FROM poll_entries WHERE poll_id = ? AND paid = 1 AND choice <> ?', [$this->id, $this->winner]);

            $pool_total = $paidEntries * $this->entry_cost; // todo el stake pagado
            $pool_winners = $winners * $this->entry_cost;
            $pool_losers  = $losers  * $this->entry_cost;

            if ($winners === 0 || $pool_losers <= 0) {
                // Si no hay ganadores o no hay perdedores, no hay reparto (o 0 por cabeza)
                return [
                    'total_paid_entries' => $paidEntries,
                    'winners' => $winners,
                    'losers' => $losers,
                    'pool_winners' => $pool_winners,
                    'pool_losers' => $pool_losers,
                    'amount_each' => 0.0,
                ];
            }

            $amount_each = $pool_losers / $winners; // reparto equitativo del pozo perdedor

            // Generar payouts (uno por ganador)
            $winnerRows = db_all('SELECT user_id FROM poll_entries WHERE poll_id = ? AND paid = 1 AND choice = ?', [$this->id, $this->winner]);
            foreach ($winnerRows as $wr) {
                db_exec('INSERT INTO poll_payouts (poll_id, user_id, amount_simulated, paid_at) VALUES (?, ?, ?, NULL)', [
                    $this->id,
                    (int)$wr['user_id'],
                    $amount_each,
                ]);
            }

            return [
                'total_paid_entries' => $paidEntries,
                'winners' => $winners,
                'losers' => $losers,
                'pool_winners' => $pool_winners,
                'pool_losers' => $pool_losers,
                'amount_each' => $amount_each,
            ];
        });
    }

    /* =============================
     * Payouts (helpers)
     * ============================= */

    /** @return array<int,array{user_id:int,amount:float,paid_at:?string}> */
    public function payouts(): array
    {
        $rows = db_all('SELECT user_id, amount_simulated AS amount, paid_at FROM poll_payouts WHERE poll_id = ? ORDER BY user_id', [$this->id]);
        return array_map(fn($r) => [
            'user_id' => (int)$r['user_id'],
            'amount'  => (float)$r['amount'],
            'paid_at' => $r['paid_at'] !== null ? (string)$r['paid_at'] : null,
        ], $rows);
    }

    public function markUserPayoutPaid(int $userId): void
    {
        db_exec('UPDATE poll_payouts SET paid_at = ? WHERE poll_id = ? AND user_id = ?', [now_utc(), $this->id, $userId]);
    }

    /* =============================
     * Listados / Búsqueda
     * ============================= */

    /** @return self[] */
    public static function latest(int $limit = 30, ?int $communityId = null, ?string $status = null): array
    {
        $sql = 'SELECT * FROM polls WHERE 1=1';
        $params = [];
        if ($communityId !== null) { $sql .= ' AND community_id = ?'; $params[] = $communityId; }
        if ($status !== null) { $sql .= ' AND status = ?'; $params[] = $status; }
        $sql .= ' ORDER BY id DESC LIMIT ?';
        $params[] = $limit;
        $rows = db_all($sql, $params);
        return array_map([self::class, 'fromRow'], $rows);
    }

    /** @return self[] */
    public static function openNow(int $limit = 50): array
    {
        $now = now_utc();
        $rows = db_all('SELECT * FROM polls WHERE status = "open" AND (entry_window_ends_at IS NULL OR entry_window_ends_at > ?) ORDER BY id DESC LIMIT ?', [
            $now,
            $limit,
        ]);
        return array_map([self::class, 'fromRow'], $rows);
    }

    /**
     * Cierra automáticamente encuestas cuya ventana de entrada terminó y ya tienen ganador.
     * Útil para cron si en algún flujo ya se estableció el ganador (manual/externo) y sólo falta cerrar.
     * @return int número de encuestas cerradas
     */
    public static function autoCloseReady(): int
    {
        $now = now_utc();
        $rows = db_all('SELECT id FROM polls WHERE status = "open" AND winner IS NOT NULL AND (entry_window_ends_at IS NULL OR entry_window_ends_at <= ?)', [$now]);
        $count = 0;
        foreach ($rows as $r) {
            db_exec('UPDATE polls SET status = "closed" WHERE id = ?', [$r['id']]);
            $count++;
        }
        return $count;
    }

    /* =============================
     * Utilidades
     * ============================= */

    public function isOwnedBy(int $userId): bool
    {
        return $this->creator_id === $userId;
    }

    public function toPublicArray(): array
    {
        $break = $this->entriesBreakdown();
        return [
            'id' => $this->id,
            'creator_id' => $this->creator_id,
            'community_id' => $this->community_id,
            'question' => $this->question,
            'opt_a' => $this->opt_a,
            'opt_b' => $this->opt_b,
            'type' => $this->type,
            'entry_cost' => $this->entry_cost,
            'entry_window_ends_at' => $this->entry_window_ends_at,
            'result_due_at' => $this->result_due_at,
            'winner' => $this->winner,
            'status' => $this->status,
            'created_at' => $this->created_at,
            'entries' => $break,
        ];
    }
}
