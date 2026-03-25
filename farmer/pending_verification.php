<?php
// farmer/pending_verification.php
session_start();
include_once "../database/db.php";

// Check if farmer is logged in
if(!isset($_SESSION['farmer_id'])) {
    header("Location: ../login.php");
    exit;
}

$farmer_id = $_SESSION['farmer_id'];

// Fixed: Changed 'id' to 'farmer_id'
$query = "SELECT is_verified, rejection_reason, farm_name, username, farm_phone, created_at FROM farmers WHERE farmer_id = ?";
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

// If already verified, redirect to dashboard immediately
if($farmer['is_verified'] == 1) {
    header("Location: farmer_dashboard.php");
    exit;
}

// If rejected, redirect to rejection page
if($farmer['is_verified'] == 2) {
    header("Location: verification_rejected.php");
    exit;
}

// Get rejection message if any
$rejection_message = isset($farmer['rejection_reason']) && !empty($farmer['rejection_reason']) ? $farmer['rejection_reason'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pending Verification - FarmCare</title>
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

        .pending-card {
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
            background: #fff3e0;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 25px;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% {
                transform: scale(1);
                box-shadow: 0 0 0 0 rgba(255, 152, 0, 0.4);
            }
            70% {
                transform: scale(1.05);
                box-shadow: 0 0 0 10px rgba(255, 152, 0, 0);
            }
            100% {
                transform: scale(1);
                box-shadow: 0 0 0 0 rgba(255, 152, 0, 0);
            }
        }

        .status-icon i {
            font-size: 50px;
            color: #ff9800;
        }

        .pending-card h2 {
            color: #2e7d32;
            margin-bottom: 15px;
            font-size: 28px;
        }

        .pending-card p {
            color: #666;
            line-height: 1.6;
            margin-bottom: 15px;
        }

        .info-box {
            background: #e8f5e9;
            border-left: 4px solid #2e7d32;
            padding: 15px;
            border-radius: 10px;
            margin: 20px 0;
            text-align: left;
        }

        .info-box i {
            color: #2e7d32;
            margin-right: 10px;
        }

        .status-badge {
            display: inline-block;
            padding: 8px 20px;
            border-radius: 50px;
            font-size: 14px;
            font-weight: 600;
            margin: 15px 0;
            background: #fff3e0;
            color: #ff9800;
        }

        .progress-bar-container {
            background: #e0e0e0;
            border-radius: 10px;
            height: 8px;
            margin: 20px 0;
            overflow: hidden;
        }

        .progress-bar {
            background: linear-gradient(90deg, #ff9800, #ffc107);
            height: 100%;
            width: 0%;
            border-radius: 10px;
            transition: width 0.5s ease;
            animation: progress 3s ease-in-out infinite;
        }

        @keyframes progress {
            0% { width: 0%; }
            50% { width: 70%; }
            100% { width: 0%; }
        }

        .btn-logout, .btn-refresh, .btn-clear-cookies {
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: all 0.3s ease;
            margin: 5px;
        }

        .btn-logout {
            background: #dc2626;
            color: white;
        }

        .btn-logout:hover {
            background: #b91c1c;
            transform: translateY(-2px);
        }

        .btn-refresh {
            background: #2e7d32;
            color: white;
        }

        .btn-refresh:hover {
            background: #1b5e20;
            transform: translateY(-2px);
        }
        
        .btn-clear-cookies {
            background: #f57c00;
            color: white;
        }
        
        .btn-clear-cookies:hover {
            background: #ef6c00;
            transform: translateY(-2px);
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

        .status-message {
            margin-top: 10px;
            font-size: 12px;
            color: #666;
        }

        .status-message i {
            margin-right: 5px;
        }

        .auto-redirect-note {
            background: #e3f2fd;
            padding: 10px;
            border-radius: 8px;
            margin-top: 15px;
            font-size: 12px;
            color: #1976d2;
        }
        
        .cookie-warning {
            background: #ffebee;
            padding: 10px;
            border-radius: 8px;
            margin-top: 10px;
            font-size: 12px;
            color: #f44336;
            display: none;
        }
        
        .cookie-warning.show {
            display: block;
        }

        @media (max-width: 480px) {
            .pending-card {
                padding: 25px;
            }
            .pending-card h2 {
                font-size: 24px;
            }
            
            .btn-logout, .btn-refresh, .btn-clear-cookies {
                width: 100%;
                margin: 5px 0;
            }
        }
    </style>
</head>
<body>
    <div class="pending-card">
        <div class="status-icon">
            <i class="fas fa-clock"></i>
        </div>
        
        <h2>Account Pending Verification</h2>
        
        <div class="status-badge">
            <i class="fas fa-hourglass-half"></i> Verification in Progress
        </div>
        
        <div class="progress-bar-container">
            <div class="progress-bar"></div>
        </div>
        
        <p>Thank you for registering as a farmer with FarmCare!</p>
        <p>Our admin team is reviewing your application. This process typically takes <strong>24-48 hours</strong>.</p>
        
        <div class="info-box">
            <i class="fas fa-info-circle"></i>
            <strong>What happens next?</strong><br>
            • Admin will verify your documents<br>
            • You'll be automatically redirected to your dashboard once verified<br>
            • You can start listing your products and connect with customers<br>
            • Check your email for verification updates
        </div>
        
        <div class="farmer-details">
            <h3><i class="fas fa-tractor"></i> Your Registration Details</h3>
            <div class="detail-row">
                <span class="detail-label">Farm Name:</span>
                <span class="detail-value"><?php echo htmlspecialchars($farmer['farm_name'] ?? 'N/A'); ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Username:</span>
                <span class="detail-value"><?php echo htmlspecialchars($farmer['username'] ?? 'N/A'); ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Phone:</span>
                <span class="detail-value"><?php echo htmlspecialchars($farmer['farm_phone'] ?? 'N/A'); ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Registered On:</span>
                <span class="detail-value"><?php echo isset($farmer['created_at']) ? date('d M Y, h:i A', strtotime($farmer['created_at'])) : 'N/A'; ?></span>
            </div>
        </div>
        
        <div style="margin: 20px 0;">
            <button onclick="checkStatus()" class="btn-refresh">
                <i class="fas fa-sync-alt"></i> Check Status
            </button>
            <button onclick="location.reload()" class="btn-refresh">
                <i class="fas fa-redo"></i> Refresh Page
            </button>
            <button onclick="clearAllCookies()" class="btn-clear-cookies">
                <i class="fas fa-trash-alt"></i> Clear Cookies
            </button>
        </div>
        
        <div id="status-message" class="status-message">
            <i class="fas fa-info-circle"></i> Auto-checking every 30 seconds...
        </div>
        
        <div id="cookie-warning" class="cookie-warning">
            <i class="fas fa-exclamation-triangle"></i> Cookies cleared successfully!
        </div>
        
        <div class="auto-redirect-note">
            <i class="fas fa-magic"></i> Once verified, you'll be automatically redirected to your dashboard!
        </div>
        
        <form action="../logout.php" method="POST" style="margin-top: 20px;">
            <button type="submit" class="btn-logout">
                <i class="fas fa-sign-out-alt"></i> Logout
            </button>
        </form>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        let checkInterval;
        let isRedirecting = false;
        
        function checkStatus() {
            if(isRedirecting) return;
            
            $('#status-message').html('<i class="fas fa-spinner fa-spin"></i> Checking verification status...');
            
            $.ajax({
                url: 'check_verification_status.php',
                type: 'GET',
                dataType: 'json',
                success: function(response) {
                    if(response.status === 'verified') {
                        isRedirecting = true;
                        $('#status-message').html('<i class="fas fa-check-circle" style="color: #2e7d32;"></i> Account verified! Redirecting to dashboard...');
                        
                        $('.status-badge').removeClass('status-pending').addClass('status-approved').html('<i class="fas fa-check-circle"></i> Account Verified!');
                        $('.progress-bar').css('animation', 'none').css('width', '100%').css('background', '#4caf50');
                        
                        setTimeout(function() {
                            window.location.href = 'farmer_dashboard.php';
                        }, 2000);
                        
                    } else if(response.status === 'rejected') {
                        $('#status-message').html('<i class="fas fa-times-circle" style="color: #f44336;"></i> Verification rejected: ' + (response.reason || 'Please contact admin'));
                        
                        setTimeout(function() {
                            window.location.href = 'verification_rejected.php';
                        }, 3000);
                        
                    } else if(response.status === 'pending') {
                        $('#status-message').html('<i class="fas fa-hourglass-half"></i> Still pending. Auto-checking every 30 seconds...');
                        
                    } else {
                        $('#status-message').html('<i class="fas fa-exclamation-circle" style="color: #f44336;"></i> ' + (response.message || 'Error checking status'));
                    }
                },
                error: function(xhr, status, error) {
                    $('#status-message').html('<i class="fas fa-exclamation-circle" style="color: #f44336;"></i> Error checking status. Will retry soon...');
                    console.error('AJAX Error:', error);
                }
            });
        }
        
        // Function to clear all cookies
        function clearAllCookies() {
            // Clear cookies using JavaScript
            document.cookie.split(";").forEach(function(c) {
                document.cookie = c.replace(/^ +/, "").replace(/=.*/, "=;expires=" + new Date().toUTCString() + ";path=/");
                document.cookie = c.replace(/^ +/, "").replace(/=.*/, "=;expires=" + new Date().toUTCString() + ";path=/;domain=" + window.location.hostname);
            });
            
            // Clear PHP session via AJAX
            $.ajax({
                url: 'clear_cookies.php',
                type: 'POST',
                success: function(response) {
                    $('#cookie-warning').addClass('show');
                    setTimeout(function() {
                        $('#cookie-warning').removeClass('show');
                    }, 3000);
                    
                    // Optional: Redirect after clearing cookies
                    // window.location.href = '../login.php';
                },
                error: function() {
                    alert('Error clearing cookies. Please try again.');
                }
            });
        }
        
        $(document).ready(function() {
            setTimeout(checkStatus, 1000);
            checkInterval = setInterval(checkStatus, 30000);
        });
        
        $(window).on('beforeunload', function() {
            if(checkInterval) {
                clearInterval(checkInterval);
            }
        });
        
        document.addEventListener('visibilitychange', function() {
            if (!document.hidden) {
                checkStatus();
            }
        });
    </script>
</body>
</html>