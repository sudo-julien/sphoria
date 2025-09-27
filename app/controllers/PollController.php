<?php
declare(strict_types=1);

namespace App\Controllers;

class PollController
{
    /**
     * GET /polls
     * Listado con filtros (?q=, ?type=free|paid, ?status=open|closed, ?community_id).
     */
    public function index()
    {
        [$page, $per, $offset, $limit] = paginate(20);

        $wheres = ['1=1'];
        $params = [];

        if (!empty($_GET['q'])) {
            $q = '%' . trim((string)$_GET['q']) . '%';
            $wheres[] = '(p.question LIKE ? OR p.opt_a LIKE ? OR p.opt_b LIKE ?)';
            $params[] = $q; $params[] = $q; $params[] = $q;
        }

        if (!empty($_GET['type']) && in_array($_GET['type'], ['free','paid'], true)) {
            $wheres[] = 'p.type = ?'; $params[] = $_GET['type'];
        }

        if (!empty($_GET['status']) && in_array($_GET['status'], ['open','closed'], true)) {
            $wheres[] = 'p.status = ?'; $params[] = $_GET['status'];
        }

        if (!empty($_GET['community_id']) && ctype_digit((string)$_GET['community_id'])) {
            $wheres[] = 'p.community_id = ?'; $params[] = (int)$_GET['community_id'];
        }

        $rows = db_all(
            "SELECT p.id, p.question, p.opt_a, p.opt_b, p.type, p.entry_cost, p.entry_window_ends_at,
                    p.result_due_at, p.winner, p.status, p.created_at,
                    u.username AS creator_username, u.avatar AS creator_avatar
               FROM polls p
               JOIN users u ON u.id = p.creator_id
              WHERE " . implode(' AND ', $wheres) . "
              ORDER BY p.status='open' DESC, p.created_at DESC
              LIMIT ? OFFSET ?",
            array_merge($params, [$limit, $offset])
        );

        return view('polls/list.php', [
            'title' => 'Encuestas',
            'rows'  => $rows,
            'page'  => $page,
            'per'   => $per,
        ]);
    }

    /**
     * GET /polls/{id}
     * Detalle de encuesta, estado, entradas y si el usuario puede votar.
     */
    public function show(int $id)
    {
        $poll = $this->findPoll($id);
        if (!$poll) abort(404, 'Encuesta no encontrada');

        // Contadores por opción
        $counts = db_row(
            'SELECT SUM(choice="A") AS a, SUM(choice="B") AS b
               FROM poll_entries WHERE poll_id=?',
            [$poll['id']]
        );
        $counts = [
            'a' => (int)($counts['a'] ?? 0),
            'b' => (int)($counts['b'] ?? 0),
        ];

        // ¿El usuario ya participó?
        $meId = auth_user_id();
        $myEntry = null;
        if ($meId) {
            $myEntry = db_row('SELECT id, choice, paid FROM poll_entries WHERE poll_id=? AND user_id=?', [$poll['id'], $meId]);
        }

        // Estado temporal
        $nowUtc = new \DateTime('now', new \DateTimeZone('UTC'));
        $entryOpen = $poll['status'] === 'open' && $nowUtc < new \DateTime($poll['entry_window_ends_at'], new \DateTimeZone('UTC'));
        $resultDue = new \DateTime($poll['result_due_at'], new \DateTimeZone('UTC'));

        // ¿Controles admin/creator?
        $me = current_user();
        $canManage = $me && ($me['role'] === 'admin' || (int)$me['id'] === (int)$poll['creator_id'] || $this->isCreator($me));

        // Payouts (si está cerrada)
        $payouts = [];
        if ($poll['status'] === 'closed') {
            $payouts = db_all(
                'SELECT pp.user_id, u.username, pp.amount_simulated, pp.paid_at
                   FROM poll_payouts pp
                   JOIN users u ON u.id = pp.user_id
                  WHERE pp.poll_id = ?
                  ORDER BY pp.amount_simulated DESC, u.username',
                [$poll['id']]
            );
        }

        return view('polls/show.php', [
            'title'      => $poll['question'],
            'poll'       => $poll,
            'counts'     => $counts,
            'myEntry'    => $myEntry,
            'entryOpen'  => $entryOpen,
            'resultDue'  => $resultDue,
            'canManage'  => $canManage,
            'payouts'    => $payouts,
        ]);
    }

