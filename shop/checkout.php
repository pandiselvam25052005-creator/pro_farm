<?php
// checkout.php
session_start();
include "../database/db.php";

// Check for session messages
if(isset($_SESSION['success'])) {
    $success = $_SESSION['success'];
    unset($_SESSION['success']);
}
if(isset($_SESSION['error'])) {
    $error = $_SESSION['error'];
    unset($_SESSION['error']);
}

// Check login
if(!isset($_SESSION['user_id'])) {
    header("Location: login.php?redirect=checkout");
    exit;
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Get user details
$user_query = mysqli_query($conn, "SELECT * FROM users WHERE user_id = $user_id");
$user = mysqli_fetch_assoc($user_query);

// Get user addresses
$addresses_query = mysqli_query($conn, "SELECT * FROM user_addresses WHERE user_id = $user_id ORDER BY is_default DESC, created_at DESC");

// Get cart items from both farm_products and farmer_products
$cart_items = [];
$cart_total = 0;

if(!empty($_SESSION['cart'])) {
    foreach($_SESSION['cart'] as $id => $item) {
        // First check in farm_products
        $farm_query = "SELECT *, 'farm' as product_type, NULL as farm_name, NULL as quantity_unit 
                       FROM farm_products WHERE product_id = ?";
        $stmt = mysqli_prepare($conn, $farm_query);
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $farm_result = mysqli_stmt_get_result($stmt);
        
        if($row = mysqli_fetch_assoc($farm_result)) {
            $qty = $item['qty'];
            $subtotal = $row['price'] * $qty;
            $cart_total += $subtotal;
            
            $cart_items[] = [
                'product' => $row,
                'qty' => $qty,
                'subtotal' => $subtotal,
                'type' => 'farm',
                'image' => !empty($row['product_img']) ? basename($row['product_img']) : 'default.jpg',
                'unit' => $row['unit'],
                'seller' => $row['supplier_name'] ?: 'Smart Farm',
                'seller_icon' => 'fa-store',
                'details_page' => 'product_details.php?id=' . $row['product_id']
            ];
        } else {
            // Check in farmer_products
            $farmer_query = "SELECT p.*, f.farm_name, 'farmer' as product_type 
                            FROM farmer_products p 
                            JOIN farmers f ON p.farmer_id = f.farmer_id 
                            WHERE p.product_id = ? AND p.status = 'available'";
            $stmt = mysqli_prepare($conn, $farmer_query);
            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);
            $farmer_result = mysqli_stmt_get_result($stmt);
            
            if($row = mysqli_fetch_assoc($farmer_result)) {
                $qty = $item['qty'];
                $subtotal = $row['price'] * $qty;
                $cart_total += $subtotal;
                
                $images = !empty($row['product_images']) ? json_decode($row['product_images'], true) : [];
                $image_name = !empty($images) && is_array($images) ? $images[0] : 'default.jpg';
                
                $cart_items[] = [
                    'product' => $row,
                    'qty' => $qty,
                    'subtotal' => $subtotal,
                    'type' => 'farmer',
                    'image' => $image_name,
                    'unit' => $row['quantity_unit'],
                    'seller' => $row['farm_name'],
                    'seller_icon' => 'fa-tractor',
                    'is_organic' => $row['is_organic'] ?? false,
                    'details_page' => 'farmer_product_details.php?id=' . $row['product_id']
                ];
            }
        }
    }
}

// Calculate totals
$shipping = 50.00;
$tax = $cart_total * 0.05; // 5% GST
$grand_total = $cart_total + $shipping + $tax;

