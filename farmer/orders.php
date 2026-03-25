<?php
session_start();
include_once "../database/db.php";

// Check if farmer is logged in
if(!isset($_SESSION['farmer_id'])) {
    header("Location: login.php");
    exit;
}

$farmer_id = $_SESSION['farmer_id'];

// Handle status update
if(isset($_POST['update_status'])) {
    $order_id = (int)$_POST['order_id'];
    $new_status = mysqli_real_escape_string($conn, $_POST['order_status']);
    
    // Verify order belongs to this farmer
    $check = mysqli_query($conn, "SELECT order_id FROM farmer_orders WHERE order_id = $order_id AND farmer_id = $farmer_id");
    
    if(mysqli_num_rows($check) > 0) {
        mysqli_query($conn, "UPDATE farmer_orders SET order_status = '$new_status' WHERE order_id = $order_id");
        
        // If status is delivered, update payment status
        if($new_status == 'delivered') {
            mysqli_query($conn, "UPDATE farmer_orders SET payment_status = 'paid' WHERE order_id = $order_id AND payment_status = 'pending'");
        }
        
        $_SESSION['success'] = "Order status updated successfully";
    }
    header("Location: orders.php");
    exit;
}

// Get filter parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

// Build query with proper farmer filtering
$query = "SELECT o.*, 
          (SELECT COUNT(*) FROM farmer_order_items WHERE order_id = o.order_id) as item_count
          FROM farmer_orders o 
          WHERE o.farmer_id = $farmer_id";

if(!empty($status_filter)) {
    $query .= " AND o.order_status = '$status_filter'";
}

if(!empty($date_from)) {
    $query .= " AND DATE(o.created_at) >= '$date_from'";
}

if(!empty($date_to)) {
    $query .= " AND DATE(o.created_at) <= '$date_to'";
}

$query .= " ORDER BY o.created_at DESC";

$orders = mysqli_query($conn, $query);

if(!$orders) {
    die("Query failed: " . mysqli_error($conn));
}

