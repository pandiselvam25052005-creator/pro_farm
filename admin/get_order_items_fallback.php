<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

include_once "../database/db.php";

$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;

if ($order_id <= 0) {
    echo json_encode(['error' => 'Invalid order ID']);
    exit;
}

// Get order details
$order_query = "SELECT o.*, u.full_name as customer_name, u.email as customer_email, u.phone as customer_phone 
                FROM orders o
                LEFT JOIN users u ON o.user_id = u.user_id
                WHERE o.order_id = $order_id";
$order_result = mysqli_query($conn, $order_query);

if (!$order_result || mysqli_num_rows($order_result) == 0) {
    echo json_encode(['error' => 'Order not found']);
    exit;
}

$order = mysqli_fetch_assoc($order_result);

// Get order items
$items_query = "SELECT * FROM order_items WHERE order_id = $order_id";
$items_result = mysqli_query($conn, $items_query);

$items = [];
while ($item = mysqli_fetch_assoc($items_result)) {
    $items[] = [
        'product_id' => $item['product_id'],
        'product_name' => 'Product #' . $item['product_id'],
        'quantity' => $item['quantity'],
        'price' => $item['price'],
        'subtotal' => $item['subtotal'],
        'product_type' => 'admin',
        'seller' => 'SmartFarm'
    ];
}

echo json_encode([
    'order_id' => $order['order_id'],
    'order_number' => $order['order_number'] ?? 'ORD-' . $order['order_id'],
    'order_date' => date('d M Y h:i A', strtotime($order['created_at'])),
    'customer_name' => $order['customer_name'] ?? 'N/A',
    'customer_email' => $order['customer_email'] ?? 'N/A',
    'customer_phone' => $order['customer_phone'] ?? 'N/A',
    'address' => 'Address not available',
    'payment_method' => $order['payment_method'] ?? 'N/A',
    'payment_status' => $order['payment_status'] ?? 'pending',
    'order_status' => $order['order_status'] ?? 'pending',
    'total_amount' => floatval($order['total_amount'] ?? 0),
    'shipping_amount' => floatval($order['shipping_amount'] ?? 0),
    'tax_amount' => floatval($order['tax_amount'] ?? 0),
    'grand_total' => floatval($order['grand_total'] ?? 0),
    'items' => $items
]);
?>