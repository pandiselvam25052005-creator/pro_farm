<?php
session_start();
header('Content-Type: application/json');

if(!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
$change = isset($_POST['change']) ? (int)$_POST['change'] : 0;

if($product_id <= 0 || $change == 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

if(isset($_SESSION['cart'][$product_id])) {
    $_SESSION['cart'][$product_id]['qty'] += $change;
    
    if($_SESSION['cart'][$product_id]['qty'] <= 0) {
        unset($_SESSION['cart'][$product_id]);
    }
}

// Calculate total items
$total_items = 0;
foreach($_SESSION['cart'] as $item) {
    $total_items += $item['qty'];
}

echo json_encode([
    'success' => true,
    'cart' => $_SESSION['cart'],
    'cart_count' => $total_items
]);
?>