// Get statistics with proper farmer filtering
$stats_query = "SELECT 
                COUNT(*) as total_orders,
                SUM(CASE WHEN order_status = 'pending' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN order_status = 'confirmed' THEN 1 ELSE 0 END) as confirmed,
                SUM(CASE WHEN order_status = 'processing' THEN 1 ELSE 0 END) as processing,
                SUM(CASE WHEN order_status = 'ready_for_delivery' THEN 1 ELSE 0 END) as ready,
                SUM(CASE WHEN order_status = 'out_for_delivery' THEN 1 ELSE 0 END) as out_for_delivery,
                SUM(CASE WHEN order_status = 'delivered' THEN 1 ELSE 0 END) as delivered,
                SUM(CASE WHEN order_status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
                SUM(total_amount) as total_revenue
                FROM farmer_orders 
                WHERE farmer_id = $farmer_id";
$stats_result = mysqli_query($conn, $stats_query);
$stats = $stats_result ? mysqli_fetch_assoc($stats_result) : [];

// Default values if no stats
$stats['total_orders'] = $stats['total_orders'] ?? 0;
$stats['pending'] = $stats['pending'] ?? 0;
$stats['confirmed'] = $stats['confirmed'] ?? 0;
$stats['processing'] = $stats['processing'] ?? 0;
$stats['ready'] = $stats['ready'] ?? 0;
$stats['out_for_delivery'] = $stats['out_for_delivery'] ?? 0;
$stats['delivered'] = $stats['delivered'] ?? 0;
$stats['cancelled'] = $stats['cancelled'] ?? 0;
$stats['total_revenue'] = $stats['total_revenue'] ?? 0;

$success = isset($_SESSION['success']) ? $_SESSION['success'] : '';
unset($_SESSION['success']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Orders - Farmer Dashboard</title>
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
            --info: #2196f3;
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

        /* Alert */
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            background: #e8f5e9;
            color: var(--success);
            border-left: 4px solid var(--success);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: var(--shadow);
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-card h3 {
            font-size: 28px;
            color: var(--primary);
            margin-bottom: 5px;
        }

        .stat-card p {
            color: var(--text-light);
            font-size: 14px;
        }

        .stat-card small {
            color: var(--text-light);
            font-size: 12px;
        }

        .stat-card.pending { border-left: 4px solid var(--warning); }
        .stat-card.confirmed { border-left: 4px solid var(--info); }
        .stat-card.delivered { border-left: 4px solid var(--success); }
        .stat-card.cancelled { border-left: 4px solid var(--danger); }

        /* Filters */
        .filters {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: var(--shadow);
        }

        .filter-form {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: flex-end;
        }

        .filter-group {
            flex: 1;
            min-width: 150px;
        }

        .filter-group label {
            display: block;
            margin-bottom: 5px;
            font-size: 13px;
            color: var(--text-light);
        }

        .filter-group input,
        .filter-group select {
            width: 100%;
            padding: 8px 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            outline: none;
        }

        .filter-group input:focus,
        .filter-group select:focus {
            border-color: var(--primary);
        }

        .filter-actions {
            display: flex;
            gap: 10px;
        }

        .btn-filter {
            padding: 8px 20px;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
        }

        .btn-filter:hover {
            background: var(--primary-dark);
        }

        .btn-clear {
            padding: 8px 20px;
            background: #f5f5f5;
            color: var(--text-dark);
            border: none;
            border-radius: 8px;
            text-decoration: none;
            display: inline-block;
        }

        /* Orders Table */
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

        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }

        .status-pending {
            background: #fff3e0;
            color: var(--warning);
        }

        .status-confirmed {
            background: #e3f2fd;
            color: #1976d2;
        }

        .status-processing {
            background: #f3e5f5;
            color: #7b1fa2;
        }

        .status-ready_for_delivery {
            background: #e0f2f1;
            color: #00796b;
        }

        .status-out_for_delivery {
            background: #e1f5fe;
            color: #0288d1;
        }

        .status-delivered {
            background: #e8f5e9;
            color: var(--success);
        }

        .status-cancelled {
            background: #ffebee;
            color: var(--danger);
        }

        .payment-badge {
            padding: 4px 8px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }

        .payment-paid {
            background: #e8f5e9;
            color: var(--success);
        }

        .payment-pending {
            background: #fff3e0;
            color: var(--warning);
        }

        .payment-failed {
            background: #ffebee;
            color: var(--danger);
        }

        .action-buttons {
            display: flex;
            gap: 8px;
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
        }

        .btn-icon.view {
            background: var(--primary-light);
            color: var(--primary);
        }

        .btn-icon.view:hover {
            background: var(--primary);
            color: white;
        }

        .btn-icon.invoice {
            background: #fff3e0;
            color: var(--accent);
        }

        .btn-icon.invoice:hover {
            background: var(--accent);
            color: white;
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
            min-width: 120px;
            cursor: pointer;
        }

        .status-select:hover {
            border-color: var(--primary);
        }

        .text-center {
            text-align: center;
        }

        @media (max-width: 1200px) {
            .stats-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .filter-form {
                flex-direction: column;
            }
            
            .filter-group {
                width: 100%;
            }
            
            .filter-actions {
                width: 100%;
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
            <h1><i class="fas fa-shopping-cart"></i> Manage Orders</h1>
        </div>

        <?php if($success): ?>
            <div class="alert">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card pending">
                <h3><?php echo $stats['pending'] ?: 0; ?></h3>
                <p>Pending</p>
            </div>
            <div class="stat-card confirmed">
                <h3><?php echo $stats['confirmed'] ?: 0; ?></h3>
                <p>Confirmed</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $stats['processing'] ?: 0; ?></h3>
                <p>Processing</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $stats['ready'] ?: 0; ?></h3>
                <p>Ready</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $stats['out_for_delivery'] ?: 0; ?></h3>
                <p>Out for Delivery</p>
            </div>
            <div class="stat-card delivered">
                <h3><?php echo $stats['delivered'] ?: 0; ?></h3>
                <p>Delivered</p>
            </div>
            <div class="stat-card cancelled">
                <h3><?php echo $stats['cancelled'] ?: 0; ?></h3>
                <p>Cancelled</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $stats['total_orders'] ?: 0; ?></h3>
                <p>Total Orders</p>
            </div>
            <div class="stat-card">
                <h3>₹<?php echo number_format($stats['total_revenue'] ?: 0, 2); ?></h3>
                <p>Total Revenue</p>
                <small>from all orders</small>
            </div>
        </div>

        <!-- Filters -->
        <div class="filters">
            <form class="filter-form" method="GET">
                <div class="filter-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="">All Orders</option>
                        <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="confirmed" <?php echo $status_filter == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                        <option value="processing" <?php echo $status_filter == 'processing' ? 'selected' : ''; ?>>Processing</option>
                        <option value="ready_for_delivery" <?php echo $status_filter == 'ready_for_delivery' ? 'selected' : ''; ?>>Ready for Delivery</option>
                        <option value="out_for_delivery" <?php echo $status_filter == 'out_for_delivery' ? 'selected' : ''; ?>>Out for Delivery</option>
                        <option value="delivered" <?php echo $status_filter == 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                        <option value="cancelled" <?php echo $status_filter == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label>From Date</label>
                    <input type="date" name="date_from" value="<?php echo $date_from; ?>">
                </div>
                <div class="filter-group">
                    <label>To Date</label>
                    <input type="date" name="date_to" value="<?php echo $date_to; ?>">
                </div>
                <div class="filter-actions">
                    <button type="submit" class="btn-filter">Apply Filters</button>
                    <a href="orders.php" class="btn-clear">Clear</a>
                </div>
            </form>
        </div>

        <!-- Orders Table -->
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Order #</th>
                        <th>Customer</th>
                        <th>Date</th>
                        <th class="text-center">Items</th>
                        <th>Amount</th>
                        <th>Payment</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(mysqli_num_rows($orders) > 0): ?>
                        <?php while($order = mysqli_fetch_assoc($orders)): ?>
                            <tr>
                                <td>
                                    <strong>#<?php echo $order['order_id']; ?></strong>
                                    <br>
                                    <small><?php echo $order['order_number']; ?></small>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($order['customer_name']); ?>
                                    <br>
                                    <small><?php echo $order['customer_phone']; ?></small>
                                </td>
                                <td><?php echo date('d-m-Y H:i', strtotime($order['created_at'])); ?></td>
                                <td class="text-center"><?php echo $order['item_count']; ?></td>
                                <td>
                                    <strong>₹<?php echo number_format($order['total_amount'], 2); ?></strong>
                                </td>
                                <td>
                                    <span class="payment-badge payment-<?php echo $order['payment_status']; ?>">
                                        <?php echo ucfirst($order['payment_status']); ?>
                                    </span>
                                    <br>
                                    <small><?php echo $order['payment_method']; ?></small>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo $order['order_status']; ?>">
                                        <?php echo ucwords(str_replace('_', ' ', $order['order_status'])); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <form method="POST" class="status-form">
                                            <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                                            <select name="order_status" class="status-select" onchange="this.form.submit()">
                                                <option value="pending" <?php echo $order['order_status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                <option value="confirmed" <?php echo $order['order_status'] == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                                <option value="processing" <?php echo $order['order_status'] == 'processing' ? 'selected' : ''; ?>>Processing</option>
                                                <option value="ready_for_delivery" <?php echo $order['order_status'] == 'ready_for_delivery' ? 'selected' : ''; ?>>Ready</option>
                                                <option value="out_for_delivery" <?php echo $order['order_status'] == 'out_for_delivery' ? 'selected' : ''; ?>>Out for Delivery</option>
                                                <option value="delivered" <?php echo $order['order_status'] == 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                                                <option value="cancelled" <?php echo $order['order_status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                            </select>
                                            <input type="hidden" name="update_status" value="1">
                                        </form>
                                        
                                        <a href="order-details.php?id=<?php echo $order['order_id']; ?>" class="btn-icon view" title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="invoice.php?id=<?php echo $order['order_id']; ?>" class="btn-icon invoice" title="Invoice" target="_blank">
                                            <i class="fas fa-file-invoice"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 40px;">
                                <i class="fas fa-shopping-cart" style="font-size: 48px; color: #ccc; margin-bottom: 15px;"></i>
                                <p>No orders found</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>