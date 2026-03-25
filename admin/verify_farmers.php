<?php
// admin/verify_farmers.php
session_start();
include_once "../database/db.php";

// Check admin login
if(!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: admin_login.php");
    exit;
}

// Handle verification actions
if(isset($_POST['verify'])) {
    $farmer_id = mysqli_real_escape_string($conn, $_POST['farmer_id']);
    $action = mysqli_real_escape_string($conn, $_POST['action']);
    
    if($action == 'approve') {
        $query = "UPDATE farmers SET is_verified = 1, rejection_reason = NULL, verified_at = NOW() WHERE id = '$farmer_id'";
        if(mysqli_query($conn, $query)) {
            $success = "Farmer approved successfully!";
        } else {
            $error = "Error approving farmer: " . mysqli_error($conn);
        }
    } elseif($action == 'reject') {
        $reason = mysqli_real_escape_string($conn, $_POST['rejection_reason']);
        $query = "UPDATE farmers SET is_verified = 2, rejection_reason = '$reason', verified_at = NULL WHERE id = '$farmer_id'";
        if(mysqli_query($conn, $query)) {
            $success = "Farmer rejected successfully!";
        } else {
            $error = "Error rejecting farmer: " . mysqli_error($conn);
        }
    }
}

// Get pending farmers
$pending_query = "SELECT * FROM farmers WHERE is_verified = 0 ORDER BY created_at DESC";
$pending_result = mysqli_query($conn, $pending_query);

// Get verified farmers
$verified_query = "SELECT * FROM farmers WHERE is_verified = 1 ORDER BY verified_at DESC";
$verified_result = mysqli_query($conn, $verified_query);

// Get rejected farmers
$rejected_query = "SELECT * FROM farmers WHERE is_verified = 2 ORDER BY created_at DESC";
$rejected_result = mysqli_query($conn, $rejected_query);

// Get statistics
$stats_query = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN is_verified = 1 THEN 1 ELSE 0 END) as verified,
                SUM(CASE WHEN is_verified = 0 THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN is_verified = 2 THEN 1 ELSE 0 END) as rejected
                FROM farmers";
