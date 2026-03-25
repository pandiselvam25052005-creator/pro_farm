<?php
session_start();
include "../database/db.php";

error_reporting(E_ALL);
ini_set('display_errors', 1);

$error = '';
$success = '';

if(isset($_POST['login'])){

    $worker_code = trim(mysqli_real_escape_string($conn, $_POST['worker_code']));
    $dob         = trim(mysqli_real_escape_string($conn, $_POST['dob']));

    if($worker_code == '' || $dob == ''){
        $error = "❌ Please fill all fields";
    } else {

        $sql = "SELECT worker_id, worker_code, name, designation
                FROM workers
                WHERE worker_code = '$worker_code'
                  AND dob = '$dob'
                LIMIT 1";

        $res = mysqli_query($conn, $sql);

        if($res && mysqli_num_rows($res) === 1){

            $row = mysqli_fetch_assoc($res);

            $_SESSION['worker_id']   = $row['worker_id'];
            $_SESSION['worker_code'] = $row['worker_code'];
            $_SESSION['worker_name'] = $row['name'];
            $_SESSION['worker_designation'] = $row['designation'];

            header("Location: ../worker/worker_dashboard.php");
            exit;

        } else {
            $error = "❌ Invalid Worker Code or Date of Birth";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Worker Login - Smart Farm</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #1e7e34 0%, #0f5c2c 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow-x: hidden;
        }

        /* Animated Background */
        body::before {
            content: '';
            position: absolute;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 1px, transparent 1px);
            background-size: 50px 50px;
            animation: moveBackground 20s linear infinite;
            opacity: 0.3;
        }

        @keyframes moveBackground {
            0% {
                transform: translate(0, 0);
            }
            100% {
                transform: translate(50px, 50px);
            }
        }

        /* Floating Elements */
        .floating-element {
            position: absolute;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            pointer-events: none;
            animation: float 6s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% {
                transform: translateY(0) rotate(0deg);
            }
            50% {
                transform: translateY(-20px) rotate(180deg);
            }
        }

        .element-1 {
            width: 100px;
            height: 100px;
            top: 10%;
            left: 5%;
            animation-delay: 0s;
        }

        .element-2 {
            width: 150px;
            height: 150px;
            bottom: 15%;
            right: 5%;
            animation-delay: 2s;
        }

        .element-3 {
            width: 70px;
            height: 70px;
            top: 60%;
            left: 10%;
            animation-delay: 1s;
        }

        .element-4 {
            width: 120px;
            height: 120px;
            bottom: 20%;
            right: 15%;
            animation-delay: 3s;
        }

        /* Main Container */
        .login-container {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 450px;
            padding: 20px;
        }

        /* Login Card */
        .login-card {
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            animation: slideUp 0.5s ease;
        }

        .login-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 30px 70px rgba(0, 0, 0, 0.3);
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Header Section */
        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .login-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #2e7d32 0%, #1b5e20 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 40px;
            color: white;
            box-shadow: 0 10px 20px rgba(46, 125, 50, 0.3);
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

        .login-header h2 {
            color: #1f2937;
            font-size: 28px;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .login-header p {
            color: #6b7280;
            font-size: 14px;
        }

        /* Alert Messages */
        .alert {
            padding: 12px 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: shake 0.5s ease;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }

        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border-left: 4px solid #ef4444;
        }

        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border-left: 4px solid #10b981;
        }

        .alert i {
            font-size: 18px;
        }

        /* Form Styles */
        .input-group {
            margin-bottom: 25px;
            position: relative;
        }

        .input-group i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
            font-size: 18px;
            transition: all 0.3s;
        }

        .input-group input {
            width: 100%;
            padding: 15px 15px 15px 45px;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            font-size: 14px;
            font-family: 'Poppins', sans-serif;
            transition: all 0.3s;
            background: white;
        }

        .input-group input:focus {
            outline: none;
            border-color: #2e7d32;
            box-shadow: 0 0 0 3px rgba(46, 125, 50, 0.1);
        }

        .input-group input:hover {
            border-color: #2e7d32;
        }

        .input-group:focus-within i {
            color: #2e7d32;
        }

        /* Date Input Specific Styles */
        input[type="date"] {
            color: #1f2937;
            cursor: pointer;
        }

        input[type="date"]::-webkit-calendar-picker-indicator {
            cursor: pointer;
            opacity: 0.6;
            transition: opacity 0.3s;
        }

        input[type="date"]::-webkit-calendar-picker-indicator:hover {
            opacity: 1;
        }

        /* Button Styles */
        .login-btn {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #2e7d32 0%, #1b5e20 100%);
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
            position: relative;
            overflow: hidden;
        }

        .login-btn::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.3);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }

        .login-btn:hover::before {
            width: 300px;
            height: 300px;
        }

        .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(46, 125, 50, 0.3);
        }

        .login-btn:active {
            transform: translateY(0);
        }

        /* Footer Links */
        .login-footer {
            margin-top: 25px;
            text-align: center;
            display: flex;
            justify-content: center;
            gap: 15px;
        }

        .login-footer a {
            color: #2e7d32;
            text-decoration: none;
            font-size: 13px;
            transition: color 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .login-footer a:hover {
            color: #1b5e20;
            text-decoration: underline;
        }

        .footer-divider {
            color: #d1d5db;
        }

        /* Demo Credentials Box */
        .demo-box {
            margin-top: 20px;
            padding: 12px;
            background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
            border-radius: 10px;
            border-left: 4px solid #2e7d32;
            font-size: 12px;
            text-align: center;
        }

        .demo-box strong {
            color: #166534;
            display: block;
            margin-bottom: 8px;
        }

        .demo-code {
            background: white;
            padding: 8px;
            border-radius: 6px;
            margin-top: 8px;
            font-family: monospace;
            font-size: 13px;
            color: #2e7d32;
            font-weight: 600;
        }

        /* Responsive Design */
        @media (max-width: 480px) {
            .login-card {
                padding: 30px;
            }
            
            .login-header h2 {
                font-size: 24px;
            }
            
            .login-icon {
                width: 60px;
                height: 60px;
                font-size: 30px;
            }
            
            .input-group input {
                padding: 12px 12px 12px 40px;
            }

            .login-footer {
                flex-direction: column;
                gap: 8px;
            }
        }

        /* Loading Animation */
        .login-btn.loading {
            pointer-events: none;
            opacity: 0.7;
        }

        .login-btn.loading i {
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            from {
                transform: rotate(0deg);
            }
            to {
                transform: rotate(360deg);
            }
        }
    </style>
</head>
<body>
    <!-- Floating Background Elements -->
    <div class="floating-element element-1"></div>
    <div class="floating-element element-2"></div>
    <div class="floating-element element-3"></div>
    <div class="floating-element element-4"></div>

    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <div class="login-icon">
                    <i class="fas fa-tractor"></i>
                </div>
                <h2>Welcome Back!</h2>
                <p>Login to your worker account</p>
            </div>

            <?php if($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?php echo $error; ?></span>
                </div>
            <?php endif; ?>

            <?php if($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <span><?php echo $success; ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" id="loginForm">
                <div class="input-group">
                    <i class="fas fa-id-card"></i>
                    <input type="text" 
                           name="worker_code" 
                           placeholder="Worker Code (e.g., W001)"
                           value="<?php echo isset($_POST['worker_code']) ? htmlspecialchars($_POST['worker_code']) : ''; ?>"
                           required>
                </div>

                <div class="input-group">
                    <i class="fas fa-calendar-alt"></i>
                    <input type="date" 
                           name="dob" 
                           placeholder="Date of Birth"
                           required>
                </div>

                <button type="submit" name="login" class="login-btn" id="loginBtn">
                    <i class="fas fa-sign-in-alt"></i>
                    <span>Login to Dashboard</span>
                </button>
            </form>

            <div class="login-footer">
                <a href="../index.php">
                    <i class="fas fa-arrow-left"></i> Back to Home
                </a>
                <span class="footer-divider">|</span>
                <a href="forgot_password.php">
                    <i class="fas fa-question-circle"></i> Need Help?
                </a>
            </div>

            <!-- Demo Credentials (for testing only - remove in production) -->
            <?php if(isset($_GET['demo']) && $_GET['demo'] == '1'): ?>
            <div class="demo-box">
                <strong><i class="fas fa-info-circle"></i> Demo Credentials</strong>
                <div class="demo-code">
                    <i class="fas fa-id-card"></i> Worker Code: <strong>W001</strong><br>
                    <i class="fas fa-calendar-alt"></i> Date of Birth: <strong>1990-01-01</strong>
                </div>
                <small style="color: #6b7280;">Use these credentials to test the login</small>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Form submission with loading animation
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const btn = document.getElementById('loginBtn');
            btn.classList.add('loading');
            btn.innerHTML = '<i class="fas fa-spinner"></i> <span>Logging in...</span>';
        });

        // Add input validation with green theme
        const inputs = document.querySelectorAll('.input-group input');
        inputs.forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.style.transform = 'translateX(5px)';
            });
            
            input.addEventListener('blur', function() {
                this.parentElement.style.transform = 'translateX(0)';
            });
        });

        // Auto-hide alerts after 5 seconds
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.transition = 'opacity 0.5s';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);

        // Add placeholder text for date input
        const dateInput = document.querySelector('input[type="date"]');
        if(dateInput) {
            dateInput.addEventListener('focus', function() {
                this.placeholder = 'YYYY-MM-DD';
            });
            dateInput.addEventListener('blur', function() {
                this.placeholder = '';
            });
        }
    </script>
</body>
</html>