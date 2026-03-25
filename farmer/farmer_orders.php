<?php
// farmer_orders.php
session_start();
include "../database/db.php";

if(!isset($_SESSION['farmer_id'])) {
    header("Location: farmer_login.php");
    exit;
}

$farmer_id = $_SESSION['farmer_id'];

// Get farmer orders
$orders = mysqli_query($conn, "SELECT * FROM farmer_orders WHERE farmer_id = $farmer_id ORDER BY created_at DESC");

// Get unread notifications count
$notifications = mysqli_query($conn, "SELECT * FROM farmer_notifications WHERE farmer_id = $farmer_id AND is_read = 0 ORDER BY created_at DESC");
$unread_count = mysqli_num_rows($notifications);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - Farmer Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        *{margin:0;padding:0;box-sizing:border-box;font-family:'Segoe UI',sans-serif;}
        body{background:#f0f4f8;}
        .header{background:linear-gradient(135deg,#1e3a8a,#1e40af);color:white;padding:20px;display:flex;justify-content:space-between;align-items:center;}
        .logo{font-size:24px;font-weight:bold;}
        .notification-badge{background:#ef4444;border-radius:50%;padding:2px 8px;font-size:12px;margin-left:5px;}
        .container{max-width:1200px;margin:20px auto;padding:20px;}
        .card{background:white;border-radius:10px;padding:20px;margin-bottom:20px;box-shadow:0 2px 4px rgba(0,0,0,0.1);}
        .order-card{border-left:4px solid #10b981;}
        .badge{padding:4px 12px;border-radius:20px;font-size:12px;font-weight:600;}
        .badge-pending{background:#fff7ed;color:#c2410c;}
        .badge-processing{background:#e0f2fe;color:#0369a1;}
        .badge-shipped{background:#ede9fe;color:#6d28d9;}
        .badge-delivered{background:#dcfce7;color:#166534;}
        .message-box{background:#f8fafc;border-radius:8px;padding:12px;margin-top:10px;border-left:3px solid #3b82f6;}
        .btn{display:inline-block;padding:8px 16px;background:#10b981;color:white;border:none;border-radius:5px;cursor:pointer;text-decoration:none;}
    </style>
</head>
<body>
    <div class="header">
        <div class="logo">🌾 Smart Farm - Farmer Panel</div>
        <div>
            <i class="fas fa-bell"></i> Notifications
            <?php if($unread_count > 0): ?>
                <span class="notification-badge"><?php echo $unread_count; ?></span>
            <?php endif; ?>
            <a href="logout.php" style="color:white;margin-left:20px;"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>
    
    <div class="container">
        <h2>My Orders</h2>
        
        <?php while($order = mysqli_fetch_assoc($orders)): ?>
        <div class="card order-card">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:15px;">
                <h3>Order #<?php echo $order['order_id']; ?></h3>
                <span class="badge badge-<?php echo $order['order_status']; ?>">
                    <?php echo ucfirst($order['order_status']); ?>
                </span>
            </div>
            <p><strong>Order Number:</strong> <?php echo $order['order_number']; ?></p>
            <p><strong>Product Details:</strong> <?php echo nl2br(htmlspecialchars($order['product_details'])); ?></p>
            <p><strong>Total Amount:</strong> ₹<?php echo number_format($order['total_amount'], 2); ?></p>
            <p><strong>Order Date:</strong> <?php echo date('d M Y h:i A', strtotime($order['created_at'])); ?></p>
            <?php if($order['admin_notes']): ?>
            <div class="message-box">
                <strong><i class="fas fa-comment"></i> Admin Message:</strong>
                <p><?php echo nl2br(htmlspecialchars($order['admin_notes'])); ?></p>
            </div>
            <?php endif; ?>
        </div>
        <?php endwhile; ?>
    </div>
</body>
</html>