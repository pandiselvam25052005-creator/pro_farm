<?php
session_start();

header('Content-Type: application/json');

// Initialize cart
if(!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])){
    $_SESSION['cart'] = [];
}

$response = [
    'success' => false,
    'message' => 'Invalid request'
];

if(isset($_GET['id']) && isset($_GET['action'])){
    $product_id = intval($_GET['id']);
    $action = $_GET['action'];
    
    // Perform action
    if($action == 'increase'){
        if(isset($_SESSION['cart'][$product_id]) && is_array($_SESSION['cart'][$product_id])){
            $_SESSION['cart'][$product_id]['qty']++;
            $response['success'] = true;
        }
    }
    elseif($action == 'decrease'){
        if(isset($_SESSION['cart'][$product_id]) && is_array($_SESSION['cart'][$product_id])){
            $_SESSION['cart'][$product_id]['qty']--;
            if($_SESSION['cart'][$product_id]['qty'] <= 0){
                unset($_SESSION['cart'][$product_id]);
            }
            $response['success'] = true;
        }
    }
    elseif($action == 'remove'){
        if(isset($_SESSION['cart'][$product_id])){
            unset($_SESSION['cart'][$product_id]);
            $response['success'] = true;
        }
    }
    
    // Calculate totals
    $total = 0;
    $total_items = 0;
    $quantity = 0;
    $subtotal = 0;
    
    foreach($_SESSION['cart'] as $id => $item){
        if(is_array($item) && isset($item['price']) && isset($item['qty'])){
            $item_price = floatval($item['price']);
            $item_qty = intval($item['qty']);
            $item_total = $item_price * $item_qty;
            
            $total += $item_total;
            $total_items += $item_qty;
            
            if($id == $product_id){
                $quantity = $item_qty;
                $subtotal = $item_total;
            }
        }
    }
    
    $response['quantity'] = $quantity;
    $response['subtotal'] = $subtotal;
    $response['total'] = $total;
    $response['total_items'] = $total_items;
    $response['cart_count'] = count($_SESSION['cart']);
}

echo json_encode($response);
exit();
?>