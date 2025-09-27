<?php
/**
 * Test específico para MessageController
 */

echo "=== TEST MESSAGECONTROLLER - PARÁMETROS PDO ===\n";

// Simular llamada sin filtro
$meId = 123;
$limit = 20;
$offset = 0;

$params = [$meId, $meId, $meId, $limit, $offset]; // IF + WHERE + LIMIT/OFFSET
echo "Sin filtro - Parámetros: " . count($params) . " valores\n";
echo "Valores: [" . implode(", ", $params) . "]\n";

// Consulta SQL (contar placeholders)
$sql = "SELECT t.id, t.user_a, t.user_b, t.last_msg_at,
        IF(t.user_a = ?, t.user_b, t.user_a) AS other_id
        FROM messages_threads t
        WHERE (t.user_a = ? OR t.user_b = ?)
        ORDER BY t.last_msg_at DESC
        LIMIT ? OFFSET ?";

$placeholders = substr_count($sql, '?');
echo "Placeholders en SQL: $placeholders\n";

if (count($params) === $placeholders) {
    echo "✅ CORRECTO: Parámetros = Placeholders\n";
} else {
    echo "❌ ERROR: Parámetros (" . count($params) . ") ≠ Placeholders ($placeholders)\n";
}

echo "\n--- Con filtro ---\n";
$q = '%john%';
$params = [$meId, $meId, $meId, $meId, $q, $meId, $q, $limit, $offset]; // IF + WHERE + filtro + LIMIT/OFFSET
echo "Con filtro - Parámetros: " . count($params) . " valores\n";

$sql_filter = "SELECT t.id, t.user_a, t.user_b, t.last_msg_at,
               IF(t.user_a = ?, t.user_b, t.user_a) AS other_id
               FROM messages_threads t
               WHERE (t.user_a = ? OR t.user_b = ?) AND (
                   (t.user_a = ? AND (SELECT username FROM users WHERE id = t.user_b) LIKE ?)
                   OR
                   (t.user_b = ? AND (SELECT username FROM users WHERE id = t.user_a) LIKE ?)
               )
               ORDER BY t.last_msg_at DESC
               LIMIT ? OFFSET ?";

$placeholders_filter = substr_count($sql_filter, '?');
echo "Placeholders con filtro: $placeholders_filter\n";

if (count($params) === $placeholders_filter) {
    echo "✅ CORRECTO: Parámetros = Placeholders\n";
} else {
    echo "❌ ERROR: Parámetros (" . count($params) . ") ≠ Placeholders ($placeholders_filter)\n";
}

echo "\n=== TEST COMPLETADO ===\n";