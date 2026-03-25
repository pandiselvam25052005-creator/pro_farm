<?php
// logout.php - Universal Logout for all user types
session_start();

// Store user type for logging if needed
$user_type = isset($_SESSION['user_type']) ? $_SESSION['user_type'] : 'unknown';

// Clear all session variables
$_SESSION = array();

// Destroy the session cookie
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time()-3600, '/');
}

// Destroy the session
session_destroy();

// Optional: Add a logout timestamp or log the logout event
// You can add logging functionality here if needed

// Redirect to home page with logout success message
header("Location: index.php?loggedout=success");
exit;
?>