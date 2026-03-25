<?php
session_start();
include_once "../database/db.php";

header('Content-Type: application/json');

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;

if (!$order_id) {
    echo json_encode(['error' => 'Invalid order ID']);
    exit;
}

// Get order details
$order_query = "
    SELECT o.*, u.full_name as customer_name, u.email, u.phone,
           CONCAT(a.address_line1, ', ', a.city, ', ', a.state, ' - ', a.pincode) as address
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.user_id
    LEFT JOIN user_addresses a ON o.address_id = a.address_id
    WHERE o.order_id = ?
";
$stmt = mysqli_prepare($conn, $order_query);
mysqli_stmt_bind_param($stmt, "i", $order_id);
mysqli_stmt_execute($stmt);
$order_result = mysqli_stmt_get_result($stmt);
$order = mysqli_fetch_assoc($order_result);

if (!$order) {
    echo json_encode(['error' => 'Order not found']);
    exit;
}

// Get order items with farmer details
$items_query = "
    SELECT 
        oi.*,
        CASE 
            WHEN oi.product_type = 'farmer' THEN 'farmer'
            ELSE 'farm'
        END as type,
        fp.farmer_id,
        f.farm_name as seller,
        fp.product_images,
        fp.quantity_unit,
        fp.is_organic
    FROM order_items oi
    LEFT JOIN farmer_products fp ON oi.product_id = ABS(oi.product_id) AND oi.product_type = 'farmer'
    LEFT JOIN farmers f ON fp.farmer_id = f.farmer_id
    WHERE oi.order_id = ?
    ORDER BY oi.product_type DESC, oi.product_name
";
$stmt = mysqli_prepare($conn, $items_query);
mysqli_stmt_bind_param($stmt, "i", $order_id);
mysqli_stmt_execute($stmt);
$items_result = mysqli_stmt_get_result($stmt);

$items = [];
while ($item = mysqli_fetch_assoc($items_result)) {
    $images = !empty($item['product_images']) ? json_decode($item['product_images'], true) : [];
    $image_url = !empty($images) && is_array($images) ? $images[0] : null;
    
    $items[] = [
        'order_item_id' => $item['order_item_id'],
        'product_id' => abs($item['product_id']),
        'product_name' => $item['product_name'],
        'quantity' => $item['quantity'],
        'price' => $item['price'],
        'subtotal' => $item['subtotal'],
        'product_type' => $item['type'],
        'farmer_id' => $item['farmer_id'],
        'seller' => $item['seller'] ?? ($item['type'] == 'farmer' ? 'Local Farmer' : 'SmartFarm'),
        'image_url' => $image_url,
        'quantity_unit' => $item['quantity_unit'] ?? 'kg',
        'is_organic' => $item['is_organic'] ?? 0
    ];
}

echo json_encode([
    'order_id' => $order['order_id'],
    'order_number' => $order['order_number'],
    'order_date' => date('d M Y, h:i A', strtotime($order['created_at'])),
    'customer_name' => $order['customer_name'],
    'customer_email' => $order['email'],
    'customer_phone' => $order['phone'],
    'address' => $order['address'],
    'payment_method' => $order['payment_method'],
    'payment_status' => $order['payment_status'],
    'order_status' => $order['order_status'],
    'total_amount' => $order['total_amount'],
    'shipping_amount' => $order['shipping_amount'],
    'tax_amount' => $order['tax_amount'],
    'grand_total' => $order['grand_total'],
    'order_notes' => $order['order_notes'],
    'items' => $items
]);
?>