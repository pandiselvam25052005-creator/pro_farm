<?php
session_start();
include_once "../database/db.php";

// Set page title for header
$page_title = "Order Details";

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
        // Refresh page to show updated status
        header("Location: order_details.php?id=" . $order_id);
        exit;
    } else {
        $error = "Failed to update status: " . mysqli_error($conn);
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
        // Refresh page to show updated status
        header("Location: order_details.php?id=" . $order_id);
        exit;
    } else {
        $error = "Failed to update payment: " . mysqli_error($conn);
    }
}

/* ===============================
   DELETE ORDER
================================*/
if(isset($_POST['delete_order'])){
    $order_id = intval($_POST['order_id']);
    mysqli_query($conn, "DELETE FROM order_items WHERE order_id = $order_id");
    if(mysqli_query($conn, "DELETE FROM orders WHERE order_id = $order_id")) {
        header("Location: orders.php?deleted=1");
        exit;
    } else {
        $error = "Failed to delete order: " . mysqli_error($conn);
    }
}

$order_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$order_id) {
    header("Location: orders.php");
    exit;
}

// Get order details
$order_query = "
    SELECT o.*, u.full_name as customer_name, u.email, u.phone,
           CONCAT(a.address_line1, ', ', a.city, ', ', a.state, ' - ', a.pincode) as address,
           a.full_name as address_name, a.phone as address_phone, a.address_type
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.user_id
    LEFT JOIN user_addresses a ON o.address_id = a.address_id
    WHERE o.order_id = ?
";
$stmt = mysqli_prepare($conn, $order_query);
mysqli_stmt_bind_param($stmt, "i", $order_id);
mysqli_stmt_execute($stmt);
$order_result = mysqli_stmt_get_result($stmt);
$order = mysqli_fetch_assoc($order_result);

if (!$order) {
    header("Location: orders.php");
    exit;
}

// Get order items with complete farmer details
$items_query = "
    SELECT 
        oi.*,
        CASE 
            WHEN oi.product_type = 'farmer' THEN 'farmer'
            WHEN oi.product_type = 'farm' THEN 'farm'
            ELSE 'unknown'
        END as type,
        fp.farmer_id,
        f.farm_name,
        f.farm_phone,
        f.farm_city,
        f.farm_state,
        f.email as farmer_email,
        f.is_verified as farmer_verified,
        f.farm_size,
        f.farm_size_unit,
        f.farming_type,
        f.experience_years,
        fp.product_images,
        fp.quantity_unit,
        fp.is_organic
    FROM order_items oi
    LEFT JOIN farmer_products fp ON oi.product_id = ABS(oi.product_id) AND oi.product_type = 'farmer'
    LEFT JOIN farmers f ON fp.farmer_id = f.farmer_id
    WHERE oi.order_id = ?
    ORDER BY 
        CASE 
            WHEN oi.product_type = 'farmer' THEN 1 
            ELSE 2 
        END,
        oi.product_name
";

$stmt = mysqli_prepare($conn, $items_query);
mysqli_stmt_bind_param($stmt, "i", $order_id);
mysqli_stmt_execute($stmt);
$items_result = mysqli_stmt_get_result($stmt);

$farmer_items = [];
$farm_items = [];

while ($item = mysqli_fetch_assoc($items_result)) {
    $images = !empty($item['product_images']) ? json_decode($item['product_images'], true) : [];
    $image_url = !empty($images) && is_array($images) ? $images[0] : null;
    
    $product_data = [
        'order_item_id' => $item['order_item_id'],
        'product_id' => abs($item['product_id']),
        'product_name' => $item['product_name'],
        'quantity' => $item['quantity'],
        'price' => $item['price'],
        'subtotal' => $item['subtotal'],
        'product_type' => $item['type'],
        'image_url' => $image_url,
        'quantity_unit' => $item['quantity_unit'] ?? ($item['type'] == 'farmer' ? 'kg' : 'units'),
        'is_organic' => $item['is_organic'] ?? 0,
        'seller' => $item['type'] == 'farmer' ? ($item['farm_name'] ?? 'Local Farmer') : 'SmartFarm'
    ];
    
    // Add farmer details only for farmer products
    if ($item['type'] == 'farmer' && !empty($item['farmer_id'])) {
        $product_data['farmer_id'] = intval($item['farmer_id']);
        $product_data['farm_name'] = $item['farm_name'] ?? 'N/A';
        $product_data['farm_phone'] = $item['farm_phone'] ?? 'N/A';
        $product_data['farm_city'] = $item['farm_city'] ?? '';
        $product_data['farm_state'] = $item['farm_state'] ?? '';
        $product_data['farmer_contact'] = $item['farm_name'] ?? 'N/A';
        $product_data['farmer_email'] = $item['farmer_email'] ?? '';
        $product_data['farmer_verified'] = $item['farmer_verified'] ?? 0;
        $product_data['farm_size'] = $item['farm_size'] ?? '';
        $product_data['farm_size_unit'] = $item['farm_size_unit'] ?? 'acres';
        $product_data['farming_type'] = $item['farming_type'] ?? '';
        $product_data['experience_years'] = $item['experience_years'] ?? 0;
        $farmer_items[] = $product_data;
    } else {
        $farm_items[] = $product_data;
    }
}

