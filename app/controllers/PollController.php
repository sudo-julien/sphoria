<?php
declare(strict_types=1);

namespace App\Controllers;

class PollController
{
    /**
     * GET /polls
     * Lista todas las encuestas activas
     */
    public function index()
    {
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = 12;
        $offset = ($page - 1) * $limit;

        $polls = db_all(
            'SELECT p.id, p.question, p.option_a, p.option_b, p.type, p.votes_a, p.votes_b, 
                    p.total_bets, p.ends_at, p.status, p.created_at,
                    u.username, u.avatar, u.verified, u.membership,
                    c.title as community_title, c.slug as community_slug
             FROM polls p
             JOIN posts po ON po.id = p.post_id
             JOIN users u ON u.id = po.user_id
             LEFT JOIN communities c ON c.id = po.community_id
             WHERE p.status = "active"
             ORDER BY p.created_at DESC
             LIMIT ? OFFSET ?',
            [$limit, $offset]
        );

        return view('polls/index.php', [
            'title' => 'Encuestas',
            'polls' => $polls,
            'page' => $page
        ]);
    }

    /**
     * POST /polls/{id}/vote
     * Votar en una encuesta
     */
    public function vote(string $id)
    {
        auth_require();
        csrf_require_post();

        $userId = auth_user_id();
        $option = $_POST['option'] ?? '';
        $betAmount = (float)($_POST['bet_amount'] ?? 0);

        if (!in_array($option, ['A', 'B'])) {
            return json_response(['error' => 'Opción inválida'], 400);
        }

        // Obtener encuesta
        $poll = db_row(
            "SELECT p.*, po.title as post_title, po.user_id as post_author_id
             FROM polls p
             JOIN posts po ON po.id = p.post_id
             WHERE p.id = ? AND p.status = 'active'",
            [$id]
        );

        if (!$poll) {
            return json_response(['error' => 'Encuesta no encontrada'], 404);
        }

        // Verificar que no haya expirado
        if ($poll['ends_at'] && strtotime($poll['ends_at']) <= time()) {
            return json_response(['error' => 'La encuesta ha expirado'], 400);
        }

        // Verificar si ya votó
        $existingVote = db_row(
            "SELECT id, option, bet_amount FROM poll_votes WHERE poll_id = ? AND user_id = ?",
            [$id, $userId]
        );

        if ($existingVote) {
            return json_response(['error' => 'Ya has votado en esta encuesta'], 400);
        }

        // Para encuestas pagas, validar apuesta
        if ($poll['type'] === 'paid') {
            if ($betAmount <= 0) {
                return json_response(['error' => 'Debes apostar una cantidad válida'], 400);
            }

            // Verificar balance de usuario (implementar según sistema de tokens)
            $userBalance = $this->getUserTokenBalance($userId);
            if ($userBalance < $betAmount) {
                return json_response(['error' => 'Balance insuficiente'], 400);
            }
        }

        try {
            // Registrar voto
            db_exec(
                "INSERT INTO poll_votes (poll_id, user_id, option, bet_amount, created_at) 
                 VALUES (?, ?, ?, ?, ?)",
                [$id, $userId, $option, $betAmount, now_utc()]
            );

            // Actualizar conteos
            $votesField = $option === 'A' ? 'votes_a' : 'votes_b';
            db_exec("UPDATE polls SET {$votesField} = {$votesField} + 1 WHERE id = ?", [$id]);

            // Si es apuesta, bloquear tokens
            if ($poll['type'] === 'paid' && $betAmount > 0) {
                $this->lockUserTokens($userId, $betAmount, $id);
            }

            // Obtener nuevos porcentajes
            $updatedPoll = db_row("SELECT votes_a, votes_b FROM polls WHERE id = ?", [$id]);
            $totalVotes = $updatedPoll['votes_a'] + $updatedPoll['votes_b'];
            
            $percentA = $totalVotes > 0 ? round(($updatedPoll['votes_a'] / $totalVotes) * 100, 1) : 0;
            $percentB = $totalVotes > 0 ? round(($updatedPoll['votes_b'] / $totalVotes) * 100, 1) : 0;

            return json_response([
                'success' => true,
                'message' => 'Voto registrado exitosamente',
                'votes_a' => $updatedPoll['votes_a'],
                'votes_b' => $updatedPoll['votes_b'],
                'percent_a' => $percentA,
                'percent_b' => $percentB
            ]);

        } catch (Exception $e) {
            error_log("Error voting in poll: " . $e->getMessage());
            return json_response(['error' => 'Error al registrar voto'], 500);
        }
    }

