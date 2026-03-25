<?php
/* ============================================
   FILE 2: worker_delivery.php
   Save this as: worker_delivery.php
============================================ */

if (session_status() === PHP_SESSION_NONE) session_start();
include "../database/db.php";

if(!isset($_SESSION['worker_id'])){
    header("Location: worker_login.php");
    exit();
}

// SUBMIT DELIVERY
if(isset($_POST['submit_delivery'])){
    $worker_id = $_SESSION['worker_id'];
    $code = mysqli_real_escape_string($conn, $_POST['delivery_code']);
    $details = mysqli_real_escape_string($conn, $_POST['details']);

    // Verify code
    $res = mysqli_query($conn, "SELECT * FROM workers WHERE worker_id=$worker_id");
    $w = mysqli_fetch_assoc($res);
    $valid_code = strtoupper(substr(md5($w['worker_id'] . $w['dob']), 0, 8));

    if(strtoupper($code) === $valid_code){
        mysqli_query($conn, "INSERT INTO deliveries (worker_id, details, submitted_at) VALUES ($worker_id, '$details', NOW())");
        header("Location: worker_dashboard.php?tab=delivery&msg=submitted");
    } else {
        header("Location: worker_dashboard.php?tab=delivery&msg=invalid_code");
    }
    exit();
}

header("Location: worker_dashboard.php");
exit();
?>