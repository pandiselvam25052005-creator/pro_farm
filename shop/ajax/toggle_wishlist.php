<?php
session_start();
header('Content-Type: application/json');

// Include database connection
include_once "../../database/db.php";

// Check if user is logged in
if(!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit;
}

$user_id = $_SESSION['user_id'];
$product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;

if($product_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid product ID']);
    exit;
}

// First, check if this product exists in farmer_products
$check_farmer = mysqli_query($conn, "SELECT product_id FROM farmer_products WHERE product_id = $product_id AND status = 'available'");

if(mysqli_num_rows($check_farmer) > 0) {
    // It's a farmer product
    $product_type = 'farmer';
} else {
    // Check if it exists in farm_products
    $check_farm = mysqli_query($conn, "SELECT product_id FROM farm_products WHERE product_id = $product_id");
    if(mysqli_num_rows($check_farm) > 0) {
        $product_type = 'farm';
    } else {
        echo json_encode(['success' => false, 'message' => 'Product not found']);
        exit;
    }
}

// Check if already in wishlist
$check = mysqli_query($conn, 
    "SELECT wishlist_id FROM wishlist 
     WHERE user_id = $user_id AND product_id = $product_id AND product_type = '$product_type'"
);

if(mysqli_num_rows($check) > 0) {
    // Remove from wishlist
    $delete = mysqli_query($conn, 
        "DELETE FROM wishlist 
         WHERE user_id = $user_id AND product_id = $product_id AND product_type = '$product_type'"
    );
    
    if($delete) {
        // Get updated wishlist count
        $count_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM wishlist WHERE user_id = $user_id");
        $count = $count_query ? mysqli_fetch_assoc($count_query)['total'] : 0;
        
        echo json_encode([
            'success' => true, 
            'in_wishlist' => false,
            'wishlist_count' => $count,
            'message' => 'Removed from wishlist'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . mysqli_error($conn)]);
    }
} else {
    // Add to wishlist
    $insert = mysqli_query($conn, 
        "INSERT INTO wishlist (user_id, product_id, product_type, created_at) 
         VALUES ($user_id, $product_id, '$product_type', NOW())"
    );
    
    if($insert) {
        // Get updated wishlist count
        $count_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM wishlist WHERE user_id = $user_id");
        $count = $count_query ? mysqli_fetch_assoc($count_query)['total'] : 0;
        
        echo json_encode([
            'success' => true, 
            'in_wishlist' => true,
            'wishlist_count' => $count,
            'message' => 'Added to wishlist'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . mysqli_error($conn)]);
    }
}
?>