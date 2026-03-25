<?php
session_start();
include "../database/db.php";

// Set page title for header
$page_title = "Worker Management";

// Security check
if(!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    if(!isset($_SESSION['admin_id'])){
        header("Location: admin_login.php");
        exit;
    }
}

error_reporting(E_ALL);
ini_set('display_errors',1);

$edit_mode = false;
$success_msg = '';
$error_msg = '';
$edit_data = [
    'worker_code'=>'','name'=>'','designation'=>'','age'=>'',
    'dob'=>'','mobile'=>'','email'=>'','address'=>'','account_number'=>''
];

// Get counts for dashboard
$total_workers = 0;
$total_customers = 0;
$total_farmers = 0;
$total_products = 0;

// Get total workers count
$workers_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM workers WHERE is_active = 1");
if($workers_query && $row = mysqli_fetch_assoc($workers_query)){
    $total_workers = $row['total'];
}

// Get total customers count
$customers_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM users");
if($customers_query && $row = mysqli_fetch_assoc($customers_query)){
    $total_customers = $row['total'];
}

// Get total farmers count
$farmers_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM farmers");
if($farmers_query && $row = mysqli_fetch_assoc($farmers_query)){
    $total_farmers = $row['total'];
}

// Get total products count
$products_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM farm_products");
if($products_query && $row = mysqli_fetch_assoc($products_query)){
    $total_products = $row['total'];
}

