<?php
// Read-only polling for the signed-in customer's own order list. No PII is returned.
require_once __DIR__ . '/customer/includes/init.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
$customer_id = $_SESSION['sl_customer']['id_customer'] ?? null;
session_write_close();
if (!$customer_id) {
    http_response_code(401);
    echo json_encode(['error' => 'not_authenticated']);
    exit;
}
expire_stale_orders($pdo);
$stmt = $pdo->prepare('SELECT id_order, status_order, status_pembayaran FROM orders
    WHERE id_customer = ? ORDER BY tgl_order DESC, id_order DESC');
$stmt->execute([$customer_id]);
echo json_encode(['signature' => customer_orders_signature($stmt->fetchAll())]);
