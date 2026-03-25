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

// Get farmer products from order
$query = "
    SELECT DISTINCT
        oi.product_id,
        oi.product_name,
        oi.quantity,
        oi.price,
        oi.subtotal,
        oi.product_type,
        fp.farmer_id,
        f.farm_name,
        f.farm_phone,
        f.farm_city,
        f.farm_state,
        f.contact_person,
        f.email,
        fp.quantity_unit,
        fp.is_organic
    FROM order_items oi
    LEFT JOIN farmer_products fp ON oi.product_id = ABS(oi.product_id)
    LEFT JOIN farmers f ON fp.farmer_id = f.farmer_id
    WHERE oi.order_id = ? AND (oi.product_type = 'farmer' OR fp.farmer_id IS NOT NULL)
    GROUP BY fp.farmer_id, oi.product_id
";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $order_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$products = [];
while ($row = mysqli_fetch_assoc($result)) {
    if ($row['farmer_id']) {
        $products[] = [
            'product_id' => abs($row['product_id']),
            'product_name' => $row['product_name'],
            'quantity' => $row['quantity'],
            'price' => $row['price'],
            'subtotal' => $row['subtotal'],
            'farmer_id' => $row['farmer_id'],
            'farm_name' => $row['farm_name'] ?? 'Unknown Farm',
            'farm_phone' => $row['farm_phone'] ?? 'N/A',
            'farm_city' => $row['farm_city'] ?? '',
            'farm_state' => $row['farm_state'] ?? '',
            'contact_person' => $row['contact_person'] ?? $row['farm_name'] ?? 'Farm Owner',
            'email' => $row['email'] ?? '',
            'quantity_unit' => $row['quantity_unit'] ?? 'kg',
            'is_organic' => $row['is_organic'] ?? 0
        ];
    }
}

echo json_encode([
    'success' => true,
    'products' => $products,
    'count' => count($products)
]);
?>