    /**
     * GET /polls/create
     * Formulario de creación. Gratis: cualquier usuario; Pagadas: solo Creator/Admin.
     */
    public function create()
    {
        auth_require();
        return view('polls/create.php', [
            'title' => 'Crear encuesta',
        ]);
    }

    /**
     * POST /polls
     * Crea una encuesta.
     * Campos esperados: question, opt_a, opt_b, type (free|paid), community_id (opcional),
     * entry_cost (solo pagadas), entry_window_ends_at (local tz), result_due_at (local tz).
     */
    public function store()
    {
        auth_require();
        csrf_require_post();

        $me = current_user();
        $question = trim($_POST['question'] ?? '');
        $optA = trim($_POST['opt_a'] ?? '');
        $optB = trim($_POST['opt_b'] ?? '');
        $type = strtolower(trim($_POST['type'] ?? 'free'));
        $community_id = isset($_POST['community_id']) && $_POST['community_id'] !== '' ? (int)$_POST['community_id'] : null;
        $entry_cost = (float)($_POST['entry_cost'] ?? 0);
        $entry_ends_local = trim($_POST['entry_window_ends_at'] ?? '');
        $result_due_local = trim($_POST['result_due_at'] ?? '');

        // Reglas de negocio (con defaults si faltan configs)
        $maxEntryHours = (int)(config('plans.polls.max_entry_window_hours') ?? 72);
        $maxResultDays = (int)(config('plans.polls.max_result_due_days') ?? 14);
        $minPaidCost   = (float)(config('plans.polls.min_paid_cost') ?? 1.0);

        $errors = [];
        if (mb_strlen($question) < 6 || mb_strlen($question) > 180) $errors[] = 'La pregunta debe tener entre 6 y 180 caracteres.';
        if ($optA === '' || $optB === '' || $optA === $optB) $errors[] = 'Debes definir dos opciones distintas (A y B).';
        if (!in_array($type, ['free','paid'], true)) $errors[] = 'Tipo de encuesta inválido.';
        if ($type === 'paid' && !$this->canCreatePaid($me)) $errors[] = 'Solo creadores o administradores pueden crear encuestas pagadas.';
        if ($type === 'paid' && $entry_cost < $minPaidCost) $errors[] = 'El costo de entrada es muy bajo.';

        // Validación de fechas (se asume input en la TZ de la app; se guarda en UTC)
        $tz = new \DateTimeZone(config('app.timezone') ?? 'America/Mexico_City');
        $nowLocal = new \DateTime('now', $tz);

        try {
            $entryEnds = $entry_ends_local ? new \DateTime($entry_ends_local, $tz) : (clone $nowLocal)->modify('+24 hours');
            $resultDue = $result_due_local ? new \DateTime($result_due_local, $tz) : (clone $entryEnds)->modify('+48 hours');
        } catch (\Throwable $e) {
            $errors[] = 'Formato de fecha inválido.';
            $entryEnds = (clone $nowLocal)->modify('+24 hours');
            $resultDue = (clone $entryEnds)->modify('+48 hours');
        }

        if ($entryEnds <= $nowLocal) $errors[] = 'La ventana de entrada debe estar en el futuro.';
        if ($entryEnds > (clone $nowLocal)->modify('+' . $maxEntryHours . ' hours')) $errors[] = 'La ventana de entrada excede el máximo permitido.';
        if ($resultDue <= $entryEnds) $errors[] = 'La fecha de resultado debe ser posterior al cierre de entradas.';
        if ($resultDue > (clone $entryEnds)->modify('+' . $maxResultDays . ' days')) $errors[] = 'La fecha de resultado excede el máximo permitido.';

        // Comunidad (si viene)
        if ($community_id !== null) {
            $exists = (int) db_one('SELECT COUNT(*) FROM communities WHERE id=?', [$community_id]);
            if ($exists === 0) $errors[] = 'La comunidad seleccionada no existe.';
        }

        if (!empty($errors)) {
            flash('error', implode(' ', $errors));
            $_SESSION['_old_poll'] = $_POST;
            return redirect('/polls/create');
        }

        // Convertir a UTC para guardar
        $entryEnds->setTimezone(new \DateTimeZone('UTC'));
        $resultDue->setTimezone(new \DateTimeZone('UTC'));

        db_exec(
            'INSERT INTO polls (creator_id, community_id, question, opt_a, opt_b, type, entry_cost, entry_window_ends_at, result_due_at, winner, status, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, "open", NOW())',
            [
                $me['id'],
                $community_id,
                $question,
                $optA,
                $optB,
                $type,
                $type === 'paid' ? $entry_cost : 0,
                $entryEnds->format('Y-m-d H:i:s'),
                $resultDue->format('Y-m-d H:i:s'),
            ]
        );

        flash('success', 'Encuesta creada.');
        return redirect('/polls');
    }

