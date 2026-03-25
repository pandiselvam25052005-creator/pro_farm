<?php
session_start();
include "../database/db.php";

// Set page title for header
$page_title = "About Us Management";

// Security check
if(!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    if(!isset($_SESSION['admin_id'])){
        header("Location: admin_login.php");
        exit;
    }
}

// Handle About Us update
if(isset($_POST['update_about'])) {
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $mission = mysqli_real_escape_string($conn, $_POST['mission']);
    $vision = mysqli_real_escape_string($conn, $_POST['vision']);
    $history = mysqli_real_escape_string($conn, $_POST['history']);
    
    // Handle image upload
    $image = '';
    if(!empty($_FILES['image']['name'])) {
        $target_dir = "../uploads/about/";
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        
        $image_name = time() . '_' . basename($_FILES['image']['name']);
        $target_file = $target_dir . $image_name;
        
        if(move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
            $image = "uploads/about/" . $image_name;
        }
    }
    
    $check = mysqli_query($conn, "SELECT id FROM about_us LIMIT 1");
    if(mysqli_num_rows($check) > 0) {
        $row = mysqli_fetch_assoc($check);
        if(!empty($image)) {
            $query = "UPDATE about_us SET title='$title', description='$description', mission='$mission', 
                      vision='$vision', history='$history', image='$image' WHERE id={$row['id']}";
        } else {
            $query = "UPDATE about_us SET title='$title', description='$description', mission='$mission', 
                      vision='$vision', history='$history' WHERE id={$row['id']}";
        }
    } else {
        $query = "INSERT INTO about_us (title, description, mission, vision, history, image) 
                  VALUES ('$title', '$description', '$mission', '$vision', '$history', '$image')";
    }
    
    if(mysqli_query($conn, $query)) {
        $success = "About Us updated successfully!";
    } else {
        $error = "Error updating: " . mysqli_error($conn);
    }
}

// Handle Team Member actions
if(isset($_POST['add_team'])) {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $position = mysqli_real_escape_string($conn, $_POST['position']);
    $bio = mysqli_real_escape_string($conn, $_POST['bio']);
    $facebook = mysqli_real_escape_string($conn, $_POST['facebook']);
    $instagram = mysqli_real_escape_string($conn, $_POST['instagram']);
    $linkedin = mysqli_real_escape_string($conn, $_POST['linkedin']);
    $display_order = (int)$_POST['display_order'];
    
    // Handle image upload
    $image = '';
    if(!empty($_FILES['team_image']['name'])) {
        $target_dir = "../uploads/team/";
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        
        $image_name = time() . '_' . basename($_FILES['team_image']['name']);
        $target_file = $target_dir . $image_name;
        
        if(move_uploaded_file($_FILES['team_image']['tmp_name'], $target_file)) {
            $image = "uploads/team/" . $image_name;
        }
    }
    
    $query = "INSERT INTO team_members (name, position, bio, image, facebook, instagram, linkedin, display_order) 
              VALUES ('$name', '$position', '$bio', '$image', '$facebook', '$instagram', '$linkedin', $display_order)";
    
    if(mysqli_query($conn, $query)) {
        $success = "Team member added successfully!";
    } else {
        $error = "Error adding team member: " . mysqli_error($conn);
    }
}

if(isset($_GET['delete_team'])) {
    $id = (int)$_GET['delete_team'];
    
    // Delete image file
    $img_query = mysqli_query($conn, "SELECT image FROM team_members WHERE id=$id");
    if($img_row = mysqli_fetch_assoc($img_query)) {
        if(!empty($img_row['image']) && file_exists("../".$img_row['image'])) {
            unlink("../".$img_row['image']);
        }
    }
    
    mysqli_query($conn, "DELETE FROM team_members WHERE id=$id");
    header("Location: about.php?msg=deleted");
    exit;
}

if(isset($_GET['toggle_status'])) {
    $id = (int)$_GET['toggle_status'];
    $current = mysqli_fetch_assoc(mysqli_query($conn, "SELECT status FROM team_members WHERE id=$id"));
    $new_status = $current['status'] == 'Active' ? 'Inactive' : 'Active';
    mysqli_query($conn, "UPDATE team_members SET status='$new_status' WHERE id=$id");
    header("Location: about.php");
    exit;
}

// Fetch data
$about = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM about_us LIMIT 1"));
$team_members = mysqli_query($conn, "SELECT * FROM team_members ORDER BY display_order ASC, id DESC");

// Include header
include 'components/header.php';

// Include sidebar
include 'components/sidebar.php';
?>

