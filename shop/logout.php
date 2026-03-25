<?php
// logout.php
session_start();  // Start session first
require_once "../database/db.php";  // Changed from "database/db.php" to "../database/db.php"

// Clear all session data
$_SESSION = array();

// Destroy the session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy the session
session_destroy();

// Redirect to login page
header("Location: login.php?loggedout=1");
exit;
?>