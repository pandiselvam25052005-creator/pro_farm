<?php
session_start();
include "../database/db.php";

// If already logged in, redirect to dashboard
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header("Location: admin_dashboard.php");
    exit;
}

if (isset($_POST['login'])) {
    $admin_id = mysqli_real_escape_string($conn, $_POST['admin_id']);
    $dob = $_POST['dob'];

    $sql = "SELECT * FROM admin 
            WHERE admin_id='$admin_id' 
            AND dob='$dob'";

    $result = mysqli_query($conn, $sql);

    if ($result && mysqli_num_rows($result) === 1) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_id'] = $admin_id;
        header("Location: admin_dashboard.php");
        exit;
    } else {
        $error = "Invalid Admin ID or Date of Birth";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Admin Login - SmartFarm</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', 'Segoe UI', system-ui, sans-serif;
        }

        :root {
            --primary: #2e7d32;
            --primary-dark: #1b5e20;
            --primary-light: #4caf50;
            --accent: #ff9800;
            --danger: #f44336;
            --success: #4caf50;
            --text-dark: #1e293b;
            --text-light: #64748b;
            --white: #fff;
            --gray-bg: #f8fafc;
            --border: #e2e8f0;
            --shadow: 0 25px 50px rgba(0,0,0,0.25);
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.1);
            --radius: 20px;
        }

        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #1e3a5f 0%, #0f172a 100%);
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

        .login-container {
            width: 100%;
            max-width: 450px;
            position: relative;
            z-index: 1;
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

        .login-card {
            background: var(--white);
            border-radius: var(--radius);
            padding: 45px 40px;
            box-shadow: var(--shadow);
            position: relative;
            overflow: hidden;
        }

        .login-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, var(--primary), var(--primary-light), var(--accent));
        }

        .login-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .logo {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 36px;
            color: white;
            box-shadow: 0 10px 25px rgba(46,125,50,0.3);
            transition: all 0.3s ease;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% {
                transform: scale(1);
                box-shadow: 0 10px 25px rgba(46,125,50,0.3);
            }
            50% {
                transform: scale(1.05);
                box-shadow: 0 15px 35px rgba(46,125,50,0.4);
            }
        }

        .login-header h1 {
            font-size: 28px;
            color: var(--text-dark);
            margin-bottom: 8px;
            font-weight: 700;
        }

        .login-header p {
            color: var(--text-light);
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--text-dark);
            font-size: 14px;
        }

        .form-group label i {
            color: var(--primary);
            margin-right: 6px;
        }

        .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-wrapper i.input-icon {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-light);
            font-size: 18px;
            transition: all 0.3s;
        }

        .input-wrapper input {
            width: 100%;
            padding: 14px 16px 14px 48px;
            border: 2px solid var(--border);
            border-radius: 12px;
            font-size: 15px;
            transition: all 0.3s ease;
            background: var(--gray-bg);
        }

        .input-wrapper input:focus {
            outline: none;
            border-color: var(--primary);
            background: var(--white);
            box-shadow: 0 0 0 3px rgba(46,125,50,0.1);
        }

        .input-wrapper input:focus + i.input-icon {
            color: var(--primary);
        }

        .input-wrapper input::placeholder {
            color: #94a3b8;
        }

        /* Date input specific styling */
        input[type="date"] {
            color: var(--text-dark);
            cursor: pointer;
        }

        input[type="date"]::-webkit-calendar-picker-indicator {
            cursor: pointer;
            filter: invert(0.4);
            transition: all 0.3s;
        }

        input[type="date"]:focus::-webkit-calendar-picker-indicator {
            filter: invert(0.3);
        }

        .btn-login {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .btn-login:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(46,125,50,0.4);
        }

        .error-message {
            background: #fef2f2;
            color: var(--danger);
            padding: 14px 16px;
            border-radius: 12px;
            margin-bottom: 25px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 12px;
            border-left: 4px solid var(--danger);
            animation: shake 0.5s ease;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }

        .login-footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 25px;
            border-top: 1px solid var(--border);
        }

        .back-home {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--text-light);
            font-size: 13px;
            transition: all 0.3s;
        }

        .back-home a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.3s;
        }

        .back-home a:hover {
            color: var(--accent);
            transform: translateX(-3px);
        }

        /* Admin Info Note */
        .admin-note {
            margin-top: 20px;
            padding: 12px;
            background: #fef9e7;
            border-radius: 10px;
            text-align: center;
            font-size: 12px;
            color: var(--text-light);
            border: 1px solid #ffe0b5;
        }

        .admin-note i {
            color: var(--accent);
            margin-right: 5px;
        }

        @media (max-width: 480px) {
            .login-card {
                padding: 35px 25px;
            }

            .logo {
                width: 70px;
                height: 70px;
                font-size: 32px;
            }

            .login-header h1 {
                font-size: 24px;
            }

            .btn-login {
                padding: 13px;
                font-size: 15px;
            }

            .input-wrapper input {
                padding: 12px 16px 12px 44px;
                font-size: 14px;
            }

            .input-wrapper i.input-icon {
                font-size: 16px;
                left: 14px;
            }
        }
    </style>
