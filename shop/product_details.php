<?php
// shop/product_details.php
session_start();
include_once "../database/db.php";

// Set base URL
$base_url = 'http://' . $_SERVER['HTTP_HOST'] . '/pro_farm/';

// Check if user is logged in
if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Check if product ID is provided
if(!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$product_id = (int)$_GET['id'];

// Handle Review Submission
if(isset($_POST['submit_review'])) {
    $rating = (int)$_POST['rating'];
    $review_text = mysqli_real_escape_string($conn, trim($_POST['review_text']));
    
    // Check if user has purchased this product
    $check_purchase = mysqli_query($conn, "SELECT oi.order_id FROM order_items oi 
                                           JOIN orders o ON oi.order_id = o.order_id 
                                           WHERE oi.product_id = $product_id 
                                           AND o.user_id = $user_id 
                                           AND o.order_status = 'delivered'");
    $is_verified = (mysqli_num_rows($check_purchase) > 0) ? 1 : 0;
    
    // Check if user already reviewed this product
    $check_review = mysqli_query($conn, "SELECT review_id FROM product_reviews 
                                          WHERE product_id = $product_id AND user_id = $user_id");
    
    if(mysqli_num_rows($check_review) > 0) {
        // Update existing review
        $update = "UPDATE product_reviews SET rating = $rating, review_text = '$review_text', 
                   updated_at = NOW() WHERE product_id = $product_id AND user_id = $user_id";
        mysqli_query($conn, $update);
        $_SESSION['review_success'] = "Review updated successfully!";
    } else {
        // Insert new review
        $insert = "INSERT INTO product_reviews (product_id, user_id, rating, review_text, is_verified_purchase) 
                   VALUES ($product_id, $user_id, $rating, '$review_text', $is_verified)";
        mysqli_query($conn, $insert);
        $_SESSION['review_success'] = "Review submitted successfully!";
    }
    
    // Update product average rating
    $avg_query = "SELECT AVG(rating) as avg_rating, COUNT(*) as total FROM product_reviews 
                  WHERE product_id = $product_id";
    $avg_result = mysqli_query($conn, $avg_query);
    $avg_data = mysqli_fetch_assoc($avg_result);
    
    $new_avg = round($avg_data['avg_rating'], 2);
    $total_reviews = $avg_data['total'];
    
    mysqli_query($conn, "UPDATE farm_products SET avg_rating = $new_avg, total_reviews = $total_reviews 
                         WHERE product_id = $product_id");
    
    header("Location: product_details.php?id=$product_id");
    exit;
}

// Handle Reply Submission
if(isset($_POST['submit_reply'])) {
    $review_id = (int)$_POST['review_id'];
    $reply_text = mysqli_real_escape_string($conn, trim($_POST['reply_text']));
    
    $insert = "INSERT INTO product_review_replies (review_id, user_id, reply_text, user_type) 
               VALUES ($review_id, $user_id, '$reply_text', 'customer')";
    mysqli_query($conn, $insert);
    
    $_SESSION['reply_success'] = "Reply added successfully!";
    header("Location: product_details.php?id=$product_id");
    exit;
}

// Handle Add to Cart action
if(isset($_POST['add_to_cart'])) {
    $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;
    
    if(!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    
    if(isset($_SESSION['cart'][$product_id])) {
        $_SESSION['cart'][$product_id]['qty'] += $quantity;
    } else {
        $_SESSION['cart'][$product_id] = ['qty' => $quantity];
    }
    
    $_SESSION['cart_success'] = "Product added to cart!";
    header("Location: product_details.php?id=$product_id");
    exit;
}

// Handle Buy Now action - MODIFIED: Clear cart and add only this product
if(isset($_POST['buy_now'])) {
    $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;
    
    // Clear existing cart
    $_SESSION['cart'] = [];
    
    // Add only this product to cart
    $_SESSION['cart'][$product_id] = ['qty' => $quantity];
    
    // Redirect to checkout
    header("Location: checkout.php");
    exit;
}

// Get product details with all fields
$query = "SELECT p.*, 
          COALESCE(r.avg_rating, 0) as avg_rating,
          COALESCE(r.total_reviews, 0) as total_reviews,
          CASE WHEN w.wishlist_id IS NOT NULL THEN 1 ELSE 0 END as in_wishlist
          FROM farm_products p
          LEFT JOIN wishlist w ON p.product_id = w.product_id AND w.user_id = $user_id
          LEFT JOIN (
              SELECT product_id, AVG(rating) as avg_rating, COUNT(*) as total_reviews
              FROM product_reviews
              GROUP BY product_id
          ) r ON p.product_id = r.product_id
          WHERE p.product_id = $product_id";

$result = mysqli_query($conn, $query);

if(mysqli_num_rows($result) == 0) {
    header("Location: index.php");
    exit;
}

$product = mysqli_fetch_assoc($result);

// Get reviews
$reviews_query = "SELECT r.*, u.full_name,
                  (SELECT COUNT(*) FROM product_review_replies WHERE review_id = r.review_id) as reply_count
                  FROM product_reviews r
                  JOIN users u ON r.user_id = u.user_id
                  WHERE r.product_id = $product_id
                  ORDER BY r.created_at DESC";
$reviews = mysqli_query($conn, $reviews_query);

// Get user's existing review
$user_review = null;
$user_review_query = mysqli_query($conn, "SELECT * FROM product_reviews 
                                          WHERE product_id = $product_id AND user_id = $user_id");
if($user_review_query && mysqli_num_rows($user_review_query) > 0) {
    $user_review = mysqli_fetch_assoc($user_review_query);
}

// Get replies for reviews
$replies_by_review = [];
if($reviews && mysqli_num_rows($reviews) > 0) {
    $review_ids = [];
    mysqli_data_seek($reviews, 0);
    while($review = mysqli_fetch_assoc($reviews)) {
        $review_ids[] = $review['review_id'];
    }
    if(!empty($review_ids)) {
        $ids_str = implode(',', $review_ids);
        $replies_query = mysqli_query($conn, "SELECT * FROM product_review_replies 
                                              WHERE review_id IN ($ids_str) ORDER BY created_at ASC");
        if($replies_query) {
            while($reply = mysqli_fetch_assoc($replies_query)) {
                $replies_by_review[$reply['review_id']][] = $reply;
            }
        }
    }
    if($reviews && mysqli_num_rows($reviews) > 0) {
        mysqli_data_seek($reviews, 0);
    }
}

// Get related products (same category)
$related_query = "SELECT * FROM farm_products 
                  WHERE category = '{$product['category']}' 
                  AND product_id != $product_id 
                  LIMIT 4";
$related_products = mysqli_query($conn, $related_query);

// Get user details for header
$user_query = mysqli_query($conn, "SELECT * FROM users WHERE user_id = $user_id");
$user = mysqli_fetch_assoc($user_query);

// Get wishlist items
$wishlist_items = [];
$wishlist_query = mysqli_query($conn, "SELECT product_id FROM wishlist WHERE user_id = $user_id");
if($wishlist_query) {
    while($row = mysqli_fetch_assoc($wishlist_query)) {
        $wishlist_items[] = $row['product_id'];
    }
}

// Clean image path
$raw_img = $product['product_img'];
$image_name = 'default.jpg';
if(!empty($raw_img)) {
    $image_name = basename($raw_img);
    $image_name = preg_replace('/^[\.\/]+/', '', $image_name);
}
$image_url = $base_url . 'uploads/products/' . $image_name;

// Check if product is expired
$is_expired = false;
if(!empty($product['expiry_date']) && strtotime($product['expiry_date']) < time()) {
    $is_expired = true;
}

// Check stock status
$stock_status = '';
$stock_class = '';
if($product['quantity'] <= 0) {
    $stock_status = 'Out of Stock';
    $stock_class = 'out-of-stock';
} elseif($product['quantity'] < 10) {
    $stock_status = 'Low Stock';
    $stock_class = 'low-stock';
} else {
    $stock_status = 'Available';
    $stock_class = 'available';
}

// Category icons
$category_icons = [
    'Seeds' => '🌱', 'Fertilizer' => '🧪', 'Pesticide' => '🐛',
    'Equipment' => '🔧', 'Fresh Vegetables' => '🥬', 'Fresh Fruits' => '🍎',
    'Rice & Grains' => '🍚', 'Pulses & Lentils' => '🫘', 'Spices' => '🌶️',
    'Dairy Products' => '🥛', 'Eggs & Poultry' => '🥚', 'Honey' => '🍯',
    'Cooking Oils' => '🫒', 'Organic Products' => '🌿', 'Live Stocks' => '🐄',
    'Harvest' => '🌾', 'Other' => '📦'
];
$category_icon = isset($category_icons[$product['category']]) ? $category_icons[$product['category']] : '📦';

// Get review statistics
$review_stats = null;
$stats_query = "SELECT 
                AVG(rating) as avg_rating,
                COUNT(*) as total_reviews,
                SUM(CASE WHEN rating = 5 THEN 1 ELSE 0 END) as five_star,
                SUM(CASE WHEN rating = 4 THEN 1 ELSE 0 END) as four_star,
                SUM(CASE WHEN rating = 3 THEN 1 ELSE 0 END) as three_star,
                SUM(CASE WHEN rating = 2 THEN 1 ELSE 0 END) as two_star,
                SUM(CASE WHEN rating = 1 THEN 1 ELSE 0 END) as one_star
                FROM product_reviews 
                WHERE product_id = $product_id";
$stats_result = mysqli_query($conn, $stats_query);
if($stats_result) {
    $review_stats = mysqli_fetch_assoc($stats_result);
}

// Get cart count
$cart_count = 0;
if(isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach($_SESSION['cart'] as $item) {
        if(isset($item['qty'])) {
            $cart_count += $item['qty'];
        } else {
            $cart_count++;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['product_name']); ?> - Smart Farm</title>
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
        @keyframes slideInUp {
            from {
                transform: translateY(100px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        @keyframes slideInLeft {
            from {
                transform: translateX(-100px);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        @keyframes slideInRight {
            from {
                transform: translateX(100px);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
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

        .logo:hover i {
            animation: bounce 1s ease infinite;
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
            animation: slideInUp 0.8s ease;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
            color: white;
            animation: slideInRight 0.8s ease;
        }

        .user-dropdown {
            position: relative;
        }

        .user-name {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            padding: 8px 15px;
            background: rgba(255,255,255,0.1);
            border-radius: 30px;
            transition: 0.3s;
            white-space: nowrap;
        }

        .dropdown-menu {
            position: absolute;
            top: calc(100% + 10px);
            right: 0;
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
            min-width: 220px;
            display: none;
            z-index: 1001;
            overflow: hidden;
            animation: slideDown 0.3s ease;
        }

        .dropdown-menu.show {
            display: block;
        }

        .dropdown-menu a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 20px;
            color: var(--text-dark);
            text-decoration: none;
            transition: 0.3s;
            border-bottom: 1px solid var(--border-light);
        }

        .cart-icon {
            position: relative;
            font-size: 24px;
            color: white;
            text-decoration: none;
            padding: 8px;
            display: flex;
            align-items: center;
            transition: 0.3s;
        }

        .cart-count {
            position: absolute;
            top: -2px;
            right: -2px;
            background: var(--danger);
            color: white;
            font-size: 12px;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 50px;
            min-width: 22px;
            text-align: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
            animation: pulse 1.5s infinite;
        }

        /* =========================================
           MAIN CONTAINER
        ========================================= */
        .container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 0 20px;
            flex: 1;
            width: 100%;
        }

        /* =========================================
           PRODUCT DETAILS
        ========================================= */
        .product-details {
            background: white;
            border-radius: 24px;
            padding: 40px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 50px;
            box-shadow: var(--shadow);
            margin-bottom: 50px;
            animation: slideInUp 0.8s ease;
        }

        .product-gallery {
            position: relative;
        }

        .main-image {
            width: 100%;
            height: 450px;
            border-radius: 20px;
            overflow: hidden;
            background: var(--bg-lighter);
            border: 2px solid var(--primary-light);
        }

        .main-image img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .product-badge {
            position: absolute;
            top: 20px;
            left: 20px;
            background: var(--primary);
            color: white;
            padding: 8px 20px;
            border-radius: 30px;
            font-size: 14px;
            font-weight: 700;
            z-index: 2;
        }

        .product-badge.expired {
            background: var(--danger);
        }

        /* Rating Stars Styles */
        .product-rating {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 15px;
            font-size: 14px;
            flex-wrap: wrap;
        }

        .stars {
            display: flex;
            align-items: center;
            gap: 2px;
            color: #ffc107;
        }

        .stars i {
            font-size: 14px;
        }

        .rating-value {
            font-weight: 600;
            color: var(--text-dark);
        }

        .review-count {
            color: var(--text-light);
            font-size: 13px;
            display: inline-flex;
            align-items: center;
            gap: 3px;
        }

        .review-count i {
            font-size: 12px;
            color: var(--accent);
        }

        .no-reviews {
            color: var(--text-lighter);
            font-size: 13px;
            font-style: italic;
        }

        .product-info h1 {
            font-size: 38px;
            color: var(--text-dark);
            margin-bottom: 15px;
            font-weight: 700;
        }

        .product-meta {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--primary-light);
        }

        .product-category {
            background: var(--primary-light);
            color: var(--primary);
            padding: 6px 18px;
            border-radius: 30px;
            font-size: 14px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .product-price-section {
            margin-bottom: 25px;
            padding: 20px;
            background: linear-gradient(135deg, #f8f9fa, var(--primary-light));
            border-radius: 16px;
        }

        .current-price {
            font-size: 48px;
            font-weight: 800;
            color: var(--primary);
        }

        .current-price small {
            font-size: 18px;
            font-weight: 400;
            color: var(--text-light);
        }

        .product-description {
            margin-bottom: 30px;
        }

        .product-description h3 {
            font-size: 20px;
            margin-bottom: 15px;
        }

        .product-description p {
            color: var(--text-light);
            line-height: 1.8;
            background: var(--bg-lighter);
            padding: 20px;
            border-radius: 16px;
            border-left: 4px solid var(--primary);
        }

        .basic-details-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            background: var(--bg-lighter);
            border-radius: 16px;
            overflow: hidden;
        }

        .basic-details-table tr {
            border-bottom: 1px solid var(--border-color);
        }

        .basic-details-table td {
            padding: 14px 20px;
        }

        .basic-details-table td:first-child {
            font-weight: 600;
            color: var(--text-dark);
            width: 150px;
        }

        /* Additional Details (Hidden by default) */
        .additional-details {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.5s ease-out;
            margin-bottom: 0;
        }

        .additional-details.show {
            max-height: 1000px;
            transition: max-height 0.8s ease-in;
            margin-bottom: 25px;
        }

        .show-more-btn {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, var(--primary-light), var(--bg-lighter));
            border: 2px solid var(--primary);
            border-radius: 12px;
            color: var(--primary);
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-bottom: 25px;
        }

        .show-more-btn:hover {
            background: var(--primary);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(46,125,50,0.3);
        }

        .show-more-btn i {
            transition: transform 0.3s ease;
        }

        .show-more-btn.active i {
            transform: rotate(180deg);
        }

        .stock-info {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
            padding: 18px 20px;
            background: var(--bg-lighter);
            border-radius: 12px;
        }

        .in-stock {
            color: var(--primary);
            font-weight: 600;
        }

        .out-of-stock {
            color: var(--danger);
            font-weight: 600;
        }

        .product-actions {
            display: flex;
            flex-direction: column;
            gap: 15px;
            margin-bottom: 25px;
        }

        .action-row {
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .quantity-selector {
            display: flex;
            align-items: center;
            border: 2px solid var(--primary-light);
            border-radius: 10px;
            overflow: hidden;
        }

        .qty-btn {
            width: 50px;
            height: 50px;
            border: none;
            background: var(--bg-light);
            cursor: pointer;
            font-size: 20px;
            font-weight: 600;
        }

        .qty-input {
            width: 70px;
            height: 50px;
            border: none;
            text-align: center;
            font-size: 18px;
            font-weight: 600;
        }

        .btn-add-cart {
            flex: 2;
            padding: 12px 25px;
            background: var(--accent);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            height: 50px;
        }

        .btn-add-cart:hover {
            background: var(--accent-dark);
        }

        .btn-wishlist {
            padding: 12px 25px;
            background: var(--bg-light);
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-size: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
            height: 50px;
        }

        .btn-wishlist.active {
            background: #ffebee;
            color: var(--danger);
        }

        .btn-buy-now {
            width: 100%;
            padding: 16px 25px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 18px;
            font-weight: 700;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        /* =========================================
           REVIEWS SECTION
        ========================================= */
        .reviews-section {
            background: white;
            border-radius: 24px;
            padding: 40px;
            margin-top: 50px;
            box-shadow: var(--shadow);
        }

        .reviews-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 20px;
        }

        .reviews-title {
            font-size: 24px;
            color: var(--text-dark);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .write-review-btn {
            padding: 10px 25px;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 30px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .rating-summary {
            display: flex;
            align-items: center;
            gap: 30px;
            flex-wrap: wrap;
            margin-bottom: 30px;
            padding-bottom: 30px;
            border-bottom: 1px solid var(--border-light);
        }

        .overall-rating {
            text-align: center;
        }

        .overall-rating .big-rating {
            font-size: 48px;
            font-weight: 800;
            color: var(--primary);
        }

        .stars {
            color: #ffc107;
            font-size: 20px;
            margin: 5px 0;
        }

        .rating-bars {
            flex: 1;
            max-width: 400px;
        }

        .rating-bar-item {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 8px;
        }

        .rating-label {
            width: 60px;
            font-size: 14px;
        }

        .rating-bar {
            flex: 1;
            height: 8px;
            background: #e0e0e0;
            border-radius: 4px;
            overflow: hidden;
        }

        .rating-bar-fill {
            height: 100%;
            background: #ffc107;
            border-radius: 4px;
        }

        .review-card {
            padding: 20px;
            border-bottom: 1px solid var(--border-light);
        }

        .review-card:hover {
            background: var(--bg-lighter);
        }

        .review-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
            flex-wrap: wrap;
            gap: 10px;
        }

        .reviewer-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .reviewer-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: var(--primary-light);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: var(--primary);
        }

        .reviewer-name {
            font-weight: 600;
            color: var(--text-dark);
        }

        .review-date {
            font-size: 12px;
            color: var(--text-light);
        }

        .verified-badge {
            background: var(--primary-light);
            color: var(--primary);
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 10px;
            font-weight: 600;
        }

        .review-rating {
            color: #ffc107;
            font-size: 14px;
        }

        .review-text {
            color: var(--text-light);
            line-height: 1.6;
            margin: 12px 0;
        }

        .review-actions {
            display: flex;
            gap: 15px;
            margin-top: 10px;
        }

        .review-actions button {
            background: none;
            border: none;
            color: var(--text-light);
            cursor: pointer;
            font-size: 13px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .reply-section {
            margin-top: 15px;
            padding-left: 30px;
            border-left: 3px solid var(--primary-light);
        }

        .reply-card {
            background: var(--bg-lighter);
            padding: 12px 15px;
            border-radius: 12px;
            margin-bottom: 10px;
        }

        .reply-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 8px;
            font-size: 13px;
        }

        .reply-name {
            font-weight: 600;
            color: var(--primary);
        }

        .reply-text {
            color: var(--text-light);
            font-size: 14px;
            line-height: 1.5;
        }

        .reply-form {
            margin-top: 12px;
            display: none;
        }

        .reply-form.show {
            display: block;
        }

        .reply-form textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            font-size: 13px;
            resize: vertical;
            margin-bottom: 8px;
        }

        .btn-reply-submit {
            padding: 6px 15px;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
        }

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
        }

        .modal.show {
            display: flex;
        }

        .modal-content {
            background: white;
            border-radius: 24px;
            width: 90%;
            max-width: 550px;
            max-height: 90vh;
            overflow-y: auto;
            padding: 30px;
        }

        .rating-input {
            display: flex;
            gap: 10px;
            margin: 20px 0;
            font-size: 30px;
            cursor: pointer;
        }

        .rating-input i {
            color: #ddd;
            transition: 0.2s;
        }

        .rating-input i.active {
            color: #ffc107;
        }

        .related-products {
            margin-top: 50px;
        }

        .related-title {
            font-size: 28px;
            margin-bottom: 25px;
            position: relative;
            padding-bottom: 10px;
        }

        .related-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 80px;
            height: 3px;
            background: linear-gradient(90deg, var(--primary), var(--accent));
        }

        .related-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 25px;
        }

        .related-card {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: all 0.3s ease;
            text-decoration: none;
            color: inherit;
        }

        .related-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-hover);
        }

        .related-card img {
            width: 100%;
            height: 180px;
            object-fit: cover;
        }

        .related-info {
            padding: 18px 15px;
        }

        .related-name {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .related-price {
            font-size: 20px;
            font-weight: 700;
            color: var(--primary);
        }

        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 25px;
            background: var(--primary);
            color: white;
            border-radius: 10px;
            display: none;
            z-index: 2000;
        }

        .notification.show {
            display: block;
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
            z-index: 3000;
        }

        .loading.show {
            display: flex;
        }

        .spinner {
            width: 50px;
            height: 50px;
            border: 5px solid #f3f3f3;
            border-top: 5px solid var(--primary);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        .footer {
            background: linear-gradient(135deg, #1a2e1a, #2e7d32);
            color: white;
            padding: 60px 0 20px;
            margin-top: 50px;
            position: relative;
            overflow: hidden;
        }

        .footer::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 60%);
            animation: rotate 60s linear infinite;
        }

        .footer-container {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 40px;
            padding: 0 20px;
            position: relative;
            z-index: 1;
        }

        .footer-box {
            animation: slideInUp 1s ease;
            animation-fill-mode: both;
        }

        .footer-box:nth-child(1) { animation-delay: 0.1s; }
        .footer-box:nth-child(2) { animation-delay: 0.2s; }
        .footer-box:nth-child(3) { animation-delay: 0.3s; }
        .footer-box:nth-child(4) { animation-delay: 0.4s; }

        .footer-box h3 {
            color: #ff9800;
            font-size: 20px;
            margin-bottom: 25px;
            position: relative;
            padding-bottom: 10px;
        }

        .footer-box h3::after {
            content: '';
            position: absolute;
            left: 0;
            bottom: 0;
            width: 50px;
            height: 2px;
            background: linear-gradient(90deg, #ff9800, transparent);
            animation: shimmer 2s linear infinite;
        }

        .footer-box p {
            color: #ddd;
            line-height: 1.8;
            margin-bottom: 15px;
            font-size: 14px;
        }

        .footer-box a {
            display: block;
            color: #ddd;
            text-decoration: none;
            margin-bottom: 12px;
            transition: all 0.3s ease;
            position: relative;
            padding-left: 0;
        }

        .footer-box a::before {
            content: '→';
            position: absolute;
            left: -20px;
            opacity: 0;
            transition: 0.3s;
        }

        .footer-box a:hover {
            color: #ff9800;
            padding-left: 20px;
            transform: translateX(5px);
        }

        .footer-box a:hover::before {
            left: 0;
            opacity: 1;
        }

        .footer-box i {
            margin-right: 10px;
            color: #ff9800;
            transition: 0.3s;
        }

        .footer-box a:hover i {
            transform: scale(1.2) rotate(360deg);
        }

        .social {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }

        .social a {
            width: 40px;
            height: 40px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            padding-left: 0;
        }

        .social a::before {
            display: none;
        }

        .social a:hover {
            background: #ff9800;
            transform: translateY(-5px) scale(1.1);
        }

        .footer-bottom {
            text-align: center;
            padding-top: 40px;
            margin-top: 40px;
            border-top: 1px solid rgba(255,255,255,0.1);
            color: #aaa;
            font-size: 14px;
            position: relative;
            z-index: 1;
        }

        @media (max-width: 768px) {
            .footer-container {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 480px) {
            .footer-container {
                grid-template-columns: 1fr;
            }
        }

        @keyframes shimmer {
            0% { background-position: -1000px 0; }
            100% { background-position: 1000px 0; }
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
            
            <a href="javascript:history.back()" class="back-link">
                <i class="fas fa-arrow-left"></i> <span>Back</span>
            </a>
            
            <div class="user-info">
                <div class="user-dropdown">
                    <div class="user-name" onclick="toggleDropdown()">
                        <i class="fas fa-user-circle"></i>
                        <span><?php echo htmlspecialchars(explode(' ', $user['full_name'])[0]); ?></span>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    
                    <div class="dropdown-menu" id="userDropdown">
                        <a href="profile.php"><i class="fas fa-user"></i> My Profile</a>
                        <a href="orders.php"><i class="fas fa-shopping-bag"></i> My Orders</a>
                        <a href="wishlist.php"><i class="fas fa-heart"></i> Wishlist</a>
                        <a href="settings.php"><i class="fas fa-cog"></i> Settings</a>
                        <div style="height:1px; background:#eee; margin:5px 0;"></div>
                        <a href="logout.php" style="color: #c62828;"><i class="fas fa-sign-out-alt"></i> Logout</a>
                    </div>
                </div>
                
                <a href="cart.php" class="cart-icon">
                    <i class="fas fa-shopping-cart"></i>
                    <span class="cart-count" id="cartCount"><?php echo $cart_count; ?></span>
                </a>
            </div>
        </div>
    </header>

    <div class="container">
        <!-- Product Details -->
        <div class="product-details">
            <!-- Product Image -->
            <div class="product-gallery">
                <?php if($is_expired): ?>
                    <div class="product-badge expired">Expired</div>
                <?php endif; ?>
                
                <div class="main-image">
                    <img src="<?php echo $image_url; ?>" 
                         alt="<?php echo htmlspecialchars($product['product_name']); ?>"
                         onerror="this.src='<?php echo $base_url; ?>uploads/products/default.jpg'">
                </div>
            </div>

            <!-- Product Info -->
            <div class="product-info">
                <h1><?php echo htmlspecialchars($product['product_name']); ?></h1>
                
                <div class="product-meta">
                    <span class="product-category">
                        <?php echo $category_icon; ?> <?php echo $product['category']; ?>
                    </span>
                    <span class="product-sku">ID: #<?php echo $product['product_id']; ?></span>
                </div>

                <!-- Rating Display -->
                <div class="product-rating">
                    <div class="stars">
                        <?php 
                        $avg_rating = round($product['avg_rating'], 1);
                        $full_stars = floor($avg_rating);
                        $half_star = ($avg_rating - $full_stars) >= 0.5 ? 1 : 0;
                        $empty_stars = 5 - $full_stars - $half_star;
                        
                        for($i = 1; $i <= $full_stars; $i++): ?>
                            <i class="fas fa-star"></i>
                        <?php endfor; ?>
                        
                        <?php if($half_star): ?>
                            <i class="fas fa-star-half-alt"></i>
                        <?php endif; ?>
                        
                        <?php for($i = 1; $i <= $empty_stars; $i++): ?>
                            <i class="far fa-star"></i>
                        <?php endfor; ?>
                    </div>
                    
                    <?php if($product['total_reviews'] > 0): ?>
                        <span class="rating-value"><?php echo number_format($avg_rating, 1); ?></span>
                        <span class="review-count">
                            <i class="fas fa-comment"></i> (<?php echo $product['total_reviews']; ?> reviews)
                        </span>
                    <?php else: ?>
                        <span class="no-reviews">No reviews yet</span>
                    <?php endif; ?>
                </div>

                <div class="product-price-section">
                    <span class="current-price">
                        ₹<?php echo number_format($product['price'], 2); ?>
                        <small>/<?php echo $product['unit']; ?></small>
                    </span>
                </div>

                <div class="product-description">
                    <h3><i class="fas fa-align-left"></i> Description</h3>
                    <p><?php echo nl2br(htmlspecialchars($product['description'] ?: 'No description available.')); ?></p>
                </div>

                <!-- Basic Details Table (Always Visible) -->
                <table class="basic-details-table">
                    <tr>
                        <td>Product ID:</td>
                        <td>#<?php echo $product['product_id']; ?></td>
                    </tr>
                    <tr>
                        <td>Category:</td>
                        <td><?php echo $category_icon; ?> <?php echo $product['category']; ?></td>
                    </tr>
                    <tr>
                        <td>Stock Quantity:</td>
                        <td><strong><?php echo $product['quantity']; ?></strong> <?php echo $product['unit']; ?></td>
                    </tr>
                    <tr>
                        <td>Unit:</td>
                        <td><?php echo $product['unit']; ?></td>
                    </tr>
                    <tr>
                        <td>Price:</td>
                        <td><span class="price">₹<?php echo number_format($product['price'], 2); ?></span></td>
                    </tr>
                    <tr>
                        <td>Supplier Name:</td>
                        <td><?php echo htmlspecialchars($product['supplier_name'] ?: 'Smart Farm'); ?></td>
                    </tr>
                </table>

                <!-- Show More Button -->
                <button class="show-more-btn" onclick="toggleDetails()" id="showMoreBtn">
                    <i class="fas fa-chevron-down"></i> Show More Details
                </button>

                <!-- Additional Details (Hidden by Default) -->
                <div class="additional-details" id="additionalDetails">
                    <table class="basic-details-table">
                        <?php if($product['supplier_contact']): ?>
                        <tr>
                            <td>Supplier Contact:</td>
                            <td><?php echo htmlspecialchars($product['supplier_contact']); ?></td>
                        </tr>
                        <?php endif; ?>
                        
                        <?php if($product['manufacture_date']): ?>
                        <tr>
                            <td>Manufacture Date:</td>
                            <td><?php echo date('d M Y', strtotime($product['manufacture_date'])); ?></td>
                        </tr>
                        <?php endif; ?>
                        
                        <?php if($product['expiry_date']): ?>
                        <tr>
                            <td>Expiry Date:</td>
                            <td>
                                <span class="<?php echo $is_expired ? 'expiry-warning' : ''; ?>">
                                    <?php echo date('d M Y', strtotime($product['expiry_date'])); ?>
                                    <?php if($is_expired): ?>
                                        <br><small style="color:#c62828;">(Expired)</small>
                                    <?php endif; ?>
                                </span>
                            </td>
                        </tr>
                        <?php endif; ?>
                        
                        <tr>
                            <td>Quality Grade:</td>
                            <td>
                                <span class="badge badge-quality">
                                    Grade <?php echo $product['quality_grade']; ?>
                                    <?php 
                                    $grade_desc = [
                                        'A' => 'Premium',
                                        'B' => 'Standard',
                                        'C' => 'Economy'
                                    ];
                                    echo ' - ' . ($grade_desc[$product['quality_grade']] ?? '');
                                    ?>
                                </span>
                            </td>
                        </tr>
                        
                        <tr>
                            <td>Status:</td>
                            <td>
                                <span class="badge-status <?php echo $stock_class; ?>">
                                    <?php if($product['status'] == 'Available'): ?>
                                        <i class="fas fa-check-circle"></i>
                                    <?php elseif($product['status'] == 'Low Stock'): ?>
                                        <i class="fas fa-exclamation-triangle"></i>
                                    <?php else: ?>
                                        <i class="fas fa-times-circle"></i>
                                    <?php endif; ?>
                                    <?php echo $product['status']; ?>
                                </span>
                            </td>
                        </tr>
                        
                        <tr>
                            <td>Added Date:</td>
                            <td><?php echo date('d M Y', strtotime($product['created_at'])); ?></td>
                        </tr>
                        
                        <?php if($product['updated_at'] != $product['created_at']): ?>
                        <tr>
                            <td>Last Updated:</td>
                            <td><?php echo date('d M Y', strtotime($product['updated_at'])); ?></td>
                        </tr>
                        <?php endif; ?>
                        
                        <tr>
                            <td>Average Rating:</td>
                            <td>
                                <i class="fas fa-star" style="color: #ffc107;"></i> 
                                <?php echo number_format($product['avg_rating'], 1); ?> / 5
                                (<?php echo $product['total_reviews']; ?> reviews)
                            </td>
                        </tr>
                    </table>
                </div>

                <!-- Stock Status -->
                <div class="stock-info">
                    <i class="fas <?php echo $product['quantity'] > 0 ? 'fa-check-circle in-stock' : 'fa-times-circle out-of-stock'; ?>"></i>
                    <?php if($product['quantity'] > 0 && !$is_expired): ?>
                        <span class="in-stock">In Stock</span>
                        <?php if($product['quantity'] < 10): ?>
                            <span class="low-stock">(Only <?php echo $product['quantity']; ?> left!)</span>
                        <?php endif; ?>
                    <?php elseif($is_expired): ?>
                        <span class="out-of-stock">Product Expired</span>
                    <?php else: ?>
                        <span class="out-of-stock">Out of Stock</span>
                    <?php endif; ?>
                </div>

                <!-- Actions -->
                <?php if($product['quantity'] > 0 && !$is_expired): ?>
                <form method="POST" id="productForm">
                    <div class="product-actions">
                        <div class="action-row">
                            <div class="quantity-selector">
                                <button type="button" class="qty-btn" onclick="updateQuantity(-1)" <?php echo $product['quantity'] <= 1 ? 'disabled' : ''; ?>>-</button>
                                <input type="text" class="qty-input" name="quantity" id="quantity" value="1" readonly>
                                <button type="button" class="qty-btn" onclick="updateQuantity(1)" <?php echo $product['quantity'] <= 1 ? 'disabled' : ''; ?>>+</button>
                            </div>
                            
                            <button type="submit" name="add_to_cart" class="btn-add-cart">
                                <i class="fas fa-cart-plus"></i> Add to Cart
                            </button>
                        </div>
                        
                        <div class="action-row">
                            <button type="button" class="btn-wishlist <?php echo in_array($product['product_id'], $wishlist_items) ? 'active' : ''; ?>" 
                                    onclick="toggleWishlist(<?php echo $product['product_id']; ?>, this)">
                                <i class="<?php echo in_array($product['product_id'], $wishlist_items) ? 'fas' : 'far'; ?> fa-heart"></i>
                                <span><?php echo in_array($product['product_id'], $wishlist_items) ? 'Remove from Wishlist' : 'Add to Wishlist'; ?></span>
                            </button>
                        </div>
                        
                        <!-- Buy Now Button - Clears cart and goes directly to checkout -->
                        <button type="submit" name="buy_now" class="btn-buy-now">
                            <i class="fas fa-bolt"></i> Buy Now
                        </button>
                    </div>
                </form>
                <?php else: ?>
                    <div class="action-row">
                        <button class="btn-add-cart" disabled>
                            <i class="fas fa-cart-plus"></i> 
                            <?php echo $is_expired ? 'Product Expired' : 'Out of Stock'; ?>
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Reviews Section -->
        <div class="reviews-section">
            <div class="reviews-header">
                <h2 class="reviews-title">
                    <i class="fas fa-star"></i> Customer Reviews
                </h2>
                <button class="write-review-btn" onclick="openReviewModal()">
                    <i class="fas fa-pen"></i> Write a Review
                </button>
            </div>

            <?php if($review_stats && $review_stats['total_reviews'] > 0): ?>
            <div class="rating-summary">
                <div class="overall-rating">
                    <div class="big-rating"><?php echo number_format($review_stats['avg_rating'], 1); ?></div>
                    <div class="stars">
                        <?php 
                        $avg = round($review_stats['avg_rating']);
                        for($i = 1; $i <= 5; $i++): ?>
                            <i class="fas fa-star" style="color: <?php echo $i <= $avg ? '#ffc107' : '#ddd'; ?>"></i>
                        <?php endfor; ?>
                    </div>
                    <div><?php echo $review_stats['total_reviews']; ?> reviews</div>
                </div>

                <div class="rating-bars">
                    <?php 
                    $total = $review_stats['total_reviews'];
                    for($star = 5; $star >= 1; $star--):
                        $count = $review_stats[$star . '_star'] ?? 0;
                        $percent = $total > 0 ? ($count / $total) * 100 : 0;
                    ?>
                    <div class="rating-bar-item">
                        <div class="rating-label"><?php echo $star; ?> star</div>
                        <div class="rating-bar">
                            <div class="rating-bar-fill" style="width: <?php echo $percent; ?>%"></div>
                        </div>
                        <div class="rating-percent"><?php echo round($percent); ?>%</div>
                    </div>
                    <?php endfor; ?>
                </div>
            </div>
            <?php endif; ?>

            <div class="reviews-list">
                <?php if($reviews && mysqli_num_rows($reviews) > 0): ?>
                    <?php while($review = mysqli_fetch_assoc($reviews)): ?>
                        <div class="review-card" id="review-<?php echo $review['review_id']; ?>">
                            <div class="review-header">
                                <div class="reviewer-info">
                                    <div class="reviewer-avatar">
                                        <i class="fas fa-user"></i>
                                    </div>
                                    <div>
                                        <div class="reviewer-name">
                                            <?php echo htmlspecialchars($review['full_name']); ?>
                                            <?php if($review['is_verified_purchase']): ?>
                                                <span class="verified-badge"><i class="fas fa-check-circle"></i> Verified Purchase</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="review-date">
                                            <?php echo date('d M Y', strtotime($review['created_at'])); ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="review-rating">
                                    <?php for($i = 1; $i <= 5; $i++): ?>
                                        <i class="fas fa-star" style="color: <?php echo $i <= $review['rating'] ? '#ffc107' : '#ddd'; ?>"></i>
                                    <?php endfor; ?>
                                </div>
                            </div>
                            <div class="review-text">
                                <?php echo nl2br(htmlspecialchars($review['review_text'])); ?>
                            </div>
                            <div class="review-actions">
                                <button onclick="toggleReplyForm(<?php echo $review['review_id']; ?>)">
                                    <i class="fas fa-reply"></i> Reply
                                </button>
                                <?php if($review['reply_count'] > 0): ?>
                                    <button onclick="toggleReplies(<?php echo $review['review_id']; ?>)">
                                        <i class="fas fa-comments"></i> View Replies (<?php echo $review['reply_count']; ?>)
                                    </button>
                                <?php endif; ?>
                            </div>

                            <!-- Replies Container -->
                            <div class="reply-section" id="replies-<?php echo $review['review_id']; ?>" style="display: none;">
                                <?php if(isset($replies_by_review[$review['review_id']])): ?>
                                    <?php foreach($replies_by_review[$review['review_id']] as $reply): ?>
                                        <div class="reply-card">
                                            <div class="reply-header">
                                                <span class="reply-name">
                                                    <i class="fas fa-reply"></i> 
                                                    <?php echo $reply['user_type'] == 'admin' ? 'Smart Farm Support' : 'Customer'; ?>
                                                </span>
                                                <span class="review-date"><?php echo date('d M Y', strtotime($reply['created_at'])); ?></span>
                                            </div>
                                            <div class="reply-text"><?php echo nl2br(htmlspecialchars($reply['reply_text'])); ?></div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>

                            <!-- Reply Form -->
                            <div class="reply-form" id="reply-form-<?php echo $review['review_id']; ?>">
                                <form method="POST" action="">
                                    <input type="hidden" name="review_id" value="<?php echo $review['review_id']; ?>">
                                    <textarea name="reply_text" rows="2" placeholder="Write your reply..."></textarea>
                                    <button type="submit" name="submit_reply" class="btn-reply-submit">Post Reply</button>
                                </form>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div style="text-align: center; padding: 40px;">
                        <i class="fas fa-star" style="font-size: 48px; color: #ccc;"></i>
                        <h3 style="margin-top: 15px; color: #666;">No reviews yet</h3>
                        <p style="color: #999;">Be the first to review this product!</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Related Products -->
        <?php if($related_products && mysqli_num_rows($related_products) > 0): ?>
        <div class="related-products">
            <h2 class="related-title">
                <i class="fas fa-tags"></i> Related Products
            </h2>
            
            <div class="related-grid">
                <?php while($related = mysqli_fetch_assoc($related_products)): 
                    $rel_img = $related['product_img'];
                    $rel_image = basename($rel_img ?: 'default.jpg');
                    $rel_url = $base_url . 'uploads/products/' . $rel_image;
                    $rel_icon = isset($category_icons[$related['category']]) ? $category_icons[$related['category']] : '📦';
                ?>
                    <a href="product_details.php?id=<?php echo $related['product_id']; ?>" class="related-card">
                        <img src="<?php echo $rel_url; ?>" 
                             alt="<?php echo $related['product_name']; ?>"
                             onerror="this.src='<?php echo $base_url; ?>uploads/products/default.jpg'">
                        <div class="related-info">
                            <div class="related-name"><?php echo $related['product_name']; ?></div>
                            <div class="related-price">₹<?php echo number_format($related['price'], 2); ?></div>
                            <div class="related-category"><i class="fas fa-tag"></i> <?php echo $related['category']; ?></div>
                        </div>
                    </a>
                <?php endwhile; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer-container">
            <div class="footer-box">
                <h3>Smart Farm</h3>
                <p>Your trusted partner in smart farming. Connecting farmers with quality products and technology.</p>
                <div class="social">
                    <a href="#"><i class="fab fa-facebook-f"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                    <a href="#"><i class="fab fa-twitter"></i></a>
                    <a href="#"><i class="fab fa-whatsapp"></i></a>
                </div>
            </div>
            
            <div class="footer-box">
                <h3>Quick Links</h3>
                <a href="index.php"><i class="fas fa-home"></i> Home</a>
                <a href="about.php"><i class="fas fa-info-circle"></i> About</a>
                <a href="products.php"><i class="fas fa-box"></i> Products</a>
                <a href="contact.php"><i class="fas fa-envelope"></i> Contact</a>
            </div>
            
            <div class="footer-box">
                <h3>Categories</h3>
                <a href="index.php?category=Seeds"><i class="fas fa-seedling"></i> Seeds</a>
                <a href="index.php?category=Fertilizer"><i class="fas fa-flask"></i> Fertilizers</a>
                <a href="index.php?category=Equipment"><i class="fas fa-tools"></i> Equipment</a>
                <a href="index.php?category=Fresh Vegetables"><i class="fas fa-carrot"></i> Vegetables</a>
            </div>
            
            <div class="footer-box">
                <h3>Contact Info</h3>
                <p><i class="fas fa-map-marker-alt"></i> Coimbatore, India</p>
                <p><i class="fas fa-phone"></i> +91 98765 43210</p>
                <p><i class="fas fa-envelope"></i> support@smartfarm.com</p>
                <p><i class="fas fa-clock"></i> Mon-Sat: 9AM - 6PM</p>
            </div>
        </div>
        
        <div class="footer-bottom">
            <p>&copy; 2026 Smart Farm. All rights reserved. | Made with <i class="fas fa-heart" style="color: #ff4444;"></i> for farmers</p>
        </div>
    </footer>

    <!-- Review Modal -->
    <div class="modal" id="reviewModal">
        <div class="modal-content">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h3><?php echo $user_review ? 'Edit Your Review' : 'Write a Review'; ?></h3>
                <span class="modal-close" onclick="closeReviewModal()" style="font-size: 28px; cursor: pointer;">&times;</span>
            </div>
            <form method="POST">
                <div>
                    <label style="font-weight: 600; margin-bottom: 10px; display: block;">Your Rating *</label>
                    <div class="rating-input" id="ratingStars">
                        <?php for($i = 1; $i <= 5; $i++): ?>
                            <i class="fas fa-star" data-rating="<?php echo $i; ?>" onclick="setRating(<?php echo $i; ?>)"></i>
                        <?php endfor; ?>
                    </div>
                    <input type="hidden" name="rating" id="ratingValue" value="<?php echo $user_review['rating'] ?? 5; ?>">
                </div>
                <div style="margin: 20px 0;">
                    <label style="font-weight: 600; margin-bottom: 10px; display: block;">Your Review *</label>
                    <textarea name="review_text" rows="5" style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 12px;" required><?php echo htmlspecialchars($user_review['review_text'] ?? ''); ?></textarea>
                </div>
                <button type="submit" name="submit_review" style="width: 100%; padding: 12px; background: var(--primary); color: white; border: none; border-radius: 12px; font-weight: 600; cursor: pointer;">
                    <i class="fas fa-paper-plane"></i> <?php echo $user_review ? 'Update Review' : 'Submit Review'; ?>
                </button>
            </form>
        </div>
    </div>

    <script>
        let currentQuantity = 1;
        const maxQuantity = <?php echo $product['quantity']; ?>;
        let selectedRating = <?php echo $user_review['rating'] ?? 5; ?>;

        function toggleDropdown() {
            document.getElementById('userDropdown').classList.toggle('show');
        }

        document.addEventListener('click', function(e) {
            if (!e.target.closest('.user-dropdown')) {
                document.getElementById('userDropdown').classList.remove('show');
            }
        });

        function updateQuantity(change) {
            let newQuantity = currentQuantity + change;
            if(newQuantity >= 1 && newQuantity <= maxQuantity) {
                currentQuantity = newQuantity;
                document.getElementById('quantity').value = currentQuantity;
                
                const minusBtn = document.querySelectorAll('.qty-btn')[0];
                const plusBtn = document.querySelectorAll('.qty-btn')[1];
                
                if(minusBtn) minusBtn.disabled = (currentQuantity <= 1);
                if(plusBtn) plusBtn.disabled = (currentQuantity >= maxQuantity);
            }
        }

        function toggleDetails() {
            const details = document.getElementById('additionalDetails');
            const btn = document.getElementById('showMoreBtn');
            const icon = btn.querySelector('i');
            
            details.classList.toggle('show');
            
            if(details.classList.contains('show')) {
                btn.innerHTML = '<i class="fas fa-chevron-up"></i> Show Less';
                btn.classList.add('active');
            } else {
                btn.innerHTML = '<i class="fas fa-chevron-down"></i> Show More Details';
                btn.classList.remove('active');
            }
        }

        function toggleWishlist(productId, btn) {
            showLoading();
            
            fetch('ajax/toggle_wishlist.php', {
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
                    const icon = btn.querySelector('i');
                    const span = btn.querySelector('span');
                    
                    if(data.in_wishlist) {
                        icon.className = 'fas fa-heart';
                        btn.classList.add('active');
                        span.textContent = ' Remove from Wishlist';
                        showNotification('❤️ Added to wishlist', 'success');
                    } else {
                        icon.className = 'far fa-heart';
                        btn.classList.remove('active');
                        span.textContent = ' Add to Wishlist';
                        showNotification('Removed from wishlist', 'info');
                    }
                }
            })
            .catch(error => {
                hideLoading();
                showNotification('Error updating wishlist', 'error');
                console.error('Error:', error);
            });
        }

        function openReviewModal() {
            document.getElementById('reviewModal').classList.add('show');
            updateStarDisplay();
        }

        function closeReviewModal() {
            document.getElementById('reviewModal').classList.remove('show');
        }

        function setRating(rating) {
            selectedRating = rating;
            document.getElementById('ratingValue').value = rating;
            updateStarDisplay();
        }

        function updateStarDisplay() {
            const stars = document.querySelectorAll('#ratingStars i');
            stars.forEach((star, index) => {
                if(index < selectedRating) {
                    star.style.color = '#ffc107';
                } else {
                    star.style.color = '#ddd';
                }
            });
        }

        function toggleReplyForm(reviewId) {
            const form = document.getElementById(`reply-form-${reviewId}`);
            form.classList.toggle('show');
        }

        function toggleReplies(reviewId) {
            const replies = document.getElementById(`replies-${reviewId}`);
            if(replies.style.display === 'none') {
                replies.style.display = 'block';
            } else {
                replies.style.display = 'none';
            }
        }

        function showNotification(message, type) {
            const notification = document.getElementById('notification');
            notification.textContent = message;
            notification.className = 'notification show';
            
            if(type === 'success') {
                notification.style.background = '#2e7d32';
            } else if(type === 'error') {
                notification.style.background = '#c62828';
            } else {
                notification.style.background = '#0288d1';
            }
            
            setTimeout(() => {
                notification.classList.remove('show');
            }, 3000);
        }

        function showLoading() {
            document.getElementById('loading').classList.add('show');
        }

        function hideLoading() {
            document.getElementById('loading').classList.remove('show');
        }

        document.addEventListener('DOMContentLoaded', function() {
            if(maxQuantity <= 1) {
                const minusBtn = document.querySelectorAll('.qty-btn')[0];
                const plusBtn = document.querySelectorAll('.qty-btn')[1];
                if(minusBtn) minusBtn.disabled = true;
                if(plusBtn) plusBtn.disabled = true;
            }
        });
    </script>
</body>
</html>