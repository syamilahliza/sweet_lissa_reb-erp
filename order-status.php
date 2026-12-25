<?php
// Polling hanya untuk pemilik order yang sudah terautentikasi.
require_once __DIR__ . '/customer/includes/init.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
$id_order = trim((string) ($_GET['id'] ?? ''));
$customer_id = $_SESSION['sl_customer']['id_customer'] ?? null;
session_write_close();
if ($customer_id === null) {
    http_response_code(401);
    echo json_encode(['error' => 'not_authenticated']);
    exit;
}
$order = $id_order !== '' && $customer_id !== null ? get_order_with_items($pdo, $id_order) : null;
if (!$order || $order['id_customer'] !== $customer_id) {
    http_response_code(404);
    echo json_encode(['error' => 'not_found']);
    exit;
}
echo json_encode(order_status_info($order));
