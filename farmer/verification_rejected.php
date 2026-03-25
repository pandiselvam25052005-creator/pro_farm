<?php
// farmer/verification_rejected.php
session_start();
include_once "../database/db.php";

// Check if farmer is logged in
if(!isset($_SESSION['farmer_id'])) {
    header("Location: ../login.php");
    exit;
}

$farmer_id = $_SESSION['farmer_id'];

// IMPORTANT: Added is_verified to the SELECT query
$query = "SELECT is_verified, rejection_reason, farm_name, username, farm_phone, email FROM farmers WHERE farmer_id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $farmer_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// Check if farmer exists
if(mysqli_num_rows($result) == 0) {
    session_destroy();
    header("Location: ../login.php");
    exit;
}

$farmer = mysqli_fetch_assoc($result);

// IMPORTANT: Fixed the redirect logic - only redirect if not rejected
// If farmer is pending (0), redirect to pending page
if($farmer['is_verified'] == 0) {
    header("Location: pending_verification.php");
    exit;
} 
// If farmer is verified (1), redirect to dashboard
elseif($farmer['is_verified'] == 1) {
    header("Location: farmer_dashboard.php");
    exit;
}
// If farmer is rejected (2), stay on this page (no redirect)

// If we've reached here, farmer is rejected (is_verified == 2)
// Continue displaying the page
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verification Rejected - FarmCare</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #1a472a, #2e7d32);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            position: relative;
        }

        body::before {
            content: '';
            position: absolute;
            width: 100%;
            height: 100%;
            background-image: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><path fill="rgba(255,255,255,0.05)" d="M50 0 L61.8 19.1 L85.4 23.6 L70.7 42.5 L73.8 66.4 L50 60 L26.2 66.4 L29.3 42.5 L14.6 23.6 L38.2 19.1 L50 0z"/></svg>');
            background-size: 60px;
            opacity: 0.1;
            animation: rotate 20s linear infinite;
        }

        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .rejected-card {
            background: white;
            padding: 40px;
            border-radius: 20px;
            text-align: center;
            max-width: 550px;
            width: 100%;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            animation: slideUp 0.5s ease;
            position: relative;
            z-index: 1;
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

        .status-icon {
            width: 100px;
            height: 100px;
            background: #ffebee;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 25px;
            animation: shake 0.5s ease;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-10px); }
            75% { transform: translateX(10px); }
        }

        .status-icon i {
            font-size: 50px;
            color: #f44336;
        }

        .rejected-card h2 {
            color: #f44336;
            margin-bottom: 15px;
            font-size: 28px;
        }

        .rejected-card p {
            color: #666;
            line-height: 1.6;
            margin-bottom: 15px;
        }

        .rejection-reason {
            background: #ffebee;
            padding: 20px;
            border-radius: 10px;
            margin: 20px 0;
            text-align: left;
            border-left: 4px solid #f44336;
        }

        .rejection-reason strong {
            color: #f44336;
            display: block;
            margin-bottom: 10px;
            font-size: 16px;
        }

        .rejection-reason i {
            font-size: 16px;
            margin-right: 5px;
        }

        .rejection-text {
            color: #333;
            line-height: 1.5;
            word-wrap: break-word;
        }

        .info-box {
            background: #fff3e0;
            border-left: 4px solid #ff9800;
            padding: 15px;
            border-radius: 10px;
            margin: 20px 0;
            text-align: left;
        }

        .info-box i {
            color: #ff9800;
            margin-right: 10px;
        }

        .contact-info {
            background: #e3f2fd;
            padding: 15px;
            border-radius: 10px;
            margin: 20px 0;
            text-align: left;
        }

        .contact-info p {
            margin-bottom: 8px;
            font-size: 14px;
        }

        .contact-info i {
            color: #1976d2;
            margin-right: 8px;
            width: 20px;
        }

        .farmer-details {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            margin: 20px 0;
            text-align: left;
        }

        .farmer-details h3 {
            color: #2e7d32;
            margin-bottom: 10px;
            font-size: 18px;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #e0e0e0;
        }

        .detail-label {
            font-weight: 600;
            color: #555;
        }

        .detail-value {
            color: #333;
        }

        .btn {
            display: inline-block;
            padding: 12px 30px;
            margin: 10px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: #2e7d32;
            color: white;
        }

        .btn-primary:hover {
            background: #1b5e20;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(46,125,50,0.3);
        }

        .btn-secondary {
            background: #757575;
            color: white;
        }

        .btn-secondary:hover {
            background: #5d5d5d;
            transform: translateY(-2px);
        }

        .btn-danger {
            background: #f44336;
            color: white;
        }

        .btn-danger:hover {
            background: #d32f2f;
            transform: translateY(-2px);
        }

        .btn i {
            margin-right: 8px;
        }

        .cookie-warning {
            background: #4caf50;
            color: white;
            padding: 12px;
            border-radius: 8px;
            margin-top: 15px;
            display: none;
            animation: fadeIn 0.5s ease;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .cookie-warning.show {
            display: block;
        }

        @media (max-width: 480px) {
            .rejected-card {
                padding: 25px;
            }
            .rejected-card h2 {
                font-size: 24px;
            }
            
            .btn {
                display: block;
                margin: 10px auto;
                width: 100%;
            }
            
            .detail-row {
                flex-direction: column;
            }
            
            .detail-label {
                margin-bottom: 5px;
            }
        }
    </style>
</head>
<body>
    <div class="rejected-card">
        <div class="status-icon">
            <i class="fas fa-times-circle"></i>
        </div>
        
        <h2>Verification Rejected</h2>
        <p>We're sorry, but your farmer registration has been rejected by the admin.</p>
        
        <?php if(isset($farmer['rejection_reason']) && !empty($farmer['rejection_reason'])): ?>
        <div class="rejection-reason">
            <strong><i class="fas fa-info-circle"></i> Reason for Rejection:</strong>
            <div class="rejection-text"><?php echo htmlspecialchars($farmer['rejection_reason']); ?></div>
        </div>
        <?php endif; ?>
        
        <div class="info-box">
            <i class="fas fa-lightbulb"></i>
            <strong>What can you do?</strong><br>
            • Review the rejection reason above<br>
            • Correct the issues mentioned<br>
            • Register again with accurate information<br>
            • Contact support if you need assistance
        </div>
        
        <div class="farmer-details">
            <h3><i class="fas fa-tractor"></i> Your Information</h3>
            <div class="detail-row">
                <span class="detail-label">Farm Name:</span>
                <span class="detail-value"><?php echo htmlspecialchars($farmer['farm_name'] ?? 'N/A'); ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Username:</span>
                <span class="detail-value"><?php echo htmlspecialchars($farmer['username'] ?? 'N/A'); ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Email:</span>
                <span class="detail-value"><?php echo htmlspecialchars($farmer['email'] ?? 'N/A'); ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Phone:</span>
                <span class="detail-value"><?php echo htmlspecialchars($farmer['farm_phone'] ?? 'N/A'); ?></span>
            </div>
        </div>
        
        <div class="contact-info">
            <p><i class="fas fa-envelope"></i> Need help? Contact us at: <strong>support@farmcare.com</strong></p>
            <p><i class="fas fa-phone"></i> Call us: <strong>+91 12345 67890</strong></p>
            <p><i class="fas fa-clock"></i> Support Hours: Mon-Fri, 9:00 AM - 6:00 PM</p>
        </div>
        
        <div style="margin: 20px 0;">
            <a href="register.php" class="btn btn-primary">
                <i class="fas fa-redo"></i> Register Again
            </a>
            <button onclick="clearCookiesAndLogout()" class="btn btn-danger">
                <i class="fas fa-trash-alt"></i> Clear Cookies & Logout
            </button>
            <a href="../logout.php" class="btn btn-secondary">
                <i class="fas fa-sign-out-alt"></i> Logout Only
            </a>
        </div>
        
        <div id="cookie-warning" class="cookie-warning">
            <i class="fas fa-check-circle"></i> Cookies cleared successfully! Redirecting...
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        // Function to clear all cookies
        function clearAllCookies() {
            // Get all cookies
            var cookies = document.cookie.split(";");
            
            // Loop through each cookie and delete it
            for (var i = 0; i < cookies.length; i++) {
                var cookie = cookies[i];
                var eqPos = cookie.indexOf("=");
                var name = eqPos > -1 ? cookie.substr(0, eqPos) : cookie;
                
                // Remove leading space if present
                name = name.replace(/^ /, '');
                
                // Delete the cookie by setting expiration to past date
                document.cookie = name + "=;expires=Thu, 01 Jan 1970 00:00:00 GMT;path=/";
                document.cookie = name + "=;expires=Thu, 01 Jan 1970 00:00:00 GMT;path=/;domain=" + window.location.hostname;
                document.cookie = name + "=;expires=Thu, 01 Jan 1970 00:00:00 GMT;path=/;domain=." + window.location.hostname;
            }
            
            // Clear localStorage
            localStorage.clear();
            
            // Clear sessionStorage
            sessionStorage.clear();
            
            console.log('All cookies cleared');
            return true;
        }
        
        // Function to clear cookies and logout
        function clearCookiesAndLogout() {
            if(confirm('Are you sure you want to clear all cookies and logout? This will remove all saved login information.')) {
                // Show loading message
                $('#cookie-warning').html('<i class="fas fa-spinner fa-spin"></i> Clearing cookies...').addClass('show');
                
                // Clear all cookies
                clearAllCookies();
                
                // Make AJAX request to clear server-side session
                $.ajax({
                    url: 'clear_session.php',
                    type: 'POST',
                    dataType: 'json',
                    success: function(response) {
                        $('#cookie-warning').html('<i class="fas fa-check-circle"></i> ' + response.message).addClass('show');
                        
                        setTimeout(function() {
                            // Redirect to login page
                            window.location.href = '../login.php';
                        }, 2000);
                    },
                    error: function() {
                        $('#cookie-warning').html('<i class="fas fa-check-circle"></i> Cookies cleared! Redirecting...').addClass('show');
                        
                        setTimeout(function() {
                            window.location.href = '../login.php';
                        }, 2000);
                    }
                });
            }
        }
    </script>
</body>
</html>