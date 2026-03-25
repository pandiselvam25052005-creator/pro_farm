<?php
session_start();
include "../database/db.php";

// Set page title for header
$page_title = "Sales Report";

// Security check
if(!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    if(!isset($_SESSION['admin_id'])){
        header("Location: admin_login.php");
        exit;
    }
}

// Date range filter
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');
$report_type = isset($_GET['report_type']) ? $_GET['report_type'] : 'daily';

// Get sales data
// Total Sales
$total_sales_query = "SELECT COALESCE(SUM(grand_total), 0) as total 
                      FROM orders 
                      WHERE payment_status = 'completed' 
                      AND DATE(created_at) BETWEEN '$start_date' AND '$end_date'";
$total_sales_result = mysqli_query($conn, $total_sales_query);
$total_sales = mysqli_fetch_assoc($total_sales_result)['total'];

// Total Orders
$total_orders_query = "SELECT COUNT(*) as total 
                       FROM orders 
                       WHERE payment_status = 'completed' 
                       AND DATE(created_at) BETWEEN '$start_date' AND '$end_date'";
$total_orders_result = mysqli_query($conn, $total_orders_query);
$total_orders = mysqli_fetch_assoc($total_orders_result)['total'];

// Average Order Value
$avg_order_value = $total_orders > 0 ? $total_sales / $total_orders : 0;

// Total Customers
$total_customers_query = "SELECT COUNT(DISTINCT user_id) as total 
                          FROM orders 
                          WHERE payment_status = 'completed' 
                          AND DATE(created_at) BETWEEN '$start_date' AND '$end_date'";
$total_customers_result = mysqli_query($conn, $total_customers_query);
$total_customers = mysqli_fetch_assoc($total_customers_result)['total'];

// Daily/Weekly/Monthly Sales
$sales_data = [];
if($report_type == 'daily') {
    $sales_query = "SELECT DATE(created_at) as date, 
                           COUNT(*) as orders, 
                           COALESCE(SUM(grand_total), 0) as total
                    FROM orders 
                    WHERE payment_status = 'completed' 
                    AND DATE(created_at) BETWEEN '$start_date' AND '$end_date'
                    GROUP BY DATE(created_at)
                    ORDER BY date ASC";
} elseif($report_type == 'weekly') {
    $sales_query = "SELECT YEARWEEK(created_at) as week,
                           DATE(MIN(created_at)) as start_date,
                           DATE(MAX(created_at)) as end_date,
                           COUNT(*) as orders,
                           COALESCE(SUM(grand_total), 0) as total
                    FROM orders 
                    WHERE payment_status = 'completed' 
                    AND DATE(created_at) BETWEEN '$start_date' AND '$end_date'
                    GROUP BY YEARWEEK(created_at)
                    ORDER BY week ASC";
} else {
    $sales_query = "SELECT DATE_FORMAT(created_at, '%Y-%m') as month,
                           COUNT(*) as orders,
                           COALESCE(SUM(grand_total), 0) as total
                    FROM orders 
                    WHERE payment_status = 'completed' 
                    AND DATE(created_at) BETWEEN '$start_date' AND '$end_date'
                    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
                    ORDER BY month ASC";
}

$sales_result = mysqli_query($conn, $sales_query);

// Top Selling Products
$top_products_query = "SELECT oi.product_name, 
                              SUM(oi.quantity) as total_quantity,
                              SUM(oi.subtotal) as total_revenue,
                              COUNT(DISTINCT oi.order_id) as order_count
                       FROM order_items oi
                       JOIN orders o ON oi.order_id = o.order_id
                       WHERE o.payment_status = 'completed' 
                       AND DATE(o.created_at) BETWEEN '$start_date' AND '$end_date'
                       GROUP BY oi.product_name
                       ORDER BY total_revenue DESC
                       LIMIT 10";
$top_products_result = mysqli_query($conn, $top_products_query);

// Category-wise Sales
$category_sales_query = "SELECT fp.category,
                                SUM(oi.quantity) as total_quantity,
                                SUM(oi.subtotal) as total_revenue
                         FROM order_items oi
                         JOIN orders o ON oi.order_id = o.order_id
                         LEFT JOIN farm_products fp ON oi.product_name = fp.product_name
                         WHERE o.payment_status = 'completed' 
                         AND DATE(o.created_at) BETWEEN '$start_date' AND '$end_date'
                         GROUP BY fp.category
                         ORDER BY total_revenue DESC";
$category_sales_result = mysqli_query($conn, $category_sales_query);

