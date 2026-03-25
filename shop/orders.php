<?php
// orders.php
session_start();
include_once "../database/db.php";

// Check login
if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$page_title = 'My Orders';

// Get filter
$status_filter = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : 'all';

// Build query for farm products orders (regular shop)
$query = "SELECT o.*, COUNT(oi.order_item_id) as item_count 
          FROM orders o 
          LEFT JOIN order_items oi ON o.order_id = oi.order_id 
          WHERE o.user_id = $user_id";

if($status_filter != 'all') {
    $query .= " AND o.order_status = '$status_filter'";
}

$query .= " GROUP BY o.order_id ORDER BY o.created_at DESC";

$orders = mysqli_query($conn, $query);

// First, let's check what columns exist in farmer_orders
$check_columns = mysqli_query($conn, "SHOW COLUMNS FROM farmer_orders");
$farmer_order_columns = [];
if($check_columns) {
    while($col = mysqli_fetch_assoc($check_columns)) {
        $farmer_order_columns[] = $col['Field'];
    }
}

// Determine which user column exists in farmer_orders
$user_column = 'user_id'; // Default assumption
if(in_array('customer_id', $farmer_order_columns)) {
    $user_column = 'customer_id';
} elseif(in_array('user_id', $farmer_order_columns)) {
    $user_column = 'user_id';
} elseif(in_array('customer_user_id', $farmer_order_columns)) {
    $user_column = 'customer_user_id';
}

// Get farmer orders with dynamic column name
$farmer_query = "SELECT fo.*, COUNT(foi.order_item_id) as item_count,
                 f.farm_name
                 FROM farmer_orders fo 
                 LEFT JOIN farmer_order_items foi ON fo.order_id = foi.order_id 
                 LEFT JOIN farmers f ON fo.farmer_id = f.farmer_id
                 WHERE fo.$user_column = $user_id";

if($status_filter != 'all') {
    $farmer_query .= " AND fo.order_status = '$status_filter'";
}

$farmer_query .= " GROUP BY fo.order_id ORDER BY fo.created_at DESC";

$farmer_orders = mysqli_query($conn, $farmer_query);

// If that still fails, try without user filtering (just show all orders for this user by customer name/email)
if(!$farmer_orders) {
    // Fallback: Get orders where customer email matches user email
    $user_email = mysqli_fetch_assoc(mysqli_query($conn, "SELECT email FROM users WHERE user_id = $user_id"))['email'];
    
    $farmer_query = "SELECT fo.*, COUNT(foi.order_item_id) as item_count,
                     f.farm_name
                     FROM farmer_orders fo 
                     LEFT JOIN farmer_order_items foi ON fo.order_id = foi.order_id 
                     LEFT JOIN farmers f ON fo.farmer_id = f.farmer_id
                     WHERE fo.customer_email = '$user_email'";
    
    if($status_filter != 'all') {
        $farmer_query .= " AND fo.order_status = '$status_filter'";
    }
    
    $farmer_query .= " GROUP BY fo.order_id ORDER BY fo.created_at DESC";
    $farmer_orders = mysqli_query($conn, $farmer_query);
}

