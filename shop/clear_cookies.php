<?php
// clear_cookies.php - Standalone cookie cleaner
session_start();

// Function to delete all cookies
function deleteAllCookies() {
    if (isset($_SERVER['HTTP_COOKIE'])) {
        $cookies = explode(';', $_SERVER['HTTP_COOKIE']);
        foreach($cookies as $cookie) {
            $parts = explode('=', $cookie);
            $name = trim($parts[0]);
            // Delete from all possible paths
            setcookie($name, '', time()-3600, '/');
            setcookie($name, '', time()-3600, '/'.basename(dirname(__FILE__)));
            setcookie($name, '', time()-3600, '/shop/');
            setcookie($name, '', time()-3600, '/admin/');
        }
    }
}

// Destroy session
$_SESSION = array();
session_destroy();

// Delete all cookies
deleteAllCookies();

// Also clear via JavaScript
?>
<!DOCTYPE html>
<html>
<head>
    <title>Clearing Cookies...</title>
    <meta http-equiv="refresh" content="2;url=login.php">
    <style>
        body {
            font-family: Arial, sans-serif;
            text-align: center;
            padding: 50px;
            background: #f1f3f6;
        }
        .message {
            background: white;
            padding: 30px;
            border-radius: 10px;
            max-width: 500px;
            margin: 0 auto;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .success {
            color: #2e7d32;
            font-size: 18px;
            margin: 20px 0;
        }
        .spinner {
            border: 3px solid #f3f3f3;
            border-top: 3px solid #2e7d32;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 20px auto;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="message">
        <h2>Clearing Cookies and Session Data</h2>
        <div class="spinner"></div>
        <div class="success">✓ Cookies cleared successfully!</div>
        <p>Redirecting to login page...</p>
    </div>

    <script>
        // Clear all client-side storage
        sessionStorage.clear();
        localStorage.clear();
        
        // Delete all cookies via JavaScript
        var cookies = document.cookie.split(";");
        for (var i = 0; i < cookies.length; i++) {
            var cookie = cookies[i];
            var eqPos = cookie.indexOf("=");
            var name = eqPos > -1 ? cookie.substr(0, eqPos) : cookie;
            document.cookie = name + "=;expires=Thu, 01 Jan 1970 00:00:00 GMT;path=/";
        }
        
        console.log("All cookies cleared!");
    </script>
</body>
</html>