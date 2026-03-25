<?php
session_start();
header('Content-Type: application/json');

include_once "../../database/db.php";

$base_url = 'http://' . $_SERVER['HTTP_HOST'] . '/pro_farm/';

if(!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$items = [];
$total = 0;
$item_count = 0;

if(isset($_SESSION['cart']) && is_array($_SESSION['cart']) && !empty($_SESSION['cart'])) {
    foreach($_SESSION['cart'] as $product_id => $item) {
        // Check product type
        $product_type = isset($item['type']) ? $item['type'] : 'farm';
        
        if($product_type == 'farm') {
            // Get farm product details
            $query = mysqli_query($conn, "SELECT product_name, price, product_img FROM farm_products WHERE product_id = " . (int)$product_id);
            if($row = mysqli_fetch_assoc($query)) {
                $image = !empty($row['product_img']) ? basename($row['product_img']) : 'default.jpg';
                
                $subtotal = floatval($row['price']) * intval($item['qty']);
                $items[] = [
                    'id' => $product_id,
                    'name' => $row['product_name'],
                    'price' => floatval($row['price']),
                    'qty' => intval($item['qty']),
                    'subtotal' => $subtotal,
                    'image' => $image
                ];
                $total += $subtotal;
                $item_count += intval($item['qty']);
            }
        } elseif($product_type == 'farmer') {
            // Get farmer product details
            $query = mysqli_query($conn, "SELECT product_name, price, product_images FROM farmer_products WHERE product_id = " . (int)$product_id);
            if($row = mysqli_fetch_assoc($query)) {
                $images = json_decode($row['product_images'], true);
                $image = !empty($images) && is_array($images) ? $images[0] : 'default.jpg';
                
                $subtotal = floatval($row['price']) * intval($item['qty']);
                $items[] = [
                    'id' => $product_id,
                    'name' => $row['product_name'],
                    'price' => floatval($row['price']),
                    'qty' => intval($item['qty']),
                    'subtotal' => $subtotal,
                    'image' => $image
                ];
                $total += $subtotal;
                $item_count += intval($item['qty']);
            }
        }
    }
}

echo json_encode([
    'success' => true,
    'items' => $items,
    'total' => $total,
    'item_count' => $item_count
]);
?>