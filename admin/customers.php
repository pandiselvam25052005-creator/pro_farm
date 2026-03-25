<?php
session_start();
include "../database/db.php";

// Set page title for header
$page_title = "Customer Management";

// Security check
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    if (!isset($_SESSION['admin_id'])) {
        header("Location: admin_login.php");
        exit;
    }
}

/* ==============================
   DELETE CUSTOMER
=================================*/
if(isset($_GET['delete'])){
    $customer_id = intval($_GET['delete']);
    
    // First disable foreign key checks temporarily
    mysqli_query($conn, "SET FOREIGN_KEY_CHECKS = 0");
    
    // Delete all related data in correct order (child tables first)
    // Order items (children of orders)
    mysqli_query($conn, "DELETE oi FROM order_items oi 
                          INNER JOIN orders o ON oi.order_id = o.order_id 
                          WHERE o.user_id = $customer_id");
    
    // Orders
    mysqli_query($conn, "DELETE FROM orders WHERE user_id = $customer_id");
    
    // Wishlist
    mysqli_query($conn, "DELETE FROM wishlist WHERE user_id = $customer_id");
    
    // Farmer products (children of farmers)
    mysqli_query($conn, "DELETE fp FROM farmer_products fp 
                          INNER JOIN farmers f ON fp.farmer_id = f.farmer_id 
                          WHERE f.user_id = $customer_id");
    
    // Farmer orders (children of farmers)
    mysqli_query($conn, "DELETE fo FROM farmer_orders fo 
                          INNER JOIN farmers f ON fo.farmer_id = f.farmer_id 
                          WHERE f.user_id = $customer_id");
    
    // Farmers
    mysqli_query($conn, "DELETE FROM farmers WHERE user_id = $customer_id");
    
    // User addresses
    mysqli_query($conn, "DELETE FROM user_addresses WHERE user_id = $customer_id");
    
    // Finally delete the user
    mysqli_query($conn, "DELETE FROM users WHERE user_id = $customer_id");
    
    // Re-enable foreign key checks
    mysqli_query($conn, "SET FOREIGN_KEY_CHECKS = 1");
    
    $success = "Customer deleted successfully!";
}

/* ==============================
   FETCH ALL USERS AS CUSTOMERS
=================================*/
$search = isset($_GET['search']) ? $_GET['search'] : '';

$where = "WHERE 1=1";
if(!empty($search)) {
    $search_esc = mysqli_real_escape_string($conn, $search);
    $where .= " AND (full_name LIKE '%$search_esc%' OR email LIKE '%$search_esc%' OR phone LIKE '%$search_esc%')";
}

$customers = mysqli_query($conn, "
    SELECT 
        u.user_id,
        u.username,
        u.full_name,
        u.email,
        u.phone,
        u.created_at,
        u.address_line1,
        u.address_line2,
        u.landmark,
        u.city,
        u.state,
        u.pincode,
        (SELECT COUNT(*) FROM orders WHERE user_id = u.user_id) as total_orders,
        (SELECT COALESCE(SUM(grand_total), 0) FROM orders WHERE user_id = u.user_id AND payment_status = 'completed') as total_spent
    FROM users u
    $where
    ORDER BY u.created_at DESC
");

if(!$customers) {
    die("Error fetching customers: " . mysqli_error($conn));
}

// Get statistics
$stats = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT 
        COUNT(*) as total_customers,
        (SELECT COUNT(*) FROM orders) as total_orders,
        (SELECT COALESCE(SUM(grand_total), 0) FROM orders) as total_revenue,
        (SELECT COUNT(DISTINCT user_id) FROM orders) as customers_with_orders
    FROM users
"));

// Include header
include 'components/header.php';

// Include sidebar
include 'components/sidebar.php';
?>

<main class="main-content">
    <div class="top-header">
        <div class="header-title">
            <h1>
                <i class='bx bx-user'></i>
                Customer Management
            </h1>
            <p>Manage and view all registered customers</p>
        </div>
        
        <div class="header-actions">
            <div class="user-profile">
                <i class='bx bx-user-circle'></i>
                <span>Administrator</span>
            </div>
        </div>
    </div>

    <!-- Alert -->
    <?php if(isset($success)): ?>
        <div class="alert alert-success">
            <i class='bx bx-check-circle'></i> <?php echo $success; ?>
        </div>
    <?php endif; ?>

    <!-- Statistics Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">
                <i class='bx bx-users'></i>
            </div>
            <div class="stat-info">
                <h3>Total Users</h3>
                <div class="stat-number"><?php echo number_format($stats['total_customers'] ?: 0); ?></div>
                <div class="stat-trend">Registered customers</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class='bx bx-user-check'></i>
            </div>
            <div class="stat-info">
                <h3>Active Customers</h3>
                <div class="stat-number"><?php echo number_format($stats['customers_with_orders'] ?: 0); ?></div>
                <div class="stat-trend">Made at least one order</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class='bx bx-shopping-bag'></i>
            </div>
            <div class="stat-info">
                <h3>Total Orders</h3>
                <div class="stat-number"><?php echo number_format($stats['total_orders'] ?: 0); ?></div>
                <div class="stat-trend">All orders placed</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class='bx bx-rupee'></i>
            </div>
            <div class="stat-info">
                <h3>Total Revenue</h3>
                <div class="stat-number">₹<?php echo number_format($stats['total_revenue'] ?: 0, 0); ?></div>
                <div class="stat-trend">Lifetime sales</div>
            </div>
        </div>
    </div>

    <!-- Search Section -->
    <div class="filter-section">
        <div class="filter-title">
            <i class='bx bx-search'></i> Search Customers
        </div>
        <form method="GET" class="filter-form">
            <div class="filter-group">
                <label>Search by Name, Email or Phone</label>
                <input type="text" name="search" placeholder="Enter customer name, email or phone..." 
                       value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
            </div>
            <div class="filter-group">
                <label>&nbsp;</label>
                <button type="submit" class="btn-filter">
                    <i class='bx bx-search'></i> Search
                </button>
            </div>
            <div class="filter-group">
                <label>&nbsp;</label>
                <a href="customers.php" class="btn-reset">
                    <i class='bx bx-refresh'></i> Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Customers Table -->
    <div class="table-container">
        <div class="table-header">
            <h2><i class='bx bx-list-ul'></i> Customers List</h2>
            <span class="table-count">
                <i class='bx bx-user'></i> Total: <?php echo mysqli_num_rows($customers); ?>
            </span>
        </div>

        <div class="table-responsive">
            <table class="customers-table">
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Contact</th>
                        <th>Location</th>
                        <th>Joined</th>
                        <th>Orders</th>
                        <th>Total Spent</th>
                        <th>Actions</th>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($customers) > 0): ?>
                            <?php while($customer = mysqli_fetch_assoc($customers)): ?>
                             <tr>
                                <td data-label="Customer">
                                    <div class="customer-info">
                                        <div class="customer-avatar">
                                            <?php echo strtoupper(substr($customer['full_name'], 0, 1)); ?>
                                        </div>
                                        <div>
                                            <div class="customer-name"><?php echo htmlspecialchars($customer['full_name']); ?></div>
                                            <div class="customer-email"><?php echo htmlspecialchars($customer['email']); ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td data-label="Contact"><?php echo $customer['phone'] ?: 'N/A'; ?></td>
                                <td data-label="Location">
                                    <?php 
                                    $location = [];
                                    if($customer['city']) $location[] = $customer['city'];
                                    if($customer['state']) $location[] = $customer['state'];
                                    echo !empty($location) ? implode(', ', $location) : 'Not provided';
                                    ?>
                                </td>
                                <td data-label="Joined"><?php echo date('d M Y', strtotime($customer['created_at'])); ?></td>
                                <td data-label="Orders">
                                    <span class="order-count"><?php echo $customer['total_orders']; ?></span>
                                </td>
                                <td data-label="Total Spent" class="price-cell">
                                    ₹<?php echo number_format($customer['total_spent'], 2); ?>
                                </td>
                                <td data-label="Actions">
                                    <div class="action-buttons">
                                        <button onclick="viewCustomer(<?php echo $customer['user_id']; ?>)" class="btn-view">
                                            <i class='bx bx-eye'></i> View
                                        </button>
                                        <a href="?delete=<?php echo $customer['user_id']; ?>" 
                                           onclick="return confirm('Are you sure you want to delete this customer?\n\nThis will also delete:\n- All orders\n- Order items\n- Wishlist items\n- Addresses\n- Farmer data (if any)\n\nThis action cannot be undone!')" 
                                           class="btn-delete">
                                            <i class='bx bx-trash'></i> Delete
                                        </a>
                                    </div>
                                </td>
                             </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                             <tr>
                                <td colspan="7" class="no-data">
                                    <i class='bx bx-user-x'></i>
                                    <h3>No customers found</h3>
                                    <p>Try adjusting your search criteria or check back later.</p>
                                </td>
                             </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<!-- Customer Details Modal -->
<div class="modal" id="customerModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class='bx bx-user-circle'></i> Customer Details</h3>
            <span class="modal-close" onclick="closeModal()">&times;</span>
        </div>
        <div id="modalContent">
            <div class="loading-spinner">
                <i class='bx bx-loader-alt'></i>
                <p>Loading customer details...</p>
            </div>
        </div>
    </div>
</div>

<style>
    /* Customers Management specific styles */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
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
        background: #2e7d32;
        border-radius: 12px 0 0 12px;
    }

    .stat-card:nth-child(1)::before { background: #2e7d32; }
    .stat-card:nth-child(2)::before { background: #2196f3; }
    .stat-card:nth-child(3)::before { background: #ff9800; }
    .stat-card:nth-child(4)::before { background: #9c27b0; }

    .stat-icon {
        width: 60px;
        height: 60px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
    }

    .stat-card:nth-child(1) .stat-icon { background: #e8f5e9; color: #2e7d32; }
    .stat-card:nth-child(2) .stat-icon { background: #e3f2fd; color: #2196f3; }
    .stat-card:nth-child(3) .stat-icon { background: #fff3e0; color: #ff9800; }
    .stat-card:nth-child(4) .stat-icon { background: #f3e5f5; color: #9c27b0; }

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

    .filter-section {
        background: white;
        border-radius: 12px;
        padding: 25px;
        margin-bottom: 30px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        border: 1px solid #e2e8f0;
    }

    .filter-title {
        font-size: 16px;
        font-weight: 600;
        color: #1e293b;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .filter-title i { color: #2e7d32; }

    .filter-form {
        display: flex;
        gap: 15px;
        align-items: flex-end;
        flex-wrap: wrap;
    }

    .filter-group {
        flex: 1;
        min-width: 200px;
    }

    .filter-group label {
        display: block;
        font-size: 12px;
        color: #64748b;
        margin-bottom: 6px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .filter-group input {
        width: 100%;
        padding: 10px 12px;
        border: 2px solid #e2e8f0;
        border-radius: 8px;
        font-size: 14px;
        transition: all 0.3s;
        background: #f8fafc;
    }

    .filter-group input:focus {
        border-color: #2e7d32;
        outline: none;
        background: white;
        box-shadow: 0 0 0 3px rgba(46,125,50,0.1);
    }

    .btn-filter {
        padding: 10px 24px;
        background: #2e7d32;
        color: white;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.3s;
    }

    .btn-filter:hover {
        background: #1b5e20;
        transform: translateY(-2px);
    }

    .btn-reset {
        padding: 10px 24px;
        background: #f8fafc;
        color: #64748b;
        border: 2px solid #e2e8f0;
        border-radius: 8px;
        text-decoration: none;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.3s;
    }

    .btn-reset:hover {
        background: #ffebee;
        border-color: #f44336;
        color: #c62828;
    }

    .table-container {
        background: white;
        border-radius: 12px;
        padding: 25px;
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

    .customers-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 14px;
        min-width: 800px;
    }

    .customers-table th {
        background: #f8fafc;
        padding: 14px;
        text-align: left;
        font-weight: 600;
        color: #64748b;
        font-size: 12px;
        text-transform: uppercase;
        border-bottom: 2px solid #e2e8f0;
    }

    .customers-table td {
        padding: 16px 14px;
        border-bottom: 1px solid #e2e8f0;
        vertical-align: middle;
    }

    .customers-table tbody tr:hover {
        background: #f8fafc;
    }

    .customer-info {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .customer-avatar {
        width: 40px;
        height: 40px;
        background: linear-gradient(135deg, #2e7d32, #4caf50);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 16px;
        font-weight: 600;
    }

    .customer-name {
        font-weight: 600;
        color: #1e293b;
        margin-bottom: 4px;
    }

    .customer-email {
        font-size: 12px;
        color: #64748b;
    }

    .order-count {
        display: inline-block;
        background: #e8f5e9;
        color: #2e7d32;
        padding: 4px 10px;
        border-radius: 20px;
        font-weight: 600;
        font-size: 13px;
    }

    .price-cell {
        font-weight: 700;
        color: #2e7d32;
    }

    .action-buttons {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }

    .btn-view {
        background: #2196f3;
        color: white;
        padding: 6px 12px;
        border-radius: 6px;
        text-decoration: none;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        border: none;
        transition: all 0.3s;
    }

    .btn-view:hover {
        background: #1976d2;
        transform: translateY(-2px);
    }

    .btn-delete {
        background: #f44336;
        color: white;
        padding: 6px 12px;
        border-radius: 6px;
        text-decoration: none;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        border: none;
        transition: all 0.3s;
    }

    .btn-delete:hover {
        background: #c62828;
        transform: translateY(-2px);
    }

    .no-data {
        text-align: center;
        padding: 60px !important;
    }

    .no-data i {
        font-size: 60px;
        color: #cbd5e1;
        margin-bottom: 15px;
        display: block;
    }

    .no-data h3 {
        color: #64748b;
        margin-bottom: 10px;
    }

    .no-data p {
        color: #94a3b8;
        font-size: 14px;
    }

    /* Modal Styles */
    .modal {
        display: none;
        position: fixed;
        z-index: 2000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0,0,0,0.5);
        animation: fadeIn 0.3s;
    }

    .modal.show {
        display: flex;
        justify-content: center;
        align-items: center;
    }

    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }

    .modal-content {
        background-color: white;
        border-radius: 12px;
        width: 90%;
        max-width: 500px;
        max-height: 90vh;
        overflow-y: auto;
        animation: slideUp 0.3s;
    }

    @keyframes slideUp {
        from { transform: translateY(50px); opacity: 0; }
        to { transform: translateY(0); opacity: 1; }
    }

    .modal-header {
        padding: 20px 25px;
        border-bottom: 2px solid #e2e8f0;
        display: flex;
        justify-content: space-between;
        align-items: center;
        position: sticky;
        top: 0;
        background: white;
        z-index: 1;
    }

    .modal-header h3 {
        color: #1e293b;
        font-size: 18px;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .modal-header h3 i {
        color: #2e7d32;
    }

    .modal-close {
        font-size: 28px;
        font-weight: bold;
        cursor: pointer;
        color: #64748b;
        transition: color 0.3s;
    }

    .modal-close:hover {
        color: #f44336;
    }

    .loading-spinner {
        text-align: center;
        padding: 40px;
    }

    .loading-spinner i {
        font-size: 40px;
        color: #2e7d32;
        animation: spin 1s linear infinite;
    }

    @keyframes spin {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }

    .detail-row {
        display: flex;
        padding: 15px 25px;
        border-bottom: 1px solid #e2e8f0;
    }

    .detail-label {
        width: 120px;
        font-weight: 600;
        color: #64748b;
        font-size: 13px;
    }

    .detail-value {
        flex: 1;
        color: #1e293b;
        font-size: 14px;
        word-break: break-word;
    }

    /* Responsive Design */
    @media (max-width: 768px) {
        .stats-grid {
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 15px;
        }
        
        .stat-card {
            padding: 18px;
        }
        
        .stat-icon {
            width: 50px;
            height: 50px;
            font-size: 20px;
        }
        
        .stat-info .stat-number {
            font-size: 22px;
        }
        
        .filter-form {
            flex-direction: column;
        }
        
        .filter-group {
            width: 100%;
        }
        
        .filter-group:last-child {
            display: flex;
            gap: 10px;
        }
        
        .btn-filter, .btn-reset {
            flex: 1;
            justify-content: center;
        }
        
        .customers-table th,
        .customers-table td {
            padding: 12px 10px;
        }
        
        .customers-table td:before {
            content: attr(data-label);
            font-weight: 600;
            margin-right: 10px;
            display: inline-block;
            color: #64748b;
        }
        
        .customer-info {
            flex-direction: column;
            text-align: center;
        }
        
        .action-buttons {
            flex-direction: column;
        }
        
        .modal-content {
            width: 95%;
            margin: 20px;
        }
        
        .detail-row {
            flex-direction: column;
            gap: 5px;
        }
        
        .detail-label {
            width: 100%;
        }
    }

    @media (max-width: 480px) {
        .stats-grid {
            grid-template-columns: 1fr;
        }
        
        .table-header {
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

    function viewCustomer(customerId) {
        const modal = document.getElementById('customerModal');
        const modalContent = document.getElementById('modalContent');
        
        modal.classList.add('show');
        modalContent.innerHTML = `
            <div class="loading-spinner">
                <i class='bx bx-loader-alt'></i>
                <p>Loading customer details...</p>
            </div>
        `;
        
        fetch('get_customer_details.php?id=' + customerId)
            .then(response => response.json())
            .then(data => {
                if(data.success) {
                    displayCustomerDetails(data.customer);
                } else {
                    modalContent.innerHTML = '<div class="detail-row" style="text-align: center; color: #f44336;">Error loading customer details</div>';
                }
            })
            .catch(error => {
                modalContent.innerHTML = '<div class="detail-row" style="text-align: center; color: #f44336;">Error loading customer details</div>';
            });
    }

    function displayCustomerDetails(customer) {
        const address = customer.address_line1 ? 
            `${customer.address_line1}${customer.address_line2 ? ', ' + customer.address_line2 : ''}${customer.landmark ? ', ' + customer.landmark : ''}, ${customer.city}, ${customer.state} - ${customer.pincode}` : 
            'No address provided';

        const html = `
            <div class="detail-row">
                <div class="detail-label">Full Name:</div>
                <div class="detail-value"><strong>${escapeHtml(customer.full_name)}</strong></div>
            </div>
            <div class="detail-row">
                <div class="detail-label">Username:</div>
                <div class="detail-value">@${escapeHtml(customer.username)}</div>
            </div>
            <div class="detail-row">
                <div class="detail-label">Email:</div>
                <div class="detail-value">${escapeHtml(customer.email)}</div>
            </div>
            <div class="detail-row">
                <div class="detail-label">Phone:</div>
                <div class="detail-value">${escapeHtml(customer.phone) || 'N/A'}</div>
            </div>
            <div class="detail-row">
                <div class="detail-label">Address:</div>
                <div class="detail-value">${escapeHtml(address)}</div>
            </div>
            <div class="detail-row">
                <div class="detail-label">Member Since:</div>
                <div class="detail-value">${new Date(customer.created_at).toLocaleDateString('en-IN', { day: 'numeric', month: 'long', year: 'numeric' })}</div>
            </div>
            <div class="detail-row">
                <div class="detail-label">Total Orders:</div>
                <div class="detail-value"><strong>${customer.total_orders || 0}</strong></div>
            </div>
            <div class="detail-row">
                <div class="detail-label">Total Spent:</div>
                <div class="detail-value"><strong style="color: #2e7d32;">₹${parseFloat(customer.total_spent || 0).toFixed(2)}</strong></div>
            </div>
        `;
        
        document.getElementById('modalContent').innerHTML = html;
    }

    function escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function closeModal() {
        const modal = document.getElementById('customerModal');
        modal.classList.remove('show');
    }

    // Close modal when clicking outside
    window.onclick = function(event) {
        const modal = document.getElementById('customerModal');
        if(event.target == modal) {
            modal.classList.remove('show');
        }
    }

    // Close modal with Escape key
    document.addEventListener('keydown', function(event) {
        if(event.key === 'Escape') {
            closeModal();
        }
    });
</script>

<?php
// Close body and html tags
?>
</body>
</html>