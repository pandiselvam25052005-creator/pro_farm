<?php
// shop/index.php
session_start();

// Set base URL
$base_url = 'http://' . $_SERVER['HTTP_HOST'] . '/pro_farm/';

// Include database
include_once "../database/db.php";

// Auto-create uploads folder if not exists
$upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/pro_farm/uploads/products/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Create a default image if not exists
if (!file_exists($upload_dir . 'default.jpg')) {
    if (function_exists('imagecreatetruecolor')) {
        $im = imagecreatetruecolor(300, 300);
        $green = imagecolorallocate($im, 46, 125, 50);
        $white = imagecolorallocate($im, 255, 255, 255);
        imagefilledrectangle($im, 0, 0, 300, 300, $green);
        $text = "No Image";
        $font_size = 5;
        $x = (300 - (imagefontwidth($font_size) * strlen($text))) / 2;
        $y = (300 - imagefontheight($font_size)) / 2;
        imagestring($im, $font_size, $x, $y, $text, $white);
        imagejpeg($im, $upload_dir . 'default.jpg', 90);
        imagedestroy($im);
    }
}

// Check if user is logged in
if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Initialize cart if not exists
if(!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])){
    $_SESSION['cart'] = [];
}

// Get user details
$user_id = $_SESSION['user_id'];
$user_query = mysqli_query($conn, "SELECT * FROM users WHERE user_id = $user_id");

if(!$user_query || mysqli_num_rows($user_query) == 0) {
    session_destroy();
    header("Location: login.php");
    exit;
}

$user = mysqli_fetch_assoc($user_query);

// Get filter parameters
$category_filter = isset($_GET['category']) ? mysqli_real_escape_string($conn, $_GET['category']) : '';
$search_query = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$sort_by = isset($_GET['sort']) ? $_GET['sort'] : 'newest';

// Build query with rating and review count
$query = "SELECT p.*, 
          CASE WHEN w.wishlist_id IS NOT NULL THEN 1 ELSE 0 END as in_wishlist,
          COALESCE(r.avg_rating, 0) as avg_rating,
          COALESCE(r.total_reviews, 0) as total_reviews
          FROM farm_products p
          LEFT JOIN wishlist w ON p.product_id = w.product_id AND w.user_id = $user_id
          LEFT JOIN (
              SELECT product_id, AVG(rating) as avg_rating, COUNT(*) as total_reviews
              FROM product_reviews
              GROUP BY product_id
          ) r ON p.product_id = r.product_id
          WHERE 1=1";
$params = [];
$types = "";

if($category_filter) {
    $query .= " AND p.category = ?";
    $params[] = $category_filter;
    $types .= "s";
}
if($search_query) {
    $query .= " AND (p.product_name LIKE ? OR p.description LIKE ?)";
    $search_term = "%$search_query%";
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= "ss";
}

switch($sort_by) {
    case 'price_low':
        $query .= " ORDER BY p.price ASC";
        break;
    case 'price_high':
        $query .= " ORDER BY p.price DESC";
        break;
    case 'name_asc':
        $query .= " ORDER BY p.product_name ASC";
        break;
    case 'rating_desc':
        $query .= " ORDER BY avg_rating DESC, total_reviews DESC";
        break;
    default:
        $query .= " ORDER BY p.product_id DESC";
}

