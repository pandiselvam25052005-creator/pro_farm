<?php
// admin/pages/admin_orders.php
session_start();
include "../database/db.php";

/* ===============================
   UPDATE ORDER STATUS
=================================*/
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
=================================*/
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
=================================*/
if(isset($_GET['delete'])){
    $id = intval($_GET['delete']);
    mysqli_query($conn, "DELETE FROM order_items WHERE order_id = $id");
    if(mysqli_query($conn, "DELETE FROM orders WHERE order_id = $id")) {
        $success = "Order deleted!";
    } else {
        $error = "Failed: " . mysqli_error($conn);
    }
}

/* ======================================
   FILTER PARAMETERS  ← FIX #1 (WORKING)
=======================================*/
$where = ["1=1"];

$filter_status = (isset($_GET['status']) && $_GET['status'] != 'all' && $_GET['status'] != '')
                 ? mysqli_real_escape_string($conn, $_GET['status']) : '';
if($filter_status) $where[] = "o.order_status = '$filter_status'";

$date_from = (isset($_GET['date_from']) && $_GET['date_from'] != '')
             ? mysqli_real_escape_string($conn, $_GET['date_from']) : '';
if($date_from) $where[] = "DATE(o.created_at) >= '$date_from'";

$date_to = (isset($_GET['date_to']) && $_GET['date_to'] != '')
           ? mysqli_real_escape_string($conn, $_GET['date_to']) : '';
if($date_to) $where[] = "DATE(o.created_at) <= '$date_to'";

$search = (isset($_GET['search']) && $_GET['search'] != '')
          ? mysqli_real_escape_string($conn, $_GET['search']) : '';
if($search) {
    $where[] = "(o.order_number LIKE '%$search%' OR u.full_name LIKE '%$search%' 
                 OR u.email LIKE '%$search%' OR u.phone LIKE '%$search%')";
}

$where_sql = implode(" AND ", $where);
$has_filter = ($filter_status || $date_from || $date_to || $search);

/* ===============================
   FETCH ORDERS
=================================*/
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

if(!$orders) die("Query Error: " . mysqli_error($conn));

/* ===============================
   STATS
=================================*/
$stats = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COUNT(*) as total_orders,
        SUM(CASE WHEN order_status='pending'    THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN order_status='processing' THEN 1 ELSE 0 END) as processing,
        SUM(CASE WHEN order_status='shipped'    THEN 1 ELSE 0 END) as shipped,
        SUM(CASE WHEN order_status='delivered'  THEN 1 ELSE 0 END) as delivered,
        SUM(CASE WHEN order_status='cancelled'  THEN 1 ELSE 0 END) as cancelled,
        SUM(grand_total) as total_revenue
    FROM orders
