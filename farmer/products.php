<?php
session_start();
include_once "../database/db.php";

// Check if farmer is logged in
if(!isset($_SESSION['farmer_id'])) {
    header("Location: login.php");
    exit;
}

$farmer_id = $_SESSION['farmer_id'];

// Handle product deletion
if(isset($_GET['delete'])) {
    $product_id = (int)$_GET['delete'];
    
    // Check if product belongs to this farmer
    $check_query = mysqli_query($conn, "SELECT product_id, product_images FROM farmer_products WHERE product_id = $product_id AND farmer_id = $farmer_id");
    
    if(mysqli_num_rows($check_query) > 0) {
        $product = mysqli_fetch_assoc($check_query);
        
        // Delete product images
        $images = json_decode($product['product_images'], true);
        if(!empty($images)) {
            foreach($images as $image) {
                $file_path = "../uploads/products/" . $image;
                if(file_exists($file_path)) {
                    unlink($file_path);
                }
            }
        }
        
        // Delete product
        mysqli_query($conn, "DELETE FROM farmer_products WHERE product_id = $product_id");
        $_SESSION['success'] = "Product deleted successfully";
    }
    header("Location: products.php");
    exit;
}

// Handle status update
if(isset($_POST['update_status'])) {
    $product_id = (int)$_POST['product_id'];
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    
    mysqli_query($conn, "UPDATE farmer_products SET status = '$status' WHERE product_id = $product_id AND farmer_id = $farmer_id");
    $_SESSION['success'] = "Product status updated";
    header("Location: products.php");
    exit;
}

// Handle product update from edit modal
if(isset($_POST['update_product'])) {
    $product_id = (int)$_POST['product_id'];
    $product_name = mysqli_real_escape_string($conn, $_POST['product_name']);
    $category = mysqli_real_escape_string($conn, $_POST['category']);
    $sub_category = mysqli_real_escape_string($conn, $_POST['sub_category']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $price = (float)$_POST['price'];
    $quantity_available = (float)$_POST['quantity_available'];
    $quantity_unit = mysqli_real_escape_string($conn, $_POST['quantity_unit']);
    $min_order_quantity = (float)$_POST['min_order_quantity'];
    $is_organic = isset($_POST['is_organic']) ? 1 : 0;
    $harvest_date = !empty($_POST['harvest_date']) ? "'" . $_POST['harvest_date'] . "'" : "NULL";
    $expiry_date = !empty($_POST['expiry_date']) ? "'" . $_POST['expiry_date'] . "'" : "NULL";
    
    $update_query = "UPDATE farmer_products SET 
        product_name = '$product_name',
        category = '$category',
        sub_category = '$sub_category',
        description = '$description',
        price = $price,
        quantity_available = $quantity_available,
        quantity_unit = '$quantity_unit',
        min_order_quantity = $min_order_quantity,
        is_organic = $is_organic,
        harvest_date = $harvest_date,
        expiry_date = $expiry_date
        WHERE product_id = $product_id AND farmer_id = $farmer_id";
    
    if(mysqli_query($conn, $update_query)) {
        $_SESSION['success'] = "Product updated successfully";
    } else {
        $_SESSION['error'] = "Error updating product: " . mysqli_error($conn);
    }
    header("Location: products.php");
    exit;
}

// Get filter parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$search_query = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

// Build query
$query = "SELECT * FROM farmer_products WHERE farmer_id = $farmer_id";

if($status_filter) {
    $query .= " AND status = '$status_filter'";
}

if($search_query) {
    $query .= " AND (product_name LIKE '%$search_query%' OR category LIKE '%$search_query%')";
}

$query .= " ORDER BY created_at DESC";

$products = mysqli_query($conn, $query);

// Get statistics
$stats_query = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) as available,
                SUM(CASE WHEN status = 'out_of_stock' THEN 1 ELSE 0 END) as out_of_stock,
                SUM(CASE WHEN is_organic = 1 THEN 1 ELSE 0 END) as organic
                FROM farmer_products WHERE farmer_id = $farmer_id";
$stats = mysqli_fetch_assoc(mysqli_query($conn, $stats_query));