    /**
     * POST /polls/{id}/enter
     * Entrar/votar en una encuesta. Gratis: registra directamente.
     * Pagadas: redirige al endpoint mock /api/pay_poll_entry.php
     */
    public function enter(int $id)
    {
        auth_require();
        csrf_require_post();

        $poll = $this->findPoll($id);
        if (!$poll || $poll['status'] !== 'open') abort(404);

        $choice = strtoupper(trim($_POST['choice'] ?? ''));
        if (!in_array($choice, ['A','B'], true)) return $this->jsonOrBack(['ok' => false, 'error' => 'Opción inválida.']);

        // ¿Sigue abierta la ventana de entrada?
        $now = new \DateTime('now', new \DateTimeZone('UTC'));
        if ($now >= new \DateTime($poll['entry_window_ends_at'], new \DateTimeZone('UTC'))) {
            return $this->jsonOrBack(['ok' => false, 'error' => 'La ventana de entrada ya cerró.']);
        }

        $meId = auth_user_id();
        $existing = db_row('SELECT id, choice, paid FROM poll_entries WHERE poll_id=? AND user_id=?', [$poll['id'], $meId]);

        if ($poll['type'] === 'free') {
            // Insertar o actualizar elección mientras esté abierta
            if (!$existing) {
                db_exec('INSERT INTO poll_entries (poll_id, user_id, choice, paid, created_at) VALUES (?,?,?,?,NOW())',
                    [$poll['id'], $meId, $choice, 1] // paid=1 por conveniencia (no hay cobro real)
                );
            } else {
                db_exec('UPDATE poll_entries SET choice=?, created_at=NOW() WHERE id=?', [$choice, $existing['id']]);
            }
            return $this->jsonOrBack(['ok' => true, 'type' => 'free', 'choice' => $choice]);
        }

        // Pagadas → redirigir al endpoint mock (hará el insert con paid=1 al “pagar”)
        $qs = '?poll_id=' . urlencode((string)$poll['id']) . '&choice=' . urlencode($choice);
        return redirect('/api/pay_poll_entry.php' . $qs);
    }

    /**
     * POST /polls/{id}/close
     * Cierra una encuesta y (opcional) define el ganador A|B.
     * Solo Admin o el creador (o rol Creator).
     */
    public function close(int $id)
    {
        auth_require();
        csrf_require_post();

        $poll = $this->findPoll($id);
        if (!$poll || $poll['status'] !== 'open') abort(404);

        $me = current_user();
        if (!$this->canManagePoll($poll, $me)) abort(403);

        $winner = strtoupper(trim($_POST['winner'] ?? ''));
        if ($winner !== '' && !in_array($winner, ['A','B'], true)) {
            flash('error', 'Ganador inválido.');
            return redirect('/polls/' . $poll['id']);
        }

        db_exec(
            'UPDATE polls SET status="closed", winner = NULLIF(?, ""), updated_at=NOW() WHERE id=?',
            [$winner, $poll['id']]
        );

        flash('success', 'Encuesta cerrada.');
        return redirect('/polls/' . $poll['id']);
    }

    /**
     * POST /polls/{id}/settle
     * Genera payouts simulados (solo pagadas) según ganador.
     * Reparte por partes iguales el **pozo de perdedores** entre los ganadores.
     * (Si no hay ganadores o no hay perdedores, no crea payouts.)
     */
    public function settle(int $id)
    {
        auth_require();
        csrf_require_post();

        $poll = $this->findPoll($id);
        if (!$poll || $poll['status'] !== 'closed') abort(404);

        $me = current_user();
        if (!$this->canManagePoll($poll, $me)) abort(403);

        if ($poll['type'] !== 'paid') {
            flash('error', 'Solo se liquidan encuestas pagadas.');
            return redirect('/polls/' . $poll['id']);
        }

        if (!in_array($poll['winner'], ['A','B'], true)) {
            flash('error', 'Define un ganador antes de liquidar.');
            return redirect('/polls/' . $poll['id']);
        }

        $created = $this->settlePayouts($poll);
        if ($created === 0) {
            flash('warning', 'No se generaron payouts (sin ganadores o sin perdedores).');
        } else {
            flash('success', "Payouts generados: {$created}.");
        }
        return redirect('/polls/' . $poll['id']);
    }

