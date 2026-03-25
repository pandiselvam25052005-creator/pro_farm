<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

include "../database/db.php";

// Check worker login
if(!isset($_SESSION['worker_id'])){
    header("Location: worker_login.php");
    exit;
}

$worker_id = (int)$_SESSION['worker_id'];

// Function to check and add columns if needed
function ensureTableColumns($conn) {
    // Check if worker_tasks table exists
    $table_check = mysqli_query($conn, "SHOW TABLES LIKE 'worker_tasks'");
    if(mysqli_num_rows($table_check) == 0){
        mysqli_query($conn, "CREATE TABLE worker_tasks (
            id INT PRIMARY KEY AUTO_INCREMENT,
            worker_id INT NOT NULL,
            order_id INT NOT NULL,
            task_type VARCHAR(50) DEFAULT 'delivery',
            status VARCHAR(50) DEFAULT 'assigned',
            priority_level VARCHAR(20) DEFAULT 'medium',
            assigned_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            accepted_at DATETIME,
            started_at DATETIME,
            completed_at DATETIME,
            notes TEXT,
            INDEX(worker_id),
            INDEX(order_id),
            INDEX(status)
        )");
    } else {
        $columns = mysqli_query($conn, "SHOW COLUMNS FROM worker_tasks");
        $existing_columns = [];
        while($col = mysqli_fetch_assoc($columns)){
            $existing_columns[] = $col['Field'];
        }
        
        if(!in_array('started_at', $existing_columns)){
            mysqli_query($conn, "ALTER TABLE worker_tasks ADD COLUMN started_at DATETIME AFTER accepted_at");
        }
        if(!in_array('completed_at', $existing_columns)){
            mysqli_query($conn, "ALTER TABLE worker_tasks ADD COLUMN completed_at DATETIME AFTER started_at");
        }
        if(!in_array('priority_level', $existing_columns)){
            mysqli_query($conn, "ALTER TABLE worker_tasks ADD COLUMN priority_level VARCHAR(20) DEFAULT 'medium' AFTER status");
        }
        if(!in_array('accepted_at', $existing_columns)){
            mysqli_query($conn, "ALTER TABLE worker_tasks ADD COLUMN accepted_at DATETIME AFTER assigned_at");
        }
    }
    
    // Check worker_shifts table
    $shift_check = mysqli_query($conn, "SHOW TABLES LIKE 'worker_shifts'");
    if(mysqli_num_rows($shift_check) == 0){
        mysqli_query($conn, "CREATE TABLE worker_shifts (
            shift_id INT PRIMARY KEY AUTO_INCREMENT,
            worker_code VARCHAR(20) NOT NULL,
            work_day VARCHAR(20) NOT NULL,
            shift VARCHAR(50) NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX(worker_code)
        )");
    }
    
    // Check salary_payments table
    $salary_check = mysqli_query($conn, "SHOW TABLES LIKE 'salary_payments'");
    if(mysqli_num_rows($salary_check) == 0){
        mysqli_query($conn, "CREATE TABLE salary_payments (
            id INT PRIMARY KEY AUTO_INCREMENT,
            worker_id INT NOT NULL,
            amount DECIMAL(10,2) NOT NULL,
            month VARCHAR(20) NOT NULL,
            year INT NOT NULL,
            paid_date DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX(worker_id)
        )");
    }
}

// Ensure tables have correct structure
ensureTableColumns($conn);

// Get worker details
$worker_query = mysqli_query($conn, "SELECT * FROM workers WHERE worker_id = $worker_id");
if(!$worker_query || mysqli_num_rows($worker_query) == 0){
    session_destroy();
    header("Location: worker_login.php");
    exit;
}
$worker = mysqli_fetch_assoc($worker_query);

// Get worker shifts - TABLE FORMAT
$shift_query = mysqli_query($conn, "SELECT * FROM worker_shifts WHERE worker_code = '{$worker['worker_code']}' ORDER BY FIELD(work_day, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday')");
$shifts = [];
if($shift_query && mysqli_num_rows($shift_query) > 0){
    while($shift = mysqli_fetch_assoc($shift_query)){
        $shifts[] = $shift;
    }
}