<main class="main-content">
    <div class="top-header">
        <div class="header-title">
            <h1>
                <i class="fas fa-info-circle"></i>
                About Us Management
            </h1>
            <p>Manage company information and team members</p>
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
            <i class="fas fa-check-circle"></i> Team member deleted successfully!
        </div>
    <?php endif; ?>
    
    <!-- About Us Section -->
    <div class="form-card">
        <h2>
            <i class="fas fa-edit"></i>
            Edit About Us
        </h2>
        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label><i class="fas fa-heading"></i> Page Title *</label>
                <input type="text" name="title" value="<?php echo htmlspecialchars($about['title'] ?? 'About FarmCare'); ?>" required>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-paragraph"></i> Main Description *</label>
                <textarea name="description" rows="5" required><?php echo htmlspecialchars($about['description'] ?? ''); ?></textarea>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-bullseye"></i> Our Mission</label>
                    <textarea name="mission" rows="4"><?php echo htmlspecialchars($about['mission'] ?? ''); ?></textarea>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-eye"></i> Our Vision</label>
                    <textarea name="vision" rows="4"><?php echo htmlspecialchars($about['vision'] ?? ''); ?></textarea>
                </div>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-history"></i> Our History</label>
                <textarea name="history" rows="4"><?php echo htmlspecialchars($about['history'] ?? ''); ?></textarea>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-image"></i> About Image</label>
                <input type="file" name="image" accept="image/*">
                <?php if(!empty($about['image'])): ?>
                    <div class="current-image">
                        <p>Current Image:</p>
                        <img src="../<?php echo $about['image']; ?>" class="preview-image">
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="form-actions">
                <button type="submit" name="update_about" class="btn-save">
                    <i class="fas fa-save"></i> Save Changes
                </button>
            </div>
        </form>
    </div>
    
    <!-- Team Members Section -->
    <div class="form-card">
        <h2>
            <i class="fas fa-users"></i>
            Team Members
        </h2>
        
        <!-- Add Team Member Form -->
        <div class="add-team-form">
            <h3><i class="fas fa-user-plus"></i> Add New Team Member</h3>
            <form method="POST" enctype="multipart/form-data">
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Name *</label>
                        <input type="text" name="name" required>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-briefcase"></i> Position *</label>
                        <input type="text" name="position" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fab fa-facebook"></i> Facebook URL</label>
                        <input type="url" name="facebook" placeholder="https://facebook.com/...">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fab fa-instagram"></i> Instagram URL</label>
                        <input type="url" name="instagram" placeholder="https://instagram.com/...">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fab fa-linkedin"></i> LinkedIn URL</label>
                        <input type="url" name="linkedin" placeholder="https://linkedin.com/...">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-align-left"></i> Bio</label>
                        <textarea name="bio" rows="3" placeholder="Brief description about the team member..."></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-sort-numeric-down"></i> Display Order</label>
                        <input type="number" name="display_order" value="0" placeholder="Lower numbers appear first">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-camera"></i> Profile Image</label>
                        <input type="file" name="team_image" accept="image/*">
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" name="add_team" class="btn-secondary">
                        <i class="fas fa-plus-circle"></i> Add Team Member
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Team Members List -->
        <div class="team-grid">
            <?php if($team_members && $team_members->num_rows > 0): ?>
                <?php while($member = $team_members->fetch_assoc()): ?>
                    <div class="team-card <?php echo $member['status'] == 'Inactive' ? 'inactive' : ''; ?>">
                        <?php if(!empty($member['image'])): ?>
                            <img src="../<?php echo $member['image']; ?>" class="team-image" alt="<?php echo htmlspecialchars($member['name']); ?>">
                        <?php else: ?>
                            <div class="team-image-placeholder">
                                <i class="fas fa-user"></i>
                            </div>
                        <?php endif; ?>
                        
                        <span class="status-badge status-<?php echo strtolower($member['status']); ?>">
                            <i class="fas <?php echo $member['status'] == 'Active' ? 'fa-check-circle' : 'fa-times-circle'; ?>"></i>
                            <?php echo $member['status']; ?>
                        </span>
                        
                        <div class="team-info">
                            <h3><?php echo htmlspecialchars($member['name']); ?></h3>
                            <div class="position"><?php echo htmlspecialchars($member['position']); ?></div>
                            <div class="bio"><?php echo htmlspecialchars(substr($member['bio'], 0, 100)) . (strlen($member['bio']) > 100 ? '...' : ''); ?></div>
                            
                            <div class="team-social">
                                <?php if($member['facebook']): ?>
                                    <a href="<?php echo $member['facebook']; ?>" target="_blank" title="Facebook">
                                        <i class="fab fa-facebook-f"></i>
                                    </a>
                                <?php endif; ?>
                                <?php if($member['instagram']): ?>
                                    <a href="<?php echo $member['instagram']; ?>" target="_blank" title="Instagram">
                                        <i class="fab fa-instagram"></i>
                                    </a>
                                <?php endif; ?>
                                <?php if($member['linkedin']): ?>
                                    <a href="<?php echo $member['linkedin']; ?>" target="_blank" title="LinkedIn">
                                        <i class="fab fa-linkedin-in"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                            
                            <div class="team-actions">
                                <a href="?toggle_status=<?php echo $member['id']; ?>" class="btn-status" title="Toggle Status">
                                    <i class="fas <?php echo $member['status'] == 'Active' ? 'fa-toggle-on' : 'fa-toggle-off'; ?>"></i>
                                    <?php echo $member['status'] == 'Active' ? 'Deactivate' : 'Activate'; ?>
                                </a>
                                <a href="?delete_team=<?php echo $member['id']; ?>" class="btn-delete" onclick="return confirm('Delete this team member?')" title="Delete">
                                    <i class="fas fa-trash-alt"></i> Delete
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-users"></i>
                    <h3>No Team Members Added</h3>
                    <p>Add your first team member using the form above.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<style>
    /* About Us specific styles */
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

    .form-card h3 {
        margin-bottom: 15px;
        color: #2e7d32;
        font-size: 18px;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .form-group {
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

    .form-row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 20px;
        margin-bottom: 0;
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

    .btn-secondary {
        background: #ff9800;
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

    .btn-secondary:hover {
        background: #f57c00;
        transform: translateY(-2px);
    }

    .current-image {
        margin-top: 10px;
    }

    .current-image p {
        font-size: 12px;
        color: #64748b;
        margin-bottom: 8px;
    }

    .preview-image {
        width: 100px;
        height: 100px;
        object-fit: cover;
        border-radius: 8px;
        border: 2px solid #e2e8f0;
    }

    .add-team-form {
        background: #f8fafc;
        padding: 20px;
        border-radius: 10px;
        margin-bottom: 30px;
    }

    .team-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
        gap: 25px;
        margin-top: 20px;
    }

    .team-card {
        background: white;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        border: 1px solid #e2e8f0;
        position: relative;
        transition: all 0.3s ease;
    }

    .team-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 25px rgba(0,0,0,0.1);
    }

    .team-card.inactive {
        opacity: 0.6;
    }

    .team-image {
        width: 100%;
        height: 220px;
        object-fit: cover;
    }

    .team-image-placeholder {
        height: 220px;
        background: linear-gradient(135deg, #f8fafc, #e2e8f0);
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .team-image-placeholder i {
        font-size: 80px;
        color: #cbd5e1;
    }

    .team-info {
        padding: 20px;
    }

    .team-info h3 {
        margin-bottom: 5px;
        color: #1e293b;
        font-size: 18px;
    }

    .team-info .position {
        color: #2e7d32;
        font-weight: 600;
        margin-bottom: 12px;
        font-size: 13px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .team-info .bio {
        color: #64748b;
        font-size: 13px;
        margin-bottom: 15px;
        line-height: 1.6;
    }

    .team-social {
        display: flex;
        gap: 12px;
        margin-bottom: 20px;
    }

    .team-social a {
        width: 32px;
        height: 32px;
        background: #f8fafc;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #64748b;
        text-decoration: none;
        transition: all 0.3s;
        border: 1px solid #e2e8f0;
    }

    .team-social a:hover {
        background: #2e7d32;
        color: white;
        transform: translateY(-2px);
    }

    .team-actions {
        display: flex;
        gap: 10px;
        border-top: 1px solid #e2e8f0;
        padding-top: 15px;
    }

    .team-actions a {
        flex: 1;
        padding: 8px;
        text-align: center;
        text-decoration: none;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 600;
        transition: all 0.3s;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
    }

    .btn-status {
        background: #e3f2fd;
        color: #1976d2;
    }

    .btn-status:hover {
        background: #1976d2;
        color: white;
        transform: translateY(-2px);
    }

    .btn-delete {
        background: #ffebee;
        color: #c62828;
    }

    .btn-delete:hover {
        background: #c62828;
        color: white;
        transform: translateY(-2px);
    }

    .status-badge {
        position: absolute;
        top: 12px;
        right: 12px;
        padding: 5px 10px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        backdrop-filter: blur(4px);
    }

    .status-active {
        background: rgba(46,125,50,0.9);
        color: white;
    }

    .status-inactive {
        background: rgba(198,40,40,0.9);
        color: white;
    }

    .empty-state {
        grid-column: 1/-1;
        text-align: center;
        padding: 60px;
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
        .form-row {
            grid-template-columns: 1fr;
            gap: 15px;
        }
        
        .form-actions {
            justify-content: stretch;
        }
        
        .btn-save, .btn-secondary {
            width: 100%;
            justify-content: center;
        }
        
        .team-grid {
            grid-template-columns: 1fr;
            gap: 20px;
        }
        
        .team-actions {
            flex-direction: column;
        }
        
        .team-actions a {
            width: 100%;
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