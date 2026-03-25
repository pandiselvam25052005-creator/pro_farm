<?php
// ajax/get_product_details.php
session_start();
include "../database/db.php";

header('Content-Type: application/json');

if(isset($_GET['id'])) {
    $product_id = (int)$_GET['id'];
    
    $result = mysqli_query($conn, "SELECT * FROM farm_products WHERE product_id = $product_id");
    
    if($row = mysqli_fetch_assoc($result)) {
        echo json_encode([
            'success' => true,
            'product' => $row
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Product not found']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
?>