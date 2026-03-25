<?php
session_start();
include "../database/db.php";

// Set page title for header
$page_title = "Dashboard";

// Security check - redirect if not logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    if (!isset($_SESSION['admin_id'])) {
        header("Location: admin_login.php");
        exit;
    }
}

// Include header (this opens the admin-container div)
include 'components/header.php';

// Include sidebar
include 'components/sidebar.php';

/* ==============================
   STATISTICS QUERIES
================================ */

// Check if tables exist and get counts
$workerCount = 0;
$customerCount = 0;
$productCount = 0;
$farmerCount = 0;
$orderCount = 0;
$pendingOrders = 0;
$totalRevenue = 0;

// Workers Count
$check = mysqli_query($conn, "SHOW TABLES LIKE 'workers'");
if (mysqli_num_rows($check) == 1) {
    $res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM workers WHERE is_active = 1");
    if ($res) {
        $row = mysqli_fetch_assoc($res);
        $workerCount = $row['total'];
    }
}

// Customers/Users Count
$check = mysqli_query($conn, "SHOW TABLES LIKE 'users'");
if (mysqli_num_rows($check) == 1) {
    $res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM users");
    if ($res) {
        $row = mysqli_fetch_assoc($res);
        $customerCount = $row['total'];
    }
}

// Products Count
$check = mysqli_query($conn, "SHOW TABLES LIKE 'farm_products'");
if (mysqli_num_rows($check) == 1) {
    $res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM farm_products");
    if ($res) {
        $row = mysqli_fetch_assoc($res);
        $productCount = $row['total'];
    }
}

// Farmers Count
$check = mysqli_query($conn, "SHOW TABLES LIKE 'farmers'");
if (mysqli_num_rows($check) == 1) {
    $res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM farmers");
    if ($res) {
        $row = mysqli_fetch_assoc($res);
        $farmerCount = $row['total'];
    }
}

// Orders Count
$check = mysqli_query($conn, "SHOW TABLES LIKE 'orders'");
if (mysqli_num_rows($check) == 1) {
    $res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM orders");
    if ($res) {
        $row = mysqli_fetch_assoc($res);
        $orderCount = $row['total'];
    }
    
    $res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM orders WHERE order_status = 'pending'");
    if ($res) {
        $row = mysqli_fetch_assoc($res);
        $pendingOrders = $row['total'];
    }
    
    // Revenue (Total Sales)
    $res = mysqli_query($conn, "SELECT COALESCE(SUM(grand_total), 0) AS total FROM orders WHERE payment_status = 'completed'");
    if ($res) {
        $row = mysqli_fetch_assoc($res);
        $totalRevenue = $row['total'];
    }
}

/* ==============================
   INTEGRATED FARMING STATISTICS
================================ */

// Crop Statistics
$totalCrops = 0;
$totalCropArea = 0;
$harvestedCrops = 0;
$growingCrops = 0;
$totalYield = 0;

