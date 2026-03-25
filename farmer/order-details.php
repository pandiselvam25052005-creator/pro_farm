<?php
session_start();
include_once "../database/db.php";

// Check if farmer is logged in
if(!isset($_SESSION['farmer_id'])) {
    header("Location: login.php");
    exit;
}

$farmer_id = $_SESSION['farmer_id'];
$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if($order_id <= 0) {
    header("Location: orders.php");
    exit;
}

// Get order details with proper farmer verification
$order_query = "SELECT o.*, 
                (SELECT COUNT(*) FROM farmer_order_items WHERE order_id = o.order_id) as item_count
                FROM farmer_orders o 
                WHERE o.order_id = $order_id AND o.farmer_id = $farmer_id";
$order_result = mysqli_query($conn, $order_query);

if(mysqli_num_rows($order_result) == 0) {
    header("Location: orders.php");
    exit;
}

$order = mysqli_fetch_assoc($order_result);

// Get order items
$items_query = "SELECT * FROM farmer_order_items WHERE order_id = $order_id";
$items = mysqli_query($conn, $items_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Details - Farmer Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Add your styles here - similar to orders.php */
    </style>
</head>
<body>
    <!-- Add order details HTML here -->
</body>
</html>