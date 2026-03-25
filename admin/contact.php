<?php
session_start();
include "../database/db.php";

// Set page title for header
$page_title = "Contact Management";

// Security check
if(!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    if(!isset($_SESSION['admin_id'])){
        header("Location: admin_login.php");
        exit;
    }
}

// Update contact info
if(isset($_POST['update_contact'])) {
    $address = mysqli_real_escape_string($conn, $_POST['address']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $working_hours = mysqli_real_escape_string($conn, $_POST['working_hours']);
    $map_embed = mysqli_real_escape_string($conn, $_POST['map_embed']);
    $facebook = mysqli_real_escape_string($conn, $_POST['facebook']);
    $instagram = mysqli_real_escape_string($conn, $_POST['instagram']);
    $twitter = mysqli_real_escape_string($conn, $_POST['twitter']);
    $whatsapp = mysqli_real_escape_string($conn, $_POST['whatsapp']);
    
    $check = mysqli_query($conn, "SELECT id FROM contact_info");
    if(mysqli_num_rows($check) > 0) {
        $row = mysqli_fetch_assoc($check);
        mysqli_query($conn, "UPDATE contact_info SET 
            address='$address', 
            phone='$phone', 
            email='$email', 
            working_hours='$working_hours', 
            map_embed='$map_embed',
            facebook='$facebook', 
            instagram='$instagram', 
            twitter='$twitter', 
            whatsapp='$whatsapp'
            WHERE id=" . $row['id']);
    } else {
        mysqli_query($conn, "INSERT INTO contact_info 
            (address, phone, email, working_hours, map_embed, facebook, instagram, twitter, whatsapp) 
            VALUES ('$address', '$phone', '$email', '$working_hours', '$map_embed', '$facebook', '$instagram', '$twitter', '$whatsapp')");
    }
    
    $success = "Contact information updated!";
}

// Reply to message
if(isset($_POST['reply_message'])) {
    $message_id = (int)$_POST['message_id'];
    $reply = mysqli_real_escape_string($conn, $_POST['reply_message']);
    
    mysqli_query($conn, "UPDATE contact_messages SET 
        status='Replied', 
        replied_at=NOW(), 
        reply_message='$reply' 
        WHERE id=$message_id");
    
    $success = "Reply sent successfully!";
}

// Mark as read
if(isset($_GET['mark_read'])) {
    $id = (int)$_GET['mark_read'];
    mysqli_query($conn, "UPDATE contact_messages SET status='Read' WHERE id=$id");
    header("Location: contact.php");
    exit;
}

// Mark as closed
if(isset($_GET['mark_closed'])) {
    $id = (int)$_GET['mark_closed'];
    mysqli_query($conn, "UPDATE contact_messages SET status='Closed' WHERE id=$id");
    header("Location: contact.php");
    exit;
}

// Delete message
if(isset($_GET['delete_message'])) {
    $id = (int)$_GET['delete_message'];
    mysqli_query($conn, "DELETE FROM contact_messages WHERE id=$id");
    header("Location: contact.php?msg=deleted");
    exit;
}

// Get contact info
$contact_info = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM contact_info"));

// Get messages with simple filter
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

$where = "";
if($status_filter != 'all') {
    $where = "WHERE status='$status_filter'";
}
if(!empty($search)) {
    $where = ($where ? "WHERE " : "WHERE ") . "(name LIKE '%$search%' OR email LIKE '%$search%' OR message LIKE '%$search%')";
}

$messages = mysqli_query($conn, "SELECT * FROM contact_messages $where ORDER BY created_at DESC");

// Get counts
$count_new = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM contact_messages WHERE status='New'"))['c'];
$count_read = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM contact_messages WHERE status='Read'"))['c'];
$count_replied = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM contact_messages WHERE status='Replied'"))['c'];

// Include header
include 'components/header.php';

// Include sidebar
include 'components/sidebar.php';
?>

<main class="main-content">
    <div class="top-header">
        <div class="header-title">
            <h1>
                <i class="fas fa-envelope"></i>
                Contact Management
            </h1>
            <p>Manage contact information and customer inquiries</p>
        </div>
        
        <div class="header-actions">
            <div class="user-profile">
                <i class='bx bx-user-circle'></i>
                <span>Administrator</span>
            </div>
        </div>
    </div>
    
    <?php if(isset($success)): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?php echo $success; ?>
        </div>
    <?php endif; ?>
    
    <?php if(isset($error)): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
        </div>
    <?php endif; ?>
    
    <?php if(isset($_GET['msg']) && $_GET['msg'] == 'deleted'): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> Message deleted successfully!
        </div>
    <?php endif; ?>
    
    <!-- Stats -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon new">
                <i class="fas fa-envelope"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $count_new; ?></h3>
                <p>New Messages</p>
                <div class="stat-trend">Awaiting response</div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon read">
                <i class="fas fa-eye"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $count_read; ?></h3>
                <p>Read</p>
                <div class="stat-trend">Reviewed</div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon replied">
                <i class="fas fa-reply"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $count_replied; ?></h3>
                <p>Replied</p>
                <div class="stat-trend">Responses sent</div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon total">
                <i class="fas fa-database"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $messages ? $messages->num_rows : 0; ?></h3>
                <p>Total Messages</p>
                <div class="stat-trend">All inquiries</div>
            </div>
        </div>
    </div>
    
    <!-- Contact Info -->
    <div class="form-card">
        <h2>
            <i class="fas fa-address-card"></i>
            Contact Information
        </h2>
        <form method="POST">
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-map-marker-alt"></i> Address</label>
                    <textarea name="address" rows="2"><?php echo htmlspecialchars($contact_info['address'] ?? ''); ?></textarea>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-phone"></i> Phone Number</label>
                    <input type="text" name="phone" value="<?php echo htmlspecialchars($contact_info['phone'] ?? ''); ?>" placeholder="+91 1234567890">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-envelope"></i> Email</label>
                    <input type="email" name="email" value="<?php echo htmlspecialchars($contact_info['email'] ?? ''); ?>" placeholder="contact@example.com">
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-clock"></i> Working Hours</label>
                    <input type="text" name="working_hours" value="<?php echo htmlspecialchars($contact_info['working_hours'] ?? ''); ?>" placeholder="Mon-Fri: 9AM-6PM">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fab fa-facebook"></i> Facebook URL</label>
                    <input type="url" name="facebook" value="<?php echo htmlspecialchars($contact_info['facebook'] ?? ''); ?>" placeholder="https://facebook.com/...">
                </div>
                
                <div class="form-group">
                    <label><i class="fab fa-instagram"></i> Instagram URL</label>
                    <input type="url" name="instagram" value="<?php echo htmlspecialchars($contact_info['instagram'] ?? ''); ?>" placeholder="https://instagram.com/...">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fab fa-twitter"></i> Twitter URL</label>
                    <input type="url" name="twitter" value="<?php echo htmlspecialchars($contact_info['twitter'] ?? ''); ?>" placeholder="https://twitter.com/...">
                </div>
                
                <div class="form-group">
                    <label><i class="fab fa-whatsapp"></i> WhatsApp Number</label>
                    <input type="text" name="whatsapp" value="<?php echo htmlspecialchars($contact_info['whatsapp'] ?? ''); ?>" placeholder="+91 1234567890">
                </div>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-map"></i> Google Maps Embed Code</label>
                <textarea name="map_embed" rows="4" placeholder="<iframe src='...'></iframe>"><?php echo htmlspecialchars($contact_info['map_embed'] ?? ''); ?></textarea>
                <small class="form-hint">Paste the embed code from Google Maps</small>
            </div>
            
            <div class="form-actions">
                <button type="submit" name="update_contact" class="btn-save">
                    <i class="fas fa-save"></i> Update Contact Info
                </button>
            </div>
        </form>
    </div>
    
    <!-- Messages -->
    <div class="table-card">
        <div class="table-header">
            <h2><i class="fas fa-inbox"></i> Contact Messages</h2>
            <span class="table-count">
                <i class="fas fa-envelope"></i> Total: <?php echo $messages ? $messages->num_rows : 0; ?>
            </span>
        </div>
        
        <!-- Filters -->
        <div class="filter-bar">
            <a href="?status=all" class="filter-btn <?php echo $status_filter == 'all' ? 'active' : ''; ?>">
                <i class="fas fa-inbox"></i> All
            </a>
            <a href="?status=New" class="filter-btn <?php echo $status_filter == 'New' ? 'active' : ''; ?>">
                <i class="fas fa-envelope"></i> New (<?php echo $count_new; ?>)
            </a>
            <a href="?status=Read" class="filter-btn <?php echo $status_filter == 'Read' ? 'active' : ''; ?>">
                <i class="fas fa-eye"></i> Read
            </a>
            <a href="?status=Replied" class="filter-btn <?php echo $status_filter == 'Replied' ? 'active' : ''; ?>">
                <i class="fas fa-reply"></i> Replied
            </a>
            <a href="?status=Closed" class="filter-btn <?php echo $status_filter == 'Closed' ? 'active' : ''; ?>">
                <i class="fas fa-check-circle"></i> Closed
            </a>
            
            <form method="GET" class="search-box">
                <input type="text" name="search" placeholder="Search by name, email or message..." value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit" class="btn-search">
                    <i class="fas fa-search"></i> Search
                </button>
            </form>
        </div>
        
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Subject</th>
                        <th>Message</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($messages && $messages->num_rows > 0): ?>
                        <?php while($msg = $messages->fetch_assoc()): ?>
                            <tr class="<?php echo $msg['status'] == 'New' ? 'new-message' : ''; ?>">
                                <td data-label="Date">
                                    <i class="far fa-calendar-alt"></i> <?php echo date('d-m-Y', strtotime($msg['created_at'])); ?><br>
                                    <small><?php echo date('H:i', strtotime($msg['created_at'])); ?></small>
                                </td>
                                <td data-label="Name">
                                    <strong><?php echo htmlspecialchars($msg['name']); ?></strong>
                                </td>
                                <td data-label="Email">
                                    <a href="mailto:<?php echo htmlspecialchars($msg['email']); ?>" class="email-link">
                                        <?php echo htmlspecialchars($msg['email']); ?>
                                    </a>
                                </td>
                                <td data-label="Subject">
                                    <?php echo htmlspecialchars($msg['subject'] ?: 'No subject'); ?>
                                </td>
                                <td data-label="Message">
                                    <div class="message-preview" title="<?php echo htmlspecialchars($msg['message']); ?>">
                                        <?php echo htmlspecialchars(substr($msg['message'], 0, 50)); ?>
                                        <?php if(strlen($msg['message']) > 50) echo '...'; ?>
                                    </div>
                                </td>
                                <td data-label="Status">
                                    <span class="status-badge status-<?php echo strtolower($msg['status']); ?>">
                                        <i class="fas <?php echo $msg['status'] == 'New' ? 'fa-envelope' : ($msg['status'] == 'Read' ? 'fa-eye' : ($msg['status'] == 'Replied' ? 'fa-reply' : 'fa-check-circle')); ?>"></i>
                                        <?php echo $msg['status']; ?>
                                    </span>
                                </td>
                                <td data-label="Actions" class="action-buttons-cell">
                                    <div class="action-buttons">
                                        <?php if($msg['status'] == 'New'): ?>
                                            <a href="?mark_read=<?php echo $msg['id']; ?>" class="action-btn btn-read" title="Mark as Read">
                                                <i class="fas fa-eye"></i> Read
                                            </a>
                                        <?php endif; ?>
                                        
                                        <button onclick="openReplyModal(<?php echo $msg['id']; ?>, '<?php echo htmlspecialchars($msg['name']); ?>', '<?php echo htmlspecialchars($msg['email']); ?>')" class="action-btn btn-reply" title="Reply">
                                            <i class="fas fa-reply"></i> Reply
                                        </button>
                                        
                                        <?php if($msg['status'] != 'Closed'): ?>
                                            <a href="?mark_closed=<?php echo $msg['id']; ?>" class="action-btn btn-close" title="Close">
                                                <i class="fas fa-check-circle"></i> Close
                                            </a>
                                        <?php endif; ?>
                                        
                                        <a href="?delete_message=<?php echo $msg['id']; ?>" class="action-btn btn-delete" onclick="return confirm('Delete this message?')" title="Delete">
                                            <i class="fas fa-trash-alt"></i> Delete
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php if(!empty($msg['reply_message'])): ?>
                                <tr class="reply-row">
                                    <td colspan="7">
                                        <div class="reply-message">
                                            <i class="fas fa-reply"></i>
                                            <strong>Your Reply:</strong> <?php echo htmlspecialchars($msg['reply_message']); ?>
                                            <br><small>Replied on: <?php echo date('d-m-Y H:i', strtotime($msg['replied_at'])); ?></small>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="no-data">
                                <i class="fas fa-inbox"></i>
                                <h3>No Messages Found</h3>
                                <p>No contact messages available for the selected filter.</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<!-- Reply Modal -->
<div class="modal" id="replyModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-reply"></i> Reply to Message</h3>
            <span class="modal-close" onclick="closeModal()">&times;</span>
        </div>
        
        <form method="POST" id="replyForm">
            <input type="hidden" name="message_id" id="reply_message_id">
            
            <div class="form-group">
                <label><i class="fas fa-user"></i> To:</label>
                <input type="text" id="reply_to" readonly class="form-control">
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-edit"></i> Your Reply</label>
                <textarea name="reply_message" rows="5" required placeholder="Type your reply here..."></textarea>
                <small class="form-hint">This reply will be stored in the system</small>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn-cancel" onclick="closeModal()">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button type="submit" name="reply_message" class="btn-send">
                    <i class="fas fa-paper-plane"></i> Send Reply
                </button>
            </div>
        </form>
    </div>
</div>

<style>
    /* Contact Management specific styles */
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

    .stat-icon.new { background: #e3f2fd; color: #2196f3; }
    .stat-icon.read { background: #e8f5e9; color: #4caf50; }
    .stat-icon.replied { background: #fff3e0; color: #ff9800; }
    .stat-icon.total { background: #f3e5f5; color: #9c27b0; }

    .stat-info h3 {
        font-size: 28px;
        font-weight: 700;
        color: #1e293b;
        margin-bottom: 5px;
    }

    .stat-info p {
        font-size: 13px;
        color: #64748b;
        margin: 0;
    }

    .stat-info .stat-trend {
        font-size: 11px;
        margin-top: 5px;
        color: #94a3b8;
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
    .form-group textarea,
    .form-group select {
        width: 100%;
        padding: 10px 12px;
        border: 2px solid #e2e8f0;
        border-radius: 8px;
        font-size: 14px;
        transition: all 0.3s;
    }

    .form-group input:focus,
    .form-group textarea:focus,
    .form-group select:focus {
        border-color: #2e7d32;
        outline: none;
        box-shadow: 0 0 0 3px rgba(46,125,50,0.1);
    }

    .form-hint {
        display: block;
        margin-top: 5px;
        font-size: 11px;
        color: #94a3b8;
    }

    .form-actions {
        margin-top: 20px;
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

    .filter-bar {
        display: flex;
        gap: 12px;
        margin-bottom: 25px;
        flex-wrap: wrap;
        align-items: center;
    }

    .filter-btn {
        padding: 8px 18px;
        border: 2px solid #e2e8f0;
        border-radius: 30px;
        text-decoration: none;
        color: #64748b;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 13px;
        font-weight: 500;
        transition: all 0.3s;
    }

    .filter-btn:hover {
        border-color: #2e7d32;
        color: #2e7d32;
    }

    .filter-btn.active {
        background: #2e7d32;
        color: white;
        border-color: #2e7d32;
    }

    .search-box {
        flex: 1;
        display: flex;
        gap: 10px;
        min-width: 250px;
    }

    .search-box input {
        flex: 1;
        padding: 8px 16px;
        border: 2px solid #e2e8f0;
        border-radius: 30px;
        font-size: 13px;
    }

    .search-box input:focus {
        border-color: #2e7d32;
        outline: none;
    }

    .btn-search {
        background: #2e7d32;
        color: white;
        padding: 8px 20px;
        border: none;
        border-radius: 30px;
        cursor: pointer;
        font-size: 13px;
        font-weight: 600;
        transition: all 0.3s;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .btn-search:hover {
        background: #1b5e20;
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
        padding: 16px 14px;
        border-bottom: 1px solid #e2e8f0;
        vertical-align: middle;
    }

    .data-table tbody tr:hover {
        background: #f8fafc;
    }

    .new-message {
        background: #fef9e7;
    }

    .email-link {
        color: #2e7d32;
        text-decoration: none;
    }

    .email-link:hover {
        text-decoration: underline;
    }

    .message-preview {
        color: #475569;
        font-size: 13px;
        line-height: 1.5;
        max-width: 250px;
    }

    .status-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
    }

    .status-new {
        background: #e3f2fd;
        color: #1976d2;
    }

    .status-read {
        background: #e8f5e9;
        color: #2e7d32;
    }

    .status-replied {
        background: #fff3e0;
        color: #f57c00;
    }

    .status-closed {
        background: #ffebee;
        color: #c62828;
    }

    .action-buttons-cell {
        min-width: 150px;
    }

    .action-buttons {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }

    .action-btn {
        padding: 6px 12px;
        border-radius: 6px;
        text-decoration: none;
        font-size: 12px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.3s;
        cursor: pointer;
        border: none;
    }

    .btn-read {
        background: #e3f2fd;
        color: #1976d2;
    }

    .btn-read:hover {
        background: #1976d2;
        color: white;
    }

    .btn-reply {
        background: #fff3e0;
        color: #f57c00;
    }

    .btn-reply:hover {
        background: #f57c00;
        color: white;
    }

    .btn-close {
        background: #e8f5e9;
        color: #2e7d32;
    }

    .btn-close:hover {
        background: #2e7d32;
        color: white;
    }

    .btn-delete {
        background: #ffebee;
        color: #c62828;
    }

    .btn-delete:hover {
        background: #c62828;
        color: white;
    }

    .reply-row {
        background: #f9fafb;
    }

    .reply-message {
        padding: 12px 20px;
        background: #f1f5f9;
        border-left: 4px solid #f57c00;
        margin: 5px 20px 5px 40px;
        border-radius: 8px;
    }

    .reply-message i {
        color: #f57c00;
        margin-right: 8px;
    }

    .reply-message strong {
        color: #1e293b;
    }

    .reply-message small {
        display: block;
        margin-top: 5px;
        color: #64748b;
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
        justify-content: center;
        align-items: center;
        animation: fadeIn 0.3s;
    }

    .modal.show {
        display: flex;
    }

    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }

    .modal-content {
        background-color: white;
        border-radius: 12px;
        width: 90%;
        max-width: 550px;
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

    .modal-footer {
        padding: 20px 25px;
        border-top: 1px solid #e2e8f0;
        display: flex;
        gap: 12px;
        justify-content: flex-end;
    }

    .btn-cancel {
        background: #f8fafc;
        color: #64748b;
        padding: 8px 20px;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        cursor: pointer;
        font-size: 13px;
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

    .btn-send {
        background: #2e7d32;
        color: white;
        padding: 8px 20px;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-size: 13px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.3s;
    }

    .btn-send:hover {
        background: #1b5e20;
        transform: translateY(-2px);
    }

    .form-control {
        width: 100%;
        padding: 10px 12px;
        border: 2px solid #e2e8f0;
        border-radius: 8px;
        background: #f8fafc;
        font-size: 14px;
    }

    @media (max-width: 768px) {
        .stats-grid {
            grid-template-columns: 1fr;
            gap: 15px;
        }
        
        .filter-bar {
            flex-direction: column;
        }
        
        .search-box {
            width: 100%;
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
        
        .action-buttons {
            flex-direction: column;
        }
        
        .action-btn {
            width: 100%;
            justify-content: center;
        }
        
        .reply-message {
            margin-left: 10px;
            margin-right: 10px;
        }
        
        .modal-content {
            width: 95%;
            margin: 20px;
        }
    }
</style>

<script>
    function openReplyModal(id, name, email) {
        document.getElementById('reply_message_id').value = id;
        document.getElementById('reply_to').value = name + ' (' + email + ')';
        document.getElementById('replyModal').classList.add('show');
    }
    
    function closeModal() {
        document.getElementById('replyModal').classList.remove('show');
    }
    
    // Close modal when clicking outside
    window.onclick = function(event) {
        const modal = document.getElementById('replyModal');
        if(event.target == modal) {
            closeModal();
        }
    }
    
    // Close modal with Escape key
    document.addEventListener('keydown', function(event) {
        if(event.key === 'Escape') {
            closeModal();
        }
    });
    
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