<?php
// settings.php
session_start();
include_once "../database/db.php";  // Changed from "database/db.php" to "../database/db.php"

// Check login
if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Get user details
$user_query = mysqli_query($conn, "SELECT * FROM users WHERE user_id = $user_id");

// Check if query was successful
if(!$user_query) {
    // If table doesn't exist or error, create empty user array
    $user = [
        'user_id' => $user_id,
        'username' => $_SESSION['username'] ?? '',
        'full_name' => $_SESSION['full_name'] ?? '',
        'email' => $_SESSION['email'] ?? '',
        'phone' => '',
        'password' => ''
    ];
} else {
    $user = mysqli_fetch_assoc($user_query);
}

// Update profile
if(isset($_POST['update_profile'])) {
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    
    $update = "UPDATE users SET full_name='$full_name', email='$email', phone='$phone' WHERE user_id=$user_id";
    
    if(mysqli_query($conn, $update)) {
        $_SESSION['full_name'] = $full_name;
        $_SESSION['email'] = $email;
        $success = "Profile updated successfully!";
        // Refresh user data
        $user_query = mysqli_query($conn, "SELECT * FROM users WHERE user_id = $user_id");
        $user = mysqli_fetch_assoc($user_query);
    } else {
        $error = "Failed to update profile: " . mysqli_error($conn);
    }
}

// Change password
if(isset($_POST['change_password'])) {
    $current = $_POST['current_password'];
    $new = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];
    
    // Get current password from database
    $pass_query = mysqli_query($conn, "SELECT password FROM users WHERE user_id = $user_id");
    if($pass_query && mysqli_num_rows($pass_query) > 0) {
        $user_data = mysqli_fetch_assoc($pass_query);
        
        if(password_verify($current, $user_data['password'])) {
            if($new == $confirm) {
                if(strlen($new) >= 6) {
                    $hashed = password_hash($new, PASSWORD_DEFAULT);
                    mysqli_query($conn, "UPDATE users SET password='$hashed' WHERE user_id=$user_id");
                    $success = "Password changed successfully!";
                } else {
                    $error = "Password must be at least 6 characters";
                }
            } else {
                $error = "New passwords do not match";
            }
        } else {
            $error = "Current password is incorrect";
        }
    } else {
        $error = "Unable to verify current password";
    }
}

// Update preferences
if(isset($_POST['update_preferences'])) {
    $email_notifications = isset($_POST['email_notifications']) ? 1 : 0;
    $sms_notifications = isset($_POST['sms_notifications']) ? 1 : 0;
    
    $_SESSION['preferences'] = [
        'email' => $email_notifications,
        'sms' => $sms_notifications
    ];
    
    $success = "Preferences updated successfully!";
}

// Delete account
if(isset($_POST['delete_account'])) {
    $password = $_POST['confirm_password'];
    
    // Get current password from database
    $pass_query = mysqli_query($conn, "SELECT password FROM users WHERE user_id = $user_id");
    if($pass_query && mysqli_num_rows($pass_query) > 0) {
        $user_data = mysqli_fetch_assoc($pass_query);
        
        if(password_verify($password, $user_data['password'])) {
            mysqli_query($conn, "DELETE FROM users WHERE user_id = $user_id");
            session_destroy();
            header("Location: register.php?deleted=1");
            exit;
        } else {
            $error = "Password is incorrect";
        }
    } else {
        $error = "Unable to verify password";
    }
}

