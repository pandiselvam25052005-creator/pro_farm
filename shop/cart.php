<?php
// shop/cart.php
session_start();
include "../database/db.php";

// Redirect if cart is empty
if(empty($_SESSION['cart'])) {
    header("Location: index.php");
    exit;
}

// Get cart items from both farm_products and farmer_products
$cart_items = [];
$total = 0;

foreach($_SESSION['cart'] as $id => $item) {
    // First check in farm_products
    $farm_query = "SELECT *, 'farm' as product_type, NULL as farm_name, NULL as quantity_unit 
                   FROM farm_products WHERE product_id = ?";
    $stmt = mysqli_prepare($conn, $farm_query);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $farm_result = mysqli_stmt_get_result($stmt);
    
    if($row = mysqli_fetch_assoc($farm_result)) {
        $row['cart_qty'] = $item['qty'];
        $row['subtotal'] = $row['price'] * $item['qty'];
        $row['display_unit'] = $row['unit'];
        $row['display_seller'] = $row['supplier_name'] ?: 'Smart Farm';
        $row['seller_icon'] = 'fa-store';
        $row['details_page'] = 'product_details.php?id=' . $row['product_id'];
        $total += $row['subtotal'];
        $cart_items[] = $row;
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
            $row['cart_qty'] = $item['qty'];
            $row['subtotal'] = $row['price'] * $item['qty'];
            $row['display_unit'] = $row['quantity_unit'];
            $row['display_seller'] = $row['farm_name'];
            $row['seller_icon'] = 'fa-tractor';
            $row['details_page'] = 'farmer_product_details.php?id=' . $row['product_id'];
            $total += $row['subtotal'];
            $cart_items[] = $row;
        }
    }
}

