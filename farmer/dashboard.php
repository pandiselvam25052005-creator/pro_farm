<?php
session_start();
include_once "../database/db.php";

// Check if farmer is logged in
if(!isset($_SESSION['farmer_id'])) {
    header("Location: login.php");
    exit;
}

$farmer_id = $_SESSION['farmer_id'];

// Check verification status
$query = "SELECT is_verified FROM farmers WHERE farmer_id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $farmer_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if(mysqli_num_rows($result) == 0) {
    session_destroy();
    header("Location: login.php");
    exit;
}

$farmer = mysqli_fetch_assoc($result);

// Handle verification status
if($farmer['is_verified'] == 0) {
    header("Location: pending_verification.php");
    exit;
} elseif($farmer['is_verified'] == 2) {
    header("Location: verification_rejected.php");
    exit;
}

// Get farmer details
$query = "SELECT * FROM farmers WHERE farmer_id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $farmer_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$farmer = mysqli_fetch_assoc($result);

// Get statistics
$products_query = "SELECT COUNT(*) as total FROM farmer_products WHERE farmer_id = ?";
$stmt = mysqli_prepare($conn, $products_query);
mysqli_stmt_bind_param($stmt, "i", $farmer_id);
mysqli_stmt_execute($stmt);
$products_result = mysqli_stmt_get_result($stmt);
$total_products = mysqli_fetch_assoc($products_result)['total'];

$available_query = "SELECT COUNT(*) as total FROM farmer_products WHERE farmer_id = ? AND status = 'available'";
$stmt = mysqli_prepare($conn, $available_query);
mysqli_stmt_bind_param($stmt, "i", $farmer_id);
mysqli_stmt_execute($stmt);
$available_result = mysqli_stmt_get_result($stmt);
$available_products = mysqli_fetch_assoc($available_result)['total'];

$low_stock_query = "SELECT COUNT(*) as total FROM farmer_products WHERE farmer_id = ? AND quantity_available < 10 AND status = 'available'";
$stmt = mysqli_prepare($conn, $low_stock_query);
mysqli_stmt_bind_param($stmt, "i", $farmer_id);
mysqli_stmt_execute($stmt);
$low_stock_result = mysqli_stmt_get_result($stmt);
$low_stock_products = mysqli_fetch_assoc($low_stock_result)['total'];