$check = mysqli_query($conn, "SHOW TABLES LIKE 'crop_production'");
if (mysqli_num_rows($check) == 1) {
    $res = mysqli_query($conn, "SELECT COUNT(*) as total, COALESCE(SUM(area_acres), 0) as area, 
                                SUM(CASE WHEN status = 'harvested' THEN 1 ELSE 0 END) as harvested,
                                SUM(CASE WHEN status = 'growing' THEN 1 ELSE 0 END) as growing,
                                COALESCE(SUM(actual_yield), 0) as yield
                                FROM crop_production");
    if ($res) {
        $row = mysqli_fetch_assoc($res);
        $totalCrops = $row['total'];
        $totalCropArea = $row['area'];
        $harvestedCrops = $row['harvested'];
        $growingCrops = $row['growing'];
        $totalYield = $row['yield'];
    }
}

// Livestock Statistics
$totalAnimals = 0;
$healthyAnimals = 0;
$sickAnimals = 0;
$totalMilk = 0;
$totalEggs = 0;

$check = mysqli_query($conn, "SHOW TABLES LIKE 'livestock_management'");
if (mysqli_num_rows($check) == 1) {
    $res = mysqli_query($conn, "SELECT COALESCE(SUM(count), 0) as total,
                                COALESCE(SUM(healthy_count), 0) as healthy,
                                COALESCE(SUM(sick_count), 0) as sick,
                                COALESCE(SUM(milk_production), 0) as milk,
                                COALESCE(SUM(egg_production), 0) as eggs
                                FROM livestock_management");
    if ($res) {
        $row = mysqli_fetch_assoc($res);
        $totalAnimals = $row['total'];
        $healthyAnimals = $row['healthy'];
        $sickAnimals = $row['sick'];
        $totalMilk = $row['milk'];
        $totalEggs = $row['eggs'];
    }
}

// Fish Farming Statistics
$totalPonds = 0;
$totalFish = 0;
$activePonds = 0;
$totalFishArea = 0;

$check = mysqli_query($conn, "SHOW TABLES LIKE 'fish_farming'");
if (mysqli_num_rows($check) == 1) {
    $res = mysqli_query($conn, "SELECT COUNT(*) as ponds, COALESCE(SUM(fish_count), 0) as fish,
                                COALESCE(SUM(area_sqft), 0) as area,
                                SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active
                                FROM fish_farming");
    if ($res) {
        $row = mysqli_fetch_assoc($res);
        $totalPonds = $row['ponds'];
        $totalFish = $row['fish'];
        $activePonds = $row['active'];
        $totalFishArea = $row['area'];
    }
}

// Recycling Statistics
$totalRecycled = 0;
$totalWaste = 0;
$recyclingRevenue = 0;

$check = mysqli_query($conn, "SHOW TABLES LIKE 'resource_recycling'");
if (mysqli_num_rows($check) == 1) {
    $res = mysqli_query($conn, "SELECT COALESCE(SUM(recycled_quantity), 0) as recycled,
                                COALESCE(SUM(quantity_kg), 0) as waste,
                                COALESCE(SUM(revenue), 0) as revenue
                                FROM resource_recycling WHERE status = 'completed'");
    if ($res) {
        $row = mysqli_fetch_assoc($res);
        $totalRecycled = $row['recycled'];
        $totalWaste = $row['waste'];
        $recyclingRevenue = $row['revenue'];
    }
}

// Recent Orders
$recentOrders = [];
$check = mysqli_query($conn, "SHOW TABLES LIKE 'orders'");
if (mysqli_num_rows($check) == 1) {
    $res = mysqli_query($conn, "SELECT o.*, u.full_name as customer_name 
                                  FROM orders o 
                                  LEFT JOIN users u ON o.user_id = u.user_id 
                                  ORDER BY o.created_at DESC LIMIT 5");
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $recentOrders[] = $row;
        }
    }
}

// Monthly Sales Data for Chart
$monthlySales = [];
for ($i = 11; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $res = mysqli_query($conn, "SELECT COALESCE(SUM(grand_total), 0) as total FROM orders WHERE DATE_FORMAT(created_at, '%Y-%m') = '$month' AND payment_status = 'completed'");
    if ($res) {
        $row = mysqli_fetch_assoc($res);
        $monthlySales[] = [
            'month' => date('M Y', strtotime($month)),
            'total' => $row['total']
        ];
    }
}

// Low Stock Products
$lowStockProducts = [];
$check = mysqli_query($conn, "SHOW TABLES LIKE 'farm_products'");
if (mysqli_num_rows($check) == 1) {
    $res = mysqli_query($conn, "SELECT product_id, product_name, quantity, status FROM farm_products WHERE quantity < 10 ORDER BY quantity ASC LIMIT 5");
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $lowStockProducts[] = $row;
        }
    }
}

// Order Status Counts for Chart
$orderStatusCounts = ['pending' => 0, 'confirmed' => 0, 'processing' => 0, 'shipped' => 0, 'delivered' => 0, 'cancelled' => 0];
$check = mysqli_query($conn, "SHOW TABLES LIKE 'orders'");
if (mysqli_num_rows($check) == 1) {
    $statuses = array_keys($orderStatusCounts);
    foreach ($statuses as $status) {
        $res = mysqli_query($conn, "SELECT COUNT(*) as count FROM orders WHERE order_status = '$status'");
        if ($res) {
            $row = mysqli_fetch_assoc($res);
            $orderStatusCounts[$status] = $row['count'];
        }
    }
}
?>

<main class="main-content">
    <div class="top-header">
        <div class="header-title">
            <h1>
                <i class='bx bx-grid-alt'></i>
                Dashboard Overview
            </h1>
            <p>Welcome back! Here's what's happening with your farm today.</p>
        </div>
        
        <div class="header-actions">
            <div class="user-profile">
                <i class='bx bx-user-circle'></i>
                <span>Administrator</span>
            </div>
        </div>
    </div>

    <!-- Main Stats Grid -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">
                <i class='bx bx-user'></i>
            </div>
            <div class="stat-info">
                <h3>Total Customers</h3>
                <div class="stat-number"><?php echo number_format($customerCount); ?></div>
                <div class="stat-trend">Registered users</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class='bx bx-shopping-bag'></i>
            </div>
            <div class="stat-info">
                <h3>Total Orders</h3>
                <div class="stat-number"><?php echo number_format($orderCount); ?></div>
                <?php if($pendingOrders > 0): ?>
                    <div class="stat-trend" style="color: #ff9800;"><?php echo $pendingOrders; ?> pending</div>
                <?php endif; ?>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class='bx bx-rupee'></i>
            </div>
            <div class="stat-info">
                <h3>Total Revenue</h3>
                <div class="stat-number">₹<?php echo number_format($totalRevenue, 0); ?></div>
                <div class="stat-trend">Lifetime sales</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class='bx bx-leaf'></i>
            </div>
            <div class="stat-info">
                <h3>Farmers</h3>
                <div class="stat-number"><?php echo number_format($farmerCount); ?></div>
                <div class="stat-trend">Registered</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class='bx bx-package'></i>
            </div>
            <div class="stat-info">
                <h3>Products</h3>
                <div class="stat-number"><?php echo number_format($productCount); ?></div>
                <div class="stat-trend">In inventory</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class='bx bx-user-plus'></i>
            </div>
            <div class="stat-info">
                <h3>Workers</h3>
                <div class="stat-number"><?php echo number_format($workerCount); ?></div>
                <div class="stat-trend">Active staff</div>
            </div>
        </div>
    </div>

    <!-- Integrated Farming Stats -->
    <div class="farming-section">
        <div class="section-title">
            <h2><i class="fas fa-leaf"></i> Integrated Farming Overview</h2>
            <p>Monitor your farm's agricultural activities</p>
        </div>
        
        <div class="farming-stats-grid">
            <div class="farming-card">
                <div class="farming-icon crop">
                    <i class="fas fa-seedling"></i>
                </div>
                <div class="farming-info">
                    <h3>Crop Production</h3>
                    <div class="farming-number"><?php echo number_format($totalCrops); ?></div>
                    <div class="farming-details">
                        <span><i class="fas fa-chart-line"></i> <?php echo number_format($totalCropArea); ?> acres</span>
                        <span><i class="fas fa-check-circle"></i> <?php echo $harvestedCrops; ?> harvested</span>
                        <span><i class="fas fa-spinner"></i> <?php echo $growingCrops; ?> growing</span>
                    </div>
                </div>
            </div>
            
            <div class="farming-card">
                <div class="farming-icon livestock">
                    <i class="fas fa-cow"></i>
                </div>
                <div class="farming-info">
                    <h3>Livestock</h3>
                    <div class="farming-number"><?php echo number_format($totalAnimals); ?></div>
                    <div class="farming-details">
                        <span><i class="fas fa-heartbeat"></i> <?php echo number_format($healthyAnimals); ?> healthy</span>
                        <span><i class="fas fa-tint"></i> <?php echo number_format($totalMilk); ?> L milk</span>
                        <span><i class="fas fa-egg"></i> <?php echo number_format($totalEggs); ?> eggs</span>
                    </div>
                </div>
            </div>
            
            <div class="farming-card">
                <div class="farming-icon fish">
                    <i class="fas fa-fish"></i>
                </div>
                <div class="farming-info">
                    <h3>Fish Farming</h3>
                    <div class="farming-number"><?php echo number_format($totalFish); ?></div>
                    <div class="farming-details">
                        <span><i class="fas fa-water"></i> <?php echo number_format($totalPonds); ?> ponds</span>
                        <span><i class="fas fa-ruler-combined"></i> <?php echo number_format($totalFishArea); ?> sq ft</span>
                        <span><i class="fas fa-play-circle"></i> <?php echo $activePonds; ?> active</span>
                    </div>
                </div>
            </div>
            
            <div class="farming-card">
                <div class="farming-icon recycling">
                    <i class="fas fa-recycle"></i>
                </div>
                <div class="farming-info">
                    <h3>Resource Recycling</h3>
                    <div class="farming-number"><?php echo number_format($totalRecycled); ?> kg</div>
                    <div class="farming-details">
                        <span><i class="fas fa-trash-alt"></i> <?php echo number_format($totalWaste); ?> kg waste</span>
                        <span><i class="fas fa-rupee-sign"></i> ₹<?php echo number_format($recyclingRevenue); ?> revenue</span>
                        <span><i class="fas fa-chart-line"></i> <?php echo $totalWaste > 0 ? round(($totalRecycled / $totalWaste) * 100, 1) : 0; ?>% recycled</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="charts-section">
        <div class="chart-card">
            <div class="chart-header">
                <h3><i class='bx bx-bar-chart'></i> Monthly Revenue</h3>
            </div>
            <div class="chart-container">
                <canvas id="revenueChart"></canvas>
            </div>
        </div>

        <div class="chart-card">
            <div class="chart-header">
                <h3><i class='bx bx-pie-chart'></i> Order Status</h3>
            </div>
            <div class="chart-container">
                <canvas id="orderStatusChart"></canvas>
            </div>
        </div>
    </div>

    <div class="tables-section">
        <div class="table-card">
            <div class="table-header">
                <h3><i class='bx bx-shopping-bag'></i> Recent Orders</h3>
                <a href="orders.php">View All <i class='bx bx-arrow-right'></i></a>
            </div>
            
            <?php if(!empty($recentOrders)): ?>
                <div style="overflow-x: auto;">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Customer</th>
                                <th>Amount</th>
                                <th>Status</th>
                            </thead>
                        <tbody>
                            <?php foreach($recentOrders as $order): ?>
                                <tr>
                                    <td><strong>#<?php echo $order['order_id']; ?></strong>                                  <td><?php echo htmlspecialchars($order['customer_name'] ?? 'Guest'); ?>                                    <td><strong>₹<?php echo number_format($order['grand_total'], 2); ?></strong>                                  <td>
                                        <span class="status-badge <?php echo strtolower($order['order_status']); ?>">
                                            <?php echo ucfirst($order['order_status']); ?>
                                        </span>
                                                                     
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class='bx bx-shopping-bag'></i>
                    <p>No orders yet</p>
                </div>
            <?php endif; ?>
        </div>

        <div class="table-card">
            <div class="table-header">
                <h3><i class='bx bx-warning'></i> Low Stock Alerts</h3>
                <a href="product.php">View All <i class='bx bx-arrow-right'></i></a>
            </div>
            
            <?php if(!empty($lowStockProducts)): ?>
                <div style="overflow-x: auto;">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Stock</th>
                                <th>Status</th>
                            </thead>
                        <tbody>
                            <?php foreach($lowStockProducts as $product): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($product['product_name']); ?></strong>                                   <td><?php echo $product['quantity']; ?>                                   <td>
                                        <?php if($product['quantity'] <= 0): ?>
                                            <span class="stock-warning"><span class="low"><i class='bx bx-x-circle'></i> Out</span></span>
                                        <?php elseif($product['quantity'] < 5): ?>
                                            <span class="stock-warning"><span class="low"><i class='bx bx-alert'></i> Critical</span></span>
                                        <?php else: ?>
                                            <span class="stock-warning"><span class="ok"><i class='bx bx-warning'></i> Low</span></span>
                                        <?php endif; ?>
                                                                    
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class='bx bx-check-circle'></i>
                    <p>All products are well stocked!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="chart-card" style="margin-top: 20px;">
        <div class="chart-header">
            <h3><i class='bx bx-bolt'></i> Quick Actions</h3>
        </div>
        <div class="quick-actions">
            <a href="product.php" class="quick-action-btn">
                <i class='bx bx-plus'></i>
                <span>Add Product</span>
            </a>
            <a href="orders.php" class="quick-action-btn">
                <i class='bx bx-task'></i>
                <span>View Orders</span>
            </a>
            <a href="customers.php" class="quick-action-btn">
                <i class='bx bx-user-plus'></i>
                <span>View Customers</span>
            </a>
            <a href="farmers-management.php" class="quick-action-btn">
                <i class='bx bx-user-check'></i>
                <span>Verify Farmers</span>
            </a>
            <a href="integrated_farming.php" class="quick-action-btn">
                <i class="fas fa-leaf"></i>
                <span>Farming Overview</span>
            </a>
            <a href="sales_report.php" class="quick-action-btn">
                <i class="fas fa-chart-line"></i>
                <span>Sales Report</span>
            </a>
        </div>
    </div>
</main>

<style>
    /* Dashboard specific styles */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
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
        overflow: hidden;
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

    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 25px rgba(0,0,0,0.1);
    }

    .stat-card:nth-child(2)::before { background: #2196f3; }
    .stat-card:nth-child(3)::before { background: #4caf50; }
    .stat-card:nth-child(4)::before { background: #ff9800; }
    .stat-card:nth-child(5)::before { background: #f44336; }
    .stat-card:nth-child(6)::before { background: #9c27b0; }

    .stat-icon {
        width: 60px;
        height: 60px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        flex-shrink: 0;
    }

    .stat-card:nth-child(1) .stat-icon { background: #e8f5e9; color: #2e7d32; }
    .stat-card:nth-child(2) .stat-icon { background: #e3f2fd; color: #2196f3; }
    .stat-card:nth-child(3) .stat-icon { background: #e8f5e9; color: #4caf50; }
    .stat-card:nth-child(4) .stat-icon { background: #fff3e0; color: #ff9800; }
    .stat-card:nth-child(5) .stat-icon { background: #ffebee; color: #f44336; }
    .stat-card:nth-child(6) .stat-icon { background: #f3e5f5; color: #9c27b0; }

    .stat-info {
        flex: 1;
    }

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

    .stat-info .stat-trend {
        font-size: 12px;
        margin-top: 5px;
        color: #64748b;
    }

    /* Farming Section */
    .farming-section {
        margin-bottom: 30px;
    }

    .section-title {
        margin-bottom: 20px;
    }

    .section-title h2 {
        font-size: 20px;
        color: #1e293b;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .section-title h2 i {
        color: #2e7d32;
    }

    .section-title p {
        color: #64748b;
        font-size: 14px;
        margin-top: 5px;
    }

    .farming-stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 20px;
    }

    .farming-card {
        background: white;
        border-radius: 12px;
        padding: 20px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        border: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        gap: 20px;
        transition: all 0.3s ease;
    }

    .farming-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    }

    .farming-icon {
        width: 70px;
        height: 70px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 28px;
        flex-shrink: 0;
    }

    .farming-icon.crop {
        background: #e8f5e9;
        color: #4caf50;
    }

    .farming-icon.livestock {
        background: #fff3e0;
        color: #ff9800;
    }

    .farming-icon.fish {
        background: #e3f2fd;
        color: #2196f3;
    }

    .farming-icon.recycling {
        background: #f3e5f5;
        color: #9c27b0;
    }

    .farming-info {
        flex: 1;
    }

    .farming-info h3 {
        font-size: 14px;
        color: #64748b;
        margin-bottom: 5px;
    }

    .farming-number {
        font-size: 28px;
        font-weight: 700;
        color: #1e293b;
        margin-bottom: 8px;
    }

    .farming-details {
        display: flex;
        gap: 12px;
        flex-wrap: wrap;
    }

    .farming-details span {
        font-size: 11px;
        color: #64748b;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }

    .farming-details span i {
        font-size: 10px;
    }

    .charts-section {
        display: grid;
        grid-template-columns: 2fr 1fr;
        gap: 20px;
        margin-bottom: 30px;
    }

    .chart-card {
        background: white;
        border-radius: 12px;
        padding: 24px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        border: 1px solid #e2e8f0;
    }

    .chart-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
        flex-wrap: wrap;
        gap: 10px;
    }

    .chart-header h3 {
        font-size: 18px;
        color: #1e293b;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .chart-header h3 i {
        color: #2e7d32;
    }

    .chart-container {
        height: 300px;
        position: relative;
    }

    .tables-section {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        margin-bottom: 30px;
    }

    .table-card {
        background: white;
        border-radius: 12px;
        padding: 24px;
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
        flex-wrap: wrap;
        gap: 10px;
    }

    .table-header h3 {
        font-size: 18px;
        color: #1e293b;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .table-header h3 i {
        color: #2e7d32;
    }

    .table-header a {
        font-size: 13px;
        color: #2e7d32;
        text-decoration: none;
        font-weight: 500;
        transition: color 0.3s ease;
    }

    .table-header a:hover {
        color: #1b5e20;
        text-decoration: underline;
    }

    .data-table {
        width: 100%;
        border-collapse: collapse;
    }

    .data-table th {
        text-align: left;
        padding: 12px;
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #64748b;
        border-bottom: 1px solid #e2e8f0;
        font-weight: 600;
    }

    .data-table td {
        padding: 14px 12px;
        font-size: 14px;
        border-bottom: 1px solid #e2e8f0;
    }

    .data-table tbody tr:hover {
        background: #f8fafc;
    }

    .status-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
    }

    .status-badge.pending { background: #fff3e0; color: #f57c00; }
    .status-badge.confirmed { background: #e3f2fd; color: #1976d2; }
    .status-badge.processing { background: #ede7f6; color: #673ab7; }
    .status-badge.shipped { background: #e8eaf6; color: #3f51b5; }
    .status-badge.delivered { background: #e8f5e9; color: #2e7d32; }
    .status-badge.cancelled { background: #ffebee; color: #c62828; }

    .stock-warning .low { color: #f44336; font-weight: 600; }
    .stock-warning .ok { color: #4caf50; }

    .quick-actions {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
        gap: 15px;
        margin-top: 20px;
    }

    .quick-action-btn {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 10px;
        padding: 20px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        text-decoration: none;
        color: #1e293b;
        transition: all 0.3s ease;
    }

    .quick-action-btn:hover {
        background: #2e7d32;
        color: white;
        transform: translateY(-3px);
    }

    .quick-action-btn i {
        font-size: 24px;
    }

    .quick-action-btn span {
        font-size: 13px;
        font-weight: 500;
    }

    .empty-state {
        text-align: center;
        padding: 40px 20px;
        color: #64748b;
    }

    .empty-state i {
        font-size: 48px;
        color: #cbd5e1;
        margin-bottom: 15px;
    }

    /* Responsive Design */
    @media (max-width: 1200px) {
        .charts-section { 
            grid-template-columns: 1fr; 
        }
        .tables-section { 
            grid-template-columns: 1fr; 
        }
        .farming-stats-grid {
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        }
    }

    @media (max-width: 768px) {
        .stats-grid {
            grid-template-columns: 1fr;
        }
        .farming-stats-grid {
            grid-template-columns: 1fr;
        }
        .stat-card, .farming-card {
            padding: 20px;
        }
        .stat-number, .farming-number {
            font-size: 24px;
        }
        .chart-container {
            height: 250px;
        }
        .quick-actions {
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
        }
        .quick-action-btn {
            padding: 15px;
        }
        .farming-details {
            flex-direction: column;
            gap: 5px;
        }
    }

    @media (max-width: 480px) {
        .stat-card, .farming-card {
            flex-direction: column;
            text-align: center;
        }
        .stat-card::before {
            width: 100%;
            height: 4px;
            top: 0;
            left: 0;
            right: 0;
            bottom: auto;
        }
        .farming-icon {
            margin-bottom: 10px;
        }
        .table-header {
            flex-direction: column;
            text-align: center;
        }
    }
</style>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    // Revenue Chart
    const revenueCtx = document.getElementById('revenueChart').getContext('2d');
    new Chart(revenueCtx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode(array_column($monthlySales, 'month')); ?>,
            datasets: [{
                label: 'Revenue (₹)',
                data: <?php echo json_encode(array_column($monthlySales, 'total')); ?>,
                borderColor: '#2e7d32',
                backgroundColor: 'rgba(46, 125, 50, 0.1)',
                fill: true,
                tension: 0.4,
                pointBackgroundColor: '#2e7d32',
                pointRadius: 4,
                pointHoverRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return '₹' + value.toLocaleString();
                        }
                    }
                }
            }
        }
    });

    // Order Status Chart
    const orderStatusCtx = document.getElementById('orderStatusChart').getContext('2d');
    new Chart(orderStatusCtx, {
        type: 'doughnut',
        data: {
            labels: ['Pending', 'Confirmed', 'Processing', 'Shipped', 'Delivered', 'Cancelled'],
            datasets: [{
                data: <?php echo json_encode(array_values($orderStatusCounts)); ?>,
                backgroundColor: ['#ff9800', '#2196f3', '#9c27b0', '#3f51b5', '#4caf50', '#f44336'],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        padding: 20,
                        usePointStyle: true
                    }
                }
            }
        }
    });
</script>

<?php
// Close the admin-container div and body/html tags
?>
</body>
</html>