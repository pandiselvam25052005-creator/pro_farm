<?php
// admin/get_record.php
session_start();
include_once "../database/db.php";

header('Content-Type: application/json');

// Check admin login
if(!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$table = isset($_GET['table']) ? $_GET['table'] : '';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if(empty($table) || $id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit;
}

$response = ['success' => false];

if($table == 'crop') {
    $query = "SELECT * FROM crop_production WHERE crop_id = $id";
    $result = mysqli_query($conn, $query);
    if($row = mysqli_fetch_assoc($result)) {
        $response = ['success' => true];
        $response = array_merge($response, $row);
    } else {
        $response['message'] = 'Record not found';
    }
}
elseif($table == 'livestock') {
    $query = "SELECT * FROM livestock_management WHERE livestock_id = $id";
    $result = mysqli_query($conn, $query);
    if($row = mysqli_fetch_assoc($result)) {
        $response = ['success' => true];
        $response = array_merge($response, $row);
    } else {
        $response['message'] = 'Record not found';
    }
}
elseif($table == 'fish') {
    $query = "SELECT * FROM fish_farming WHERE pond_id = $id";
    $result = mysqli_query($conn, $query);
    if($row = mysqli_fetch_assoc($result)) {
        $response = ['success' => true];
        $response = array_merge($response, $row);
    } else {
        $response['message'] = 'Record not found';
    }
}
elseif($table == 'recycling') {
    $query = "SELECT * FROM resource_recycling WHERE recycling_id = $id";
    $result = mysqli_query($conn, $query);
    if($row = mysqli_fetch_assoc($result)) {
        $response = ['success' => true];
        $response = array_merge($response, $row);
    } else {
        $response['message'] = 'Record not found';
    }
}

echo json_encode($response);
?>