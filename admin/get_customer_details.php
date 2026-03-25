<?php
session_start();
include_once "../database/db.php";

header('Content-Type: application/json');

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$product_id = isset($_GET['product_id']) ? intval($_GET['product_id']) : 0;
$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;

if (!$product_id) {
    echo json_encode(['success' => false, 'error' => 'Invalid product ID']);
    exit;
}

// Try to get farmer from farmer_products
$farmer_query = "SELECT fp.*, f.*, fp.farmer_id as farmer_id 
                 FROM farmer_products fp 
                 LEFT JOIN farmers f ON fp.farmer_id = f.farmer_id 
                 WHERE fp.product_id = ?";
$stmt = mysqli_prepare($conn, $farmer_query);
$search_id = abs($product_id);
mysqli_stmt_bind_param($stmt, "i", $search_id);
mysqli_stmt_execute($stmt);
$farmer_result = mysqli_stmt_get_result($stmt);
$farmer_data = mysqli_fetch_assoc($farmer_result);

if ($farmer_data && isset($farmer_data['farmer_id']) && $farmer_data['farmer_id'] > 0) {
    echo json_encode([
        'success' => true,
        'farmer_id' => $farmer_data['farmer_id'],
        'farm_name' => $farmer_data['farm_name'] ?? 'N/A',
        'contact_person' => $farmer_data['contact_person'] ?? $farmer_data['farm_name'] ?? 'N/A',
        'farm_phone' => $farmer_data['farm_phone'] ?? 'N/A',
        'email' => $farmer_data['email'] ?? 'N/A',
        'farm_city' => $farmer_data['farm_city'] ?? 'N/A',
        'farm_state' => $farmer_data['farm_state'] ?? 'N/A'
    ]);
} else {
    echo json_encode([
        'success' => false,
        'error' => 'Farmer not found'
    ]);
}
?>