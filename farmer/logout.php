<?php
// logout.php - Enhanced with cookie clearing
session_start();

// Clear all session variables
$_SESSION = array();

// Delete session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Delete all custom cookies
$cookies_to_clear = ['remember_token', 'user_id', 'username', 'user_type', 'farmer_id', 'farm_name', 'PHPSESSID'];
foreach ($cookies_to_clear as $cookie) {
    if (isset($_COOKIE[$cookie])) {
        setcookie($cookie, '', time() - 3600, '/');
        setcookie($cookie, '', time() - 3600, '/', '', false, true);
    }
}

// Destroy session
session_destroy();

// Redirect with JavaScript to clear client-side cookies
echo '<!DOCTYPE html>
<html>
<head>
    <title>Logging Out...</title>
    <script>
        // Clear all client-side cookies
        document.cookie.split(";").forEach(function(c) {
            document.cookie = c.replace(/^ +/, "").replace(/=.*/, "=;expires=" + new Date().toUTCString() + ";path=/");
        });
        
        // Clear localStorage and sessionStorage
        localStorage.clear();
        sessionStorage.clear();
        
        // Redirect to login
        window.location.href = "login.php";
    </script>
</head>
<body>
    <p>Logging out...</p>
</body>
</html>';
exit;
?>