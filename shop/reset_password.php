<?php
// shop/reset_password.php
session_start();
require_once "../database/db.php";

// If already logged in, redirect to index
if(isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// Check if reset session exists
if(!isset($_SESSION['reset_user_id']) || !isset($_SESSION['reset_username'])) {
    header("Location: forgot_password.php");
    exit;
}

$error = '';
$success = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validate password
    if(strlen($new_password) < 6) {
        $error = "Password must be at least 6 characters long!";
    } elseif($new_password !== $confirm_password) {
        $error = "Passwords do not match!";
    } else {
        // Hash the new password
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $user_id = $_SESSION['reset_user_id'];
        
        // Update password in database
        $update_query = "UPDATE users SET password = '$hashed_password' WHERE user_id = $user_id";
        
        if(mysqli_query($conn, $update_query)) {
            // Clear reset session
            unset($_SESSION['reset_user_id']);
            unset($_SESSION['reset_username']);
            
            // Set success message and redirect to login
            $_SESSION['reset_success'] = "Password changed successfully! Please login with your new password.";
            header("Location: login.php?reset=success");
            exit;
        } else {
            $error = "Failed to update password. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Reset Password - Smart Farm</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        :root {
            --primary: #2e7d32;
            --primary-dark: #1b5e20;
            --primary-light: #e8f5e9;
            --accent: #ff9800;
            --danger: #f44336;
            --success: #4caf50;
            --text-dark: #1e293b;
            --text-light: #64748b;
            --white: #fff;
            --gray-bg: #f8fafc;
            --border: #e2e8f0;
            --shadow: 0 20px 60px rgba(0,0,0,0.3);
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.1);
            --radius: 16px;
        }

        body {
            background: linear-gradient(135deg, #2e7d32 0%, #1b5e20 50%, #0a3b0e 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            position: relative;
            overflow-x: hidden;
        }

        /* Background Animation */
        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><circle cx="50" cy="50" r="40" fill="none" stroke="rgba(255,255,255,0.05)" stroke-width="2"/><circle cx="50" cy="50" r="30" fill="none" stroke="rgba(255,255,255,0.05)" stroke-width="2"/><circle cx="50" cy="50" r="20" fill="none" stroke="rgba(255,255,255,0.05)" stroke-width="2"/></svg>') repeat;
            opacity: 0.3;
            animation: rotate 60s linear infinite;
        }

        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .container {
            background: var(--white);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            width: 100%;
            max-width: 450px;
            position: relative;
            overflow: hidden;
            animation: slideUp 0.6s ease;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .back-link {
            position: absolute;
            top: 20px;
            left: 20px;
            color: var(--text-light);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s;
            z-index: 10;
            background: var(--white);
            padding: 8px 16px;
            border-radius: 30px;
            box-shadow: var(--shadow-sm);
        }

        .back-link:hover {
            transform: translateX(-5px);
            color: var(--primary);
        }

        .header {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            padding: 40px 30px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: pulse 4s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% {
                transform: scale(1);
                opacity: 0.5;
            }
            50% {
                transform: scale(1.1);
                opacity: 0.8;
            }
        }

        .header i {
            font-size: 60px;
            margin-bottom: 15px;
            animation: bounce 2s infinite;
        }

        @keyframes bounce {
            0%, 100% {
                transform: translateY(0);
            }
            50% {
                transform: translateY(-10px);
            }
        }

        .header h1 {
            font-size: 28px;
            margin-bottom: 8px;
            font-weight: 700;
        }

        .header p {
            opacity: 0.9;
            font-size: 14px;
        }

        .form-container {
            padding: 35px;
        }

        .username-display {
            background: linear-gradient(135deg, var(--primary-light), #e8f5e9);
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            border-left: 4px solid var(--primary);
        }

        .username-display i {
            font-size: 20px;
            color: var(--primary);
        }

        .username-display span {
            font-weight: 700;
            color: var(--primary);
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--text-dark);
            font-size: 14px;
        }

        .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-wrapper i.input-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-light);
            font-size: 16px;
        }

        .input-wrapper input {
            width: 100%;
            padding: 14px 45px 14px 45px;
            border: 2px solid var(--border);
            border-radius: 12px;
            font-size: 15px;
            transition: all 0.3s;
            background: var(--gray-bg);
        }

        .input-wrapper input:focus {
            border-color: var(--primary);
            outline: none;
            background: var(--white);
            box-shadow: 0 0 0 3px rgba(46,125,50,0.1);
        }

        .input-wrapper .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: var(--text-light);
            transition: all 0.3s;
            background: transparent;
            border: none;
            font-size: 18px;
        }

        .input-wrapper .toggle-password:hover {
            color: var(--primary);
        }

        .password-strength {
            margin-top: 8px;
            font-size: 12px;
        }

        .password-match {
            margin-top: 8px;
            font-size: 12px;
        }

        .form-hint {
            display: block;
            margin-top: 5px;
            font-size: 11px;
            color: var(--text-light);
        }

        .btn-reset {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 10px;
        }

        .btn-reset:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(46,125,50,0.4);
        }

        .login-link {
            text-align: center;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid var(--border);
        }

        .login-link a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }

        .login-link a:hover {
            color: var(--accent);
            text-decoration: underline;
        }

        .alert {
            padding: 14px 18px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 14px;
            animation: slideDown 0.3s ease;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .alert-error {
            background: #ffebee;
            color: var(--danger);
            border-left: 4px solid var(--danger);
        }

        .alert-success {
            background: #e8f5e9;
            color: var(--primary);
            border-left: 4px solid var(--primary);
        }

        .alert i {
            font-size: 18px;
        }

        /* Password Tips Section */
        .password-tips {
            margin-top: 25px;
            padding: 15px;
            background: var(--gray-bg);
            border-radius: 12px;
        }

        .password-tips h4 {
            font-size: 13px;
            color: var(--text-dark);
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .password-tips ul {
            list-style: none;
            padding-left: 0;
        }

        .password-tips li {
            font-size: 12px;
            color: var(--text-light);
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .password-tips li i {
            font-size: 12px;
            color: var(--success);
        }

        @media (max-width: 480px) {
            body {
                padding: 15px;
            }

            .container {
                max-width: 100%;
            }

            .header {
                padding: 30px 20px;
            }

            .header i {
                font-size: 50px;
            }

            .header h1 {
                font-size: 24px;
            }

            .form-container {
                padding: 25px;
            }

            .back-link {
                top: 15px;
                left: 15px;
                padding: 6px 12px;
                font-size: 12px;
            }

            .btn-reset {
                padding: 12px;
                font-size: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Back to Login Link -->
        <a href="login.php" class="back-link">
            <i class="fas fa-arrow-left"></i> Back to Login
        </a>

        <div class="header">
            <i class="fas fa-lock"></i>
            <h1>Reset Password</h1>
            <p>Create a new password for your account</p>
        </div>

        <div class="form-container">
            <?php if($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> 
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <!-- Display username being reset -->
            <div class="username-display">
                <i class="fas fa-user"></i>
                <div>
                    <strong>Resetting password for:</strong><br>
                    <span><?php echo htmlspecialchars($_SESSION['reset_username']); ?></span>
                </div>
            </div>

            <form method="POST" id="resetForm">
                <div class="form-group">
                    <label><i class="fas fa-lock"></i> New Password</label>
                    <div class="input-wrapper">
                        <i class="fas fa-key input-icon"></i>
                        <input type="password" name="new_password" id="new_password" placeholder="Enter new password" required>
                        <button type="button" class="toggle-password" onclick="togglePassword('new_password')">
                            <i class="fas fa-eye-slash"></i>
                        </button>
                    </div>
                    <div id="passwordStrength" class="password-strength"></div>
                    <div class="form-hint">Minimum 6 characters. Use a mix of letters, numbers, and symbols for strength.</div>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-check-circle"></i> Confirm Password</label>
                    <div class="input-wrapper">
                        <i class="fas fa-check input-icon"></i>
                        <input type="password" name="confirm_password" id="confirm_password" placeholder="Confirm new password" required>
                        <button type="button" class="toggle-password" onclick="togglePassword('confirm_password')">
                            <i class="fas fa-eye-slash"></i>
                        </button>
                    </div>
                    <div id="passwordMatch" class="password-match"></div>
                </div>

                <button type="submit" class="btn-reset">
                    <i class="fas fa-save"></i> Change Password
                </button>
            </form>

            <div class="login-link">
                <a href="login.php">
                    <i class="fas fa-arrow-left"></i> Back to Login
                </a>
            </div>

            <!-- Password Tips Section -->
            <div class="password-tips">
                <h4><i class="fas fa-shield-alt"></i> Strong Password Tips</h4>
                <ul>
                    <li><i class="fas fa-check-circle"></i> Use at least 8 characters</li>
                    <li><i class="fas fa-check-circle"></i> Include uppercase and lowercase letters</li>
                    <li><i class="fas fa-check-circle"></i> Add numbers (0-9)</li>
                    <li><i class="fas fa-check-circle"></i> Use special characters (!@#$%^&*)</li>
                    <li><i class="fas fa-check-circle"></i> Avoid common words or personal information</li>
                </ul>
            </div>
        </div>
    </div>

    <script>
        // Toggle password visibility
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const toggleBtn = field.parentElement.querySelector('.toggle-password i');
            
            if (field.type === 'password') {
                field.type = 'text';
                toggleBtn.classList.remove('fa-eye-slash');
                toggleBtn.classList.add('fa-eye');
            } else {
                field.type = 'password';
                toggleBtn.classList.remove('fa-eye');
                toggleBtn.classList.add('fa-eye-slash');
            }
        }

        // Password strength checker
        const newPasswordField = document.getElementById('new_password');
        const confirmField = document.getElementById('confirm_password');
        const strengthDiv = document.getElementById('passwordStrength');
        const matchDiv = document.getElementById('passwordMatch');

        if (newPasswordField) {
            newPasswordField.addEventListener('input', function() {
                const password = this.value;
                let strength = 0;
                let message = '';
                let color = '';
                
                if (password.length >= 6) strength++;
                if (password.match(/[a-z]/)) strength++;
                if (password.match(/[A-Z]/)) strength++;
                if (password.match(/[0-9]/)) strength++;
                if (password.match(/[^a-zA-Z0-9]/)) strength++;
                
                switch(strength) {
                    case 0:
                    case 1:
                        message = 'Very Weak';
                        color = '#f44336';
                        break;
                    case 2:
                        message = 'Weak';
                        color = '#ff9800';
                        break;
                    case 3:
                        message = 'Good';
                        color = '#2196f3';
                        break;
                    case 4:
                        message = 'Strong';
                        color = '#4caf50';
                        break;
                    case 5:
                        message = 'Very Strong';
                        color = '#2e7d32';
                        break;
                }
                
                if (password.length > 0) {
                    strengthDiv.innerHTML = `<span style="color: ${color}; font-size: 12px;">🔐 Password Strength: ${message}</span>`;
                } else {
                    strengthDiv.innerHTML = '';
                }
                
                // Check password match
                if (confirmField.value.length > 0) {
                    checkPasswordMatch();
                }
            });
        }

        function checkPasswordMatch() {
            if (newPasswordField.value === confirmField.value && newPasswordField.value.length > 0) {
                matchDiv.innerHTML = '<span style="color: #4caf50;">✓ Passwords match</span>';
                confirmField.style.borderColor = '#4caf50';
            } else if (confirmField.value.length > 0) {
                matchDiv.innerHTML = '<span style="color: #f44336;">✗ Passwords do not match</span>';
                confirmField.style.borderColor = '#f44336';
            } else {
                matchDiv.innerHTML = '';
                confirmField.style.borderColor = '';
            }
        }

        if (confirmField) {
            confirmField.addEventListener('input', checkPasswordMatch);
        }

        // Form validation
        document.getElementById('resetForm').addEventListener('submit', function(e) {
            const newPassword = newPasswordField.value;
            const confirmPassword = confirmField.value;
            
            if (newPassword !== confirmPassword) {
                e.preventDefault();
                alert('Passwords do not match!');
                return false;
            }
            
            if (newPassword.length < 6) {
                e.preventDefault();
                alert('Password must be at least 6 characters long!');
                return false;
            }
            
            return true;
        });

        // Auto-hide alerts after 5 seconds
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(alert => {
                alert.style.transition = 'opacity 0.5s';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);

        // Add floating animation effect on focus
        document.querySelectorAll('input').forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.style.transform = 'scale(1.02)';
                this.parentElement.style.transition = 'transform 0.2s';
            });
            
            input.addEventListener('blur', function() {
                this.parentElement.style.transform = 'scale(1)';
            });
        });
    </script>
</body>
</html>