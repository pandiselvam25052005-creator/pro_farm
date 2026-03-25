<?php
// ajax/toggle_wishlist.php
session_start();
include "../database/db.php";

header('Content-Type: application/json');

if(!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit;
}

if(isset($_POST['product_id'])) {
    $user_id = $_SESSION['user_id'];
    $product_id = (int)$_POST['product_id'];
    
    // Check if already in wishlist
    $check = mysqli_query($conn, "SELECT * FROM wishlist WHERE user_id = $user_id AND product_id = $product_id");
    
    if(mysqli_num_rows($check) > 0) {
        // Remove from wishlist
        mysqli_query($conn, "DELETE FROM wishlist WHERE user_id = $user_id AND product_id = $product_id");
        $in_wishlist = false;
        $message = 'Removed from wishlist';
    } else {
        // Add to wishlist
        mysqli_query($conn, "INSERT INTO wishlist (user_id, product_id) VALUES ($user_id, $product_id)");
        $in_wishlist = true;
        $message = 'Added to wishlist';
    }
    
    echo json_encode([
        'success' => true,
        'in_wishlist' => $in_wishlist,
        'message' => $message
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
?>