// Get success/error messages
$success = isset($_SESSION['success']) ? $_SESSION['success'] : '';
$error = isset($_SESSION['error']) ? $_SESSION['error'] : '';
unset($_SESSION['success']);
unset($_SESSION['error']);

// Categories for dropdown
$categories = [
    'Vegetables' => ['Leafy Greens', 'Root Vegetables', 'Cruciferous', 'Squash', 'Others'],
    'Fruits' => ['Citrus', 'Berries', 'Tropical', 'Stone Fruits', 'Melons', 'Others'],
    'Grains' => ['Rice', 'Wheat', 'Millets', 'Pulses', 'Corn', 'Others'],
    'Dairy' => ['Milk', 'Curd', 'Butter', 'Paneer', 'Ghee', 'Others'],
    'Spices' => ['Turmeric', 'Chilli', 'Coriander', 'Cumin', 'Pepper', 'Others'],
    'Others' => ['Honey', 'Herbs', 'Flowers', 'Others']
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Products - Farmer Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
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
            --danger: #f44336;
            --success: #4caf50;
            --warning: #ffc107;
            --text-dark: #333;
            --text-light: #666;
            --bg-light: #f5f5f5;
            --white: #fff;
            --shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #e9f0e9 100%);
        }

        /* Header */
        .header {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            padding: 0 30px;
            height: 70px;
            display: flex;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: var(--shadow);
        }

        .header-container {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
        }

        .logo {
            font-size: 24px;
            font-weight: 700;
            color: white;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .logo i {
            color: #ffd700;
        }

        .user-menu {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
            background: rgba(255,255,255,0.1);
            padding: 8px 20px;
            border-radius: 40px;
        }

        .user-info i {
            font-size: 20px;
        }

        .back-btn {
            background: rgba(255,255,255,0.2);
            color: white;
            padding: 8px 20px;
            border-radius: 40px;
            text-decoration: none;
            transition: 0.3s;
        }

        .back-btn:hover {
            background: rgba(255,255,255,0.3);
        }

        /* Main Container */
        .main-container {
            max-width: 1400px;
            margin: 30px auto;
            padding: 0 30px;
        }

        /* Page Header */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .page-header h1 {
            color: var(--primary-dark);
            font-size: 28px;
        }

        .page-header h1 i {
            color: var(--accent);
            margin-right: 10px;
        }

        .btn-add {
            background: var(--primary);
            color: white;
            padding: 12px 25px;
            border-radius: 40px;
            text-decoration: none;
            font-weight: 600;
            transition: 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .btn-add:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(46,125,50,0.3);
        }

        /* Alert */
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
            color: var(--success);
            border-left: 4px solid var(--success);
        }

        .alert-error {
            background: #ffebee;
            color: var(--danger);
            border-left: 4px solid var(--danger);
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: var(--shadow);
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            background: var(--primary-light);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .stat-icon i {
            font-size: 24px;
            color: var(--primary);
        }

        .stat-info h3 {
            font-size: 24px;
            color: var(--text-dark);
            margin-bottom: 5px;
        }

        .stat-info p {
            color: var(--text-light);
            font-size: 13px;
        }

        /* Filters */
        .filters {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: var(--shadow);
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .search-box {
            flex: 1;
            display: flex;
            border: 2px solid #e0e0e0;
            border-radius: 40px;
            overflow: hidden;
        }

        .search-box input {
            flex: 1;
            padding: 10px 15px;
            border: none;
            outline: none;
        }

        .search-box button {
            padding: 10px 20px;
            background: var(--primary);
            color: white;
            border: none;
            cursor: pointer;
        }

        .filter-select {
            padding: 10px 25px;
            border: 2px solid #e0e0e0;
            border-radius: 40px;
            outline: none;
        }

        /* Products Table */
        .table-container {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: var(--shadow);
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            text-align: left;
            padding: 15px;
            background: var(--primary-light);
            color: var(--primary-dark);
            font-weight: 600;
        }

        td {
            padding: 15px;
            border-bottom: 1px solid #eee;
        }

        tr:hover {
            background: #f9f9f9;
        }

        .product-image {
            width: 50px;
            height: 50px;
            border-radius: 8px;
            object-fit: cover;
            background: var(--bg-light);
        }

        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }

        .status-available {
            background: #e8f5e9;
            color: var(--success);
        }

        .status-out_of_stock {
            background: #ffebee;
            color: var(--danger);
        }

        .status-discontinued {
            background: #f5f5f5;
            color: var(--text-light);
        }

        .organic-badge {
            background: var(--accent);
            color: white;
            padding: 2px 8px;
            border-radius: 20px;
            font-size: 11px;
        }

        .action-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .btn-icon {
            width: 35px;
            height: 35px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            color: white;
            font-size: 14px;
        }

        .btn-icon.edit {
            background: var(--primary);
        }

        .btn-icon.edit:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 3px 10px rgba(46,125,50,0.3);
        }

        .btn-icon.delete {
            background: var(--danger);
        }

        .btn-icon.delete:hover {
            background: #d32f2f;
            transform: translateY(-2px);
            box-shadow: 0 3px 10px rgba(244,67,54,0.3);
        }

        .btn-icon.view {
            background: #2196f3;
        }

        .btn-icon.view:hover {
            background: #1976d2;
            transform: translateY(-2px);
            box-shadow: 0 3px 10px rgba(33,150,243,0.3);
        }

        .status-form {
            display: inline-block;
        }

        .status-select {
            padding: 6px 10px;
            border: 2px solid #e0e0e0;
            border-radius: 20px;
            outline: none;
            font-size: 12px;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: white;
            border-radius: 15px;
            max-width: 600px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            animation: modalSlideIn 0.3s ease;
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

        .modal-header {
            padding: 20px 25px;
            border-bottom: 2px solid var(--primary-light);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            background: white;
            z-index: 2;
        }

        .modal-header h2 {
            color: var(--primary-dark);
            font-size: 20px;
        }

        .modal-header h2 i {
            color: var(--accent);
            margin-right: 10px;
        }

        .modal-close {
            font-size: 24px;
            cursor: pointer;
            color: var(--text-light);
            transition: 0.3s;
        }

        .modal-close:hover {
            color: var(--danger);
            transform: rotate(90deg);
        }

        .modal-body {
            padding: 25px;
        }

        /* View Details Styles */
        .detail-group {
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }

        .detail-label {
            font-size: 14px;
            color: var(--text-light);
            margin-bottom: 5px;
        }

        .detail-value {
            font-size: 16px;
            font-weight: 600;
            color: var(--text-dark);
        }

        .detail-value.large {
            font-size: 24px;
            color: var(--primary);
        }

        .detail-images {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 10px;
        }

        .detail-images img {
            width: 80px;
            height: 80px;
            border-radius: 8px;
            object-fit: cover;
            border: 2px solid #eee;
        }

        .badge-info {
            display: inline-block;
            padding: 4px 12px;
            background: var(--primary-light);
            color: var(--primary-dark);
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            margin-right: 8px;
            margin-bottom: 5px;
        }

        /* Edit Form Styles */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group.full-width {
            grid-column: span 2;
        }

        label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: var(--text-dark);
            font-size: 14px;
        }

        input, select, textarea {
            width: 100%;
            padding: 10px 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: 0.3s;
        }

        input:focus, select:focus, textarea:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 3px rgba(46,125,50,0.1);
        }

        textarea {
            height: 80px;
            resize: vertical;
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .checkbox-group input {
            width: auto;
        }

        .form-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 20px;
        }

        .btn-save {
            background: var(--primary);
            color: white;
            padding: 10px 25px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
        }

        .btn-save:hover {
            background: var(--primary-dark);
        }

        .btn-cancel {
            background: #f5f5f5;
            color: var(--text-dark);
            padding: 10px 25px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
        }

        .btn-cancel:hover {
            background: #e0e0e0;
        }

        @media (max-width: 1024px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .filters {
                flex-direction: column;
            }
            
            .search-box {
                width: 100%;
            }
            
            .action-buttons {
                justify-content: center;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .form-group.full-width {
                grid-column: span 1;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="header-container">
            <a href="dashboard.php" class="logo">
                <i class="fas fa-tractor"></i> Farmer Dashboard
            </a>
            
            <div class="user-menu">
                <div class="user-info">
                    <i class="fas fa-user-circle"></i>
                    <span><?php echo htmlspecialchars($_SESSION['farm_name'] ?? 'Farmer'); ?></span>
                </div>
                <a href="dashboard.php" class="back-btn"><i class="fas fa-arrow-left"></i> Dashboard</a>
            </div>
        </div>
    </header>

    <!-- Main Container -->
    <div class="main-container">
        <div class="page-header">
            <h1><i class="fas fa-box"></i> Manage Products</h1>
            <a href="add-product.php" class="btn-add">
                <i class="fas fa-plus"></i> Add New Product
            </a>
        </div>

        <?php if($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <?php if($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-box"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['total'] ?: 0; ?></h3>
                    <p>Total Products</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['available'] ?: 0; ?></h3>
                    <p>Available</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-times-circle"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['out_of_stock'] ?: 0; ?></h3>
                    <p>Out of Stock</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-leaf"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['organic'] ?: 0; ?></h3>
                    <p>Organic</p>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="filters">
            <form class="search-box" method="GET">
                <input type="text" name="search" placeholder="Search products..." value="<?php echo htmlspecialchars($search_query); ?>">
                <button type="submit"><i class="fas fa-search"></i></button>
            </form>
            <select class="filter-select" name="status" onchange="window.location.href='?status='+this.value">
                <option value="">All Status</option>
                <option value="available" <?php echo $status_filter == 'available' ? 'selected' : ''; ?>>Available</option>
                <option value="out_of_stock" <?php echo $status_filter == 'out_of_stock' ? 'selected' : ''; ?>>Out of Stock</option>
                <option value="discontinued" <?php echo $status_filter == 'discontinued' ? 'selected' : ''; ?>>Discontinued</option>
            </select>
        </div>

        <!-- Products Table -->
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Product Name</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Status</th>
                        <th>Organic</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(mysqli_num_rows($products) > 0): ?>
                        <?php while($product = mysqli_fetch_assoc($products)): 
                            $images = json_decode($product['product_images'], true);
                            $image = !empty($images) ? $images[0] : 'default.jpg';
                        ?>
                            <tr>
                                <td>
                                    <img src="../uploads/products/<?php echo $image; ?>" 
                                         alt="<?php echo $product['product_name']; ?>"
                                         class="product-image"
                                         onerror="this.src='../uploads/products/default.jpg'">
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($product['product_name']); ?></strong>
                                </td>
                                <td><?php echo $product['category'] . ($product['sub_category'] ? ' / ' . $product['sub_category'] : ''); ?></td>
                                <td>₹<?php echo number_format($product['price'], 2); ?></td>
                                <td><?php echo $product['quantity_available'] . ' ' . $product['quantity_unit']; ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $product['status']; ?>">
                                        <?php echo ucwords(str_replace('_', ' ', $product['status'])); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if($product['is_organic']): ?>
                                        <span class="organic-badge">Organic</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <form method="POST" class="status-form" style="display: inline-block;">
                                            <input type="hidden" name="product_id" value="<?php echo $product['product_id']; ?>">
                                            <select name="status" class="status-select" onchange="this.form.submit()">
                                                <option value="available" <?php echo $product['status'] == 'available' ? 'selected' : ''; ?>>Available</option>
                                                <option value="out_of_stock" <?php echo $product['status'] == 'out_of_stock' ? 'selected' : ''; ?>>Out of Stock</option>
                                                <option value="discontinued" <?php echo $product['status'] == 'discontinued' ? 'selected' : ''; ?>>Discontinued</option>
                                            </select>
                                            <input type="hidden" name="update_status" value="1">
                                        </form>
                                        
                                        <button class="btn-icon edit" onclick='openEditModal(<?php echo json_encode($product); ?>)' title="Edit Product">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        
                                        <button class="btn-icon view" onclick='openViewModal(<?php echo json_encode($product); ?>)' title="View Product Details">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        
                                        <a href="?delete=<?php echo $product['product_id']; ?>" class="btn-icon delete" title="Delete Product" 
                                           onclick="return confirm('Are you sure you want to delete this product?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 40px;">
                                <i class="fas fa-box-open" style="font-size: 48px; color: #ccc; margin-bottom: 15px;"></i>
                                <p>No products found</p>
                                <a href="add-product.php" style="color: var(--primary); margin-top: 10px; display: inline-block;">
                                    Add your first product <i class="fas fa-arrow-right"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- View Product Modal -->
    <div class="modal" id="viewModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-eye"></i> Product Details</h2>
                <span class="modal-close" onclick="closeViewModal()">&times;</span>
            </div>
            <div class="modal-body" id="viewModalBody">
                <!-- Content will be filled by JavaScript -->
            </div>
        </div>
    </div>

    <!-- Edit Product Modal -->
    <div class="modal" id="editModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-edit"></i> Edit Product</h2>
                <span class="modal-close" onclick="closeEditModal()">&times;</span>
            </div>
            <div class="modal-body" id="editModalBody">
                <!-- Content will be filled by JavaScript -->
            </div>
        </div>
    </div>

    <script>
        // View Modal Functions
        function openViewModal(product) {
            const images = JSON.parse(product.product_images || '[]');
            const imageHtml = images.length > 0 
                ? images.map(img => `<img src="../uploads/products/${img}" alt="${product.product_name}">`).join('')
                : '<img src="../uploads/products/default.jpg" alt="No Image">';
            
            const modalBody = document.getElementById('viewModalBody');
            modalBody.innerHTML = `
                <div class="detail-group">
                    <div class="detail-label">Product ID</div>
                    <div class="detail-value">#${product.product_id}</div>
                </div>
                
                <div class="detail-group">
                    <div class="detail-label">Product Name</div>
                    <div class="detail-value large">${escapeHtml(product.product_name)}</div>
                </div>
                
                <div class="detail-group">
                    <div class="detail-label">Category</div>
                    <div class="detail-value">${escapeHtml(product.category)} ${product.sub_category ? '/ ' + escapeHtml(product.sub_category) : ''}</div>
                </div>
                
                <div class="detail-group">
                    <div class="detail-label">Price</div>
                    <div class="detail-value large">₹${parseFloat(product.price).toFixed(2)} <span style="font-size: 14px; color: #666;">/${escapeHtml(product.quantity_unit)}</span></div>
                </div>
                
                <div class="detail-group">
                    <div class="detail-label">Stock Available</div>
                    <div class="detail-value">${product.quantity_available} ${escapeHtml(product.quantity_unit)}</div>
                </div>
                
                <div class="detail-group">
                    <div class="detail-label">Minimum Order Quantity</div>
                    <div class="detail-value">${product.min_order_quantity || 1} ${escapeHtml(product.quantity_unit)}</div>
                </div>
                
                <div class="detail-group">
                    <div class="detail-label">Status</div>
                    <div class="detail-value">
                        <span class="status-badge status-${product.status}">${escapeHtml(product.status.replace('_', ' '))}</span>
                    </div>
                </div>
                
                <div class="detail-group">
                    <div class="detail-label">Product Type</div>
                    <div class="detail-value">
                        ${product.is_organic ? '<span class="badge-info">🌱 Organic</span>' : '<span class="badge-info">Conventional</span>'}
                    </div>
                </div>
                
                ${product.harvest_date ? `
                <div class="detail-group">
                    <div class="detail-label">Harvest Date</div>
                    <div class="detail-value">${product.harvest_date}</div>
                </div>
                ` : ''}
                
                ${product.expiry_date ? `
                <div class="detail-group">
                    <div class="detail-label">Expiry Date</div>
                    <div class="detail-value">${product.expiry_date}</div>
                </div>
                ` : ''}
                
                <div class="detail-group">
                    <div class="detail-label">Description</div>
                    <div class="detail-value">${escapeHtml(product.description) || 'No description available'}</div>
                </div>
                
                <div class="detail-group">
                    <div class="detail-label">Product Images</div>
                    <div class="detail-images">
                        ${imageHtml}
                    </div>
                </div>
                
                <div class="detail-group">
                    <div class="detail-label">Added on</div>
                    <div class="detail-value">${new Date(product.created_at).toLocaleDateString()}</div>
                </div>
            `;
            
            document.getElementById('viewModal').classList.add('active');
        }

        function closeViewModal() {
            document.getElementById('viewModal').classList.remove('active');
        }

        // Edit Modal Functions
        function openEditModal(product) {
            const categories = <?php echo json_encode($categories); ?>;
            
            let subOptions = '';
            if(product.category && categories[product.category]) {
                categories[product.category].forEach(sub => {
                    const selected = sub === product.sub_category ? 'selected' : '';
                    subOptions += `<option value="${sub}" ${selected}>${sub}</option>`;
                });
            }
            
            const modalBody = document.getElementById('editModalBody');
            modalBody.innerHTML = `
                <form method="POST" action="products.php">
                    <input type="hidden" name="product_id" value="${product.product_id}">
                    <input type="hidden" name="update_product" value="1">
                    
                    <div class="form-grid">
                        <div class="form-group full-width">
                            <label>Product Name</label>
                            <input type="text" name="product_name" value="${escapeHtml(product.product_name)}" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Category</label>
                            <select name="category" id="editCategory" required>
                                <option value="">Select Category</option>
                                ${Object.keys(categories).map(cat => 
                                    `<option value="${cat}" ${cat === product.category ? 'selected' : ''}>${cat}</option>`
                                ).join('')}
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Sub Category</label>
                            <select name="sub_category" id="editSubCategory">
                                <option value="">Select Sub Category</option>
                                ${subOptions}
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Price (₹)</label>
                            <input type="number" name="price" step="0.01" value="${product.price}" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Quantity</label>
                            <input type="number" name="quantity_available" step="0.01" value="${product.quantity_available}" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Unit</label>
                            <select name="quantity_unit" required>
                                <option value="kg" ${product.quantity_unit === 'kg' ? 'selected' : ''}>kg</option>
                                <option value="g" ${product.quantity_unit === 'g' ? 'selected' : ''}>g</option>
                                <option value="dozen" ${product.quantity_unit === 'dozen' ? 'selected' : ''}>dozen</option>
                                <option value="piece" ${product.quantity_unit === 'piece' ? 'selected' : ''}>piece</option>
                                <option value="liter" ${product.quantity_unit === 'liter' ? 'selected' : ''}>liter</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Min Order</label>
                            <input type="number" name="min_order_quantity" step="0.01" value="${product.min_order_quantity || 1}">
                        </div>
                        
                        <div class="form-group">
                            <label>Harvest Date</label>
                            <input type="date" name="harvest_date" value="${product.harvest_date || ''}">
                        </div>
                        
                        <div class="form-group">
                            <label>Expiry Date</label>
                            <input type="date" name="expiry_date" value="${product.expiry_date || ''}">
                        </div>
                        
                        <div class="form-group full-width">
                            <label>Description</label>
                            <textarea name="description">${escapeHtml(product.description || '')}</textarea>
                        </div>
                        
                        <div class="form-group checkbox-group">
                            <input type="checkbox" name="is_organic" id="editIsOrganic" ${product.is_organic ? 'checked' : ''}>
                            <label for="editIsOrganic">Organic Product</label>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="button" class="btn-cancel" onclick="closeEditModal()">Cancel</button>
                        <button type="submit" class="btn-save">Save Changes</button>
                    </div>
                </form>
            `;
            
            document.getElementById('editModal').classList.add('active');
            
            // Add event listener for category change
            document.getElementById('editCategory').addEventListener('change', function() {
                const category = this.value;
                const subSelect = document.getElementById('editSubCategory');
                subSelect.innerHTML = '<option value="">Select Sub Category</option>';
                
                if(category && categories[category]) {
                    categories[category].forEach(sub => {
                        const option = document.createElement('option');
                        option.value = sub;
                        option.textContent = sub;
                        if(sub === product.sub_category) option.selected = true;
                        subSelect.appendChild(option);
                    });
                }
            });
        }

        function closeEditModal() {
            document.getElementById('editModal').classList.remove('active');
        }

        // Helper function to escape HTML
        function escapeHtml(text) {
            if(!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // Close modals when clicking outside
        window.onclick = function(event) {
            const viewModal = document.getElementById('viewModal');
            const editModal = document.getElementById('editModal');
            
            if (event.target == viewModal) {
                viewModal.classList.remove('active');
            }
            if (event.target == editModal) {
                editModal.classList.remove('active');
            }
        }
    </script>
</body>
</html>