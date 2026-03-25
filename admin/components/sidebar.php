<?php
// admin/components/sidebar.php
// Reusable admin sidebar component

// Get current page name for active state detection
$current_page = basename($_SERVER['PHP_SELF']);

// Function to check if a link is active
function isActive($pageName, $currentPage) {
    return $pageName === $currentPage ? 'active' : '';
}

// Function to get counts from database with error handling
function getCounts($conn) {
    static $counts = null;
    if ($counts === null) {
        $counts = [
            'products' => 0,
            'pending_orders' => 0,
            'farmers' => 0,
            'workers' => 0,
            'pending_salaries' => 0,
            'pending_deliveries' => 0
        ];
        
        // Get product count
        $check = mysqli_query($conn, "SHOW TABLES LIKE 'farm_products'");
        if ($check && mysqli_num_rows($check) == 1) {
            $res = mysqli_query($conn, "SELECT COUNT(*) as total FROM farm_products");
            if ($res && $row = mysqli_fetch_assoc($res)) {
                $counts['products'] = $row['total'];
            }
        }
        
        // Get pending orders count
        $check = mysqli_query($conn, "SHOW TABLES LIKE 'orders'");
        if ($check && mysqli_num_rows($check) == 1) {
            // First check if order_status column exists
            $col_check = mysqli_query($conn, "SHOW COLUMNS FROM orders LIKE 'order_status'");
            if ($col_check && mysqli_num_rows($col_check) > 0) {
                $res = mysqli_query($conn, "SELECT COUNT(*) as total FROM orders WHERE order_status = 'pending'");
                if ($res && $row = mysqli_fetch_assoc($res)) {
                    $counts['pending_orders'] = $row['total'];
                }
            } else {
                // If column doesn't exist, just get total orders
                $res = mysqli_query($conn, "SELECT COUNT(*) as total FROM orders");
                if ($res && $row = mysqli_fetch_assoc($res)) {
                    $counts['pending_orders'] = $row['total'];
                }
            }
        }
        
        // Get farmers count
        $check = mysqli_query($conn, "SHOW TABLES LIKE 'farmers'");
        if ($check && mysqli_num_rows($check) == 1) {
            $res = mysqli_query($conn, "SELECT COUNT(*) as total FROM farmers");
            if ($res && $row = mysqli_fetch_assoc($res)) {
                $counts['farmers'] = $row['total'];
            }
        }
        
        // Get workers count
        $check = mysqli_query($conn, "SHOW TABLES LIKE 'workers'");
        if ($check && mysqli_num_rows($check) == 1) {
            // Check if is_active column exists
            $col_check = mysqli_query($conn, "SHOW COLUMNS FROM workers LIKE 'is_active'");
            if ($col_check && mysqli_num_rows($col_check) > 0) {
                $res = mysqli_query($conn, "SELECT COUNT(*) as total FROM workers WHERE is_active = 1");
            } else {
                $res = mysqli_query($conn, "SELECT COUNT(*) as total FROM workers");
            }
            if ($res && $row = mysqli_fetch_assoc($res)) {
                $counts['workers'] = $row['total'];
            }
        }
        
        // Get pending salaries count with error handling
        $check = mysqli_query($conn, "SHOW TABLES LIKE 'salary_payments'");
        if ($check && mysqli_num_rows($check) == 1) {
            // Check what columns exist in salary_payments table
            $col_check = mysqli_query($conn, "SHOW COLUMNS FROM salary_payments");
            if ($col_check) {
                $columns = [];
                while ($col = mysqli_fetch_assoc($col_check)) {
                    $columns[] = $col['Field'];
                }
                
                // Check if payment_status or status column exists
                if (in_array('payment_status', $columns)) {
                    $res = mysqli_query($conn, "SELECT COUNT(*) as total FROM salary_payments WHERE payment_status = 'pending'");
                } elseif (in_array('status', $columns)) {
                    $res = mysqli_query($conn, "SELECT COUNT(*) as total FROM salary_payments WHERE status = 'pending'");
                } else {
                    // If no status column, count all
                    $res = mysqli_query($conn, "SELECT COUNT(*) as total FROM salary_payments");
                }
                
                if ($res && $row = mysqli_fetch_assoc($res)) {
                    $counts['pending_salaries'] = $row['total'];
                }
            }
        }
        
        // Get pending deliveries count with error handling
        $check = mysqli_query($conn, "SHOW TABLES LIKE 'deliveries'");
        if ($check && mysqli_num_rows($check) == 1) {
            // Check what columns exist in deliveries table
            $col_check = mysqli_query($conn, "SHOW COLUMNS FROM deliveries");
            if ($col_check) {
                $columns = [];
                while ($col = mysqli_fetch_assoc($col_check)) {
                    $columns[] = $col['Field'];
                }
                
                // Check for delivery_status or status column
                if (in_array('delivery_status', $columns)) {
                    $res = mysqli_query($conn, "SELECT COUNT(*) as total FROM deliveries WHERE delivery_status = 'pending'");
                } elseif (in_array('status', $columns)) {
                    $res = mysqli_query($conn, "SELECT COUNT(*) as total FROM deliveries WHERE status = 'pending'");
                } else {
                    // If no status column, count all
                    $res = mysqli_query($conn, "SELECT COUNT(*) as total FROM deliveries");
                }
                
                if ($res && $row = mysqli_fetch_assoc($res)) {
                    $counts['pending_deliveries'] = $row['total'];
                }
            }
        }
    }
    return $counts;
}

