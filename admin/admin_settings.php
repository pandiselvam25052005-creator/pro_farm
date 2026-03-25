<?php
session_start();
include "../database/db.php";

// Set page title for header
$page_title = "System Settings";

// Security check - redirect if not logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    if (!isset($_SESSION['admin_id'])) {
        header("Location: admin_login.php");
        exit;
    }
}

$success_msg = '';
$error_msg = '';

// Get current admin details - FIXED: removed user_type condition
$admin_id = $_SESSION['admin_id'];
$admin_query = mysqli_query($conn, "SELECT username, email, full_name FROM users WHERE user_id = '$admin_id'");
if($admin_query && mysqli_num_rows($admin_query) > 0) {
    $admin_data = mysqli_fetch_assoc($admin_query);
} else {
    $admin_data = ['username' => 'admin', 'email' => '', 'full_name' => 'Administrator'];
}

// Handle General Settings Update
if(isset($_POST['update_general'])) {
    $site_name = mysqli_real_escape_string($conn, $_POST['site_name']);
    $site_tagline = mysqli_real_escape_string($conn, $_POST['site_tagline']);
    $site_email = mysqli_real_escape_string($conn, $_POST['site_email']);
    $site_phone = mysqli_real_escape_string($conn, $_POST['site_phone']);
    $site_address = mysqli_real_escape_string($conn, $_POST['site_address']);
    $currency = mysqli_real_escape_string($conn, $_POST['currency']);
    $timezone = mysqli_real_escape_string($conn, $_POST['timezone']);
    $date_format = mysqli_real_escape_string($conn, $_POST['date_format']);
    
    // Check if settings table exists
    $table_check = mysqli_query($conn, "SHOW TABLES LIKE 'system_settings'");
    if(mysqli_num_rows($table_check) == 0) {
        // Create system_settings table if it doesn't exist
        mysqli_query($conn, "CREATE TABLE IF NOT EXISTS `system_settings` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `setting_key` varchar(100) NOT NULL,
            `setting_value` text,
            `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `setting_key` (`setting_key`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
    
    $check = mysqli_query($conn, "SELECT id FROM system_settings WHERE setting_key = 'site_name'");
    if(mysqli_num_rows($check) > 0) {
        mysqli_query($conn, "UPDATE system_settings SET setting_value = '$site_name' WHERE setting_key = 'site_name'");
        mysqli_query($conn, "UPDATE system_settings SET setting_value = '$site_tagline' WHERE setting_key = 'site_tagline'");
        mysqli_query($conn, "UPDATE system_settings SET setting_value = '$site_email' WHERE setting_key = 'site_email'");
        mysqli_query($conn, "UPDATE system_settings SET setting_value = '$site_phone' WHERE setting_key = 'site_phone'");
        mysqli_query($conn, "UPDATE system_settings SET setting_value = '$site_address' WHERE setting_key = 'site_address'");
        mysqli_query($conn, "UPDATE system_settings SET setting_value = '$currency' WHERE setting_key = 'currency'");
        mysqli_query($conn, "UPDATE system_settings SET setting_value = '$timezone' WHERE setting_key = 'timezone'");
        mysqli_query($conn, "UPDATE system_settings SET setting_value = '$date_format' WHERE setting_key = 'date_format'");
    } else {
        mysqli_query($conn, "INSERT INTO system_settings (setting_key, setting_value) VALUES 
            ('site_name', '$site_name'),
            ('site_tagline', '$site_tagline'),
            ('site_email', '$site_email'),
            ('site_phone', '$site_phone'),
            ('site_address', '$site_address'),
            ('currency', '$currency'),
            ('timezone', '$timezone'),
            ('date_format', '$date_format')");
    }
    
    $success_msg = "General settings updated successfully!";
}

// Handle Notification Settings Update
if(isset($_POST['update_notifications'])) {
    $email_notifications = isset($_POST['email_notifications']) ? 1 : 0;
    $order_notifications = isset($_POST['order_notifications']) ? 1 : 0;
    $low_stock_alerts = isset($_POST['low_stock_alerts']) ? 1 : 0;
    $new_registration_alerts = isset($_POST['new_registration_alerts']) ? 1 : 0;
    $newsletter_notifications = isset($_POST['newsletter_notifications']) ? 1 : 0;
    
    mysqli_query($conn, "UPDATE system_settings SET setting_value = '$email_notifications' WHERE setting_key = 'email_notifications'");
    mysqli_query($conn, "UPDATE system_settings SET setting_value = '$order_notifications' WHERE setting_key = 'order_notifications'");
    mysqli_query($conn, "UPDATE system_settings SET setting_value = '$low_stock_alerts' WHERE setting_key = 'low_stock_alerts'");
    mysqli_query($conn, "UPDATE system_settings SET setting_value = '$new_registration_alerts' WHERE setting_key = 'new_registration_alerts'");
    mysqli_query($conn, "UPDATE system_settings SET setting_value = '$newsletter_notifications' WHERE setting_key = 'newsletter_notifications'");
    
    $success_msg = "Notification settings updated successfully!";
}

// Handle Payment Settings Update
if(isset($_POST['update_payment'])) {
    $payment_methods = isset($_POST['payment_methods']) ? implode(',', $_POST['payment_methods']) : '';
    $cod_enabled = isset($_POST['cod_enabled']) ? 1 : 0;
    $online_payment_enabled = isset($_POST['online_payment_enabled']) ? 1 : 0;
    $cod_charge = mysqli_real_escape_string($conn, $_POST['cod_charge']);
    $payment_gateway = mysqli_real_escape_string($conn, $_POST['payment_gateway']);
    $gateway_key = mysqli_real_escape_string($conn, $_POST['gateway_key']);
    $gateway_secret = mysqli_real_escape_string($conn, $_POST['gateway_secret']);
    
    mysqli_query($conn, "UPDATE system_settings SET setting_value = '$payment_methods' WHERE setting_key = 'payment_methods'");
    mysqli_query($conn, "UPDATE system_settings SET setting_value = '$cod_enabled' WHERE setting_key = 'cod_enabled'");
    mysqli_query($conn, "UPDATE system_settings SET setting_value = '$online_payment_enabled' WHERE setting_key = 'online_payment_enabled'");
    mysqli_query($conn, "UPDATE system_settings SET setting_value = '$cod_charge' WHERE setting_key = 'cod_charge'");
    mysqli_query($conn, "UPDATE system_settings SET setting_value = '$payment_gateway' WHERE setting_key = 'payment_gateway'");
    mysqli_query($conn, "UPDATE system_settings SET setting_value = '$gateway_key' WHERE setting_key = 'gateway_key'");
    mysqli_query($conn, "UPDATE system_settings SET setting_value = '$gateway_secret' WHERE setting_key = 'gateway_secret'");
    
    $success_msg = "Payment settings updated successfully!";
}

// Handle Shipping Settings Update
if(isset($_POST['update_shipping'])) {
    $free_shipping_threshold = mysqli_real_escape_string($conn, $_POST['free_shipping_threshold']);
    $standard_shipping_charge = mysqli_real_escape_string($conn, $_POST['standard_shipping_charge']);
    $express_shipping_charge = mysqli_real_escape_string($conn, $_POST['express_shipping_charge']);
    $shipping_zones = mysqli_real_escape_string($conn, $_POST['shipping_zones']);
    
    mysqli_query($conn, "UPDATE system_settings SET setting_value = '$free_shipping_threshold' WHERE setting_key = 'free_shipping_threshold'");
    mysqli_query($conn, "UPDATE system_settings SET setting_value = '$standard_shipping_charge' WHERE setting_key = 'standard_shipping_charge'");
    mysqli_query($conn, "UPDATE system_settings SET setting_value = '$express_shipping_charge' WHERE setting_key = 'express_shipping_charge'");
    mysqli_query($conn, "UPDATE system_settings SET setting_value = '$shipping_zones' WHERE setting_key = 'shipping_zones'");
    
    $success_msg = "Shipping settings updated successfully!";
}

// Handle Security Settings Update
if(isset($_POST['update_security'])) {
    $session_timeout = mysqli_real_escape_string($conn, $_POST['session_timeout']);
    $password_expiry = mysqli_real_escape_string($conn, $_POST['password_expiry']);
    $login_attempts = mysqli_real_escape_string($conn, $_POST['login_attempts']);
    $two_factor_auth = isset($_POST['two_factor_auth']) ? 1 : 0;
    
    mysqli_query($conn, "UPDATE system_settings SET setting_value = '$session_timeout' WHERE setting_key = 'session_timeout'");
    mysqli_query($conn, "UPDATE system_settings SET setting_value = '$password_expiry' WHERE setting_key = 'password_expiry'");
    mysqli_query($conn, "UPDATE system_settings SET setting_value = '$login_attempts' WHERE setting_key = 'login_attempts'");
    mysqli_query($conn, "UPDATE system_settings SET setting_value = '$two_factor_auth' WHERE setting_key = 'two_factor_auth'");
    
    $success_msg = "Security settings updated successfully!";
}

// Handle Profile Update
if(isset($_POST['update_profile'])) {
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Update basic info
    mysqli_query($conn, "UPDATE users SET full_name = '$full_name', email = '$email' WHERE user_id = '$admin_id'");
    
    // Update password if provided
    if(!empty($new_password)) {
        $check_pass = mysqli_query($conn, "SELECT password FROM users WHERE user_id = '$admin_id'");
        if($check_pass && mysqli_num_rows($check_pass) > 0) {
            $user = mysqli_fetch_assoc($check_pass);
            if(password_verify($current_password, $user['password'])) {
                if($new_password === $confirm_password) {
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    mysqli_query($conn, "UPDATE users SET password = '$hashed_password' WHERE user_id = '$admin_id'");
                    $success_msg = "Profile updated successfully! Password has been changed.";
                } else {
                    $error_msg = "New passwords do not match!";
                }
            } else {
                $error_msg = "Current password is incorrect!";
            }
        } else {
            $error_msg = "Unable to verify current password.";
        }
    } else {
        $success_msg = "Profile updated successfully!";
    }
}

// Fetch all settings
$settings = [];
$table_check = mysqli_query($conn, "SHOW TABLES LIKE 'system_settings'");
if(mysqli_num_rows($table_check) > 0) {
    $result = mysqli_query($conn, "SELECT setting_key, setting_value FROM system_settings");
    while($row = mysqli_fetch_assoc($result)) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
}

// Default values if not set
$default_settings = [
    'site_name' => 'SmartFarm',
    'site_tagline' => 'Fresh from Farm to Fork',
    'site_email' => 'info@smartfarm.com',
    'site_phone' => '+91 1234567890',
    'site_address' => '123 Farm Road, Agricultural District',
    'currency' => 'INR',
    'timezone' => 'Asia/Kolkata',
    'date_format' => 'd-m-Y',
    'email_notifications' => 1,
    'order_notifications' => 1,
    'low_stock_alerts' => 1,
    'new_registration_alerts' => 1,
    'newsletter_notifications' => 1,
    'payment_methods' => 'cod,online',
    'cod_enabled' => 1,
    'online_payment_enabled' => 1,
    'cod_charge' => 0,
    'payment_gateway' => 'razorpay',
    'gateway_key' => '',
    'gateway_secret' => '',
    'free_shipping_threshold' => 500,
    'standard_shipping_charge' => 50,
    'express_shipping_charge' => 100,
    'shipping_zones' => 'local,regional,national',
    'session_timeout' => 30,
    'password_expiry' => 90,
    'login_attempts' => 5,
    'two_factor_auth' => 0
];

foreach($default_settings as $key => $value) {
    if(!isset($settings[$key])) {
        $settings[$key] = $value;
    }
}

// Payment methods array
$payment_methods_array = explode(',', $settings['payment_methods']);

// Include header
include 'components/header.php';

// Include sidebar
include 'components/sidebar.php';
?>

<main class="main-content">
    <div class="top-header">
        <div class="header-title">
            <h1>
                <i class="fas fa-cog"></i>
                System Settings
            </h1>
            <p>Configure your farm management system</p>
        </div>
        
        <div class="header-actions">
            <div class="user-profile">
                <i class='bx bx-user-circle'></i>
                <span><?php echo htmlspecialchars($admin_data['full_name'] ?? 'Administrator'); ?></span>
            </div>
        </div>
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

    <!-- Settings Tabs -->
    <div class="settings-tabs">
        <button class="tab-btn active" onclick="showSettingsTab('general')">
            <i class="fas fa-globe"></i> General
        </button>
        <button class="tab-btn" onclick="showSettingsTab('profile')">
            <i class="fas fa-user"></i> Profile
        </button>
        <button class="tab-btn" onclick="showSettingsTab('notifications')">
            <i class="fas fa-bell"></i> Notifications
        </button>
        <button class="tab-btn" onclick="showSettingsTab('payment')">
            <i class="fas fa-credit-card"></i> Payment
        </button>
        <button class="tab-btn" onclick="showSettingsTab('shipping')">
            <i class="fas fa-truck"></i> Shipping
        </button>
        <button class="tab-btn" onclick="showSettingsTab('security')">
            <i class="fas fa-shield-alt"></i> Security
        </button>
        <button class="tab-btn" onclick="showSettingsTab('backup')">
            <i class="fas fa-database"></i> Backup
        </button>
    </div>

    <!-- General Settings Tab -->
    <div id="generalTab" class="settings-tab active">
        <div class="settings-card">
            <h2><i class="fas fa-globe"></i> General Settings</h2>
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-building"></i> Site Name</label>
                        <input type="text" name="site_name" value="<?php echo htmlspecialchars($settings['site_name']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-tagline"></i> Site Tagline</label>
                        <input type="text" name="site_tagline" value="<?php echo htmlspecialchars($settings['site_tagline']); ?>" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> Site Email</label>
                        <input type="email" name="site_email" value="<?php echo htmlspecialchars($settings['site_email']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-phone"></i> Site Phone</label>
                        <input type="text" name="site_phone" value="<?php echo htmlspecialchars($settings['site_phone']); ?>" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-map-marker-alt"></i> Site Address</label>
                    <textarea name="site_address" rows="2"><?php echo htmlspecialchars($settings['site_address']); ?></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-rupee-sign"></i> Currency</label>
                        <select name="currency">
                            <option value="INR" <?php echo $settings['currency'] == 'INR' ? 'selected' : ''; ?>>Indian Rupee (₹)</option>
                            <option value="USD" <?php echo $settings['currency'] == 'USD' ? 'selected' : ''; ?>>US Dollar ($)</option>
                            <option value="EUR" <?php echo $settings['currency'] == 'EUR' ? 'selected' : ''; ?>>Euro (€)</option>
                            <option value="GBP" <?php echo $settings['currency'] == 'GBP' ? 'selected' : ''; ?>>British Pound (£)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-clock"></i> Timezone</label>
                        <select name="timezone">
                            <option value="Asia/Kolkata" <?php echo $settings['timezone'] == 'Asia/Kolkata' ? 'selected' : ''; ?>>India (IST)</option>
                            <option value="Asia/Dubai" <?php echo $settings['timezone'] == 'Asia/Dubai' ? 'selected' : ''; ?>>Dubai (GST)</option>
                            <option value="America/New_York" <?php echo $settings['timezone'] == 'America/New_York' ? 'selected' : ''; ?>>New York (EST)</option>
                            <option value="Europe/London" <?php echo $settings['timezone'] == 'Europe/London' ? 'selected' : ''; ?>>London (GMT)</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-calendar"></i> Date Format</label>
                    <select name="date_format">
                        <option value="d-m-Y" <?php echo $settings['date_format'] == 'd-m-Y' ? 'selected' : ''; ?>>DD-MM-YYYY (15-01-2024)</option>
                        <option value="m-d-Y" <?php echo $settings['date_format'] == 'm-d-Y' ? 'selected' : ''; ?>>MM-DD-YYYY (01-15-2024)</option>
                        <option value="Y-m-d" <?php echo $settings['date_format'] == 'Y-m-d' ? 'selected' : ''; ?>>YYYY-MM-DD (2024-01-15)</option>
                    </select>
                </div>
                
                <div class="form-actions">
                    <button type="submit" name="update_general" class="btn-save">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Profile Settings Tab -->
    <div id="profileTab" class="settings-tab">
        <div class="settings-card">
            <h2><i class="fas fa-user-circle"></i> Profile Settings</h2>
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Full Name</label>
                        <input type="text" name="full_name" value="<?php echo htmlspecialchars($admin_data['full_name'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> Email Address</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($admin_data['email'] ?? ''); ?>" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-user-tag"></i> Username</label>
                    <input type="text" value="<?php echo htmlspecialchars($admin_data['username'] ?? ''); ?>" disabled class="disabled-input">
                    <small class="form-hint">Username cannot be changed</small>
                </div>
                
                <div class="password-section">
                    <h3><i class="fas fa-lock"></i> Change Password</h3>
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-key"></i> Current Password</label>
                            <input type="password" name="current_password" placeholder="Enter current password">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-lock"></i> New Password</label>
                            <input type="password" name="new_password" placeholder="Enter new password">
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-lock"></i> Confirm New Password</label>
                            <input type="password" name="confirm_password" placeholder="Confirm new password">
                        </div>
                    </div>
                    <div class="password-requirements">
                        <small>Password must be at least 8 characters and include numbers, letters, and special characters.</small>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" name="update_profile" class="btn-save">
                        <i class="fas fa-save"></i> Update Profile
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Notification Settings Tab -->
    <div id="notificationsTab" class="settings-tab">
        <div class="settings-card">
            <h2><i class="fas fa-bell"></i> Notification Settings</h2>
            <form method="POST">
                <div class="notification-item">
                    <div class="notification-info">
                        <i class="fas fa-envelope"></i>
                        <div>
                            <strong>Email Notifications</strong>
                            <p>Receive email notifications for important updates</p>
                        </div>
                    </div>
                    <label class="toggle-switch">
                        <input type="checkbox" name="email_notifications" value="1" <?php echo $settings['email_notifications'] ? 'checked' : ''; ?>>
                        <span class="toggle-slider"></span>
                    </label>
                </div>
                
                <div class="notification-item">
                    <div class="notification-info">
                        <i class="fas fa-shopping-cart"></i>
                        <div>
                            <strong>Order Notifications</strong>
                            <p>Get notified when new orders are placed</p>
                        </div>
                    </div>
                    <label class="toggle-switch">
                        <input type="checkbox" name="order_notifications" value="1" <?php echo $settings['order_notifications'] ? 'checked' : ''; ?>>
                        <span class="toggle-slider"></span>
                    </label>
                </div>
                
                <div class="notification-item">
                    <div class="notification-info">
                        <i class="fas fa-box-open"></i>
                        <div>
                            <strong>Low Stock Alerts</strong>
                            <p>Receive alerts when products are running low</p>
                        </div>
                    </div>
                    <label class="toggle-switch">
                        <input type="checkbox" name="low_stock_alerts" value="1" <?php echo $settings['low_stock_alerts'] ? 'checked' : ''; ?>>
                        <span class="toggle-slider"></span>
                    </label>
                </div>
                
                <div class="notification-item">
                    <div class="notification-info">
                        <i class="fas fa-user-plus"></i>
                        <div>
                            <strong>New Registration Alerts</strong>
                            <p>Get notified when new farmers or customers register</p>
                        </div>
                    </div>
                    <label class="toggle-switch">
                        <input type="checkbox" name="new_registration_alerts" value="1" <?php echo $settings['new_registration_alerts'] ? 'checked' : ''; ?>>
                        <span class="toggle-slider"></span>
                    </label>
                </div>
                
                <div class="notification-item">
                    <div class="notification-info">
                        <i class="fas fa-newspaper"></i>
                        <div>
                            <strong>Newsletter Notifications</strong>
                            <p>Receive newsletter and marketing updates</p>
                        </div>
                    </div>
                    <label class="toggle-switch">
                        <input type="checkbox" name="newsletter_notifications" value="1" <?php echo $settings['newsletter_notifications'] ? 'checked' : ''; ?>>
                        <span class="toggle-slider"></span>
                    </label>
                </div>
                
                <div class="form-actions">
                    <button type="submit" name="update_notifications" class="btn-save">
                        <i class="fas fa-save"></i> Save Settings
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Payment Settings Tab -->
    <div id="paymentTab" class="settings-tab">
        <div class="settings-card">
            <h2><i class="fas fa-credit-card"></i> Payment Settings</h2>
            <form method="POST">
                <div class="form-group">
                    <label><i class="fas fa-money-bill-wave"></i> Accepted Payment Methods</label>
                    <div class="checkbox-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="payment_methods[]" value="cod" <?php echo in_array('cod', $payment_methods_array) ? 'checked' : ''; ?>>
                            <span>Cash on Delivery (COD)</span>
                        </label>
                        <label class="checkbox-label">
                            <input type="checkbox" name="payment_methods[]" value="online" <?php echo in_array('online', $payment_methods_array) ? 'checked' : ''; ?>>
                            <span>Online Payment</span>
                        </label>
                        <label class="checkbox-label">
                            <input type="checkbox" name="payment_methods[]" value="card" <?php echo in_array('card', $payment_methods_array) ? 'checked' : ''; ?>>
                            <span>Credit/Debit Card</span>
                        </label>
                        <label class="checkbox-label">
                            <input type="checkbox" name="payment_methods[]" value="upi" <?php echo in_array('upi', $payment_methods_array) ? 'checked' : ''; ?>>
                            <span>UPI</span>
                        </label>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-truck"></i> COD Enabled</label>
                        <select name="cod_enabled">
                            <option value="1" <?php echo $settings['cod_enabled'] ? 'selected' : ''; ?>>Yes</option>
                            <option value="0" <?php echo !$settings['cod_enabled'] ? 'selected' : ''; ?>>No</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-globe"></i> Online Payment Enabled</label>
                        <select name="online_payment_enabled">
                            <option value="1" <?php echo $settings['online_payment_enabled'] ? 'selected' : ''; ?>>Yes</option>
                            <option value="0" <?php echo !$settings['online_payment_enabled'] ? 'selected' : ''; ?>>No</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-rupee-sign"></i> COD Extra Charge (₹)</label>
                        <input type="number" name="cod_charge" step="0.01" value="<?php echo $settings['cod_charge']; ?>">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-credit-card"></i> Payment Gateway</label>
                        <select name="payment_gateway">
                            <option value="razorpay" <?php echo $settings['payment_gateway'] == 'razorpay' ? 'selected' : ''; ?>>Razorpay</option>
                            <option value="paytm" <?php echo $settings['payment_gateway'] == 'paytm' ? 'selected' : ''; ?>>Paytm</option>
                            <option value="stripe" <?php echo $settings['payment_gateway'] == 'stripe' ? 'selected' : ''; ?>>Stripe</option>
                            <option value="paypal" <?php echo $settings['payment_gateway'] == 'paypal' ? 'selected' : ''; ?>>PayPal</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-key"></i> Gateway API Key</label>
                        <input type="text" name="gateway_key" value="<?php echo htmlspecialchars($settings['gateway_key']); ?>">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> Gateway Secret Key</label>
                        <input type="password" name="gateway_secret" value="<?php echo htmlspecialchars($settings['gateway_secret']); ?>">
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" name="update_payment" class="btn-save">
                        <i class="fas fa-save"></i> Save Settings
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Shipping Settings Tab -->
    <div id="shippingTab" class="settings-tab">
        <div class="settings-card">
            <h2><i class="fas fa-truck"></i> Shipping Settings</h2>
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-gift"></i> Free Shipping Threshold (₹)</label>
                        <input type="number" name="free_shipping_threshold" step="0.01" value="<?php echo $settings['free_shipping_threshold']; ?>" required>
                        <small>Orders above this amount get free shipping</small>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-truck"></i> Standard Shipping Charge (₹)</label>
                        <input type="number" name="standard_shipping_charge" step="0.01" value="<?php echo $settings['standard_shipping_charge']; ?>" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-rocket"></i> Express Shipping Charge (₹)</label>
                        <input type="number" name="express_shipping_charge" step="0.01" value="<?php echo $settings['express_shipping_charge']; ?>" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-map-marker-alt"></i> Shipping Zones</label>
                    <select name="shipping_zones" multiple size="3">
                        <option value="local" <?php echo strpos($settings['shipping_zones'], 'local') !== false ? 'selected' : ''; ?>>Local (Within City)</option>
                        <option value="regional" <?php echo strpos($settings['shipping_zones'], 'regional') !== false ? 'selected' : ''; ?>>Regional (Within State)</option>
                        <option value="national" <?php echo strpos($settings['shipping_zones'], 'national') !== false ? 'selected' : ''; ?>>National (Within Country)</option>
                        <option value="international" <?php echo strpos($settings['shipping_zones'], 'international') !== false ? 'selected' : ''; ?>>International</option>
                    </select>
                    <small>Hold Ctrl/Cmd to select multiple zones</small>
                </div>
                
                <div class="form-actions">
                    <button type="submit" name="update_shipping" class="btn-save">
                        <i class="fas fa-save"></i> Save Settings
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Security Settings Tab -->
    <div id="securityTab" class="settings-tab">
        <div class="settings-card">
            <h2><i class="fas fa-shield-alt"></i> Security Settings</h2>
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-clock"></i> Session Timeout (minutes)</label>
                        <input type="number" name="session_timeout" value="<?php echo $settings['session_timeout']; ?>" required>
                        <small>Automatically logout after inactive period</small>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-calendar-alt"></i> Password Expiry (days)</label>
                        <input type="number" name="password_expiry" value="<?php echo $settings['password_expiry']; ?>" required>
                        <small>Force password change after this many days</small>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> Max Login Attempts</label>
                        <input type="number" name="login_attempts" value="<?php echo $settings['login_attempts']; ?>" required>
                        <small>Number of failed attempts before lockout</small>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-mobile-alt"></i> Two Factor Authentication</label>
                        <select name="two_factor_auth">
                            <option value="1" <?php echo $settings['two_factor_auth'] ? 'selected' : ''; ?>>Enabled</option>
                            <option value="0" <?php echo !$settings['two_factor_auth'] ? 'selected' : ''; ?>>Disabled</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" name="update_security" class="btn-save">
                        <i class="fas fa-save"></i> Save Settings
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Backup Settings Tab -->
    <div id="backupTab" class="settings-tab">
        <div class="settings-card">
            <h2><i class="fas fa-database"></i> Backup & Maintenance</h2>
            
            <div class="backup-section">
                <div class="backup-info">
                    <i class="fas fa-download"></i>
                    <div>
                        <strong>Database Backup</strong>
                        <p>Create a backup of your entire database including all tables</p>
                    </div>
                </div>
                <button type="button" class="btn-secondary" onclick="createBackup()">
                    <i class="fas fa-database"></i> Create Backup
                </button>
            </div>
            
            <div class="backup-section">
                <div class="backup-info">
                    <i class="fas fa-upload"></i>
                    <div>
                        <strong>Restore Backup</strong>
                        <p>Restore from a previously created backup file</p>
                    </div>
                </div>
                <input type="file" id="restoreFile" accept=".sql,.zip">
                <button type="button" class="btn-primary" onclick="restoreBackup()">
                    <i class="fas fa-upload"></i> Restore Backup
                </button>
            </div>
            
            <div class="backup-section">
                <div class="backup-info">
                    <i class="fas fa-chart-line"></i>
                    <div>
                        <strong>System Logs</strong>
                        <p>View system activity and error logs</p>
                    </div>
                </div>
                <button type="button" class="btn-info" onclick="viewLogs()">
                    <i class="fas fa-file-alt"></i> View Logs
                </button>
            </div>
            
            <div class="backup-section">
                <div class="backup-info">
                    <i class="fas fa-trash-alt"></i>
                    <div>
                        <strong>Clear Cache</strong>
                        <p>Clear system cache and temporary files</p>
                    </div>
                </div>
                <button type="button" class="btn-warning" onclick="clearCache()">
                    <i class="fas fa-broom"></i> Clear Cache
                </button>
            </div>
        </div>
    </div>
</main>

<style>
    /* Settings specific styles */
    .settings-tabs {
        display: flex;
        gap: 10px;
        margin-bottom: 25px;
        flex-wrap: wrap;
        border-bottom: 2px solid #e2e8f0;
        padding-bottom: 10px;
    }

    .tab-btn {
        padding: 10px 20px;
        background: transparent;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-size: 14px;
        font-weight: 600;
        transition: all 0.3s;
        color: #64748b;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .tab-btn:hover {
        background: #f1f5f9;
        color: #2e7d32;
    }

    .tab-btn.active {
        background: #2e7d32;
        color: white;
    }

    .settings-tab {
        display: none;
    }

    .settings-tab.active {
        display: block;
        animation: fadeIn 0.3s;
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .settings-card {
        background: white;
        border-radius: 12px;
        padding: 25px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        border: 1px solid #e2e8f0;
        margin-bottom: 25px;
    }

    .settings-card h2 {
        margin-bottom: 20px;
        color: #1e293b;
        font-size: 20px;
        border-bottom: 2px solid #e2e8f0;
        padding-bottom: 12px;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .settings-card h2 i {
        color: #2e7d32;
    }

    .settings-card h3 {
        margin: 20px 0 15px 0;
        color: #1e293b;
        font-size: 16px;
        display: flex;
        align-items: center;
        gap: 8px;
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
    }

    .disabled-input {
        background: #f8fafc;
        cursor: not-allowed;
    }

    .form-hint {
        display: block;
        margin-top: 5px;
        font-size: 11px;
        color: #94a3b8;
    }

    .password-requirements {
        margin-top: 10px;
        padding: 10px;
        background: #f8fafc;
        border-radius: 8px;
    }

    .notification-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 15px;
        border-bottom: 1px solid #e2e8f0;
    }

    .notification-item:last-child {
        border-bottom: none;
    }

    .notification-info {
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .notification-info i {
        font-size: 24px;
        color: #2e7d32;
    }

    .notification-info strong {
        display: block;
        margin-bottom: 5px;
        color: #1e293b;
    }

    .notification-info p {
        font-size: 12px;
        color: #64748b;
        margin: 0;
    }

    .toggle-switch {
        position: relative;
        display: inline-block;
        width: 50px;
        height: 24px;
    }

    .toggle-switch input {
        opacity: 0;
        width: 0;
        height: 0;
    }

    .toggle-slider {
        position: absolute;
        cursor: pointer;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background-color: #ccc;
        transition: 0.3s;
        border-radius: 24px;
    }

    .toggle-slider:before {
        position: absolute;
        content: "";
        height: 18px;
        width: 18px;
        left: 3px;
        bottom: 3px;
        background-color: white;
        transition: 0.3s;
        border-radius: 50%;
    }

    input:checked + .toggle-slider {
        background-color: #2e7d32;
    }

    input:checked + .toggle-slider:before {
        transform: translateX(26px);
    }

    .checkbox-group {
        display: flex;
        gap: 20px;
        flex-wrap: wrap;
        margin-top: 10px;
    }

    .checkbox-label {
        display: flex;
        align-items: center;
        gap: 8px;
        cursor: pointer;
    }

    .checkbox-label input {
        width: auto;
    }

    .backup-section {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 20px;
        border-bottom: 1px solid #e2e8f0;
        flex-wrap: wrap;
        gap: 15px;
    }

    .backup-section:last-child {
        border-bottom: none;
    }

    .backup-info {
        display: flex;
        align-items: center;
        gap: 15px;
        flex: 1;
    }

    .backup-info i {
        font-size: 32px;
        color: #2e7d32;
    }

    .backup-info strong {
        display: block;
        margin-bottom: 5px;
        color: #1e293b;
    }

    .backup-info p {
        font-size: 12px;
        color: #64748b;
        margin: 0;
    }

    .btn-secondary {
        background: #ff9800;
        color: white;
        padding: 10px 20px;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-size: 13px;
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

    .btn-info {
        background: #2196f3;
        color: white;
        padding: 10px 20px;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-size: 13px;
        font-weight: 600;
        transition: all 0.3s;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .btn-info:hover {
        background: #1976d2;
        transform: translateY(-2px);
    }

    .btn-warning {
        background: #f44336;
        color: white;
        padding: 10px 20px;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-size: 13px;
        font-weight: 600;
        transition: all 0.3s;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .btn-warning:hover {
        background: #d32f2f;
        transform: translateY(-2px);
    }

    .form-actions {
        margin-top: 25px;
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

    @media (max-width: 768px) {
        .settings-tabs {
            flex-direction: column;
        }
        
        .tab-btn {
            width: 100%;
            justify-content: center;
        }
        
        .form-row {
            grid-template-columns: 1fr;
            gap: 15px;
        }
        
        .backup-section {
            flex-direction: column;
            text-align: center;
        }
        
        .backup-info {
            flex-direction: column;
            text-align: center;
        }
        
        .notification-item {
            flex-direction: column;
            text-align: center;
            gap: 15px;
        }
        
        .notification-info {
            flex-direction: column;
            text-align: center;
        }
        
        .form-actions {
            justify-content: stretch;
        }
        
        .btn-save {
            width: 100%;
            justify-content: center;
        }
    }
</style>

<script>
    function showSettingsTab(tabName) {
        // Hide all tabs
        document.querySelectorAll('.settings-tab').forEach(tab => {
            tab.classList.remove('active');
        });
        
        // Remove active class from all buttons
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.classList.remove('active');
        });
        
        // Show selected tab
        document.getElementById(tabName + 'Tab').classList.add('active');
        
        // Add active class to clicked button
        if(event && event.target) {
            event.target.closest('.tab-btn').classList.add('active');
        }
    }
    
    function createBackup() {
        if(confirm('Create a database backup? This may take a few moments.')) {
            window.location.href = 'backup.php?action=create';
        }
    }
    
    function restoreBackup() {
        const fileInput = document.getElementById('restoreFile');
        if(fileInput.files.length === 0) {
            alert('Please select a backup file to restore');
            return;
        }
        
        if(confirm('Warning: Restoring a backup will overwrite current data. Continue?')) {
            const formData = new FormData();
            formData.append('backup_file', fileInput.files[0]);
            
            fetch('backup.php?action=restore', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if(data.success) {
                    alert('Backup restored successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                alert('Error restoring backup: ' + error);
            });
        }
    }
    
    function viewLogs() {
        window.open('system_logs.php', '_blank');
    }
    
    function clearCache() {
        if(confirm('Clear system cache? This may temporarily slow down the system.')) {
            fetch('clear_cache.php', { method: 'POST' })
                .then(response => response.json())
                .then(data => {
                    if(data.success) {
                        alert('Cache cleared successfully!');
                    } else {
                        alert('Error clearing cache');
                    }
                })
                .catch(error => {
                    alert('Error: ' + error);
                });
        }
    }
    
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