// Calculate totals
$subtotal = $order['total_amount'];
$shipping = $order['shipping_amount'];
$tax = $order['tax_amount'];
$grand_total = $order['grand_total'];

// Include header
include 'components/header.php';

// Include sidebar
include 'components/sidebar.php';
?>

<main class="main-content">
    <div class="top-header">
        <div class="header-title">
            <h1>
                <i class="bx bx-package"></i>
                Order Details #<?php echo $order['order_id']; ?>
                <span class="status-badge status-<?php echo strtolower($order['order_status']); ?>">
                    <?php echo ucfirst($order['order_status']); ?>
                </span>
            </h1>
            <p>View and manage order information</p>
        </div>
        
        <div class="header-actions">
            <a href="orders.php" class="back-btn">
                <i class="bx bx-arrow-back"></i> Back to Orders
            </a>
            <div class="user-profile">
                <i class='bx bx-user-circle'></i>
                <span>Administrator</span>
            </div>
        </div>
    </div>

    <?php if(isset($success)): ?>
    <div class="alert alert-success">
        <i class='bx bx-check-circle'></i> <?php echo $success; ?>
    </div>
    <?php endif; ?>
    
    <?php if(isset($error)): ?>
    <div class="alert alert-error">
        <i class='bx bx-error-circle'></i> <?php echo $error; ?>
    </div>
    <?php endif; ?>

    <!-- Action Buttons Section -->
    <div class="action-buttons-container">
        <!-- Update Status Card -->
        <div class="action-card">
            <h4><i class="fas fa-truck"></i> Update Order Status</h4>
            <form method="post">
                <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                <select name="status" class="action-select">
                    <option value="pending" <?php echo strtolower($order['order_status']) == 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="processing" <?php echo strtolower($order['order_status']) == 'processing' ? 'selected' : ''; ?>>Processing</option>
                    <option value="shipped" <?php echo strtolower($order['order_status']) == 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                    <option value="delivered" <?php echo strtolower($order['order_status']) == 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                    <option value="cancelled" <?php echo strtolower($order['order_status']) == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                </select>
                <button type="submit" name="update_status" class="action-btn-sm btn-status-sm">
                    <i class="fas fa-save"></i> Update Status
                </button>
            </form>
        </div>

        <!-- Update Payment Card -->
        <div class="action-card">
            <h4><i class="fas fa-credit-card"></i> Update Payment Status</h4>
            <form method="post">
                <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                <select name="payment_status" class="action-select">
                    <option value="pending" <?php echo strtolower($order['payment_status']) == 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="completed" <?php echo strtolower($order['payment_status']) == 'completed' ? 'selected' : ''; ?>>Completed</option>
                    <option value="failed" <?php echo strtolower($order['payment_status']) == 'failed' ? 'selected' : ''; ?>>Failed</option>
                </select>
                <button type="submit" name="update_payment" class="action-btn-sm btn-payment-sm">
                    <i class="fas fa-save"></i> Update Payment
                </button>
            </form>
        </div>

        <!-- Invoice Card -->
        <div class="action-card">
            <h4><i class="fas fa-file-invoice"></i> Generate Invoice</h4>
            <a href="generate_invoice.php?order_id=<?php echo $order['order_id']; ?>&download=1" target="_blank" class="action-btn-sm btn-invoice-sm">
                <i class="fas fa-download"></i> Download Invoice
            </a>
        </div>

        <!-- Delete Order Card -->
        <div class="action-card">
            <h4><i class="fas fa-trash"></i> Delete Order</h4>
            <form method="post" onsubmit="return confirm('Are you sure you want to delete this order? This action cannot be undone.');">
                <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                <button type="submit" name="delete_order" class="action-btn-sm btn-delete-sm">
                    <i class="fas fa-trash-alt"></i> Delete Order
                </button>
            </form>
        </div>
    </div>

    <!-- Customer Information -->
    <div class="info-card">
        <h3><i class="bx bx-user"></i> Customer Information</h3>
        <div class="info-grid">
            <div class="info-item">
                <i class="bx bx-user-circle"></i>
                <div>
                    <div class="label">Full Name</div>
                    <div class="value"><?php echo htmlspecialchars($order['customer_name'] ?? 'N/A'); ?></div>
                </div>
            </div>
            <div class="info-item">
                <i class="bx bx-envelope"></i>
                <div>
                    <div class="label">Email</div>
                    <div class="value"><?php echo htmlspecialchars($order['email'] ?? 'N/A'); ?></div>
                </div>
            </div>
            <div class="info-item">
                <i class="bx bx-phone"></i>
                <div>
                    <div class="label">Phone</div>
                    <div class="value"><?php echo htmlspecialchars($order['phone'] ?? 'N/A'); ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Shipping Address -->
    <div class="info-card">
        <h3><i class="bx bx-map"></i> Shipping Address</h3>
        <div class="info-grid">
            <div class="info-item">
                <i class="bx bx-location-plus"></i>
                <div>
                    <div class="label">Address</div>
                    <div class="value"><?php echo nl2br(htmlspecialchars($order['address'] ?? 'Address not available')); ?></div>
                </div>
            </div>
            <?php if($order['address_type']): ?>
            <div class="info-item">
                <i class="bx bx-home"></i>
                <div>
                    <div class="label">Address Type</div>
                    <div class="value"><?php echo ucfirst($order['address_type']); ?></div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Order Information -->
    <div class="info-card">
        <h3><i class="bx bx-calendar"></i> Order Information</h3>
        <div class="info-grid">
            <div class="info-item">
                <i class="bx bx-hash"></i>
                <div>
                    <div class="label">Order Number</div>
                    <div class="value"><?php echo htmlspecialchars($order['order_number']); ?></div>
                </div>
            </div>
            <div class="info-item">
                <i class="bx bx-calendar"></i>
                <div>
                    <div class="label">Order Date</div>
                    <div class="value"><?php echo date('d M Y, h:i A', strtotime($order['created_at'])); ?></div>
                </div>
            </div>
            <div class="info-item">
                <i class="bx bx-credit-card"></i>
                <div>
                    <div class="label">Payment Method</div>
                    <div class="value"><?php echo ucfirst($order['payment_method']); ?></div>
                </div>
            </div>
            <div class="info-item">
                <i class="bx bx-money"></i>
                <div>
                    <div class="label">Payment Status</div>
                    <div class="value">
                        <span class="payment-badge payment-<?php echo strtolower($order['payment_status']); ?>">
                            <?php echo ucfirst($order['payment_status']); ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Products Section -->
    <h3 style="margin: 20px 0 15px 0; color: var(--dark);">
        <i class="bx bx-box"></i> Products Ordered (<?php echo count($farmer_items) + count($farm_items); ?> items)
    </h3>

    <?php if(!empty($farmer_items)): ?>
        <div class="section-header">
            <i class="fas fa-tractor"></i> Farmer Products (<?php echo count($farmer_items); ?>)
        </div>
        
        <?php foreach($farmer_items as $item): 
            $verificationStatus = $item['farmer_verified'] == 1 ? 
                '<span class="verified-badge"><i class="fas fa-check-circle"></i> Verified</span>' : 
                '<span class="pending-badge"><i class="fas fa-clock"></i> Pending Verification</span>';
        ?>
            <div class="farmer-product-card">
                <div style="display: flex; gap: 20px; flex-wrap: wrap;">
                    <div style="width:100px; height:100px; background:#f0f0f0; border-radius:10px; display:flex; align-items:center; justify-content:center; overflow:hidden;">
                        <?php if($item['image_url'] && file_exists("../uploads/products/" . $item['image_url'])): ?>
                            <img src="../uploads/products/<?php echo $item['image_url']; ?>" style="width:100px; height:100px; object-fit:cover;">
                        <?php else: ?>
                            <i class="bx bx-package" style="font-size:50px; color:#94a3b8;"></i>
                        <?php endif; ?>
                    </div>
                    <div style="flex: 1;">
                        <h3 style="font-size: 18px; margin-bottom: 8px;">
                            <?php echo htmlspecialchars($item['product_name']); ?>
                            <?php if($item['is_organic']): ?>
                                <span style="background:#ff9800; color:white; padding:3px 12px; border-radius:20px; font-size:11px; margin-left:10px;">Organic</span>
                            <?php endif; ?>
                        </h3>
                        <div style="display: flex; gap: 20px; flex-wrap: wrap; margin-bottom: 15px;">
                            <span><i class="bx bx-cube"></i> Quantity: <?php echo $item['quantity']; ?> <?php echo $item['quantity_unit']; ?></span>
                            <span><i class="bx bx-rupee"></i> Price: ₹<?php echo number_format($item['price'], 2); ?></span>
                            <span><i class="bx bx-calculator"></i> Total: ₹<?php echo number_format($item['subtotal'], 2); ?></span>
                        </div>
                        
                        <!-- Farmer Details -->
                        <div style="background: #f8f9fa; padding: 15px; border-radius: 10px;">
                            <h4 style="color: #4CAF50; margin-bottom: 12px;">
                                <i class="fas fa-tractor"></i> Farmer Information
                            </h4>
                            <div class="farmer-info-grid">
                                <div class="farmer-info-item">
                                    <i class="fas fa-store"></i>
                                    <span><strong>Farm Name:</strong> <?php echo htmlspecialchars($item['farm_name']); ?></span>
                                </div>
                                <div class="farmer-info-item">
                                    <i class="fas fa-user"></i>
                                    <span><strong>Contact Person:</strong> <?php echo htmlspecialchars($item['farmer_contact']); ?></span>
                                </div>
                                <div class="farmer-info-item">
                                    <i class="fas fa-phone"></i>
                                    <span><strong>Phone:</strong> <?php echo htmlspecialchars($item['farm_phone']); ?></span>
                                </div>
                                <div class="farmer-info-item">
                                    <i class="fas fa-envelope"></i>
                                    <span><strong>Email:</strong> <?php echo htmlspecialchars($item['farmer_email'] ?: 'N/A'); ?></span>
                                </div>
                                <div class="farmer-info-item">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <span><strong>Location:</strong> <?php echo htmlspecialchars($item['farm_city']); ?> <?php echo $item['farm_state'] ? ', ' . htmlspecialchars($item['farm_state']) : ''; ?></span>
                                </div>
                                <?php if($item['farm_size']): ?>
                                <div class="farmer-info-item">
                                    <i class="fas fa-chart-line"></i>
                                    <span><strong>Farm Size:</strong> <?php echo htmlspecialchars($item['farm_size']); ?> <?php echo htmlspecialchars($item['farm_size_unit']); ?></span>
                                </div>
                                <?php endif; ?>
                                <?php if($item['farming_type']): ?>
                                <div class="farmer-info-item">
                                    <i class="fas fa-leaf"></i>
                                    <span><strong>Farming Type:</strong> <?php echo htmlspecialchars($item['farming_type']); ?></span>
                                </div>
                                <?php endif; ?>
                                <?php if($item['experience_years']): ?>
                                <div class="farmer-info-item">
                                    <i class="fas fa-calendar-alt"></i>
                                    <span><strong>Experience:</strong> <?php echo $item['experience_years']; ?> years</span>
                                </div>
                                <?php endif; ?>
                                <div class="farmer-info-item">
                                    <i class="fas fa-check-circle"></i>
                                    <span><strong>Verification:</strong> <?php echo $verificationStatus; ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <?php if(!empty($farm_items)): ?>
        <div class="section-header farm" style="margin-top: 20px;">
            <i class="fas fa-store"></i> SmartFarm Products (<?php echo count($farm_items); ?>)
        </div>
        
        <?php foreach($farm_items as $item): ?>
            <div class="farm-product-card">
                <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                    <div style="width:80px; height:80px; background:#f0f0f0; border-radius:8px; display:flex; align-items:center; justify-content:center; overflow:hidden;">
                        <?php if($item['image_url'] && file_exists("../uploads/products/" . $item['image_url'])): ?>
                            <img src="../uploads/products/<?php echo $item['image_url']; ?>" style="width:80px; height:80px; object-fit:cover;">
                        <?php else: ?>
                            <i class="bx bx-package" style="font-size:40px; color:#94a3b8;"></i>
                        <?php endif; ?>
                    </div>
                    <div style="flex: 1;">
                        <h4 style="font-size: 16px; margin-bottom: 8px;"><?php echo htmlspecialchars($item['product_name']); ?></h4>
                        <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                            <span><i class="fas fa-store" style="color: #2196F3;"></i> Seller: <?php echo htmlspecialchars($item['seller']); ?></span>
                            <span><i class="bx bx-cube"></i> Quantity: <?php echo $item['quantity']; ?> <?php echo $item['quantity_unit']; ?></span>
                            <span><i class="bx bx-rupee"></i> Price: ₹<?php echo number_format($item['price'], 2); ?></span>
                            <span><i class="bx bx-calculator"></i> Total: ₹<?php echo number_format($item['subtotal'], 2); ?></span>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <!-- Order Summary -->
    <div class="order-summary">
        <h3 style="margin-bottom: 15px;"><i class="bx bx-calculator"></i> Order Summary</h3>
        <table class="summary-table">
            <tr>
                <td>Subtotal</td>
                <td>₹<?php echo number_format($subtotal, 2); ?></td>
            </tr>
            <tr>
                <td>Shipping Charge</td>
                <td>₹<?php echo number_format($shipping, 2); ?></td>
            </tr>
            <tr>
                <td>Tax (GST)</td>
                <td>₹<?php echo number_format($tax, 2); ?></td>
            </tr>
            <tr class="total-row">
                <td><strong>Grand Total</strong></td>
                <td><strong>₹<?php echo number_format($grand_total, 2); ?></strong></td>
            </tr>
        </table>
        <?php if($order['order_notes']): ?>
            <div style="margin-top: 20px; padding: 15px; background: #fef3c7; border-radius: 8px;">
                <strong><i class="bx bx-note"></i> Order Notes:</strong><br>
                <?php echo nl2br(htmlspecialchars($order['order_notes'])); ?>
            </div>
        <?php endif; ?>
    </div>
