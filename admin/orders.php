<?php
session_start();
include_once "../database/db.php";

// Set page title for header
$page_title = "Order Management";

// Security check
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    if (!isset($_SESSION['admin_id'])) {
        header("Location: admin_login.php");
        exit;
    }
}

/* ===============================
   UPDATE ORDER STATUS
================================*/
if(isset($_POST['update_status'])){
    $order_id = intval($_POST['order_id']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    if(mysqli_query($conn, "UPDATE orders SET order_status = '$status' WHERE order_id = $order_id")) {
        $success = "Order status updated!";
    } else {
        $error = "Failed: " . mysqli_error($conn);
    }
}

/* ===============================
   UPDATE PAYMENT STATUS
================================*/
if(isset($_POST['update_payment'])){
    $order_id = intval($_POST['order_id']);
    $payment_status = mysqli_real_escape_string($conn, $_POST['payment_status']);
    if(mysqli_query($conn, "UPDATE orders SET payment_status = '$payment_status' WHERE order_id = $order_id")) {
        $success = "Payment status updated!";
    } else {
        $error = "Failed: " . mysqli_error($conn);
    }
}

/* ===============================
   DELETE ORDER
================================*/
if(isset($_GET['delete'])){
    $id = intval($_GET['delete']);
    mysqli_query($conn, "DELETE FROM order_items WHERE order_id = $id");
    if(mysqli_query($conn, "DELETE FROM orders WHERE order_id = $id")) {
        $success = "Order deleted!";
    } else {
        $error = "Failed: " . mysqli_error($conn);
    }
}

/* ===============================
   FILTER PARAMETERS
================================*/
$where = ["1=1"];

$filter_status = (isset($_GET['status']) && $_GET['status'] != 'all' && $_GET['status'] != '')
                 ? mysqli_real_escape_string($conn, $_GET['status']) : '';
if($filter_status) $where[] = "o.order_status = '$filter_status'";

$search = (isset($_GET['search']) && $_GET['search'] != '')
          ? mysqli_real_escape_string($conn, $_GET['search']) : '';
if($search) {
    $where[] = "(o.order_number LIKE '%$search%' OR u.full_name LIKE '%$search%' 
                 OR u.email LIKE '%$search%' OR u.phone LIKE '%$search%')";
}

$where_sql = implode(" AND ", $where);