// Get order statistics for farm orders
$stats_query = "SELECT 
    COUNT(*) as total_orders,
    SUM(CASE WHEN order_status = 'pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN order_status = 'processing' THEN 1 ELSE 0 END) as processing,
    SUM(CASE WHEN order_status = 'shipped' THEN 1 ELSE 0 END) as shipped,
    SUM(CASE WHEN order_status = 'delivered' THEN 1 ELSE 0 END) as delivered,
    SUM(CASE WHEN order_status = 'cancelled' THEN 1 ELSE 0 END) as cancelled
    FROM orders WHERE user_id = $user_id";

$stats_result = mysqli_query($conn, $stats_query);
$stats = $stats_result ? mysqli_fetch_assoc($stats_result) : [
    'total_orders' => 0,
    'pending' => 0,
    'processing' => 0,
    'shipped' => 0,
    'delivered' => 0,
    'cancelled' => 0
];

// Debug: Uncomment these lines to see what columns exist
// echo "<!-- Columns in farmer_orders: " . implode(', ', $farmer_order_columns) . " -->";
// echo "<!-- Using column: $user_column -->";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - Smart Farm</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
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

        .page-title {
            margin-bottom: 30px;
        }

        .page-title h1 {
            font-size: 32px;
            color: #333;
        }

        .page-title p {
            color: #666;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            cursor: pointer;
            transition: 0.3s;
            border: 2px solid transparent;
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .stat-card.active {
            border-color: #2e7d32;
            background: #e8f5e9;
        }

        .stat-number {
            font-size: 28px;
            font-weight: bold;
            color: #2e7d32;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #666;
            font-size: 14px;
        }

        /* Filter Tabs */
        .filter-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }

        .filter-btn {
            padding: 10px 20px;
            border: 2px solid #eee;
            background: white;
            border-radius: 30px;
            cursor: pointer;
            font-weight: 600;
            transition: 0.3s;
            text-decoration: none;
            color: #333;
        }

        .filter-btn:hover {
            border-color: #2e7d32;
            color: #2e7d32;
        }

        .filter-btn.active {
            background: #2e7d32;
            color: white;
            border-color: #2e7d32;
        }

        /* Section Titles */
        .section-title {
            font-size: 24px;
            color: #333;
            margin: 40px 0 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #2e7d32;
        }

        .section-title i {
            color: #2e7d32;
            margin-right: 10px;
        }

        /* Orders List */
        .orders-list {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .order-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: 0.3s;
        }

        .order-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .order-header {
            background: #f8f9fa;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #eee;
            flex-wrap: wrap;
            gap: 10px;
        }

        .order-number {
            font-size: 18px;
            font-weight: bold;
            color: #2e7d32;
        }

        .order-date {
            color: #666;
            font-size: 14px;
        }

        .order-status {
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-pending { background: #fff3e0; color: #f57c00; }
        .status-confirmed { background: #e3f2fd; color: #1976d2; }
        .status-processing { background: #e8eaf6; color: #3f51b5; }
        .status-shipped { background: #e0f2f1; color: #00796b; }
        .status-delivered { background: #e8f5e9; color: #2e7d32; }
        .status-cancelled { background: #ffebee; color: #c62828; }

        .order-body {
            padding: 20px;
        }

        .order-total {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 15px;
        }

        .total-amount {
            color: #2e7d32;
            margin-left: 10px;
        }

        .farm-badge {
            display: inline-block;
            background: #ff9800;
            color: white;
            padding: 3px 10px;
            border-radius: 15px;
            font-size: 12px;
            margin-left: 10px;
        }

        .order-footer {
            padding: 15px 20px;
            background: #f8f9fa;
            border-top: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .order-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .btn-action {
            padding: 8px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            transition: 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 13px;
        }

        .btn-invoice {
            background: #ff9800;
            color: white;
        }

        .btn-invoice:hover {
            background: #f57c00;
        }

        .btn-download {
            background: #2196f3;
            color: white;
        }

        .btn-download:hover {
            background: #1976d2;
        }

        .no-orders {
            text-align: center;
            padding: 60px;
            background: white;
            border-radius: 15px;
        }

        .no-orders i {
            font-size: 60px;
            color: #ccc;
            margin-bottom: 20px;
        }

        .no-orders h3 {
            color: #666;
            margin-bottom: 10px;
        }

        .no-orders p {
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

        @media (max-width: 768px) {
            .order-header {
                flex-direction: column;
                text-align: center;
            }
            
            .order-footer {
                flex-direction: column;
            }
            
            .order-actions {
                width: 100%;
                justify-content: center;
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
        <div class="page-title">
            <h1>My Orders</h1>
            <p>Track and manage your orders</p>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card <?php echo $status_filter == 'all' ? 'active' : ''; ?>" onclick="location.href='?status=all'">
                <div class="stat-number"><?php echo $stats['total_orders'] ?: 0; ?></div>
                <div class="stat-label">Total Orders</div>
            </div>
            <div class="stat-card <?php echo $status_filter == 'pending' ? 'active' : ''; ?>" onclick="location.href='?status=pending'">
                <div class="stat-number"><?php echo $stats['pending'] ?: 0; ?></div>
                <div class="stat-label">Pending</div>
            </div>
            <div class="stat-card <?php echo $status_filter == 'processing' ? 'active' : ''; ?>" onclick="location.href='?status=processing'">
                <div class="stat-number"><?php echo $stats['processing'] ?: 0; ?></div>
                <div class="stat-label">Processing</div>
            </div>
            <div class="stat-card <?php echo $status_filter == 'shipped' ? 'active' : ''; ?>" onclick="location.href='?status=shipped'">
                <div class="stat-number"><?php echo $stats['shipped'] ?: 0; ?></div>
                <div class="stat-label">Shipped</div>
            </div>
            <div class="stat-card <?php echo $status_filter == 'delivered' ? 'active' : ''; ?>" onclick="location.href='?status=delivered'">
                <div class="stat-number"><?php echo $stats['delivered'] ?: 0; ?></div>
                <div class="stat-label">Delivered</div>
            </div>
            <div class="stat-card <?php echo $status_filter == 'cancelled' ? 'active' : ''; ?>" onclick="location.href='?status=cancelled'">
                <div class="stat-number"><?php echo $stats['cancelled'] ?: 0; ?></div>
                <div class="stat-label">Cancelled</div>
            </div>
        </div>

        <!-- Filter Tabs -->
        <div class="filter-tabs">
            <a href="?status=all" class="filter-btn <?php echo $status_filter == 'all' ? 'active' : ''; ?>">All Orders</a>
            <a href="?status=pending" class="filter-btn <?php echo $status_filter == 'pending' ? 'active' : ''; ?>">Pending</a>
            <a href="?status=processing" class="filter-btn <?php echo $status_filter == 'processing' ? 'active' : ''; ?>">Processing</a>
            <a href="?status=shipped" class="filter-btn <?php echo $status_filter == 'shipped' ? 'active' : ''; ?>">Shipped</a>
            <a href="?status=delivered" class="filter-btn <?php echo $status_filter == 'delivered' ? 'active' : ''; ?>">Delivered</a>
            <a href="?status=cancelled" class="filter-btn <?php echo $status_filter == 'cancelled' ? 'active' : ''; ?>">Cancelled</a>
        </div>

        <!-- Farmer Products Orders Section -->
        <?php if($farmer_orders && mysqli_num_rows($farmer_orders) > 0): ?>
            <h2 class="section-title"><i class="fas fa-tractor"></i> Farmer Products Orders</h2>
            <div class="orders-list">
                <?php while($order = mysqli_fetch_assoc($farmer_orders)): ?>
                    <div class="order-card">
                        <div class="order-header">
                            <div>
                                <span class="order-number">#<?php echo $order['order_number']; ?></span>
                                <span class="order-date">Placed on <?php echo date('d M Y', strtotime($order['created_at'])); ?></span>
                                <?php if(isset($order['farm_name'])): ?>
                                    <span class="farm-badge"><i class="fas fa-tractor"></i> <?php echo htmlspecialchars($order['farm_name']); ?></span>
                                <?php endif; ?>
                            </div>
                            <span class="order-status status-<?php echo $order['order_status']; ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $order['order_status'])); ?>
                            </span>
                        </div>
                        
                        <div class="order-body">
                            <div class="order-total">
                                Total Amount: <span class="total-amount">₹<?php echo number_format($order['total_amount'], 2); ?></span>
                            </div>
                        </div>

                        <div class="order-footer">
                            <div class="order-actions">
                                <a href="invoice.php?order_id=<?php echo $order['order_id']; ?>&type=farmer" class="btn-action btn-invoice" target="_blank">
                                    <i class="fas fa-file-invoice"></i> View Invoice
                                </a>
                                <a href="invoice.php?order_id=<?php echo $order['order_id']; ?>&type=farmer&download=1" class="btn-action btn-download">
                                    <i class="fas fa-download"></i> Download
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php endif; ?>

        <!-- Farm Shop Orders Section -->
        <?php if($orders && mysqli_num_rows($orders) > 0): ?>
            <h2 class="section-title"><i class="fas fa-store"></i> Farm Shop Orders</h2>
            <div class="orders-list">
                <?php while($order = mysqli_fetch_assoc($orders)): ?>
                    <div class="order-card">
                        <div class="order-header">
                            <div>
                                <span class="order-number">#<?php echo $order['order_number']; ?></span>
                                <span class="order-date">Placed on <?php echo date('d M Y', strtotime($order['created_at'])); ?></span>
                            </div>
                            <span class="order-status status-<?php echo $order['order_status']; ?>">
                                <?php echo ucfirst($order['order_status']); ?>
                            </span>
                        </div>
                        
                        <div class="order-body">
                            <div class="order-total">
                                Total Amount: <span class="total-amount">₹<?php echo number_format($order['grand_total'], 2); ?></span>
                            </div>
                        </div>

                        <div class="order-footer">
                            <div class="order-actions">
                                <a href="invoice.php?order_id=<?php echo $order['order_id']; ?>&type=farm" class="btn-action btn-invoice" target="_blank">
                                    <i class="fas fa-file-invoice"></i> View Invoice
                                </a>
                                <a href="invoice.php?order_id=<?php echo $order['order_id']; ?>&type=farm&download=1" class="btn-action btn-download">
                                    <i class="fas fa-download"></i> Download
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php endif; ?>

        <!-- No Orders Message -->
        <?php if((!$orders || mysqli_num_rows($orders) == 0) && (!$farmer_orders || mysqli_num_rows($farmer_orders) == 0)): ?>
            <div class="no-orders">
                <i class="fas fa-shopping-bag"></i>
                <h3>No orders found</h3>
                <p>You haven't placed any orders yet.</p>
                <a href="index.php" class="btn-shop">Start Shopping</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>