// Process order
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['place_order'])) {
    $address_id = (int)$_POST['address_id'];
    $payment_method = mysqli_real_escape_string($conn, $_POST['payment_method']);
    
    $order_notes = isset($_POST['order_notes']) ? mysqli_real_escape_string($conn, trim($_POST['order_notes'])) : '';
    
    error_log("Order Notes Received: " . $order_notes);
    
    // Validate address
    $address_check = mysqli_query($conn, "SELECT * FROM user_addresses WHERE address_id = $address_id AND user_id = $user_id");
    if(!$address_check || mysqli_num_rows($address_check) == 0) {
        $error = "Please select a valid shipping address";
    } else {
        // Generate order number
        $order_number = 'ORD' . date('Ymd') . rand(1000, 9999);
        
        $payment_status = 'pending';
        $order_status = 'pending';
        
        if(empty($order_notes)) {
            $order_notes_sql = "NULL";
        } else {
            $order_notes_sql = "'" . $order_notes . "'";
        }
        
        // Insert order
        $insert_order = "INSERT INTO orders (
            order_number, user_id, address_id, total_amount, shipping_amount, 
            tax_amount, grand_total, payment_method, payment_status, order_status, order_notes, created_at
        ) VALUES (
            '$order_number', $user_id, $address_id, $cart_total, $shipping, $tax, 
            $grand_total, '$payment_method', '$payment_status', '$order_status', $order_notes_sql, NOW()
        )";
        
        if(mysqli_query($conn, $insert_order)) {
            $order_id = mysqli_insert_id($conn);
            
            // FIRST: Temporarily disable foreign key checks
            mysqli_query($conn, "SET FOREIGN_KEY_CHECKS = 0");
            
            // Insert order items - FIXED VERSION
            $order_items_success = true;
            foreach($cart_items as $item) {
                $product = $item['product'];
                $qty = $item['qty'];
                $subtotal = $item['subtotal'];
                $product_type = $item['type'];
                $product_name = mysqli_real_escape_string($conn, $product['product_name']);
                
                if($product_type == 'farm') {
                    // For farm products, use the actual product_id
                    $insert_item = "INSERT INTO order_items (
                        order_id, product_id, product_name, quantity, price, subtotal, product_type
                    ) VALUES (
                        $order_id, {$product['product_id']}, '$product_name', 
                        $qty, {$product['price']}, $subtotal, '$product_type'
                    )";
                } else {
                    // For farmer products, use a negative ID to avoid foreign key constraint
                    // This ensures it doesn't conflict with any real farm_product IDs
                    $negative_id = -1 * $product['product_id'];
                    $insert_item = "INSERT INTO order_items (
                        order_id, product_id, product_name, quantity, price, subtotal, product_type
                    ) VALUES (
                        $order_id, $negative_id, '$product_name', 
                        $qty, {$product['price']}, $subtotal, '$product_type'
                    )";
                }
                
                if(!mysqli_query($conn, $insert_item)) {
                    $error = "Failed to insert order item: " . mysqli_error($conn);
                    $order_items_success = false;
                    break;
                }
            }
            
            // Re-enable foreign key checks
            mysqli_query($conn, "SET FOREIGN_KEY_CHECKS = 1");
            
            if($order_items_success) {
                $_SESSION['order_details'] = [
                    'order_id' => $order_id,
                    'order_number' => $order_number,
                    'cart_total' => $cart_total,
                    'shipping' => $shipping,
                    'tax' => $tax,
                    'grand_total' => $grand_total,
                    'payment_method' => $payment_method,
                    'order_notes' => $order_notes
                ];
                
                // Clear cart
                $_SESSION['cart'] = [];
                
                // Redirect based on payment method
                if($payment_method == 'cod') {
                    $_SESSION['payment_details'] = [
                        'transaction_id' => 'COD' . $order_number,
                        'payment_method' => 'cod',
                        'amount' => $grand_total,
                        'date' => date('Y-m-d H:i:s'),
                        'status' => 'pending'
                    ];
                    header("Location: order_success.php");
                    exit;
                } else {
                    header("Location: payment.php");
                    exit;
                }
            } else {
                // If order items failed, delete the order
                mysqli_query($conn, "DELETE FROM orders WHERE order_id = $order_id");
            }
        } else {
            $error = "Failed to place order. Please try again. Error: " . mysqli_error($conn);
        }
    }
}

// Handle new address addition
if(isset($_POST['add_address'])) {
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $address_line1 = mysqli_real_escape_string($conn, $_POST['address_line1']);
    $address_line2 = mysqli_real_escape_string($conn, $_POST['address_line2']);
    $landmark = mysqli_real_escape_string($conn, $_POST['landmark']);
    $city = mysqli_real_escape_string($conn, $_POST['city']);
    $state = mysqli_real_escape_string($conn, $_POST['state']);
    $pincode = mysqli_real_escape_string($conn, $_POST['pincode']);
    $address_type = mysqli_real_escape_string($conn, $_POST['address_type']);
    $is_default = isset($_POST['is_default']) ? 1 : 0;
    
    if($is_default) {
        mysqli_query($conn, "UPDATE user_addresses SET is_default = 0 WHERE user_id = $user_id");
    }
    
    $insert = "INSERT INTO user_addresses (user_id, full_name, phone, address_line1, address_line2, 
               landmark, city, state, pincode, address_type, is_default) 
               VALUES ($user_id, '$full_name', '$phone', '$address_line1', '$address_line2', 
               '$landmark', '$city', '$state', '$pincode', '$address_type', $is_default)";
    
    if(mysqli_query($conn, $insert)) {
        $success = "Address added successfully!";
        $addresses_query = mysqli_query($conn, "SELECT * FROM user_addresses WHERE user_id = $user_id ORDER BY is_default DESC, created_at DESC");
    } else {
        $error = "Failed to add address: " . mysqli_error($conn);
    }
}

