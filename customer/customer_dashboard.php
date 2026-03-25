desd<?php
// customer/customer_dashboard.php - Customer Dashboard
session_start();

$base_url = 'http://' . $_SERVER['HTTP_HOST'] . '/pro_farm/';
include_once "../database/db.php";

// Check if user is logged in
if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Get user details
$user_query = mysqli_query($conn, "SELECT * FROM users WHERE user_id = $user_id");
$user = mysqli_fetch_assoc($user_query);

// Get recent orders
$orders_query = mysqli_query($conn, "SELECT * FROM orders WHERE user_id = $user_id ORDER BY created_at DESC LIMIT 5");

// Get order counts
$total_orders = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM orders WHERE user_id = $user_id"));
$pending_orders = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM orders WHERE user_id = $user_id AND order_status = 'pending'"));
$delivered_orders = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM orders WHERE user_id = $user_id AND order_status = 'delivered'"));

// Set page variables
$page_title = 'My Dashboard - ProFarm';
$active_nav = 'customer';

// Page specific styles
$page_styles = '
<style>
.main-content {
    max-width: 1200px;
    margin: 40px auto;
    padding: 0 20px;
    flex: 1;
}

.dashboard-welcome {
    background: linear-gradient(135deg, var(--fc-green), var(--fc-dark));
    color: white;
    padding: 30px;
    border-radius: 16px;
    margin-bottom: 30px;
}

.dashboard-welcome h1 {
    margin: 0 0 10px 0;
    font-size: 28px;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 25px;
    margin-bottom: 30px;
}

.stat-card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: var(--fc-shad);
    text-align: center;
}

.stat-icon {
    font-size: 40px;
    color: var(--fc-green);
    margin-bottom: 15px;
}

.stat-value {
    font-size: 36px;
    font-weight: 700;
    color: var(--fc-text);
}

.stat-label {
    color: #666;
    margin-top: 5px;
}

.dashboard-section {
    background: white;
    border-radius: 12px;
    box-shadow: var(--fc-shad);
    padding: 25px;
    margin-bottom: 25px;
}

.section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 2px solid var(--fc-lite);
}

.section-title {
    font-size: 20px;
    color: var(--fc-text);
    font-weight: 600;
}

.btn-link {
    color: var(--fc-green);
    text-decoration: none;
    font-weight: 600;
}

.quick-links {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
}

.quick-link {
    background: #f8f9fa;
    padding: 25px;
    border-radius: 12px;
    text-align: center;
    text-decoration: none;
    color: var(--fc-text);
    transition: all 0.3s;
}

.quick-link:hover {
    background: var(--fc-green);
    color: white;
    transform: translateY(-5px);
}

.quick-link i {
    font-size: 36px;
    margin-bottom: 15px;
}

.quick-link span {
    display: block;
    font-weight: 600;
}

@media (max-width: 768px) {
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .quick-links {
        grid-template-columns: repeat(2, 1fr);
    }
}
</style>
';

include '../header.php';
?>

<?php echo $page_styles; ?>

<div class="main-content">
    <div class="dashboard-welcome">
        <h1>Welcome back, <?php echo htmlspecialchars($user['full_name']); ?>!</h1>
        <p>Manage your orders and profile from your personal dashboard.</p>
    </div>
    
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-shopping-bag"></i></div>
            <div class="stat-value"><?php echo $total_orders; ?></div>
            <div class="stat-label">Total Orders</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-clock"></i></div>
            <div class="stat-value"><?php echo $pending_orders; ?></div>
            <div class="stat-label">Pending Orders</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
            <div class="stat-value"><?php echo $delivered_orders; ?></div>
            <div class="stat-label">Delivered</div>
        </div>
    </div>
    
    <div class="dashboard-section">
        <div class="section-header">
            <h2 class="section-title">Quick Actions</h2>
        </div>
        <div class="quick-links">
            <a href="../shop/index.php" class="quick-link">
                <i class="fas fa-shopping-basket"></i>
                <span>Shop Now</span>
            </a>
            <a href="../shop/orders.php" class="quick-link">
                <i class="fas fa-box"></i>
                <span>My Orders</span>
            </a>
            <a href="../shop/wishlist.php" class="quick-link">
                <i class="fas fa-heart"></i>
                <span>Wishlist</span>
            </a>
            <a href="../shop/cart.php" class="quick-link">
                <i class="fas fa-shopping-cart"></i>
                <span>My Cart</span>
            </a>
        </div>
    </div>
    
    <div class="dashboard-section">
        <div class="section-header">
            <h2 class="section-title">Recent Orders</h2>
            <a href="../shop/orders.php" class="btn-link">View All</a>
        </div>
        <?php if(mysqli_num_rows($orders_query) > 0): ?>
        <table class="table">
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Date</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while($order = mysqli_fetch_assoc($orders_query)): ?>
                <tr>
                    <td>#<?php echo $order['order_id']; ?></td>
                    <td><?php echo date('d M Y', strtotime($order['created_at'])); ?></td>
                    <td>₹<?php echo number_format($order['grand_total'], 2); ?></td>
                    <td><span class="badge bg-<?php echo $order['order_status'] == 'delivered' ? 'success' : 'warning'; ?>"><?php echo ucfirst($order['order_status']); ?></span></td>
                    <td><a href="../shop/order-details.php?id=<?php echo $order['order_id']; ?>" class="btn btn-sm btn-primary">View</a></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        <?php else: ?>
        <p class="text-center text-muted">No orders yet. <a href="../shop/index.php">Start shopping!</a></p>
        <?php endif; ?>
    </div>
</div>

<?php include '../footer.PHP'; ?>