// ==================== ADD WORKER ====================
if(isset($_POST['save'])){
    $code = mysqli_real_escape_string($conn, $_POST['worker_code']);
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $designation = mysqli_real_escape_string($conn, $_POST['designation']);
    $age = (int)$_POST['age'];
    $dob = mysqli_real_escape_string($conn, $_POST['dob']);
    $mobile = mysqli_real_escape_string($conn, $_POST['mobile']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);
    $account = mysqli_real_escape_string($conn, $_POST['account']);
    
    $chk = mysqli_query($conn, "SELECT 1 FROM workers WHERE worker_code='$code'");
    if(mysqli_num_rows($chk)){
        $error_msg = "Worker Code already exists";
    } else {
        mysqli_query($conn, "INSERT INTO workers (worker_code, name, designation, age, dob, mobile, email, address, account_number, is_active) 
                            VALUES('$code', '$name', '$designation', $age, '$dob', '$mobile', '$email', '$address', '$account', 1)");
        header("Location: " . $_SERVER['PHP_SELF'] . "?msg=added");
        exit;
    }
}

// ==================== UPDATE WORKER ====================
elseif(isset($_POST['update'])){
    $code = mysqli_real_escape_string($conn, $_POST['worker_code']);
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $designation = mysqli_real_escape_string($conn, $_POST['designation']);
    $age = (int)$_POST['age'];
    $dob = mysqli_real_escape_string($conn, $_POST['dob']);
    $mobile = mysqli_real_escape_string($conn, $_POST['mobile']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);
    $account = mysqli_real_escape_string($conn, $_POST['account']);
    
    mysqli_query($conn, "UPDATE workers SET name='$name', designation='$designation', age=$age, 
                        dob='$dob', mobile='$mobile', email='$email', address='$address', 
                        account_number='$account' WHERE worker_code='$code'");
    header("Location: " . $_SERVER['PHP_SELF'] . "?msg=updated");
    exit;
}

// ==================== DELETE WORKER ====================
elseif(isset($_GET['delete'])){
    $code = mysqli_real_escape_string($conn, $_GET['delete']);
    mysqli_query($conn, "UPDATE workers SET is_active = 0 WHERE worker_code='$code'");
    header("Location: " . $_SERVER['PHP_SELF'] . "?msg=deleted");
    exit;
}

// ==================== ADD SHIFT ====================
elseif(isset($_POST['save_shift'])){
    $worker_code = mysqli_real_escape_string($conn, $_POST['worker_code']);
    $work_day = mysqli_real_escape_string($conn, $_POST['work_day']);
    $shift = mysqli_real_escape_string($conn, $_POST['shift']);
    
    mysqli_query($conn, "INSERT INTO worker_shifts(worker_code, work_day, shift) 
                         VALUES('$worker_code', '$work_day', '$shift')");
    header("Location: " . $_SERVER['PHP_SELF'] . "?msg=shift_added");
    exit;
}

// ==================== DELETE SHIFT ====================
elseif(isset($_GET['delete_shift'])){
    $shift_id = (int)$_GET['delete_shift'];
    mysqli_query($conn, "DELETE FROM worker_shifts WHERE shift_id=$shift_id");
    header("Location: " . $_SERVER['PHP_SELF'] . "?msg=shift_deleted");
    exit;
}

// ==================== EDIT MODE ====================
elseif(isset($_GET['edit'])){
    $edit_mode = true;
    $code = mysqli_real_escape_string($conn, $_GET['edit']);
    $res = mysqli_query($conn, "SELECT * FROM workers WHERE worker_code='$code'");
    if($res && mysqli_num_rows($res) == 1){
        $edit_data = mysqli_fetch_assoc($res);
    }
}

// ==================== FETCH DATA ====================
$result = mysqli_query($conn, "SELECT * FROM workers WHERE is_active = 1 ORDER BY worker_id DESC");
$shift_res = mysqli_query($conn, "SELECT s.shift_id, s.worker_code, w.name, s.work_day, s.shift 
                                  FROM worker_shifts s JOIN workers w ON s.worker_code = w.worker_code 
                                  WHERE w.is_active = 1 ORDER BY s.shift_id DESC");

// Message handling
if(isset($_GET['msg'])){
    if($_GET['msg'] == 'added') $success_msg = "Worker added successfully!";
    if($_GET['msg'] == 'updated') $success_msg = "Worker updated successfully!";
    if($_GET['msg'] == 'deleted') $success_msg = "Worker deleted successfully!";
    if($_GET['msg'] == 'shift_added') $success_msg = "Shift added successfully!";
    if($_GET['msg'] == 'shift_deleted') $success_msg = "Shift deleted successfully!";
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
                <i class="bx bx-user-plus"></i>
                Worker Management
            </h1>
            <p>Manage farm workers, assign shifts, and track attendance</p>
        </div>
        
        <div class="header-actions">
            <div class="user-profile">
                <i class='bx bx-user-circle'></i>
                <span>Administrator</span>
            </div>
        </div>
    </div>
    
    <!-- Statistics Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="bx bx-user-plus"></i>
            </div>
            <div class="stat-info">
                <h3>Total Workers</h3>
                <div class="stat-number"><?php echo number_format($total_workers); ?></div>
                <div class="stat-trend">Active staff members</div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">
                <i class="bx bx-user"></i>
            </div>
            <div class="stat-info">
                <h3>Total Customers</h3>
                <div class="stat-number"><?php echo number_format($total_customers); ?></div>
                <div class="stat-trend">Registered users</div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">
                <i class="bx bx-leaf"></i>
            </div>
            <div class="stat-info">
                <h3>Total Farmers</h3>
                <div class="stat-number"><?php echo number_format($total_farmers); ?></div>
                <div class="stat-trend">Registered farmers</div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">
                <i class="bx bx-package"></i>
            </div>
            <div class="stat-info">
                <h3>Total Products</h3>
                <div class="stat-number"><?php echo number_format($total_products); ?></div>
                <div class="stat-trend">In inventory</div>
            </div>
        </div>
    </div>
    
    <!-- Quick Action Buttons -->
    <div class="action-buttons-container">
        <a href="worker_salary.php" class="action-btn salary">
            <i class="bx bx-money"></i>
            Salary Management
        </a>
        <a href="delivery_management.php" class="action-btn delivery">
            <i class="bx bx-truck"></i>
            Delivery Management
        </a>
        <a href="admin_dashboard.php" class="action-btn workers">
            <i class="bx bx-stats"></i>
            View Dashboard
        </a>
    </div>
    
    <?php if($success_msg): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?php echo $success_msg; ?>
        </div>
    <?php endif; ?>
    
    <?php if($error_msg): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i> <?php echo $error_msg; ?>
        </div>
    <?php endif; ?>
    
    <!-- Add/Edit Worker Form -->
    <div class="form-card">
        <h2>
            <i class="bx <?php echo $edit_mode ? 'bx-edit-alt' : 'bx-plus-circle'; ?>"></i>
            <?php echo $edit_mode ? 'Edit Worker' : 'Add New Worker'; ?>
        </h2>
        <form method="POST">
            <?php if($edit_mode): ?>
                <input type="hidden" name="worker_code" value="<?php echo $edit_data['worker_code']; ?>">
            <?php endif; ?>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="bx bx-hash"></i> Worker Code *</label>
                    <input type="text" name="worker_code" placeholder="e.g., WRK001" 
                           value="<?php echo htmlspecialchars($edit_data['worker_code']); ?>" 
                           <?php echo $edit_mode ? 'readonly' : 'required'; ?>>
                </div>
                <div class="form-group">
                    <label><i class="bx bx-user"></i> Full Name *</label>
                    <input type="text" name="name" placeholder="Enter full name" 
                           value="<?php echo htmlspecialchars($edit_data['name']); ?>" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="bx bx-briefcase"></i> Designation *</label>
                    <select name="designation" required>
                        <option value="">Select Designation</option>
                        <?php
                        $roles = ["Farm Manager","Supervisor","Field Worker","Harvester","Planter","Irrigator","Equipment Operator","Helper","Delivery Driver"];
                        foreach($roles as $r){
                            $sel = ($edit_data['designation'] === $r) ? 'selected' : '';
                            echo "<option $sel>$r</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="form-group">
                    <label><i class="bx bx-calendar"></i> Age *</label>
                    <input type="number" name="age" placeholder="Age" min="18" max="65" 
                           value="<?php echo $edit_data['age']; ?>" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="bx bx-calendar-alt"></i> Date of Birth *</label>
                    <input type="date" name="dob" placeholder="Date of Birth" 
                           value="<?php echo $edit_data['dob']; ?>" required>
                </div>
                <div class="form-group">
                    <label><i class="bx bx-phone"></i> Mobile Number *</label>
                    <input type="text" name="mobile" placeholder="10-digit mobile number" 
                           value="<?php echo htmlspecialchars($edit_data['mobile']); ?>" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="bx bx-envelope"></i> Email *</label>
                    <input type="email" name="email" placeholder="Email address" 
                           value="<?php echo htmlspecialchars($edit_data['email']); ?>" required>
                </div>
                <div class="form-group">
                    <label><i class="bx bx-credit-card"></i> Account Number *</label>
                    <input type="text" name="account" placeholder="Bank account number" 
                           value="<?php echo htmlspecialchars($edit_data['account_number']); ?>" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="bx bx-map"></i> Address *</label>
                    <textarea name="address" placeholder="Complete address" rows="2" required><?php echo htmlspecialchars($edit_data['address']); ?></textarea>
                </div>
            </div>
            
            <div class="form-actions">
                <?php if($edit_mode): ?>
                    <button type="submit" name="update" class="btn-save">
                        <i class="bx bx-edit-alt"></i> Update Worker
                    </button>
                    <a href="<?php echo $_SERVER['PHP_SELF']; ?>" class="btn-cancel">
                        <i class="bx bx-x"></i> Cancel
                    </a>
                <?php else: ?>
                    <button type="submit" name="save" class="btn-save">
                        <i class="bx bx-save"></i> Add Worker
                    </button>
                <?php endif; ?>
            </div>
        </form>
    </div>
    
    <!-- Assign Shift Form -->
    <div class="form-card">
        <h2>
            <i class="bx bx-time"></i>
            Assign Worker Shift
        </h2>
        <form method="POST">
            <div class="form-row">
                <div class="form-group">
                    <label><i class="bx bx-user"></i> Select Worker *</label>
                    <select name="worker_code" required>
                        <option value="">Select Worker</option>
                        <?php
                        $workers = mysqli_query($conn, "SELECT worker_code, name FROM workers WHERE is_active = 1 ORDER BY name");
                        while($w = mysqli_fetch_assoc($workers)){
                            echo "<option value='{$w['worker_code']}'>{$w['worker_code']} - {$w['name']}</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="form-group">
                    <label><i class="bx bx-calendar-week"></i> Work Day *</label>
                    <select name="work_day" required>
                        <option value="">Select Day</option>
                        <option>Monday</option>
                        <option>Tuesday</option>
                        <option>Wednesday</option>
                        <option>Thursday</option>
                        <option>Friday</option>
                        <option>Saturday</option>
                        <option>Sunday</option>
                    </select>
                </div>
                <div class="form-group">
                    <label><i class="bx bx-time-five"></i> Shift *</label>
                    <select name="shift" required>
                        <option value="">Select Shift</option>
                        <option>Morning (6AM-2PM)</option>
                        <option>Evening (2PM-10PM)</option>
                        <option>Night (10PM-6AM)</option>
                    </select>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" name="save_shift" class="btn-save">
                    <i class="bx bx-plus"></i> Assign Shift
                </button>
            </div>
        </form>
    </div>
    
    <!-- Worker Shifts Table -->
    <div class="table-card">
        <div class="table-header">
            <h2><i class="bx bx-calendar"></i> Worker Shifts</h2>
            <span class="table-count">
                <i class="bx bx-time"></i> Total: <?php echo mysqli_num_rows($shift_res); ?> shifts
            </span>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Worker Code</th>
                        <th>Name</th>
                        <th>Day</th>
                        <th>Shift</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(mysqli_num_rows($shift_res) > 0): ?>
                        <?php while($s = mysqli_fetch_assoc($shift_res)): 
                            $shift_class = '';
                            if(strpos($s['shift'], 'Morning') !== false) $shift_class = 'morning';
                            elseif(strpos($s['shift'], 'Evening') !== false) $shift_class = 'evening';
                            else $shift_class = 'night';
                        ?>
                            <tr>
                                <td>#<?php echo $s['shift_id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($s['worker_code']); ?></strong></td>
                                <td><?php echo htmlspecialchars($s['name']); ?></td>
                                <td><?php echo $s['work_day']; ?></td>
                                <td><span class="shift-badge <?php echo $shift_class; ?>"><?php echo $s['shift']; ?></span></td>
                                <td class="action-buttons">
                                    <a href="?delete_shift=<?php echo $s['shift_id']; ?>" class="btn-delete" onclick="return confirm('Delete this shift?')">
                                        <i class="bx bx-trash"></i> Delete
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="no-data">
                                <i class="bx bx-calendar-x"></i>
                                <h3>No shifts assigned</h3>
                                <p>Assign shifts to workers using the form above.</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- All Workers Table -->
    <div class="table-card">
        <div class="table-header">
            <h2><i class="bx bx-group"></i> All Workers</h2>
            <span class="table-count">
                <i class="bx bx-user"></i> Total: <?php echo mysqli_num_rows($result); ?> workers
            </span>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Name</th>
                        <th>Designation</th>
                        <th>Mobile</th>
                        <th>Email</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(mysqli_num_rows($result) > 0): ?>
                        <?php while($row = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($row['worker_code']); ?></strong></td>
                                <td><?php echo htmlspecialchars($row['name']); ?></td>
                                <td><span class="designation-badge"><?php echo $row['designation']; ?></span></td>
                                <td><?php echo htmlspecialchars($row['mobile']); ?></td>
                                <td><?php echo htmlspecialchars($row['email']); ?></td>
                                <td class="action-buttons">
                                    <a href="?edit=<?php echo $row['worker_code']; ?>" class="btn-edit">
                                        <i class="bx bx-edit"></i> Edit
                                    </a>
                                    <a href="?delete=<?php echo $row['worker_code']; ?>" class="btn-delete" onclick="return confirm('Delete this worker?')">
                                        <i class="bx bx-trash"></i> Delete
                                    </a>
                                    <a href="worker_salary.php?worker=<?php echo $row['worker_code']; ?>" class="btn-salary">
                                        <i class="bx bx-money"></i> Salary
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="no-data">
                                <i class="bx bx-user-x"></i>
                                <h3>No workers found</h3>
                                <p>Add your first worker using the form above.</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<style>
    /* Worker Management specific styles */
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

    .stat-card:nth-child(1)::before { background: #2196f3; }
    .stat-card:nth-child(2)::before { background: #4caf50; }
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

    .stat-card:nth-child(1) .stat-icon { background: #e3f2fd; color: #2196f3; }
    .stat-card:nth-child(2) .stat-icon { background: #e8f5e9; color: #4caf50; }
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

    .action-buttons-container {
        display: flex;
        gap: 15px;
        margin-bottom: 25px;
        flex-wrap: wrap;
    }

    .action-btn {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        padding: 12px 24px;
        border-radius: 10px;
        font-size: 14px;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.3s ease;
        cursor: pointer;
        border: none;
        flex: 1;
        justify-content: center;
    }

    .action-btn.salary {
        background: linear-gradient(135deg, #ff9800, #f57c00);
        color: white;
    }

    .action-btn.delivery {
        background: linear-gradient(135deg, #9c27b0, #7b1fa2);
        color: white;
    }

    .action-btn.workers {
        background: linear-gradient(135deg, #2196f3, #1976d2);
        color: white;
    }

    .action-btn:hover {
        transform: translateY(-3px);
        box-shadow: 0 5px 15px rgba(0,0,0,0.2);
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
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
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
    .form-group select,
    .form-group textarea {
        width: 100%;
        padding: 10px 12px;
        border: 2px solid #e2e8f0;
        border-radius: 8px;
        font-size: 14px;
        transition: all 0.3s;
    }

    .form-group input:focus,
    .form-group select:focus,
    .form-group textarea:focus {
        border-color: #2e7d32;
        outline: none;
        box-shadow: 0 0 0 3px rgba(46,125,50,0.1);
    }

    .form-actions {
        display: flex;
        gap: 15px;
        margin-top: 20px;
    }

    .btn-save {
        background: #2e7d32;
        color: white;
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
    }

    .btn-save:hover {
        background: #1b5e20;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(46,125,50,0.2);
    }

    .btn-cancel {
        background: #f8fafc;
        color: #64748b;
        padding: 10px 24px;
        border: 2px solid #e2e8f0;
        border-radius: 8px;
        text-decoration: none;
        font-size: 14px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.3s;
    }

    .btn-cancel:hover {
        background: #ffebee;
        border-color: #f44336;
        color: #c62828;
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

    .shift-badge {
        display: inline-block;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
    }

    .shift-badge.morning {
        background: #fff3e0;
        color: #f57c00;
    }

    .shift-badge.evening {
        background: #e8f5e9;
        color: #2e7d32;
    }

    .shift-badge.night {
        background: #e3f2fd;
        color: #1976d2;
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

    .action-buttons {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }

    .btn-edit, .btn-delete, .btn-salary {
        padding: 5px 12px;
        text-decoration: none;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 600;
        transition: all 0.3s;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        cursor: pointer;
        border: none;
    }

    .btn-edit {
        background: #2196f3;
        color: white;
    }

    .btn-edit:hover {
        background: #1976d2;
        transform: translateY(-2px);
    }

    .btn-delete {
        background: #f44336;
        color: white;
    }

    .btn-delete:hover {
        background: #d32f2f;
        transform: translateY(-2px);
    }

    .btn-salary {
        background: #ff9800;
        color: white;
    }

    .btn-salary:hover {
        background: #f57c00;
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
        
        .action-buttons-container {
            flex-direction: column;
        }
        
        .action-btn {
            width: 100%;
        }
        
        .form-row {
            grid-template-columns: 1fr;
            gap: 15px;
        }
        
        .form-actions {
            flex-direction: column;
        }
        
        .btn-save, .btn-cancel {
            width: 100%;
            justify-content: center;
        }
        
        .table-header {
            flex-direction: column;
            text-align: center;
        }
        
        .action-buttons {
            flex-direction: column;
        }
        
        .btn-edit, .btn-delete, .btn-salary {
            width: 100%;
            justify-content: center;
        }
        
        .data-table th,
        .data-table td {
            padding: 10px 8px;
            font-size: 12px;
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