"));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Management – Smart Farm Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        *,*::before,*::after{margin:0;padding:0;box-sizing:border-box;}
        body{font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif;background:#f0f4f8;color:#1e293b;display:flex;min-height:100vh;}

        /* SIDEBAR */
        .sidebar{width:250px;background:#1e293b;position:fixed;top:0;left:0;bottom:0;display:flex;flex-direction:column;overflow-y:auto;z-index:100;}
        .sidebar-brand{padding:22px 20px;border-bottom:1px solid #334155;display:flex;align-items:center;gap:10px;font-size:20px;font-weight:700;color:#fff;text-decoration:none;}
        .sidebar-brand i{color:#10b981;font-size:24px;}
        .sidebar-menu{list-style:none;padding:15px 12px;flex:1;}
        .sidebar-menu li{margin-bottom:4px;}
        .sidebar-menu li a{display:flex;align-items:center;gap:10px;padding:11px 14px;color:#94a3b8;text-decoration:none;border-radius:8px;font-size:14px;font-weight:500;transition:all .25s;}
        .sidebar-menu li a i{width:18px;font-size:15px;}
        .sidebar-menu li a:hover{background:#334155;color:#fff;}
        .sidebar-menu li a.active{background:#10b981;color:#fff;}
        .sidebar-divider{height:1px;background:#334155;margin:10px 0;}

        /* MAIN */
        .main-content{margin-left:250px;flex:1;padding:28px;min-width:0;}

        /* TOP BAR */
        .top-bar{display:flex;justify-content:space-between;align-items:center;background:#fff;padding:18px 24px;border-radius:12px;box-shadow:0 1px 4px rgba(0,0,0,.07);margin-bottom:24px;}
        .top-bar h1{font-size:22px;}
        .top-bar p{font-size:13px;color:#64748b;margin-top:3px;}
        .date-chip{background:#f1f5f9;padding:9px 14px;border-radius:8px;font-size:13px;color:#475569;display:flex;align-items:center;gap:7px;}
        .date-chip i{color:#10b981;}

        /* STATS */
        .stats-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:16px;margin-bottom:24px;}
        .stat-card{background:#fff;border-radius:12px;padding:20px;box-shadow:0 1px 4px rgba(0,0,0,.07);border-top:3px solid #10b981;transition:transform .25s,box-shadow .25s;}
        .stat-card:hover{transform:translateY(-3px);box-shadow:0 8px 20px rgba(0,0,0,.1);}
        .stat-icon{font-size:22px;color:#10b981;margin-bottom:8px;}
        .stat-value{font-size:26px;font-weight:700;}
        .stat-label{font-size:13px;color:#64748b;margin-top:4px;}

        /* ALERT */
        .alert{padding:13px 18px;border-radius:8px;margin-bottom:18px;display:flex;align-items:center;gap:10px;font-size:14px;animation:fadeSlide .3s ease;}
        @keyframes fadeSlide{from{opacity:0;transform:translateY(-8px);}to{opacity:1;transform:translateY(0);}}
        .alert-success{background:#dcfce7;color:#166534;border-left:4px solid #16a34a;}
        .alert-error{background:#fee2e2;color:#991b1b;border-left:4px solid #ef4444;}

        /* FILTER */
        .filter-box{background:#fff;border-radius:12px;padding:20px 22px;box-shadow:0 1px 4px rgba(0,0,0,.07);margin-bottom:24px;}
        .filter-box h3{font-size:15px;font-weight:600;margin-bottom:12px;display:flex;align-items:center;gap:8px;}
        .filter-box h3 i{color:#10b981;}
        .filter-active{display:inline-flex;align-items:center;gap:5px;background:#fef3c7;color:#92400e;border:1px solid #fcd34d;padding:4px 12px;border-radius:12px;font-size:12px;font-weight:600;margin-bottom:12px;}
        .filter-row{display:flex;flex-wrap:wrap;gap:14px;align-items:flex-end;}
        .filter-group{display:flex;flex-direction:column;gap:5px;flex:1;min-width:150px;}
        .filter-group label{font-size:11px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.5px;}
        .filter-group input,.filter-group select{padding:9px 12px;border:1px solid #e2e8f0;border-radius:7px;font-size:14px;outline:none;background:#fff;transition:border-color .2s;}
        .filter-group input:focus,.filter-group select:focus{border-color:#10b981;box-shadow:0 0 0 3px rgba(16,185,129,.1);}
        .btn-filter{padding:10px 20px;background:#10b981;color:#fff;border:none;border-radius:7px;font-size:14px;font-weight:600;cursor:pointer;display:flex;align-items:center;gap:6px;}
        .btn-filter:hover{background:#059669;}
        .btn-reset{padding:10px 18px;background:#f1f5f9;color:#475569;border:none;border-radius:7px;font-size:14px;font-weight:500;cursor:pointer;text-decoration:none;display:flex;align-items:center;gap:6px;}
        .btn-reset:hover{background:#e2e8f0;}

        /* TABLE CARD */
        .table-card{background:#fff;border-radius:14px;box-shadow:0 1px 6px rgba(0,0,0,.08);overflow:hidden;}
        .table-card-header{display:flex;justify-content:space-between;align-items:center;padding:18px 24px;border-bottom:1px solid #f1f5f9;}
        .table-card-header h2{font-size:17px;font-weight:700;display:flex;align-items:center;gap:8px;}
        .table-card-header h2 i{color:#10b981;}
        .order-count-chip{background:#f0fdf4;color:#166534;font-size:13px;font-weight:600;padding:5px 14px;border-radius:20px;border:1px solid #bbf7d0;}
        .table-scroll{overflow-x:auto;}

        /* TABLE */
        .orders-table{width:100%;border-collapse:collapse;min-width:1050px;font-size:13.5px;}
        .orders-table thead tr{background:#f8fafc;}
        .orders-table thead th{padding:13px 16px;text-align:left;font-size:11px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.6px;border-bottom:2px solid #e2e8f0;white-space:nowrap;}
        .orders-table tbody tr{border-bottom:1px solid #f1f5f9;transition:background .15s;}
        .orders-table tbody tr:last-child{border-bottom:none;}
        .orders-table tbody tr:hover{background:#f8fafc;}
        .orders-table tbody td{padding:14px 16px;vertical-align:middle;color:#374151;}

        .order-id-cell strong{display:block;font-size:14px;color:#1e293b;}
        .order-id-cell small{font-size:11px;color:#94a3b8;}
        .date-main{display:block;font-weight:600;color:#1e293b;}
        .date-time{display:block;font-size:11.5px;color:#94a3b8;margin-top:2px;}
        .cust-name{font-weight:600;color:#1e293b;display:flex;align-items:center;gap:5px;margin-bottom:4px;}
        .cust-name i{color:#10b981;font-size:12px;}
        .cust-meta{font-size:12px;color:#64748b;display:flex;align-items:center;gap:5px;margin-bottom:2px;}
        .cust-meta i{color:#94a3b8;font-size:11px;}
        .address-cell{font-size:12px;color:#475569;line-height:1.7;max-width:190px;}
        .total-cell{font-size:15px;font-weight:700;color:#059669;white-space:nowrap;}

        /* BADGES */
        .badge{display:inline-flex;align-items:center;gap:5px;padding:5px 11px;border-radius:20px;font-size:12px;font-weight:600;white-space:nowrap;}
        .badge-pending   {background:#fff7ed;color:#c2410c;border:1px solid #fed7aa;}
        .badge-processing{background:#e0f2fe;color:#0369a1;border:1px solid #bae6fd;}
        .badge-shipped   {background:#ede9fe;color:#6d28d9;border:1px solid #c4b5fd;}
        .badge-delivered {background:#dcfce7;color:#166534;border:1px solid #bbf7d0;}
        .badge-cancelled {background:#fee2e2;color:#991b1b;border:1px solid #fecaca;}
        .pay-badge{display:inline-block;padding:3px 9px;border-radius:12px;font-size:11.5px;font-weight:600;}
        .pay-completed{background:#dcfce7;color:#166534;}
        .pay-pending  {background:#fff7ed;color:#c2410c;}
        .pay-failed   {background:#fee2e2;color:#991b1b;}
        .pay-refunded {background:#f1f5f9;color:#475569;}
        .pay-method{font-size:11px;color:#94a3b8;margin-top:4px;display:block;}

        /* ACTIONS */
        .actions-cell{min-width:185px;}
        .action-group{display:flex;flex-direction:column;gap:6px;}
        .action-form{width:100%;}
        .action-select{width:100%;padding:7px 10px;border:1px solid #e2e8f0;border-radius:6px;font-size:12.5px;color:#374151;background:#f8fafc;outline:none;margin-bottom:5px;cursor:pointer;transition:border-color .2s;}
        .action-select:focus{border-color:#10b981;}
        .action-btn{display:flex;align-items:center;justify-content:center;gap:6px;width:100%;padding:8px 10px;border:none;border-radius:6px;font-size:12.5px;font-weight:600;cursor:pointer;text-decoration:none;transition:all .2s;text-align:center;font-family:inherit;}
        .btn-update {background:#059669;color:#fff;} .btn-update:hover {background:#047857;transform:translateY(-1px);}
        .btn-payment{background:#6366f1;color:#fff;} .btn-payment:hover{background:#4f46e5;transform:translateY(-1px);}
        .btn-view   {background:#3b82f6;color:#fff;} .btn-view:hover   {background:#2563eb;transform:translateY(-1px);}
        .btn-delete {background:#ef4444;color:#fff;} .btn-delete:hover {background:#dc2626;transform:translateY(-1px);}

        /* EMPTY */
        .empty-state{text-align:center;padding:60px 20px;}
        .empty-state i{font-size:50px;color:#cbd5e1;margin-bottom:14px;display:block;}
        .empty-state p{color:#94a3b8;font-size:15px;}

        /* ==========================================
           VIEW DETAILS MODAL  ← FIX #2
        =========================================*/
        .modal-overlay{
            display:none; position:fixed; inset:0;
            background:rgba(0,0,0,.55); z-index:9999;
            justify-content:center; align-items:center; padding:20px;
        }
        .modal-overlay.open{display:flex; animation:mfadeIn .25s ease;}
        @keyframes mfadeIn{from{opacity:0;}to{opacity:1;}}

        .modal-box{
            background:#fff; border-radius:16px; width:100%;
            max-width:800px; max-height:90vh; overflow-y:auto;
            box-shadow:0 25px 60px rgba(0,0,0,.3);
            animation:mslideUp .3s ease;
        }
        @keyframes mslideUp{from{transform:translateY(40px);opacity:0;}to{transform:translateY(0);opacity:1;}}

        .modal-head{
            display:flex; justify-content:space-between; align-items:center;
            padding:18px 24px; background:#1e293b;
            border-radius:16px 16px 0 0; position:sticky; top:0; z-index:1;
        }
        .modal-head h3{font-size:17px;color:#fff;display:flex;align-items:center;gap:8px;}
        .modal-head h3 i{color:#10b981;}
        .modal-close-btn{background:rgba(255,255,255,.15);border:none;border-radius:8px;padding:6px 12px;color:#fff;font-size:18px;cursor:pointer;transition:background .2s;}
        .modal-close-btn:hover{background:rgba(255,255,255,.3);}

        .modal-body{padding:24px;}

        .modal-section{background:#f8fafc;border-radius:10px;padding:18px;margin-bottom:16px;border:1px solid #e2e8f0;}
        .modal-section-title{font-size:12px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.6px;margin-bottom:14px;display:flex;align-items:center;gap:7px;}
        .modal-section-title i{color:#10b981;}

        .modal-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px;}
        .modal-field label{display:block;font-size:11px;color:#94a3b8;font-weight:600;text-transform:uppercase;letter-spacing:.4px;margin-bottom:3px;}
        .modal-field span{display:block;font-size:14px;color:#1e293b;font-weight:500;}

        .items-table{width:100%;border-collapse:collapse;font-size:13px;}
        .items-table thead th{padding:10px 12px;background:#1e293b;color:#fff;text-align:left;font-size:12px;font-weight:600;}
        .items-table tbody td{padding:10px 12px;border-bottom:1px solid #e2e8f0;color:#374151;}
        .items-table tbody tr:last-child td{border-bottom:none;}

        .modal-totals{display:flex;flex-direction:column;gap:7px;margin-top:16px;padding-top:14px;border-top:1px solid #e2e8f0;}
        .total-row{display:flex;justify-content:space-between;font-size:13.5px;color:#475569;}
        .total-row.grand{font-size:16px;font-weight:700;color:#059669;border-top:2px solid #e2e8f0;padding-top:10px;margin-top:4px;}

        .modal-spinner{text-align:center;padding:50px;}
        .modal-spinner i{font-size:32px;color:#10b981;animation:spin 1s linear infinite;}
        @keyframes spin{to{transform:rotate(360deg);}}

        /* RESPONSIVE */
        @media(max-width:1024px){.sidebar{width:210px;}.main-content{margin-left:210px;}}
        @media(max-width:768px){.sidebar{display:none;}.main-content{margin-left:0;padding:16px;}.stats-grid{grid-template-columns:repeat(2,1fr);}}
    </style>
</head>
<body>

<!-- SIDEBAR -->
<nav class="sidebar">
    <a href="admin_dashboard.php" class="sidebar-brand">
        <i class="fas fa-seedling"></i> Smart Farm
    </a>
    <ul class="sidebar-menu">
        <li><a href="admin_dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
        <li><a href="admin_orders.php" class="active"><i class="fas fa-shopping-cart"></i> Orders</a></li>
        <li class="sidebar-divider"></li>
        <li><a href="http://localhost/pro_farm/"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
    </ul>
</nav>

<!-- MAIN -->
<div class="main-content">

    <!-- Top Bar -->
    <div class="top-bar">
        <div>
            <h1>Order Management</h1>
            <p>Manage and track all customer orders</p>
        </div>
        <div class="date-chip"><i class="far fa-calendar-alt"></i><?php echo date('l, d F Y'); ?></div>
    </div>

    <!-- Stats -->
    <div class="stats-grid">
        <div class="stat-card"><div class="stat-icon"><i class="fas fa-shopping-cart"></i></div><div class="stat-value"><?php echo $stats['total_orders']??0; ?></div><div class="stat-label">Total Orders</div></div>
        <div class="stat-card"><div class="stat-icon"><i class="fas fa-clock"></i></div><div class="stat-value"><?php echo $stats['pending']??0; ?></div><div class="stat-label">Pending</div></div>
        <div class="stat-card"><div class="stat-icon"><i class="fas fa-cog"></i></div><div class="stat-value"><?php echo $stats['processing']??0; ?></div><div class="stat-label">Processing</div></div>
        <div class="stat-card"><div class="stat-icon"><i class="fas fa-truck"></i></div><div class="stat-value"><?php echo $stats['shipped']??0; ?></div><div class="stat-label">Shipped</div></div>
        <div class="stat-card"><div class="stat-icon"><i class="fas fa-check-circle"></i></div><div class="stat-value"><?php echo $stats['delivered']??0; ?></div><div class="stat-label">Delivered</div></div>
        <div class="stat-card"><div class="stat-icon"><i class="fas fa-rupee-sign"></i></div><div class="stat-value">₹<?php echo number_format($stats['total_revenue']??0,0); ?></div><div class="stat-label">Revenue</div></div>
    </div>

    <!-- Alerts -->
    <?php if(isset($success)): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div><?php endif; ?>
    <?php if(isset($error)):   ?><div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div><?php endif; ?>

    <!-- Filter -->
    <div class="filter-box">
        <h3><i class="fas fa-filter"></i> Filter Orders</h3>
        <?php if($has_filter): ?>
            <div class="filter-active">
                <i class="fas fa-circle-dot"></i> Filters Active – showing filtered results
            </div>
        <?php endif; ?>
        <form method="GET" id="filterForm">
            <div class="filter-row">
                <div class="filter-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="all"        <?php echo !$filter_status?'selected':''; ?>>All Orders</option>
                        <option value="pending"    <?php echo $filter_status=='pending'   ?'selected':''; ?>>Pending</option>
                        <option value="processing" <?php echo $filter_status=='processing'?'selected':''; ?>>Processing</option>
                        <option value="shipped"    <?php echo $filter_status=='shipped'   ?'selected':''; ?>>Shipped</option>
                        <option value="delivered"  <?php echo $filter_status=='delivered' ?'selected':''; ?>>Delivered</option>
                        <option value="cancelled"  <?php echo $filter_status=='cancelled' ?'selected':''; ?>>Cancelled</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Date From</label>
                    <input type="date" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>">
                </div>
                <div class="filter-group">
                    <label>Date To</label>
                    <input type="date" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>">
                </div>
                <div class="filter-group">
                    <label>Search</label>
                    <input type="text" name="search" placeholder="Order#, Name, Email, Phone…" value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div style="display:flex;gap:10px;align-items:flex-end;">
                    <button type="submit" class="btn-filter"><i class="fas fa-search"></i> Apply</button>
                    <a href="admin_orders.php" class="btn-reset"><i class="fas fa-times"></i> Reset</a>
                </div>
            </div>
        </form>
    </div>

    <!-- TABLE -->
    <div class="table-card">
        <div class="table-card-header">
            <h2><i class="fas fa-list-alt"></i> Orders List</h2>
            <span class="order-count-chip"><?php echo mysqli_num_rows($orders); ?> Orders</span>
        </div>
        <div class="table-scroll">
            <table class="orders-table">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Date</th>
                        <th>Customer</th>
                        <th>Delivery Address</th>
                        <th>Amount</th>
                        <th>Order Status</th>
                        <th>Payment</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if(mysqli_num_rows($orders) > 0): ?>
                    <?php while($order = mysqli_fetch_assoc($orders)):
                        $sl = strtolower($order['status']);
                        $pl = strtolower($order['payment_status']);
                        $icons = ['pending'=>'clock','processing'=>'cog','shipped'=>'truck','delivered'=>'check-circle','cancelled'=>'times-circle'];
                        $ic = $icons[$sl] ?? 'circle';
                    ?>
                    <tr>
                        <td class="order-id-cell">
                            <strong>#<?php echo $order['order_id']; ?></strong>
                            <small><?php echo htmlspecialchars($order['order_number']?:'—'); ?></small>
                        </td>
                        <td>
                            <span class="date-main"><?php echo date('d M Y',strtotime($order['order_date'])); ?></span>
                            <span class="date-time"><?php echo date('h:i A',strtotime($order['order_date'])); ?></span>
                        </td>
                        <td class="customer-cell">
                            <div class="cust-name"><i class="fas fa-user-circle"></i><?php echo htmlspecialchars($order['customer_name']?:'N/A'); ?></div>
                            <div class="cust-meta"><i class="fas fa-envelope"></i><?php echo htmlspecialchars($order['email']?:'N/A'); ?></div>
                            <div class="cust-meta"><i class="fas fa-phone"></i><?php echo htmlspecialchars($order['phone']?:'N/A'); ?></div>
                        </td>
                        <td><div class="address-cell"><?php echo htmlspecialchars($order['full_address']); ?></div></td>
                        <td class="total-cell">₹<?php echo number_format($order['grand_total'],2); ?></td>
                        <td>
                            <span class="badge badge-<?php echo $sl; ?>">
                                <i class="fas fa-<?php echo $ic; ?>"></i>
                                <?php echo ucfirst($order['status']); ?>
                            </span>
                        </td>
                        <td>
                            <span class="pay-badge pay-<?php echo $pl; ?>"><?php echo ucfirst($order['payment_status']); ?></span>
                            <span class="pay-method"><i class="fas fa-credit-card"></i> <?php echo ucfirst($order['payment_method']); ?></span>
                        </td>
                        <td class="actions-cell">
                            <div class="action-group">
                                <!-- Update Status -->
                                <form method="post" class="action-form">
                                    <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                                    <select name="status" class="action-select">
                                        <option value="Pending"    <?php echo $order['status']=='Pending'   ?'selected':''; ?>>Pending</option>
                                        <option value="Processing" <?php echo $order['status']=='Processing'?'selected':''; ?>>Processing</option>
                                        <option value="Shipped"    <?php echo $order['status']=='Shipped'   ?'selected':''; ?>>Shipped</option>
                                        <option value="Delivered"  <?php echo $order['status']=='Delivered' ?'selected':''; ?>>Delivered</option>
                                        <option value="Cancelled"  <?php echo $order['status']=='Cancelled' ?'selected':''; ?>>Cancelled</option>
                                    </select>
                                    <button type="submit" name="update_status" class="action-btn btn-update">
                                        <i class="fas fa-sync-alt"></i> Update Status
                                    </button>
                                </form>
                                <!-- Update Payment -->
                                <form method="post" class="action-form">
                                    <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                                    <select name="payment_status" class="action-select">
                                        <option value="pending"   <?php echo $order['payment_status']=='pending'  ?'selected':''; ?>>Pending</option>
                                        <option value="completed" <?php echo $order['payment_status']=='completed'?'selected':''; ?>>Completed</option>
                                        <option value="failed"    <?php echo $order['payment_status']=='failed'   ?'selected':''; ?>>Failed</option>
                                        <option value="refunded"  <?php echo $order['payment_status']=='refunded' ?'selected':''; ?>>Refunded</option>
                                    </select>
                                    <button type="submit" name="update_payment" class="action-btn btn-payment">
                                        <i class="fas fa-credit-card"></i> Update Payment
                                    </button>
                                </form>
                                <!-- View Details → opens modal -->
                                <button class="action-btn btn-view"
                                    onclick="openModal(
                                        <?php echo $order['order_id']; ?>,
                                        '<?php echo addslashes($order['customer_name']); ?>',
                                        '<?php echo addslashes($order['email']); ?>',
                                        '<?php echo addslashes($order['phone']); ?>',
                                        '<?php echo addslashes($order['order_number']); ?>',
                                        '<?php echo addslashes(ucfirst($order['status'])); ?>',
                                        '<?php echo addslashes(ucfirst($order['payment_method'])); ?>',
                                        '<?php echo addslashes(ucfirst($order['payment_status'])); ?>',
                                        '<?php echo addslashes($order['full_address']); ?>',
                                        '<?php echo $order['total_amount']; ?>',
                                        '<?php echo $order['shipping_amount']; ?>',
                                        '<?php echo $order['tax_amount']; ?>',
                                        '<?php echo $order['grand_total']; ?>',
                                        '<?php echo date('d M Y h:i A',strtotime($order['order_date'])); ?>',
                                        '<?php echo addslashes($order['order_notes']); ?>'
                                    )">
                                    <i class="fas fa-eye"></i> View Details
                                </button>
                                <!-- Delete -->
                                <a href="?delete=<?php echo $order['order_id']; ?>"
                                   onclick="return confirm('Delete Order #<?php echo $order['order_id']; ?>?')"
                                   class="action-btn btn-delete">
                                    <i class="fas fa-trash"></i> Delete
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="8">
                        <div class="empty-state">
                            <i class="fas fa-box-open"></i>
                            <p>No orders found<?php echo $has_filter?' for selected filters':''; ?></p>
                        </div>
                    </td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ==========================================
     VIEW DETAILS MODAL  ← FIX #2
=========================================-->
<div class="modal-overlay" id="orderModal" onclick="closeOutside(event)">
    <div class="modal-box">
        <div class="modal-head">
            <h3><i class="fas fa-receipt"></i> Order Details</h3>
            <button class="modal-close-btn" onclick="closeModal()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body" id="modalBody">
            <div class="modal-spinner"><i class="fas fa-spinner"></i><p style="margin-top:12px;color:#64748b">Loading…</p></div>
        </div>
    </div>
</div>

<script>
/* ── FILTER: auto-submit on status change ─────── */
document.querySelector('select[name="status"]').addEventListener('change', function(){
    document.getElementById('filterForm').submit();
});

/* ── MODAL ─────────────────────────────────────── */
function openModal(id, name, email, phone, orderNum, status, payMethod, payStatus,
                   address, subtotal, shipping, tax, grand, date, notes) {

    document.getElementById('orderModal').classList.add('open');
    document.body.style.overflow = 'hidden';

    // Try AJAX first (get_order_details.php)
    fetch('get_order_details.php?order_id=' + id)
        .then(r => {
            if (!r.ok) throw new Error('no file');
            return r.json();
        })
        .then(data => {
            if (data.success) renderModalAjax(data);
            else              renderModalInline(id, name, email, phone, orderNum, status, payMethod, payStatus, address, subtotal, shipping, tax, grand, date, notes);
        })
        .catch(() => {
            // get_order_details.php not found — render from passed data
            renderModalInline(id, name, email, phone, orderNum, status, payMethod, payStatus, address, subtotal, shipping, tax, grand, date, notes);
        });
}

/* Render using AJAX data (if get_order_details.php exists) */
function renderModalAjax(data) {
    const o = data.order;
    const items = data.items || [];
    let itemsHtml = items.map(i => `
        <tr>
            <td>${i.product_name}</td>
            <td style="text-align:center">${i.quantity}</td>
            <td>₹${parseFloat(i.unit_price).toFixed(2)}</td>
            <td style="font-weight:600;color:#059669">₹${parseFloat(i.subtotal).toFixed(2)}</td>
        </tr>`).join('');

    document.getElementById('modalBody').innerHTML = buildModalHTML(
        o.order_id, o.order_number, o.customer_name, o.email, o.phone,
        o.status, o.payment_method, o.payment_status,
        o.full_address, o.order_date, o.order_notes,
        o.total_amount, o.shipping_amount, o.tax_amount, o.grand_total,
        items.length > 0 ? itemsHtml : null
    );
}

/* Render using data passed directly from PHP (no AJAX file needed) */
function renderModalInline(id, name, email, phone, orderNum, status, payMethod,
                            payStatus, address, subtotal, shipping, tax, grand, date, notes) {
    document.getElementById('modalBody').innerHTML = buildModalHTML(
        id, orderNum, name, email, phone,
        status, payMethod, payStatus,
        address, date, notes,
        subtotal, shipping, tax, grand,
        null
    );
}

function buildModalHTML(id, orderNum, name, email, phone,
                        status, payMethod, payStatus,
                        address, date, notes,
                        subtotal, shipping, tax, grand,
                        itemsHtml) {
    return `
        <div class="modal-section">
            <div class="modal-section-title"><i class="fas fa-user"></i> Customer Information</div>
            <div class="modal-grid">
                <div class="modal-field"><label>Name</label><span>${name||'N/A'}</span></div>
                <div class="modal-field"><label>Email</label><span>${email||'N/A'}</span></div>
                <div class="modal-field"><label>Phone</label><span>${phone||'N/A'}</span></div>
                <div class="modal-field"><label>Order Date</label><span>${date||'N/A'}</span></div>
            </div>
        </div>

        <div class="modal-section">
            <div class="modal-section-title"><i class="fas fa-info-circle"></i> Order Information</div>
            <div class="modal-grid">
                <div class="modal-field"><label>Order ID</label><span>#${id}</span></div>
                <div class="modal-field"><label>Order Number</label><span>${orderNum||'—'}</span></div>
                <div class="modal-field"><label>Order Status</label><span>${status}</span></div>
                <div class="modal-field"><label>Payment Method</label><span>${payMethod}</span></div>
                <div class="modal-field"><label>Payment Status</label><span>${payStatus}</span></div>
            </div>
            ${notes ? `<div class="modal-field" style="margin-top:10px"><label>Notes</label><span>${notes}</span></div>` : ''}
        </div>

        <div class="modal-section">
            <div class="modal-section-title"><i class="fas fa-map-marker-alt"></i> Delivery Address</div>
            <div class="modal-field"><span style="line-height:1.8">${address||'No address provided'}</span></div>
        </div>

        <div class="modal-section">
            <div class="modal-section-title"><i class="fas fa-box"></i> Order Items & Totals</div>
            ${itemsHtml ? `
            <table class="items-table">
                <thead><tr><th>Product</th><th>Qty</th><th>Unit Price</th><th>Subtotal</th></tr></thead>
                <tbody>${itemsHtml}</tbody>
            </table>` : '<p style="font-size:13px;color:#94a3b8;margin-bottom:12px">Item details available via get_order_details.php</p>'}
            <div class="modal-totals">
                <div class="total-row"><span>Subtotal</span><span>₹${parseFloat(subtotal||0).toFixed(2)}</span></div>
                <div class="total-row"><span>Shipping</span><span>₹${parseFloat(shipping||0).toFixed(2)}</span></div>
                <div class="total-row"><span>Tax</span><span>₹${parseFloat(tax||0).toFixed(2)}</span></div>
                <div class="total-row grand"><span>Grand Total</span><span>₹${parseFloat(grand||0).toFixed(2)}</span></div>
            </div>
        </div>
    `;
}

function closeModal() {
    document.getElementById('orderModal').classList.remove('open');
    document.body.style.overflow = '';
}

function closeOutside(e) {
    if(e.target === document.getElementById('orderModal')) closeModal();
}

document.addEventListener('keydown', e => { if(e.key === 'Escape') closeModal(); });

/* Auto-hide alerts */
setTimeout(() => {
    document.querySelectorAll('.alert').forEach(a => {
        a.style.transition = 'opacity .5s';
        a.style.opacity = '0';
        setTimeout(() => a.remove(), 500);
    });
}, 3000);
</script>
</body>
</html>