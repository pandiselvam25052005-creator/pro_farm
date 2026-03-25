<?php
// orders.php
session_start();
include "database/db.php";

// Check login
if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$page_title = 'My Orders';

// Get filter
$status_filter = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : 'all';

// Build query
$query = "SELECT o.*, COUNT(oi.order_item_id) as item_count 
          FROM orders o 
          LEFT JOIN order_items oi ON o.order_id = oi.order_id 
          WHERE o.user_id = $user_id";

if($status_filter != 'all') {
    $query .= " AND o.order_status = '$status_filter'";
}

$query .= " GROUP BY o.order_id ORDER BY o.created_at DESC";

$orders = mysqli_query($conn, $query);

// Get order statistics
$stats_query = "SELECT 
    COUNT(*) as total_orders,
    SUM(CASE WHEN order_status = 'pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN order_status = 'processing' THEN 1 ELSE 0 END) as processing,
    SUM(CASE WHEN order_status = 'shipped' THEN 1 ELSE 0 END) as shipped,
    SUM(CASE WHEN order_status = 'delivered' THEN 1 ELSE 0 END) as delivered,
    SUM(CASE WHEN order_status = 'cancelled' THEN 1 ELSE 0 END) as cancelled
    FROM orders WHERE user_id = $user_id";

$stats = mysqli_fetch_assoc(mysqli_query($conn, $stats_query));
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

        .order-items {
            margin-bottom: 15px;
        }

        .order-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }

        .order-item:last-child {
            border-bottom: none;
        }

        .item-image {
            width: 60px;
            height: 60px;
            border-radius: 8px;
            object-fit: cover;
        }

        .item-details {
            flex: 1;
        }

        .item-name {
            font-weight: 600;
            margin-bottom: 3px;
        }

        .item-meta {
            font-size: 13px;
            color: #666;
        }

        .item-price {
            font-weight: bold;
            color: #2e7d32;
        }

        .order-footer {
            padding: 15px 20px;
            background: #f8f9fa;
            border-top: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .order-total {
            font-size: 18px;
            font-weight: bold;
        }

        .total-amount {
            color: #2e7d32;
            margin-left: 10px;
        }

        .order-actions {
            display: flex;
            gap: 10px;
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
        }

        .btn-view {
            background: #2e7d32;
            color: white;
        }

        .btn-view:hover {
            background: #1b5e20;
        }

        .btn-track {
            background: #ff9800;
            color: white;
        }

        .btn-track:hover {
            background: #f57c00;
        }

        .btn-cancel {
            background: #ffebee;
            color: #c62828;
        }

        .btn-cancel:hover {
            background: #ffcdd2;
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
                gap: 10px;
                text-align: center;
            }
            
            .order-footer {
                flex-direction: column;
                gap: 15px;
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
            <a href="dashboard.php" style="color: white; text-decoration: none;">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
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

        <!-- Orders List -->
        <?php if(mysqli_num_rows($orders) > 0): ?>
            <div class="orders-list">
                <?php while($order = mysqli_fetch_assoc($orders)): 
                    // Get order items for this order
                    $items_query = mysqli_query($conn, "SELECT * FROM order_items WHERE order_id = {$order['order_id']} LIMIT 3");
                ?>
                    <div class="order-card">
                        <div class="order-header">
                            <div>
                                <span class="order-number">#<?php echo $order['order_number']; ?></span>
                                <span class="order-date">Placed on <?php echo date('d M Y, h:i A', strtotime($order['created_at'])); ?></span>
                            </div>
                            <span class="order-status status-<?php echo $order['order_status']; ?>">
                                <?php echo ucfirst($order['order_status']); ?>
                            </span>
                        </div>

                        <div class="order-body">
                            <div class="order-items">
                                <?php while($item = mysqli_fetch_assoc($items_query)): ?>
                                    <div class="order-item">
                                        <img src="uploads/products/<?php echo $item['product_img'] ?: 'default.jpg'; ?>" 
                                             alt="<?php echo $item['product_name']; ?>" class="item-image">
                                        <div class="item-details">
                                            <div class="item-name"><?php echo $item['product_name']; ?></div>
                                            <div class="item-meta">Qty: <?php echo $item['quantity']; ?> x ₹<?php echo $item['price']; ?></div>
                                        </div>
                                        <div class="item-price">₹<?php echo number_format($item['subtotal'], 2); ?></div>
                                    </div>
                                <?php endwhile; ?>
                                
                                <?php if($order['item_count'] > 3): ?>
                                    <div style="text-align: center; color: #666; padding: 10px;">
                                        +<?php echo $order['item_count'] - 3; ?> more items
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="order-footer">
                            <div class="order-total">
                                Total: <span class="total-amount">₹<?php echo number_format($order['grand_total'], 2); ?></span>
                            </div>
                            <div class="order-actions">
                                <a href="order_details.php?id=<?php echo $order['order_id']; ?>" class="btn-action btn-view">
                                    <i class="fas fa-eye"></i> View Details
                                </a>
                                <?php if($order['order_status'] == 'shipped'): ?>
                                    <a href="track_order.php?id=<?php echo $order['order_id']; ?>" class="btn-action btn-track">
                                        <i class="fas fa-truck"></i> Track
                                    </a>
                                <?php endif; ?>
                                <?php if($order['order_status'] == 'pending'): ?>
                                    <a href="cancel_order.php?id=<?php echo $order['order_id']; ?>" 
                                       class="btn-action btn-cancel"
                                       onclick="return confirm('Are you sure you want to cancel this order?')">
                                        <i class="fas fa-times"></i> Cancel
                                    </a>
                                <?php endif; ?>
                                <?php if($order['order_status'] == 'delivered'): ?>
                                    <a href="review.php?order=<?php echo $order['order_id']; ?>" class="btn-action btn-view">
                                        <i class="fas fa-star"></i> Review
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="no-orders">
                <i class="fas fa-shopping-bag"></i>
                <h3>No orders found</h3>
                <p><?php echo $status_filter != 'all' ? "You don't have any " . $status_filter . " orders." : "You haven't placed any orders yet."; ?></p>
                <a href="index.php" class="btn-shop">Start Shopping</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>