$page_title = 'Settings';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - Smart Farm</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background: #f1f3f6;
        }

        .header {
            background: #2e7d32;
            color: white;
            padding: 15px 20px;
        }

        .header-container {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 24px;
            font-weight: bold;
            color: white;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .container {
            max-width: 800px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .page-title {
            margin-bottom: 30px;
        }

        .page-title h1 {
            font-size: 32px;
            color: #333;
        }

        .page-title p {
            color: #666;
        }

        .settings-section {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .section-title {
            font-size: 20px;
            font-weight: bold;
            color: #2e7d32;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #2e7d32;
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
            color: #555;
        }

        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #eee;
            border-radius: 8px;
            font-size: 16px;
            transition: 0.3s;
        }

        .form-group input:focus {
            border-color: #2e7d32;
            outline: none;
        }

        .form-group input:disabled {
            background: #f5f5f5;
            cursor: not-allowed;
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 15px;
        }

        .checkbox-group input {
            width: auto;
        }

        .btn-save {
            padding: 12px 30px;
            background: #2e7d32;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
        }

        .btn-save:hover {
            background: #1b5e20;
        }

        .btn-danger {
            padding: 12px 30px;
            background: #ffebee;
            color: #c62828;
            border: 2px solid #c62828;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
        }

        .btn-danger:hover {
            background: #c62828;
            color: white;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-success {
            background: #e8f5e9;
            color: #2e7d32;
            border-left: 4px solid #2e7d32;
        }

        .alert-error {
            background: #ffebee;
            color: #c62828;
            border-left: 4px solid #c62828;
        }

        .info-text {
            color: #666;
            font-size: 14px;
            margin-top: 5px;
        }

        .delete-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }

        .delete-modal.show {
            display: flex;
        }

        .modal-content {
            background: white;
            border-radius: 15px;
            padding: 30px;
            max-width: 400px;
            width: 90%;
        }

        .modal-content h3 {
            color: #c62828;
            margin-bottom: 15px;
        }

        .modal-content p {
            color: #666;
            margin-bottom: 20px;
        }

        .modal-actions {
            display: flex;
            gap: 10px;
        }

        @media (max-width: 768px) {
            .settings-section {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="header-container">
            <a href="index.php" class="logo">
                <i class="fas fa-seedling"></i>
                Smart Farm
            </a>
            <a href="index.php" style="color: white; text-decoration: none;">
                <i class="fas fa-arrow-left"></i> Back to Shopping
            </a>
        </div>
    </header>

    <div class="container">
        <div class="page-title">
            <h1>Account Settings</h1>
            <p>Manage your account preferences and security</p>
        </div>

        <?php if($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <?php if($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- Profile Settings -->
        <div class="settings-section">
            <h2 class="section-title">
                <i class="fas fa-user"></i>
                Profile Information
            </h2>
            
            <form method="POST">
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" value="<?php echo htmlspecialchars($user['username'] ?? ''); ?>" disabled>
                    <div class="info-text">Username cannot be changed</div>
                </div>
                
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="full_name" value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" value="<?php echo $user['email'] ?? ''; ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="tel" name="phone" value="<?php echo $user['phone'] ?? ''; ?>" pattern="[0-9]{10}">
                </div>
                
                <button type="submit" name="update_profile" class="btn-save">
                    <i class="fas fa-save"></i> Save Changes
                </button>
            </form>
        </div>

        <!-- Change Password -->
        <div class="settings-section">
            <h2 class="section-title">
                <i class="fas fa-lock"></i>
                Change Password
            </h2>
            
            <form method="POST">
                <div class="form-group">
                    <label>Current Password</label>
                    <input type="password" name="current_password" required>
                </div>
                
                <div class="form-group">
                    <label>New Password</label>
                    <input type="password" name="new_password" required minlength="6">
                    <div class="info-text">Minimum 6 characters</div>
                </div>
                
                <div class="form-group">
                    <label>Confirm New Password</label>
                    <input type="password" name="confirm_password" required>
                </div>
                
                <button type="submit" name="change_password" class="btn-save">
                    <i class="fas fa-key"></i> Change Password
                </button>
            </form>
        </div>

        <!-- Notification Preferences -->
        <div class="settings-section">
            <h2 class="section-title">
                <i class="fas fa-bell"></i>
                Notification Preferences
            </h2>
            
            <form method="POST">
                <div class="checkbox-group">
                    <input type="checkbox" name="email_notifications" id="email_notif" 
                           <?php echo isset($_SESSION['preferences']['email']) && $_SESSION['preferences']['email'] ? 'checked' : ''; ?>>
                    <label for="email_notif">Email Notifications</label>
                </div>
                
                <div class="checkbox-group">
                    <input type="checkbox" name="sms_notifications" id="sms_notif"
                           <?php echo isset($_SESSION['preferences']['sms']) && $_SESSION['preferences']['sms'] ? 'checked' : ''; ?>>
                    <label for="sms_notif">SMS Notifications</label>
                </div>
                
                <button type="submit" name="update_preferences" class="btn-save">
                    <i class="fas fa-save"></i> Save Preferences
                </button>
            </form>
        </div>

        <!-- Danger Zone -->
        <div class="settings-section" style="border: 2px solid #ffebee;">
            <h2 class="section-title" style="color: #c62828;">
                <i class="fas fa-exclamation-triangle"></i>
                Danger Zone
            </h2>
            
            <p style="margin-bottom: 20px; color: #666;">Once you delete your account, there is no going back. Please be certain.</p>
            
            <button class="btn-danger" onclick="showDeleteModal()">
                <i class="fas fa-trash"></i> Delete Account
            </button>
        </div>
    </div>

    <!-- Delete Account Modal -->
    <div class="delete-modal" id="deleteModal">
        <div class="modal-content">
            <h3><i class="fas fa-exclamation-triangle"></i> Delete Account</h3>
            <p>This action cannot be undone. All your data will be permanently removed.</p>
            
            <form method="POST">
                <div class="form-group">
                    <label>Enter your password to confirm</label>
                    <input type="password" name="confirm_password" required>
                </div>
                
                <div class="modal-actions">
                    <button type="submit" name="delete_account" class="btn-danger" style="flex: 1;">
                        Yes, Delete My Account
                    </button>
                    <button type="button" class="btn-save" onclick="hideDeleteModal()" style="flex: 1;">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function showDeleteModal() {
            document.getElementById('deleteModal').classList.add('show');
        }

        function hideDeleteModal() {
            document.getElementById('deleteModal').classList.remove('show');
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('deleteModal');
            if(event.target == modal) {
                modal.classList.remove('show');
            }
        }
    </script>
</body>
</html>