// Payment Method Breakdown
$payment_methods_query = "SELECT payment_method,
                                 COUNT(*) as total_orders,
                                 COALESCE(SUM(grand_total), 0) as total_amount
                          FROM orders 
                          WHERE payment_status = 'completed' 
                          AND DATE(created_at) BETWEEN '$start_date' AND '$end_date'
                          GROUP BY payment_method";
$payment_methods_result = mysqli_query($conn, $payment_methods_query);

// Recent Orders
$recent_orders_query = "SELECT o.order_number, o.grand_total, o.created_at, 
                               o.payment_method, u.full_name as customer_name
                        FROM orders o
                        LEFT JOIN users u ON o.user_id = u.user_id
                        WHERE o.payment_status = 'completed' 
                        AND DATE(o.created_at) BETWEEN '$start_date' AND '$end_date'
                        ORDER BY o.created_at DESC
                        LIMIT 10";
$recent_orders_result = mysqli_query($conn, $recent_orders_query);

// Export functionality
if(isset($_GET['export'])) {
    $export_type = $_GET['export'];
    $filename = "sales_report_" . date('Y-m-d') . ".csv";
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    
    // Add headers
    fputcsv($output, ['Date', 'Orders', 'Total Sales (₹)', 'Average Order Value (₹)']);
    
    // Add data
    mysqli_data_seek($sales_result, 0);
    while($row = mysqli_fetch_assoc($sales_result)) {
        if($report_type == 'daily') {
            $date = $row['date'];
        } elseif($report_type == 'weekly') {
            $date = $row['start_date'] . ' to ' . $row['end_date'];
        } else {
            $date = $row['month'];
        }
        $avg = $row['orders'] > 0 ? $row['total'] / $row['orders'] : 0;
        fputcsv($output, [$date, $row['orders'], $row['total'], round($avg, 2)]);
    }
    
    fclose($output);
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
                <i class="fas fa-chart-line"></i>
                Sales Report
            </h1>
            <p>Comprehensive sales analytics and revenue insights</p>
        </div>
        
        <div class="header-actions">
            <div class="user-profile">
                <i class='bx bx-user-circle'></i>
                <span>Administrator</span>
            </div>
        </div>
    </div>

    <!-- Date Range Filter -->
    <div class="filter-card">
        <h3><i class="fas fa-filter"></i> Filter Reports</h3>
        <form method="GET" class="filter-form">
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-calendar-alt"></i> Start Date</label>
                    <input type="date" name="start_date" value="<?php echo $start_date; ?>" required>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-calendar-alt"></i> End Date</label>
                    <input type="date" name="end_date" value="<?php echo $end_date; ?>" required>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-chart-bar"></i> Report Type</label>
                    <select name="report_type">
                        <option value="daily" <?php echo $report_type == 'daily' ? 'selected' : ''; ?>>Daily</option>
                        <option value="weekly" <?php echo $report_type == 'weekly' ? 'selected' : ''; ?>>Weekly</option>
                        <option value="monthly" <?php echo $report_type == 'monthly' ? 'selected' : ''; ?>>Monthly</option>
                    </select>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn-primary">
                    <i class="fas fa-chart-line"></i> Generate Report
                </button>
                <a href="?start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>&report_type=<?php echo $report_type; ?>&export=csv" class="btn-success">
                    <i class="fas fa-download"></i> Export CSV
                </a>
            </div>
        </form>
    </div>

    <!-- Key Metrics -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon sales">
                <i class="fas fa-rupee-sign"></i>
            </div>
            <div class="stat-info">
                <h3>Total Revenue</h3>
                <div class="stat-number">₹<?php echo number_format($total_sales, 2); ?></div>
                <div class="stat-trend">For selected period</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon orders">
                <i class="fas fa-shopping-cart"></i>
            </div>
            <div class="stat-info">
                <h3>Total Orders</h3>
                <div class="stat-number"><?php echo number_format($total_orders); ?></div>
                <div class="stat-trend">Completed orders</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon avg">
                <i class="fas fa-chart-line"></i>
            </div>
            <div class="stat-info">
                <h3>Avg Order Value</h3>
                <div class="stat-number">₹<?php echo number_format($avg_order_value, 2); ?></div>
                <div class="stat-trend">Per transaction</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon customers">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-info">
                <h3>Unique Customers</h3>
                <div class="stat-number"><?php echo number_format($total_customers); ?></div>
                <div class="stat-trend">Active buyers</div>
            </div>
        </div>
    </div>

    <!-- Sales Chart -->
    <div class="chart-card">
        <div class="chart-header">
            <h3><i class="fas fa-chart-line"></i> Sales Trend</h3>
            <div class="chart-controls">
                <button class="chart-btn active" onclick="updateChart('line')">Line Chart</button>
                <button class="chart-btn" onclick="updateChart('bar')">Bar Chart</button>
            </div>
        </div>
        <div class="chart-container">
            <canvas id="salesChart"></canvas>
        </div>
    </div>

    <div class="two-columns">
        <!-- Top Selling Products -->
        <div class="table-card">
            <div class="table-header">
                <h2><i class="fas fa-trophy"></i> Top Selling Products</h2>
                <span class="table-count">By Revenue</span>
            </div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Quantity Sold</th>
                            <th>Orders</th>
                            <th>Revenue</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($top_products_result) > 0): ?>
                            <?php $rank = 1; while($product = mysqli_fetch_assoc($top_products_result)): ?>
                                <tr>
                                    <td>
                                        <div class="rank-badge rank-<?php echo $rank <= 3 ? $rank : 'other'; ?>">
                                            #<?php echo $rank; ?>
                                        </div>
                                        <strong><?php echo htmlspecialchars($product['product_name']); ?></strong>
                                    </td>
                                    <td><?php echo number_format($product['total_quantity']); ?> units</td>
                                    <td><?php echo number_format($product['order_count']); ?></td>
                                    <td class="price-cell">₹<?php echo number_format($product['total_revenue'], 2); ?></td>
                                </tr>
                            <?php $rank++; endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="4" class="no-data">No sales data available</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Category-wise Sales -->
        <div class="table-card">
            <div class="table-header">
                <h2><i class="fas fa-chart-pie"></i> Category-wise Sales</h2>
                <span class="table-count">By Category</span>
            </div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Category</th>
                            <th>Quantity Sold</th>
                            <th>Revenue</th>
                            <th>% of Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($category_sales_result) > 0): ?>
                            <?php while($category = mysqli_fetch_assoc($category_sales_result)): 
                                $percentage = $total_sales > 0 ? ($category['total_revenue'] / $total_sales) * 100 : 0;
                            ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($category['category'] ?: 'Uncategorized'); ?></strong></td>
                                    <td><?php echo number_format($category['total_quantity']); ?> units</td>
                                    <td class="price-cell">₹<?php echo number_format($category['total_revenue'], 2); ?></td>
                                    <td>
                                        <div class="percentage-bar">
                                            <div class="percentage-fill" style="width: <?php echo $percentage; ?>%"></div>
                                            <span><?php echo round($percentage, 1); ?>%</span>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="4" class="no-data">No category data available</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="two-columns">
        <!-- Payment Methods -->
        <div class="table-card">
            <div class="table-header">
                <h2><i class="fas fa-credit-card"></i> Payment Methods</h2>
                <span class="table-count">Breakdown</span>
            </div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Payment Method</th>
                            <th>Orders</th>
                            <th>Total Amount</th>
                            <th>% of Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($payment_methods_result) > 0): ?>
                            <?php while($payment = mysqli_fetch_assoc($payment_methods_result)): 
                                $percentage = $total_sales > 0 ? ($payment['total_amount'] / $total_sales) * 100 : 0;
                            ?>
                                <tr>
                                    <td>
                                        <i class="fas fa-<?php echo $payment['payment_method'] == 'online' ? 'credit-card' : ($payment['payment_method'] == 'cod' ? 'money-bill-wave' : 'mobile-alt'); ?>"></i>
                                        <?php echo ucfirst($payment['payment_method'] ?: 'Other'); ?>
                                    </td>
                                    <td><?php echo number_format($payment['total_orders']); ?></td>
                                    <td class="price-cell">₹<?php echo number_format($payment['total_amount'], 2); ?></td>
                                    <td><?php echo round($percentage, 1); ?>%</td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="4" class="no-data">No payment data available</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Recent Orders -->
        <div class="table-card">
            <div class="table-header">
                <h2><i class="fas fa-clock"></i> Recent Orders</h2>
                <span class="table-count">Last 10 orders</span>
            </div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Order #</th>
                            <th>Customer</th>
                            <th>Date</th>
                            <th>Amount</th>
                            <th>Payment</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($recent_orders_result) > 0): ?>
                            <?php while($order = mysqli_fetch_assoc($recent_orders_result)): ?>
                                <tr>
                                    <td class="order-id">#<?php echo $order['order_number']; ?></td>
                                    <td><?php echo htmlspecialchars($order['customer_name'] ?: 'Guest'); ?></td>
                                    <td><?php echo date('d M Y', strtotime($order['created_at'])); ?></td>
                                    <td class="price-cell">₹<?php echo number_format($order['grand_total'], 2); ?></td>
                                    <td><span class="payment-badge"><?php echo ucfirst($order['payment_method']); ?></span></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="5" class="no-data">No recent orders found</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Sales Data Table -->
    <div class="table-card">
        <div class="table-header">
            <h2><i class="fas fa-table"></i> Sales Breakdown</h2>
            <span class="table-count">Detailed view</span>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th><?php echo $report_type == 'daily' ? 'Date' : ($report_type == 'weekly' ? 'Week' : 'Month'); ?></th>
                        <th>Orders</th>
                        <th>Total Sales (₹)</th>
                        <th>Avg Order Value (₹)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(mysqli_num_rows($sales_result) > 0): ?>
                        <?php while($row = mysqli_fetch_assoc($sales_result)): 
                            if($report_type == 'daily') {
                                $period = date('d M Y', strtotime($row['date']));
                            } elseif($report_type == 'weekly') {
                                $period = $row['start_date'] . ' - ' . $row['end_date'];
                            } else {
                                $period = date('M Y', strtotime($row['month'] . '-01'));
                            }
                            $avg = $row['orders'] > 0 ? $row['total'] / $row['orders'] : 0;
                        ?>
                            <tr>
                                <td><strong><?php echo $period; ?></strong></td>
                                <td><?php echo number_format($row['orders']); ?></td>
                                <td class="price-cell">₹<?php echo number_format($row['total'], 2); ?></td>
                                <td>₹<?php echo number_format($avg, 2); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="4" class="no-data">No sales data available for selected period</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<style>
    /* Sales Report specific styles */
    .filter-card {
        background: white;
        border-radius: 12px;
        padding: 25px;
        margin-bottom: 25px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        border: 1px solid #e2e8f0;
    }

    .filter-card h3 {
        margin-bottom: 20px;
        color: #1e293b;
        font-size: 18px;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .filter-card h3 i {
        color: #2e7d32;
    }

    .filter-form {
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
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
    }

    .stat-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 4px;
        height: 100%;
        border-radius: 12px 0 0 12px;
    }

    .stat-card:nth-child(1)::before { background: #10b981; }
    .stat-card:nth-child(2)::before { background: #3b82f6; }
    .stat-card:nth-child(3)::before { background: #f59e0b; }
    .stat-card:nth-child(4)::before { background: #8b5cf6; }

    .stat-icon {
        width: 60px;
        height: 60px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
    }

    .stat-icon.sales { background: #d1fae5; color: #10b981; }
    .stat-icon.orders { background: #dbeafe; color: #3b82f6; }
    .stat-icon.avg { background: #fef3c7; color: #f59e0b; }
    .stat-icon.customers { background: #ede9fe; color: #8b5cf6; }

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

    .chart-card {
        background: white;
        border-radius: 12px;
        padding: 24px;
        margin-bottom: 25px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        border: 1px solid #e2e8f0;
    }

    .chart-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
        flex-wrap: wrap;
        gap: 15px;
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

    .chart-controls {
        display: flex;
        gap: 10px;
    }

    .chart-btn {
        padding: 6px 16px;
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        cursor: pointer;
        font-size: 12px;
        font-weight: 600;
        transition: all 0.3s;
    }

    .chart-btn.active {
        background: #2e7d32;
        color: white;
        border-color: #2e7d32;
    }

    .chart-btn:hover {
        background: #e2e8f0;
    }

    .chart-container {
        height: 400px;
        position: relative;
    }

    .two-columns {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 25px;
        margin-bottom: 25px;
    }

    .rank-badge {
        display: inline-block;
        width: 30px;
        height: 30px;
        border-radius: 50%;
        text-align: center;
        line-height: 30px;
        font-weight: 700;
        margin-right: 10px;
    }

    .rank-1 {
        background: linear-gradient(135deg, #ffd700, #ffb347);
        color: #fff;
    }

    .rank-2 {
        background: linear-gradient(135deg, #c0c0c0, #a0a0a0);
        color: #fff;
    }

    .rank-3 {
        background: linear-gradient(135deg, #cd7f32, #b87333);
        color: #fff;
    }

    .rank-other {
        background: #e2e8f0;
        color: #64748b;
    }

    .percentage-bar {
        position: relative;
        width: 100px;
        height: 8px;
        background: #e2e8f0;
        border-radius: 4px;
        overflow: hidden;
        display: inline-block;
        margin-right: 8px;
        vertical-align: middle;
    }

    .percentage-fill {
        height: 100%;
        background: #2e7d32;
        border-radius: 4px;
        transition: width 0.3s ease;
    }

    .price-cell {
        font-weight: 700;
        color: #10b981;
    }

    .order-id {
        font-weight: 700;
        color: #2e7d32;
    }

    .payment-badge {
        display: inline-block;
        padding: 4px 10px;
        border-radius: 20px;
        background: #e8f5e9;
        color: #2e7d32;
        font-size: 11px;
        font-weight: 600;
    }

    .btn-primary, .btn-success {
        padding: 10px 24px;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-size: 14px;
        font-weight: 600;
        transition: all 0.3s;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        text-decoration: none;
    }

    .btn-primary {
        background: #2e7d32;
        color: white;
    }

    .btn-primary:hover {
        background: #1b5e20;
        transform: translateY(-2px);
    }

    .btn-success {
        background: #ff9800;
        color: white;
    }

    .btn-success:hover {
        background: #f57c00;
        transform: translateY(-2px);
    }

    .form-row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
    }

    .form-group {
        margin-bottom: 0;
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
    }

    .form-actions {
        display: flex;
        gap: 12px;
        justify-content: flex-end;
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
        padding: 12px;
        text-align: left;
        font-weight: 600;
        color: #64748b;
        font-size: 12px;
        text-transform: uppercase;
        border-bottom: 2px solid #e2e8f0;
    }

    .data-table td {
        padding: 12px;
        border-bottom: 1px solid #e2e8f0;
        vertical-align: middle;
    }

    .data-table tbody tr:hover {
        background: #f8fafc;
    }

    .no-data {
        text-align: center;
        padding: 40px !important;
    }

    .no-data i {
        font-size: 48px;
        color: #cbd5e1;
        margin-bottom: 10px;
        display: block;
    }

    @media (max-width: 1024px) {
        .two-columns {
            grid-template-columns: 1fr;
            gap: 25px;
        }
    }

    @media (max-width: 768px) {
        .form-row {
            grid-template-columns: 1fr;
        }
        
        .form-actions {
            flex-direction: column;
        }
        
        .btn-primary, .btn-success {
            width: 100%;
            justify-content: center;
        }
        
        .chart-controls {
            width: 100%;
        }
        
        .chart-btn {
            flex: 1;
            text-align: center;
        }
        
        .table-header {
            flex-direction: column;
            text-align: center;
        }
    }
</style>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    let salesChart = null;

    // Prepare chart data
    const chartLabels = [
        <?php
        mysqli_data_seek($sales_result, 0);
        while($row = mysqli_fetch_assoc($sales_result)) {
            if($report_type == 'daily') {
                echo "'" . date('d M', strtotime($row['date'])) . "',";
            } elseif($report_type == 'weekly') {
                echo "'" . date('d M', strtotime($row['start_date'])) . " - " . date('d M', strtotime($row['end_date'])) . "',";
            } else {
                echo "'" . date('M Y', strtotime($row['month'] . '-01')) . "',";
            }
        }
        ?>
    ];
    
    const chartData = [
        <?php
        mysqli_data_seek($sales_result, 0);
        while($row = mysqli_fetch_assoc($sales_result)) {
            echo $row['total'] . ",";
        }
        ?>
    ];

    function updateChart(type) {
        // Update active button
        document.querySelectorAll('.chart-btn').forEach(btn => btn.classList.remove('active'));
        event.target.classList.add('active');
        
        // Destroy existing chart
        if(salesChart) {
            salesChart.destroy();
        }
        
        const ctx = document.getElementById('salesChart').getContext('2d');
        
        salesChart = new Chart(ctx, {
            type: type,
            data: {
                labels: chartLabels,
                datasets: [{
                    label: 'Sales Revenue (₹)',
                    data: chartData,
                    backgroundColor: type === 'bar' ? 'rgba(46, 125, 50, 0.7)' : 'rgba(46, 125, 50, 0.1)',
                    borderColor: '#2e7d32',
                    borderWidth: 2,
                    fill: type === 'line',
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
                    legend: {
                        display: true,
                        position: 'top'
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return '₹' + context.raw.toLocaleString();
                            }
                        }
                    }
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
    }

    // Initialize chart
    document.addEventListener('DOMContentLoaded', function() {
        updateChart('line');
    });
</script>

<?php
// Close body and html tags
?>
</body>
</html>