// Check if $conn is defined and valid
if (!isset($conn) || !$conn) {
    // If no database connection, set counts to 0
    $counts = [
        'products' => 0,
        'pending_orders' => 0,
        'farmers' => 0,
        'workers' => 0,
        'pending_salaries' => 0,
        'pending_deliveries' => 0
    ];
} else {
    $counts = getCounts($conn);
}
?>

<style>
    /* Sidebar specific styles */
    .admin-sidebar {
        width: 280px;
        background: linear-gradient(180deg, #1a472a 0%, #0a2f1a 100%);
        color: white;
        position: fixed;
        left: 0;
        top: 0;
        height: 100vh;
        overflow-y: auto;
        z-index: 1000;
        transition: all 0.3s ease;
        box-shadow: 2px 0 10px rgba(0,0,0,0.1);
    }

    /* Custom scrollbar for sidebar */
    .admin-sidebar::-webkit-scrollbar {
        width: 5px;
    }

    .admin-sidebar::-webkit-scrollbar-track {
        background: rgba(255,255,255,0.1);
    }

    .admin-sidebar::-webkit-scrollbar-thumb {
        background: rgba(255,255,255,0.3);
        border-radius: 5px;
    }

    .admin-sidebar-logo {
        padding: 25px 20px;
        border-bottom: 2px solid rgba(255,255,255,0.1);
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 10px;
    }

    .admin-sidebar-logo i {
        font-size: 36px;
        color: #ffc107;
        filter: drop-shadow(0 2px 4px rgba(0,0,0,0.2));
    }

    .admin-sidebar-logo span {
        font-size: 24px;
        font-weight: 700;
        background: linear-gradient(135deg, #fff 0%, #ffc107 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }

    .admin-sidebar-logo span span {
        color: #ffc107;
        -webkit-text-fill-color: #ffc107;
    }

    .admin-sidebar-menu {
        padding: 20px 15px;
    }

    .menu-section {
        margin-bottom: 30px;
    }

    .menu-section-title {
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: 1.5px;
        color: rgba(255,255,255,0.5);
        padding: 0 12px;
        margin-bottom: 12px;
        font-weight: 600;
    }

    .sidebar-nav {
        list-style: none;
        padding: 0;
        margin: 0;
    }

    .sidebar-nav li {
        margin-bottom: 5px;
    }

    .sidebar-nav a {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 16px;
        color: rgba(255,255,255,0.8);
        text-decoration: none;
        border-radius: 12px;
        transition: all 0.3s ease;
        font-size: 14px;
        font-weight: 500;
        position: relative;
        overflow: hidden;
    }

    .sidebar-nav a::before {
        content: '';
        position: absolute;
        left: 0;
        top: 0;
        height: 100%;
        width: 3px;
        background: #ffc107;
        transform: scaleY(0);
        transition: transform 0.3s ease;
    }

    .sidebar-nav a:hover::before,
    .sidebar-nav a.active::before {
        transform: scaleY(1);
    }

    .sidebar-nav a i {
        width: 22px;
        font-size: 18px;
        transition: transform 0.3s ease;
    }

    .sidebar-nav a:hover i {
        transform: translateX(3px);
    }

    .sidebar-nav a:hover,
    .sidebar-nav a.active {
        background: rgba(255,255,255,0.12);
        color: white;
        transform: translateX(5px);
    }

    .sidebar-nav a.active {
        background: rgba(255,193,7,0.15);
        color: #ffc107;
        font-weight: 600;
    }

    .sidebar-nav a .badge {
        margin-left: auto;
        background: #ff4757;
        color: white;
        padding: 2px 8px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
        animation: pulse 2s infinite;
    }

    @keyframes pulse {
        0% {
            box-shadow: 0 0 0 0 rgba(255,71,87,0.4);
        }
        70% {
            box-shadow: 0 0 0 5px rgba(255,71,87,0);
        }
        100% {
            box-shadow: 0 0 0 0 rgba(255,71,87,0);
        }
    }

    /* Menu toggle button */
    .menu-toggle {
        display: none;
        position: fixed;
        top: 20px;
        left: 20px;
        z-index: 1001;
        background: #2e7d32;
        color: white;
        border: none;
        padding: 12px 16px;
        border-radius: 10px;
        cursor: pointer;
        font-size: 20px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.2);
        transition: all 0.3s ease;
    }

    .menu-toggle:hover {
        background: #1b5e20;
        transform: scale(1.05);
    }

    /* Responsive sidebar */
    @media (max-width: 768px) {
        .admin-sidebar {
            transform: translateX(-100%);
            width: 280px;
        }
        .admin-sidebar.active {
            transform: translateX(0);
        }
        .menu-toggle {
            display: block;
        }
        body.sidebar-open {
            overflow: hidden;
        }
    }

    /* Overlay for mobile */
    .sidebar-overlay {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0,0,0,0.5);
        z-index: 999;
        backdrop-filter: blur(2px);
    }

    .sidebar-overlay.active {
        display: block;
    }

    @media (max-width: 768px) {
        .sidebar-overlay.active {
            display: block;
        }
    }
</style>

<aside class="admin-sidebar" id="adminSidebar">
    <div class="admin-sidebar-logo">
        <i class='bx bxs-tree'></i>
        <span>Agri<span>Hub</span></span>
    </div>
    
    <div class="admin-sidebar-menu">
        <!-- Main Menu Section -->
        <div class="menu-section">
            <div class="menu-section-title">Main Menu</div>
            <ul class="sidebar-nav">
                <li>
                    <a href="admin_dashboard.php" class="<?php echo isActive('admin_dashboard.php', $current_page); ?>">
                        <i class='bx bxs-dashboard'></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="product.php" class="<?php echo isActive('product.php', $current_page); ?>">
                        <i class='bx bx-package'></i>
                        <span>Products</span>
                        <?php if(isset($counts['products']) && $counts['products'] > 0): ?>
                            <span class="badge"><?php echo $counts['products']; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li>
                    <a href="orders.php" class="<?php echo isActive('orders.php', $current_page); ?>">
                        <i class='bx bx-shopping-bag'></i>
                        <span>Orders</span>
                        <?php if(isset($counts['pending_orders']) && $counts['pending_orders'] > 0): ?>
                            <span class="badge"><?php echo $counts['pending_orders']; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li>
                    <a href="customers.php" class="<?php echo isActive('customers.php', $current_page); ?>">
                        <i class='bx bx-user'></i>
                        <span>Customers</span>
                    </a>
                </li>
                <li>
                    <a href="farmers-management.php" class="<?php echo isActive('farmers-management.php', $current_page); ?>">
                        <i class='bx bx-leaf'></i>
                        <span>Farmers</span>
                        <?php if(isset($counts['farmers']) && $counts['farmers'] > 0): ?>
                            <span class="badge"><?php echo $counts['farmers']; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li>
                    <a href="integrated_farming.php" class="<?php echo isActive('integrated_farming.php', $current_page); ?>">
                        <i class='bx bx-grid-alt'></i>
                        <span>Integrated Farming</span>
                    </a>
                </li>
                <li>
                    <a href="worker_add.php" class="<?php echo isActive('worker_management.php', $current_page); ?>">
                        <i class='bx bx-user-plus'></i>
                        <span>Workers</span>
                        <?php if(isset($counts['workers']) && $counts['workers'] > 0): ?>
                            <span class="badge"><?php echo $counts['workers']; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
            </ul>
        </div>

        <!-- Management Section -->
        <div class="menu-section">
            <div class="menu-section-title">Management</div>
            <ul class="sidebar-nav">
                <li>
                    <a href="worker_salary.php" class="<?php echo isActive('worker_salary.php', $current_page); ?>">
                        <i class='bx bx-money'></i>
                        <span>Salary Management</span>
                        <?php if(isset($counts['pending_salaries']) && $counts['pending_salaries'] > 0): ?>
                            <span class="badge"><?php echo $counts['pending_salaries']; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li>
                    <a href="delivery_management.php" class="<?php echo isActive('delivery_management.php', $current_page); ?>">
                        <i class='bx bx-truck'></i>
                        <span>Delivery Management</span>
                        <?php if(isset($counts['pending_deliveries']) && $counts['pending_deliveries'] > 0): ?>
                            <span class="badge"><?php echo $counts['pending_deliveries']; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li>
                    <a href="about.php" class="<?php echo isActive('about.php', $current_page); ?>">
                        <i class='bx bx-info-circle'></i>
                        <span>About Us</span>
                    </a>
                </li>
                <li>
                    <a href="news_management.php" class="<?php echo isActive('news_management.php', $current_page); ?>">
                        <i class='bx bx-news'></i>
                        <span>News Management</span>
                    </a>
                </li>
                <li>
                    <a href="contact.php" class="<?php echo isActive('contact.php', $current_page); ?>">
                        <i class='bx bx-message-detail'></i>
                        <span>Contact Messages</span>
                    </a>
                </li>
            </ul>
        </div>

        <!-- Reports Section -->
        <div class="menu-section">
            <div class="menu-section-title">Reports</div>
            <ul class="sidebar-nav">
                <li>
                    <a href="sales_report.php" class="<?php echo isActive('sales_report.php', $current_page); ?>">
                        <i class='bx bx-bar-chart-alt-2'></i>
                        <span>Sales Report</span>
                    </a>
                </li>
                
            </ul>
        </div>

        <!-- Account Section -->
        <div class="menu-section">
            <div class="menu-section-title">Account</div>
            <ul class="sidebar-nav">
                <li>
                    <a href="../index.php" target="_blank">
                        <i class='bx bx-home'></i>
                        <span>Visit Website</span>
                    </a>
                </li>
                <li>
                    <a href="admin_settings.php" class="<?php echo isActive('admin_settings.php', $current_page); ?>">
                        <i class='bx bx-cog'></i>
                        <span>Settings</span>
                    </a>
                </li>
                <li>
                    <a href="admin_logout.php">
                        <i class='bx bx-log-out'></i>
                        <span>Logout</span>
                    </a>
                </li>
            </ul>
        </div>
    </div>
</aside>

<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

<button class="menu-toggle" onclick="toggleSidebar()">
    <i class='bx bx-menu'></i>
</button>

<script>
function toggleSidebar() {
    const sidebar = document.getElementById('adminSidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const body = document.body;
    
    sidebar.classList.toggle('active');
    overlay.classList.toggle('active');
    body.classList.toggle('sidebar-open');
}

function closeSidebar() {
    const sidebar = document.getElementById('adminSidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const body = document.body;
    
    sidebar.classList.remove('active');
    overlay.classList.remove('active');
    body.classList.remove('sidebar-open');
}

// Close sidebar when clicking outside on mobile
document.addEventListener('click', function(event) {
    const sidebar = document.getElementById('adminSidebar');
    const toggle = document.querySelector('.menu-toggle');
    const overlay = document.getElementById('sidebarOverlay');
    
    if (window.innerWidth <= 768 && sidebar && sidebar.classList.contains('active')) {
        if (!sidebar.contains(event.target) && !toggle.contains(event.target) && !overlay.contains(event.target)) {
            closeSidebar();
        }
    }
});

// Handle window resize
window.addEventListener('resize', function() {
    const sidebar = document.getElementById('adminSidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const body = document.body;
    
    if (window.innerWidth > 768 && sidebar && sidebar.classList.contains('active')) {
        closeSidebar();
    }
});

// Add active state based on URL path
document.addEventListener('DOMContentLoaded', function() {
    const currentPath = window.location.pathname;
    const links = document.querySelectorAll('.sidebar-nav a');
    
    links.forEach(link => {
        const href = link.getAttribute('href');
        if (href && currentPath.includes(href) && href !== '#') {
            link.classList.add('active');
        }
    });
});
</script>