<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\TokenSystem;

class TokenController
{
    /**
     * GET /api/tokens/balance
     * Obtener balance de tokens del usuario
     */
    public function getBalance()
    {
        auth_require();
        
        $userId = auth_user_id();
        $balance = TokenSystem::getBalance($userId);
        $stats = TokenSystem::getStats($userId);
        
        return json_response([
            'success' => true,
            'balance' => $balance,
            'stats' => $stats
        ]);
    }

    /**
     * POST /api/tokens/transfer
     * Transferir tokens a otro usuario
     */
    public function transfer()
    {
        auth_require();
        csrf_require_post();

        $validator = validator($_POST);
        $validator
            ->required('recipient', 'Destinatario requerido')
            ->required('amount', 'Cantidad requerida')
            ->required('description', 'Descripción requerida');

        if ($validator->hasErrors()) {
            return json_response(['error' => implode(' ', $validator->getErrors())], 400);
        }

        $senderId = auth_user_id();
        $recipient = trim($_POST['recipient']);
        $amount = (float)$_POST['amount'];
        $description = trim($_POST['description']);

        // Verificar que el destinatario existe
        $recipientUser = db_row(
            "SELECT id FROM users WHERE username = ? OR id = ?",
            [$recipient, $recipient]
        );

        if (!$recipientUser) {
            return json_response(['error' => 'Usuario destinatario no encontrado'], 404);
        }

        if ($recipientUser['id'] === $senderId) {
            return json_response(['error' => 'No puedes transferir tokens a ti mismo'], 400);
        }

        if ($amount <= 0) {
            return json_response(['error' => 'La cantidad debe ser mayor a 0'], 400);
        }

        // Verificar balance suficiente
        $senderBalance = TokenSystem::getBalance($senderId);
        if ($senderBalance < $amount) {
            return json_response(['error' => 'Balance insuficiente'], 400);
        }

        try {
            $success = TokenSystem::transferTokens(
                $senderId,
                $recipientUser['id'],
                $amount,
                $description
            );

            if ($success) {
                return json_response([
                    'success' => true,
                    'message' => 'Transferencia realizada exitosamente',
                    'new_balance' => TokenSystem::getBalance($senderId)
                ]);
            } else {
                return json_response(['error' => 'Error al realizar la transferencia'], 500);
            }

        } catch (Exception $e) {
            error_log("Error transferring tokens: " . $e->getMessage());
            return json_response(['error' => 'Error interno del servidor'], 500);
        }
    }

    /**
     * GET /api/tokens/history
     * Obtener historial de tokens
     */
    public function getHistory()
    {
        auth_require();
        
        $userId = auth_user_id();
        $page = (int)($_GET['page'] ?? 1);
        $limit = 50;
        $offset = ($page - 1) * $limit;

        $history = TokenSystem::getHistory($userId, $limit, $offset);
        $total = db_one(
            "SELECT COUNT(*) FROM user_tokens WHERE user_id = ? AND status = 'active'",
            [$userId]
        );

        return json_response([
            'success' => true,
            'history' => $history,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'pages' => ceil($total / $limit)
            ]
        ]);
    }

    /**
     * GET /api/tokens/top
     * Obtener top usuarios por balance
     */
    public function getTopUsers()
    {
        $limit = (int)($_GET['limit'] ?? 10);
        $topUsers = TokenSystem::getTopUsers($limit);

        return json_response([
            'success' => true,
            'top_users' => $topUsers
        ]);
    }

    /**
     * POST /api/tokens/generate
     * Generar tokens de bienvenida (solo para testing)
     */
    public function generateWelcomeTokens()
    {
        auth_require();
        
        $userId = auth_user_id();
        
        // Solo permitir una vez por usuario
        $existing = db_row(
            "SELECT id FROM user_tokens WHERE user_id = ? AND type = 'welcome'",
            [$userId]
        );

        if ($existing) {
            return json_response(['error' => 'Ya has recibido tokens de bienvenida'], 400);
        }

        try {
            $success = TokenSystem::generateWelcomeTokens($userId);
            
            if ($success) {
                return json_response([
                    'success' => true,
                    'message' => 'Tokens de bienvenida generados',
                    'amount' => 100.0
                ]);
            } else {
                return json_response(['error' => 'Error al generar tokens'], 500);
            }

        } catch (Exception $e) {
            error_log("Error generating welcome tokens: " . $e->getMessage());
            return json_response(['error' => 'Error interno del servidor'], 500);
        }
    }

    /**
     * POST /api/tokens/activity
     * Generar tokens por actividad
     */
    public function generateActivityTokens()
    {
        auth_require();
        csrf_require_post();

        $userId = auth_user_id();
        $activity = $_POST['activity'] ?? '';
        $amount = (float)($_POST['amount'] ?? 1.0);

        $allowedActivities = [
            'post' => 5.0,
            'comment' => 2.0,
            'like' => 0.5,
            'share' => 1.0,
            'poll_vote' => 1.0,
            'community_join' => 3.0
        ];

        if (!isset($allowedActivities[$activity])) {
            return json_response(['error' => 'Actividad no válida'], 400);
        }

        // Usar cantidad predefinida para la actividad
        $tokenAmount = $allowedActivities[$activity];

        try {
            $success = TokenSystem::generateActivityTokens($userId, $activity, $tokenAmount);
            
            if ($success) {
                return json_response([
                    'success' => true,
                    'message' => 'Tokens generados por actividad',
                    'amount' => $tokenAmount,
                    'activity' => $activity
                ]);
            } else {
                return json_response(['error' => 'Error al generar tokens'], 500);
            }

        } catch (Exception $e) {
            error_log("Error generating activity tokens: " . $e->getMessage());
            return json_response(['error' => 'Error interno del servidor'], 500);
        }
    }
}
