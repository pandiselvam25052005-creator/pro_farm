<?php
session_start();
include "../database/db.php";

// Set page title for header
$page_title = "Delivery Management";

// Security check
if(!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    if(!isset($_SESSION['admin_id'])){
        header("Location: admin_login.php");
        exit;
    }
}

// Function to generate verification code
function generateVerificationCode() {
    return strtoupper(substr(md5(uniqid(rand(), true)), 0, 8));
}

// Function to send notification
function sendNotification($conn, $worker_id, $title, $message, $type = 'task') {
    $worker_id = mysqli_real_escape_string($conn, $worker_id);
    $title = mysqli_real_escape_string($conn, $title);
    $message = mysqli_real_escape_string($conn, $message);
    
    $query = "INSERT INTO worker_notifications (worker_id, notification_type, title, message) 
              VALUES ('$worker_id', '$type', '$title', '$message')";
    
    return mysqli_query($conn, $query);
}

// First, let's check what columns exist in the orders table
$order_columns = [];
$columns_result = mysqli_query($conn, "SHOW COLUMNS FROM orders");
if($columns_result){
    while($col = mysqli_fetch_assoc($columns_result)){
        $order_columns[] = $col['Field'];
    }
}

// Get pending deliveries - without joining users table
if(in_array('customer_name', $order_columns) && in_array('customer_phone', $order_columns)){
    $pending_deliveries = mysqli_query($conn, "SELECT o.*, dv.verification_code, dv.status as verification_status
                                                FROM orders o 
                                                LEFT JOIN delivery_verification dv ON o.order_id = dv.order_id
                                                WHERE o.order_status IN ('processing', 'confirmed', 'shipped', 'pending')
                                                ORDER BY o.created_at DESC");
} else {
    // If customer_name/phone don't exist, use order data only
    $pending_deliveries = mysqli_query($conn, "SELECT o.*, dv.verification_code, dv.status as verification_status
                                                FROM orders o 
                                                LEFT JOIN delivery_verification dv ON o.order_id = dv.order_id
                                                WHERE o.order_status IN ('processing', 'confirmed', 'shipped', 'pending')
                                                ORDER BY o.created_at DESC");
}

// Get assigned deliveries - without joining users table
$assigned_deliveries = mysqli_query($conn, "SELECT wt.*, o.order_number, o.order_status, o.shipping_address,
                                             o.grand_total, o.created_at,
                                             w.name as worker_name, w.worker_code
                                             FROM worker_tasks wt 
                                             JOIN orders o ON wt.order_id = o.order_id
                                             JOIN workers w ON wt.worker_id = w.worker_id
                                             WHERE wt.task_type = 'delivery' AND wt.status != 'completed'
                                             ORDER BY 
                                                CASE 
                                                    WHEN wt.priority_level = 'high' THEN 1
                                                    WHEN wt.priority_level = 'medium' THEN 2
                                                    WHEN wt.priority_level = 'low' THEN 3
                                                    ELSE 4
                                                END, 
                                                wt.assigned_at DESC");

// Get available workers for delivery
$available_workers = mysqli_query($conn, "SELECT w.* FROM workers w 
                                          WHERE w.is_active = 1 AND w.designation = 'Delivery Driver'
                                          AND w.worker_id NOT IN (
                                              SELECT worker_id FROM worker_tasks 
                                              WHERE status IN ('assigned', 'accepted', 'in_progress')
                                          )");

// Assign delivery
if(isset($_POST['assign_delivery'])){
    $order_id = (int)$_POST['order_id'];
    $worker_id = (int)$_POST['worker_id'];
    $priority = mysqli_real_escape_string($conn, $_POST['priority']);
    
    // Generate verification code
    $verification_code = generateVerificationCode();
    
    // Create delivery verification record
    mysqli_query($conn, "INSERT INTO delivery_verification (order_id, verification_code, status) 
                         VALUES ($order_id, '$verification_code', 'pending')");
    
    // Create worker task - using priority_level instead of priority
    mysqli_query($conn, "INSERT INTO worker_tasks (worker_id, order_id, task_type, priority_level, status) 
                         VALUES ($worker_id, $order_id, 'delivery', '$priority', 'assigned')");
    
    // Update order status
    mysqli_query($conn, "UPDATE orders SET order_status = 'shipped' WHERE order_id = $order_id");
    
    // Send notification to worker
    sendNotification($conn, $worker_id, 'New Delivery Task', 
                     "You have been assigned a delivery for Order #$order_id. Verification code: $verification_code", 'task');
    
    header("Location: delivery_management.php?msg=assigned");
    exit;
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
                <i class="fas fa-truck"></i>
                Delivery Management
            </h1>
            <p>Assign and track order deliveries</p>
        </div>
        
        <div class="header-actions">
            <div class="user-profile">
                <i class='bx bx-user-circle'></i>
                <span>Administrator</span>
            </div>
        </div>
    </div>
    
    <?php if(isset($_GET['msg']) && $_GET['msg'] == 'assigned'): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> ✓ Delivery assigned successfully!
        </div>
        <script>setTimeout(() => document.querySelector('.alert')?.remove(), 3000);</script>
    <?php endif; ?>
    
    <!-- Assign Delivery Form -->
    <div class="form-card">
        <h2>
            <i class="fas fa-plus-circle"></i>
            Assign New Delivery
        </h2>
        <form method="POST">
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-shopping-cart"></i> Select Order *</label>
                    <select name="order_id" required>
                        <option value="">-- Choose Order --</option>
                        <?php 
                        if($pending_deliveries && mysqli_num_rows($pending_deliveries) > 0):
                            mysqli_data_seek($pending_deliveries, 0);
                            while($order = mysqli_fetch_assoc($pending_deliveries)): 
                                $display_name = "Order #" . $order['order_number'];
                                if(isset($order['user_id']) && $order['user_id']){
                                    $display_name .= " (User ID: " . $order['user_id'] . ")";
                                }
                        ?>
                            <option value="<?php echo $order['order_id']; ?>">
                                <?php echo $display_name; ?> 
                                (₹<?php echo number_format($order['grand_total'] ?? $order['total_amount'] ?? 0, 2); ?>)
                            </option>
                        <?php endwhile; endif; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-user"></i> Assign to Worker *</label>
                    <select name="worker_id" required>
                        <option value="">-- Choose Delivery Worker --</option>
                        <?php if($available_workers && mysqli_num_rows($available_workers) > 0): ?>
                            <?php while($worker = mysqli_fetch_assoc($available_workers)): ?>
                                <option value="<?php echo $worker['worker_id']; ?>">
                                    <?php echo $worker['worker_code']; ?> - <?php echo htmlspecialchars($worker['name']); ?>
                                </option>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <option value="" disabled>No delivery workers available</option>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-flag"></i> Priority Level *</label>
                    <select name="priority" required>
                        <option value="low">🟢 Low Priority</option>
                        <option value="medium" selected>🟡 Medium Priority</option>
                        <option value="high">🔴 High Priority</option>
                    </select>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" name="assign_delivery" class="btn-save" <?php echo ($available_workers && mysqli_num_rows($available_workers) == 0) ? 'disabled' : ''; ?>>
                    <i class="fas fa-truck"></i> Assign Delivery
                </button>
            </div>
        </form>
    </div>
    
    <!-- Assigned Deliveries -->
    <div class="table-card">
        <div class="table-header">
            <h2><i class="fas fa-truck-moving"></i> Active Deliveries</h2>
            <span class="table-count">
                <i class="fas fa-tasks"></i> Total: <?php echo $assigned_deliveries ? mysqli_num_rows($assigned_deliveries) : 0; ?>
            </span>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Order #</th>
                        <th>Delivery Address</th>
                        <th>Amount</th>
                        <th>Delivery Worker</th>
                        <th>Status</th>
                        <th>Priority</th>
                        <th>Assigned On</th>
                    </thead>
                    <tbody>
                        <?php if($assigned_deliveries && mysqli_num_rows($assigned_deliveries) > 0): ?>
                            <?php while($delivery = mysqli_fetch_assoc($assigned_deliveries)): 
                                $priority = $delivery['priority_level'] ?? $delivery['priority'] ?? 'medium';
                                $address = $delivery['shipping_address'] ?? 'No address provided';
                                $priority_class = $priority == 'high' ? 'priority-high' : ($priority == 'medium' ? 'priority-medium' : 'priority-low');
                            ?>
                                <tr>
                                    <td data-label="Order #" class="order-id">#<?php echo $delivery['order_number']; ?> </td>
                                    <td data-label="Address">
                                        <?php echo htmlspecialchars(substr($address, 0, 60)); ?>
                                        <?php if(strlen($address) > 60) echo '...'; ?>
                                    </td>
                                    <td data-label="Amount" class="amount-cell">₹<?php echo number_format($delivery['grand_total'] ?? 0, 2); ?> </td>
                                    <td data-label="Worker">
                                        <strong><?php echo htmlspecialchars($delivery['worker_name']); ?></strong>
                                        <br><small class="worker-code"><?php echo $delivery['worker_code']; ?></small>
                                    </td>
                                    <td data-label="Status">
                                        <span class="status-badge status-<?php echo $delivery['status']; ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', $delivery['status'])); ?>
                                        </span>
                                    </td>
                                    <td data-label="Priority">
                                        <span class="priority-badge <?php echo $priority_class; ?>">
                                            <?php echo ucfirst($priority); ?>
                                        </span>
                                    </td>
                                    <td data-label="Assigned On"><?php echo date('d M H:i', strtotime($delivery['assigned_at'])); ?> </td>
                                 </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="no-data">
                                    <i class="fas fa-check-circle"></i>
                                    <h3>No Active Deliveries</h3>
                                    <p>All deliveries are completed. Assign new deliveries from pending orders.</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Pending Orders -->
        <div class="table-card">
            <div class="table-header">
                <h2><i class="fas fa-hourglass-half"></i> Pending Orders</h2>
                <span class="table-count">
                    <i class="fas fa-clock"></i> Total: <?php echo $pending_deliveries ? mysqli_num_rows($pending_deliveries) : 0; ?>
                </span>
            </div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Order #</th>
                            <th>Customer Info</th>
                            <th>Amount</th>
                            <th>Order Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if($pending_deliveries && mysqli_num_rows($pending_deliveries) > 0):
                            mysqli_data_seek($pending_deliveries, 0);
                            while($order = mysqli_fetch_assoc($pending_deliveries)): 
                        ?>
                            <tr>
                                <td data-label="Order #" class="order-id">#<?php echo $order['order_number']; ?></td>
                                <td data-label="Customer">
                                    <?php 
                                    if(isset($order['customer_name']) && $order['customer_name']){
                                        echo "<strong>" . htmlspecialchars($order['customer_name']) . "</strong><br>";
                                        echo "<small>ID: " . $order['user_id'] . "</small>";
                                    } else {
                                        echo "User ID: " . ($order['user_id'] ?? 'N/A');
                                    }
                                    ?>
                                </td>
                                <td data-label="Amount" class="amount-cell">₹<?php echo number_format($order['grand_total'] ?? $order['total_amount'] ?? 0, 2); ?></td>
                                <td data-label="Order Date"><?php echo date('d M Y', strtotime($order['created_at'] ?? $order['order_date'] ?? 'now')); ?></td>
                                <td data-label="Status">
                                    <span class="status-badge status-<?php echo strtolower($order['order_status']); ?>">
                                        <?php echo ucfirst($order['order_status']); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endwhile; else: ?>
                            <tr>
                                <td colspan="5" class="no-data">
                                    <i class="fas fa-check-circle"></i>
                                    <h3>No Pending Orders</h3>
                                    <p>All orders have been processed or delivered.</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <style>
        /* Delivery Management specific styles */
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

        .form-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            border: 1px solid #e2e8f0;
        }

        .form-card h2 {
            margin-bottom: 20px;
            color: #1e293b;
            font-size: 20px;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #1e293b;
            font-size: 13px;
        }

        .form-group label i {
            color: #2e7d32;
            margin-right: 5px;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 10px 12px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
        }

        .form-group input:focus,
        .form-group select:focus {
            border-color: #2e7d32;
            outline: none;
            box-shadow: 0 0 0 3px rgba(46,125,50,0.1);
        }

        .form-actions {
            margin-top: 10px;
            display: flex;
            justify-content: flex-end;
        }

        .btn-save {
            background: #2e7d32;
            color: white;
            padding: 10px 28px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-save:hover:not(:disabled) {
            background: #1b5e20;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(46,125,50,0.2);
        }

        .btn-save:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .table-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            border: 1px solid #e2e8f0;
        }

        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e2e8f0;
            flex-wrap: wrap;
            gap: 15px;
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

        .table-count {
            background: #2e7d32;
            color: white;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
        }

        .table-responsive {
            overflow-x: auto;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table th {
            background: #f8fafc;
            padding: 14px;
            text-align: left;
            font-weight: 600;
            color: #64748b;
            font-size: 12px;
            text-transform: uppercase;
            border-bottom: 2px solid #e2e8f0;
        }

        .data-table td {
            padding: 14px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: middle;
        }

        .data-table tbody tr:hover {
            background: #f8fafc;
        }

        .order-id {
            font-weight: 700;
            color: #2e7d32;
        }

        .amount-cell {
            font-weight: 700;
            color: #10b981;
        }

        .worker-code {
            color: #64748b;
            font-size: 11px;
        }

        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }

        .status-pending { background: #fff3e0; color: #f57c00; }
        .status-processing { background: #e3f2fd; color: #1976d2; }
        .status-shipped { background: #ede7f6; color: #673ab7; }
        .status-delivered { background: #e8f5e9; color: #2e7d32; }
        .status-cancelled { background: #ffebee; color: #c62828; }
        .status-assigned { background: #e0e7ff; color: #3730a3; }
        .status-accepted { background: #fef3c7; color: #92400e; }
        .status-in_progress { background: #fed7aa; color: #9a3412; }
        .status-completed { background: #d1fae5; color: #065f46; }

        .priority-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }

        .priority-high {
            background: #fee2e2;
            color: #dc2626;
        }

        .priority-medium {
            background: #fef3c7;
            color: #f59e0b;
        }

        .priority-low {
            background: #d1fae5;
            color: #10b981;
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

        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            
            .form-actions {
                justify-content: stretch;
            }
            
            .btn-save {
                width: 100%;
                justify-content: center;
            }
            
            .table-header {
                flex-direction: column;
                text-align: center;
            }
            
            .data-table th,
            .data-table td {
                padding: 10px 8px;
                font-size: 12px;
            }
            
            .data-table td:before {
                content: attr(data-label);
                font-weight: 600;
                margin-right: 10px;
                display: inline-block;
                color: #64748b;
            }
        }
    </style>

    <script>
        // Auto-hide alerts after 3 seconds
        setTimeout(() => {
            const alert = document.querySelector('.alert');
            if(alert) {
                alert.style.transition = 'opacity 0.5s';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            }
        }, 3000);
    </script>

<?php
// Close body and html tags
?>
</body>
</html>