    /**
     * POST /polls/{id}/end
     * Finalizar encuesta y distribuir recompensas
     */
    public function end(string $id)
    {
        auth_require();
        csrf_require_post();

        $userId = auth_user_id();

        // Obtener encuesta
        $poll = db_row(
            "SELECT p.*, po.user_id as post_author_id
             FROM polls p
             JOIN posts po ON po.id = p.post_id
             WHERE p.id = ? AND p.status = 'active'",
            [$id]
        );

        if (!$poll) {
            return json_response(['error' => 'Encuesta no encontrada'], 404);
        }

        // Solo el autor del post puede finalizar
        if ($poll['post_author_id'] !== $userId) {
            return json_response(['error' => 'No tienes permisos para finalizar esta encuesta'], 403);
        }

        try {
            // Marcar como finalizada
            db_exec("UPDATE polls SET status = 'ended', ended_at = ? WHERE id = ?", [now_utc(), $id]);

            // Si es encuesta paga, distribuir recompensas
            if ($poll['type'] === 'paid') {
                $this->distributeRewards($id);
            }

            return json_response([
                'success' => true,
                'message' => 'Encuesta finalizada exitosamente'
            ]);

        } catch (Exception $e) {
            error_log("Error ending poll: " . $e->getMessage());
            return json_response(['error' => 'Error al finalizar encuesta'], 500);
        }
    }

    /**
     * GET /polls/{id}/results
     * Obtener resultados de encuesta
     */
    public function results(string $id)
    {
        $poll = db_row(
            "SELECT p.*, po.title as post_title, u.username as post_author
             FROM polls p
             JOIN posts po ON po.id = p.post_id
             JOIN users u ON u.id = po.user_id
             WHERE p.id = ?",
            [$id]
        );

        if (!$poll) {
            return abort(404);
        }

        // Obtener votos detallados
        $votes = db_all(
            "SELECT pv.option, pv.bet_amount, pv.created_at, u.username, u.avatar
             FROM poll_votes pv
             JOIN users u ON u.id = pv.user_id
             WHERE pv.poll_id = ?
             ORDER BY pv.created_at DESC",
            [$id]
        );

        // Calcular estadísticas
        $totalVotes = $poll['votes_a'] + $poll['votes_b'];
        $totalBets = array_sum(array_column($votes, 'bet_amount'));
        
        $percentA = $totalVotes > 0 ? round(($poll['votes_a'] / $totalVotes) * 100, 1) : 0;
        $percentB = $totalVotes > 0 ? round(($poll['votes_b'] / $totalVotes) * 100, 1) : 0;

        return view('polls/results.php', [
            'title' => 'Resultados de Encuesta',
            'poll' => $poll,
            'votes' => $votes,
            'stats' => [
                'total_votes' => $totalVotes,
                'total_bets' => $totalBets,
                'percent_a' => $percentA,
                'percent_b' => $percentB
            ]
        ]);
    }