// Get ALL salary payments (not just recent) for complete history
$all_payments = mysqli_query($conn, "SELECT * FROM salary_payments WHERE worker_id = $worker_id ORDER BY year DESC, 
                                      FIELD(month, 'January', 'February', 'March', 'April', 'May', 'June', 
                                            'July', 'August', 'September', 'October', 'November', 'December') DESC");

// Get salary summary
$salary_query = mysqli_query($conn, "SELECT SUM(amount) as total_salary, COUNT(*) as payment_count 
                                      FROM salary_payments WHERE worker_id = $worker_id");
$salary_data = mysqli_fetch_assoc($salary_query);
$total_salary = isset($salary_data['total_salary']) ? $salary_data['total_salary'] : 0;
$payment_count = isset($salary_data['payment_count']) ? $salary_data['payment_count'] : 0;

// Get current month salary
$current_month = date('F');
$current_year = date('Y');
$current_month_salary = mysqli_query($conn, "SELECT SUM(amount) as current_amount FROM salary_payments 
                                             WHERE worker_id = $worker_id AND month = '$current_month' AND year = $current_year");
$current_data = mysqli_fetch_assoc($current_month_salary);
$current_salary = isset($current_data['current_amount']) ? $current_data['current_amount'] : 0;

// Get yearly breakdown
$yearly_breakdown = mysqli_query($conn, "SELECT year, SUM(amount) as yearly_total, COUNT(*) as payment_count 
                                         FROM salary_payments WHERE worker_id = $worker_id 
                                         GROUP BY year ORDER BY year DESC");

// Handle POST actions directly
if(isset($_POST['action'])){
    $action = $_POST['action'];
    $task_id = isset($_POST['task_id']) ? (int)$_POST['task_id'] : 0;
    
    if($task_id > 0){
        if($action == 'accept'){
            $query = "UPDATE worker_tasks SET status = 'accepted', accepted_at = NOW() WHERE id = $task_id AND worker_id = $worker_id";
            if(mysqli_query($conn, $query)){
                $_SESSION['message'] = 'Task accepted successfully';
                $_SESSION['message_type'] = 'success';
            } else {
                $_SESSION['message'] = 'Error: ' . mysqli_error($conn);
                $_SESSION['message_type'] = 'error';
            }
        } elseif($action == 'start'){
            $query = "UPDATE worker_tasks SET status = 'in_progress', started_at = NOW() WHERE id = $task_id AND worker_id = $worker_id";
            if(mysqli_query($conn, $query)){
                $_SESSION['message'] = 'Delivery started successfully';
                $_SESSION['message_type'] = 'success';
            } else {
                $_SESSION['message'] = 'Error: ' . mysqli_error($conn);
                $_SESSION['message_type'] = 'error';
            }
        }
    }
    header("Location: worker_dashboard.php");
    exit;
}

// Handle verification
if(isset($_POST['verify_delivery'])){
    $order_id = (int)$_POST['order_id'];
    $entered_code = mysqli_real_escape_string($conn, $_POST['verification_code']);
    
    $verify_query = mysqli_query($conn, "SELECT * FROM delivery_verification WHERE order_id = $order_id");
    if($verify_query && mysqli_num_rows($verify_query) > 0){
        $verification = mysqli_fetch_assoc($verify_query);
        if($verification['verification_code'] === $entered_code){
            mysqli_query($conn, "UPDATE delivery_verification SET status = 'verified', verified_by = $worker_id, verified_at = NOW() WHERE order_id = $order_id");
            mysqli_query($conn, "UPDATE worker_tasks SET status = 'completed', completed_at = NOW() WHERE worker_id = $worker_id AND order_id = $order_id AND status = 'in_progress'");
            mysqli_query($conn, "UPDATE orders SET order_status = 'delivered' WHERE order_id = $order_id");
            $_SESSION['message'] = 'Delivery verified successfully!';
            $_SESSION['message_type'] = 'success';
        } else {
            $_SESSION['message'] = 'Invalid verification code!';
            $_SESSION['message_type'] = 'error';
        }
    } else {
        $_SESSION['message'] = 'No verification record found!';
        $_SESSION['message_type'] = 'error';
    }
    header("Location: worker_dashboard.php");
    exit;
}

// Function to get order details
function getOrderDetails($conn, $order_id) {
    $order_details = [
        'order_number' => 'N/A',
        'total_amount' => 0,
        'shipping_address' => 'No address provided'
    ];
    
    $order_query = mysqli_query($conn, "SELECT * FROM orders WHERE order_id = $order_id");
    if($order_query && mysqli_num_rows($order_query) > 0){
        $order = mysqli_fetch_assoc($order_query);
        $order_details['order_number'] = isset($order['order_number']) ? $order['order_number'] : 'N/A';
        $order_details['total_amount'] = isset($order['grand_total']) ? $order['grand_total'] : (isset($order['total_amount']) ? $order['total_amount'] : 0);
        $order_details['shipping_address'] = isset($order['shipping_address']) ? $order['shipping_address'] : 'No address provided';
    }
    
    return $order_details;
}

// Get tasks
$tasks_result = mysqli_query($conn, "SELECT * FROM worker_tasks WHERE worker_id = $worker_id AND status != 'completed' ORDER BY assigned_at DESC");
$tasks_query = ($tasks_result && mysqli_num_rows($tasks_result) > 0) ? $tasks_result : false;

// Get completed tasks
$completed_result = mysqli_query($conn, "SELECT * FROM worker_tasks WHERE worker_id = $worker_id AND status = 'completed' ORDER BY completed_at DESC LIMIT 10");
$completed_query = ($completed_result && mysqli_num_rows($completed_result) > 0) ? $completed_result : false;

// Get stats
$pending_tasks = 0;
$pending_result = mysqli_query($conn, "SELECT COUNT(*) as count FROM worker_tasks WHERE worker_id = $worker_id AND status = 'assigned'");
if($pending_result){
    $pending_data = mysqli_fetch_assoc($pending_result);
    $pending_tasks = $pending_data['count'];
}

$in_progress = 0;
$progress_result = mysqli_query($conn, "SELECT COUNT(*) as count FROM worker_tasks WHERE worker_id = $worker_id AND status = 'in_progress'");
if($progress_result){
    $progress_data = mysqli_fetch_assoc($progress_result);
    $in_progress = $progress_data['count'];
}

$completed_count = ($completed_query) ? mysqli_num_rows($completed_query) : 0;

// Get message from session
$message = isset($_SESSION['message']) ? $_SESSION['message'] : '';
$message_type = isset($_SESSION['message_type']) ? $_SESSION['message_type'] : '';
unset($_SESSION['message']);
unset($_SESSION['message_type']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Worker Dashboard - <?php echo htmlspecialchars($worker['name']); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: #f0f2f5;
        }
        
        .topbar {
            background: linear-gradient(135deg, #1e3a8a 0%, #1e40af 100%);
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .logo {
            font-size: 24px;
            font-weight: bold;
        }
        
        .topbar-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .worker-info {
            display: flex;
            align-items: center;
            gap: 10px;
            background: rgba(255,255,255,0.1);
            padding: 5px 15px;
            border-radius: 25px;
        }
        
        .logout-btn {
            background: #ef4444;
            color: white;
            padding: 8px 15px;
            border-radius: 5px;
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .logout-btn:hover {
            background: #dc2626;
        }
        
        .main-content {
            margin-top: 80px;
            padding: 20px;
            max-width: 1200px;
            margin-left: auto;
            margin-right: auto;
        }
        
        .welcome-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .stat-icon {
            width: 50px;
            height: 50px;
            background: #dbeafe;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }
        
        .stat-number {
            font-size: 24px;
            font-weight: bold;
            color: #1f2937;
        }
        
        .card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .card-header {
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e5e7eb;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .card-header h2 {
            font-size: 20px;
            color: #374151;
        }
        
        /* Table Styles */
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .data-table th {
            background: #f3f4f6;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            color: #374151;
            border-bottom: 2px solid #e5e7eb;
        }
        
        .data-table td {
            padding: 12px;
            border-bottom: 1px solid #e5e7eb;
            color: #4b5563;
        }
        
        .data-table tr:hover {
            background: #f9fafb;
        }
        
        .shift-badge {
            display: inline-block;
            padding: 6px 12px;
            background: #e8f5e9;
            color: #2e7d32;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .amount-positive {
            color: #10b981;
            font-weight: bold;
        }
        
        .task-card {
            background: #f9fafb;
            border-left: 4px solid #10b981;
            padding: 15px;
            margin-bottom: 15px;
            border-radius: 8px;
        }
        
        .task-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .priority {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: bold;
        }
        
        .priority-high { background: #fee2e2; color: #991b1b; }
        .priority-medium { background: #fef3c7; color: #92400e; }
        .priority-low { background: #d1fae5; color: #065f46; }
        
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
        }
        
        .btn-success { background: #10b981; color: white; }
        .btn-primary { background: #3b82f6; color: white; }
        .btn-warning { background: #f59e0b; color: white; }
        .btn:hover { transform: translateY(-2px); opacity: 0.9; }
        
        .alert {
            padding: 12px 20px;
            border-radius: 5px;
            margin-bottom: 20px;
            animation: slideDown 0.3s ease;
        }
        
        .alert-success { background: #d1fae5; color: #065f46; border-left: 4px solid #10b981; }
        .alert-error { background: #fee2e2; color: #991b1b; border-left: 4px solid #ef4444; }
        
        @keyframes slideDown {
            from { transform: translateY(-20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 2000;
            align-items: center;
            justify-content: center;
        }
        
        .modal.show { display: flex; }
        
        .modal-content {
            background: white;
            border-radius: 10px;
            padding: 30px;
            max-width: 500px;
            width: 90%;
        }
        
        .verification-code-input {
            font-size: 24px;
            text-align: center;
            letter-spacing: 5px;
            padding: 15px;
            margin: 20px 0;
            width: 100%;
            border: 2px solid #ddd;
            border-radius: 8px;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #9ca3af;
        }
        
        .empty-state i {
            font-size: 48px;
            margin-bottom: 10px;
        }
        
        @media (max-width: 768px) {
            .stats {
                grid-template-columns: 1fr;
            }
            .data-table {
                font-size: 12px;
            }
            .data-table th, .data-table td {
                padding: 8px;
            }
        }
    </style>
</head>
<body>
    <div class="topbar">
        <div class="logo">🌾 Smart Farm</div>
        <div class="topbar-right">
            <div class="worker-info">
                <i class="fas fa-user-circle"></i>
                <span><?php echo htmlspecialchars($worker['name']); ?></span>
            </div>
            <a href="worker_logout.php" class="logout-btn">Logout</a>
        </div>
    </div>
    
    <div class="main-content">
        <?php if($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>">
                <i class="fas <?php echo $message_type == 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                <?php echo $message; ?>
            </div>
            <script>setTimeout(() => document.querySelector('.alert')?.remove(), 3000);</script>
        <?php endif; ?>
        
        <div class="welcome-card">
            <div class="welcome-text">
                <h1>Hello, <?php echo htmlspecialchars($worker['name']); ?>! 👋</h1>
                <p>Welcome back to your dashboard. Here's what's happening today.</p>
            </div>
            <div>
                <i class="fas fa-tasks" style="font-size: 48px; opacity: 0.8;"></i>
            </div>
        </div>
        
        <div class="stats">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-clock"></i></div>
                <div>
                    <h3>Pending Tasks</h3>
                    <div class="stat-number"><?php echo $pending_tasks; ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-spinner"></i></div>
                <div>
                    <h3>In Progress</h3>
                    <div class="stat-number"><?php echo $in_progress; ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                <div>
                    <h3>Completed</h3>
                    <div class="stat-number"><?php echo $completed_count; ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-money-bill-wave"></i></div>
                <div>
                    <h3>Total Earned</h3>
                    <div class="stat-number">₹<?php echo number_format($total_salary, 2); ?></div>
                </div>
            </div>
        </div>
        
        <!-- Profile Card -->
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-user"></i> My Profile</h2>
            </div>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px;">
                <div><strong>Name:</strong> <?php echo htmlspecialchars($worker['name']); ?></div>
                <div><strong>Worker Code:</strong> <?php echo htmlspecialchars($worker['worker_code']); ?></div>
                <div><strong>Designation:</strong> <?php echo htmlspecialchars($worker['designation']); ?></div>
                <div><strong>Mobile:</strong> <?php echo htmlspecialchars($worker['mobile']); ?></div>
                <div><strong>Email:</strong> <?php echo htmlspecialchars($worker['email']); ?></div>
                <div><strong>Age:</strong> <?php echo $worker['age']; ?> years</div>
                <div><strong>Account Number:</strong> <?php echo htmlspecialchars($worker['account_number']); ?></div>
                <div><strong>Address:</strong> <?php echo htmlspecialchars(substr($worker['address'], 0, 50)); ?>...</div>
            </div>
        </div>
        
        <!-- Work Schedule Card - TABLE FORMAT -->
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-calendar-week"></i> My Work Schedule</h2>
                <span style="font-size: 14px; color: #2e7d32;">Total Shifts: <?php echo count($shifts); ?></span>
            </div>
            <?php if(count($shifts) > 0): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th><i class="fas fa-hashtag"></i> S.No</th>
                            <th><i class="fas fa-calendar-day"></i> Day</th>
                            <th><i class="fas fa-clock"></i> Shift Timing</th>
                            <th><i class="fas fa-calendar-alt"></i> Assigned Date</th>
                        </thead>
                        <tbody>
                        <?php $sn = 1; foreach($shifts as $shift): ?>
                            <tr>
                                <td><?php echo $sn++; ?></td>
                                <td><strong><?php echo htmlspecialchars($shift['work_day']); ?></strong></td>
                                <td><span class="shift-badge"><?php echo htmlspecialchars($shift['shift']); ?></span></td>
                                <td><?php echo date('d-m-Y', strtotime($shift['created_at'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-calendar-alt"></i>
                    <p>No shifts assigned yet. Please contact admin.</p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Salary History Card - TABLE FORMAT -->
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-money-bill-wave"></i> Salary History</h2>
                <div>
                    <span style="font-size: 14px; color: #10b981; margin-right: 15px;">
                        <i class="fas fa-chart-line"></i> Current Month: ₹<?php echo number_format($current_salary, 2); ?>
                    </span>
                    <span style="font-size: 14px; color: #2e7d32;">
                        <i class="fas fa-trophy"></i> Total: ₹<?php echo number_format($total_salary, 2); ?>
                    </span>
                </div>
            </div>
            <?php if($all_payments && mysqli_num_rows($all_payments) > 0): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th><i class="fas fa-hashtag"></i> S.No</th>
                            <th><i class="fas fa-calendar"></i> Month</th>
                            <th><i class="fas fa-calendar-alt"></i> Year</th>
                            <th><i class="fas fa-rupee-sign"></i> Amount</th>
                            <th><i class="fas fa-clock"></i> Paid Date</th>
                        </thead>
                        <tbody>
                        <?php $sn = 1; while($payment = mysqli_fetch_assoc($all_payments)): ?>
                            <tr>
                                <td><?php echo $sn++; ?></td>
                                <td><strong><?php echo htmlspecialchars($payment['month']); ?></strong></td>
                                <td><?php echo $payment['year']; ?></td>
                                <td class="amount-positive">₹<?php echo number_format($payment['amount'], 2); ?></td>
                                <td><?php echo date('d-m-Y', strtotime($payment['paid_date'])); ?></td>
                            </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                    
                    <!-- Yearly Summary -->
                    <?php if(mysqli_num_rows($yearly_breakdown) > 0): ?>
                    <div style="margin-top: 20px; padding: 15px; background: #f8f9fa; border-radius: 8px;">
                        <h4 style="margin-bottom: 10px; color: #374151;">
                            <i class="fas fa-chart-bar"></i> Yearly Summary
                        </h4>
                        <table class="data-table" style="background: white;">
                            <thead>
                                <tr>
                                    <th>Year</th>
                                    <th>Total Amount</th>
                                    <th>Number of Payments</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php mysqli_data_seek($yearly_breakdown, 0);
                            while($yearly = mysqli_fetch_assoc($yearly_breakdown)): ?>
                                <tr>
                                    <td><strong><?php echo $yearly['year']; ?></strong></td>
                                    <td class="amount-positive">₹<?php echo number_format($yearly['yearly_total'], 2); ?></td>
                                    <td><?php echo $yearly['payment_count']; ?> payments</td>
                                </tr>
                            <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-chart-line"></i>
                    <p>No salary records found yet.</p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Active Tasks -->
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-tasks"></i> Active Tasks</h2>
            </div>
            <?php if($tasks_query && mysqli_num_rows($tasks_query) > 0): ?>
                <?php while($task = mysqli_fetch_assoc($tasks_query)): 
                    $order_details = getOrderDetails($conn, $task['order_id']);
                    $priority = isset($task['priority_level']) ? $task['priority_level'] : 'medium';
                ?>
                    <div class="task-card">
                        <div class="task-header">
                            <strong><i class="fas fa-box"></i> Order #<?php echo htmlspecialchars($order_details['order_number']); ?></strong>
                            <span class="priority priority-<?php echo $priority; ?>"><?php echo strtoupper($priority); ?></span>
                        </div>
                        <div><i class="fas fa-rupee-sign"></i> Amount: ₹<?php echo number_format($order_details['total_amount'], 2); ?></div>
                        <div><i class="fas fa-map-marker-alt"></i> Address: <?php echo htmlspecialchars(substr($order_details['shipping_address'], 0, 60)); ?></div>
                        <div><i class="fas fa-calendar-alt"></i> Assigned: <?php echo date('d-m-Y H:i', strtotime($task['assigned_at'])); ?></div>
                        
                        <form method="POST" style="margin-top: 10px;">
                            <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                            <?php if($task['status'] == 'assigned'): ?>
                                <button type="submit" name="action" value="accept" class="btn btn-success">
                                    <i class="fas fa-check"></i> Accept Task
                                </button>
                            <?php elseif($task['status'] == 'accepted'): ?>
                                <button type="submit" name="action" value="start" class="btn btn-primary">
                                    <i class="fas fa-play"></i> Start Delivery
                                </button>
                            <?php elseif($task['status'] == 'in_progress'): ?>
                                <button type="button" onclick="showVerifyModal(<?php echo $task['order_id']; ?>)" class="btn btn-warning">
                                    <i class="fas fa-check-circle"></i> Verify Delivery
                                </button>
                            <?php endif; ?>
                        </form>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-check-circle"></i>
                    <p>No active tasks at the moment. You're all caught up!</p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Completed Tasks -->
        <?php if($completed_query && mysqli_num_rows($completed_query) > 0): ?>
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-history"></i> Recent Completed Tasks</h2>
            </div>
            <?php while($task = mysqli_fetch_assoc($completed_query)): 
                $order_details = getOrderDetails($conn, $task['order_id']);
            ?>
                <div class="task-card" style="border-left-color: #9ca3af; opacity: 0.8;">
                    <div class="task-header">
                        <strong><i class="fas fa-box"></i> Order #<?php echo htmlspecialchars($order_details['order_number']); ?></strong>
                        <span style="color: #10b981;"><i class="fas fa-check-circle"></i> Completed</span>
                    </div>
                    <div><i class="fas fa-rupee-sign"></i> Amount: ₹<?php echo number_format($order_details['total_amount'], 2); ?></div>
                    <?php if(!empty($task['completed_at'])): ?>
                        <div><i class="fas fa-calendar-check"></i> Completed: <?php echo date('d-m-Y H:i', strtotime($task['completed_at'])); ?></div>
                    <?php endif; ?>
                </div>
            <?php endwhile; ?>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Verification Modal -->
    <div class="modal" id="verificationModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-check-circle"></i> Verify Delivery</h3>
                <button onclick="closeModal()" style="float: right; background: none; border: none; font-size: 20px; cursor: pointer;">&times;</button>
            </div>
            <form method="POST">
                <p>Please enter the verification code provided to the customer:</p>
                <input type="text" name="verification_code" class="verification-code-input" placeholder="Enter 8-digit code" maxlength="8" required autocomplete="off">
                <input type="hidden" name="order_id" id="verify_order_id">
                <div style="display: flex; gap: 10px; margin-top: 20px;">
                    <button type="submit" name="verify_delivery" class="btn btn-success" style="flex: 1;">
                        <i class="fas fa-check"></i> Verify & Complete
                    </button>
                    <button type="button" onclick="closeModal()" class="btn" style="background: #ef4444; color: white; flex: 1;">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function showVerifyModal(orderId) {
            document.getElementById('verify_order_id').value = orderId;
            document.getElementById('verificationModal').classList.add('show');
        }
        
        function closeModal() {
            document.getElementById('verificationModal').classList.remove('show');
        }
        
        window.onclick = function(event) {
            const modal = document.getElementById('verificationModal');
            if (event.target == modal) {
                modal.classList.remove('show');
            }
        }
        
        setTimeout(() => {
            const alert = document.querySelector('.alert');
            if(alert) alert.remove();
        }, 3000);
    </script>
</body>
</html>