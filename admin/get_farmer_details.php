<?php
session_start();
include_once "../database/db.php";

header('Content-Type: application/json');

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$farmer_id = isset($_GET['farmer_id']) ? intval($_GET['farmer_id']) : 0;

if (!$farmer_id) {
    echo json_encode(['error' => 'Invalid farmer ID']);
    exit;
}

$query = "SELECT farmer_id, farm_name, farm_phone, farm_city, farm_state, email, is_verified 
          FROM farmers WHERE farmer_id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $farmer_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if ($farmer = mysqli_fetch_assoc($result)) {
    echo json_encode([
        'success' => true,
        'farmer_id' => $farmer['farmer_id'],
        'farm_name' => $farmer['farm_name'],
        'farm_phone' => $farmer['farm_phone'],
        'farm_city' => $farmer['farm_city'],
        'farm_state' => $farmer['farm_state'],
        'email' => $farmer['email'],
        'is_verified' => $farmer['is_verified']
    ]);
} else {
    echo json_encode(['error' => 'Farmer not found']);
}
?>