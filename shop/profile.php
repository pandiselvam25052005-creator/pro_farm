<?php
session_start();
include "../database/db.php";

if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Get user details
$user_query = mysqli_query($conn, "SELECT * FROM users WHERE user_id = $user_id");
$user = mysqli_fetch_assoc($user_query);

// Update profile
if(isset($_POST['update_profile'])) {
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    
    $update = "UPDATE users SET full_name='$full_name', phone='$phone', email='$email' WHERE user_id=$user_id";
    
    if(mysqli_query($conn, $update)) {
        $success = "Profile updated successfully!";
        // Refresh user data
        $user_query = mysqli_query($conn, "SELECT * FROM users WHERE user_id = $user_id");
        $user = mysqli_fetch_assoc($user_query);
    } else {
        $error = "Failed to update profile";
    }
}

// Update address
if(isset($_POST['update_address'])) {
    $address_line1 = mysqli_real_escape_string($conn, $_POST['address_line1']);
    $address_line2 = mysqli_real_escape_string($conn, $_POST['address_line2']);
    $landmark = mysqli_real_escape_string($conn, $_POST['landmark']);
    $city = mysqli_real_escape_string($conn, $_POST['city']);
    $state = mysqli_real_escape_string($conn, $_POST['state']);
    $pincode = mysqli_real_escape_string($conn, $_POST['pincode']);
    $address_type = mysqli_real_escape_string($conn, $_POST['address_type']);
    
    $update = "UPDATE users SET 
               address_line1='$address_line1',
               address_line2='$address_line2',
               landmark='$landmark',
               city='$city',
               state='$state',
               pincode='$pincode',
               address_type='$address_type'
               WHERE user_id=$user_id";
    
    if(mysqli_query($conn, $update)) {
        $success = "Address updated successfully!";
        // Refresh user data
        $user_query = mysqli_query($conn, "SELECT * FROM users WHERE user_id = $user_id");
        $user = mysqli_fetch_assoc($user_query);
    } else {
        $error = "Failed to update address";
    }
}