$recent_products_query = "SELECT * FROM farmer_products WHERE farmer_id = ? ORDER BY created_at DESC LIMIT 5";
$stmt = mysqli_prepare($conn, $recent_products_query);
mysqli_stmt_bind_param($stmt, "i", $farmer_id);
mysqli_stmt_execute($stmt);
$recent_products = mysqli_stmt_get_result($stmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Farmer Dashboard - SmartFarm</title>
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
            --text-dark: #333;
            --text-light: #666;
            --bg-light: #f5f5f5;
            --white: #fff;
            --shadow: 0 2px 10px rgba(0,0,0,0.1);
            --shadow-hover: 0 5px 20px rgba(0,0,0,0.15);
        }

        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #e9f0e9 100%);
        }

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

        .logout-btn {
            background: rgba(255,255,255,0.2);
            color: white;
            padding: 8px 20px;
            border-radius: 40px;
            text-decoration: none;
            transition: 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
        }

        .logout-btn:hover {
            background: var(--danger);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(244,67,54,0.3);
        }

        .main-container {
            max-width: 1400px;
            margin: 30px auto;
            padding: 0 30px;
        }

        .welcome-banner {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }

        .welcome-text h1 {
            font-size: 28px;
            margin-bottom: 10px;
        }

        .welcome-text p {
            opacity: 0.9;
        }

        .verification-badge {
            background: var(--accent);
            color: white;
            padding: 10px 25px;
            border-radius: 40px;
            font-weight: 600;
        }

        .verification-badge.verified {
            background: var(--success);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 25px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: var(--shadow);
            transition: 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-hover);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            background: var(--primary-light);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 15px;
        }

        .stat-icon i {
            font-size: 30px;
            color: var(--primary);
        }

        .stat-value {
            font-size: 32px;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 5px;
        }

        .stat-label {
            color: var(--text-light);
            font-size: 14px;
        }

        .section-title {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .section-title h2 {
            color: var(--primary-dark);
            font-size: 22px;
        }

        .farm-info {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: var(--shadow);
            margin-bottom: 40px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 25px;
            margin-top: 20px;
        }

        .info-item {
            padding: 15px;
            background: var(--bg-light);
            border-radius: 10px;
        }

        .info-label {
            color: var(--text-light);
            font-size: 13px;
            margin-bottom: 5px;
        }

        .info-value {
            font-size: 16px;
            font-weight: 600;
            color: var(--text-dark);
        }

        .products-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 20px;
            margin-bottom: 40px;
        }

        .product-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: 0.3s;
            cursor: pointer;
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-hover);
        }

        .product-image {
            height: 150px;
            background: var(--bg-light);
            position: relative;
            overflow: hidden;
        }

        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }

        .product-card:hover .product-image img {
            transform: scale(1.1);
        }

        .product-image .no-image {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #e0e0e0, #f5f5f5);
        }

        .product-image .no-image i {
            font-size: 50px;
            color: #999;
        }

        .product-details {
            padding: 15px;
        }

        .product-name {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 8px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .product-price {
            color: var(--primary);
            font-weight: 700;
            font-size: 18px;
        }

        .product-stock {
            font-size: 13px;
            color: var(--text-light);
            margin-top: 5px;
        }

        .product-stock.low-stock {
            color: var(--danger);
            font-weight: 600;
        }

        .organic-badge {
            background: var(--accent);
            color: white;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 10px;
            display: inline-block;
            margin-top: 5px;
        }

        .quick-actions {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-top: 40px;
        }

        .action-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            text-align: center;
            box-shadow: var(--shadow);
            transition: 0.3s;
            text-decoration: none;
            color: var(--text-dark);
        }

        .action-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-hover);
            background: var(--primary-light);
        }

        .action-card i {
            font-size: 40px;
            color: var(--primary);
            margin-bottom: 15px;
        }

        .action-card h3 {
            font-size: 16px;
            margin-bottom: 5px;
        }

        .action-card p {
            font-size: 13px;
            color: var(--text-light);
        }

        .empty-state {
            grid-column: 1/-1;
            text-align: center;
            padding: 40px;
            background: white;
            border-radius: 12px;
        }

        @media (max-width: 1024px) {
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
            .info-grid { grid-template-columns: repeat(2, 1fr); }
            .products-grid { grid-template-columns: repeat(3, 1fr); }
            .quick-actions { grid-template-columns: repeat(2, 1fr); }
        }

        @media (max-width: 768px) {
            .products-grid { grid-template-columns: repeat(2, 1fr); }
            .info-grid { grid-template-columns: 1fr; }
        }

        @media (max-width: 480px) {
            .stats-grid { grid-template-columns: 1fr; }
            .products-grid { grid-template-columns: 1fr; }
            .quick-actions { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="header-container">
            <a href="dashboard.php" class="logo">
                <i class="fas fa-tractor"></i> Farmer Dashboard
            </a>
            
            <div class="user-menu">
                <div class="user-info">
                    <i class="fas fa-user-circle"></i>
                    <span><?php echo htmlspecialchars($farmer['farm_name']); ?></span>
                </div>
                <a href="logout.php" class="logout-btn" onclick="return confirm('Are you sure you want to logout?')">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </header>

    <div class="main-container">
        <div class="welcome-banner">
            <div class="welcome-text">
                <h1>Welcome back, <?php echo htmlspecialchars($farmer['farm_name']); ?>! 👋</h1>
                <p>Manage your farm products and track your sales</p>
            </div>
            <?php if($farmer['is_verified'] == 1): ?>
                <div class="verification-badge verified">
                    <i class="fas fa-check-circle"></i> Verified Farmer
                </div>
            <?php else: ?>
                <div class="verification-badge">
                    <i class="fas fa-clock"></i> Pending Verification
                </div>
            <?php endif; ?>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-box"></i></div>
                <div class="stat-value"><?php echo $total_products; ?></div>
                <div class="stat-label">Total Products</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                <div class="stat-value"><?php echo $available_products; ?></div>
                <div class="stat-label">Available Products</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-exclamation-triangle"></i></div>
                <div class="stat-value"><?php echo $low_stock_products; ?></div>
                <div class="stat-label">Low Stock Items</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-chart-line"></i></div>
                <div class="stat-value">0</div>
                <div class="stat-label">Total Sales</div>
            </div>
        </div>

        <div class="farm-info">
            <div class="section-title">
                <h2><i class="fas fa-tractor"></i> Farm Information</h2>
                <a href="edit-profile.php"><i class="fas fa-edit"></i> Edit Profile</a>
            </div>
            <div class="info-grid">
                <div class="info-item">
                    <div class="info-label">Farm Name</div>
                    <div class="info-value"><?php echo htmlspecialchars($farmer['farm_name']); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Phone Number</div>
                    <div class="info-value"><?php echo $farmer['farm_phone']; ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Location</div>
                    <div class="info-value"><?php echo $farmer['farm_city'] . ', ' . $farmer['farm_state']; ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Farm Size</div>
                    <div class="info-value"><?php echo $farmer['farm_size'] . ' ' . $farmer['farm_size_unit']; ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Farming Type</div>
                    <div class="info-value"><?php echo ucfirst($farmer['farming_type']); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Experience</div>
                    <div class="info-value"><?php echo $farmer['experience_years']; ?> years</div>
                </div>
            </div>
        </div>

        <div class="section-title">
            <h2><i class="fas fa-box"></i> Recent Products</h2>
            <a href="products.php">View All <i class="fas fa-arrow-right"></i></a>
        </div>

        <div class="products-grid">
            <?php if(mysqli_num_rows($recent_products) > 0): ?>
                <?php while($product = mysqli_fetch_assoc($recent_products)): 
                    $images = json_decode($product['product_images'], true);
                    $image = !empty($images) ? $images[0] : null;
                    $stock_class = '';
                    if($product['quantity_available'] <= 0) {
                        $stock_class = 'low-stock';
                        $stock_text = 'Out of Stock';
                    } elseif($product['quantity_available'] < 10) {
                        $stock_class = 'low-stock';
                        $stock_text = 'Low Stock: ' . $product['quantity_available'] . ' ' . $product['quantity_unit'];
                    } else {
                        $stock_text = 'Stock: ' . $product['quantity_available'] . ' ' . $product['quantity_unit'];
                    }
                ?>
                    <div class="product-card" onclick="window.location.href='product-details.php?id=<?php echo $product['product_id']; ?>'">
                        <div class="product-image">
                            <?php if($image && file_exists("../uploads/products/" . $image)): ?>
                                <img src="../uploads/products/<?php echo $image; ?>" 
                                     alt="<?php echo htmlspecialchars($product['product_name']); ?>"
                                     onerror="this.onerror=null; this.parentNode.innerHTML='<div class=\'no-image\'><i class=\'fas fa-seedling\'></i></div>'">
                            <?php else: ?>
                                <div class="no-image"><i class="fas fa-seedling"></i></div>
                            <?php endif; ?>
                        </div>
                        <div class="product-details">
                            <div class="product-name" title="<?php echo htmlspecialchars($product['product_name']); ?>">
                                <?php echo htmlspecialchars($product['product_name']); ?>
                            </div>
                            <div class="product-price">₹<?php echo number_format($product['price'], 2); ?></div>
                            <div class="product-stock <?php echo $stock_class; ?>"><?php echo $stock_text; ?></div>
                            <?php if(isset($product['is_organic']) && $product['is_organic']): ?>
                                <span class="organic-badge">Organic</span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-box-open"></i>
                    <p>No products added yet</p>
                    <a href="add-product.php" class="btn-add">
                        <i class="fas fa-plus"></i> Add Your First Product
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <div class="quick-actions">
            <a href="add-product.php" class="action-card">
                <i class="fas fa-plus-circle"></i>
                <h3>Add Product</h3>
                <p>List a new product</p>
            </a>
            <a href="products.php" class="action-card">
                <i class="fas fa-box"></i>
                <h3>Manage Products</h3>
                <p>View and edit products</p>
            </a>
            <a href="edit-profile.php" class="action-card">
                <i class="fas fa-user"></i>
                <h3>Edit Profile</h3>
                <p>Update farm details</p>
            </a>
            
        </div>
    </div>
    <script>
    let currentFarmerId = <?php echo $farmer_id; ?>;

    async function openMessages() {
        document.getElementById('communicationModal').style.display = 'block';
        await loadMessageHistory();
    }

    async function loadMessageHistory() {
        const messageListDiv = document.getElementById('messageList');
        messageListDiv.innerHTML = '<div class="loading-indicator"><i class="fas fa-spinner fa-spin"></i> Loading messages...</div>';
        
        try {
            const response = await fetch(`get_farmer_messages.php?farmer_id=${currentFarmerId}`);
            const messages = await response.json();
            
            if (messages.length === 0) {
                messageListDiv.innerHTML = '<p style="text-align:center; color:#999;">No messages yet</p>';
                return;
            }
            
            messageListDiv.innerHTML = messages.map(msg => `
                <div class="message-item ${msg.sender_type}">
                    <div class="message-meta">
                        <strong>${escapeHtml(msg.sender_name)}</strong>
                        <span>•</span>
                        <span>${new Date(msg.created_at).toLocaleString()}</span>
                        ${msg.order_id ? `<span class="order-badge"><i class="fas fa-shopping-cart"></i> Order #${msg.order_id}</span>` : ''}
                        ${msg.status === 'unread' && msg.sender_type === 'admin' ? '<span class="new-badge">New</span>' : ''}
                    </div>
                    <div class="message-text">${escapeHtml(msg.message)}</div>
                </div>
            `).join('');
        } catch (err) {
            console.error('Error loading messages:', err);
            messageListDiv.innerHTML = '<p style="text-align:center; color:#f44336;">Failed to load messages</p>';
        }
    }

    async function sendMessageToAdmin() {
        const message = document.getElementById('messageText').value.trim();
        if (!message) {
            alert('Please enter a message');
            return;
        }
        
        const sendBtn = document.querySelector('#communicationModal .btn-send');
        const originalText = sendBtn.innerHTML;
        sendBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
        sendBtn.disabled = true;
        
        try {
            const response = await fetch('send_farmer_message.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    farmer_id: currentFarmerId,
                    message: message,
                    sender_type: 'farmer'
                })
            });
            
            const result = await response.json();
            
            if (result.success) {
                document.getElementById('messageText').value = '';
                await loadMessageHistory();
                alert('✅ Message sent successfully!');
            } else {
                alert('❌ Failed to send message: ' + (result.error || 'Unknown error'));
            }
        } catch (err) {
            console.error('Error:', err);
            alert('❌ Failed to send message. Please try again.');
        } finally {
            sendBtn.innerHTML = originalText;
            sendBtn.disabled = false;
        }
    }

    function closeCommunicationModal() {
        document.getElementById('communicationModal').style.display = 'none';
    }

    function escapeHtml(str) {
        if (!str) return '';
        return str.replace(/[&<>]/g, function(m) {
            if (m === '&') return '&amp;';
            if (m === '<') return '&lt;';
            if (m === '>') return '&gt;';
            return m;
        });
    }

    let refreshInterval = null;
    
    function startAutoRefresh() {
        if (refreshInterval) clearInterval(refreshInterval);
        refreshInterval = setInterval(() => {
            const modal = document.getElementById('communicationModal');
            if (modal.style.display === 'block') {
                loadMessageHistory();
            }
        }, 30000);
    }
    
    function stopAutoRefresh() {
        if (refreshInterval) {
            clearInterval(refreshInterval);
            refreshInterval = null;
        }
    }
    
    const originalOpenMessages = openMessages;
    openMessages = async function() {
        startAutoRefresh();
        await originalOpenMessages();
    };
    
    const originalCloseComm = closeCommunicationModal;
    closeCommunicationModal = function() {
        stopAutoRefresh();
        originalCloseComm();
    };
    
    window.onclick = function(event) {
        const modal = document.getElementById('communicationModal');
        if (event.target === modal) closeCommunicationModal();
    }
    </script>
</body>
</html>