<?php
declare(strict_types=1);

namespace App\Controllers;

class Web3Controller
{
    /**
     * POST /api/wallet/connect
     * Conectar wallet MetaMask
     */
    public function connectWallet()
    {
        auth_require();
        csrf_require_post();

        $walletAddress = trim($_POST['wallet_address'] ?? '');
        $signature = trim($_POST['signature'] ?? '');
        $message = trim($_POST['message'] ?? '');

        if (empty($walletAddress) || empty($signature) || empty($message)) {
            return json_response(['error' => 'Datos de wallet incompletos'], 400);
        }

        // Verificar que la dirección de wallet es válida
        if (!preg_match('/^0x[a-fA-F0-9]{40}$/', $walletAddress)) {
            return json_response(['error' => 'Dirección de wallet inválida'], 400);
        }

        try {
            $userId = auth_user_id();
            
            // Verificar si ya tiene una wallet conectada
            $existingWallet = db_row(
                "SELECT wallet_address FROM users WHERE id = ? AND wallet_address IS NOT NULL",
                [$userId]
            );

            if ($existingWallet && $existingWallet['wallet_address'] !== $walletAddress) {
                return json_response(['error' => 'Ya tienes una wallet diferente conectada'], 400);
            }

            // Verificar que la wallet no esté en uso por otro usuario
            $otherUser = db_row(
                "SELECT id FROM users WHERE wallet_address = ? AND id != ?",
                [$walletAddress, $userId]
            );

            if ($otherUser) {
                return json_response(['error' => 'Esta wallet ya está conectada a otra cuenta'], 400);
            }

            // Verificar firma (implementación básica - en producción usar librería de verificación)
            $expectedMessage = "Conectar wallet a Sphoria - Usuario: {$userId}";
            if ($message !== $expectedMessage) {
                return json_response(['error' => 'Mensaje de verificación inválido'], 400);
            }

            // Actualizar usuario con wallet
            db_exec(
                "UPDATE users SET wallet_address = ?, updated_at = ? WHERE id = ?",
                [$walletAddress, now_utc(), $userId]
            );

            // Registrar transacción blockchain
            db_exec(
                "INSERT INTO blockchain_transactions (id, user_id, tx_hash, type, amount, token, status, created_at) 
                 VALUES (?, ?, ?, 'wallet_connect', 0.00, 'MATIC', 'confirmed', ?)",
                [bin2hex(random_bytes(16)), $userId, $signature, now_utc()]
            );

            return json_response([
                'success' => true,
                'message' => 'Wallet conectada exitosamente',
                'wallet_address' => $walletAddress
            ]);

        } catch (Exception $e) {
            error_log("Error connecting wallet: " . $e->getMessage());
            return json_response(['error' => 'Error al conectar wallet'], 500);
        }
    }

    /**
     * POST /api/wallet/disconnect
     * Desconectar wallet
     */
    public function disconnectWallet()
    {
        auth_require();
        csrf_require_post();

        try {
            $userId = auth_user_id();
            
            // Desconectar wallet
            db_exec(
                "UPDATE users SET wallet_address = NULL, updated_at = ? WHERE id = ?",
                [now_utc(), $userId]
            );

            return json_response([
                'success' => true,
                'message' => 'Wallet desconectada exitosamente'
            ]);

        } catch (Exception $e) {
            error_log("Error disconnecting wallet: " . $e->getMessage());
            return json_response(['error' => 'Error al desconectar wallet'], 500);
        }
    }

    /**
     * POST /api/wallet/verify
     * Verificar transacción blockchain
     */
    public function verifyTransaction()
    {
        auth_require();
        csrf_require_post();

        $txHash = trim($_POST['tx_hash'] ?? '');
        $type = trim($_POST['type'] ?? '');
        $amount = (float)($_POST['amount'] ?? 0);

        if (empty($txHash) || empty($type)) {
            return json_response(['error' => 'Datos de transacción incompletos'], 400);
        }

        try {
            $userId = auth_user_id();
            
            // Verificar que la transacción no esté ya registrada
            $existing = db_row(
                "SELECT id FROM blockchain_transactions WHERE tx_hash = ?",
                [$txHash]
            );

            if ($existing) {
                return json_response(['error' => 'Transacción ya registrada'], 400);
            }

            // En producción, aquí verificarías la transacción en la blockchain
            // Por ahora, simulamos la verificación
            $isValid = $this->verifyTransactionOnBlockchain($txHash, $amount);

            if (!$isValid) {
                return json_response(['error' => 'Transacción inválida'], 400);
            }

            // Registrar transacción
            db_exec(
                "INSERT INTO blockchain_transactions (id, user_id, tx_hash, type, amount, token, status, created_at, confirmed_at) 
                 VALUES (?, ?, ?, ?, ?, 'MATIC', 'confirmed', ?, ?)",
                [bin2hex(random_bytes(16)), $userId, $txHash, $type, $amount, now_utc(), now_utc()]
            );

            return json_response([
                'success' => true,
                'message' => 'Transacción verificada exitosamente',
                'tx_hash' => $txHash
            ]);

        } catch (Exception $e) {
            error_log("Error verifying transaction: " . $e->getMessage());
            return json_response(['error' => 'Error al verificar transacción'], 500);
        }
    }