$stats_result = mysqli_query($conn, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Farmers - Admin Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
            padding: 20px;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
        }

        .header {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #e8f5e9;
        }

        .stat-icon i {
            font-size: 24px;
            color: #2e7d32;
        }

        .stat-info h3 {
            font-size: 24px;
            color: #333;
        }

        .stat-info p {
            color: #666;
            font-size: 14px;
        }

        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }

        .tab-btn {
            padding: 12px 25px;
            background: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: 0.3s;
        }

        .tab-btn.active {
            background: #2e7d32;
            color: white;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        .farmer-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .farmer-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f0f0f0;
        }

        .farmer-name {
            font-size: 20px;
            font-weight: 600;
            color: #2e7d32;
        }

        .farmer-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }

        .detail-group {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 8px;
        }

        .detail-label {
            font-weight: 600;
            color: #555;
            font-size: 12px;
            text-transform: uppercase;
            margin-bottom: 5px;
        }

        .detail-value {
            color: #333;
            font-size: 14px;
        }

        .document-link {
            display: inline-block;
            margin-top: 5px;
            color: #2e7d32;
            text-decoration: none;
        }

        .document-link:hover {
            text-decoration: underline;
        }

        .action-buttons {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }

        .btn-approve, .btn-reject {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            transition: 0.3s;
        }

        .btn-approve {
            background: #2e7d32;
            color: white;
        }

        .btn-approve:hover {
            background: #1b5e20;
        }

        .btn-reject {
            background: #f44336;
            color: white;
        }

        .btn-reject:hover {
            background: #d32f2f;
        }

        .rejection-reason {
            margin-top: 10px;
            display: none;
        }

        .rejection-reason textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            margin-top: 5px;
            font-family: inherit;
        }

        .alert {
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .alert-success {
            background: #e8f5e9;
            color: #2e7d32;
            border-left: 4px solid #2e7d32;
        }

        .alert-error {
            background: #ffebee;
            color: #f44336;
            border-left: 4px solid #f44336;
        }

        .status-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-pending {
            background: #fff3e0;
            color: #ff9800;
        }

        .status-approved {
            background: #e8f5e9;
            color: #2e7d32;
        }

        .status-rejected {
            background: #ffebee;
            color: #f44336;
        }

        .btn-cancel {
            margin-left: 10px;
            padding: 5px 15px;
            background: #757575;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        .btn-cancel:hover {
            background: #5d5d5d;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-user-check"></i> Farmer Verification</h1>
            <p>Review and verify farmer registrations</p>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['total']; ?></h3>
                    <p>Total Farmers</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['pending']; ?></h3>
                    <p>Pending</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['verified']; ?></h3>
                    <p>Verified</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-times-circle"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['rejected']; ?></h3>
                    <p>Rejected</p>
                </div>
            </div>
        </div>

        <?php if(isset($success) && !empty($success)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>

        <?php if(isset($error) && !empty($error)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <div class="tabs">
            <button class="tab-btn active" onclick="showTab('pending', this)">
                <i class="fas fa-clock"></i> Pending (<?php echo mysqli_num_rows($pending_result); ?>)
            </button>
            <button class="tab-btn" onclick="showTab('verified', this)">
                <i class="fas fa-check-circle"></i> Verified (<?php echo mysqli_num_rows($verified_result); ?>)
            </button>
            <button class="tab-btn" onclick="showTab('rejected', this)">
                <i class="fas fa-times-circle"></i> Rejected (<?php echo mysqli_num_rows($rejected_result); ?>)
            </button>
        </div>

        <!-- Pending Farmers -->
        <div id="pending-tab" class="tab-content active">
            <?php if(mysqli_num_rows($pending_result) == 0): ?>
                <div class="farmer-card" style="text-align: center;">
                    <i class="fas fa-check-circle" style="font-size: 50px; color: #2e7d32;"></i>
                    <h3>No Pending Farmers</h3>
                    <p>All farmers have been verified.</p>
                </div>
            <?php else: ?>
                <?php while($farmer = mysqli_fetch_assoc($pending_result)): ?>
                <div class="farmer-card">
                    <!--<form method="POST">
                        <input type="hidden" name="farmer_id" value="<?php echo $farmer['id']; ?>">
                        <input type="hidden" name="action" id="action-<?php echo $farmer['id']; ?>" value=""-->
                        
                        <div class="farmer-header">
                            <div class="farmer-name">
                                <i class="fas fa-tractor"></i> <?php echo htmlspecialchars($farmer['farm_name']); ?>
                            </div>
                            <div class="status-badge status-pending">
                                <i class="fas fa-hourglass-half"></i> Pending
                            </div>
                        </div>
                        
                        <div class="farmer-details">
                            <div class="detail-group">
                                <div class="detail-label">Username</div>
                                <div class="detail-value"><?php echo htmlspecialchars($farmer['username']); ?></div>
                            </div>
                            <div class="detail-group">
                                <div class="detail-label">Phone</div>
                                <div class="detail-value"><?php echo htmlspecialchars($farmer['farm_phone']); ?></div>
                            </div>
                            <div class="detail-group">
                                <div class="detail-label">Address</div>
                                <div class="detail-value"><?php echo htmlspecialchars($farmer['farm_address'] . ', ' . $farmer['farm_city'] . ', ' . $farmer['farm_state']); ?></div>
                            </div>
                            <div class="detail-group">
                                <div class="detail-label">Farm Size</div>
                                <div class="detail-value"><?php echo htmlspecialchars($farmer['farm_size'] . ' ' . $farmer['farm_size_unit']); ?></div>
                            </div>
                            <div class="detail-group">
                                <div class="detail-label">Farming Type</div>
                                <div class="detail-value"><?php echo ucfirst(htmlspecialchars($farmer['farming_type'])); ?></div>
                            </div>
                            <div class="detail-group">
                                <div class="detail-label">Experience</div>
                                <div class="detail-value"><?php echo htmlspecialchars($farmer['experience_years']) . ' years'; ?></div>
                            </div>
                            <div class="detail-group">
                                <div class="detail-label">Bank Details</div>
                                <div class="detail-value"><?php echo htmlspecialchars($farmer['bank_name'] . ' - ' . $farmer['bank_account_no']); ?></div>
                            </div>
                            <div class="detail-group">
                                <div class="detail-label">Documents</div>
                                <div class="detail-value">
                                    <?php if($farmer['verification_document']): ?>
                                        <a href="../uploads/farmers/<?php echo htmlspecialchars($farmer['verification_document']); ?>" target="_blank" class="document-link">
                                            <i class="fas fa-file-pdf"></i> View Document
                                        </a>
                                    <?php endif; ?>
                                    <?php if($farmer['profile_image']): ?>
                                        <br>
                                        <a href="../uploads/farmers/<?php echo htmlspecialchars($farmer['profile_image']); ?>" target="_blank" class="document-link">
                                            <i class="fas fa-image"></i> View Profile Image
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="detail-group">
                                <div class="detail-label">Registered On</div>
                                <div class="detail-value"><?php echo date('d M Y, h:i A', strtotime($farmer['created_at'])); ?></div>
                            </div>
                        </div>
                        
                        <div class="action-buttons">
                            <button type="submit" name="verify" value="approve" class="btn-approve" onclick="return setApproveAction(<?php echo $farmer['id']; ?>)">
                                <i class="fas fa-check"></i> Approve
                            </button>
                            <button type="button" class="btn-reject" onclick="showRejectForm(<?php echo $farmer['id']; ?>)">
                                <i class="fas fa-times"></i> Reject
                            </button>
                        </div>
                        
                        <div id="reject-form-<?php echo $farmer['id']; ?>" class="rejection-reason">
                            <textarea name="rejection_reason" id="rejection-reason-<?php echo $farmer['id']; ?>" rows="3" placeholder="Reason for rejection..."></textarea>
                            <div style="margin-top: 10px;">
                                <button type="submit" name="verify" value="reject" class="btn-reject" onclick="return setRejectAction(<?php echo $farmer['id']; ?>)">
                                    Submit Rejection
                                </button>
                                <button type="button" class="btn-cancel" onclick="hideRejectForm(<?php echo $farmer['id']; ?>)">
                                    Cancel
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
                <?php endwhile; ?>
            <?php endif; ?>
        </div>

        <!-- Verified Farmers -->
        <div id="verified-tab" class="tab-content">
            <?php if(mysqli_num_rows($verified_result) == 0): ?>
                <div class="farmer-card" style="text-align: center;">
                    <i class="fas fa-users" style="font-size: 50px; color: #2e7d32;"></i>
                    <h3>No Verified Farmers Yet</h3>
                    <p>Farmers will appear here once verified.</p>
                </div>
            <?php else: ?>
                <?php while($farmer = mysqli_fetch_assoc($verified_result)): ?>
                <div class="farmer-card">
                    <div class="farmer-header">
                        <div class="farmer-name">
                            <i class="fas fa-check-circle" style="color: #2e7d32;"></i> <?php echo htmlspecialchars($farmer['farm_name']); ?>
                        </div>
                        <div class="status-badge status-approved">
                            <i class="fas fa-check"></i> Verified
                        </div>
                    </div>
                    <div class="farmer-details">
                        <div class="detail-group">
                            <div class="detail-label">Username</div>
                            <div class="detail-value"><?php echo htmlspecialchars($farmer['username']); ?></div>
                        </div>
                        <div class="detail-group">
                            <div class="detail-label">Phone</div>
                            <div class="detail-value"><?php echo htmlspecialchars($farmer['farm_phone']); ?></div>
                        </div>
                        <div class="detail-group">
                            <div class="detail-label">Verified On</div>
                            <div class="detail-value"><?php echo date('d M Y, h:i A', strtotime($farmer['verified_at'])); ?></div>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php endif; ?>
        </div>

        <!-- Rejected Farmers -->
        <div id="rejected-tab" class="tab-content">
            <?php if(mysqli_num_rows($rejected_result) == 0): ?>
                <div class="farmer-card" style="text-align: center;">
                    <i class="fas fa-smile" style="font-size: 50px; color: #2e7d32;"></i>
                    <h3>No Rejected Farmers</h3>
                    <p>All farmers have been approved.</p>
                </div>
            <?php else: ?>
                <?php while($farmer = mysqli_fetch_assoc($rejected_result)): ?>
                <div class="farmer-card">
                    <div class="farmer-header">
                        <div class="farmer-name">
                            <i class="fas fa-times-circle" style="color: #f44336;"></i> <?php echo htmlspecialchars($farmer['farm_name']); ?>
                        </div>
                        <div class="status-badge status-rejected">
                            <i class="fas fa-times"></i> Rejected
                        </div>
                    </div>
                    <div class="farmer-details">
                        <div class="detail-group">
                            <div class="detail-label">Username</div>
                            <div class="detail-value"><?php echo htmlspecialchars($farmer['username']); ?></div>
                        </div>
                        <div class="detail-group">
                            <div class="detail-label">Phone</div>
                            <div class="detail-value"><?php echo htmlspecialchars($farmer['farm_phone']); ?></div>
                        </div>
                        <div class="detail-group">
                            <div class="detail-label">Rejection Reason</div>
                            <div class="detail-value" style="color: #f44336;"><?php echo htmlspecialchars($farmer['rejection_reason']); ?></div>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function showTab(tab, element) {
            var tabs = document.querySelectorAll('.tab-content');
            for(var i = 0; i < tabs.length; i++) {
                tabs[i].classList.remove('active');
            }
            var selectedTab = document.getElementById(tab + '-tab');
            if(selectedTab) {
                selectedTab.classList.add('active');
            }
            
            var buttons = document.querySelectorAll('.tab-btn');
            for(var i = 0; i < buttons.length; i++) {
                buttons[i].classList.remove('active');
            }
            if(element) {
                element.classList.add('active');
            }
        }
        
        function showRejectForm(farmerId) {
            var rejectForm = document.getElementById('reject-form-' + farmerId);
            if(rejectForm) {
                rejectForm.style.display = 'block';
            }
        }
        
        function hideRejectForm(farmerId) {
            var rejectForm = document.getElementById('reject-form-' + farmerId);
            var reasonTextarea = document.getElementById('rejection-reason-' + farmerId);
            if(rejectForm) {
                rejectForm.style.display = 'none';
            }
            if(reasonTextarea) {
                reasonTextarea.value = '';
            }
        }
        
        function setApproveAction(farmerId) {
            document.getElementById('action-' + farmerId).value = 'approve';
            return confirm('Are you sure you want to approve this farmer?');
        }
        
        function setRejectAction(farmerId) {
            var reason = document.getElementById('rejection-reason-' + farmerId).value.trim();
            if(reason === '') {
                alert('Please provide a reason for rejection');
                return false;
            }
            document.getElementById('action-' + farmerId).value = 'reject';
            return confirm('Are you sure you want to reject this farmer?');
        }
    </script>
</body>
</html>