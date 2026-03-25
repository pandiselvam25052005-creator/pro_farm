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
$action = isset($_POST['action']) ? $_POST['action'] : '';
$task_id = isset($_POST['task_id']) ? (int)$_POST['task_id'] : 0;

$response = ['success' => false, 'message' => 'Invalid action'];

// Validate task belongs to worker
if($task_id > 0){
    $check_task = mysqli_query($conn, "SELECT * FROM worker_tasks WHERE id = $task_id AND worker_id = $worker_id");
    if(!$check_task || mysqli_num_rows($check_task) == 0){
        echo json_encode(['success' => false, 'message' => 'Task not found or not assigned to you']);
        exit;
    }
    $task = mysqli_fetch_assoc($check_task);
}

switch($action){
    case 'accept':
        if($task['status'] == 'assigned'){
            $query = "UPDATE worker_tasks SET status = 'accepted', accepted_at = NOW() WHERE id = $task_id";
            if(mysqli_query($conn, $query)){
                // Add notification
                $notif_query = "INSERT INTO worker_notifications (worker_id, notification_type, title, message) 
                                VALUES ($worker_id, 'task', 'Task Accepted', 'You have accepted the delivery task for Order #{$task['order_id']}')";
                mysqli_query($conn, $notif_query);
                $response = ['success' => true, 'message' => 'Task accepted successfully'];
            } else {
                $response = ['success' => false, 'message' => 'Database error: ' . mysqli_error($conn)];
            }
        } else {
            $response = ['success' => false, 'message' => 'Task cannot be accepted in current status'];
        }
        break;
        
    case 'start':
        if($task['status'] == 'accepted'){
            $query = "UPDATE worker_tasks SET status = 'in_progress', started_at = NOW() WHERE id = $task_id";
            if(mysqli_query($conn, $query)){
                // Add notification
                $notif_query = "INSERT INTO worker_notifications (worker_id, notification_type, title, message) 
                                VALUES ($worker_id, 'task', 'Delivery Started', 'You have started delivery for Order #{$task['order_id']}')";
                mysqli_query($conn, $notif_query);
                $response = ['success' => true, 'message' => 'Delivery started successfully'];
            } else {
                $response = ['success' => false, 'message' => 'Database error: ' . mysqli_error($conn)];
            }
        } else {
            $response = ['success' => false, 'message' => 'Task cannot be started. Current status: ' . $task['status']];
        }
        break;
        
    case 'complete':
        if($task['status'] == 'in_progress'){
            $query = "UPDATE worker_tasks SET status = 'completed', completed_at = NOW() WHERE id = $task_id";
            if(mysqli_query($conn, $query)){
                // Update order status
                mysqli_query($conn, "UPDATE orders SET order_status = 'delivered', actual_delivery_date = NOW() WHERE order_id = {$task['order_id']}");
                $response = ['success' => true, 'message' => 'Task completed successfully'];
            } else {
                $response = ['success' => false, 'message' => 'Database error: ' . mysqli_error($conn)];
            }
        } else {
            $response = ['success' => false, 'message' => 'Task cannot be completed in current status'];
        }
        break;
        
    default:
        $response = ['success' => false, 'message' => 'Unknown action: ' . $action];
}

echo json_encode($response);
?>