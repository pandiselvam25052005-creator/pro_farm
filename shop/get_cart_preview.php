<?php
// ajax/get_cart_preview.php
session_start();
include "../database/db.php";

header('Content-Type: application/json');

if(!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in', 'items' => [], 'total' => 0, 'count' => 0]);
    exit;
}

$items = [];
$total = 0;

if(!empty($_SESSION['cart'])) {
    foreach($_SESSION['cart'] as $id => $item) {
        // Get updated product info
        $result = mysqli_query($conn, "SELECT * FROM farm_products WHERE product_id = $id");
        if($row = mysqli_fetch_assoc($result)) {
            $subtotal = $row['price'] * $item['qty'];
            $items[] = [
                'id' => $id,
                'name' => $row['product_name'],
                'price' => $row['price'],
                'qty' => $item['qty'],
                'subtotal' => $subtotal,
                'image' => $row['product_img'] ?: 'default.jpg'
            ];
            $total += $subtotal;
        }
    }
}

echo json_encode([
    'success' => true,
    'items' => $items,
    'total' => $total,
    'count' => count($_SESSION['cart'])
]);
?>