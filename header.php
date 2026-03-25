<?php
// /pro_farm/header.php
// This header file should be included in all pages after session_start() and user data is fetched

// Set default values if not already set
$page_title = $page_title ?? 'FarmCare';
$active_nav = $active_nav ?? 'home';
$cart_count = $cart_count ?? 0;
$search_val = $search_val ?? '';

// Get user details - check if $user is already set from the page
$user_name = '';
$user_first = '';
$is_logged = isset($_SESSION['user_id']);

if($is_logged) {
    // If $user is already set from the including page, use it
    if(isset($user) && isset($user['full_name'])) {
        $user_name = htmlspecialchars($user['full_name']);
        $user_first = htmlspecialchars(explode(' ', trim($user['full_name']))[0]);
    } 
    // Otherwise try to get user from session if full_name is stored
    elseif(isset($_SESSION['full_name'])) {
        $user_name = htmlspecialchars($_SESSION['full_name']);
        $user_first = htmlspecialchars(explode(' ', trim($_SESSION['full_name']))[0]);
    }
}

// Set base URL for images
$base_url = 'http://' . $_SERVER['HTTP_HOST'] . '/pro_farm/';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        /* =========================================
           GLOBAL RESET
        ========================================= */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        :root {
            --fc-dark: #1a472a;
            --fc-green: #2e7d32;
            --fc-lite: #e8f5e9;
            --fc-gold: #ffd700;
            --fc-org: #ff9800;
            --fc-org2: #f57c00;
            --fc-red: #ff3d00;
            --fc-white: #ffffff;
            --fc-text: #333;
            --fc-text-light: #666;
            --fc-shadow: 0 2px 10px rgba(0,0,0,0.1);
            --fc-shadow-hover: 0 5px 20px rgba(0,0,0,0.15);
            --fc-h: 70px;
        }

        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #e9f0e9 100%);
            color: var(--fc-text);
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
        @keyframes slideInUp {
            from { transform: translateY(100px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        @keyframes slideInLeft {
            from { transform: translateX(-100px); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        @keyframes slideInRight {
            from { transform: translateX(100px); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes slideIn {
            from { opacity: 0; transform: translateX(20px); }
            to { opacity: 1; transform: translateX(0); }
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

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* =========================================
           HEADER STYLES
        ========================================= */
        .fc-header {
            background: linear-gradient(135deg, var(--fc-dark) 0%, var(--fc-green) 100%);
            height: var(--fc-h);
            padding: 0 30px;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: var(--fc-shadow);
            display: flex;
            align-items: center;
            width: 100%;
            animation: slideInUp 0.8s ease;
        }

        .fc-inner {
            width: 100%;
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }

        /* Logo */
        .fc-logo {
            font-family: 'Playfair Display', serif;
            font-size: 24px;
            color: var(--fc-white);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 9px;
            white-space: nowrap;
            flex-shrink: 0;
            transition: opacity 0.3s, transform 0.3s;
            animation: slideInLeft 0.8s ease;
        }

        .fc-logo i {
            color: var(--fc-gold);
            animation: rotate 10s linear infinite;
            font-size: 20px;
        }

        .fc-logo:hover {
            opacity: 0.9;
            transform: scale(1.02);
        }

        .fc-logo:hover i {
            animation: bounce 1s ease infinite;
        }

        /* Navigation */
        .fc-nav {
            display: flex;
            gap: 3px;
            align-items: center;
            flex-shrink: 0;
        }

        .fc-nav a {
            color: var(--fc-white);
            text-decoration: none;
            padding: 7px 12px;
            border-radius: 25px;
            font-size: 13.5px;
            font-weight: 500;
            font-family: 'DM Sans', sans-serif;
            display: flex;
            align-items: center;
            gap: 5px;
            white-space: nowrap;
            position: relative;
            overflow: hidden;
            transition: background 0.3s, transform 0.2s;
        }

        .fc-nav a::after {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.14), transparent);
            transition: 0.5s;
        }

        .fc-nav a:hover::after {
            left: 100%;
        }

        .fc-nav a:hover {
            background: rgba(255,255,255,0.17);
            transform: translateY(-2px);
        }

        .fc-nav a.active {
            background: rgba(255,255,255,0.25);
            font-weight: 600;
        }

        /* Search Bar */
        .fc-search {
            flex: 1;
            max-width: 500px;
            min-width: 180px;
            display: flex;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.2);
            animation: slideInUp 1s ease;
        }

        .fc-search input {
            flex: 1;
            padding: 10px 16px;
            border: none;
            font-size: 14px;
            outline: none;
            font-family: 'DM Sans', sans-serif;
            color: var(--fc-text);
        }

        .fc-search input::placeholder {
            color: #aaa;
        }

        .fc-search input:focus {
            outline: 2px solid var(--fc-org);
        }

        .fc-search button {
            padding: 10px 18px;
            background: var(--fc-org);
            color: var(--fc-white);
            border: none;
            cursor: pointer;
            font-size: 15px;
            font-weight: 600;
            font-family: 'DM Sans', sans-serif;
            display: flex;
            align-items: center;
            gap: 6px;
            white-space: nowrap;
            transition: background 0.3s, transform 0.2s;
        }

        .fc-search button:hover {
            background: var(--fc-org2);
            transform: translateY(-2px);
        }

        /* Right Actions */
        .fc-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
            animation: slideInRight 0.8s ease;
        }

        /* Welcome Message */
        .fc-welcome {
            display: flex;
            align-items: center;
            gap: 6px;
            background: rgba(255,255,255,0.12);
            padding: 6px 13px;
            border-radius: 30px;
            font-size: 13.5px;
            font-weight: 500;
            font-family: 'DM Sans', sans-serif;
            color: var(--fc-white);
            white-space: nowrap;
            transition: background 0.3s;
            animation: pulse 2s ease-in-out infinite;
        }

        .fc-welcome:hover {
            background: rgba(255,255,255,0.22);
            transform: translateY(-2px);
        }

        .fc-welcome i {
            color: var(--fc-gold);
        }

        /* Profile Dropdown */
        .fc-udrop {
            position: relative;
        }

        .fc-uname {
            display: flex;
            align-items: center;
            gap: 7px;
            background: rgba(255,255,255,0.12);
            padding: 7px 14px;
            border-radius: 30px;
            cursor: pointer;
            color: var(--fc-white);
            border: none;
            font-size: 13.5px;
            font-weight: 500;
            font-family: 'DM Sans', sans-serif;
            white-space: nowrap;
            transition: background 0.3s, transform 0.2s;
        }

        .fc-uname:hover {
            background: rgba(255,255,255,0.22);
            transform: translateY(-2px);
        }

        .fc-uname .chev {
            font-size: 11px;
            opacity: 0.8;
            transition: transform 0.3s;
        }

        .fc-uname.open .chev {
            transform: rotate(180deg);
        }

        .fc-umenu {
            position: absolute;
            top: calc(100% + 8px);
            right: 0;
            background: var(--fc-white);
            border-radius: 14px;
            box-shadow: 0 12px 35px rgba(0,0,0,0.16);
            min-width: 210px;
            display: none;
            z-index: 1100;
            overflow: hidden;
            animation: slideDown 0.3s ease;
        }

        .fc-umenu.open {
            display: block;
        }

        .fc-umenu a {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 17px;
            color: var(--fc-text);
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            font-family: 'DM Sans', sans-serif;
            border-bottom: 1px solid #f0f0f0;
            transition: background 0.2s, transform 0.2s;
        }

        .fc-umenu a:last-child {
            border-bottom: none;
        }

        .fc-umenu a:hover {
            background: var(--fc-lite);
            color: var(--fc-green);
            transform: translateX(4px);
        }

        .fc-umenu a i {
            width: 17px;
            color: var(--fc-green);
        }

        .fc-umenu .fc-div {
            height: 1px;
            background: #f0f0f0;
            margin: 4px 0;
        }

        .fc-umenu a.fc-logout {
            color: var(--fc-red);
        }

        .fc-umenu a.fc-logout i {
            color: var(--fc-red);
        }

        /* Cart Icon */
        .fc-cart {
            position: relative;
            color: var(--fc-white);
            font-size: 21px;
            padding: 7px 9px;
            text-decoration: none;
            display: flex;
            align-items: center;
            transition: transform 0.3s;
            cursor: pointer;
        }

        .fc-cart:hover {
            transform: scale(1.18) rotate(8deg);
        }

        .fc-cart-badge {
            position: absolute;
            top: -3px;
            right: -4px;
            background: var(--fc-red);
            color: var(--fc-white);
            font-size: 10px;
            font-weight: 700;
            min-width: 19px;
            height: 19px;
            border-radius: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0 4px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.25);
            animation: pulse 1.5s infinite;
        }

        /* Cart Preview */
        .cart-preview {
            position: fixed;
            top: calc(var(--fc-h) + 10px);
            right: 20px;
            width: 350px;
            background: var(--fc-white);
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            display: none;
            z-index: 1000;
            max-height: 500px;
            overflow-y: auto;
            border: 1px solid var(--fc-lite);
            animation: slideIn 0.3s ease;
        }

        .cart-preview.show {
            display: block;
        }

        .cart-header {
            padding: 15px;
            background: linear-gradient(135deg, var(--fc-dark), var(--fc-green));
            color: var(--fc-white);
            font-weight: bold;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 2;
        }

        .cart-items {
            max-height: 300px;
            overflow-y: auto;
            padding: 0;
        }

        .cart-item {
            display: flex;
            align-items: center;
            padding: 12px;
            border-bottom: 1px solid var(--fc-lite);
            gap: 12px;
            transition: 0.3s;
        }

        .cart-item:hover {
            background: var(--fc-lite);
        }

        .cart-item img {
            width: 50px;
            height: 50px;
            border-radius: 8px;
            object-fit: cover;
            border: 1px solid var(--fc-lite);
        }

        .cart-item-details {
            flex: 1;
        }

        .cart-item-name {
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 3px;
            color: var(--fc-text);
        }

        .cart-item-price {
            font-size: 13px;
            color: var(--fc-green);
            font-weight: 600;
        }

        .cart-item-qty {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .qty-btn {
            width: 25px;
            height: 25px;
            border: none;
            background: var(--fc-lite);
            border-radius: 5px;
            cursor: pointer;
            transition: 0.3s;
            font-weight: 600;
            color: var(--fc-text);
        }

        .qty-btn:hover {
            background: var(--fc-green);
            color: var(--fc-white);
            transform: scale(1.1);
        }

        .cart-footer {
            padding: 15px;
            border-top: 2px solid var(--fc-lite);
            background: var(--fc-white);
            position: sticky;
            bottom: 0;
        }

        .cart-total {
            display: flex;
            justify-content: space-between;
            font-weight: bold;
            margin-bottom: 10px;
            font-size: 16px;
            color: var(--fc-text);
        }

        .btn-checkout {
            display: block;
            width: 100%;
            padding: 12px;
            background: var(--fc-org);
            color: var(--fc-white);
            text-align: center;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: 0.3s;
            border: none;
            cursor: pointer;
        }

        .btn-checkout:hover {
            background: var(--fc-org2);
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(255,152,0,0.4);
        }

        /* Hamburger Menu */
        .fc-hburg {
            display: none;
            background: transparent;
            border: none;
            color: var(--fc-white);
            font-size: 22px;
            cursor: pointer;
            padding: 6px;
            transition: color 0.3s;
            flex-shrink: 0;
        }

        .fc-hburg:hover {
            color: var(--fc-gold);
        }

        /* Mobile Drawer */
        .fc-drawer {
            display: none;
            flex-direction: column;
            position: fixed;
            top: var(--fc-h);
            left: 0;
            width: 100%;
            background: linear-gradient(135deg, var(--fc-dark), var(--fc-green));
            padding: 10px 18px 22px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.25);
            z-index: 999;
            animation: slideDown 0.3s ease;
            max-height: calc(100vh - var(--fc-h));
            overflow-y: auto;
        }

        .fc-drawer.open {
            display: flex;
        }

        .fc-drawer a {
            color: var(--fc-white);
            text-decoration: none;
            padding: 12px 15px;
            border-radius: 10px;
            font-size: 14.5px;
            font-weight: 500;
            font-family: 'DM Sans', sans-serif;
            display: flex;
            align-items: center;
            gap: 11px;
            border-bottom: 1px solid rgba(255,255,255,0.08);
            transition: background 0.25s;
        }

        .fc-drawer a:hover {
            background: rgba(255,255,255,0.14);
        }

        .fc-drawer a:last-child {
            border-bottom: none;
        }

        .fc-drawer .fc-mob-divider {
            height: 1px;
            background: rgba(255,255,255,0.15);
            margin: 8px 0;
        }

        .fc-mob-search {
            display: flex;
            margin: 10px 0 6px;
            border-radius: 8px;
            overflow: hidden;
        }

        .fc-mob-search input {
            flex: 1;
            padding: 10px 13px;
            border: none;
            font-size: 14px;
            outline: none;
        }

        .fc-mob-search button {
            padding: 10px 14px;
            background: var(--fc-org);
            color: #fff;
            border: none;
            cursor: pointer;
            font-size: 15px;
        }

        /* Loading Spinner */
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
            animation: fadeIn 0.3s ease;
        }

        .loading.show {
            display: flex;
        }

        .spinner {
            width: 50px;
            height: 50px;
            border: 5px solid #f3f3f3;
            border-top: 5px solid var(--fc-green);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        /* Notification */
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 25px;
            background: var(--fc-green);
            color: white;
            border-radius: 8px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            display: none;
            animation: slideIn 0.3s ease;
            z-index: 2000;
            font-weight: 500;
        }

        .notification.show {
            display: block;
        }

        .notification.error {
            background: var(--fc-red);
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .fc-nav a span.nav-label {
                display: none;
            }
            .fc-search {
                max-width: 300px;
            }
        }

        @media (max-width: 900px) {
            .fc-welcome {
                display: none;
            }
            .fc-search {
                max-width: 260px;
            }
        }

        @media (max-width: 768px) {
            .fc-nav {
                display: none;
            }
            .fc-hburg {
                display: flex;
            }
            .fc-header {
                height: auto;
                min-height: var(--fc-h);
                padding: 10px 18px;
            }
            .fc-inner {
                flex-wrap: wrap;
                row-gap: 8px;
            }
            .fc-search {
                order: 3;
                flex: 1 1 100%;
                max-width: none;
                margin-top: 2px;
            }
            .fc-search button span {
                display: none;
            }
            .fc-uname span {
                display: none;
            }
            .fc-actions {
                gap: 4px;
            }
            .cart-preview {
                width: 300px;
                right: 10px;
            }
        }

        @media (max-width: 480px) {
            .fc-logo {
                font-size: 20px;
            }
            .fc-cart {
                font-size: 19px;
            }
            .cart-preview {
                width: 280px;
                right: 5px;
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
<header class="fc-header">
    <div class="fc-inner">
        <!-- Logo -->
        <a href="/pro_farm/index.php" class="fc-logo">
            <i class="fa-solid fa-seedling"></i>
            FarmCare
        </a>

        <!-- Navigation Links -->
        <nav class="fc-nav">
            <a href="/pro_farm/index.php" class="<?php echo $active_nav === 'home' ? 'active' : ''; ?>">
                <i class="fa-solid fa-house"></i><span class="nav-label"> Home</span>
            </a>
            <a href="/pro_farm/shop/about.php" class="<?php echo $active_nav === 'about' ? 'active' : ''; ?>">
                <i class="fa-solid fa-circle-info"></i><span class="nav-label"> About</span>
            </a>
            <a href="/pro_farm/shop/news.php" class="<?php echo $active_nav === 'news' ? 'active' : ''; ?>">
                <i class="fa-solid fa-newspaper"></i><span class="nav-label"> News</span>
            </a>
            <a href="/pro_farm/shop/index.php">
                    <i class="fa-solid fa-shop"></i><span> Farm Products</span>
                </a>
            <a href="shop/farmer-products.php" class="<?php echo $active_nav==='products' ?'active':''; ?>">
    <i class="fa-solid fa-tractor"></i><span class="nav-label"> Farmer Products</span>
            <a href="/pro_farm/shop/contact.php" class="<?php echo $active_nav === 'contact' ? 'active' : ''; ?>">
                <i class="fa-solid fa-envelope"></i><span class="nav-label"> Contact</span>
            </a>
        </nav>

        <!-- Search Bar -->
        <form class="fc-search" method="GET" action="/pro_farm/shop/index.php">
            <input type="text" name="search" placeholder="Search seeds, fertilizers..." value="<?php echo $search_val; ?>">
            <button type="submit">
                <i class="fa-solid fa-magnifying-glass"></i>
                <span>Search</span>
            </button>
        </form>

        <!-- Right Actions -->
        <div class="fc-actions">
            <?php if($is_logged && !empty($user_first)): ?>
            <div class="fc-welcome">
                <i class="fa-solid fa-hand-peace"></i>
                Hi, <?php echo $user_first; ?>
            </div>
            <?php endif; ?>

            <!-- Profile Dropdown -->
            <div class="fc-udrop">
                <div class="fc-uname" id="fcUname" onclick="fcDropdown()">
                    <i class="fa-solid fa-circle-user"></i>
                    <span><?php echo $user_first ?: 'Account'; ?></span>
                    <i class="fa-solid fa-chevron-down chev"></i>
                </div>

                <div class="fc-umenu" id="fcUmenu">
                    <?php if($is_logged): ?>
                        <a href="/pro_farm/shop/profile.php"><i class="fa-solid fa-user"></i> My Profile</a>
                        <a href="/pro_farm/shop/orders.php"><i class="fa-solid fa-bag-shopping"></i> My Orders</a>
                        <a href="/pro_farm/shop/wishlist.php"><i class="fa-solid fa-heart"></i> Wishlist</a>
                        <a href="/pro_farm/shop/settings.php"><i class="fa-solid fa-gear"></i> Settings</a>
                        <div class="fc-div"></div>
                        <a href="/pro_farm/shop/logout.php" class="fc-logout">
                            <i class="fa-solid fa-right-from-bracket"></i> Logout
                        </a>
                    <?php else: ?>
                        <a href="/pro_farm/shop/login.php"><i class="fa-solid fa-right-to-bracket"></i> Login</a>
                        <a href="/pro_farm/shop/register.php"><i class="fa-solid fa-user-plus"></i> Register</a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Cart Icon -->
            <a href="javascript:void(0);" class="fc-cart" id="fcCartBtn" onclick="toggleCartPreview()">
                <i class="fa-solid fa-cart-shopping"></i>
                <span class="fc-cart-badge" id="fcCartCount"><?php echo intval($cart_count); ?></span>
            </a>
        </div>

        <!-- Hamburger Menu Button -->
        <button class="fc-hburg" onclick="fcToggleDrawer()" aria-label="Menu">
            <i class="fa-solid fa-bars" id="fcHIcon"></i>
        </button>
    </div>
</header>

<!-- Cart Preview -->
<div class="cart-preview" id="cartPreview">
    <div class="cart-header">
        <span>Shopping Cart</span>
        <span id="cartItemCount"><?php echo intval($cart_count); ?> items</span>
    </div>
    <div class="cart-items" id="cartItems"></div>
    <div class="cart-footer">
        <div class="cart-total">
            <span>Total:</span>
            <span id="cartTotal">₹0.00</span>
        </div>
        <a href="/pro_farm/shop/checkout.php" class="btn-checkout">Checkout</a>
    </div>
</div>

<!-- Mobile Drawer -->
<nav class="fc-drawer" id="fcDrawer">
    <form class="fc-mob-search" method="GET" action="/pro_farm/shop/index.php">
        <input type="text" name="search" placeholder="Search products..." value="<?php echo $search_val; ?>">
        <button type="submit"><i class="fa-solid fa-magnifying-glass"></i></button>
    </form>

    <a href="/pro_farm/index.php"><i class="fa-solid fa-house"></i> Home</a>
    <a href="/pro_farm/shop/about.php"><i class="fa-solid fa-circle-info"></i> About Us</a>
    <a href="/pro_farm/shop/news.php"><i class="fa-solid fa-newspaper"></i> News</a>
    <a href="/pro_farm/shop/index.php"><i class="fa-solid fa-cart-shopping"></i> Shop</a>
    <a href="/pro_farm/shop/farmer-products.php"><i class="fa-solid fa-wheat-awn"></i> Farmer Products</a>
    <a href="/pro_farm/shop/contact.php"><i class="fa-solid fa-envelope"></i> Contact</a>

    <div class="fc-mob-divider"></div>
    <?php if($is_logged): ?>
        <a href="/pro_farm/shop/profile.php"><i class="fa-solid fa-user"></i> My Profile</a>
        <a href="/pro_farm/shop/orders.php"><i class="fa-solid fa-bag-shopping"></i> My Orders</a>
        <a href="/pro_farm/shop/wishlist.php"><i class="fa-solid fa-heart"></i> Wishlist</a>
        <a href="/pro_farm/shop/settings.php"><i class="fa-solid fa-gear"></i> Settings</a>
        <a href="/pro_farm/shop/logout.php" style="color:#ff8a80;"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
    <?php else: ?>
        <a href="/pro_farm/shop/login.php"><i class="fa-solid fa-right-to-bracket"></i> Login</a>
        <a href="/pro_farm/shop/register.php"><i class="fa-solid fa-user-plus"></i> Register</a>
    <?php endif; ?>
</nav>

<script>
// Base URL
const baseUrl = '<?php echo $base_url; ?>';

// Toggle Profile Dropdown
function fcDropdown() {
    document.getElementById('fcUmenu')?.classList.toggle('open');
    document.getElementById('fcUname')?.classList.toggle('open');
}

// Toggle Mobile Drawer
function fcToggleDrawer() {
    const d = document.getElementById('fcDrawer');
    const i = document.getElementById('fcHIcon');
    d.classList.toggle('open');
    i.className = d.classList.contains('open') ? 'fa-solid fa-xmark' : 'fa-solid fa-bars';
}

// Toggle Cart Preview
function toggleCartPreview() {
    const preview = document.getElementById('cartPreview');
    preview.classList.toggle('show');
    if (preview.classList.contains('show')) {
        updateCartPreview();
    }
}

// Update Cart Preview
function updateCartPreview() {
    fetch('/pro_farm/shop/ajax/get_cart_preview.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const cartItems = document.getElementById('cartItems');
                const cartTotal = document.getElementById('cartTotal');
                const cartItemCount = document.getElementById('cartItemCount');
                
                if (data.items.length === 0) {
                    cartItems.innerHTML = '<div style="padding: 30px; text-align: center; color: #666;">Your cart is empty</div>';
                    cartTotal.textContent = '₹0.00';
                    cartItemCount.textContent = '0 items';
                } else {
                    let html = '';
                    let total = 0;
                    
                    data.items.forEach(item => {
                        total += item.subtotal;
                        let imageFile = item.image ? item.image.split('/').pop().split('\\').pop() : 'default.jpg';
                        
                        html += `
                            <div class="cart-item">
                                <img src="${baseUrl}uploads/products/${imageFile}" 
                                     onerror="this.src='${baseUrl}uploads/products/default.jpg'; this.onerror=null;"
                                     alt="${item.name}">
                                <div class="cart-item-details">
                                    <div class="cart-item-name">${item.name}</div>
                                    <div class="cart-item-price">₹${parseFloat(item.price).toFixed(2)}</div>
                                </div>
                                <div class="cart-item-qty">
                                    <button class="qty-btn" onclick="updateCartQuantity(${item.id}, -1)">-</button>
                                    <span>${item.qty}</span>
                                    <button class="qty-btn" onclick="updateCartQuantity(${item.id}, 1)">+</button>
                                    <button class="qty-btn" onclick="removeFromCart(${item.id})" style="color: #ff3d00;">×</button>
                                </div>
                            </div>
                        `;
                    });
                    
                    cartItems.innerHTML = html;
                    cartTotal.textContent = '₹' + total.toFixed(2);
                    cartItemCount.textContent = data.items.length + ' items';
                }
            }
        })
        .catch(error => console.error('Error:', error));
}

// Update Cart Quantity
function updateCartQuantity(productId, change) {
    showLoading();
    fetch('/pro_farm/shop/ajax/update_cart.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'product_id=' + productId + '&change=' + change
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        if (data.success) {
            document.getElementById('fcCartCount').textContent = data.cart_count;
            updateCartPreview();
        }
    })
    .catch(error => {
        hideLoading();
        showNotification('Error updating cart', 'error');
    });
}

// Remove from Cart
function removeFromCart(productId) {
    showLoading();
    fetch('/pro_farm/shop/ajax/remove_from_cart.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'product_id=' + productId
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        if (data.success) {
            document.getElementById('fcCartCount').textContent = data.cart_count;
            updateCartPreview();
            showNotification('Product removed from cart', 'success');
        }
    })
    .catch(error => {
        hideLoading();
        showNotification('Error removing from cart', 'error');
    });
}

// Show Loading
function showLoading() {
    document.getElementById('loading')?.classList.add('show');
}

// Hide Loading
function hideLoading() {
    document.getElementById('loading')?.classList.remove('show');
}

// Show Notification
function showNotification(message, type = 'success') {
    const notification = document.getElementById('notification');
    notification.textContent = message;
    notification.className = 'notification show';
    notification.style.background = type === 'success' ? '#2e7d32' : (type === 'error' ? '#ff3d00' : '#0288d1');
    setTimeout(() => notification.classList.remove('show'), 3000);
}

// Close dropdowns when clicking outside
document.addEventListener('click', function(e) {
    if (!e.target.closest('.fc-udrop')) {
        document.getElementById('fcUmenu')?.classList.remove('open');
        document.getElementById('fcUname')?.classList.remove('open');
    }
    if (!e.target.closest('.fc-header') && !e.target.closest('.fc-drawer')) {
        document.getElementById('fcDrawer')?.classList.remove('open');
        const i = document.getElementById('fcHIcon');
        if (i) i.className = 'fa-solid fa-bars';
    }
    if (!e.target.closest('.cart-preview') && !e.target.closest('.fc-cart')) {
        document.getElementById('cartPreview')?.classList.remove('show');
    }
});
</script>