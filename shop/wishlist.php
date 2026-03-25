<?php
// wishlist.php
session_start();
include_once "../database/db.php";

// Check login
if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$base_url = 'http://' . $_SERVER['HTTP_HOST'] . '/pro_farm/';

// Handle remove from wishlist
if(isset($_GET['remove'])) {
    $product_id = (int)$_GET['remove'];
    $product_type = isset($_GET['type']) ? mysqli_real_escape_string($conn, $_GET['type']) : 'farm';
    
    mysqli_query($conn, 
        "DELETE FROM wishlist 
         WHERE user_id = $user_id AND product_id = $product_id AND product_type = '$product_type'"
    );
    header("Location: wishlist.php?removed=1");
    exit;
}

// Handle add to cart from wishlist
if(isset($_GET['add_to_cart'])) {
    $product_id = (int)$_GET['add_to_cart'];
    $product_type = isset($_GET['type']) ? mysqli_real_escape_string($conn, $_GET['type']) : 'farm';
    
    // Initialize cart if not exists
    if(!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    
    // Add to cart with product type
    $cart_key = $product_type . '_' . $product_id;
    if(isset($_SESSION['cart'][$cart_key])) {
        $_SESSION['cart'][$cart_key]['qty'] += 1;
    } else {
        $_SESSION['cart'][$cart_key] = [
            'id' => $product_id,
            'type' => $product_type,
            'qty' => 1
        ];
    }
    
    // Remove from wishlist after adding to cart
    mysqli_query($conn, 
        "DELETE FROM wishlist 
         WHERE user_id = $user_id AND product_id = $product_id AND product_type = '$product_type'"
    );
    
    header("Location: wishlist.php?added=1");
    exit;
}

// Get wishlist items from both tables with proper joins
$query = "SELECT w.*, 
          CASE 
              WHEN w.product_type = 'farm' THEN fp.product_name
              WHEN w.product_type = 'farmer' THEN frp.product_name
          END as product_name,
          CASE 
              WHEN w.product_type = 'farm' THEN fp.price
              WHEN w.product_type = 'farmer' THEN frp.price
          END as price,
          CASE 
              WHEN w.product_type = 'farm' THEN fp.unit
              WHEN w.product_type = 'farmer' THEN frp.quantity_unit
          END as unit,
          CASE 
              WHEN w.product_type = 'farm' THEN fp.product_img
              ELSE NULL
          END as farm_image,
          CASE 
              WHEN w.product_type = 'farmer' THEN frp.product_images
              ELSE NULL
          END as farmer_images,
          CASE 
              WHEN w.product_type = 'farm' THEN fp.quantity
              WHEN w.product_type = 'farmer' THEN frp.quantity_available
          END as stock_quantity,
          CASE 
              WHEN w.product_type = 'farm' THEN fp.supplier_name
              ELSE NULL
          END as farm_supplier,
          CASE 
              WHEN w.product_type = 'farmer' THEN f.farm_name
              ELSE NULL
          END as farmer_farm_name,
          CASE 
              WHEN w.product_type = 'farmer' THEN frp.is_organic
              ELSE 0
          END as is_organic,
          CASE 
              WHEN w.product_type = 'farmer' THEN frp.status
              ELSE fp.status
          END as product_status
          FROM wishlist w
          LEFT JOIN farm_products fp ON w.product_id = fp.product_id AND w.product_type = 'farm'
          LEFT JOIN farmer_products frp ON w.product_id = frp.product_id AND w.product_type = 'farmer'
          LEFT JOIN farmers f ON frp.farmer_id = f.farmer_id
          WHERE w.user_id = $user_id
          ORDER BY w.created_at DESC";

$wishlist = mysqli_query($conn, $query);

if(!$wishlist) {
    die("Query failed: " . mysqli_error($conn));
}

$wishlist_count = $wishlist ? mysqli_num_rows($wishlist) : 0;

$page_title = 'My Wishlist';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - Smart Farm</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Your existing CSS here */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background: #f1f3f6;
        }

        .header {
            background: #2e7d32;
            color: white;
            padding: 15px 20px;
        }

        .header-container {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 24px;
            font-weight: bold;
            color: white;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .page-header h1 {
            font-size: 32px;
            color: #333;
        }

        .page-header p {
            color: #666;
        }

        .wishlist-count {
            background: #2e7d32;
            color: white;
            padding: 8px 20px;
            border-radius: 30px;
            font-weight: 600;
        }

        .wishlist-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 25px;
        }

        .wishlist-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: 0.3s;
            position: relative;
        }

        .wishlist-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .product-type-badge {
            position: absolute;
            top: 10px;
            left: 10px;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            color: white;
            z-index: 2;
        }

        .product-type-badge.farm {
            background: #2196F3;
        }

        .product-type-badge.farmer {
            background: #4CAF50;
        }

        .organic-badge {
            background: #ff9800;
            color: white;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 10px;
            margin-left: 5px;
            display: inline-block;
        }

        .remove-btn {
            position: absolute;
            top: 10px;
            right: 10px;
            width: 35px;
            height: 35px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ff3d00;
            cursor: pointer;
            border: none;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            transition: 0.3s;
            z-index: 2;
            text-decoration: none;
        }

        .remove-btn:hover {
            background: #ff3d00;
            color: white;
        }

        .wishlist-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
        }

        .wishlist-info {
            padding: 20px;
        }

        .wishlist-title {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 5px;
            color: #333;
            padding-right: 30px;
        }

        .wishlist-seller {
            font-size: 13px;
            color: #666;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .wishlist-price {
            font-size: 24px;
            font-weight: bold;
            color: #2e7d32;
            margin-bottom: 15px;
        }

        .wishlist-price small {
            font-size: 14px;
            color: #666;
            font-weight: normal;
        }

        .stock-status {
            margin-bottom: 15px;
            font-size: 14px;
        }

        .in-stock {
            color: #2e7d32;
        }

        .out-of-stock {
            color: #ff3d00;
        }

        .wishlist-actions {
            display: flex;
            gap: 10px;
        }

        .btn-add-cart {
            flex: 1;
            padding: 12px;
            background: #ff9800;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: 0.3s;
            text-decoration: none;
            text-align: center;
            display: inline-block;
        }

        .btn-add-cart:hover {
            background: #f57c00;
        }

        .btn-add-cart.disabled,
        .btn-add-cart:disabled {
            background: #ccc;
            cursor: not-allowed;
        }

        .btn-view {
            padding: 12px 20px;
            background: #f1f3f6;
            color: #333;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: 0.3s;
            text-decoration: none;
            display: inline-block;
        }

        .btn-view:hover {
            background: #e0e0e0;
        }

        .empty-wishlist {
            text-align: center;
            padding: 60px;
            background: white;
            border-radius: 15px;
        }

        .empty-wishlist i {
            font-size: 60px;
            color: #ccc;
            margin-bottom: 20px;
        }

        .empty-wishlist h3 {
            color: #666;
            margin-bottom: 10px;
        }

        .empty-wishlist p {
            color: #999;
            margin-bottom: 20px;
        }

        .btn-shop {
            display: inline-block;
            padding: 12px 30px;
            background: #2e7d32;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-weight: 600;
            transition: 0.3s;
        }

        .btn-shop:hover {
            background: #1b5e20;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-success {
            background: #e8f5e9;
            color: #2e7d32;
            border-left: 4px solid #2e7d32;
        }

        @media (max-width: 768px) {
            .page-header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="header-container">
            <a href="index.php" class="logo">
                <i class="fas fa-seedling"></i>
                Smart Farm
            </a>
            <a href="index.php" style="color: white; text-decoration: none;">
                <i class="fas fa-arrow-left"></i> Back to Shopping
            </a>
        </div>
    </header>

    <div class="container">
        <?php if(isset($_GET['removed'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                Product removed from wishlist
            </div>
        <?php endif; ?>

        <?php if(isset($_GET['added'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                Product added to cart
            </div>
        <?php endif; ?>

        <div class="page-header">
            <div>
                <h1>My Wishlist</h1>
                <p>Products you love, saved for later</p>
            </div>
            <div class="wishlist-count">
                <?php echo $wishlist_count; ?> <?php echo $wishlist_count == 1 ? 'Item' : 'Items'; ?>
            </div>
        </div>

        <?php if($wishlist && $wishlist_count > 0): ?>
            <div class="wishlist-grid">
                <?php while($item = mysqli_fetch_assoc($wishlist)): 
                    $is_farmer = ($item['product_type'] == 'farmer');
                    
                    // Get image based on product type
                    if($is_farmer && !empty($item['farmer_images'])) {
                        $images = json_decode($item['farmer_images'], true);
                        $image_name = !empty($images) && is_array($images) ? $images[0] : 'default.jpg';
                    } else {
                        $image_name = !empty($item['farm_image']) ? basename($item['farm_image']) : 'default.jpg';
                    }
                    
                    $image_url = $base_url . 'uploads/products/' . $image_name;
                    $details_page = $is_farmer ? 'farmer_product_details.php?id=' . $item['product_id'] : 'product_details.php?id=' . $item['product_id'];
                    $has_stock = ($item['stock_quantity'] > 0 && $item['product_status'] != 'out_of_stock');
                    
                    // Get seller name based on product type
                    if($is_farmer) {
                        $seller_name = $item['farmer_farm_name'] ?? 'Unknown Farmer';
                    } else {
                        $seller_name = $item['farm_supplier'] ?? 'Smart Farm';
                    }
                ?>
                    <div class="wishlist-card">
                        <div class="product-type-badge <?php echo $is_farmer ? 'farmer' : 'farm'; ?>">
                            <i class="fas <?php echo $is_farmer ? 'fa-tractor' : 'fa-store'; ?>"></i>
                            <?php echo $is_farmer ? 'Farmer' : 'Farm'; ?>
                        </div>
                        
                        <a href="?remove=<?php echo $item['product_id']; ?>&type=<?php echo $item['product_type']; ?>" 
                           class="remove-btn" 
                           onclick="return confirm('Remove from wishlist?')">
                            <i class="fas fa-times"></i>
                        </a>
                        
                        <img src="<?php echo $image_url; ?>" 
                             alt="<?php echo htmlspecialchars($item['product_name']); ?>" 
                             class="wishlist-image"
                             onerror="this.onerror=null; this.src='<?php echo $base_url; ?>uploads/products/default.jpg';">
                        
                        <div class="wishlist-info">
                            <h3 class="wishlist-title"><?php echo htmlspecialchars($item['product_name']); ?></h3>
                            <div class="wishlist-seller">
                                <i class="fas <?php echo $is_farmer ? 'fa-tractor' : 'fa-store'; ?>"></i>
                                <?php echo htmlspecialchars($seller_name); ?>
                                <?php if($is_farmer && !empty($item['is_organic'])): ?>
                                    <span class="organic-badge">Organic</span>
                                <?php endif; ?>
                            </div>
                            <div class="wishlist-price">
                                ₹<?php echo number_format($item['price'], 2); ?>
                                <small>/<?php echo $item['unit']; ?></small>
                            </div>
                            
                            <div class="stock-status">
                                <?php if($has_stock): ?>
                                    <span class="in-stock"><i class="fas fa-check-circle"></i> In Stock</span>
                                <?php else: ?>
                                    <span class="out-of-stock"><i class="fas fa-times-circle"></i> Out of Stock</span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="wishlist-actions">
                                <?php if($has_stock): ?>
                                    <a href="?add_to_cart=<?php echo $item['product_id']; ?>&type=<?php echo $item['product_type']; ?>" 
                                       class="btn-add-cart">
                                        <i class="fas fa-cart-plus"></i> Add to Cart
                                    </a>
                                <?php else: ?>
                                    <button class="btn-add-cart disabled" disabled>
                                        Out of Stock
                                    </button>
                                <?php endif; ?>
                                <a href="<?php echo $details_page; ?>" class="btn-view">
                                    <i class="fas fa-eye"></i> View
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="empty-wishlist">
                <i class="far fa-heart"></i>
                <h3>Your wishlist is empty</h3>
                <p>Save your favorite items to buy later</p>
                <a href="index.php" class="btn-shop">Browse Products</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>