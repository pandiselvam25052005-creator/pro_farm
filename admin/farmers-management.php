<?php
// admin/verify_farmers.php
session_start();
include_once "../database/db.php";

// Set page title for header
$page_title = "Farmer Verification";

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
        $query = "UPDATE farmers SET is_verified = 1, rejection_reason = NULL, verified_at = NOW() WHERE farmer_id = '$farmer_id'";
        if(mysqli_query($conn, $query)) {
            $success = "Farmer approved successfully!";
        } else {
            $error = "Error approving farmer: " . mysqli_error($conn);
        }
    } elseif($action == 'reject') {
        $reason = mysqli_real_escape_string($conn, $_POST['rejection_reason']);
        $query = "UPDATE farmers SET is_verified = 2, rejection_reason = '$reason', verified_at = NULL WHERE farmer_id = '$farmer_id'";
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

// Include header
include 'components/header.php';

// Include sidebar
include 'components/sidebar.php';
?>

<main class="main-content">
    <div class="top-header">
        <div class="header-title">
            <h1>
                <i class="fas fa-user-check"></i>
                Farmer Verification
            </h1>
            <p>Review and verify farmer registrations</p>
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
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-info">
                <h3>Total Farmers</h3>
                <div class="stat-number"><?php echo number_format($stats['total']); ?></div>
                <div class="stat-trend">Registered farmers</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stat-info">
                <h3>Pending</h3>
                <div class="stat-number pending"><?php echo number_format($stats['pending']); ?></div>
                <div class="stat-trend">Awaiting verification</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-info">
                <h3>Verified</h3>
                <div class="stat-number verified"><?php echo number_format($stats['verified']); ?></div>
                <div class="stat-trend">Approved farmers</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-times-circle"></i>
            </div>
            <div class="stat-info">
                <h3>Rejected</h3>
                <div class="stat-number rejected"><?php echo number_format($stats['rejected']); ?></div>
                <div class="stat-trend">Rejected applications</div>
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

    <!-- Tabs -->
    <div class="tabs">
        <button class="tab-btn active" onclick="showTab('pending', this)">
            <i class="fas fa-clock"></i> Pending 
            <span class="tab-count">(<?php echo mysqli_num_rows($pending_result); ?>)</span>
        </button>
        <button class="tab-btn" onclick="showTab('verified', this)">
            <i class="fas fa-check-circle"></i> Verified 
            <span class="tab-count">(<?php echo mysqli_num_rows($verified_result); ?>)</span>
        </button>
        <button class="tab-btn" onclick="showTab('rejected', this)">
            <i class="fas fa-times-circle"></i> Rejected 
            <span class="tab-count">(<?php echo mysqli_num_rows($rejected_result); ?>)</span>
        </button>
    </div>

    <!-- Pending Farmers -->
    <div id="pending-tab" class="tab-content active">
        <?php if(mysqli_num_rows($pending_result) == 0): ?>
            <div class="empty-state">
                <i class="fas fa-check-circle"></i>
                <h3>No Pending Farmers</h3>
                <p>All farmers have been verified.</p>
            </div>
        <?php else: ?>
            <?php while($farmer = mysqli_fetch_assoc($pending_result)): ?>
            <div class="farmer-card">
                <form method="POST">
                    <input type="hidden" name="farmer_id" value="<?php echo $farmer['farmer_id']; ?>">
                    <input type="hidden" name="action" id="action-<?php echo $farmer['farmer_id']; ?>" value="">
                    
                    <div class="farmer-header">
                        <div class="farmer-name">
                            <i class="fas fa-tractor"></i> <?php echo htmlspecialchars($farmer['farm_name']); ?>
                        </div>
                        <div class="status-badge status-pending">
                            <i class="fas fa-hourglass-half"></i> Pending Verification
                        </div>
                    </div>
                    
                    <div class="farmer-details">
                        <div class="detail-group">
                            <div class="detail-label"><i class="fas fa-user"></i> Username</div>
                            <div class="detail-value"><?php echo htmlspecialchars($farmer['username']); ?></div>
                        </div>
                        <div class="detail-group">
                            <div class="detail-label"><i class="fas fa-phone"></i> Phone</div>
                            <div class="detail-value"><?php echo htmlspecialchars($farmer['farm_phone']); ?></div>
                        </div>
                        <div class="detail-group">
                            <div class="detail-label"><i class="fas fa-envelope"></i> Email</div>
                            <div class="detail-value"><?php echo htmlspecialchars($farmer['email'] ?? 'N/A'); ?></div>
                        </div>
                        <div class="detail-group">
                            <div class="detail-label"><i class="fas fa-map-marker-alt"></i> Address</div>
                            <div class="detail-value"><?php echo htmlspecialchars($farmer['farm_address'] . ', ' . $farmer['farm_city'] . ', ' . $farmer['farm_state']); ?></div>
                        </div>
                        <div class="detail-group">
                            <div class="detail-label"><i class="fas fa-chart-line"></i> Farm Size</div>
                            <div class="detail-value"><?php echo htmlspecialchars($farmer['farm_size'] . ' ' . $farmer['farm_size_unit']); ?></div>
                        </div>
                        <div class="detail-group">
                            <div class="detail-label"><i class="fas fa-leaf"></i> Farming Type</div>
                            <div class="detail-value"><?php echo ucfirst(htmlspecialchars($farmer['farming_type'])); ?></div>
                        </div>
                        <div class="detail-group">
                            <div class="detail-label"><i class="fas fa-calendar-alt"></i> Experience</div>
                            <div class="detail-value"><?php echo htmlspecialchars($farmer['experience_years']) . ' years'; ?></div>
                        </div>
                        <div class="detail-group">
                            <div class="detail-label"><i class="fas fa-university"></i> Bank Details</div>
                            <div class="detail-value">
                                <?php echo htmlspecialchars($farmer['bank_name']); ?><br>
                                <small>Account: <?php echo htmlspecialchars($farmer['bank_account_no']); ?></small>
                            </div>
                        </div>
                        <div class="detail-group">
                            <div class="detail-label"><i class="fas fa-file-alt"></i> Documents</div>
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
                            <div class="detail-label"><i class="fas fa-calendar-plus"></i> Registered On</div>
                            <div class="detail-value"><?php echo date('d M Y, h:i A', strtotime($farmer['created_at'])); ?></div>
                        </div>
                    </div>
                    
                    <div class="action-buttons">
                        <button type="submit" name="verify" value="approve" class="btn-approve" onclick="return setApproveAction(<?php echo $farmer['farmer_id']; ?>)">
                            <i class="fas fa-check"></i> Approve Farmer
                        </button>
                        <button type="button" class="btn-reject" onclick="showRejectForm(<?php echo $farmer['farmer_id']; ?>)">
                            <i class="fas fa-times"></i> Reject
                        </button>
                    </div>
                    
                    <div id="reject-form-<?php echo $farmer['farmer_id']; ?>" class="rejection-reason" style="display: none;">
                        <label><i class="fas fa-comment"></i> Reason for Rejection:</label>
                        <textarea name="rejection_reason" id="rejection-reason-<?php echo $farmer['farmer_id']; ?>" rows="3" placeholder="Please provide a reason for rejection..."></textarea>
                        <div class="rejection-actions">
                            <button type="submit" name="verify" value="reject" class="btn-reject-submit" onclick="return setRejectAction(<?php echo $farmer['farmer_id']; ?>)">
                                <i class="fas fa-paper-plane"></i> Submit Rejection
                            </button>
                            <button type="button" class="btn-cancel" onclick="hideRejectForm(<?php echo $farmer['farmer_id']; ?>)">
                                <i class="fas fa-times"></i> Cancel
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
            <div class="empty-state">
                <i class="fas fa-users"></i>
                <h3>No Verified Farmers Yet</h3>
                <p>Farmers will appear here once verified.</p>
            </div>
        <?php else: ?>
            <?php while($farmer = mysqli_fetch_assoc($verified_result)): ?>
            <div class="farmer-card verified-card">
                <div class="farmer-header">
                    <div class="farmer-name">
                        <i class="fas fa-check-circle" style="color: #4caf50;"></i> <?php echo htmlspecialchars($farmer['farm_name']); ?>
                    </div>
                    <div class="status-badge status-approved">
                        <i class="fas fa-check"></i> Verified
                    </div>
                </div>
                <div class="farmer-details">
                    <div class="detail-group">
                        <div class="detail-label"><i class="fas fa-user"></i> Username</div>
                        <div class="detail-value"><?php echo htmlspecialchars($farmer['username']); ?></div>
                    </div>
                    <div class="detail-group">
                        <div class="detail-label"><i class="fas fa-phone"></i> Phone</div>
                        <div class="detail-value"><?php echo htmlspecialchars($farmer['farm_phone']); ?></div>
                    </div>
                    <div class="detail-group">
                        <div class="detail-label"><i class="fas fa-map-marker-alt"></i> Location</div>
                        <div class="detail-value"><?php echo htmlspecialchars($farmer['farm_city'] . ', ' . $farmer['farm_state']); ?></div>
                    </div>
                    <div class="detail-group">
                        <div class="detail-label"><i class="fas fa-calendar-check"></i> Verified On</div>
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
            <div class="empty-state">
                <i class="fas fa-smile"></i>
                <h3>No Rejected Farmers</h3>
                <p>All farmers have been approved.</p>
            </div>
        <?php else: ?>
            <?php while($farmer = mysqli_fetch_assoc($rejected_result)): ?>
            <div class="farmer-card rejected-card">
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
                        <div class="detail-label"><i class="fas fa-user"></i> Username</div>
                        <div class="detail-value"><?php echo htmlspecialchars($farmer['username']); ?></div>
                    </div>
                    <div class="detail-group">
                        <div class="detail-label"><i class="fas fa-phone"></i> Phone</div>
                        <div class="detail-value"><?php echo htmlspecialchars($farmer['farm_phone']); ?></div>
                    </div>
                    <div class="detail-group">
                        <div class="detail-label"><i class="fas fa-comment-dots"></i> Rejection Reason</div>
                        <div class="detail-value rejection-reason-text">
                            <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($farmer['rejection_reason']); ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        <?php endif; ?>
    </div>
</main>

<style>
    /* Farmer Verification specific styles */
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
    .stat-card:nth-child(2)::before { background: #ff9800; }
    .stat-card:nth-child(3)::before { background: #4caf50; }
    .stat-card:nth-child(4)::before { background: #f44336; }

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
    .stat-card:nth-child(2) .stat-icon { background: #fff3e0; color: #ff9800; }
    .stat-card:nth-child(3) .stat-icon { background: #e8f5e9; color: #4caf50; }
    .stat-card:nth-child(4) .stat-icon { background: #ffebee; color: #f44336; }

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

    .stat-info .stat-number.pending { color: #ff9800; }
    .stat-info .stat-number.verified { color: #4caf50; }
    .stat-info .stat-number.rejected { color: #f44336; }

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

    .tabs {
        display: flex;
        gap: 12px;
        margin-bottom: 25px;
        flex-wrap: wrap;
    }

    .tab-btn {
        padding: 12px 24px;
        background: white;
        border: 2px solid #e2e8f0;
        border-radius: 10px;
        cursor: pointer;
        font-size: 14px;
        font-weight: 600;
        transition: all 0.3s;
        color: #64748b;
    }

    .tab-btn i {
        margin-right: 8px;
    }

    .tab-btn .tab-count {
        margin-left: 5px;
        font-weight: normal;
    }

    .tab-btn.active {
        background: #2e7d32;
        border-color: #2e7d32;
        color: white;
    }

    .tab-btn:hover:not(.active) {
        background: #f8fafc;
        border-color: #2e7d32;
        transform: translateY(-2px);
    }

    .tab-content {
        display: none;
    }

    .tab-content.active {
        display: block;
        animation: fadeIn 0.3s;
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .farmer-card {
        background: white;
        border-radius: 12px;
        padding: 24px;
        margin-bottom: 20px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        border: 1px solid #e2e8f0;
        transition: all 0.3s;
    }

    .farmer-card:hover {
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        transform: translateY(-2px);
    }

    .verified-card {
        border-left: 4px solid #4caf50;
    }

    .rejected-card {
        border-left: 4px solid #f44336;
    }

    .farmer-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
        padding-bottom: 15px;
        border-bottom: 2px solid #e2e8f0;
        flex-wrap: wrap;
        gap: 10px;
    }

    .farmer-name {
        font-size: 20px;
        font-weight: 700;
        color: #2e7d32;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .status-badge {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 6px 14px;
        border-radius: 30px;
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

    .farmer-details {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 15px;
        margin-bottom: 20px;
    }

    .detail-group {
        background: #f8fafc;
        padding: 12px;
        border-radius: 10px;
        transition: all 0.3s;
    }

    .detail-group:hover {
        background: #f1f5f9;
    }

    .detail-label {
        font-weight: 600;
        color: #64748b;
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 6px;
    }

    .detail-label i {
        margin-right: 5px;
    }

    .detail-value {
        color: #1e293b;
        font-size: 14px;
        word-break: break-word;
    }

    .document-link {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        margin-top: 5px;
        color: #2e7d32;
        text-decoration: none;
        font-size: 13px;
    }

    .document-link:hover {
        text-decoration: underline;
    }

    .action-buttons {
        display: flex;
        gap: 12px;
        margin-top: 20px;
        flex-wrap: wrap;
    }

    .btn-approve, .btn-reject, .btn-reject-submit {
        padding: 10px 24px;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-weight: 600;
        transition: all 0.3s;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .btn-approve {
        background: #2e7d32;
        color: white;
    }

    .btn-approve:hover {
        background: #1b5e20;
        transform: translateY(-2px);
    }

    .btn-reject, .btn-reject-submit {
        background: #f44336;
        color: white;
    }

    .btn-reject:hover, .btn-reject-submit:hover {
        background: #d32f2f;
        transform: translateY(-2px);
    }

    .btn-cancel {
        padding: 10px 20px;
        background: #f8fafc;
        color: #64748b;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        cursor: pointer;
        font-weight: 600;
        transition: all 0.3s;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .btn-cancel:hover {
        background: #ffebee;
        border-color: #f44336;
        color: #c62828;
    }

    .rejection-reason {
        margin-top: 20px;
        padding: 20px;
        background: #fff3e0;
        border-radius: 10px;
        border-left: 4px solid #ff9800;
    }

    .rejection-reason label {
        font-weight: 600;
        color: #f57c00;
        margin-bottom: 8px;
        display: block;
    }

    .rejection-reason textarea {
        width: 100%;
        padding: 12px;
        border: 2px solid #e2e8f0;
        border-radius: 8px;
        font-family: inherit;
        resize: vertical;
        font-size: 14px;
    }

    .rejection-reason textarea:focus {
        border-color: #ff9800;
        outline: none;
    }

    .rejection-actions {
        margin-top: 12px;
        display: flex;
        gap: 10px;
    }

    .rejection-reason-text {
        color: #f44336;
    }

    .empty-state {
        text-align: center;
        padding: 60px 20px;
        background: white;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
    }

    .empty-state i {
        font-size: 60px;
        color: #cbd5e1;
        margin-bottom: 15px;
        display: block;
    }

    .empty-state h3 {
        color: #64748b;
        margin-bottom: 10px;
    }

    .empty-state p {
        color: #94a3b8;
    }

    @media (max-width: 768px) {
        .stats-grid {
            grid-template-columns: 1fr;
            gap: 15px;
        }
        
        .farmer-header {
            flex-direction: column;
            align-items: flex-start;
        }
        
        .farmer-details {
            grid-template-columns: 1fr;
        }
        
        .tabs {
            flex-direction: column;
        }
        
        .tab-btn {
            width: 100%;
            text-align: center;
        }
        
        .action-buttons {
            flex-direction: column;
        }
        
        .btn-approve, .btn-reject {
            width: 100%;
            justify-content: center;
        }
        
        .rejection-actions {
            flex-direction: column;
        }
        
        .rejection-actions button {
            width: 100%;
        }
    }
</style>

<script>
    function showTab(tab, element) {
        // Hide all tabs
        var tabs = document.querySelectorAll('.tab-content');
        for(var i = 0; i < tabs.length; i++) {
            tabs[i].classList.remove('active');
        }
        
        // Show selected tab
        var selectedTab = document.getElementById(tab + '-tab');
        if(selectedTab) {
            selectedTab.classList.add('active');
        }
        
        // Update active button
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
            // Scroll to the form
            rejectForm.scrollIntoView({ behavior: 'smooth', block: 'center' });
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
        return confirm('Are you sure you want to approve this farmer?\n\nThis will allow them to list products and sell on the platform.');
    }
    
    function setRejectAction(farmerId) {
        var reason = document.getElementById('rejection-reason-' + farmerId).value.trim();
        if(reason === '') {
            alert('Please provide a reason for rejection');
            document.getElementById('rejection-reason-' + farmerId).focus();
            return false;
        }
        document.getElementById('action-' + farmerId).value = 'reject';
        return confirm('Are you sure you want to reject this farmer?\n\nReason: ' + reason);
    }
    
    // Auto-hide alerts after 3 seconds
    setTimeout(() => {
        document.querySelectorAll('.alert').forEach(a => {
            a.style.transition = 'opacity 0.5s';
            a.style.opacity = '0';
            setTimeout(() => a.remove(), 500);
        });
    }, 3000);
</script>

<?php
// Close body and html tags
?>
</body>
</html>