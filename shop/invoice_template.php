<?php
// invoice_template.php - Clean template for download (no action buttons)
if(!isset($order) || !isset($items)) {
    exit;
}

// Reuse the same functions that are already defined in invoice.php
// But we need to make sure they're available
// These functions are already defined in the parent file
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice #<?php echo htmlspecialchars($order['order_number'] ?? 'N/A'); ?> - Smart Farm</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            padding: 40px;
            background: white;
        }

        .invoice-container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            border: 1px solid #eee;
        }

        .invoice-header {
            background: linear-gradient(135deg, #2e7d32, #1b5e20);
            color: white;
            padding: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .invoice-title h1 {
            font-size: 28px;
            margin-bottom: 5px;
        }

        .invoice-title p {
            opacity: 0.9;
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

        .invoice-body {
            padding: 40px;
        }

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
            color: #666;
        }

        .info-box strong {
            color: #333;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }

        th {
            background: #e8f5e9;
            color: #2e7d32;
            padding: 12px;
            text-align: left;
        }

        td {
            padding: 12px;
            border-bottom: 1px solid #eee;
        }

        .product-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .product-image {
            width: 50px;
            height: 50px;
            border-radius: 8px;
            overflow: hidden;
            background: #f5f5f5;
        }

        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .text-right {
            text-align: right;
        }

        .summary {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px dashed #eee;
        }

        .summary-row {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 10px;
        }

        .summary-label {
            width: 150px;
            color: #666;
        }

        .summary-value {
            width: 150px;
            font-weight: 600;
            color: #333;
            text-align: right;
        }

        .total-row {
            font-size: 20px;
            font-weight: bold;
            color: #2e7d32;
            margin-top: 10px;
            padding-top: 10px;
            border-top: 2px solid #eee;
        }

        .payment-status {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-paid {
            background: #e8f5e9;
            color: #2e7d32;
        }

        .status-pending {
            background: #fff3e0;
            color: #f57c00;
        }

        .invoice-footer {
            background: #f8f9fa;
            padding: 20px 40px;
            text-align: center;
            color: #666;
            border-top: 1px solid #eee;
        }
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
            <!-- Customer & Order Info -->
            <div class="info-grid">
                <div class="info-box">
                    <h3><i class="fas fa-user"></i> Customer Details</h3>
                    <p><strong>Name:</strong> <?php echo htmlspecialchars($customer_name ?? 'N/A'); ?></p>
                    <p><strong>Phone:</strong> <?php echo htmlspecialchars($customer_phone ?? 'N/A'); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($customer_email ?? 'N/A'); ?></p>
                    <p><strong>Address:</strong> <?php echo nl2br(htmlspecialchars($formatted_address ?? 'Address not available')); ?></p>
                </div>

                <div class="info-box">
                    <h3><i class="fas fa-shopping-cart"></i> Order Details</h3>
                    <p><strong>Order Date:</strong> <?php echo isset($order['created_at']) ? date('d M Y, h:i A', strtotime($order['created_at'])) : 'N/A'; ?></p>
                    <p><strong>Payment Method:</strong> 
                        <?php 
                        $methods = [
                            'cod' => 'Cash on Delivery',
                            'card' => 'Credit/Debit Card',
                            'upi' => 'UPI',
                            'netbanking' => 'Net Banking',
                            'wallet' => 'Wallet'
                        ];
                        echo isset($order['payment_method']) ? ($methods[$order['payment_method']] ?? ucfirst($order['payment_method'])) : 'N/A';
                        ?>
                    </p>
                    <p><strong>Payment Status:</strong> 
                        <span class="payment-status status-<?php echo isset($order['payment_status']) ? $order['payment_status'] : 'pending'; ?>">
                            <?php echo isset($order['payment_status']) ? ucfirst($order['payment_status']) : 'Pending'; ?>
                        </span>
                    </p>
                </div>
            </div>

            <!-- Farmer/Seller Info (if applicable) -->
            <?php if($type == 'farmer' && isset($order['farm_name'])): ?>
            <div class="info-box" style="margin-bottom: 30px;">
                <h3><i class="fas fa-tractor"></i> Seller Details</h3>
                <p><strong>Farm Name:</strong> <?php echo htmlspecialchars($order['farm_name']); ?></p>
                <p><strong>Contact:</strong> <?php echo htmlspecialchars($order['farm_phone'] ?? 'N/A'); ?></p>
                <p><strong>Address:</strong> <?php echo htmlspecialchars(($order['farm_address'] ?? '') . ', ' . ($order['farm_city'] ?? '') . ', ' . ($order['farm_state'] ?? '')); ?></p>
            </div>
            <?php endif; ?>

            <!-- Order Items -->
            <h3 style="color: #2e7d32; margin-bottom: 20px;"><i class="fas fa-box"></i> Order Items</h3>
            <table>
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th class="text-right">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    mysqli_data_seek($items, 0);
                    $subtotal = 0;
                    while($item = mysqli_fetch_assoc($items)): 
                        $unit_price = getUnitPrice($item);
                        $quantity = isset($item['quantity']) ? (int)$item['quantity'] : 0;
                        $item_total = $unit_price * $quantity;
                        $subtotal += $item_total;
                        
                        $product_name = isset($item['product_name']) ? $item['product_name'] : (isset($item['product_details']) ? 'Product' : 'Product');
                    ?>
                    <tr>
                        <td>
                            <div class="product-info">
                                <div class="product-image">
                                    <?php if($type == 'farmer'): ?>
                                        <?php 
                                        $details = json_decode($item['product_details'] ?? '{}', true);
                                        $images = json_decode($details['product_images'] ?? '[]', true);
                                        $image = !empty($images) ? $images[0] : null;
                                        ?>
                                        <?php if($image && file_exists("../uploads/products/" . $image)): ?>
                                            <img src="../uploads/products/<?php echo htmlspecialchars($image); ?>" alt="<?php echo htmlspecialchars($product_name); ?>">
                                        <?php else: ?>
                                            <div class="no-image"><i class="fas fa-seedling"></i></div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <?php if(isset($item['product_img']) && file_exists("../uploads/products/" . basename($item['product_img']))): ?>
                                            <img src="../uploads/products/<?php echo htmlspecialchars(basename($item['product_img'])); ?>" alt="<?php echo htmlspecialchars($product_name); ?>">
                                        <?php else: ?>
                                            <div class="no-image"><i class="fas fa-seedling"></i></div>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <strong><?php echo htmlspecialchars($product_name); ?></strong>
                                </div>
                            </div>
                        </td>
                        <td>₹<?php echo number_format($unit_price, 2); ?></td>
                        <td><?php echo $quantity; ?></td>
                        <td class="text-right">₹<?php echo number_format($item_total, 2); ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>

            <!-- Order Summary -->
            <div class="summary">
                <div class="summary-row">
                    <span class="summary-label">Subtotal:</span>
                    <span class="summary-value">₹<?php echo number_format($subtotal, 2); ?></span>
                </div>
                <div class="summary-row">
                    <span class="summary-label">Shipping:</span>
                    <span class="summary-value">₹<?php echo number_format($order['shipping_amount'] ?? 0, 2); ?></span>
                </div>
                <div class="summary-row">
                    <span class="summary-label">Tax (GST):</span>
                    <span class="summary-value">₹<?php echo number_format($order['tax_amount'] ?? 0, 2); ?></span>
                </div>
                <div class="summary-row total-row">
                    <span class="summary-label">Total Amount:</span>
                    <span class="summary-value">₹<?php echo number_format(isset($order['grand_total']) ? $order['grand_total'] : $subtotal, 2); ?></span>
                </div>
            </div>
        </div>

        <div class="invoice-footer">
            <p>Thank you for shopping with Smart Farm!</p>
            <p style="font-size: 12px; margin-top: 10px;">This is a computer generated invoice, no signature required.</p>
        </div>
    </div>
</body>
</html>