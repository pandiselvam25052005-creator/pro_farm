<?php
session_start();
include_once "../database/db.php";

header('Content-Type: application/json');

if(!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit;
}

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $order_id = isset($_POST['order_id']) ? (int)$_POST['order_id'] : 0;
    $amount = isset($_POST['amount']) ? floatval($_POST['amount']) : 0;
    
    // Get order details
    $query = "SELECT o.*, oi.product_id, oi.quantity, oi.price 
              FROM orders o 
              JOIN order_items oi ON o.order_id = oi.order_id 
              WHERE o.order_id = $order_id AND o.user_id = {$_SESSION['user_id']}";
    
    $result = mysqli_query($conn, $query);
    
    if(mysqli_num_rows($result) > 0) {
        $order = mysqli_fetch_assoc($result);
        
        // Update payment status to completed
        $update = "UPDATE orders SET payment_status = 'completed', payment_method = 'upi' WHERE order_id = $order_id";
        
        if(mysqli_query($conn, $update)) {
            // Clear cart after successful payment
            unset($_SESSION['cart']);
            
            echo json_encode([
                'success' => true,
                'message' => 'Payment successful!',
                'order_id' => $order_id
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Payment update failed']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid order']);
    }
    exit;
}
?>