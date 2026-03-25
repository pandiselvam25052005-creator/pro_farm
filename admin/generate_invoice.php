<?php
// generate_invoice.php - Standalone invoice generator for admin
session_start();
include_once "../database/db.php";

// Security check
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    if (!isset($_SESSION['admin_id'])) {
        die("Unauthorized access");
    }
}

$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;

if ($order_id <= 0) {
    die("Invalid order ID");
}

// Get order details
$order_query = mysqli_query($conn, "
    SELECT o.*, 
           u.full_name as customer_name, 
           u.email as customer_email, 
           u.phone as customer_phone,
           COALESCE(CONCAT(
               a.address_line1,
               IF(a.address_line2 IS NOT NULL AND a.address_line2 != '', CONCAT(', ', a.address_line2), ''),
               IF(a.landmark IS NOT NULL AND a.landmark != '', CONCAT(', Near ', a.landmark), ''),
               ', ', a.city, ', ', a.state, ' - ', a.pincode
           ), 'No address provided') as address
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.user_id
    LEFT JOIN user_addresses a ON o.address_id = a.address_id
    WHERE o.order_id = $order_id
");

$order = mysqli_fetch_assoc($order_query);

if (!$order) {
    die("Order not found");
}

// Get order items
$items_query = mysqli_query($conn, "
    SELECT oi.*, 
           p.product_name, 
           p.description as product_description, 
           p.product_img as product_image,
           oi.product_type
    FROM order_items oi
    LEFT JOIN farm_products p ON oi.product_id = p.product_id AND oi.product_type = 'farm'
    WHERE oi.order_id = $order_id
");

$items = [];
$subtotal = 0;

while ($item = mysqli_fetch_assoc($items_query)) {
    // Check if it's a farmer product
    $is_farmer = false;
    $product_name = $item['product_name'];
    $product_image = $item['product_image'] ?? '';
    $product_description = $item['product_description'] ?? '';
    $is_organic = false;
    
    if (empty($product_name)) {
        // Try to get from farmer_products
        $farmer_id = abs($item['product_id']);
        $farmer_query = mysqli_query($conn, "
            SELECT fp.product_name, fp.description, fp.product_images, fp.is_organic, f.farm_name
            FROM farmer_products fp
            LEFT JOIN farmers f ON fp.farmer_id = f.farmer_id
            WHERE fp.product_id = $farmer_id
        ");
        
        if ($farmer_query && mysqli_num_rows($farmer_query) > 0) {
            $farmer_product = mysqli_fetch_assoc($farmer_query);
            $product_name = $farmer_product['product_name'] ?? 'Farmer Product';
            $product_description = $farmer_product['description'] ?? '';
            $images = !empty($farmer_product['product_images']) ? json_decode($farmer_product['product_images'], true) : [];
            $product_image = !empty($images) && is_array($images) ? $images[0] : '';
            $is_farmer = true;
            $is_organic = $farmer_product['is_organic'] ?? false;
        }
    }
    
    $price = floatval($item['price'] ?? 0);
    $quantity = intval($item['quantity'] ?? 0);
    $item_total = $price * $quantity;
    $subtotal += $item_total;
    
    $items[] = [
        'name' => $product_name ?: 'Unknown Product',
        'description' => $product_description,
        'quantity' => $quantity,
        'price' => $price,
        'total' => $item_total,
        'image' => $product_image,
        'is_farmer' => $is_farmer,
        'is_organic' => $is_organic
    ];
}

$shipping = floatval($order['shipping_amount'] ?? 0);
$tax = floatval($order['tax_amount'] ?? 0);
$grand_total = floatval($order['grand_total'] ?? ($subtotal + $shipping + $tax));

$payment_methods = [
    'cod' => 'Cash on Delivery',
    'card' => 'Credit/Debit Card',
    'upi' => 'UPI',
    'netbanking' => 'Net Banking',
    'wallet' => 'Wallet'
];
$payment_method = $payment_methods[$order['payment_method']] ?? ucfirst($order['payment_method']);

$download = isset($_GET['download']) ? $_GET['download'] : 0;

// Function to display invoice HTML
function displayInvoiceHTML($order, $items, $subtotal, $shipping, $tax, $grand_total, $payment_method, $order_id, $download = 0) {
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice #<?php echo htmlspecialchars($order['order_number'] ?? 'N/A'); ?> - SmartFarm</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: <?php echo $download == 1 ? 'white' : '#f5f5f5'; ?>;
            padding: 40px;
        }
        
        .invoice-container {
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            <?php if($download != 1): ?>
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            <?php else: ?>
            border: 1px solid #e0e0e0;
            <?php endif; ?>
            overflow: hidden;
        }
        
        /* Header */
        .invoice-header {
            background: linear-gradient(135deg, #2e7d32, #1b5e20);
            color: white;
            padding: 30px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }
        
        .invoice-title h1 {
            font-size: 32px;
            margin-bottom: 5px;
        }
        
        .invoice-title p {
            opacity: 0.9;
            font-size: 14px;
        }
        
        .invoice-logo {
            font-size: 24px;
            font-weight: bold;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .invoice-logo i {
            color: #ffd700;
        }
        
        /* Body */
        .invoice-body {
            padding: 40px;
        }
        
        /* Info Grid */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 30px;
            margin-bottom: 40px;
        }
        
        .info-box {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 12px;
            border-left: 4px solid #2e7d32;
        }
        
        .info-box h3 {
            color: #2e7d32;
            margin-bottom: 15px;
            font-size: 18px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .info-box p {
            margin-bottom: 8px;
            color: #555;
            line-height: 1.5;
        }
        
        .info-box strong {
            color: #333;
            min-width: 100px;
            display: inline-block;
        }
        
        /* Table */
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin: 25px 0;
        }
        
        .items-table th {
            background: #e8f5e9;
            color: #2e7d32;
            padding: 14px 12px;
            text-align: left;
            font-weight: 600;
            font-size: 14px;
        }
        
        .items-table td {
            padding: 12px;
            border-bottom: 1px solid #eee;
            vertical-align: top;
        }
        
        .items-table .text-right {
            text-align: right;
        }
        
        .items-table .text-center {
            text-align: center;
        }
        
        .product-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .product-image {
            width: 50px;
            height: 50px;
            border-radius: 8px;
            background: #f0f0f0;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        
        .product-image i {
            font-size: 24px;
            color: #2e7d32;
        }
        
        .product-name {
            font-weight: 600;
            font-size: 15px;
            margin-bottom: 4px;
        }
        
        .product-meta {
            font-size: 11px;
            color: #888;
        }
        
        .organic-badge {
            background: #ff9800;
            color: white;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 10px;
            margin-left: 8px;
            display: inline-block;
        }
        
        .seller-badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 10px;
            margin-left: 5px;
        }
        
        .seller-farm {
            background: #e3f2fd;
            color: #1976d2;
        }
        
        .seller-farmer {
            background: #e8f5e9;
            color: #2e7d32;
        }
        
        /* Summary */
        .summary {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px dashed #e0e0e0;
        }
        
        .summary-table {
            width: 100%;
            max-width: 350px;
            margin-left: auto;
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .summary-label {
            color: #666;
            font-weight: 500;
        }
        
        .summary-value {
            font-weight: 600;
            color: #333;
        }
        
        .total-row {
            border-top: 2px solid #2e7d32;
            padding-top: 15px;
            margin-top: 5px;
        }
        
        .total-row .summary-label,
        .total-row .summary-value {
            font-size: 18px;
            font-weight: bold;
            color: #2e7d32;
        }
        
        /* Footer */
        .invoice-footer {
            background: #f8f9fa;
            padding: 20px 40px;
            text-align: center;
            border-top: 1px solid #eee;
            color: #666;
            font-size: 12px;
        }
        
        .invoice-footer p {
            margin: 5px 0;
        }
        
        /* Print Styles */
        @media print {
            body {
                background: white;
                padding: 0;
            }
            .invoice-container {
                box-shadow: none;
                border-radius: 0;
                border: none;
            }
            .no-print {
                display: none;
            }
        }
        
        /* Buttons */
        .btn-action {
            display: inline-block;
            background: #2e7d32;
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            margin: 10px 5px;
            font-weight: 600;
            border: none;
            cursor: pointer;
            font-size: 14px;
        }
        
        .btn-action:hover {
            background: #1b5e20;
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background: #666;
        }
        
        .btn-secondary:hover {
            background: #555;
        }
        
        .actions {
            text-align: center;
            padding: 20px;
            background: #f8f9fa;
            border-top: 1px solid #eee;
        }
    </style>
</head>
<body>
    <div class="invoice-container" id="invoice-content">
        <div class="invoice-header">
            <div class="invoice-title">
                <h1>INVOICE</h1>
                <p>#<?php echo htmlspecialchars($order['order_number'] ?? 'ORD-' . $order_id); ?></p>
            </div>
            <div class="invoice-logo">
                <i class="fas fa-seedling"></i>
                <span>Smart Farm</span>
            </div>
        </div>

        <div class="invoice-body">
            <!-- Customer & Order Info -->
            <div class="info-grid">
                <div class="info-box">
                    <h3><i class="fas fa-user"></i> Customer Details</h3>
                    <p><strong>Name:</strong> <?php echo htmlspecialchars($order['customer_name'] ?? 'N/A'); ?></p>
                    <p><strong>Phone:</strong> <?php echo htmlspecialchars($order['customer_phone'] ?? 'N/A'); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($order['customer_email'] ?? 'N/A'); ?></p>
                    <p><strong>Address:</strong> <?php echo nl2br(htmlspecialchars($order['address'] ?? 'Address not available')); ?></p>
                </div>
                <div class="info-box">
                    <h3><i class="fas fa-shopping-cart"></i> Order Details</h3>
                    <p><strong>Order Date:</strong> <?php echo date('d M Y, h:i A', strtotime($order['created_at'] ?? 'now')); ?></p>
                    <p><strong>Order Number:</strong> <?php echo htmlspecialchars($order['order_number'] ?? 'N/A'); ?></p>
                    <p><strong>Payment Method:</strong> <?php echo $payment_method; ?></p>
                    <p><strong>Payment Status:</strong> <?php echo ucfirst($order['payment_status'] ?? 'pending'); ?></p>
                    <p><strong>Order Status:</strong> <?php echo ucfirst($order['order_status'] ?? 'pending'); ?></p>
                </div>
            </div>

            <!-- Order Items -->
            <h3 style="color: #2e7d32; margin-bottom: 20px;"><i class="fas fa-box"></i> Order Items</h3>
            <table class="items-table">
                <thead>
                    <tr>
                        <th style="width: 45%;">Product</th>
                        <th style="width: 15%; text-align: right;">Unit Price</th>
                        <th style="width: 15%; text-align: center;">Quantity</th>
                        <th style="width: 25%; text-align: right;">Total</th>
                     </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                    <tr>
                        <td>
                            <div class="product-info">
                                <div class="product-image">
                                    <i class="fas fa-seedling"></i>
                                </div>
                                <div>
                                    <div class="product-name">
                                        <?php echo htmlspecialchars($item['name']); ?>
                                        <?php if ($item['is_organic']): ?>
                                            <span class="organic-badge">🌱 Organic</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="product-meta">
                                        <?php 
                                        $sellerType = $item['is_farmer'] ? 'Farmer\'s Market' : 'Smart Farm';
                                        $sellerClass = $item['is_farmer'] ? 'seller-farmer' : 'seller-farm';
                                        ?>
                                        <span class="seller-badge <?php echo $sellerClass; ?>">
                                            <?php echo $item['is_farmer'] ? '🚜' : '🏪'; ?> <?php echo $sellerType; ?>
                                        </span>
                                    </div>
                                    <?php if ($item['description']): ?>
                                        <div class="product-meta" style="margin-top: 5px; color: #999;">
                                            <?php echo htmlspecialchars(substr($item['description'], 0, 80)); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td class="text-right">₹<?php echo number_format($item['price'], 2); ?></td>
                        <td class="text-center"><?php echo $item['quantity']; ?></td>
                        <td class="text-right"><strong>₹<?php echo number_format($item['total'], 2); ?></strong></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <!-- Order Summary -->
            <div class="summary">
                <div class="summary-table">
                    <div class="summary-row">
                        <span class="summary-label">Subtotal</span>
                        <span class="summary-value">₹<?php echo number_format($subtotal, 2); ?></span>
                    </div>
                    <div class="summary-row">
                        <span class="summary-label">Shipping Charge</span>
                        <span class="summary-value">₹<?php echo number_format($shipping, 2); ?></span>
                    </div>
                    <div class="summary-row">
                        <span class="summary-label">GST (5%)</span>
                        <span class="summary-value">₹<?php echo number_format($tax, 2); ?></span>
                    </div>
                    <div class="summary-row total-row">
                        <span class="summary-label">Grand Total</span>
                        <span class="summary-value">₹<?php echo number_format($grand_total, 2); ?></span>
                    </div>
                </div>
            </div>

            <?php if (!empty($order['order_notes'])): ?>
            <div style="margin-top: 25px; padding: 12px; background: #fef3c7; border-radius: 8px; border-left: 3px solid #f57c00;">
                <strong style="color: #f57c00;">📝 Order Notes:</strong><br>
                <span style="font-size: 12px; color: #666;"><?php echo nl2br(htmlspecialchars($order['order_notes'])); ?></span>
            </div>
            <?php endif; ?>
        </div>

        <div class="invoice-footer">
            <p>Thank you for shopping with Smart Farm!</p>
            <p>For any queries, contact us at support@smartfarm.com | +91 98765 43210</p>
            <p style="margin-top: 8px;">This is a computer generated invoice - No signature required.</p>
        </div>
    </div>

    <div class="actions no-print">
        <button onclick="window.print()" class="btn-action">
            <i class="fas fa-print"></i> Print / Save as PDF
        </button>
        <?php if($download != 1): ?>
        <a href="?order_id=<?php echo $order_id; ?>&download=1" class="btn-action btn-secondary">
            <i class="fas fa-download"></i> Download PDF
        </a>
        <?php endif; ?>
        <a href="orders.php" class="btn-action btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Orders
        </a>
    </div>

    <?php if($download == 1): ?>
    <script>
        // Auto print when page loads for download
        window.onload = function() {
            setTimeout(function() {
                window.print();
            }, 500);
        };
    </script>
    <?php endif; ?>
</body>
</html>
    <?php
}

// Display the invoice
displayInvoiceHTML($order, $items, $subtotal, $shipping, $tax, $grand_total, $payment_method, $order_id, $download);
?>