</head>
<body>

<div class="login-container">
    <div class="login-card">
        <div class="login-header">
            <div class="logo">
                <i class='bx bxs-leaf'></i>
            </div>
            <h1>Admin Login</h1>
            <p>Enter your credentials to access the dashboard</p>
        </div>

        <?php if (isset($error)): ?>
            <div class="error-message">
                <i class='bx bx-error-circle'></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>
                    <i class='bx bx-user'></i> Admin ID
                </label>
                <div class="input-wrapper">
                    <i class='bx bx-id-card input-icon'></i>
                    <input type="text" 
                           name="admin_id" 
                           id="admin_id"
                           placeholder="Enter your Admin ID" 
                           required
                           value="<?php echo isset($_POST['admin_id']) ? htmlspecialchars($_POST['admin_id']) : ''; ?>">
                </div>
            </div>

            <div class="form-group">
                <label>
                    <i class='bx bx-calendar'></i> Date of Birth
                </label>
                <div class="input-wrapper">
                    <i class='bx bx-calendar-alt input-icon'></i>
                    <input type="date" 
                           name="dob" 
                           id="dob"
                           required>
                </div>
            </div>

            <button type="submit" name="login" class="btn-login">
                <i class='bx bx-log-in'></i> Sign In
            </button>
        </form>

        <div class="login-footer">
            <div class="back-home">
                <i class='bx bx-home'></i>
                <a href="../index.php">Back to Home</a>
            </div>
            <div class="admin-note">
                <i class='bx bx-info-circle'></i>
                For security, admin login requires Admin ID and Date of Birth
            </div>
        </div>
    </div>
</div>

<script>
    // Auto-hide error message after 5 seconds
    setTimeout(() => {
        const errorMessage = document.querySelector('.error-message');
        if (errorMessage) {
            errorMessage.style.transition = 'opacity 0.5s';
            errorMessage.style.opacity = '0';
            setTimeout(() => errorMessage.remove(), 500);
        }
    }, 5000);

    // Add focus effects
    document.querySelectorAll('.input-wrapper input').forEach(input => {
        input.addEventListener('focus', function() {
            this.parentElement.style.transform = 'scale(1.02)';
            this.parentElement.style.transition = 'transform 0.2s';
        });
        
        input.addEventListener('blur', function() {
            this.parentElement.style.transform = 'scale(1)';
        });
    });

    // Set max date for DOB to ensure it's not future date
    const dobInput = document.getElementById('dob');
    if (dobInput) {
        const today = new Date();
        const maxDate = new Date(today.getFullYear() - 18, today.getMonth(), today.getDate());
        dobInput.max = maxDate.toISOString().split('T')[0];
    }
</script>

</body>
</html>