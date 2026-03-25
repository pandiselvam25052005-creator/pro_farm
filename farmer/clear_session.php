<?php
// farmer/clear_session.php
session_start();
header('Content-Type: application/json');

// Clear all session variables
$_SESSION = array();

// Delete session cookie
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// Delete all custom cookies
$cookie_names = ['remember_token', 'user_id', 'username', 'user_type', 'farmer_id', 'farm_name'];
foreach ($cookie_names as $cookie_name) {
    if (isset($_COOKIE[$cookie_name])) {
        setcookie($cookie_name, '', time() - 3600, '/');
        setcookie($cookie_name, '', time() - 3600, '/', '', false, true);
    }
}

// Destroy the session
session_destroy();

echo json_encode(['success' => true, 'message' => 'All cookies and session cleared successfully']);
?>