// Change password
if(isset($_POST['change_password'])) {
    $current = $_POST['current_password'];
    $new = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];
    
    if(password_verify($current, $user['password'])) {
        if($new == $confirm) {
            if(strlen($new) >= 6) {
                $hashed = password_hash($new, PASSWORD_DEFAULT);
                mysqli_query($conn, "UPDATE users SET password='$hashed' WHERE user_id=$user_id");
                $success = "Password changed successfully!";
            } else {
                $error = "Password must be at least 6 characters long";
            }
        } else {
            $error = "New passwords do not match";
        }
    } else {
        $error = "Current password is incorrect";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Smart Farm</title>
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
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .profile-header {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .profile-icon {
            width: 100px;
            height: 100px;
            background: #2e7d32;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            color: white;
        }

        .profile-info h2 {
            font-size: 28px;
            margin-bottom: 5px;
        }

        .profile-info p {
            color: #666;
            margin-bottom: 5px;
        }

        .profile-info p i {
            width: 20px;
            color: #2e7d32;
        }

        .profile-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
            background: white;
            padding: 15px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .tab-btn {
            padding: 12px 25px;
            border: none;
            background: #f1f3f6;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .tab-btn:hover {
            background: #e0e0e0;
        }

        .tab-btn.active {
            background: #2e7d32;
            color: white;
        }

        .tab-content {
            display: none;
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .tab-content.active {
            display: block;
            animation: fadeIn 0.5s ease;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group.full-width {
            grid-column: span 2;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #555;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #eee;
            border-radius: 8px;
            font-size: 15px;
            transition: 0.3s;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: #2e7d32;
            outline: none;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }

        .btn-save {
            padding: 12px 30px;
            background: #2e7d32;
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-save:hover {
            background: #1b5e20;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(46,125,50,0.3);
        }

        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-success {
            background: #e8f5e9;
            color: #2e7d32;
        }

        .alert-error {
            background: #ffebee;
            color: #c62828;
        }

        .address-card {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            border: 2px solid #eee;
        }

        .address-type {
            display: inline-block;
            padding: 5px 15px;
            background: #2e7d32;
            color: white;
            border-radius: 20px;
            font-size: 12px;
            margin-bottom: 10px;
        }

        .info-row {
            display: flex;
            margin-bottom: 10px;
        }

        .info-label {
            width: 120px;
            font-weight: bold;
            color: #555;
        }

        .info-value {
            color: #333;
        }

        @media (max-width: 768px) {
            .profile-header {
                flex-direction: column;
                text-align: center;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .form-group.full-width {
                grid-column: span 1;
            }
            
            .profile-tabs {
                flex-wrap: wrap;
            }
            
            .tab-btn {
                flex: 1;
                justify-content: center;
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
                <i class="fas fa-arrow-left"></i> Back to Shoping
            </a>
        </div>
    </header>

    <div class="container">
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

        <!-- Profile Header -->
        <div class="profile-header">
            <div class="profile-icon">
                <i class="fas fa-user"></i>
            </div>
            <div class="profile-info">
                <h2><?php echo htmlspecialchars($user['full_name']); ?></h2>
                <p><i class="fas fa-envelope"></i> <?php echo $user['email']; ?></p>
                <p><i class="fas fa-phone"></i> <?php echo $user['phone'] ?: 'Not added'; ?></p>
                <p><i class="fas fa-map-marker-alt"></i> 
                    <?php 
                    if(!empty($user['city'])) {
                        echo $user['city'] . ', ' . $user['state'];
                    } else {
                        echo 'Address not added';
                    }
                    ?>
                </p>
                <p><i class="fas fa-calendar"></i> Member since: <?php echo date('d F Y', strtotime($user['created_at'])); ?></p>
            </div>
        </div>

        <!-- Profile Tabs -->
        <div class="profile-tabs">
            <button class="tab-btn active" onclick="showTab('personal')">
                <i class="fas fa-user"></i> Personal Info
            </button>
            <button class="tab-btn" onclick="showTab('address')">
                <i class="fas fa-map-marker-alt"></i> Address
            </button>
            <button class="tab-btn" onclick="showTab('password')">
                <i class="fas fa-lock"></i> Change Password
            </button>
        </div>

        <!-- Personal Information Tab -->
        <div class="tab-content active" id="personal">
            <form method="POST">
                <input type="hidden" name="update_profile" value="1">
                
                <div class="form-grid">
                    <div class="form-group">
                        <label>Full Name *</label>
                        <input type="text" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Email *</label>
                        <input type="email" name="email" value="<?php echo $user['email']; ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Phone Number</label>
                        <input type="tel" name="phone" value="<?php echo $user['phone']; ?>" pattern="[0-9]{10}">
                    </div>

                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" value="<?php echo htmlspecialchars($user['username']); ?>" disabled style="background: #f5f5f5;">
                    </div>
                </div>

                <button type="submit" class="btn-save">
                    <i class="fas fa-save"></i> Save Changes
                </button>
            </form>

            <div style="margin-top: 30px; padding-top: 20px; border-top: 2px solid #eee;">
                <h3 style="margin-bottom: 15px;">Account Information</h3>
                <div class="info-row">
                    <span class="info-label">Username:</span>
                    <span class="info-value"><?php echo htmlspecialchars($user['username']); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Member Since:</span>
                    <span class="info-value"><?php echo date('d F Y, h:i A', strtotime($user['created_at'])); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Last Updated:</span>
                    <span class="info-value"><?php echo $user['updated_at'] ? date('d F Y, h:i A', strtotime($user['updated_at'])) : 'Never'; ?></span>
                </div>
            </div>
        </div>

        <!-- Address Tab -->
        <div class="tab-content" id="address">
            <form method="POST">
                <input type="hidden" name="update_address" value="1">
                
                <div class="form-grid">
                    <div class="form-group full-width">
                        <label>Address Line 1 *</label>
                        <input type="text" name="address_line1" value="<?php echo htmlspecialchars($user['address_line1'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group full-width">
                        <label>Address Line 2</label>
                        <input type="text" name="address_line2" value="<?php echo htmlspecialchars($user['address_line2'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label>Landmark</label>
                        <input type="text" name="landmark" value="<?php echo htmlspecialchars($user['landmark'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label>City *</label>
                        <input type="text" name="city" value="<?php echo htmlspecialchars($user['city'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group">
                        <label>State *</label>
                        <input type="text" name="state" value="<?php echo htmlspecialchars($user['state'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Pincode *</label>
                        <input type="text" name="pincode" value="<?php echo $user['pincode'] ?? ''; ?>" required pattern="[0-9]{6}">
                    </div>

                    <div class="form-group">
                        <label>Address Type</label>
                        <select name="address_type">
                            <option value="home" <?php echo ($user['address_type'] ?? '') == 'home' ? 'selected' : ''; ?>>Home</option>
                            <option value="work" <?php echo ($user['address_type'] ?? '') == 'work' ? 'selected' : ''; ?>>Work</option>
                            <option value="other" <?php echo ($user['address_type'] ?? '') == 'other' ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                </div>

                <button type="submit" class="btn-save">
                    <i class="fas fa-save"></i> Update Address
                </button>
            </form>

            <?php if(!empty($user['address_line1'])): ?>
                <div style="margin-top: 30px;">
                    <h3 style="margin-bottom: 15px;">Saved Address</h3>
                    <div class="address-card">
                        <span class="address-type"><?php echo ucfirst($user['address_type'] ?? 'home'); ?></span>
                        <p><strong><?php echo htmlspecialchars($user['full_name']); ?></strong></p>
                        <p><i class="fas fa-phone"></i> <?php echo $user['phone']; ?></p>
                        <p>
                            <i class="fas fa-map-marker-alt"></i>
                            <?php echo htmlspecialchars($user['address_line1']); ?><br>
                            <?php echo $user['address_line2'] ? htmlspecialchars($user['address_line2']).'<br>' : ''; ?>
                            <?php echo $user['landmark'] ? htmlspecialchars($user['landmark']).'<br>' : ''; ?>
                            <?php echo htmlspecialchars($user['city']); ?> - <?php echo $user['pincode']; ?><br>
                            <?php echo htmlspecialchars($user['state']); ?>
                        </p>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Change Password Tab -->
        <div class="tab-content" id="password">
            <form method="POST">
                <input type="hidden" name="change_password" value="1">
                
                <div class="form-grid">
                    <div class="form-group full-width">
                        <label>Current Password *</label>
                        <input type="password" name="current_password" required>
                    </div>

                    <div class="form-group">
                        <label>New Password *</label>
                        <input type="password" name="new_password" id="new_password" required>
                        <small style="color: #666;">Minimum 6 characters</small>
                    </div>

                    <div class="form-group">
                        <label>Confirm New Password *</label>
                        <input type="password" name="confirm_password" id="confirm_password" required>
                    </div>
                </div>

                <button type="submit" class="btn-save">
                    <i class="fas fa-key"></i> Change Password
                </button>
            </form>
        </div>
    </div>

    <script>
        function showTab(tabName) {
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Remove active class from all buttons
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            
            // Show selected tab
            document.getElementById(tabName).classList.add('active');
            
            // Add active class to clicked button
            event.currentTarget.classList.add('active');
        }
    </script>
</body>
</html>