// Base URL for images
$base_url = 'http://' . $_SERVER['HTTP_HOST'] . '/pro_farm/';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart - Smart Farm</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* =========================================
           GLOBAL RESET & VARIABLES
        ========================================= */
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

        /* =========================================
           ANIMATIONS
        ========================================= */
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

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* =========================================
           HEADER - STICKY
        ========================================= */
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
            white-space: nowrap;
        }

        .logo i {
            color: #ffd700;
            animation: rotate 10s linear infinite;
        }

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
        }

        .back-link:hover {
            background: rgba(255,255,255,0.2);
            transform: translateX(-5px);
        }

        /* =========================================
           MAIN CONTAINER
        ========================================= */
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

        /* =========================================
           CART SECTION
        ========================================= */
        .cart-section {
            background: white;
            border-radius: 24px;
            padding: 30px;
            box-shadow: var(--shadow);
            border: 1px solid rgba(0,0,0,0.05);
        }

        .cart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 20px;
            border-bottom: 3px solid var(--primary);
            margin-bottom: 30px;
        }

        .cart-title {
            font-size: 32px;
            font-weight: 700;
            color: var(--text-dark);
            background: linear-gradient(135deg, var(--primary), var(--accent));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .cart-header span {
            background: var(--primary-light);
            padding: 10px 20px;
            border-radius: 30px;
            color: var(--primary);
            font-weight: 600;
            font-size: 16px;
        }

        .cart-items {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .cart-item {
            display: flex;
            gap: 25px;
            padding: 25px;
            border: 1px solid var(--border-light);
            border-radius: 20px;
            position: relative;
            transition: all 0.3s ease;
            background: white;
            animation: fadeIn 0.5s ease;
        }

        .cart-item:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-hover);
            border-color: var(--primary);
        }

        .product-type-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            color: white;
            z-index: 2;
        }

        .product-type-badge.farm {
            background: var(--farm-color);
        }

        .product-type-badge.farmer {
            background: var(--farmer-color);
        }

        .cart-item img {
            width: 140px;
            height: 140px;
            object-fit: cover;
            border-radius: 16px;
            background: var(--bg-lighter);
            border: 2px solid var(--primary-light);
            transition: 0.3s;
        }

        .cart-item:hover img {
            transform: scale(1.05);
            border-color: var(--primary);
        }

        .cart-item-details {
            flex: 1;
        }

        .cart-item-name {
            font-size: 20px;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 10px;
            transition: 0.3s;
            padding-right: 100px;
        }

        .cart-item-name:hover {
            color: var(--primary);
        }

        .cart-item-seller {
            color: var(--text-light);
            font-size: 14px;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
            background: var(--bg-lighter);
            padding: 8px 15px;
            border-radius: 30px;
            display: inline-flex;
        }

        .cart-item-seller i {
            color: var(--accent);
            transition: 0.3s;
        }

        .cart-item-seller:hover i {
            transform: rotate(360deg);
        }

        .organic-badge {
            background: var(--accent);
            color: white;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 10px;
            margin-left: 5px;
            display: inline-block;
        }

        .cart-item-price {
            font-size: 24px;
            font-weight: 800;
            color: var(--primary);
            margin-bottom: 15px;
        }

        .cart-item-price small {
            font-size: 14px;
            color: var(--text-light);
            font-weight: 400;
        }

        .cart-item-actions {
            display: flex;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
        }

        .quantity-control {
            display: flex;
            align-items: center;
            border: 2px solid var(--primary-light);
            border-radius: 12px;
            overflow: hidden;
            background: white;
            transition: 0.3s;
        }

        .quantity-control:hover {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(46,125,50,0.1);
        }

        .qty-btn {
            width: 45px;
            height: 45px;
            border: none;
            background: var(--bg-light);
            cursor: pointer;
            font-size: 20px;
            font-weight: 600;
            transition: all 0.3s ease;
            color: var(--text-dark);
        }

        .qty-btn:hover {
            background: var(--primary);
            color: white;
            transform: scale(1.1);
        }

        .qty-input {
            width: 70px;
            height: 45px;
            border: none;
            text-align: center;
            font-size: 18px;
            font-weight: 600;
            border-left: 2px solid var(--primary-light);
            border-right: 2px solid var(--primary-light);
            background: white;
            color: var(--text-dark);
        }

        .qty-input:focus {
            outline: none;
        }

        .remove-btn {
            padding: 12px 25px;
            background: #ffebee;
            color: var(--danger);
            border: 2px solid var(--danger);
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
            font-size: 14px;
        }

        .remove-btn:hover {
            background: var(--danger);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(198,40,40,0.3);
        }

        .cart-item-subtotal {
            min-width: 150px;
            text-align: right;
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            justify-content: center;
            padding: 15px;
            background: linear-gradient(135deg, var(--primary-light), var(--bg-lighter));
            border-radius: 16px;
            transition: 0.3s;
        }

        .cart-item-subtotal:hover {
            transform: scale(1.02);
            box-shadow: 0 5px 15px rgba(46,125,50,0.1);
        }

        .cart-item-subtotal span:first-child {
            font-size: 24px;
            font-weight: 800;
            color: var(--primary);
        }

        .cart-item-subtotal small {
            font-size: 12px;
            color: var(--text-light);
            font-weight: 500;
            margin-top: 5px;
        }

        /* =========================================
           SUMMARY SECTION
        ========================================= */
        .summary-section {
            background: white;
            border-radius: 24px;
            padding: 30px;
            height: fit-content;
            box-shadow: var(--shadow);
            border: 1px solid rgba(0,0,0,0.05);
            position: sticky;
            top: calc(var(--header-height) + 20px);
        }

        .summary-title {
            font-size: 24px;
            font-weight: 700;
            padding-bottom: 20px;
            border-bottom: 3px solid var(--primary);
            margin-bottom: 25px;
            color: var(--primary);
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 18px;
            color: var(--text-light);
            font-size: 16px;
            padding: 5px 0;
            transition: 0.3s;
        }

        .summary-row:hover {
            transform: translateX(5px);
            color: var(--text-dark);
        }

        .summary-row span:last-child {
            font-weight: 600;
            color: var(--text-dark);
        }

        .summary-total {
            display: flex;
            justify-content: space-between;
            margin: 25px 0;
            padding-top: 25px;
            border-top: 2px solid var(--border-color);
            font-size: 24px;
            font-weight: 800;
            color: var(--text-dark);
        }

        .summary-total span:last-child {
            color: var(--primary);
        }

        .checkout-btn {
            width: 100%;
            padding: 18px;
            background: linear-gradient(135deg, var(--accent), var(--accent-dark));
            color: white;
            border: none;
            border-radius: 16px;
            font-size: 20px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            margin-bottom: 20px;
            overflow: hidden;
            position: relative;
        }

        .checkout-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            transition: 0.5s;
        }

        .checkout-btn:hover::before {
            left: 100%;
        }

        .checkout-btn:hover {
            transform: translateY(-3px) scale(1.02);
            box-shadow: 0 10px 25px rgba(255,152,0,0.4);
        }

        .checkout-btn i {
            font-size: 22px;
            animation: bounce 2s ease-in-out infinite;
        }

        .continue-shopping {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            padding: 12px;
            transition: all 0.3s ease;
        }

        .continue-shopping:hover {
            color: var(--primary-dark);
            transform: translateX(-5px);
        }

        /* =========================================
           EMPTY CART
        ========================================= */
        .empty-cart {
            text-align: center;
            padding: 80px 20px;
        }

        .empty-cart i {
            font-size: 100px;
            color: var(--border-color);
            margin-bottom: 25px;
            animation: float 3s ease-in-out infinite;
        }

        .empty-cart h2 {
            color: var(--text-dark);
            font-size: 28px;
            margin-bottom: 15px;
        }

        .empty-cart p {
            color: var(--text-light);
            font-size: 16px;
            margin-bottom: 30px;
        }

        .shop-now-btn {
            display: inline-block;
            padding: 15px 40px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            text-decoration: none;
            border-radius: 50px;
            font-weight: 700;
            font-size: 18px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .shop-now-btn:hover {
            transform: translateY(-3px) scale(1.05);
            box-shadow: 0 10px 25px rgba(46,125,50,0.4);
        }

        /* =========================================
           NOTIFICATION & LOADING
        ========================================= */
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 25px;
            background: var(--primary);
            color: white;
            border-radius: 12px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.2);
            display: none;
            animation: slideInRight 0.3s ease;
            z-index: 10000;
            font-weight: 500;
            border-left: 4px solid var(--accent);
        }

        .notification.show {
            display: block;
        }

        .notification.error {
            background: var(--danger);
        }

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
        }

        .loading.show {
            display: flex;
        }

        .spinner {
            width: 60px;
            height: 60px;
            border: 6px solid var(--border-color);
            border-top: 6px solid var(--primary);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        /* =========================================
           RESPONSIVE DESIGN
        ========================================= */
        @media (max-width: 1024px) {
            .cart-item {
                flex-direction: column;
            }
            
            .cart-item-subtotal {
                text-align: left;
                align-items: flex-start;
                width: 100%;
            }
            
            .cart-item-name {
                padding-right: 0;
            }
        }

        @media (max-width: 768px) {
            .container {
                grid-template-columns: 1fr;
            }
            
            .header {
                padding: 0 20px;
            }
            
            .logo {
                font-size: 24px;
            }
            
            .cart-item-actions {
                flex-direction: column;
                align-items: flex-start;
                width: 100%;
            }
            
            .quantity-control {
                width: 100%;
            }
            
            .qty-btn, .qty-input {
                height: 50px;
            }
            
            .remove-btn {
                width: 100%;
                justify-content: center;
            }
            
            .summary-section {
                position: static;
            }
            
            .back-link span {
                display: none;
            }
        }

        @media (max-width: 480px) {
            .cart-title {
                font-size: 24px;
            }
            
            .cart-item img {
                width: 100px;
                height: 100px;
            }
            
            .cart-item-name {
                font-size: 18px;
            }
            
            .cart-item-price {
                font-size: 20px;
            }
        }
    </style>
</head>
<body>
    <!-- Loading Spinner -->
    <div class="loading" id="loading">
        <div class="spinner"></div>
    </div>

    <!-- Notification -->
    <div class="notification" id="notification"></div>

    <!-- Header -->
    <header class="header">
        <div class="header-container">
            <a href="index.php" class="logo">
                <i class="fas fa-seedling"></i>
                Smart Farm
            </a>
            <a href="index.php" class="back-link">
                <i class="fas fa-arrow-left"></i> <span>Continue Shopping</span>
            </a>
        </div>
    </header>

    <div class="container">
        <!-- Cart Section -->
        <div class="cart-section">
            <div class="cart-header">
                <h1 class="cart-title">Shopping Cart</h1>
                <span><?php echo count($cart_items); ?> <?php echo count($cart_items) == 1 ? 'item' : 'items'; ?></span>
            </div>

            <?php if(!empty($cart_items)): ?>
                <div class="cart-items" id="cartItems">
                    <?php foreach($cart_items as $index => $item): ?>
                        <?php 
                        // Get image based on product type
                        if($item['product_type'] == 'farmer') {
                            $images = !empty($item['product_images']) ? json_decode($item['product_images'], true) : [];
                            $image_name = !empty($images) && is_array($images) ? $images[0] : 'default.jpg';
                        } else {
                            $image_name = 'default.jpg';
                            if(!empty($item['product_img'])) {
                                $image_name = basename($item['product_img']);
                            }
                        }
                        $image_url = $base_url . 'uploads/products/' . $image_name;
                        $is_farmer = ($item['product_type'] == 'farmer');
                        ?>
                        <div class="cart-item" id="cart-item-<?php echo $item['product_id']; ?>" data-price="<?php echo $item['price']; ?>" data-type="<?php echo $item['product_type']; ?>">
                            <div class="product-type-badge <?php echo $is_farmer ? 'farmer' : 'farm'; ?>">
                                <i class="fas <?php echo $is_farmer ? 'fa-tractor' : 'fa-store'; ?>"></i>
                                <?php echo $is_farmer ? 'Farmer' : 'Farm'; ?>
                            </div>
                            
                            <img src="<?php echo $image_url; ?>" 
                                 onerror="this.onerror=null; this.src='<?php echo $base_url; ?>uploads/products/default.jpg';"
                                 alt="<?php echo htmlspecialchars($item['product_name']); ?>">
                            
                            <div class="cart-item-details">
                                <a href="<?php echo $item['details_page']; ?>" class="cart-item-name">
                                    <?php echo htmlspecialchars($item['product_name']); ?>
                                </a>
                                <div class="cart-item-seller">
                                    <i class="fas <?php echo $item['seller_icon']; ?>"></i>
                                    <?php echo htmlspecialchars($item['display_seller']); ?>
                                    <?php if($is_farmer && isset($item['is_organic']) && $item['is_organic']): ?>
                                        <span class="organic-badge">Organic</span>
                                    <?php endif; ?>
                                </div>
                                <div class="cart-item-price">
                                    ₹<?php echo number_format($item['price'], 2); ?> 
                                    <small>/ <?php echo $item['display_unit']; ?></small>
                                </div>
                                
                                <div class="cart-item-actions">
                                    <div class="quantity-control">
                                        <button class="qty-btn" onclick="updateQuantity(<?php echo $item['product_id']; ?>, -1)">−</button>
                                        <input type="text" class="qty-input" id="qty-<?php echo $item['product_id']; ?>" 
                                               value="<?php echo $item['cart_qty']; ?>" readonly>
                                        <button class="qty-btn" onclick="updateQuantity(<?php echo $item['product_id']; ?>, 1)">+</button>
                                    </div>
                                    
                                    <button class="remove-btn" onclick="removeItem(<?php echo $item['product_id']; ?>)">
                                        <i class="fas fa-trash"></i> Remove
                                    </button>
                                </div>
                            </div>
                            
                            <div class="cart-item-subtotal">
                                <span>₹<?php echo number_format($item['subtotal'], 2); ?></span>
                                <small>Subtotal</small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-cart">
                    <i class="fas fa-shopping-cart"></i>
                    <h2>Your cart is empty</h2>
                    <p>Looks like you haven't added any items to your cart yet</p>
                    <a href="index.php" class="shop-now-btn">Start Shopping</a>
                </div>
            <?php endif; ?>
        </div>

        <!-- Summary Section -->
        <?php if(!empty($cart_items)): ?>
        <div class="summary-section">
            <h2 class="summary-title">Order Summary</h2>
            
            <div class="summary-row">
                <span>Subtotal (<span id="itemCount"><?php echo count($cart_items); ?></span> items)</span>
                <span id="summarySubtotal">₹<?php echo number_format($total, 2); ?></span>
            </div>
            
            <div class="summary-row">
                <span>Shipping</span>
                <span>₹50.00</span>
            </div>
            
            <div class="summary-row">
                <span>GST (5%)</span>
                <span id="summaryTax">₹<?php echo number_format($total * 0.05, 2); ?></span>
            </div>
            
            <div class="summary-total">
                <span>Total Amount</span>
                <span id="summaryTotal">₹<?php echo number_format($total + 50 + ($total * 0.05), 2); ?></span>
            </div>
            
            <button class="checkout-btn" onclick="proceedToCheckout()">
                <i class="fas fa-lock"></i> Proceed to Checkout
            </button>
            
            <a href="index.php" class="continue-shopping">
                <i class="fas fa-arrow-left"></i> Continue Shopping
            </a>
        </div>
        <?php endif; ?>
    </div>

    <script>
        // Show loading spinner
        function showLoading() {
            document.getElementById('loading').classList.add('show');
        }

        // Hide loading spinner
        function hideLoading() {
            document.getElementById('loading').classList.remove('show');
        }

        // Show notification
        function showNotification(message, type = 'success') {
            const notification = document.getElementById('notification');
            notification.textContent = message;
            notification.className = 'notification show';
            notification.style.background = type === 'success' ? '#2e7d32' : '#c62828';
            
            setTimeout(() => {
                notification.classList.remove('show');
            }, 3000);
        }

        // Update quantity function
        function updateQuantity(productId, change) {
            const qtyInput = document.getElementById('qty-' + productId);
            let currentQty = parseInt(qtyInput.value);
            let newQty = currentQty + change;
            
            if(newQty < 1) {
                if(confirm('Remove this item from cart?')) {
                    removeItem(productId);
                }
                return;
            }
            
            showLoading();
            
            fetch('ajax/update_cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'product_id=' + productId + '&change=' + change
            })
            .then(response => response.json())
            .then(data => {
                hideLoading();
                if(data.success) {
                    qtyInput.value = newQty;
                    
                    // Get price from data attribute
                    const cartItem = document.getElementById('cart-item-' + productId);
                    const price = parseFloat(cartItem.dataset.price);
                    const subtotal = price * newQty;
                    
                    // Update subtotal display
                    const subtotalElement = cartItem.querySelector('.cart-item-subtotal span:first-child');
                    subtotalElement.textContent = '₹' + subtotal.toFixed(2);
                    
                    // Update summary
                    updateSummary();
                    
                    showNotification('Cart updated successfully');
                } else {
                    showNotification(data.message || 'Failed to update cart', 'error');
                }
            })
            .catch(error => {
                hideLoading();
                showNotification('Error updating cart', 'error');
                console.error('Error:', error);
            });
        }

        // Remove item function
        function removeItem(productId) {
            if(!confirm('Are you sure you want to remove this item from your cart?')) {
                return;
            }
            
            showLoading();
            
            fetch('ajax/remove_from_cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'product_id=' + productId
            })
            .then(response => response.json())
            .then(data => {
                hideLoading();
                if(data.success) {
                    const cartItem = document.getElementById('cart-item-' + productId);
                    cartItem.style.transform = 'scale(0.8)';
                    cartItem.style.opacity = '0';
                    
                    setTimeout(() => {
                        cartItem.remove();
                        
                        // Update item count in header
                        const cartItems = document.querySelectorAll('.cart-item');
                        const itemCount = cartItems.length;
                        
                        if(itemCount === 0) {
                            location.reload(); // Reload to show empty cart message
                        } else {
                            document.querySelector('.cart-header span').textContent = itemCount + ' ' + (itemCount === 1 ? 'item' : 'items');
                            document.getElementById('itemCount').textContent = itemCount;
                            updateSummary();
                        }
                        
                        showNotification('Item removed from cart');
                    }, 300);
                } else {
                    showNotification(data.message || 'Failed to remove item', 'error');
                }
            })
            .catch(error => {
                hideLoading();
                showNotification('Error removing item', 'error');
                console.error('Error:', error);
            });
        }

        // Update summary function
        function updateSummary() {
            let subtotal = 0;
            const cartItems = document.querySelectorAll('.cart-item');
            
            cartItems.forEach(item => {
                const price = parseFloat(item.dataset.price);
                const qty = parseInt(item.querySelector('.qty-input').value);
                subtotal += price * qty;
            });
            
            const shipping = 50.00;
            const tax = subtotal * 0.05;
            const total = subtotal + shipping + tax;
            
            document.getElementById('summarySubtotal').textContent = '₹' + subtotal.toFixed(2);
            document.getElementById('summaryTax').textContent = '₹' + tax.toFixed(2);
            document.getElementById('summaryTotal').textContent = '₹' + total.toFixed(2);
        }

        // Proceed to checkout
        function proceedToCheckout() {
            showLoading();
            setTimeout(() => {
                window.location.href = 'checkout.php';
            }, 500);
        }

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            // Add hover effect to cart items
            const cartItems = document.querySelectorAll('.cart-item');
            cartItems.forEach(item => {
                item.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-5px)';
                });
                item.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });
        });
    </script>
</body>
</html>