// Get orders
$orders = mysqli_query($conn, "
    SELECT o.order_id, o.order_number,
           o.total_amount, o.shipping_amount, o.tax_amount, o.grand_total,
           o.payment_method, o.payment_status,
           o.order_status as status, o.order_notes,
           o.created_at as order_date,
           u.full_name as customer_name, u.email, u.phone,
           COALESCE(CONCAT(
               a.address_line1,
               IF(a.address_line2 IS NOT NULL AND a.address_line2!='', CONCAT(', ',a.address_line2),''),
               IF(a.landmark IS NOT NULL AND a.landmark!='', CONCAT(', Near ',a.landmark),''),
               ', ',a.city,', ',a.state,' - ',a.pincode
           ),'No address provided') as full_address
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.user_id
    LEFT JOIN user_addresses a ON o.address_id = a.address_id
    WHERE $where_sql
    ORDER BY o.created_at DESC
");

if(!$orders) {
    die("Database error: " . mysqli_error($conn));
}

// Get order stats
$orderStats = ['total' => 0, 'pending' => 0, 'processing' => 0, 'delivered' => 0, 'cancelled' => 0];

$stats_query = mysqli_query($conn, "
    SELECT COUNT(*) as total_orders,
        SUM(CASE WHEN order_status='pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN order_status='processing' THEN 1 ELSE 0 END) as processing,
        SUM(CASE WHEN order_status='delivered' THEN 1 ELSE 0 END) as delivered,
        SUM(CASE WHEN order_status='cancelled' THEN 1 ELSE 0 END) as cancelled
    FROM orders
");

if($stats_query) {
    $stats = mysqli_fetch_assoc($stats_query);
    $orderStats['total'] = $stats['total_orders'] ?: 0;
    $orderStats['pending'] = $stats['pending'] ?: 0;
    $orderStats['processing'] = $stats['processing'] ?: 0;
    $orderStats['delivered'] = $stats['delivered'] ?: 0;
    $orderStats['cancelled'] = $stats['cancelled'] ?: 0;
}

// Include header
include 'components/header.php';

// Include sidebar
include 'components/sidebar.php';
?>

<main class="main-content">
    <div class="top-header">
        <div class="header-title">
            <h1>
                <i class='bx bx-shopping-bag'></i>
                Order Management
            </h1>
            <p>Manage and track all customer orders</p>
        </div>
        
        <div class="header-actions">
            <div class="user-profile">
                <i class='bx bx-user-circle'></i>
                <span>Administrator</span>
            </div>
        </div>
    </div>

    <?php if(isset($success)): ?>
    <div class="alert alert-success">
        <i class='bx bx-check-circle'></i> 
        <?php echo $success; ?>
    </div>
    <?php endif; ?>
    
    <?php if(isset($error)): ?>
    <div class="alert alert-error">
        <i class='bx bx-error-circle'></i> 
        <?php echo $error; ?>
    </div>
    <?php endif; ?>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">
                <i class='bx bx-shopping-bag'></i>
            </div>
            <div class="stat-info">
                <h3>Total Orders</h3>
                <div class="stat-number"><?php echo $orderStats['total']; ?></div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class='bx bx-time'></i>
            </div>
            <div class="stat-info">
                <h3>Pending</h3>
                <div class="stat-number pending"><?php echo $orderStats['pending']; ?></div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class='bx bx-loader-circle'></i>
            </div>
            <div class="stat-info">
                <h3>Processing</h3>
                <div class="stat-number processing"><?php echo $orderStats['processing']; ?></div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class='bx bx-check-circle'></i>
            </div>
            <div class="stat-info">
                <h3>Delivered</h3>
                <div class="stat-number delivered"><?php echo $orderStats['delivered']; ?></div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class='bx bx-x-circle'></i>
            </div>
            <div class="stat-info">
                <h3>Cancelled</h3>
                <div class="stat-number cancelled"><?php echo $orderStats['cancelled']; ?></div>
            </div>
        </div>
    </div>

    <div class="filter-box">
        <h3><i class='bx bx-filter'></i> Filter Orders</h3>
        <form method="GET" class="filter-row">
            <div class="filter-group">
                <label>Order Status</label>
                <select name="status">
                    <option value="all">All Orders</option>
                    <option value="pending" <?php echo (isset($_GET['status']) && $_GET['status'] == 'pending') ? 'selected' : ''; ?>>Pending</option>
                    <option value="processing" <?php echo (isset($_GET['status']) && $_GET['status'] == 'processing') ? 'selected' : ''; ?>>Processing</option>
                    <option value="shipped" <?php echo (isset($_GET['status']) && $_GET['status'] == 'shipped') ? 'selected' : ''; ?>>Shipped</option>
                    <option value="delivered" <?php echo (isset($_GET['status']) && $_GET['status'] == 'delivered') ? 'selected' : ''; ?>>Delivered</option>
                    <option value="cancelled" <?php echo (isset($_GET['status']) && $_GET['status'] == 'cancelled') ? 'selected' : ''; ?>>Cancelled</option>
                </select>
            </div>
            <div class="filter-group">
                <label>Search</label>
                <input type="text" name="search" placeholder="Order #, Name, Email, Phone..." 
                       value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
            </div>
            <div class="filter-group">
                <label>&nbsp;</label>
                <button type="submit" class="btn-filter">
                    <i class='bx bx-search'></i> Apply Filter
                </button>
            </div>
            <div class="filter-group">
                <label>&nbsp;</label>
                <a href="orders.php" class="btn-reset">
                    <i class='bx bx-refresh'></i> Reset
                </a>
            </div>
        </form>
    </div>
    
    <div class="table-container">
        <div class="table-header">
            <h2><i class='bx bx-list-ul'></i> Orders List</h2>
            <span class="order-count">
                <i class='bx bx-database'></i> Total: <?php echo mysqli_num_rows($orders); ?> orders
            </span>
        </div>
        
        <div class="table-responsive">
            <table class="order-table">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Date</th>
                        <th>Customer</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Payment</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(isset($orders) && mysqli_num_rows($orders) > 0): ?>
                        <?php while($order = mysqli_fetch_assoc($orders)): 
                            $sl = strtolower($order['status']);
                            $pl = strtolower($order['payment_status']);
                            $statusClass = $sl == 'pending' ? 'status-pending' : 
                                          ($sl == 'processing' ? 'status-processing' : 
                                          ($sl == 'shipped' ? 'status-shipped' : 
                                          ($sl == 'delivered' ? 'status-delivered' : 'status-cancelled')));
                            $paymentClass = $pl == 'completed' ? 'payment-completed' : 
                                           ($pl == 'pending' ? 'payment-pending' : 'payment-failed');
                        ?>
                            <tr>
                                <td data-label="Order ID">
                                    <strong>#<?php echo $order['order_id']; ?></strong>
                                    <?php if($order['order_number']): ?>
                                        <br><small class="order-number"><?php echo htmlspecialchars($order['order_number']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Date"><?php echo date('d M Y', strtotime($order['order_date'])); ?></td>
                                <td data-label="Customer">
                                    <strong><?php echo htmlspecialchars($order['customer_name'] ?? 'Guest User'); ?></strong>
                                    <?php if($order['email']): ?>
                                        <br><small class="customer-email"><?php echo htmlspecialchars($order['email']); ?></small>
                                    <?php endif; ?>
                                    <?php if($order['phone']): ?>
                                        <br><small class="customer-phone">📞 <?php echo htmlspecialchars($order['phone']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Amount" class="price-cell">
                                    <strong>₹<?php echo number_format($order['grand_total'], 2); ?></strong>
                                </td>
                                <td data-label="Status">
                                    <span class="status-badge <?php echo $statusClass; ?>">
                                        <?php echo ucfirst($order['status']); ?>
                                    </span>
                                </td>
                                <td data-label="Payment">
                                    <span class="payment-badge <?php echo $paymentClass; ?>">
                                        <?php echo ucfirst($order['payment_status']); ?>
                                    </span>
                                    <?php if($order['payment_method']): ?>
                                        <br><small><?php echo strtoupper($order['payment_method']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Actions">
                                    <div class="action-buttons">
                                        <a href="order_details.php?id=<?php echo $order['order_id']; ?>" class="action-btn btn-view">
                                            <i class="fas fa-eye"></i> View Details
                                        </a>
                                        <?php if($order['status'] != 'delivered' && $order['status'] != 'cancelled'): ?>
                                            <button onclick="showUpdateStatusModal(<?php echo $order['order_id']; ?>, '<?php echo $order['status']; ?>')" 
                                                    class="action-btn btn-status">
                                                <i class="fas fa-edit"></i> Update Status
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="no-data">
                                <i class='bx bx-shopping-bag'></i>
                                <h3>No orders found</h3>
                                <p>Try adjusting your filters or check back later.</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<!-- Update Status Modal -->
<div id="statusModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class='bx bx-edit'></i> Update Order Status</h3>
            <span class="close" onclick="closeModal()">&times;</span>
        </div>
        <form method="POST" action="">
            <input type="hidden" name="order_id" id="modal_order_id">
            <div class="form-group">
                <label>Order Status</label>
                <select name="status" id="modal_status" class="form-control" required>
                    <option value="pending">Pending</option>
                    <option value="processing">Processing</option>
                    <option value="shipped">Shipped</option>
                    <option value="delivered">Delivered</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </div>
            <div class="modal-footer">
                <button type="submit" name="update_status" class="btn-save">
                    <i class='bx bx-save'></i> Update Status
                </button>
                <button type="button" class="btn-cancel" onclick="closeModal()">
                    <i class='bx bx-x'></i> Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<style>
    /* Order Management specific styles */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }

    .stat-card {
        background: white;
        border-radius: 12px;
        padding: 24px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        display: flex;
        align-items: center;
        gap: 20px;
        transition: all 0.3s ease;
        border: 1px solid #e2e8f0;
        position: relative;
    }

    .stat-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 4px;
        height: 100%;
        background: #2e7d32;
        border-radius: 12px 0 0 12px;
    }

    .stat-card:nth-child(1)::before { background: #2e7d32; }
    .stat-card:nth-child(2)::before { background: #ff9800; }
    .stat-card:nth-child(3)::before { background: #2196f3; }
    .stat-card:nth-child(4)::before { background: #4caf50; }
    .stat-card:nth-child(5)::before { background: #f44336; }

    .stat-icon {
        width: 60px;
        height: 60px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
    }

    .stat-card:nth-child(1) .stat-icon { background: #e8f5e9; color: #2e7d32; }
    .stat-card:nth-child(2) .stat-icon { background: #fff3e0; color: #ff9800; }
    .stat-card:nth-child(3) .stat-icon { background: #e3f2fd; color: #2196f3; }
    .stat-card:nth-child(4) .stat-icon { background: #e8f5e9; color: #4caf50; }
    .stat-card:nth-child(5) .stat-icon { background: #ffebee; color: #f44336; }

    .stat-info h3 {
        font-size: 13px;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 5px;
    }

    .stat-info .stat-number {
        font-size: 28px;
        font-weight: 700;
        color: #1e293b;
    }

    .stat-info .stat-number.pending { color: #ff9800; }
    .stat-info .stat-number.processing { color: #2196f3; }
    .stat-info .stat-number.delivered { color: #4caf50; }
    .stat-info .stat-number.cancelled { color: #f44336; }

    .alert {
        padding: 15px 20px;
        border-radius: 12px;
        margin-bottom: 25px;
        display: flex;
        align-items: center;
        gap: 12px;
        font-size: 15px;
        animation: slideDown 0.3s ease;
    }

    @keyframes slideDown {
        from { opacity: 0; transform: translateY(-20px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .alert-success { background: #e8f5e9; color: #2e7d32; border-left: 4px solid #2e7d32; }
    .alert-error { background: #ffebee; color: #c62828; border-left: 4px solid #f44336; }

    .filter-box {
        background: white;
        border-radius: 12px;
        padding: 25px;
        margin-bottom: 30px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        border: 1px solid #e2e8f0;
    }

    .filter-box h3 {
        font-size: 16px;
        color: #1e293b;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .filter-box h3 i { color: #2e7d32; }

    .filter-row {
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
        font-size: 12px;
        color: #64748b;
        margin-bottom: 6px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .filter-group input, 
    .filter-group select {
        width: 100%;
        padding: 10px 12px;
        border: 2px solid #e2e8f0;
        border-radius: 8px;
        font-size: 14px;
        outline: none;
        transition: all 0.3s;
        background: #f8fafc;
    }

    .filter-group input:focus, 
    .filter-group select:focus {
        border-color: #2e7d32;
        background: white;
        box-shadow: 0 0 0 3px rgba(46,125,50,0.1);
    }

    .btn-filter {
        padding: 10px 24px;
        background: #2e7d32;
        color: white;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.3s;
    }

    .btn-filter:hover {
        background: #1b5e20;
        transform: translateY(-2px);
    }

    .btn-reset {
        padding: 10px 24px;
        background: #f8fafc;
        color: #64748b;
        border: 2px solid #e2e8f0;
        border-radius: 8px;
        text-decoration: none;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.3s;
    }

    .btn-reset:hover {
        background: #ffebee;
        border-color: #f44336;
        color: #c62828;
    }

    .table-container {
        background: white;
        border-radius: 12px;
        padding: 25px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        border: 1px solid #e2e8f0;
        overflow-x: auto;
    }

    .table-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
        padding-bottom: 15px;
        border-bottom: 2px solid #e2e8f0;
    }

    .table-header h2 {
        font-size: 18px;
        color: #1e293b;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .table-header h2 i {
        color: #2e7d32;
    }

    .order-count {
        background: #2e7d32;
        color: white;
        padding: 6px 14px;
        border-radius: 20px;
        font-size: 13px;
        font-weight: 600;
    }

    .order-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 14px;
    }

    .order-table th {
        background: #f8fafc;
        padding: 14px;
        text-align: left;
        font-weight: 600;
        color: #64748b;
        font-size: 12px;
        text-transform: uppercase;
        border-bottom: 2px solid #e2e8f0;
    }

    .order-table td {
        padding: 16px 14px;
        border-bottom: 1px solid #e2e8f0;
        vertical-align: middle;
    }

    .order-table tbody tr:hover {
        background: #f8fafc;
    }

    .order-number, .customer-email, .customer-phone {
        font-size: 11px;
        color: #64748b;
    }

    .price-cell strong {
        color: #2e7d32;
        font-size: 16px;
    }

    .status-badge {
        display: inline-block;
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
    }

    .status-pending { background: #fff3e0; color: #f57c00; }
    .status-processing { background: #e3f2fd; color: #1976d2; }
    .status-shipped { background: #ede7f6; color: #673ab7; }
    .status-delivered { background: #e8f5e9; color: #2e7d32; }
    .status-cancelled { background: #ffebee; color: #c62828; }

    .payment-badge {
        display: inline-block;
        padding: 4px 10px;
        border-radius: 12px;
        font-size: 11px;
        font-weight: 600;
    }

    .payment-completed { background: #e8f5e9; color: #2e7d32; }
    .payment-pending { background: #fff3e0; color: #f57c00; }
    .payment-failed { background: #ffebee; color: #c62828; }

    .action-buttons {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .action-btn {
        padding: 8px 12px;
        border: none;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        text-align: center;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        transition: all 0.3s;
    }

    .btn-view {
        background: #2196f3;
        color: white;
    }

    .btn-status {
        background: #ff9800;
        color: white;
    }

    .action-btn:hover {
        opacity: 0.85;
        transform: translateY(-2px);
    }

    .no-data {
        text-align: center;
        padding: 60px !important;
    }

    .no-data i {
        font-size: 60px;
        color: #cbd5e1;
        margin-bottom: 15px;
        display: block;
    }

    .no-data h3 {
        color: #64748b;
        margin-bottom: 10px;
    }

    .no-data p {
        color: #94a3b8;
        font-size: 14px;
    }

    /* Modal Styles */
    .modal {
        display: none;
        position: fixed;
        z-index: 2000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0,0,0,0.5);
        animation: fadeIn 0.3s;
    }

    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }

    .modal-content {
        background-color: white;
        margin: 10% auto;
        padding: 0;
        border-radius: 12px;
        width: 90%;
        max-width: 500px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.2);
        animation: slideUp 0.3s;
    }

    @keyframes slideUp {
        from { transform: translateY(50px); opacity: 0; }
        to { transform: translateY(0); opacity: 1; }
    }

    .modal-header {
        padding: 20px 25px;
        border-bottom: 2px solid #e2e8f0;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .modal-header h3 {
        color: #1e293b;
        font-size: 18px;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .modal-header h3 i {
        color: #2e7d32;
    }

    .close {
        font-size: 28px;
        font-weight: bold;
        cursor: pointer;
        color: #64748b;
        transition: color 0.3s;
    }

    .close:hover {
        color: #f44336;
    }

    .form-group {
        padding: 25px;
    }

    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        color: #1e293b;
        font-size: 14px;
    }

    .form-control {
        width: 100%;
        padding: 10px 12px;
        border: 2px solid #e2e8f0;
        border-radius: 8px;
        font-size: 14px;
        transition: all 0.3s;
    }

    .form-control:focus {
        border-color: #2e7d32;
        outline: none;
        box-shadow: 0 0 0 3px rgba(46,125,50,0.1);
    }

    .modal-footer {
        padding: 20px 25px;
        border-top: 1px solid #e2e8f0;
        display: flex;
        gap: 12px;
        justify-content: flex-end;
    }

    .btn-save {
        background: #2e7d32;
        color: white;
        padding: 10px 24px;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.3s;
    }

    .btn-save:hover {
        background: #1b5e20;
        transform: translateY(-2px);
    }

    .btn-cancel {
        background: #f8fafc;
        color: #64748b;
        padding: 10px 24px;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        cursor: pointer;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.3s;
    }

    .btn-cancel:hover {
        background: #ffebee;
        border-color: #f44336;
        color: #c62828;
    }

    /* Responsive Design */
    @media (max-width: 768px) {
        .stats-grid {
            grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            gap: 12px;
        }
        
        .stat-card {
            padding: 16px;
        }
        
        .stat-icon {
            width: 45px;
            height: 45px;
            font-size: 20px;
        }
        
        .stat-info .stat-number {
            font-size: 22px;
        }
        
        .filter-row {
            flex-direction: column;
        }
        
        .filter-group {
            width: 100%;
        }
        
        .filter-group:last-child {
            display: flex;
            gap: 10px;
        }
        
        .btn-filter, .btn-reset {
            flex: 1;
            justify-content: center;
        }
        
        .order-table {
            font-size: 12px;
        }
        
        .order-table th, 
        .order-table td {
            padding: 10px 8px;
        }
        
        .order-table td:before {
            content: attr(data-label);
            font-weight: 600;
            margin-right: 10px;
            display: inline-block;
            color: #64748b;
        }
        
        .action-buttons {
            flex-direction: row;
        }
        
        .modal-content {
            margin: 20% auto;
            width: 95%;
        }
    }
</style>

<script>
    // Auto-hide alerts after 3 seconds
    setTimeout(() => {
        document.querySelectorAll('.alert').forEach(a => {
            a.style.transition = 'opacity 0.5s';
            a.style.opacity = '0';
            setTimeout(() => a.remove(), 500);
        });
    }, 3000);

    // Modal functions
    function showUpdateStatusModal(orderId, currentStatus) {
        const modal = document.getElementById('statusModal');
        const orderIdInput = document.getElementById('modal_order_id');
        const statusSelect = document.getElementById('modal_status');
        
        orderIdInput.value = orderId;
        statusSelect.value = currentStatus.toLowerCase();
        modal.style.display = 'block';
        
        // Prevent body scrolling
        document.body.style.overflow = 'hidden';
    }
    
    function closeModal() {
        const modal = document.getElementById('statusModal');
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
    }
    
    // Close modal when clicking outside
    window.onclick = function(event) {
        const modal = document.getElementById('statusModal');
        if (event.target == modal) {
            closeModal();
        }
    }
    
    // Close modal with Escape key
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            closeModal();
        }
    });
</script>

<?php
// Close body and html tags
?>
</body>
</html>