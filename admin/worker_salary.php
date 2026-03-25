<?php
session_start();
include "../database/db.php";

// Set page title for header
$page_title = "Salary Management";

// Security check
if(!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    if(!isset($_SESSION['admin_id'])){
        header("Location: admin_login.php");
        exit;
    }
}

error_reporting(E_ALL);
ini_set('display_errors', 1);

// ==================== PAY SALARY ====================
if(isset($_POST['pay_salary'])){
    $worker_code = mysqli_real_escape_string($conn, $_POST['worker_code']);
    $amount = floatval($_POST['amount']);
    $month = mysqli_real_escape_string($conn, $_POST['month']);
    $year = intval($_POST['year']);
    
    // Get worker_id from worker_code
    $wres = mysqli_query($conn, "SELECT worker_id FROM workers WHERE worker_code='$worker_code'");
    if($wres && mysqli_num_rows($wres) > 0){
        $wdata = mysqli_fetch_assoc($wres);
        $worker_id = $wdata['worker_id'];
        
        $sql = "INSERT INTO salary_payments (worker_id, amount, month, year, paid_date) 
                VALUES ($worker_id, $amount, '$month', $year, NOW())";
        
        if(mysqli_query($conn, $sql)){
            header("Location: " . $_SERVER['PHP_SELF'] . "?msg=paid");
            exit();
        } else {
            $error = "Error: " . mysqli_error($conn);
        }
    } else {
        $error = "Worker not found!";
    }
}

// ==================== DELETE PAYMENT ====================
if(isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])){
    $id = intval($_GET['id']);
    
    $sql = "DELETE FROM salary_payments WHERE id = $id";
    
    if(mysqli_query($conn, $sql)){
        header("Location: " . $_SERVER['PHP_SELF'] . "?msg=deleted");
        exit();
    } else {
        $error = "Error: " . mysqli_error($conn);
    }
}