</main>

<style>
    /* Order Details specific styles */
    .back-btn {
        background: #64748b;
        color: white;
        padding: 10px 20px;
        border-radius: 8px;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.3s;
    }

    .back-btn:hover {
        background: #1e293b;
        transform: translateX(-5px);
    }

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

    /* Action Buttons Container */
    .action-buttons-container {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
        margin-bottom: 25px;
    }

    .action-card {
        background: white;
        border-radius: 12px;
        padding: 20px;
        text-align: center;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        border: 1px solid #e2e8f0;
        transition: all 0.3s ease;
    }

    .action-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    }

    .action-card h4 {
        margin-bottom: 15px;
        color: #1e293b;
        font-size: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }

    .action-select {
        width: 100%;
        padding: 8px 12px;
        border: 2px solid #e2e8f0;
        border-radius: 8px;
        font-size: 13px;
        margin-bottom: 10px;
        transition: all 0.3s;
    }

    .action-select:focus {
        border-color: #2e7d32;
        outline: none;
    }

    .action-btn-sm {
        width: 100%;
        padding: 8px 12px;
        border: none;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
    }

    .btn-status-sm { background: #2e7d32; color: white; }
    .btn-payment-sm { background: #6366f1; color: white; }
    .btn-invoice-sm { background: #f97316; color: white; }
    .btn-delete-sm { background: #f44336; color: white; }

    .btn-status-sm:hover, .btn-payment-sm:hover, .btn-invoice-sm:hover, .btn-delete-sm:hover {
        opacity: 0.85;
        transform: translateY(-2px);
    }

    .info-card {
        background: white;
        border-radius: 12px;
        padding: 24px;
        margin-bottom: 25px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        border: 1px solid #e2e8f0;
    }

    .info-card h3 {
        color: #2e7d32;
        margin-bottom: 20px;
        padding-bottom: 12px;
        border-bottom: 2px solid #e2e8f0;
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 18px;
    }

    .info-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 15px;
    }

    .info-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px;
        background: #f8fafc;
        border-radius: 8px;
        transition: all 0.3s;
    }

    .info-item:hover {
        background: #f1f5f9;
        transform: translateX(5px);
    }

    .info-item i {
        width: 40px;
        height: 40px;
        background: white;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #2e7d32;
        font-size: 18px;
    }

    .info-item .label {
        font-size: 11px;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 4px;
    }

    .info-item .value {
        font-size: 15px;
        font-weight: 600;
        color: #1e293b;
    }

    .status-badge {
        display: inline-block;
        padding: 6px 15px;
        border-radius: 30px;
        font-size: 13px;
        font-weight: 600;
    }
    
    .status-pending { background: #fff3e0; color: #f57c00; }
    .status-processing { background: #e3f2fd; color: #1976d2; }
    .status-shipped { background: #ede7f6; color: #673ab7; }
    .status-delivered { background: #e8f5e9; color: #2e7d32; }
    .status-cancelled { background: #ffebee; color: #c62828; }

    .payment-badge {
        display: inline-block;
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
    }
    
    .payment-completed { background: #e8f5e9; color: #2e7d32; }
    .payment-pending { background: #fff3e0; color: #f57c00; }
    .payment-failed { background: #ffebee; color: #c62828; }

    .section-header {
        background: #4CAF50;
        color: white;
        padding: 12px 20px;
        border-radius: 10px;
        margin-bottom: 20px;
        display: inline-block;
        font-weight: 600;
    }

    .section-header.farm {
        background: #2196F3;
    }

    .farmer-product-card {
        border: 1px solid #e2e8f0;
        border-left: 4px solid #4CAF50;
        margin-bottom: 20px;
        background: white;
        border-radius: 12px;
        padding: 20px;
        transition: all 0.3s ease;
    }

    .farmer-product-card:hover {
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        transform: translateY(-2px);
    }

    .farm-product-card {
        border: 1px solid #e2e8f0;
        border-left: 4px solid #2196F3;
        margin-bottom: 15px;
        background: white;
        border-radius: 12px;
        padding: 15px;
        transition: all 0.3s ease;
    }

    .farm-product-card:hover {
        box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        transform: translateX(5px);
    }

    .farmer-info-grid {
        background: #f8f9fa;
        padding: 15px;
        border-radius: 10px;
        margin-top: 10px;
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 12px;
    }

    .farmer-info-item {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 13px;
    }

    .farmer-info-item i {
        width: 22px;
        color: #4CAF50;
    }

    .verified-badge {
        color: #4CAF50;
        font-weight: 600;
    }

    .pending-badge {
        color: #ff9800;
        font-weight: 600;
    }

    .order-summary {
        background: white;
        border-radius: 12px;
        padding: 24px;
        margin-top: 25px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        border: 1px solid #e2e8f0;
    }

    .summary-table {
        width: 100%;
        max-width: 400px;
        margin-left: auto;
    }

    .summary-table tr td {
        padding: 10px;
    }

    .summary-table tr td:last-child {
        text-align: right;
        font-weight: 600;
    }

    .total-row {
        border-top: 2px solid #e2e8f0;
        font-size: 18px;
        font-weight: 700;
        color: #2e7d32;
    }

    @media (max-width: 768px) {
        .action-buttons-container {
            grid-template-columns: 1fr;
        }
        
        .info-grid {
            grid-template-columns: 1fr;
        }
        
        .farmer-info-grid {
            grid-template-columns: 1fr;
        }
        
        .summary-table {
            max-width: 100%;
        }
        
        .top-header {
            flex-direction: column;
            text-align: center;
        }
        
        .header-actions {
            width: 100%;
            justify-content: center;
        }
    }

    @media (max-width: 480px) {
        .farmer-product-card > div,
        .farm-product-card > div {
            flex-direction: column;
            text-align: center;
        }
        
        .farmer-product-card > div > div:first-child {
            margin: 0 auto;
        }
        
        .info-item {
            flex-direction: column;
            text-align: center;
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
</script>

<?php
// Close body and html tags
?>
</body>
</html>