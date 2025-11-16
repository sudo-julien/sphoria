<?php
declare(strict_types=1);

namespace App\Models;

class TokenSystem
{
    /**
     * Obtener balance de tokens del usuario
     */
    public static function getBalance(string $userId): float
    {
        $balance = db_one(
            "SELECT COALESCE(SUM(amount), 0) FROM user_tokens 
             WHERE user_id = ? AND status = 'active'",
            [$userId]
        );
        
        return (float)$balance;
    }

    /**
     * Agregar tokens al usuario
     */
    public static function addTokens(string $userId, float $amount, string $description = '', string $type = 'reward'): bool
    {
        try {
            db_exec(
                "INSERT INTO user_tokens (user_id, amount, type, description, status, created_at) 
                 VALUES (?, ?, ?, ?, 'active', ?)",
                [$userId, $amount, $type, $description, now_utc()]
            );
            
            return true;
        } catch (Exception $e) {
            error_log("Error adding tokens: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Bloquear tokens del usuario
     */
    public static function lockTokens(string $userId, float $amount, string $referenceId, string $description = ''): bool
    {
        try {
            // Verificar que tiene suficiente balance
            $currentBalance = self::getBalance($userId);
            if ($currentBalance < $amount) {
                return false;
            }

            db_exec(
                "INSERT INTO user_tokens (user_id, amount, type, description, status, reference_id, created_at) 
                 VALUES (?, ?, 'locked', ?, 'active', ?, ?)",
                [$userId, -$amount, $description, $referenceId, now_utc()]
            );
            
            return true;
        } catch (Exception $e) {
            error_log("Error locking tokens: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Liberar tokens bloqueados
     */
    public static function unlockTokens(string $userId, string $referenceId): bool
    {
        try {
            // Obtener tokens bloqueados
            $lockedTokens = db_all(
                "SELECT id, amount FROM user_tokens 
                 WHERE user_id = ? AND reference_id = ? AND type = 'locked' AND status = 'active'",
                [$userId, $referenceId]
            );

            foreach ($lockedTokens as $token) {
                // Liberar tokens (cambiar a reward)
                db_exec(
                    "UPDATE user_tokens SET type = 'reward', description = 'Tokens liberados' WHERE id = ?",
                    [$token['id']]
                );
            }
            
            return true;
        } catch (Exception $e) {
            error_log("Error unlocking tokens: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Transferir tokens entre usuarios
     */
    public static function transferTokens(string $fromUserId, string $toUserId, float $amount, string $description = ''): bool
    {
        try {
            // Verificar balance del remitente
            $senderBalance = self::getBalance($fromUserId);
            if ($senderBalance < $amount) {
                return false;
            }

            // Iniciar transacción
            db_exec("START TRANSACTION");

            // Debitar del remitente
            db_exec(
                "INSERT INTO user_tokens (user_id, amount, type, description, status, created_at) 
                 VALUES (?, ?, 'transfer_out', ?, 'active', ?)",
                [$fromUserId, -$amount, $description, now_utc()]
            );

            // Acreditar al destinatario
            db_exec(
                "INSERT INTO user_tokens (user_id, amount, type, description, status, created_at) 
                 VALUES (?, ?, 'transfer_in', ?, 'active', ?)",
                [$toUserId, $amount, $description, now_utc()]
            );

            db_exec("COMMIT");
            return true;

        } catch (Exception $e) {
            db_exec("ROLLBACK");
            error_log("Error transferring tokens: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Obtener historial de tokens
     */
    public static function getHistory(string $userId, int $limit = 50, int $offset = 0): array
    {
        return db_all(
            "SELECT amount, type, description, created_at 
             FROM user_tokens 
             WHERE user_id = ? AND status = 'active'
             ORDER BY created_at DESC
             LIMIT ? OFFSET ?",
            [$userId, $limit, $offset]
        );
    }

    /**
     * Obtener estadísticas de tokens
     */
    public static function getStats(string $userId): array
    {
        $stats = db_row(
            "SELECT 
                COALESCE(SUM(CASE WHEN amount > 0 THEN amount ELSE 0 END), 0) as total_earned,
                COALESCE(SUM(CASE WHEN amount < 0 THEN ABS(amount) ELSE 0 END), 0) as total_spent,
                COALESCE(SUM(amount), 0) as current_balance,
                COUNT(*) as total_transactions
             FROM user_tokens 
             WHERE user_id = ? AND status = 'active'",
            [$userId]
        );

        // Obtener desglose por tipo
        $breakdown = db_all(
            "SELECT type, COUNT(*) as count, SUM(amount) as total
             FROM user_tokens 
             WHERE user_id = ? AND status = 'active'
             GROUP BY type",
            [$userId]
        );

        return [
            'balance' => (float)$stats['current_balance'],
            'total_earned' => (float)$stats['total_earned'],
            'total_spent' => (float)$stats['total_spent'],
            'total_transactions' => (int)$stats['total_transactions'],
            'breakdown' => $breakdown
        ];
    }

    /**
     * Distribuir recompensas de encuesta
     */
    public static function distributePollRewards(string $pollId, string $winningOption): array
    {
        try {
            // Obtener todos los votos
            $votes = db_all(
                "SELECT user_id, option, bet_amount 
                 FROM poll_votes 
                 WHERE poll_id = ?",
                [$pollId]
            );

            if (empty($votes)) {
                return ['success' => false, 'message' => 'No hay votos para distribuir'];
            }

            // Separar ganadores y perdedores
            $winners = array_filter($votes, fn($vote) => $vote['option'] === $winningOption);
            $losers = array_filter($votes, fn($vote) => $vote['option'] !== $winningOption);

            $totalLoserBets = array_sum(array_column($losers, 'bet_amount'));
            $totalWinnerBets = array_sum(array_column($winners, 'bet_amount'));

            if ($totalLoserBets <= 0) {
                return ['success' => false, 'message' => 'No hay apuestas de perdedores para distribuir'];
            }

            // Distribuir 90% a ganadores, 10% a perdedores
            $winnerPool = $totalLoserBets * 0.9;
            $loserPool = $totalLoserBets * 0.1;

            $distributions = [];

            // Distribuir entre ganadores proporcionalmente
            foreach ($winners as $winner) {
                $proportion = $totalWinnerBets > 0 ? $winner['bet_amount'] / $totalWinnerBets : 1 / count($winners);
                $reward = $winnerPool * $proportion;
                
                if ($reward > 0) {
                    self::addTokens(
                        $winner['user_id'], 
                        $reward, 
                        "Recompensa de encuesta ganadora #{$pollId}",
                        'poll_reward'
                    );
                    
                    $distributions[] = [
                        'user_id' => $winner['user_id'],
                        'amount' => $reward,
                        'type' => 'winner_reward'
                    ];
                }
            }

            // Devolver 10% a perdedores
            foreach ($losers as $loser) {
                $proportion = $totalLoserBets > 0 ? $loser['bet_amount'] / $totalLoserBets : 1 / count($losers);
                $refund = $loserPool * $proportion;
                
                if ($refund > 0) {
                    self::addTokens(
                        $loser['user_id'], 
                        $refund, 
                        "Reembolso parcial de encuesta #{$pollId}",
                        'poll_refund'
                    );
                    
                    $distributions[] = [
                        'user_id' => $loser['user_id'],
                        'amount' => $refund,
                        'type' => 'loser_refund'
                    ];
                }
            }

            // Registrar distribución
            db_exec(
                "INSERT INTO poll_distributions (poll_id, winning_option, total_pool, winner_pool, loser_pool, distributions_json, created_at) 
                 VALUES (?, ?, ?, ?, ?, ?, ?)",
                [
                    $pollId,
                    $winningOption,
                    $totalLoserBets,
                    $winnerPool,
                    $loserPool,
                    json_encode($distributions),
                    now_utc()
                ]
            );

            return [
                'success' => true,
                'message' => 'Recompensas distribuidas exitosamente',
                'total_pool' => $totalLoserBets,
                'winner_pool' => $winnerPool,
                'loser_pool' => $loserPool,
                'distributions' => $distributions
            ];

        } catch (Exception $e) {
            error_log("Error distributing poll rewards: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error al distribuir recompensas'];
        }
    }

    /**
     * Obtener top usuarios por balance
     */
    public static function getTopUsers(int $limit = 10): array
    {
        return db_all(
            "SELECT u.id, u.username, u.avatar, u.verified,
                    COALESCE(SUM(ut.amount), 0) as balance
             FROM users u
             LEFT JOIN user_tokens ut ON ut.user_id = u.id AND ut.status = 'active'
             WHERE u.status = 'active'
             GROUP BY u.id
             ORDER BY balance DESC
             LIMIT ?",
            [$limit]
        );
    }

    /**
     * Generar tokens de bienvenida
     */
    public static function generateWelcomeTokens(string $userId): bool
    {
        return self::addTokens(
            $userId, 
            100.0, // 100 tokens de bienvenida
            'Tokens de bienvenida a Sphoria',
            'welcome'
        );
    }

    /**
     * Generar tokens por actividad
     */
    public static function generateActivityTokens(string $userId, string $activity, float $amount = 1.0): bool
    {
        $descriptions = [
            'post' => 'Crear post',
            'comment' => 'Comentar',
            'like' => 'Dar like',
            'share' => 'Compartir',
            'poll_vote' => 'Votar en encuesta',
            'community_join' => 'Unirse a comunidad'
        ];

        $description = $descriptions[$activity] ?? 'Actividad en la plataforma';
        
        return self::addTokens($userId, $amount, $description, 'activity');
    }
}
