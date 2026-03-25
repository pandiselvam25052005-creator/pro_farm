<?php
include "../database/db.php";

// Form submit ஆகும் போது
if(isset($_POST['save'])){
    $worker_code = mysqli_real_escape_string($conn, $_POST['worker_code']);
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $age = mysqli_real_escape_string($conn, $_POST['age']);
    $dob = mysqli_real_escape_string($conn, $_POST['dob']);
    $mobile = mysqli_real_escape_string($conn, $_POST['mobile']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);
    $account = mysqli_real_escape_string($conn, $_POST['account']);

    $sql = "INSERT INTO workers (worker_code, name, age, dob, mobile, email, address, account_number)
            VALUES('$worker_code', '$name', '$age', '$dob', '$mobile', '$email', '$address', '$account')";

    if(mysqli_query($conn, $sql)){
        echo "<script>alert('Worker registered successfully!');</script>";
        echo "<script>window.location.href='admin_dashboard.php';</script>";
    } else {
        echo "<script>alert('Error: " . mysqli_error($conn) . "');</script>";
    }
}
?>