    /**
     * GET /api/wallet/transactions
     * Obtener historial de transacciones blockchain
     */
    public function getTransactions()
    {
        auth_require();
        
        $userId = auth_user_id();
        $page = (int)($_GET['page'] ?? 1);
        $limit = 20;
        $offset = ($page - 1) * $limit;

        $transactions = db_all(
            "SELECT tx_hash, type, amount, token, status, created_at, confirmed_at
             FROM blockchain_transactions 
             WHERE user_id = ?
             ORDER BY created_at DESC
             LIMIT ? OFFSET ?",
            [$userId, $limit, $offset]
        );

        $total = db_one(
            "SELECT COUNT(*) FROM blockchain_transactions WHERE user_id = ?",
            [$userId]
        );

        return json_response([
            'success' => true,
            'transactions' => $transactions,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'pages' => ceil($total / $limit)
            ]
        ]);
    }

    /**
     * POST /api/wallet/send
     * Enviar transacción blockchain
     */
    public function sendTransaction()
    {
        auth_require();
        csrf_require_post();

        $to = trim($_POST['to'] ?? '');
        $amount = (float)($_POST['amount'] ?? 0);
        $token = trim($_POST['token'] ?? 'MATIC');

        if (empty($to) || $amount <= 0) {
            return json_response(['error' => 'Datos de transacción inválidos'], 400);
        }

        // Verificar que la dirección de destino es válida
        if (!preg_match('/^0x[a-fA-F0-9]{40}$/', $to)) {
            return json_response(['error' => 'Dirección de destino inválida'], 400);
        }

        try {
            $userId = auth_user_id();
            
            // Obtener wallet del usuario
            $user = db_row(
                "SELECT wallet_address FROM users WHERE id = ?",
                [$userId]
            );

            if (!$user || !$user['wallet_address']) {
                return json_response(['error' => 'No tienes wallet conectada'], 400);
            }

            // En producción, aquí enviarías la transacción real a la blockchain
            $txHash = $this->sendTransactionToBlockchain($user['wallet_address'], $to, $amount, $token);

            if (!$txHash) {
                return json_response(['error' => 'Error al enviar transacción'], 500);
            }

            // Registrar transacción
            db_exec(
                "INSERT INTO blockchain_transactions (id, user_id, tx_hash, type, amount, token, status, created_at) 
                 VALUES (?, ?, ?, 'transfer', ?, ?, 'pending', ?)",
                [bin2hex(random_bytes(16)), $userId, $txHash, $amount, $token, now_utc()]
            );

            return json_response([
                'success' => true,
                'message' => 'Transacción enviada exitosamente',
                'tx_hash' => $txHash
            ]);

        } catch (Exception $e) {
            error_log("Error sending transaction: " . $e->getMessage());
            return json_response(['error' => 'Error al enviar transacción'], 500);
        }
    }

    /**
     * Verificar transacción en blockchain (simulado)
     */
    private function verifyTransactionOnBlockchain(string $txHash, float $amount): bool
    {
        // En producción, usar una librería como Web3.php o hacer llamadas a APIs de blockchain
        // Por ahora, simulamos que todas las transacciones son válidas
        return true;
    }

    /**
     * Enviar transacción a blockchain (simulado)
     */
    private function sendTransactionToBlockchain(string $from, string $to, float $amount, string $token): ?string
    {
        // En producción, usar una librería como Web3.php para enviar transacciones reales
        // Por ahora, simulamos generando un hash
        return '0x' . bin2hex(random_bytes(32));
    }
}
