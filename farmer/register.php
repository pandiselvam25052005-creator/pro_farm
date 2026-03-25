<?php
session_start();
include_once "../database/db.php";

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Sanitize inputs
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    $farm_name = mysqli_real_escape_string($conn, $_POST['farm_name']);
    $farm_phone = mysqli_real_escape_string($conn, $_POST['farm_phone']);
    $farm_location = mysqli_real_escape_string($conn, $_POST['farm_location']);
    $farm_address = mysqli_real_escape_string($conn, $_POST['farm_address']);
    $farm_city = mysqli_real_escape_string($conn, $_POST['farm_city']);
    $farm_state = mysqli_real_escape_string($conn, $_POST['farm_state']);
    $farm_pincode = mysqli_real_escape_string($conn, $_POST['farm_pincode']);
    $farm_size = mysqli_real_escape_string($conn, $_POST['farm_size']);
    $farm_size_unit = mysqli_real_escape_string($conn, $_POST['farm_size_unit']);
    $farming_type = mysqli_real_escape_string($conn, $_POST['farming_type']);
    $experience_years = mysqli_real_escape_string($conn, $_POST['experience_years']);
    $certification = mysqli_real_escape_string($conn, $_POST['certification']);
    $farm_description = mysqli_real_escape_string($conn, $_POST['farm_description']);
    $bank_account_no = mysqli_real_escape_string($conn, $_POST['bank_account_no']);
    $bank_name = mysqli_real_escape_string($conn, $_POST['bank_name']);
    $ifsc_code = mysqli_real_escape_string($conn, $_POST['ifsc_code']);
    
    // Validation
    if(empty($username)) {
        $error = "Username is required";
    } elseif(empty($email)) {
        $error = "Email is required";
    } elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format";
    } elseif(empty($password)) {
        $error = "Password is required";
    } elseif(strlen($password) < 6) {
        $error = "Password must be at least 6 characters long";
    } elseif($password != $confirm_password) {
        $error = "Passwords do not match";
    } else {
        // Check if username or email already exists
        $check_query = "SELECT farmer_id FROM farmers WHERE username = '$username' OR email = '$email'";
        $check_result = mysqli_query($conn, $check_query);
        
        if(mysqli_num_rows($check_result) > 0) {
            $error = "Username or Email already exists. Please choose another.";
        } else {
            // Hash the password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Handle file uploads
            $target_dir = "../uploads/farmers/";
            if (!file_exists($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            
            $profile_image = '';
            if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0) {
                $allowed_types = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
                $file_type = $_FILES['profile_image']['type'];
                if(in_array($file_type, $allowed_types)) {
                    $profile_image = time() . '_' . basename($_FILES['profile_image']['name']);
                    move_uploaded_file($_FILES['profile_image']['tmp_name'], $target_dir . $profile_image);
                }
            }
            
            $verification_document = '';
            if (isset($_FILES['verification_document']) && $_FILES['verification_document']['error'] == 0) {
                $allowed_doc_types = ['application/pdf', 'image/jpeg', 'image/png', 'image/jpg'];
                $doc_type = $_FILES['verification_document']['type'];
                if(in_array($doc_type, $allowed_doc_types)) {
                    $verification_document = time() . '_doc_' . basename($_FILES['verification_document']['name']);
                    move_uploaded_file($_FILES['verification_document']['tmp_name'], $target_dir . $verification_document);
                }
            }
            
            // Insert farmer data
            $query = "INSERT INTO farmers (username, email, password, farm_name, farm_phone, farm_location, farm_address, 
                      farm_city, farm_state, farm_pincode, farm_size, farm_size_unit, farming_type, experience_years, 
                      certification, farm_description, bank_account_no, bank_name, ifsc_code, profile_image, 
                      verification_document, is_verified, created_at) 
                      VALUES ('$username', '$email', '$hashed_password', '$farm_name', '$farm_phone', '$farm_location', 
                      '$farm_address', '$farm_city', '$farm_state', '$farm_pincode', '$farm_size', '$farm_size_unit', 
                      '$farming_type', '$experience_years', '$certification', '$farm_description', '$bank_account_no', 
                      '$bank_name', '$ifsc_code', '$profile_image', '$verification_document', 0, NOW())";
            
            if (mysqli_query($conn, $query)) {
                $farmer_id = mysqli_insert_id($conn);
                $_SESSION['farmer_id'] = $farmer_id;
                $_SESSION['username'] = $username;
                $_SESSION['farm_name'] = $farm_name;
                $success = "Registration successful! Please wait for admin verification.";
                header("refresh:3; url=pending_verification.php");
            } else {
                $error = "Registration failed: " . mysqli_error($conn);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Farmer Registration - FarmCare</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
            --shadow: 0 10px 25px rgba(0,0,0,0.1);
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.1);
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 40px 20px;
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
            animation: fadeInDown 0.8s ease;
        }

        .header h1 {
            color: white;
            font-size: 42px;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.2);
        }

        .header h1 i {
            color: #ffd700;
            margin-right: 10px;
            animation: pulse 2s infinite;
        }

        .header p {
            color: rgba(255,255,255,0.9);
            font-size: 16px;
        }

        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes pulse {
            0%, 100% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.05);
            }
        }

        .form-card {
            background: var(--white);
            border-radius: 24px;
            box-shadow: var(--shadow);
            overflow: hidden;
            animation: fadeInUp 0.8s ease;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .form-header {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            padding: 35px;
            text-align: center;
        }

        .form-header h2 {
            font-size: 28px;
            margin-bottom: 10px;
        }

        .form-header p {
            opacity: 0.9;
        }

        .form-body {
            padding: 40px;
        }

        .section-title {
            color: var(--primary);
            font-size: 18px;
            font-weight: 600;
            margin: 30px 0 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--primary-light);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-title:first-of-type {
            margin-top: 0;
        }

        .section-title i {
            color: var(--accent);
            font-size: 20px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 25px;
        }

        .form-group {
            margin-bottom: 0;
        }

        .form-group.full-width {
            grid-column: span 2;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--text-dark);
            font-size: 14px;
        }

        label .required {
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
            padding: 12px 15px;
            border: 2px solid var(--border);
            border-radius: 10px;
            font-size: 15px;
            transition: all 0.3s;
            background: var(--gray-bg);
        }

        .input-wrapper input:focus,
        .input-wrapper select:focus,
        .input-wrapper textarea:focus {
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
            transition: color 0.3s;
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
            background: var(--gray-bg);
        }

        input:focus, select:focus, textarea:focus {
            border-color: var(--primary);
            outline: none;
            background: var(--white);
            box-shadow: 0 0 0 3px rgba(46,125,50,0.1);
        }

        textarea {
            height: 100px;
            resize: vertical;
        }

        .file-input {
            padding: 10px;
            background: var(--gray-bg);
            border: 2px dashed var(--border);
            cursor: pointer;
        }

        .file-input:hover {
            border-color: var(--primary);
            background: var(--primary-light);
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

        .btn-submit {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            padding: 15px 40px;
            border: none;
            border-radius: 50px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            transition: all 0.3s;
            margin-top: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .btn-submit:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(46,125,50,0.4);
        }

        .alert {
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 25px;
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

        .alert-success {
            background: #e8f5e9;
            color: var(--primary-dark);
            border-left: 4px solid var(--primary);
        }

        .alert-error {
            background: #ffebee;
            color: var(--danger);
            border-left: 4px solid var(--danger);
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
            transition: color 0.3s;
        }

        .login-link a:hover {
            color: var(--accent);
            text-decoration: underline;
        }

        @media (max-width: 768px) {
            body {
                padding: 20px 15px;
            }

            .form-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .form-group.full-width {
                grid-column: span 1;
            }
            
            .form-body {
                padding: 25px;
            }

            .form-header {
                padding: 25px;
            }

            .form-header h2 {
                font-size: 24px;
            }

            .section-title {
                margin: 20px 0 15px;
            }
        }

        @media (max-width: 480px) {
            .header h1 {
                font-size: 32px;
            }

            .form-body {
                padding: 20px;
            }

            .btn-submit {
                font-size: 16px;
                padding: 12px 30px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-seedling"></i> FarmCare</h1>
            <p>Join our farming community and grow your business</p>
        </div>

        <div class="form-card">
            <div class="form-header">
                <h2>Farmer Registration</h2>
                <p>Create your account to become a verified farmer</p>
            </div>

            <div class="form-body">
                <?php if($error): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <?php if($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data" id="registrationForm">
                    <!-- Account Information -->
                    <div class="section-title">
                        <i class="fas fa-user-circle"></i> Account Information
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label>Username <span class="required">*</span></label>
                            <input type="text" name="username" required placeholder="Choose a username">
                        </div>

                        <div class="form-group">
                            <label>Email <span class="required">*</span></label>
                            <input type="email" name="email" required placeholder="your@email.com">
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
                            <small class="form-hint">Minimum 6 characters, include letters and numbers</small>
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
                    </div>

                    <!-- Farm Information -->
                    <div class="section-title">
                        <i class="fas fa-tractor"></i> Farm Information
                    </div>

                    <div class="form-grid">
                        <div class="form-group full-width">
                            <label>Farm Name <span class="required">*</span></label>
                            <input type="text" name="farm_name" required placeholder="Enter your farm name">
                        </div>

                        <div class="form-group">
                            <label>Phone Number <span class="required">*</span></label>
                            <input type="tel" name="farm_phone" pattern="[0-9]{10}" required placeholder="10-digit mobile number">
                        </div>

                        <div class="form-group">
                            <label>Farm Location</label>
                            <input type="text" name="farm_location" placeholder="Nearby landmark or village">
                        </div>

                        <div class="form-group full-width">
                            <label>Complete Address <span class="required">*</span></label>
                            <textarea name="farm_address" required placeholder="Enter your complete address"></textarea>
                        </div>

                        <div class="form-group">
                            <label>City <span class="required">*</span></label>
                            <input type="text" name="farm_city" required placeholder="City/District">
                        </div>

                        <div class="form-group">
                            <label>State <span class="required">*</span></label>
                            <input type="text" name="farm_state" required placeholder="State">
                        </div>

                        <div class="form-group">
                            <label>Pincode <span class="required">*</span></label>
                            <input type="text" name="farm_pincode" pattern="[0-9]{6}" required placeholder="6-digit pincode">
                        </div>

                        <div class="form-group">
                            <label>Farm Size</label>
                            <input type="number" name="farm_size" step="0.01" placeholder="Size in numbers">
                        </div>

                        <div class="form-group">
                            <label>Size Unit</label>
                            <select name="farm_size_unit">
                                <option value="acres">Acres</option>
                                <option value="hectares">Hectares</option>
                                <option value="cents">Cents</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Farming Type</label>
                            <select name="farming_type">
                                <option value="organic">Organic</option>
                                <option value="conventional">Conventional</option>
                                <option value="mixed">Mixed</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Experience (Years)</label>
                            <input type="number" name="experience_years" min="0" placeholder="Years of experience">
                        </div>

                        <div class="form-group full-width">
                            <label>Certification</label>
                            <input type="text" name="certification" placeholder="Any farming certifications">
                        </div>

                        <div class="form-group full-width">
                            <label>Farm Description</label>
                            <textarea name="farm_description" placeholder="Tell us about your farm"></textarea>
                        </div>
                    </div>

                    <!-- Bank Details -->
                    <div class="section-title">
                        <i class="fas fa-university"></i> Bank Details
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label>Account Number <span class="required">*</span></label>
                            <input type="text" name="bank_account_no" required placeholder="Bank account number">
                        </div>

                        <div class="form-group">
                            <label>Bank Name <span class="required">*</span></label>
                            <input type="text" name="bank_name" required placeholder="Name of bank">
                        </div>

                        <div class="form-group">
                            <label>IFSC Code <span class="required">*</span></label>
                            <input type="text" name="ifsc_code" required placeholder="IFSC code">
                        </div>
                    </div>

                    <!-- Documents -->
                    <div class="section-title">
                        <i class="fas fa-file-alt"></i> Documents
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label>Profile Image</label>
                            <input type="file" name="profile_image" class="file-input" accept="image/*">
                            <small class="form-hint">Upload a profile photo (JPG, PNG, WebP)</small>
                        </div>

                        <div class="form-group">
                            <label>Verification Document <span class="required">*</span></label>
                            <input type="file" name="verification_document" class="file-input" accept=".pdf,.jpg,.jpeg,.png" required>
                            <small class="form-hint">Upload Aadhar, PAN, or any ID proof (PDF, JPG, PNG)</small>
                        </div>
                    </div>

                    <button type="submit" class="btn-submit">
                        <i class="fas fa-user-plus"></i> Register as Farmer
                    </button>

                    <div class="login-link">
                        Already have an account? <a href="login.php">Login here</a>
                    </div>
                </form>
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
        document.getElementById('registrationForm').addEventListener('submit', function(e) {
            if (passwordField.value !== confirmField.value) {
                e.preventDefault();
                alert('Passwords do not match!');
                return false;
            }
            
            if (passwordField.value.length < 6) {
                e.preventDefault();
                alert('Password must be at least 6 characters long!');
                return false;
            }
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