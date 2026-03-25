<?php
// delete_address.php
session_start();
include "../database/db.php";

// Check login
if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Check if address ID is provided
if(!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: checkout.php");
    exit;
}

$address_id = (int)$_GET['id'];

// Check if this address is used in any orders
$order_check = mysqli_query($conn, "SELECT * FROM orders WHERE address_id = $address_id AND user_id = $user_id");
if(mysqli_num_rows($order_check) > 0) {
    // Address is used in orders, cannot delete
    $_SESSION['error'] = "Cannot delete this address as it is associated with existing orders.";
    header("Location: checkout.php");
    exit;
}

// Check if this is the only address or default address
$address_check = mysqli_query($conn, "SELECT * FROM user_addresses WHERE address_id = $address_id AND user_id = $user_id");
if(mysqli_num_rows($address_check) == 0) {
    header("Location: checkout.php");
    exit;
}

$address = mysqli_fetch_assoc($address_check);

// Count total addresses for this user
$count_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM user_addresses WHERE user_id = $user_id");
$count = mysqli_fetch_assoc($count_query)['total'];

// Delete the address
$delete = mysqli_query($conn, "DELETE FROM user_addresses WHERE address_id = $address_id AND user_id = $user_id");

if($delete) {
    // If this was the default address and there are other addresses, set a new default
    if($address['is_default'] && $count > 1) {
        // Set the most recent address as default
        mysqli_query($conn, "UPDATE user_addresses SET is_default = 1 
                             WHERE user_id = $user_id 
                             ORDER BY created_at DESC 
                             LIMIT 1");
    }
    
    $_SESSION['success'] = "Address deleted successfully!";
} else {
    $_SESSION['error'] = "Failed to delete address: " . mysqli_error($conn);
}

header("Location: checkout.php");
exit;
?>