$stmt = mysqli_prepare($conn, $query);
if(!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$products = mysqli_stmt_get_result($stmt);

$categories = mysqli_query($conn, "SELECT DISTINCT category FROM farm_products ORDER BY category");

$wishlist_items = [];
$wishlist_query = mysqli_query($conn, "SELECT product_id FROM wishlist WHERE user_id = $user_id");
if($wishlist_query) {
    while($row = mysqli_fetch_assoc($wishlist_query)) {
        $wishlist_items[] = $row['product_id'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Farm - Your Agricultural Superstore</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
            --view-color: #3b82f6;
            --view-hover: #2563eb;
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
                opacity: 0;
                transform: translateX(20px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translateY(-50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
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

        .logo:hover {
            opacity: 0.9;
            transform: scale(1.02);
        }

        .search-bar {
            flex: 1;
            display: flex;
            max-width: 600px;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
            animation: slideInUp 1s ease;
        }

        .search-bar input {
            width: 100%;
            padding: 12px 20px;
            border: none;
            font-size: 15px;
            outline: none;
        }

        .search-bar input:focus {
            outline: 2px solid var(--accent);
        }

        .search-bar button {
            padding: 12px 25px;
            background: var(--accent);
            color: white;
            border: none;
            cursor: pointer;
            font-size: 16px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 5px;
            white-space: nowrap;
        }

        .search-bar button:hover {
            background: var(--accent-dark);
            transform: translateY(-2px);
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
            color: white;
            animation: slideInRight 0.8s ease;
        }

        .welcome-message {
            font-size: 15px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 5px;
            background: rgba(255,255,255,0.1);
            padding: 8px 15px;
            border-radius: 30px;
            white-space: nowrap;
            transition: 0.3s;
            animation: pulse 2s ease-in-out infinite;
        }

        .welcome-message:hover {
            background: rgba(255,255,255,0.2);
            transform: translateY(-2px);
        }

        .welcome-message i {
            font-size: 18px;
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

        .user-name:hover {
            background: rgba(255,255,255,0.2);
            transform: translateY(-2px);
        }

        .user-name i {
            font-size: 18px;
        }

        .user-name span {
            font-weight: 500;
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

        .dropdown-menu a:last-child {
            border-bottom: none;
        }

        .dropdown-menu a:hover {
            background: var(--primary-light);
            color: var(--primary);
            transform: translateX(5px);
        }

        .dropdown-menu a i {
            width: 20px;
            color: var(--primary);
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

        .cart-icon:hover {
            transform: scale(1.1) rotate(360deg);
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
          /* ── Nav links ── */
.fc-nav { display:flex; gap:3px; align-items:center; flex-shrink:0; }
.fc-nav a {
  color:var(--fc-white); text-decoration:none;
  padding:7px 12px; border-radius:25px;
  font-size:13.5px; font-weight:500; font-family:'DM Sans',sans-serif;
  display:flex; align-items:center; gap:5px;
  white-space:nowrap; position:relative; overflow:hidden;
  transition:background .3s, transform .2s;
}
.fc-nav a::after{
  content:''; position:absolute; top:0;left:-100%;width:100%;height:100%;
  background:linear-gradient(90deg,transparent,rgba(255,255,255,0.14),transparent);
  transition:.5s;
}
.fc-nav a:hover::after { left:100%; }
.fc-nav a:hover  { background:rgba(255,255,255,0.17); transform:translateY(-2px); }
.fc-nav a.active { background:rgba(255,255,255,0.25); font-weight:600; }

        /* =========================================
           MAIN CONTAINER & LAYOUT
        ========================================= */
        .main-container {
            max-width: 1400px;
            margin: 30px auto;
            display: flex;
            gap: 30px;
            padding: 0 30px;
            flex: 1;
            width: 100%;
        }

        /* =========================================
           SIDEBAR (FILTER)
        ========================================= */
        .sidebar {
            width: 280px;
            background: white;
            border-radius: 16px;
            padding: 25px 20px;
            height: fit-content;
            box-shadow: var(--shadow);
            position: sticky;
            top: calc(var(--header-height) + 20px);
            transition: all 0.3s ease;
            border: 1px solid rgba(0,0,0,0.05);
            animation: slideInLeft 1s ease;
        }

        .sidebar:hover {
            box-shadow: var(--shadow-hover);
            transform: translateY(-5px);
        }

        .filter-title {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 3px solid var(--primary);
            color: var(--primary);
            letter-spacing: 0.5px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .filter-title i {
            font-size: 20px;
            animation: bounce 2s ease-in-out infinite;
        }

        .category-list {
            list-style: none;
            margin-bottom: 25px;
        }

        .category-list li {
            margin-bottom: 8px;
            animation: slideInLeft 0.5s ease;
            animation-fill-mode: both;
        }

        .category-list li:nth-child(1) { animation-delay: 0.1s; }
        .category-list li:nth-child(2) { animation-delay: 0.15s; }
        .category-list li:nth-child(3) { animation-delay: 0.2s; }
        .category-list li:nth-child(4) { animation-delay: 0.25s; }
        .category-list li:nth-child(5) { animation-delay: 0.3s; }
        .category-list li:nth-child(6) { animation-delay: 0.35s; }
        .category-list li:nth-child(7) { animation-delay: 0.4s; }
        .category-list li:nth-child(8) { animation-delay: 0.45s; }
        .category-list li:nth-child(9) { animation-delay: 0.5s; }
        .category-list li:nth-child(10) { animation-delay: 0.55s; }

        .category-list a {
            text-decoration: none;
            color: var(--text-dark);
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 15px;
            border-radius: 10px;
            transition: all 0.3s ease;
            font-size: 15px;
            font-weight: 500;
            background: #f8f9fa;
            border: 1px solid transparent;
        }

        .category-list a:hover {
            background: var(--primary-light);
            color: var(--primary);
            transform: translateX(10px) scale(1.02);
            border-color: var(--primary);
            box-shadow: 0 4px 10px rgba(46,125,50,0.1);
        }

        .category-list a.active {
            background: var(--primary);
            color: white;
            box-shadow: 0 4px 15px rgba(46,125,50,0.3);
            transform: translateX(5px);
            animation: glow 2s ease-in-out infinite;
        }

        .category-list .count {
            background: #e0e0e0;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            color: var(--text-dark);
            transition: 0.3s;
        }

        .category-list a.active .count {
            background: white;
            color: var(--primary);
        }

        .sort-select {
            width: 100%;
            padding: 14px 15px;
            border: 2px solid var(--border-color);
            border-radius: 10px;
            margin-top: 10px;
            outline: none;
            font-size: 15px;
            cursor: pointer;
            transition: all 0.3s ease;
            background: white;
            color: var(--text-dark);
            font-weight: 500;
            appearance: none;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 15px center;
            background-size: 16px;
        }

        .sort-select:hover {
            border-color: var(--primary);
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(46,125,50,0.1);
        }

        .sort-select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(46,125,50,0.1);
        }

        /* =========================================
           PRODUCTS SECTION
        ========================================= */
        .products-section {
            flex: 1;
            animation: slideInRight 1s ease;
        }

        .products-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding: 18px 25px;
            background: white;
            border-radius: 12px;
            box-shadow: var(--shadow);
            border: 1px solid rgba(0,0,0,0.05);
            transition: 0.3s;
        }

        .products-header:hover {
            box-shadow: var(--shadow-hover);
            transform: translateY(-2px);
        }

        .products-count {
            color: var(--text-light);
            font-weight: 600;
            font-size: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .products-count i {
            color: var(--primary);
            font-size: 18px;
            animation: bounce 2s ease-in-out infinite;
        }

        .products-count span {
            color: var(--primary);
            font-weight: 700;
            font-size: 18px;
            margin-left: 5px;
        }

        /* =========================================
           PRODUCTS GRID
        ========================================= */
        .products-grid {
            display: grid;
            gap: 25px;
        }

        /* Desktop Large (1200px and above) - 4 Columns */
        @media (min-width: 1200px) {
            .products-grid {
                grid-template-columns: repeat(4, 1fr);
            }
        }

        /* Desktop Medium (992px to 1199px) - 3 Columns */
        @media (min-width: 992px) and (max-width: 1199px) {
            .products-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        /* Tablet (768px to 991px) */
        @media (min-width: 768px) and (max-width: 991px) {
            .main-container {
                flex-direction: column;
            }
            
            .sidebar {
                width: 100%;
                position: static;
            }
            
            .products-grid {
                grid-template-columns: repeat(3, 1fr);
            }
            
            .category-list {
                display: grid;
                grid-template-columns: repeat(3, 1fr);
                gap: 10px;
            }
            
            .welcome-message {
                display: none;
            }
        }

        /* Tablet Portrait (576px to 767px) */
        @media (min-width: 576px) and (max-width: 767px) {
            .header {
                padding: 0 20px;
            }
            
            .header-container {
                flex-wrap: wrap;
            }
            
            .menu-toggle {
                display: block;
            }
            
            .main-container {
                flex-direction: column;
            }
            
            .sidebar {
                width: 100%;
                position: static;
            }
            
            .products-grid {
                grid-template-columns: repeat(3, 1fr);
                gap: 15px;
            }
            
            .category-list {
                display: grid;
                grid-template-columns: repeat(2, 1fr);
                gap: 10px;
            }
            
            .welcome-message {
                display: none;
            }
            
            .user-name span {
                display: none;
            }
            
            .search-bar button span {
                display: none;
            }
        }

        /* Mobile (575px and below) */
        @media (max-width: 575px) {
            .header {
                padding: 0 15px;
                height: auto;
                min-height: var(--header-height);
            }
            
            .header-container {
                flex-wrap: wrap;
                gap: 10px;
                padding: 10px 0;
            }
            
            .logo {
                font-size: 20px;
            }
            
            .menu-toggle {
                display: block;
            }
            
            .search-bar {
                order: 3;
                width: 100%;
                max-width: none;
            }
            
            .search-bar button span {
                display: none;
            }
            
            .welcome-message {
                display: none;
            }
            
            .user-name span {
                display: none;
            }
            
            .main-container {
                flex-direction: column;
                padding: 0 15px;
            }
            
            .sidebar {
                width: 100%;
                position: static;
            }
            
            .products-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 12px;
            }
            
            .category-list {
                display: grid;
                grid-template-columns: repeat(2, 1fr);
                gap: 8px;
            }
        }

        /* =========================================
           PRODUCT CARD STYLES
        ========================================= */
        .product-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: all 0.3s ease;
            position: relative;
            display: flex;
            flex-direction: column;
            height: 100%;
            border: 1px solid var(--border-light);
            animation: slideInUp 0.5s ease;
            animation-fill-mode: both;
        }

        .product-card:nth-child(1) { animation-delay: 0.1s; }
        .product-card:nth-child(2) { animation-delay: 0.15s; }
        .product-card:nth-child(3) { animation-delay: 0.2s; }
        .product-card:nth-child(4) { animation-delay: 0.25s; }
        .product-card:nth-child(5) { animation-delay: 0.3s; }
        .product-card:nth-child(6) { animation-delay: 0.35s; }
        .product-card:nth-child(7) { animation-delay: 0.4s; }
        .product-card:nth-child(8) { animation-delay: 0.45s; }

        .product-card:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: var(--shadow-hover);
            border-color: var(--primary);
        }

        .product-image-link {
            display: block;
            overflow: hidden;
            text-decoration: none;
            position: relative;
        }

        .product-badge {
            position: absolute;
            top: 12px;
            left: 12px;
            background: var(--primary);
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            z-index: 2;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            animation: pulse 2s ease-in-out infinite;
        }

        .product-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
            background-color: #f5f5f5;
            transition: transform 0.5s ease;
        }

        .product-card:hover .product-image {
            transform: scale(1.1);
        }

        .product-info {
            padding: 18px 15px;
            flex: 1;
            display: flex;
            flex-direction: column;
            background: white;
        }

        /* Rating Stars Styles */
        .product-rating {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 10px;
            font-size: 13px;
            flex-wrap: wrap;
        }

        .stars {
            display: flex;
            align-items: center;
            gap: 2px;
            color: #ffc107;
        }

        .stars i {
            font-size: 12px;
        }

        .rating-value {
            font-weight: 600;
            color: var(--text-dark);
        }

        .review-count {
            color: var(--text-light);
            font-size: 12px;
            display: inline-flex;
            align-items: center;
            gap: 3px;
        }

        .review-count i {
            font-size: 11px;
            color: var(--accent);
        }

        .no-reviews {
            color: var(--text-lighter);
            font-size: 12px;
            font-style: italic;
        }

        .product-name-link {
            text-decoration: none;
            color: inherit;
            display: inline-block;
            margin-bottom: 8px;
        }

        .product-name-link:hover .product-name {
            color: var(--primary);
        }

        .product-name {
            font-size: 16px;
            font-weight: 600;
            color: var(--text-dark);
            line-height: 1.4;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -moz-line-clamp: 2;
            line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-overflow: ellipsis;
            min-height: 44px;
            max-height: 44px;
            transition: color 0.3s ease;
        }

        .product-price {
            font-size: 20px;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 5px;
            flex-wrap: wrap;
            animation: pulse 2s ease-in-out infinite;
        }

        .product-price small {
            font-size: 13px;
            font-weight: 400;
            color: #777;
        }

        .product-seller {
            font-size: 13px;
            color: var(--text-light);
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 5px;
            padding: 8px 0;
            border-top: 1px solid var(--border-light);
            border-bottom: 1px solid var(--border-light);
        }

        .product-seller i {
            color: var(--accent);
            transition: 0.3s;
        }

        .product-card:hover .product-seller i {
            transform: rotate(360deg);
        }

        .product-actions {
            display: flex;
            gap: 8px;
            margin-top: auto;
        }

        .btn-add-cart {
            flex: 2;
            padding: 10px;
            background: var(--accent);
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
        }

        .btn-add-cart:hover {
            background: var(--accent-dark);
            transform: translateY(-2px) scale(1.02);
            box-shadow: 0 4px 15px rgba(255,152,0,0.4);
        }

        .btn-add-cart i {
            font-size: 16px;
            transition: 0.3s;
        }

        .btn-add-cart:hover i {
            transform: rotate(360deg);
        }

        .btn-view {
            flex: 1;
            padding: 10px 12px;
            background: var(--view-color);
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            min-width: 45px;
        }

        .btn-view:hover {
            background: var(--view-hover);
            transform: translateY(-2px) scale(1.05);
            box-shadow: 0 4px 15px rgba(59,130,246,0.4);
        }

        .btn-view i {
            font-size: 16px;
        }

        .btn-wishlist {
            flex: 1;
            padding: 10px 12px;
            background: #f5f5f5;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            color: #666;
            font-size: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            min-width: 45px;
        }

        .btn-wishlist:hover {
            background: #ffebee;
            color: var(--danger);
            transform: scale(1.1) rotate(360deg);
        }

        .btn-wishlist.active {
            background: #ffebee;
            color: var(--danger);
            animation: pulse 1s ease-in-out infinite;
        }

        /* =========================================
           CART PREVIEW
        ========================================= */
        .cart-preview {
            position: fixed;
            top: calc(var(--header-height) + 10px);
            right: 20px;
            width: 350px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            display: none;
            z-index: 1000;
            max-height: 500px;
            overflow-y: auto;
            border: 1px solid var(--border-light);
            animation: slideIn 0.3s ease;
        }

        .cart-preview.show {
            display: block;
        }

        .cart-header {
            padding: 15px;
            background: linear-gradient(135deg, #1a472a, #2e7d32);
            color: white;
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
        }

        .cart-item {
            display: flex;
            align-items: center;
            padding: 12px;
            border-bottom: 1px solid var(--border-light);
            gap: 12px;
            transition: 0.3s;
        }

        .cart-item:hover {
            background: var(--primary-light);
        }

        .cart-item img {
            width: 50px;
            height: 50px;
            border-radius: 8px;
            object-fit: cover;
        }

        .cart-item-details {
            flex: 1;
        }

        .cart-item-name {
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 3px;
        }

        .cart-item-price {
            font-size: 13px;
            color: var(--primary);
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
            background: #f5f5f5;
            border-radius: 5px;
            cursor: pointer;
            transition: 0.3s;
            font-weight: 600;
        }

        .qty-btn:hover {
            background: var(--primary);
            color: white;
            transform: scale(1.1);
        }

        .cart-footer {
            padding: 15px;
            border-top: 2px solid var(--border-light);
            background: white;
            position: sticky;
            bottom: 0;
        }

        .cart-total {
            display: flex;
            justify-content: space-between;
            font-weight: bold;
            margin-bottom: 10px;
            font-size: 16px;
        }

        .btn-checkout {
            display: block;
            width: 100%;
            padding: 12px;
            background: var(--accent);
            color: white;
            text-align: center;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: 0.3s;
            border: none;
            cursor: pointer;
        }

        .btn-checkout:hover {
            background: var(--accent-dark);
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(255,152,0,0.4);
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
            animation: fadeIn 0.3s ease;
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

        /* =========================================
           MODAL STYLES
        ========================================= */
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
            animation: fadeIn 0.3s ease;
        }

        .modal-content {
            background: white;
            border-radius: 16px;
            max-width: 900px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            position: relative;
            animation: modalSlideIn 0.3s ease;
        }

        .modal-close {
            position: absolute;
            top: 15px;
            right: 15px;
            font-size: 28px;
            cursor: pointer;
            color: #666;
            transition: 0.3s;
            z-index: 3;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: rgba(255,255,255,0.9);
        }

        .modal-close:hover {
            color: var(--danger);
            transform: rotate(90deg) scale(1.1);
        }

        .modal-body {
            display: flex;
            gap: 30px;
            padding: 40px;
        }

        .modal-image {
            flex: 1;
            animation: slideInLeft 0.5s ease;
        }

        .modal-image img {
            width: 100%;
            height: auto;
            max-height: 400px;
            object-fit: contain;
            border-radius: 12px;
            background-color: #f5f5f5;
        }

        .modal-details {
            flex: 1;
            animation: slideInRight 0.5s ease;
        }

        .modal-title {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 15px;
            color: var(--text-dark);
        }

        .modal-price {
            font-size: 32px;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 20px;
            animation: pulse 2s ease-in-out infinite;
        }

        .modal-price small {
            font-size: 16px;
            font-weight: 400;
            color: #777;
        }

        .modal-description {
            margin-bottom: 25px;
            line-height: 1.8;
            color: var(--text-light);
        }

        .modal-meta {
            margin-bottom: 25px;
            background: #f8f9fa;
            padding: 20px;
            border-radius: 12px;
        }

        .meta-item {
            display: flex;
            margin-bottom: 12px;
            padding-bottom: 12px;
            border-bottom: 1px dashed #ddd;
            transition: 0.3s;
        }

        .meta-item:hover {
            transform: translateX(5px);
            background: var(--primary-light);
            padding-left: 10px;
            border-radius: 8px;
        }

        .meta-item:last-child {
            margin-bottom: 0;
            padding-bottom: 0;
            border-bottom: none;
        }

        .meta-label {
            width: 120px;
            font-weight: 600;
            color: var(--text-light);
        }

        .meta-value {
            color: var(--text-dark);
            font-weight: 500;
        }

        @media (max-width: 768px) {
            .modal-body {
                flex-direction: column;
            }
        }

        /* =========================================
           FOOTER
        ========================================= */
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
    </style>
</head>
<body>
    <!-- Loading Spinner -->
    <div class="loading" id="loading">
        <div class="spinner"></div>
    </div>

    <!-- Notification -->
    <div class="notification" id="notification"></div>

    <!-- Header - MENU TOGGLE COMPLETELY REMOVED -->
<header class="header">
    <div class="header-container">
        <a href="index.php" class="logo">
            <i class="fa-solid fa-seedling" aria-hidden="true"></i> Smart Farm
        </a>
        <nav class="fc-nav">
      <a href="/pro_farm/index.php"        class="<?php echo $active_nav==='home'     ?'active':''; ?>">
        <i class="fa-solid fa-house"></i><span class="nav-label"> Home</span></a>
      <a href="/pro_farm/shop/about.php"   class="<?php echo $active_nav==='about'    ?'active':''; ?>">
        <i class="fa-solid fa-circle-info"></i><span class="nav-label"> About</span></a>
      <a href="#news"                      class="<?php echo $active_nav==='news'     ?'active':''; ?>">
        <i class="fa-solid fa-newspaper"></i><span class="nav-label"> News</span></a>
      <a href="/pro_farm/shop/index.php">
                    <i class="fa-solid fa-shop"></i><span> Farm Products</span>
                </a>
      <a href="http://localhost/pro_farm/shop/farmer-products.php" class="<?php echo $active_nav==='products' ?'active':''; ?>">
    <i class="fa-solid fa-tractor"></i><span class="nav-label"> Farmer Products</span>
</a>
      <a href="/pro_farm/shop/contact.php" class="<?php echo $active_nav==='contact'  ?'active':''; ?>">
        <i class="fa-solid fa-envelope"></i><span class="nav-label"> Contact</span></a>
    </nav>
        <form class="search-bar" method="GET" action="">
            <input type="text" name="search" placeholder="Search for seeds, fertilizers, equipment..." value="<?php echo htmlspecialchars($search_query); ?>">
            <button type="submit"><i class="fa-solid fa-search"></i> <span>Search</span></button>
        </form>
        
        <div class="user-info">
            <div class="welcome-message">
                <i class="fa-solid fa-hand-peace"></i> Hi, <?php echo htmlspecialchars($user['full_name']); ?>
            </div>
            
            <div class="user-dropdown">
                <div class="user-name" onclick="toggleDropdown()">
                    <i class="fa-solid fa-user-circle"></i>
                    <span><?php echo htmlspecialchars(explode(' ', $user['full_name'])[0]); ?></span>
                    <i class="fa-solid fa-chevron-down"></i>
                </div>
                
                <div class="dropdown-menu" id="userDropdown">
                    <a href="profile.php"><i class="fa-solid fa-user"></i> My Profile</a>
                    <a href="orders.php"><i class="fa-solid fa-shopping-bag"></i> My Orders</a>
                    <a href="wishlist.php"><i class="fa-solid fa-heart"></i> Wishlist</a>
                    <a href="settings.php"><i class="fa-solid fa-gear"></i> Settings</a>
                    <div class="divider"></div>
                    <a href="logout.php" style="color: #ff3d00;"><i class="fa-solid fa-sign-out-alt"></i> Logout</a>
                </div>
            </div>
            
            <a href="#" class="cart-icon" id="cartToggle">
                <i class="fa-solid fa-shopping-cart"></i>
                <span class="cart-count" id="cartCount"><?php echo count($_SESSION['cart']); ?></span>
            </a>
        </div>
    </div>
</header>

    <!-- Cart Preview -->
    <div class="cart-preview" id="cartPreview">
        <div class="cart-header">
            <span>Shopping Cart</span>
            <span id="cartItemCount"><?php echo count($_SESSION['cart']); ?> items</span>
        </div>
        <div class="cart-items" id="cartItems"></div>
        <div class="cart-footer">
            <div class="cart-total">
                <span>Total:</span>
                <span id="cartTotal">₹0.00</span>
            </div>
            <a href="checkout.php" class="btn-checkout">Checkout</a>
        </div>
    </div>

    <!-- Quick View Modal -->
    <div class="modal" id="quickViewModal">
        <div class="modal-content">
            <span class="modal-close" onclick="closeModal()">&times;</span>
            <div class="modal-body" id="modalBody"></div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-container">
        <!-- Sidebar Filters -->
        <aside class="sidebar">
            <div class="filter-title"><i class="fas fa-filter"></i> Categories</div>
            <ul class="category-list">
                <li>
                    <a href="index.php" class="<?php echo !$category_filter ? 'active' : ''; ?>">
                        All Products
                        <span class="count"><?php 
                            $count = mysqli_query($conn, "SELECT COUNT(*) as total FROM farm_products");
                            $total = $count ? mysqli_fetch_assoc($count)['total'] : 0;
                            echo $total;
                        ?></span>
                    </a>
                </li>
                <?php while($cat = mysqli_fetch_assoc($categories)): ?>
                    <?php 
                    $cat_count = mysqli_query($conn, "SELECT COUNT(*) as total FROM farm_products WHERE category='{$cat['category']}'");
                    $count = $cat_count ? mysqli_fetch_assoc($cat_count)['total'] : 0;
                    ?>
                    <li>
                        <a href="?category=<?php echo urlencode($cat['category']); ?>" 
                           class="<?php echo $category_filter == $cat['category'] ? 'active' : ''; ?>">
                            <?php echo $cat['category']; ?>
                            <span class="count"><?php echo $count; ?></span>
                        </a>
                    </li>
                <?php endwhile; ?>
            </ul>

            <div class="filter-title"><i class="fas fa-sort-amount-down"></i> Sort By</div>
            <select class="sort-select" onchange="applySort(this.value)">
                <option value="newest" <?php echo $sort_by == 'newest' ? 'selected' : ''; ?>>Newest First</option>
                <option value="price_low" <?php echo $sort_by == 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                <option value="price_high" <?php echo $sort_by == 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                <option value="name_asc" <?php echo $sort_by == 'name_asc' ? 'selected' : ''; ?>>Name: A to Z</option>
                <option value="rating_desc" <?php echo $sort_by == 'rating_desc' ? 'selected' : ''; ?>>Top Rated</option>
            </select>
        </aside>

        <!-- Products Section -->
        <section class="products-section">
            <div class="products-header">
                <div class="products-count">
                    <i class="fas fa-box"></i> Showing <span><?php echo mysqli_num_rows($products); ?></span> products
                </div>
            </div>

            <div class="products-grid" id="productsGrid">
                <?php if(mysqli_num_rows($products) > 0): ?>
                    <?php while($product = mysqli_fetch_assoc($products)): ?>
                        <div class="product-card">
                            <?php if($product['expiry_date'] && strtotime($product['expiry_date']) < time()): ?>
                                <div class="product-badge">Expired</div>
                            <?php endif; ?>
                            
                            <?php 
                            $raw_img = $product['product_img'];
                            $image_name = 'default.jpg';
                            if(!empty($raw_img)) {
                                $image_name = basename($raw_img);
                                $image_name = preg_replace('/^[\.\/]+/', '', $image_name);
                            }
                            $image_url = $base_url . 'uploads/products/' . $image_name;
                            ?>
                            
                            <a href="product_details.php?id=<?php echo $product['product_id']; ?>" class="product-image-link">
                                <img src="<?php echo htmlspecialchars($image_url); ?>" 
                                     alt="<?php echo htmlspecialchars($product['product_name']); ?>" 
                                     class="product-image"
                                     loading="lazy"
                                     onerror="this.onerror=null; this.src='<?php echo $base_url; ?>uploads/products/default.jpg';">
                            </a>
                            
                            <div class="product-info">
                                <a href="product_details.php?id=<?php echo $product['product_id']; ?>" class="product-name-link">
                                    <h3 class="product-name"><?php echo htmlspecialchars($product['product_name']); ?></h3>
                                </a>
                                
                                <div class="product-price">
                                    ₹<?php echo number_format($product['price'], 2); ?>
                                    <small>/<?php echo htmlspecialchars($product['unit']); ?></small>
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
                                            <i class="fas fa-comment"></i> (<?php echo $product['total_reviews']; ?>)
                                        </span>
                                    <?php else: ?>
                                        <span class="no-reviews">No reviews yet</span>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="product-seller">
                                    <i class="fas fa-store"></i>
                                    <?php echo htmlspecialchars($product['supplier_name'] ?: 'Smart Farm'); ?>
                                </div>
                                
                                <div class="product-actions" onclick="event.stopPropagation()">
                                    <button class="btn-add-cart" onclick="addToCart(<?php echo $product['product_id']; ?>)">
                                        <i class="fas fa-cart-plus"></i> Add
                                    </button>
                                    
                                    <a href="product_details.php?id=<?php echo $product['product_id']; ?>" class="btn-view">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    
                                    <button class="btn-wishlist <?php echo in_array($product['product_id'], $wishlist_items) ? 'active' : ''; ?>" 
                                            onclick="toggleWishlist(<?php echo $product['product_id']; ?>, this)">
                                        <i class="<?php echo in_array($product['product_id'], $wishlist_items) ? 'fas' : 'far'; ?> fa-heart"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div style="grid-column: 1/-1; text-align: center; padding: 60px;">
                        <i class="fas fa-box-open" style="font-size: 60px; color: #ccc; margin-bottom: 20px;"></i>
                        <h3 style="color: #666; margin-bottom: 10px;">No products found</h3>
                        <p style="color: #999;">Try adjusting your search or filter criteria</p>
                    </div>
                <?php endif; ?>
            </div>
        </section>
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
                <a href="?category=Seeds"><i class="fas fa-seedling"></i> Seeds</a>
                <a href="?category=Fertilizer"><i class="fas fa-flask"></i> Fertilizers</a>
                <a href="?category=Equipment"><i class="fas fa-tools"></i> Equipment</a>
                <a href="?category=Fresh Vegetables"><i class="fas fa-carrot"></i> Vegetables</a>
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

    <script>
        let cart = <?php echo json_encode($_SESSION['cart']); ?>;
        const baseUrl = '<?php echo $base_url; ?>';
        
        document.addEventListener('DOMContentLoaded', function() {
            updateCartPreview();
            document.addEventListener('click', function(e) {
                if (!e.target.closest('.user-dropdown')) {
                    document.getElementById('userDropdown').classList.remove('show');
                }
            });
        });

        function toggleDropdown() {
            document.getElementById('userDropdown').classList.toggle('show');
        }

        function applySort(sortValue) {
            const url = new URL(window.location.href);
            url.searchParams.set('sort', sortValue);
            window.location.href = url.toString();
        }

        document.getElementById('cartToggle').addEventListener('click', function(e) {
            e.preventDefault();
            document.getElementById('cartPreview').classList.toggle('show');
            if(document.getElementById('cartPreview').classList.contains('show')) {
                updateCartPreview();
            }
        });

        document.addEventListener('click', function(e) {
            if (!e.target.closest('.cart-preview') && !e.target.closest('.cart-icon')) {
                document.getElementById('cartPreview').classList.remove('show');
            }
        });

        function addToCart(productId) {
            event.stopPropagation();
            
            // Check if product already exists in cart
            if(cart[productId]) {
                showNotification('⚠️ Product already added to cart!', 'info');
                return;
            }
            
            showLoading();
            
            fetch('ajax/add_to_cart.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'product_id=' + productId + '&quantity=1'
            })
            .then(response => response.json())
            .then(data => {
                hideLoading();
                if(data.success) {
                    cart = data.cart;
                    updateCartCount();
                    updateCartPreview();
                    showNotification('✅ Product added to cart!', 'success');
                } else {
                    showNotification(data.message || 'Failed to add product', 'error');
                }
            })
            .catch(error => {
                hideLoading();
                showNotification('Error adding to cart', 'error');
                console.error('Error:', error);
            });
        }

        function updateCartQuantity(productId, change) {
            showLoading();
            
            fetch('ajax/update_cart.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'product_id=' + productId + '&change=' + change
            })
            .then(response => response.json())
            .then(data => {
                hideLoading();
                if(data.success) {
                    cart = data.cart;
                    updateCartCount();
                    updateCartPreview();
                }
            })
            .catch(error => {
                hideLoading();
                showNotification('Error updating cart', 'error');
            });
        }

        function removeFromCart(productId) {
            showLoading();
            
            fetch('ajax/remove_from_cart.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'product_id=' + productId
            })
            .then(response => response.json())
            .then(data => {
                hideLoading();
                if(data.success) {
                    cart = data.cart;
                    updateCartCount();
                    updateCartPreview();
                    showNotification('Product removed from cart', 'success');
                }
            })
            .catch(error => {
                hideLoading();
                showNotification('Error removing from cart', 'error');
            });
        }

        function updateCartPreview() {
            fetch('ajax/get_cart_preview.php')
            .then(response => response.json())
            .then(data => {
                if(data.success) {
                    const cartItems = document.getElementById('cartItems');
                    const cartTotal = document.getElementById('cartTotal');
                    const cartItemCount = document.getElementById('cartItemCount');
                    
                    if(data.items.length === 0) {
                        cartItems.innerHTML = '<div style="padding: 30px; text-align: center;">Your cart is empty</div>';
                        cartTotal.textContent = '₹0.00';
                        cartItemCount.textContent = '0 items';
                    } else {
                        let html = '';
                        let total = 0;
                        
                        data.items.forEach(item => {
                            total += item.subtotal;
                            let imageName = item.image ? basename(item.image) : 'default.jpg';
                            html += `
                                <div class="cart-item">
                                    <img src="${baseUrl}uploads/products/${imageName}" 
                                         onerror="this.onerror=null; this.src='${baseUrl}uploads/products/default.jpg';"
                                         alt="${item.name}">
                                    <div class="cart-item-details">
                                        <div class="cart-item-name">${item.name}</div>
                                        <div class="cart-item-price">₹${item.price}</div>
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
            .catch(error => {
                console.error('Error updating cart preview:', error);
            });
        }

        function updateCartCount() {
            let count = 0;
            for(let key in cart) {
                if(cart[key] && cart[key].qty) {
                    count += cart[key].qty;
                } else {
                    count++;
                }
            }
            document.getElementById('cartCount').textContent = count;
        }
        
        function quickView(productId) {
            showLoading();
            
            fetch('ajax/get_product_details.php?id=' + productId)
            .then(response => response.json())
            .then(data => {
                hideLoading();
                if(data.success) {
                    let imageName = data.product.product_img ? basename(data.product.product_img) : 'default.jpg';
                    
                    const modalBody = document.getElementById('modalBody');
                    modalBody.innerHTML = `
                        <div class="modal-image">
                            <img src="${baseUrl}uploads/products/${imageName}" 
                                 onerror="this.onerror=null; this.src='${baseUrl}uploads/products/default.jpg';"
                                 alt="${data.product.product_name}">
                        </div>
                        <div class="modal-details">
                            <h2 class="modal-title">${data.product.product_name}</h2>
                            <div class="modal-price">₹${data.product.price} <small>/${data.product.unit}</small></div>
                            <div class="modal-description">${data.product.description || 'No description available'}</div>
                            <div class="modal-meta">
                                <div class="meta-item">
                                    <span class="meta-label">Category:</span>
                                    <span class="meta-value">${data.product.category}</span>
                                </div>
                                <div class="meta-item">
                                    <span class="meta-label">Quantity:</span>
                                    <span class="meta-value">${data.product.quantity} ${data.product.unit}</span>
                                </div>
                                <div class="meta-item">
                                    <span class="meta-label">Supplier:</span>
                                    <span class="meta-value">${data.product.supplier_name || 'Smart Farm'}</span>
                                </div>
                                ${data.product.expiry_date ? `
                                <div class="meta-item">
                                    <span class="meta-label">Expiry:</span>
                                    <span class="meta-value">${data.product.expiry_date}</span>
                                </div>
                                ` : ''}
                            </div>
                            <button class="btn-add-cart" onclick="addToCart(${data.product.product_id}); closeModal();" style="width: 100%;">
                                <i class="fas fa-cart-plus"></i> Add to Cart
                            </button>
                        </div>
                    `;
                    document.getElementById('quickViewModal').classList.add('show');
                }
            })
            .catch(error => {
                hideLoading();
                showNotification('Error loading product details', 'error');
            });
        }

        function basename(path) {
            return path.split('/').pop().split('\\').pop();
        }

        function closeModal() {
            document.getElementById('quickViewModal').classList.remove('show');
        }

        function toggleWishlist(productId, btn) {
            event.stopPropagation();
            showLoading();
            
            fetch('ajax/toggle_wishlist.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'product_id=' + productId
            })
            .then(response => response.json())
            .then(data => {
                hideLoading();
                if(data.success) {
                    const icon = btn.querySelector('i');
                    
                    if(data.in_wishlist) {
                        icon.className = 'fas fa-heart';
                        btn.classList.add('active');
                        showNotification('❤️ Added to wishlist', 'success');
                    } else {
                        icon.className = 'far fa-heart';
                        btn.classList.remove('active');
                        showNotification('Removed from wishlist', 'info');
                    }
                }
            })
            .catch(error => {
                hideLoading();
                showNotification('Error updating wishlist', 'error');
            });
        }

        function showNotification(message, type) {
            const notification = document.getElementById('notification');
            notification.textContent = message;
            notification.className = 'notification show';
            notification.style.background = type === 'success' ? '#2e7d32' : (type === 'error' ? '#ff3d00' : '#0288d1');
            setTimeout(() => notification.classList.remove('show'), 3000);
        }

        function showLoading() {
            document.getElementById('loading').classList.add('show');
        }

        function hideLoading() {
            document.getElementById('loading').classList.remove('show');
        }
    </script>
</body>
</html>