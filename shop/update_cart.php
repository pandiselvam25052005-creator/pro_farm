<?php
// ajax/update_cart.php
session_start();
include "../database/db.php";

header('Content-Type: application/json');

if(!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit;
}

if(isset($_POST['product_id']) && isset($_POST['change'])) {
    $product_id = (int)$_POST['product_id'];
    $change = (int)$_POST['change'];
    
    if(isset($_SESSION['cart'][$product_id])) {
        $_SESSION['cart'][$product_id]['qty'] += $change;
        
        if($_SESSION['cart'][$product_id]['qty'] <= 0) {
            unset($_SESSION['cart'][$product_id]);
        }
        
        echo json_encode([
            'success' => true,
            'cart' => $_SESSION['cart'],
            'cart_count' => count($_SESSION['cart'])
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Product not in cart']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
?>