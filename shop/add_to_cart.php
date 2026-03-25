<?php
session_start();
include "../database/db.php";

// Initialize cart
if(!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])){
    $_SESSION['cart'] = [];
}

if(isset($_GET['id'])){
    $product_id = intval($_GET['id']);
    
    // Fetch product
    $result = mysqli_query($conn, "SELECT * FROM farm_products WHERE product_id = $product_id");
    $product = mysqli_fetch_assoc($result);
    
    if($product){
        // Add to cart
        if(isset($_SESSION['cart'][$product_id]) && is_array($_SESSION['cart'][$product_id])){
            $_SESSION['cart'][$product_id]['qty']++;
        } else {
            $_SESSION['cart'][$product_id] = [
                'product_id' => $product['product_id'],
                'product_name' => $product['product_name'],
                'price' => $product['price'],
                'quantity' => $product['quantity'],
                'unit' => $product['unit'],
                'product_img' => $product['product_img'] ?? '',
                'qty' => 1
            ];
        }
        
        // AJAX response
        if(isset($_GET['ajax'])){
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'cart_count' => count($_SESSION['cart']),
                'message' => 'Added to cart'
            ]);
            exit();
        }
    }
}

header("Location: products.php");
exit();
?>