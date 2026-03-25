<?php
// admin/includes/sidebar.php
// Include this file in all admin pages to have consistent sidebar
$current_page = basename($_SERVER['PHP_SELF'], '.php');
?>
<aside class="sidebar">
    <div class="sidebar-logo">
        <i class='bx bxs-leaf'></i>
        <span>Smart<span>Farm</span></span>
    </div>
    
    <div class="sidebar-menu">
        <div class="menu-section">
            <div class="menu-section-title">Main Menu</div>
            <ul class="sidebar-nav">
                <li>
                    <a href="admin_dashboard.php" <?php echo $current_page == 'admin_dashboard' ? 'class="active"' : ''; ?>>
                        <i class='bx bxs-dashboard'></i>
                        Dashboard
                    </a>
                </li>
                <li>
                    <a href="product.php" <?php echo $current_page == 'product' ? 'class="active"' : ''; ?>>
                        <i class='bx bx-package'></i>
                        Products
                    </a>
                </li>
                <li>
                    <a href="orders.php" <?php echo $current_page == 'orders' ? 'class="active"' : ''; ?>>
                        <i class='bx bx-shopping-bag'></i>
                        Orders
                    </a>
                </li>
                <li>
                    <a href="customers.php" <?php echo $current_page == 'customers' ? 'class="active"' : ''; ?>>
                        <i class='bx bx-user'></i>
                        Customers
                    </a>
                </li>
                <li>
                    <a href="farmers/index.php" <?php echo $current_page == 'index' && isset($_GET['page']) && $_GET['page'] == 'farmers' ? 'class="active"' : ''; ?>>
                        <i class='bx bx-leaf'></i>
                        Farmers
                    </a>
                </li>
                <li>
                    <a href="worker_add.php" <?php echo $current_page == 'worker_add' ? 'class="active"' : ''; ?>>
                        <i class='bx bx-user-plus'></i>
                        Workers
                    </a>
                </li>
            </ul>
        </div>

        <div class="menu-section">
            <div class="menu-section-title">Management</div>
            <ul class="sidebar-nav">
                <li>
                    <a href="news_management.php" <?php echo $current_page == 'news_management' ? 'class="active"' : ''; ?>>
                        <i class='bx bx-news'></i>
                        News & Market Prices
                    </a>
                </li>
                <li>
                    <a href="about.php" <?php echo $current_page == 'about' ? 'class="active"' : ''; ?>>
                        <i class='bx bx-info-circle'></i>
                        About Us
                    </a>
                </li>
                <li>
                    <a href="contact.php" <?php echo $current_page == 'contact' ? 'class="active"' : ''; ?>>
                        <i class='bx bx-message-detail'></i>
                        Contact
                    </a>
                </li>
            </ul>
        </div>

        <div class="menu-section">
            <div class="menu-section-title">Account</div>
            <ul class="sidebar-nav">
                <li>
                    <a href="../index.php">
                        <i class='bx bx-home'></i>
                        Visit Website
                    </a>
                </li>
                <li>
                    <a href="admin_logout.php">
                        <i class='bx bx-log-out'></i>
                        Logout
                    </a>
                </li>
            </ul>
        </div>
    </div>
</aside>

<style>
/* Common Sidebar Styles */
.sidebar {
    width: 260px;
    background: linear-gradient(180deg, #1e3a5f 0%, #0f172a 100%);
    color: white;
    position: fixed;
    left: 0;
    top: 0;
    height: 100vh;
    overflow-y: auto;
    z-index: 1000;
}

.sidebar-logo {
    padding: 25px 20px;
    border-bottom: 1px solid rgba(255,255,255,0.1);
    display: flex;
    align-items: center;
    gap: 12px;
}

.sidebar-logo i {
    font-size: 32px;
    color: #4caf50;
}

.sidebar-logo span {
    font-size: 22px;
    font-weight: 700;
}

.sidebar-logo span span {
    color: #4caf50;
}

.sidebar-menu {
    padding: 20px 15px;
}

.menu-section {
    margin-bottom: 25px;
}

.menu-section-title {
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 1px;
    color: rgba(255,255,255,0.4);
    padding: 0 10px;
    margin-bottom: 10px;
}

.sidebar-nav {
    list-style: none;
}

.sidebar-nav li {
    margin-bottom: 5px;
}

.sidebar-nav a {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 15px;
    color: rgba(255,255,255,0.7);
    text-decoration: none;
    border-radius: 10px;
    transition: all 0.3s ease;
    font-size: 14px;
    font-weight: 500;
}

.sidebar-nav a i {
    width: 20px;
    font-size: 18px;
}

.sidebar-nav a:hover,
.sidebar-nav a.active {
    background: rgba(255,255,255,0.1);
    color: white;
    transform: translateX(5px);
}

.sidebar-nav a.active {
    background: #2e7d32;
}

@media (max-width: 768px) {
    .sidebar {
        transform: translateX(-100%);
    }
    .sidebar.active {
        transform: translateX(0);
    }
}
</style>