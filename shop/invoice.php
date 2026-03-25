<?php
// invoice.php
session_start();
include "../database/db.php";

error_reporting(E_ALL);
ini_set('display_errors', 1);

if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
$type = isset($_GET['type']) ? $_GET['type'] : 'farm';
$download = isset($_GET['download']) ? $_GET['download'] : 0;

if($order_id <= 0) {
    header("Location: orders.php");
    exit;
}

$user_query = mysqli_query($conn, "SELECT * FROM users WHERE user_id = $user_id");
$user = mysqli_fetch_assoc($user_query);

// Get order details
if($type == 'farmer') {
    $order_query = "SELECT fo.*, f.farm_name, f.farm_phone, f.farm_address, f.farm_city, f.farm_state
                    FROM farmer_orders fo
                    LEFT JOIN farmers f ON fo.farmer_id = f.farmer_id
                    WHERE fo.order_id = $order_id";
    $order_result = mysqli_query($conn, $order_query);
    if(mysqli_num_rows($order_result) == 0) { header("Location: orders.php"); exit; }
    $order = mysqli_fetch_assoc($order_result);
    if($order['customer_email'] != $user['email']) { header("Location: orders.php"); exit; }
    $items_query = "SELECT * FROM farmer_order_items WHERE order_id = $order_id";
    $items = mysqli_query($conn, $items_query);
} else {
    $order_query = "SELECT o.*, ua.full_name as address_full_name, ua.phone as address_phone,
                    ua.address_line1, ua.address_line2, ua.landmark, ua.city, ua.state, ua.pincode
                    FROM orders o
                    LEFT JOIN user_addresses ua ON o.address_id = ua.address_id
                    WHERE o.order_id = $order_id AND o.user_id = $user_id";
    $order_result = mysqli_query($conn, $order_query);
    if(mysqli_num_rows($order_result) == 0) { header("Location: orders.php"); exit; }
    $order = mysqli_fetch_assoc($order_result);
    if(empty($order['address_line1']) && !empty($order['customer_address'])) {
        $order['address_line1'] = $order['customer_address'];
        $order['city'] = $order['customer_city'];
        $order['state'] = $order['customer_state'];
        $order['pincode'] = $order['customer_pincode'];
        $order['address_full_name'] = $order['customer_name'];
        $order['address_phone'] = $order['customer_phone'];
    }
    $items_query = "SELECT oi.*, p.product_name, p.product_img 
                    FROM order_items oi
                    LEFT JOIN farm_products p ON oi.product_id = p.product_id
                    WHERE oi.order_id = $order_id";
    $items = mysqli_query($conn, $items_query);
}

// Get delivery verification code - SAME CODE as order success
$delivery_code = '';
$code_query = mysqli_query($conn, "SELECT verification_code FROM delivery_verification WHERE order_id = $order_id AND order_type = '$type' ORDER BY id DESC LIMIT 1");
if($code_query && mysqli_num_rows($code_query) > 0) {
    $code_data = mysqli_fetch_assoc($code_query);
    $delivery_code = $code_data['verification_code'];
}

function getCompleteAddress($order, $user) {
    $parts = [];
    if(!empty($order['address_line1'])) $parts[] = $order['address_line1'];
    if(!empty($order['address_line2'])) $parts[] = $order['address_line2'];
    if(!empty($order['landmark'])) $parts[] = $order['landmark'];
    $city = !empty($order['city']) ? $order['city'] : (!empty($order['customer_city']) ? $order['customer_city'] : '');
    $state = !empty($order['state']) ? $order['state'] : (!empty($order['customer_state']) ? $order['customer_state'] : '');
    $pincode = !empty($order['pincode']) ? $order['pincode'] : (!empty($order['customer_pincode']) ? $order['customer_pincode'] : '');
    $address = implode(', ', array_filter($parts));
    if($city) $address .= ($address ? ', ' : '') . $city;
    if($state) $address .= ($address ? ', ' : '') . $state;
    if($pincode) $address .= ' - ' . $pincode;
    return !empty($address) ? $address : 'Address not available';
}

function getCustomerName($order, $user) {
    if(!empty($order['address_full_name'])) return $order['address_full_name'];
    if(!empty($order['customer_name'])) return $order['customer_name'];
    if(!empty($user['full_name'])) return $user['full_name'];
    return 'N/A';
}