    /* =============================== Helpers =============================== */

    private function findPoll(int $id): ?array
    {
        $row = db_row(
            'SELECT p.*, u.username AS creator_username
               FROM polls p
               JOIN users u ON u.id = p.creator_id
              WHERE p.id = ?',
            [$id]
        );
        return $row ?: null;
    }

    private function canCreatePaid(array $user): bool
    {
        return $user['role'] === 'admin' || $this->isCreator($user);
    }

    private function canManagePoll(array $poll, array $user): bool
    {
        return $user['role'] === 'admin' || (int)$user['id'] === (int)$poll['creator_id'] || $this->isCreator($user);
    }

    private function isCreator(array $user): bool
    {
        // Campo booleano "creator" o role adicional segun tu esquema
        return !empty($user['creator']) || ($user['role'] ?? '') === 'creator';
    }

    /**
     * Cálculo de payouts simulados:
     * - Total perdedores = entradas de la opción NO ganadora.
     * - Pozo = perdedores * entry_cost.
     * - Cada ganador recibe: pozo / ganadores (a partes iguales).
     * - Si no hay ganadores o no hay perdedores → 0 payouts.
     *
     * Nota: En este modelo **no** devolvemos la apuesta original al ganador
     * (puedes cambiarlo sumando entry_cost a cada pago si lo deseas).
     */
    private function settlePayouts(array $poll): int
    {
        if ($poll['type'] !== 'paid' || !in_array($poll['winner'], ['A','B'], true)) return 0;

        $winnerOpt = $poll['winner'];
        $loserOpt  = $winnerOpt === 'A' ? 'B' : 'A';

        // ¿Ya existen payouts?
        $already = (int) db_one('SELECT COUNT(*) FROM poll_payouts WHERE poll_id=?', [$poll['id']]);
        if ($already > 0) return 0;

        $entryCost = (float)$poll['entry_cost'];

        // Conteos
        $counts = db_row(
            'SELECT SUM(choice="A") AS a, SUM(choice="B") AS b FROM poll_entries WHERE poll_id=? AND paid=1',
            [$poll['id']]
        );
        $winnersCount = (int)($counts[strtolower($winnerOpt)] ?? 0);
        $losersCount  = (int)($counts[strtolower($loserOpt)]  ?? 0);

        if ($winnersCount === 0 || $losersCount === 0) return 0;

        $pot = $losersCount * $entryCost;
        $perWinner = $winnersCount > 0 ? ($pot / $winnersCount) : 0.0;

        // Crear payouts
        $winners = db_all(
            'SELECT user_id FROM poll_entries WHERE poll_id=? AND choice=? AND paid=1',
            [$poll['id'], $winnerOpt]
        );

        $created = 0;
        db_tx(function () use ($winners, $perWinner, $poll, &$created) {
            foreach ($winners as $w) {
                db_exec(
                    'INSERT INTO poll_payouts (poll_id, user_id, amount_simulated, paid_at)
                     VALUES (?, ?, ?, NULL)',
                    [$poll['id'], $w['user_id'], round($perWinner, 6)]
                );
                $created++;
            }
        });

        return $created;
    }

    private function wantsJson(): bool
    {
        $h = $_SERVER['HTTP_ACCEPT'] ?? '';
        $xhr = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
        return str_contains($h, 'application/json') || strcasecmp($xhr, 'XMLHttpRequest') === 0;
    }

    private function jsonOrBack(array $payload)
    {
        if ($this->wantsJson()) return json($payload);

        if (($payload['ok'] ?? false) === true) {
            flash('success', $payload['msg'] ?? 'Acción realizada.');
        } else {
            flash('error', $payload['error'] ?? 'No se pudo completar la acción.');
        }

        $ref = $_SERVER['HTTP_REFERER'] ?? '/polls';
        $url = parse_url($ref);
        $safe = $ref && isset($url['path']) ? $url['path'] . (isset($url['query']) ? '?' . $url['query'] : '') : '/polls';
        return redirect($safe);
    }
}
