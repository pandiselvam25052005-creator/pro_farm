<?php
session_start();
header('Content-Type: application/json');

include_once "../../database/db.php";

if(!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit;
}

$product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
$quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;

if($product_id <= 0 || $quantity <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

// Check if it's a farmer product
$check = mysqli_query($conn, 
    "SELECT * FROM farmer_products 
     WHERE product_id = $product_id AND status = 'available' AND quantity_available >= $quantity"
);

if(mysqli_num_rows($check) == 0) {
    echo json_encode(['success' => false, 'message' => 'Product not available']);
    exit;
}

$product = mysqli_fetch_assoc($check);

// Initialize cart if needed
if(!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// MODIFIED: Check if product already exists in cart
if(isset($_SESSION['cart'][$product_id])) {
    echo json_encode([
        'success' => false, 
        'message' => 'Product already in cart'
    ]);
    exit;
}

// Add to cart (only if not exists)
$_SESSION['cart'][$product_id] = [
    'qty' => $quantity,
    'type' => 'farmer'
];

// Calculate total items in cart (sum of quantities)
$total_items = 0;
foreach($_SESSION['cart'] as $item) {
    $total_items += $item['qty'];
}

echo json_encode([
    'success' => true,
    'cart_count' => $total_items,
    'message' => 'Added to cart successfully'
]);
?>