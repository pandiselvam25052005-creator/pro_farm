<?php
session_start();
include_once "../database/db.php";

header('Content-Type: application/json');

if(!isset($_SESSION['farmer_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Not logged in']);
    exit;
}

$farmer_id = $_SESSION['farmer_id'];

$query = "SELECT is_verified, rejection_reason FROM farmers WHERE farmer_id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $farmer_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$farmer = mysqli_fetch_assoc($result);

if($farmer['is_verified'] == 1) {
    echo json_encode(['status' => 'verified']);
} elseif($farmer['is_verified'] == 2) {
    echo json_encode(['status' => 'rejected', 'reason' => $farmer['rejection_reason']]);
} else {
    echo json_encode(['status' => 'pending']);
}
?>