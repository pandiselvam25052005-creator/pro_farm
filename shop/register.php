<?php
session_start();
include "../database/db.php";

if(isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error = '';
$success = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    
    // Address fields
    $address_line1 = mysqli_real_escape_string($conn, $_POST['address_line1']);
    $address_line2 = mysqli_real_escape_string($conn, $_POST['address_line2']);
    $landmark = mysqli_real_escape_string($conn, $_POST['landmark']);
    $city = mysqli_real_escape_string($conn, $_POST['city']);
    $state = mysqli_real_escape_string($conn, $_POST['state']);
    $pincode = mysqli_real_escape_string($conn, $_POST['pincode']);
    $address_type = mysqli_real_escape_string($conn, $_POST['address_type']);
    
    // Check if username or email exists
    $check = mysqli_query($conn, "SELECT * FROM users WHERE username='$username' OR email='$email'");
    if(mysqli_num_rows($check) > 0) {
        $error = "Username or Email already exists!";
    } else {
        $query = "INSERT INTO users (username, email, password, full_name, phone, 
                  address_line1, address_line2, landmark, city, state, pincode, address_type) 
                  VALUES ('$username', '$email', '$password', '$full_name', '$phone',
                  '$address_line1', '$address_line2', '$landmark', '$city', '$state', '$pincode', '$address_type')";
        
        if(mysqli_query($conn, $query)) {
            $success = "Registration successful! Please login.";
            header("refresh:3; url=login.php");
        } else {
            $error = "Registration failed. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Register - Smart Farm</title>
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
            --radius: 12px;
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #2e7d32 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 40px 20px;
        }

        .register-container {
            background: var(--white);
            border-radius: 24px;
            box-shadow: var(--shadow);
            width: 100%;
            max-width: 900px;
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

        .register-header {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            padding: 40px;
            text-align: center;
        }

        .register-header i {
            font-size: 60px;
            margin-bottom: 15px;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.05);
            }
        }

        .register-header h1 {
            font-size: 32px;
            margin-bottom: 8px;
            font-weight: 700;
        }

        .register-header p {
            opacity: 0.9;
            font-size: 16px;
        }

        .register-form {
            padding: 35px;
        }

        .form-section {
            margin-bottom: 30px;
            padding: 25px;
            background: var(--gray-bg);
            border-radius: var(--radius);
            border: 1px solid var(--border);
            transition: all 0.3s ease;
        }

        .form-section:hover {
            box-shadow: var(--shadow-sm);
        }

        .section-title {
            font-size: 18px;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--border);
        }

        .section-title i {
            font-size: 22px;
            color: var(--accent);
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }

        .form-group {
            margin-bottom: 0;
        }

        .form-group.full-width {
            grid-column: span 2;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--text-dark);
            font-size: 14px;
        }

        .form-group label .required {
            color: var(--danger);
            margin-left: 3px;
        }

        .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-wrapper input,
        .input-wrapper select,
        .input-wrapper textarea {
            width: 100%;
            padding: 12px 40px 12px 15px;
            border: 2px solid var(--border);
            border-radius: 10px;
            font-size: 15px;
            transition: all 0.3s;
            background: var(--white);
        }

        .input-wrapper input:focus,
        .input-wrapper select:focus,
        .input-wrapper textarea:focus {
            border-color: var(--primary);
            outline: none;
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

        input, select, textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid var(--border);
            border-radius: 10px;
            font-size: 15px;
            transition: all 0.3s;
            background: var(--white);
        }

        input:focus, select:focus, textarea:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 3px rgba(46,125,50,0.1);
        }

        textarea {
            resize: vertical;
            min-height: 80px;
        }

        .form-hint {
            display: block;
            margin-top: 5px;
            font-size: 11px;
            color: var(--text-light);
        }

        .password-strength {
            margin-top: 8px;
            font-size: 12px;
        }

        .btn-register {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 10px;
        }

        .btn-register:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(46,125,50,0.4);
        }

        .login-link {
            text-align: center;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 2px solid var(--border);
        }

        .login-link a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s;
        }

        .login-link a:hover {
            color: var(--accent);
            text-decoration: underline;
        }

        .alert {
            padding: 15px 20px;
            border-radius: var(--radius);
            margin: 20px 35px 0;
            display: flex;
            align-items: center;
            gap: 12px;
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

        @media (max-width: 768px) {
            body {
                padding: 20px 15px;
            }

            .register-header {
                padding: 30px 20px;
            }

            .register-header i {
                font-size: 45px;
            }

            .register-header h1 {
                font-size: 26px;
            }

            .register-form {
                padding: 25px;
            }

            .form-section {
                padding: 20px;
            }

            .form-grid {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            
            .form-group.full-width {
                grid-column: span 1;
            }

            .alert {
                margin: 15px 20px 0;
            }
        }

        @media (max-width: 480px) {
            .register-header {
                padding: 25px 15px;
            }

            .register-header i {
                font-size: 40px;
            }

            .register-header h1 {
                font-size: 24px;
            }

            .register-form {
                padding: 20px;
            }

            .form-section {
                padding: 15px;
            }

            .section-title {
                font-size: 16px;
            }

            .btn-register {
                font-size: 16px;
                padding: 12px;
            }
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-header">
            <i class="fas fa-seedling"></i>
            <h1>Create Account</h1>
            <p>Join Smart Farm Community</p>
        </div>

        <?php if($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <?php if($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <form class="register-form" method="POST" id="registerForm">
            <!-- Personal Information Section -->
            <div class="form-section">
                <div class="section-title">
                    <i class="fas fa-user"></i>
                    <span>Personal Information</span>
                </div>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label>Username <span class="required">*</span></label>
                        <input type="text" name="username" id="username" required placeholder="Choose a username">
                    </div>

                    <div class="form-group">
                        <label>Email <span class="required">*</span></label>
                        <input type="email" name="email" id="email" required placeholder="your@email.com">
                    </div>

                    <div class="form-group">
                        <label>Password <span class="required">*</span></label>
                        <div class="input-wrapper">
                            <input type="password" name="password" id="password" required placeholder="Minimum 6 characters">
                            <button type="button" class="toggle-password" onclick="togglePassword('password')">
                                <i class="fas fa-eye-slash"></i>
                            </button>
                        </div>
                        <div id="passwordStrength" class="password-strength"></div>
                        <small class="form-hint">Minimum 6 characters, include letters and numbers for strength</small>
                    </div>

                    <div class="form-group">
                        <label>Confirm Password <span class="required">*</span></label>
                        <div class="input-wrapper">
                            <input type="password" name="confirm_password" id="confirm_password" required placeholder="Confirm your password">
                            <button type="button" class="toggle-password" onclick="togglePassword('confirm_password')">
                                <i class="fas fa-eye-slash"></i>
                            </button>
                        </div>
                        <div id="passwordMatch" class="password-strength"></div>
                    </div>

                    <div class="form-group">
                        <label>Full Name <span class="required">*</span></label>
                        <input type="text" name="full_name" id="full_name" required placeholder="Enter your full name">
                    </div>

                    <div class="form-group">
                        <label>Phone Number <span class="required">*</span></label>
                        <input type="tel" name="phone" id="phone" required pattern="[0-9]{10}" placeholder="10-digit mobile number">
                        <small class="form-hint">Enter 10-digit mobile number</small>
                    </div>
                </div>
            </div>

            <!-- Address Information Section -->
            <div class="form-section">
                <div class="section-title">
                    <i class="fas fa-map-marker-alt"></i>
                    <span>Address Information</span>
                </div>

                <div class="form-grid">
                    <div class="form-group full-width">
                        <label>Address Line 1 <span class="required">*</span></label>
                        <input type="text" name="address_line1" id="address_line1" required placeholder="House/Flat No., Street">
                    </div>

                    <div class="form-group full-width">
                        <label>Address Line 2</label>
                        <input type="text" name="address_line2" id="address_line2" placeholder="Apartment, Building (Optional)">
                    </div>

                    <div class="form-group">
                        <label>Landmark</label>
                        <input type="text" name="landmark" id="landmark" placeholder="Near any landmark (Optional)">
                    </div>

                    <div class="form-group">
                        <label>City <span class="required">*</span></label>
                        <input type="text" name="city" id="city" required placeholder="City/District">
                    </div>

                    <div class="form-group">
                        <label>State <span class="required">*</span></label>
                        <input type="text" name="state" id="state" required placeholder="State">
                    </div>

                    <div class="form-group">
                        <label>Pincode <span class="required">*</span></label>
                        <input type="text" name="pincode" id="pincode" required pattern="[0-9]{6}" placeholder="6-digit pincode">
                        <small class="form-hint">Enter 6-digit postal code</small>
                    </div>

                    <div class="form-group">
                        <label>Address Type</label>
                        <select name="address_type">
                            <option value="home">🏠 Home</option>
                            <option value="work">💼 Work</option>
                            <option value="other">📦 Other</option>
                        </select>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn-register">
                <i class="fas fa-user-plus"></i>
                Create Account
            </button>

            <div class="login-link">
                Already have an account? <a href="login.php">Login here</a>
            </div>
        </form>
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
        const passwordField = document.getElementById('password');
        const confirmField = document.getElementById('confirm_password');
        const strengthDiv = document.getElementById('passwordStrength');
        const matchDiv = document.getElementById('passwordMatch');

        if (passwordField) {
            passwordField.addEventListener('input', function() {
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
            if (passwordField.value === confirmField.value && passwordField.value.length > 0) {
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
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const password = passwordField.value;
            const confirm = confirmField.value;
            const phone = document.getElementById('phone').value;
            const pincode = document.getElementById('pincode').value;
            
            if (password !== confirm) {
                e.preventDefault();
                alert('Passwords do not match!');
                return false;
            }
            
            if (password.length < 6) {
                e.preventDefault();
                alert('Password must be at least 6 characters long!');
                return false;
            }
            
            if (!/^\d{10}$/.test(phone)) {
                e.preventDefault();
                alert('Please enter a valid 10-digit phone number');
                return false;
            }
            
            if (!/^\d{6}$/.test(pincode)) {
                e.preventDefault();
                alert('Please enter a valid 6-digit pincode');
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
    </script>
</body>
</html>