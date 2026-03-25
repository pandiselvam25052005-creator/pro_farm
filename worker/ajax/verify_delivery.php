<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

include "../../database/db.php";

header('Content-Type: application/json');

// Check if worker is logged in
if(!isset($_SESSION['worker_id'])){
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$worker_id = (int)$_SESSION['worker_id'];
$order_id = isset($_POST['order_id']) ? (int)$_POST['order_id'] : 0;
$entered_code = isset($_POST['code']) ? mysqli_real_escape_string($conn, $_POST['code']) : '';

if($order_id == 0){
    echo json_encode(['success' => false, 'message' => 'Invalid order ID']);
    exit;
}

if(empty($entered_code)){
    echo json_encode(['success' => false, 'message' => 'Please enter verification code']);
    exit;
}

// Check if worker has an active task for this order
$task_check = mysqli_query($conn, "SELECT * FROM worker_tasks 
                                   WHERE worker_id = $worker_id 
                                   AND order_id = $order_id 
                                   AND status = 'in_progress'");

if(!$task_check || mysqli_num_rows($task_check) == 0){
    echo json_encode(['success' => false, 'message' => 'No active delivery task found for this order']);
    exit;
}

$task = mysqli_fetch_assoc($task_check);

// Get verification code from database
$verification_query = mysqli_query($conn, "SELECT * FROM delivery_verification WHERE order_id = $order_id");
if(!$verification_query || mysqli_num_rows($verification_query) == 0){
    echo json_encode(['success' => false, 'message' => 'No verification code found for this order']);
    exit;
}

$verification = mysqli_fetch_assoc($verification_query);

// Verify the code
if($verification['verification_code'] === $entered_code){
    // Update verification status
    $update_verification = "UPDATE delivery_verification 
                            SET status = 'verified', verified_by = $worker_id, verified_at = NOW() 
                            WHERE order_id = $order_id";
    mysqli_query($conn, $update_verification);
    
    // Update task status
    $update_task = "UPDATE worker_tasks 
                    SET status = 'completed', completed_at = NOW() 
                    WHERE id = {$task['id']}";
    mysqli_query($conn, $update_task);
    
    // Update order status
    $update_order = "UPDATE orders 
                     SET order_status = 'delivered', actual_delivery_date = NOW() 
                     WHERE order_id = $order_id";
    mysqli_query($conn, $update_order);
    
    // Add notification
    $notif_query = "INSERT INTO worker_notifications (worker_id, notification_type, title, message) 
                    VALUES ($worker_id, 'delivery', 'Delivery Completed', 
                            'You have successfully delivered Order #{$task['order_id']}. Verification code matched!')";
    mysqli_query($conn, $notif_query);
    
    echo json_encode(['success' => true, 'message' => 'Delivery verified successfully!']);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid verification code. Please check and try again.']);
}
?>