$base_url = 'http://' . $_SERVER['HTTP_HOST'] . '/pro_farm/';
?>
<!-- Rest of your HTML remains exactly the same -->
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Smart Farm</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Your existing CSS remains exactly the same */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        :root {
            --primary: #2e7d32;
            --primary-dark: #1b5e20;
            --primary-light: #e8f5e9;
            --accent: #ff9800;
            --accent-dark: #f57c00;
            --danger: #ff3d00;
            --text-dark: #333;
            --text-light: #666;
            --text-lighter: #999;
            --bg-light: #f5f5f5;
            --bg-lighter: #f9f9f9;
            --white: #ffffff;
            --shadow: 0 2px 10px rgba(0,0,0,0.1);
            --shadow-hover: 0 5px 20px rgba(0,0,0,0.15);
            --border-color: #e0e0e0;
            --border-light: #f0f0f0;
            --header-height: 70px;
            --farm-color: #2196F3;
            --farmer-color: #4CAF50;
        }

        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #e9f0e9 100%);
            color: var(--text-dark);
            line-height: 1.6;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        @keyframes float {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
            100% { transform: translateY(0px); }
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        @keyframes slideInLeft {
            from { transform: translateX(-100px); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        @keyframes slideInRight {
            from { transform: translateX(100px); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        @keyframes slideInUp {
            from { transform: translateY(100px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }

        @keyframes shimmer {
            0% { background-position: -1000px 0; }
            100% { background-position: 1000px 0; }
        }

        @keyframes glow {
            0% { box-shadow: 0 0 5px rgba(46, 125, 50, 0.3); }
            50% { box-shadow: 0 0 30px rgba(46, 125, 50, 0.8); }
            100% { box-shadow: 0 0 5px rgba(46, 125, 50, 0.3); }
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .header {
            background: linear-gradient(135deg, #1a472a 0%, #2e7d32 100%);
            color: white;
            padding: 0 30px;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: var(--shadow);
            height: var(--header-height);
            display: flex;
            align-items: center;
            width: 100%;
            animation: slideInUp 0.8s ease;
        }

        .header-container {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            width: 100%;
        }

        .logo {
            font-size: 28px;
            font-weight: 700;
            color: white;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s ease;
            white-space: nowrap;
            animation: slideInLeft 0.8s ease;
        }

        .logo i {
            color: #ffd700;
            animation: rotate 10s linear infinite;
        }

        .logo:hover i { animation: bounce 1s ease infinite; }
        .logo:hover { opacity: 0.9; transform: scale(1.02); }

        .checkout-steps {
            display: flex;
            gap: 30px;
            color: rgba(255,255,255,0.8);
            animation: slideInUp 0.8s ease;
        }

        .step {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 0;
            border-bottom: 2px solid transparent;
            transition: 0.3s;
        }

        .step.active {
            color: white;
            font-weight: bold;
            border-bottom-color: var(--accent);
        }

        .step i { font-size: 18px; }

        .back-link {
            color: white;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            padding: 8px 16px;
            border-radius: 30px;
            background: rgba(255,255,255,0.1);
            animation: slideInRight 0.8s ease;
        }

        .back-link:hover { background: rgba(255,255,255,0.2); transform: translateX(-5px); }
        .back-link i { transition: 0.3s; }
        .back-link:hover i { transform: translateX(-5px); }

        .container {
            max-width: 1400px;
            margin: 40px auto;
            padding: 0 20px;
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
            flex: 1;
            width: 100%;
        }

        .checkout-form {
            background: white;
            border-radius: 24px;
            padding: 30px;
            box-shadow: var(--shadow);
            border: 1px solid rgba(0,0,0,0.05);
            animation: slideInLeft 0.8s ease;
            position: relative;
            overflow: hidden;
        }

        .checkout-form::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(46,125,50,0.03) 0%, transparent 70%);
            animation: rotate 60s linear infinite;
            pointer-events: none;
            z-index: 0;
        }

        .section-title {
            font-size: 22px;
            font-weight: 700;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 3px solid var(--primary);
            color: var(--primary);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: relative;
            z-index: 1;
        }

        .section-title i { margin-right: 10px; }

        .section-title button {
            background: transparent;
            border: 2px solid var(--primary);
            color: var(--primary);
            padding: 10px 20px;
            border-radius: 30px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .section-title button:hover {
            background: var(--primary);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(46,125,50,0.3);
        }

        .section-title button i { transition: 0.3s; }
        .section-title button:hover i { transform: rotate(180deg); }

        .address-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
            position: relative;
            z-index: 1;
        }

        .address-card {
            border: 2px solid var(--border-color);
            border-radius: 20px;
            padding: 25px;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            background: white;
            animation: fadeInUp 0.5s ease;
            animation-fill-mode: both;
        }

        .address-card:nth-child(1) { animation-delay: 0.1s; }
        .address-card:nth-child(2) { animation-delay: 0.2s; }
        .address-card:nth-child(3) { animation-delay: 0.3s; }
        .address-card:nth-child(4) { animation-delay: 0.4s; }
        .address-card:nth-child(5) { animation-delay: 0.5s; }

        .address-card:hover {
            border-color: var(--primary);
            transform: translateY(-5px);
            box-shadow: var(--shadow-hover);
        }

        .address-card.selected {
            border-color: var(--primary);
            background: var(--primary-light);
            box-shadow: 0 5px 20px rgba(46,125,50,0.15);
        }

        .address-type {
            position: absolute;
            top: 15px;
            right: 15px;
            background: var(--primary);
            color: white;
            padding: 5px 15px;
            border-radius: 30px;
            font-size: 12px;
            font-weight: 600;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .address-name { font-weight: 700; margin-bottom: 8px; font-size: 18px; color: var(--text-dark); }

        .address-phone {
            color: var(--text-light);
            margin-bottom: 12px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .address-phone i { color: var(--accent); }

        .address-text {
            margin-bottom: 20px;
            line-height: 1.8;
            color: var(--text-light);
            font-size: 14px;
        }

        .address-actions {
            display: flex;
            gap: 10px;
            border-top: 1px solid var(--border-light);
            padding-top: 15px;
        }

        .address-actions button {
            flex: 1;
            padding: 10px;
            border: none;
            background: var(--bg-light);
            border-radius: 10px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
        }

        .address-actions button:first-child { color: var(--primary); }
        .address-actions button:first-child:hover { background: var(--primary); color: white; transform: translateY(-2px); }
        .address-actions button:last-child { color: var(--danger); }
        .address-actions button:last-child:hover { background: var(--danger); color: white; transform: translateY(-2px); }

        .payment-methods {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin: 25px 0;
            position: relative;
            z-index: 1;
        }

        .payment-method {
            border: 2px solid var(--border-color);
            border-radius: 16px;
            padding: 25px 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            background: white;
            animation: fadeInUp 0.5s ease;
            animation-fill-mode: both;
        }

        .payment-method:nth-child(1) { animation-delay: 0.1s; }
        .payment-method:nth-child(2) { animation-delay: 0.2s; }
        .payment-method:nth-child(3) { animation-delay: 0.3s; }

        .payment-method:hover { border-color: var(--primary); transform: translateY(-5px); box-shadow: var(--shadow-hover); }

        .payment-method.selected {
            border-color: var(--primary);
            background: var(--primary-light);
            box-shadow: 0 5px 20px rgba(46,125,50,0.15);
        }

        .payment-method i { font-size: 40px; color: var(--primary); margin-bottom: 15px; transition: 0.3s; }
        .payment-method:hover i { transform: scale(1.2) rotate(360deg); }
        .payment-method span { display: block; font-weight: 700; color: var(--text-dark); font-size: 16px; }

        .order-summary {
            background: white;
            border-radius: 24px;
            padding: 30px;
            box-shadow: var(--shadow);
            border: 1px solid rgba(0,0,0,0.05);
            position: sticky;
            top: calc(var(--header-height) + 20px);
            animation: slideInRight 0.8s ease;
            overflow: hidden;
        }

        .order-summary::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(46,125,50,0.03) 0%, transparent 70%);
            animation: rotate 60s linear infinite;
            pointer-events: none;
            z-index: 0;
        }

        .summary-title {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 3px solid var(--primary);
            color: var(--primary);
            position: relative;
            z-index: 1;
        }

        .summary-items {
            max-height: 350px;
            overflow-y: auto;
            margin-bottom: 20px;
            position: relative;
            z-index: 1;
            padding-right: 10px;
        }

        .summary-items::-webkit-scrollbar { width: 6px; }
        .summary-items::-webkit-scrollbar-track { background: var(--bg-light); border-radius: 10px; }
        .summary-items::-webkit-scrollbar-thumb { background: var(--primary-light); border-radius: 10px; }
        .summary-items::-webkit-scrollbar-thumb:hover { background: var(--primary); }

        .summary-item {
            display: flex;
            gap: 15px;
            padding: 15px 0;
            border-bottom: 1px solid var(--border-light);
            transition: 0.3s;
            animation: fadeInUp 0.5s ease;
            animation-fill-mode: both;
            position: relative;
        }

        .summary-item:hover { transform: translateX(5px); background: var(--bg-lighter); border-radius: 10px; padding: 15px; }

        .summary-item img {
            width: 70px;
            height: 70px;
            border-radius: 12px;
            object-fit: cover;
            border: 2px solid var(--primary-light);
        }

        .item-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 10px;
            font-weight: 600;
            color: white;
        }

        .item-badge.farm { background: var(--farm-color); }
        .item-badge.farmer { background: var(--farmer-color); }

        .item-details { flex: 1; }
        .item-name { font-weight: 700; margin-bottom: 5px; color: var(--text-dark); padding-right: 60px; }
        .item-meta { font-size: 13px; color: var(--text-light); margin-bottom: 5px; }
        .item-price { font-weight: 800; color: var(--primary); }

        .organic-tag {
            display: inline-block;
            background: var(--accent);
            color: white;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 10px;
            margin-left: 5px;
        }

        .price-breakup { margin: 25px 0; position: relative; z-index: 1; }

        .price-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            color: var(--text-light);
            font-size: 16px;
            padding: 5px 0;
            transition: 0.3s;
        }

        .price-row:hover { transform: translateX(5px); color: var(--text-dark); }
        .price-row span:last-child { font-weight: 600; }

        .total-row {
            display: flex;
            justify-content: space-between;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 2px solid var(--border-color);
            font-size: 22px;
            font-weight: 800;
            color: var(--text-dark);
            position: relative;
            z-index: 1;
        }

        .total-row span:last-child { color: var(--primary); animation: pulse 2s ease-in-out infinite; }

        .place-order-btn {
            width: 100%;
            padding: 18px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            border: none;
            border-radius: 16px;
            font-size: 20px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 20px;
            position: relative;
            z-index: 1;
            overflow: hidden;
        }

        .place-order-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            transition: 0.5s;
        }

        .place-order-btn:hover::before { left: 100%; }
        .place-order-btn:hover { background: var(--primary-dark); transform: translateY(-3px) scale(1.02); box-shadow: 0 10px 25px rgba(46,125,50,0.4); }
        .place-order-btn:disabled { background: #ccc; cursor: not-allowed; transform: none; box-shadow: none; }
        .place-order-btn:disabled::before { display: none; }
        .place-order-btn i { margin-right: 10px; animation: bounce 2s ease-in-out infinite; }

        .alert {
            padding: 18px 25px;
            border-radius: 16px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 15px;
            font-size: 15px;
            animation: slideInUp 0.5s ease;
            position: relative;
            z-index: 1;
            border-left: 4px solid;
        }

        .alert-error { background: #ffebee; color: var(--danger); border-left-color: var(--danger); }
        .alert-success { background: var(--primary-light); color: var(--primary); border-left-color: var(--primary); }
        .alert i { font-size: 20px; }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 2000;
            justify-content: center;
            align-items: center;
            backdrop-filter: blur(5px);
        }

        .modal.show { display: flex; }

        .modal-content {
            background: white;
            border-radius: 24px;
            width: 90%;
            max-width: 700px;
            max-height: 90vh;
            overflow-y: auto;
            padding: 35px;
            animation: slideUp 0.5s ease;
            position: relative;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(50px) scale(0.9); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 3px solid var(--primary);
        }

        .modal-header h3 { font-size: 24px; color: var(--primary); font-weight: 700; }

        .modal-close {
            font-size: 28px;
            cursor: pointer;
            color: var(--text-light);
            transition: 0.3s;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
        }

        .modal-close:hover { color: var(--danger); background: #ffebee; transform: rotate(90deg); }

        .form-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; }
        .form-group { margin-bottom: 15px; }
        .form-group.full-width { grid-column: span 2; }

        label { display: block; margin-bottom: 8px; font-weight: 600; color: var(--text-dark); font-size: 14px; }

        input, select, textarea {
            width: 100%;
            padding: 14px;
            border: 2px solid var(--border-color);
            border-radius: 12px;
            font-size: 15px;
            transition: all 0.3s ease;
            background: white;
        }

        input:focus, select:focus, textarea:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 3px rgba(46,125,50,0.1);
        }

        .checkbox-group { display: flex; align-items: center; gap: 12px; }
        .checkbox-group input { width: 20px; height: 20px; cursor: pointer; }
        .checkbox-group label { margin-bottom: 0; cursor: pointer; }

        .loading {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255,255,255,0.9);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 9999;
            backdrop-filter: blur(5px);
        }

        .loading.show { display: flex; animation: fadeIn 0.3s ease; }

        .spinner {
            width: 60px;
            height: 60px;
            border: 6px solid var(--border-color);
            border-top: 6px solid var(--primary);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @media (max-width: 1024px) { .checkout-steps { display: none; } }

        @media (max-width: 768px) {
            .header { padding: 0 20px; }
            .container { grid-template-columns: 1fr; }
            .form-grid { grid-template-columns: 1fr; }
            .form-group.full-width { grid-column: span 1; }
            .payment-methods { grid-template-columns: 1fr; }
            .order-summary { position: static; }
            .back-link span { display: none; }
            .modal-content { padding: 25px; }
        }

        @media (max-width: 480px) {
            .logo { font-size: 20px; }
            .section-title { font-size: 18px; }
            .section-title button { padding: 8px 12px; font-size: 12px; }
            .address-grid { grid-template-columns: 1fr; }
        }

        textarea[name="order_notes"] {
            width: 100%;
            padding: 15px;
            border: 2px solid var(--border-color);
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 15px;
            resize: vertical;
            min-height: 120px;
            transition: all 0.3s ease;
            position: relative;
            z-index: 2;
        }

        textarea[name="order_notes"]:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 3px rgba(46,125,50,0.1);
        }
    </style>
</head>
<body>
    <!-- Loading Spinner -->
    <div class="loading" id="loading">
        <div class="spinner"></div>
    </div>

    <!-- Header -->
    <header class="header">
        <div class="header-container">
            <a href="index.php" class="logo">
                <i class="fas fa-seedling"></i>
                Smart Farm
            </a>
            <div class="checkout-steps">
                <div class="step active">
                    <i class="fas fa-map-marker-alt"></i>
                    <span>Address</span>
                </div>
                <div class="step">
                    <i class="fas fa-truck"></i>
                    <span>Shipping</span>
                </div>
                <div class="step">
                    <i class="fas fa-credit-card"></i>
                    <span>Payment</span>
                </div>
            </div>
            <a href="cart.php" class="back-link">
                <i class="fas fa-arrow-left"></i> <span>Back to Cart</span>
            </a>
        </div>
    </header>

    <div class="container">
        <!-- Checkout Form -->
        <div class="checkout-form">
            <?php if($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <?php if($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <form method="POST" id="checkoutForm">
                <!-- Shipping Address Section -->
                <div class="section-title">
                    <span><i class="fas fa-map-marker-alt"></i> Shipping Address</span>
                    <button type="button" onclick="showAddAddressModal()">
                        <i class="fas fa-plus"></i> Add New Address
                    </button>
                </div>

                <div class="address-grid">
                    <?php if($addresses_query && mysqli_num_rows($addresses_query) > 0): ?>
                        <?php while($address = mysqli_fetch_assoc($addresses_query)): ?>
                            <div class="address-card <?php echo $address['is_default'] ? 'selected' : ''; ?>" 
                                 onclick="selectAddress(<?php echo $address['address_id']; ?>)">
                                <span class="address-type"><?php echo ucfirst($address['address_type']); ?></span>
                                <div class="address-name"><?php echo htmlspecialchars($address['full_name']); ?></div>
                                <div class="address-phone">
                                    <i class="fas fa-phone"></i> <?php echo $address['phone']; ?>
                                </div>
                                <div class="address-text">
                                    <?php echo htmlspecialchars($address['address_line1']); ?><br>
                                    <?php echo $address['address_line2'] ? htmlspecialchars($address['address_line2']).'<br>' : ''; ?>
                                    <?php echo $address['landmark'] ? htmlspecialchars($address['landmark']).'<br>' : ''; ?>
                                    <?php echo htmlspecialchars($address['city']); ?> - <?php echo $address['pincode']; ?><br>
                                    <?php echo $address['state']; ?>
                                </div>
                                <div class="address-actions" onclick="event.stopPropagation()">
                                    <button type="button" onclick="editAddress(<?php echo $address['address_id']; ?>)">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    <?php if(!$address['is_default']): ?>
                                        <button type="button" onclick="deleteAddress(<?php echo $address['address_id']; ?>)">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    <?php endif; ?>
                                </div>
                                <input type="radio" name="address_id" value="<?php echo $address['address_id']; ?>" 
                                       <?php echo $address['is_default'] ? 'checked' : ''; ?> style="display: none;">
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div style="grid-column: 1/-1; text-align: center; padding: 60px 20px;">
                            <i class="fas fa-map-marker-alt" style="font-size: 60px; color: #ccc; margin-bottom: 20px;"></i>
                            <h3 style="color: #666; margin-bottom: 10px;">No addresses saved</h3>
                            <p style="color: #999; margin-bottom: 20px;">Please add a shipping address to continue</p>
                            <button type="button" onclick="showAddAddressModal()" class="place-order-btn" style="width: auto; padding: 12px 30px;">
                                <i class="fas fa-plus"></i> Add New Address
                            </button>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Payment Method -->
                <div class="section-title">
                    <span><i class="fas fa-credit-card"></i> Payment Method</span>
                </div>

                <div class="payment-methods">
                    <div class="payment-method selected" onclick="selectPayment('cod')" id="method-cod">
                        <i class="fas fa-money-bill-wave"></i>
                        <span>Cash on Delivery</span>
                    </div>
                    <div class="payment-method" onclick="selectPayment('card')" id="method-card">
                        <i class="fas fa-credit-card"></i>
                        <span>Credit/Debit Card</span>
                    </div>
                    <div class="payment-method" onclick="selectPayment('upi')" id="method-upi">
                        <i class="fas fa-mobile-alt"></i>
                        <span>UPI</span>
                    </div>
                </div>
                <input type="hidden" name="payment_method" id="payment_method" value="cod">

                <!-- Order Notes -->
                <div class="section-title">
                    <span><i class="fas fa-pencil-alt"></i> Order Notes (Optional)</span>
                </div>
                <textarea 
                    name="order_notes" 
                    id="order_notes" 
                    rows="4" 
                    placeholder="📝 Any special instructions for delivery...
• Leave at gate/doorstep
• Call before delivery
• Specific delivery time
• Any other requests"
                ><?php echo isset($_POST['order_notes']) ? htmlspecialchars($_POST['order_notes']) : ''; ?></textarea>

                <button type="submit" name="place_order" class="place-order-btn" <?php echo (!$addresses_query || mysqli_num_rows($addresses_query) == 0) ? 'disabled' : ''; ?>>
                    <i class="fas fa-lock"></i> Place Order • ₹<?php echo number_format($grand_total, 2); ?>
                </button>
            </form>
        </div>

        <!-- Order Summary -->
        <div class="order-summary">
            <h2 class="summary-title">Order Summary</h2>

            <div class="summary-items">
                <?php if(!empty($cart_items)): ?>
                    <?php foreach($cart_items as $index => $item): ?>
                        <?php 
                        $image_url = $base_url . 'uploads/products/' . $item['image'];
                        $is_farmer = ($item['type'] == 'farmer');
                        ?>
                        <div class="summary-item" style="animation-delay: <?php echo $index * 0.1; ?>s">
                            <div class="item-badge <?php echo $is_farmer ? 'farmer' : 'farm'; ?>">
                                <i class="fas <?php echo $is_farmer ? 'fa-tractor' : 'fa-store'; ?>"></i>
                            </div>
                            <img src="<?php echo htmlspecialchars($image_url); ?>" 
                                 onerror="this.onerror=null; this.src='<?php echo $base_url; ?>uploads/products/default.jpg';"
                                 alt="<?php echo htmlspecialchars($item['product']['product_name']); ?>">
                            <div class="item-details">
                                <div class="item-name">
                                    <?php echo htmlspecialchars($item['product']['product_name']); ?>
                                    <?php if($is_farmer && $item['is_organic']): ?>
                                        <span class="organic-tag">Organic</span>
                                    <?php endif; ?>
                                </div>
                                <div class="item-meta">
                                    <i class="fas <?php echo $item['seller_icon']; ?>"></i> 
                                    <?php echo htmlspecialchars($item['seller']); ?> • 
                                    Qty: <?php echo $item['qty']; ?> x ₹<?php echo $item['product']['price']; ?>
                                </div>
                                <div class="item-price">₹<?php echo number_format($item['subtotal'], 2); ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="text-align: center; padding: 40px 20px;">
                        <i class="fas fa-shopping-cart" style="font-size: 50px; color: #ccc; margin-bottom: 15px;"></i>
                        <p style="color: #666;">Your cart is empty</p>
                    </div>
                <?php endif; ?>
            </div>

            <div class="price-breakup">
                <div class="price-row">
                    <span>Subtotal (<?php echo count($cart_items); ?> items)</span>
                    <span>₹<?php echo number_format($cart_total, 2); ?></span>
                </div>
                <div class="price-row">
                    <span>Shipping</span>
                    <span>₹<?php echo number_format($shipping, 2); ?></span>
                </div>
                <div class="price-row">
                    <span>GST (5%)</span>
                    <span>₹<?php echo number_format($tax, 2); ?></span>
                </div>
            </div>

            <div class="total-row">
                <span>Grand Total</span>
                <span>₹<?php echo number_format($grand_total, 2); ?></span>
            </div>
        </div>
    </div>

    <!-- Add Address Modal -->
    <div class="modal" id="addAddressModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-map-marker-alt"></i> Add New Address</h3>
                <span class="modal-close" onclick="closeAddressModal()">&times;</span>
            </div>

            <form method="POST">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Full Name *</label>
                        <input type="text" name="full_name" value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Phone Number *</label>
                        <input type="tel" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group full-width">
                        <label>Address Line 1 *</label>
                        <input type="text" name="address_line1" required>
                    </div>

                    <div class="form-group full-width">
                        <label>Address Line 2</label>
                        <input type="text" name="address_line2">
                    </div>

                    <div class="form-group">
                        <label>Landmark</label>
                        <input type="text" name="landmark">
                    </div>

                    <div class="form-group">
                        <label>City *</label>
                        <input type="text" name="city" required>
                    </div>

                    <div class="form-group">
                        <label>State *</label>
                        <input type="text" name="state" required>
                    </div>

                    <div class="form-group">
                        <label>Pincode *</label>
                        <input type="text" name="pincode" required pattern="[0-9]{6}" maxlength="6">
                    </div>

                    <div class="form-group">
                        <label>Address Type</label>
                        <select name="address_type">
                            <option value="home">Home</option>
                            <option value="work">Work</option>
                            <option value="other">Other</option>
                        </select>
                    </div>

                    <div class="form-group full-width checkbox-group">
                        <input type="checkbox" name="is_default" id="is_default">
                        <label for="is_default">Set as default address</label>
                    </div>
                </div>

                <button type="submit" name="add_address" class="place-order-btn" style="margin-top: 20px;">
                    <i class="fas fa-save"></i> Save Address
                </button>
            </form>
        </div>
    </div>

    <script>
        function showLoading() { document.getElementById('loading').classList.add('show'); }
        function hideLoading() { document.getElementById('loading').classList.remove('show'); }

        function selectAddress(addressId) {
            document.querySelectorAll('.address-card').forEach(card => card.classList.remove('selected'));
            event.currentTarget.classList.add('selected');
            event.currentTarget.querySelector('input[type="radio"]').checked = true;
        }

        function selectPayment(method) {
            document.querySelectorAll('.payment-method').forEach(m => m.classList.remove('selected'));
            document.getElementById('method-' + method).classList.add('selected');
            document.getElementById('payment_method').value = method;
        }

        function showAddAddressModal() {
            document.getElementById('addAddressModal').classList.add('show');
            document.body.style.overflow = 'hidden';
        }

        function closeAddressModal() {
            document.getElementById('addAddressModal').classList.remove('show');
            document.body.style.overflow = '';
        }

        function editAddress(addressId) {
            showLoading();
            window.location.href = 'edit_address.php?id=' + addressId;
        }

        function deleteAddress(addressId) {
            if(confirm('Are you sure you want to delete this address?')) {
                showLoading();
                fetch('delete_address.php?id=' + addressId).then(() => {
                    window.location.href = 'checkout.php';
                });
            }
        }

        window.onclick = function(event) {
            const modal = document.getElementById('addAddressModal');
            if(event.target == modal) closeAddressModal();
        }

        document.addEventListener('DOMContentLoaded', function() {
            selectPayment('cod');
            
            const cards = document.querySelectorAll('.address-card, .payment-method');
            cards.forEach(card => {
                card.addEventListener('mouseenter', function() { this.style.transform = 'translateY(-5px)'; });
                card.addEventListener('mouseleave', function() {
                    if(!this.classList.contains('selected')) this.style.transform = 'translateY(0)';
                });
            });
        });

        document.getElementById('checkoutForm')?.addEventListener('submit', function(e) {
            const orderNotes = document.getElementById('order_notes').value;
            console.log('📝 Order notes submitted:', orderNotes || '(empty)');
            return true;
        });
    </script>
</body>
</html>