// ==================== FETCH DATA ====================
$workers = mysqli_query($conn, "SELECT * FROM workers WHERE is_active = 1 ORDER BY name ASC");
$payments = mysqli_query($conn, "SELECT sp.*, w.name as wname, w.worker_code, w.designation 
                                 FROM salary_payments sp 
                                 JOIN workers w ON sp.worker_id = w.worker_id 
                                 ORDER BY sp.paid_date DESC");

if(!$payments){
    $pay_error = mysqli_error($conn);
    $payments = null;
}

$total_res = mysqli_query($conn, "SELECT SUM(amount) as total, COUNT(*) as cnt FROM salary_payments");
$total_data = mysqli_fetch_assoc($total_res);
$total_salary = $total_data['total'] ?? 0;
$total_payments = $total_data['cnt'] ?? 0;
$total_workers = mysqli_num_rows($workers);

// Include header
include 'components/header.php';

// Include sidebar
include 'components/sidebar.php';
?>

<main class="main-content">
    <div class="top-header">
        <div class="header-title">
            <h1>
                <i class="fas fa-money-bill-wave"></i>
                Salary Management
            </h1>
            <p>Manage worker salaries and payment history</p>
        </div>
        
        <div class="header-actions">
            <div class="user-profile">
                <i class='bx bx-user-circle'></i>
                <span>Administrator</span>
            </div>
        </div>
    </div>

    <!-- ALERTS -->
    <?php if(isset($_GET['msg'])): ?>
    <div class="alert alert-<?php echo $_GET['msg'] == 'paid' ? 'success' : 'success'; ?>">
        <i class="fas fa-<?php echo $_GET['msg'] == 'paid' ? 'check-circle' : 'trash-alt'; ?>"></i>
        <?php echo $_GET['msg'] == 'paid' ? '✓ Salary paid successfully!' : '✓ Payment deleted successfully!'; ?>
    </div>
    <?php endif; ?>

    <?php if(isset($error)): ?>
    <div class="alert alert-error">
        <i class="fas fa-exclamation-circle"></i> ✗ <?php echo $error; ?>
    </div>
    <?php endif; ?>

    <?php if(isset($pay_error)): ?>
    <div class="alert alert-error">
        <i class="fas fa-database"></i> ✗ Table Error: <?php echo $pay_error; ?>
    </div>
    <?php endif; ?>

    <!-- STATS CARDS -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon salary">
                <i class="fas fa-money-bill-wave"></i>
            </div>
            <div class="stat-info">
                <h3>Total Salary Paid</h3>
                <div class="stat-number">₹<?php echo number_format($total_salary, 2); ?></div>
                <div class="stat-trend">Lifetime payments</div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon payments">
                <i class="fas fa-file-invoice-dollar"></i>
            </div>
            <div class="stat-info">
                <h3>Total Payments</h3>
                <div class="stat-number"><?php echo $total_payments; ?></div>
                <div class="stat-trend">Salary transactions</div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon workers">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-info">
                <h3>Total Workers</h3>
                <div class="stat-number"><?php echo $total_workers; ?></div>
                <div class="stat-trend">Active staff</div>
            </div>
        </div>
    </div>

    <!-- PAY SALARY FORM -->
    <div class="form-card">
        <h2>
            <i class="fas fa-money-bill-wave"></i>
            Pay Salary
        </h2>
        <form method="POST" action="">
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-user"></i> Select Worker *</label>
                    <select name="worker_code" required>
                        <option value="">-- Choose Worker --</option>
                        <?php 
                        mysqli_data_seek($workers, 0);
                        while($w = mysqli_fetch_assoc($workers)):
                        ?>
                        <option value="<?php echo $w['worker_code']; ?>">
                            <?php echo $w['worker_code']; ?> - <?php echo htmlspecialchars($w['name']); ?> (<?php echo $w['designation']; ?>)
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-rupee-sign"></i> Amount (₹) *</label>
                    <input type="number" name="amount" step="0.01" min="1" placeholder="Enter amount" required>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-calendar-alt"></i> Month *</label>
                    <select name="month" required>
                        <option value="">Select Month</option>
                        <?php
                        $months = ['January','February','March','April','May','June','July','August','September','October','November','December'];
                        foreach($months as $m){
                            $sel = ($m == date('F')) ? 'selected' : '';
                            echo "<option value='$m' $sel>$m</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-calendar-year"></i> Year *</label>
                    <input type="number" name="year" value="<?php echo date('Y'); ?>" min="2020" max="2030" required>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" name="pay_salary" class="btn-save">
                    <i class="fas fa-money-bill-wave"></i> Pay Salary
                </button>
            </div>
        </form>
    </div>

    <!-- PAYMENT HISTORY -->
    <div class="table-card">
        <div class="table-header">
            <h2><i class="fas fa-history"></i> Payment History</h2>
            <span class="table-count">
                <i class="fas fa-file-invoice"></i> Total: <?php echo $total_payments; ?> payments
            </span>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Worker Code</th>
                        <th>Worker Name</th>
                        <th>Designation</th>
                        <th>Amount</th>
                        <th>Month</th>
                        <th>Year</th>
                        <th>Paid Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    if($payments && $total_payments > 0){
                        mysqli_data_seek($payments, 0);
                        while($p = mysqli_fetch_assoc($payments)):
                    ?>
                    <tr>
                        <td data-label="ID">#<?php echo $p['id']; ?></td>
                        <td data-label="Worker Code"><strong><?php echo htmlspecialchars($p['worker_code']); ?></strong></td>
                        <td data-label="Worker Name"><?php echo htmlspecialchars($p['wname']); ?></td>
                        <td data-label="Designation">
                            <span class="designation-badge"><?php echo $p['designation']; ?></span>
                        </td>
                        <td data-label="Amount" class="amount-cell">
                            <strong>₹<?php echo number_format($p['amount'], 2); ?></strong>
                        </td>
                        <td data-label="Month"><?php echo $p['month']; ?></td>
                        <td data-label="Year"><?php echo $p['year']; ?></td>
                        <td data-label="Paid Date"><?php echo date('d M Y', strtotime($p['paid_date'])); ?></td>
                        <td data-label="Actions">
                            <a href="<?php echo $_SERVER['PHP_SELF']; ?>?action=delete&id=<?php echo $p['id']; ?>" 
                               class="btn-delete"
                               onclick="return confirm('Delete this payment record?')" 
                               title="Delete Payment">
                                <i class="fas fa-trash-alt"></i> Delete
                            </a>
                        </td>
                    </tr>
                    <?php 
                        endwhile;
                    } else {
                        echo '<tr><td colspan="9" class="no-data">
                                <i class="fas fa-receipt"></i>
                                <h3>No Payment Records Found</h3>
                                <p>Start by paying salaries to workers.</p>
                              </td></tr>';
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<style>
    /* Salary Management specific styles */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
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
        background: #10b981;
        border-radius: 12px 0 0 12px;
    }

    .stat-card:nth-child(1)::before { background: #10b981; }
    .stat-card:nth-child(2)::before { background: #3b82f6; }
    .stat-card:nth-child(3)::before { background: #f59e0b; }

    .stat-icon {
        width: 60px;
        height: 60px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
    }

    .stat-icon.salary { background: #d1fae5; color: #10b981; }
    .stat-icon.payments { background: #dbeafe; color: #3b82f6; }
    .stat-icon.workers { background: #fef3c7; color: #f59e0b; }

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
    .alert-error { background: #ffebee; color: #c62828; border-left: 4px solid #f44336; }

    .form-card {
        background: white;
        border-radius: 12px;
        padding: 25px;
        margin-bottom: 25px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        border: 1px solid #e2e8f0;
    }

    .form-card h2 {
        margin-bottom: 20px;
        color: #1e293b;
        font-size: 20px;
        border-bottom: 2px solid #e2e8f0;
        padding-bottom: 12px;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .form-row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 20px;
        margin-bottom: 20px;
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
        box-shadow: 0 0 0 3px rgba(46,125,50,0.1);
    }

    .form-actions {
        margin-top: 10px;
        display: flex;
        justify-content: flex-end;
    }

    .btn-save {
        background: #2e7d32;
        color: white;
        padding: 10px 28px;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-size: 14px;
        font-weight: 600;
        transition: all 0.3s;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .btn-save:hover {
        background: #1b5e20;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(46,125,50,0.2);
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
        padding: 14px;
        text-align: left;
        font-weight: 600;
        color: #64748b;
        font-size: 12px;
        text-transform: uppercase;
        border-bottom: 2px solid #e2e8f0;
    }

    .data-table td {
        padding: 14px;
        border-bottom: 1px solid #e2e8f0;
        vertical-align: middle;
    }

    .data-table tbody tr:hover {
        background: #f8fafc;
    }

    .designation-badge {
        display: inline-block;
        padding: 4px 10px;
        border-radius: 20px;
        background: #e8f5e9;
        color: #2e7d32;
        font-size: 12px;
        font-weight: 500;
    }

    .amount-cell strong {
        color: #10b981;
        font-size: 15px;
    }

    .btn-delete {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 12px;
        background: #fee2e2;
        color: #dc2626;
        text-decoration: none;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 600;
        transition: all 0.3s;
        border: none;
        cursor: pointer;
    }

    .btn-delete:hover {
        background: #dc2626;
        color: white;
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

    @media (max-width: 768px) {
        .stats-grid {
            grid-template-columns: 1fr;
            gap: 15px;
        }
        
        .form-row {
            grid-template-columns: 1fr;
            gap: 15px;
        }
        
        .form-actions {
            justify-content: stretch;
        }
        
        .btn-save {
            width: 100%;
            justify-content: center;
        }
        
        .table-header {
            flex-direction: column;
            text-align: center;
        }
        
        .data-table th,
        .data-table td {
            padding: 10px 8px;
            font-size: 12px;
        }
        
        .data-table td:before {
            content: attr(data-label);
            font-weight: 600;
            margin-right: 10px;
            display: inline-block;
            color: #64748b;
        }
        
        .btn-delete {
            width: 100%;
            justify-content: center;
        }
    }
</style>

<script>
    // Auto-hide alerts after 3 seconds
    setTimeout(() => {
        document.querySelectorAll('.alert').forEach(alert => {
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        });
    }, 3000);
</script>

<?php
// Close body and html tags
?>
</body>
</html>