function getCustomerPhone($order, $user) {
    if(!empty($order['address_phone'])) return $order['address_phone'];
    if(!empty($order['customer_phone'])) return $order['customer_phone'];
    if(!empty($user['phone'])) return $user['phone'];
    return 'N/A';
}

function getUnitPrice($item) {
    if(isset($item['unit_price']) && $item['unit_price'] > 0) return $item['unit_price'];
    if(isset($item['price']) && $item['price'] > 0) return $item['price'];
    if(isset($item['product_price']) && $item['product_price'] > 0) return $item['product_price'];
    return 0;
}

$address = getCompleteAddress($order, $user);
$customer_name = getCustomerName($order, $user);
$customer_phone = getCustomerPhone($order, $user);
$customer_email = $user['email'] ?? 'N/A';

if($download == 1) {
    header('Content-Type: text/html; charset=utf-8');
    header('Content-Disposition: attachment; filename="invoice_' . ($order['order_number'] ?? 'N/A') . '.html"');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice #<?php echo htmlspecialchars($order['order_number'] ?? 'N/A'); ?> - Smart Farm</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background: #f1f3f6; padding: 30px; }
        .invoice-container { max-width: 900px; margin: 0 auto; background: white; border-radius: 20px; box-shadow: 0 10px 40px rgba(0,0,0,0.1); overflow: hidden; }
        .invoice-header { background: linear-gradient(135deg, #2e7d32, #1b5e20); color: white; padding: 30px; display: flex; justify-content: space-between; align-items: center; }
        .invoice-title h1 { font-size: 28px; margin-bottom: 5px; }
        .invoice-logo { font-size: 24px; font-weight: bold; display: flex; align-items: center; gap: 10px; }
        .invoice-logo i { color: #ffd700; }
        .invoice-body { padding: 40px; }
        .info-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 30px; margin-bottom: 40px; }
        .info-box { background: #f8f9fa; padding: 20px; border-radius: 12px; }
        .info-box h3 { color: #2e7d32; margin-bottom: 15px; display: flex; align-items: center; gap: 8px; }
        .delivery-code-box { background: linear-gradient(135deg, #f0f9ff 0%, #e6f3ff 100%); border: 2px solid #2e7d32; border-radius: 12px; padding: 20px; margin-bottom: 30px; text-align: center; }
        .code-number-large { font-size: 48px; font-weight: bold; color: #2e7d32; letter-spacing: 8px; font-family: monospace; background: white; padding: 15px; border-radius: 10px; display: inline-block; margin: 10px 0; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #e8f5e9; color: #2e7d32; padding: 12px; text-align: left; }
        td { padding: 12px; border-bottom: 1px solid #eee; }
        .product-info { display: flex; align-items: center; gap: 10px; }
        .product-image { width: 50px; height: 50px; border-radius: 8px; background: #f5f5f5; display: flex; align-items: center; justify-content: center; }
        .text-right { text-align: right; }
        .summary { margin-top: 30px; padding-top: 20px; border-top: 2px dashed #eee; }
        .summary-row { display: flex; justify-content: flex-end; margin-bottom: 10px; }
        .summary-label { width: 150px; color: #666; }
        .summary-value { width: 150px; font-weight: 600; text-align: right; }
        .total-row { font-size: 20px; font-weight: bold; color: #2e7d32; margin-top: 10px; padding-top: 10px; border-top: 2px solid #eee; }
        .actions { display: flex; gap: 15px; justify-content: center; margin: 30px 0; flex-wrap: wrap; }
        .btn { padding: 12px 30px; border-radius: 8px; text-decoration: none; font-weight: 600; display: inline-flex; align-items: center; gap: 8px; }
        .btn-primary { background: #2e7d32; color: white; }
        .btn-secondary { background: #f1f3f6; color: #333; }
        @media print { .actions { display: none; } }
        @media (max-width: 768px) { .info-grid { grid-template-columns: 1fr; } .code-number-large { font-size: 32px; letter-spacing: 4px; } }
    </style>
</head>
<body>
    <div class="invoice-container">
        <div class="invoice-header">
            <div class="invoice-title">
                <h1>INVOICE</h1>
                <p>#<?php echo htmlspecialchars($order['order_number'] ?? 'N/A'); ?></p>
            </div>
            <div class="invoice-logo">
                <i class="fas fa-seedling"></i>
                <span>Smart Farm</span>
            </div>
        </div>

        <div class="invoice-body">
            <div class="info-grid">
                <div class="info-box">
                    <h3><i class="fas fa-user"></i> Customer Details</h3>
                    <p><strong>Name:</strong> <?php echo htmlspecialchars($customer_name); ?></p>
                    <p><strong>Phone:</strong> <?php echo htmlspecialchars($customer_phone); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($customer_email); ?></p>
                    <p><strong>Address:</strong> <?php echo nl2br(htmlspecialchars($address)); ?></p>
                </div>
                <div class="info-box">
                    <h3><i class="fas fa-shopping-cart"></i> Order Details</h3>
                    <p><strong>Order Date:</strong> <?php echo isset($order['created_at']) ? date('d M Y, h:i A', strtotime($order['created_at'])) : 'N/A'; ?></p>
                    <p><strong>Payment Method:</strong> <?php echo isset($order['payment_method']) ? ucfirst($order['payment_method']) : 'N/A'; ?></p>
                </div>
            </div>

            <!-- Delivery Verification Code - SAME as order success page -->
            <?php if($delivery_code): ?>
            <div class="delivery-code-box">
                <h3><i class="fas fa-truck"></i> Delivery Verification Code <i class="fas fa-shield-alt"></i></h3>
                <div class="code-number-large"><?php echo $delivery_code; ?></div>
                <p style="margin-top: 10px; color: #666;">
                    <i class="fas fa-info-circle"></i> Please share this code with the delivery person to verify your delivery
                </p>
            </div>
            <?php endif; ?>

            <h3><i class="fas fa-box"></i> Order Items</h3>
            <table>
                <thead><tr><th>Product</th><th>Price</th><th>Quantity</th><th class="text-right">Total</th></tr></thead>
                <tbody>
                    <?php 
                    mysqli_data_seek($items, 0);
                    $subtotal = 0;
                    while($item = mysqli_fetch_assoc($items)): 
                        $unit_price = getUnitPrice($item);
                        $quantity = isset($item['quantity']) ? (int)$item['quantity'] : 0;
                        $item_total = $unit_price * $quantity;
                        $subtotal += $item_total;
                        $product_name = isset($item['product_name']) ? $item['product_name'] : 'Product';
                    ?>
                    <tr>
                        <td><div class="product-info"><div class="product-image"><i class="fas fa-seedling"></i></div><strong><?php echo htmlspecialchars($product_name); ?></strong></div></td>
                        <td>₹<?php echo number_format($unit_price, 2); ?></td>
                        <td><?php echo $quantity; ?></td>
                        <td class="text-right">₹<?php echo number_format($item_total, 2); ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>

            <div class="summary">
                <div class="summary-row"><span class="summary-label">Subtotal:</span><span class="summary-value">₹<?php echo number_format($subtotal, 2); ?></span></div>
                <div class="summary-row"><span class="summary-label">Shipping:</span><span class="summary-value">₹<?php echo number_format($order['shipping_amount'] ?? 0, 2); ?></span></div>
                <div class="summary-row"><span class="summary-label">Tax:</span><span class="summary-value">₹<?php echo number_format($order['tax_amount'] ?? 0, 2); ?></span></div>
                <div class="summary-row total-row"><span class="summary-label">Total Amount:</span><span class="summary-value">₹<?php echo number_format(isset($order['grand_total']) ? $order['grand_total'] : $subtotal, 2); ?></span></div>
            </div>

            <div class="actions">
                <a href="?order_id=<?php echo $order_id; ?>&type=<?php echo $type; ?>&download=1" class="btn btn-primary"><i class="fas fa-download"></i> Download</a>
                <button onclick="window.print()" class="btn btn-secondary"><i class="fas fa-print"></i> Print</button>
                <a href="orders.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
            </div>
        </div>

        <div class="invoice-footer">
            <p>Thank you for shopping with Smart Farm!</p>
            <?php if($delivery_code): ?>
            <p style="font-size: 12px; margin-top: 5px; color: #2e7d32;">
                <i class="fas fa-key"></i> Delivery Code: <?php echo $delivery_code; ?>
            </p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>