    /**
     * Distribuir recompensas de encuesta
     */
    private function distributeRewards(string $pollId): void
    {
        // Obtener todos los votos
        $votes = db_all(
            "SELECT user_id, option, bet_amount 
             FROM poll_votes 
             WHERE poll_id = ?",
            [$pollId]
        );

        if (empty($votes)) {
            return;
        }

        // Determinar opción ganadora
        $poll = db_row("SELECT votes_a, votes_b FROM polls WHERE id = ?", [$pollId]);
        $winningOption = $poll['votes_a'] > $poll['votes_b'] ? 'A' : 'B';
        
        // Separar ganadores y perdedores
        $winners = array_filter($votes, fn($vote) => $vote['option'] === $winningOption);
        $losers = array_filter($votes, fn($vote) => $vote['option'] !== $winningOption);

        $totalLoserBets = array_sum(array_column($losers, 'bet_amount'));
        $totalWinnerBets = array_sum(array_column($winners, 'bet_amount'));

        if ($totalLoserBets > 0) {
            // Distribuir 90% a ganadores, 10% a perdedores
            $winnerPool = $totalLoserBets * 0.9;
            $loserPool = $totalLoserBets * 0.1;

            // Distribuir entre ganadores proporcionalmente
            foreach ($winners as $winner) {
                $proportion = $totalWinnerBets > 0 ? $winner['bet_amount'] / $totalWinnerBets : 1 / count($winners);
                $reward = $winnerPool * $proportion;
                
                $this->addUserTokens($winner['user_id'], $reward, "Recompensa de encuesta ganadora #{$pollId}");
            }

            // Devolver 10% a perdedores
            foreach ($losers as $loser) {
                $proportion = $totalLoserBets > 0 ? $loser['bet_amount'] / $totalLoserBets : 1 / count($losers);
                $refund = $loserPool * $proportion;
                
                $this->addUserTokens($loser['user_id'], $refund, "Reembolso parcial de encuesta #{$pollId}");
            }
        }

        // Registrar distribución
        db_exec(
            "INSERT INTO poll_distributions (poll_id, winning_option, total_pool, winner_pool, loser_pool, created_at) 
             VALUES (?, ?, ?, ?, ?, ?)",
            [
                $pollId,
                $winningOption,
                $totalLoserBets,
                $winnerPool,
                $loserPool,
                now_utc()
            ]
        );
    }

    /**
     * Obtener balance de tokens del usuario
     */
    private function getUserTokenBalance(string $userId): float
    {
        $balance = db_one(
            "SELECT COALESCE(SUM(amount), 0) FROM user_tokens 
             WHERE user_id = ? AND status = 'active'",
            [$userId]
        );
        
        return (float)$balance;
    }

    /**
     * Bloquear tokens del usuario
     */
    private function lockUserTokens(string $userId, float $amount, string $pollId): void
    {
        db_exec(
            "INSERT INTO user_tokens (user_id, amount, type, status, reference_id, created_at) 
             VALUES (?, ?, 'locked', 'active', ?, ?)",
            [$userId, -$amount, $pollId, now_utc()]
        );
    }

    /**
     * Agregar tokens al usuario
     */
    private function addUserTokens(string $userId, float $amount, string $description): void
    {
        db_exec(
            "INSERT INTO user_tokens (user_id, amount, type, description, status, created_at) 
             VALUES (?, ?, 'reward', ?, 'active', ?)",
            [$userId, $amount, $description, now_utc()]
        );
    }

    /**
     * GET /polls/my
     * Mis encuestas
     */
    public function my()
    {
        auth_require();
        
        $userId = auth_user_id();
        
        $polls = db_all(
            "SELECT p.*, po.title as post_title, po.views, po.likes,
                    COUNT(pv.id) as total_votes, SUM(pv.bet_amount) as total_bets
             FROM polls p
             JOIN posts po ON po.id = p.post_id
             LEFT JOIN poll_votes pv ON pv.poll_id = p.id
             WHERE po.user_id = ?
             GROUP BY p.id
             ORDER BY p.created_at DESC",
            [$userId]
        );

        return view('polls/my.php', [
            'title' => 'Mis Encuestas',
            'polls' => $polls
        ]);
    }

    /**
     * GET /polls/participated
     * Encuestas en las que participé
     */
    public function participated()
    {
        auth_require();
        
        $userId = auth_user_id();
        
        $polls = db_all(
            "SELECT p.*, po.title as post_title, po.views, po.likes,
                    pv.option as my_vote, pv.bet_amount as my_bet,
                    COUNT(pv2.id) as total_votes, SUM(pv2.bet_amount) as total_bets
             FROM polls p
             JOIN posts po ON po.id = p.post_id
             JOIN poll_votes pv ON pv.poll_id = p.id AND pv.user_id = ?
             LEFT JOIN poll_votes pv2 ON pv2.poll_id = p.id
             GROUP BY p.id
             ORDER BY pv.created_at DESC",
            [$userId]
        );

        return view('polls/participated.php', [
            'title' => 'Encuestas Participadas',
            'polls' => $polls
        ]);
    }
}
