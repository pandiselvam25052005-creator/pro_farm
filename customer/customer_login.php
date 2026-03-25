<?php
include "../database/db.php";
//session_start();
$msg="";

// Redirect if already logged in
if(isset($_SESSION['customer_id'])){
    header("Location: customer_dashboard.php");
    exit();
}

if(isset($_POST['login'])){
    $username = mysqli_real_escape_string($conn,$_POST['username']);
    $password = $_POST['password'];
    $result = mysqli_query($conn,"SELECT * FROM customers WHERE username='$username'");
    $user = mysqli_fetch_assoc($result);
    if($user && password_verify($password,$user['password'])){
        $_SESSION['customer_id']=$user['customer_id'];
        $_SESSION['username']=$user['username'];
        header("Location: customer_dashboard.php");
        exit();
    } else {
        $msg="Invalid Login Details!";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Customer Login</title>
<style>
body{font-family:Arial;background:#eef2f7;display:flex;justify-content:center;align-items:center;height:100vh;}
.box{background:white;padding:30px;width:350px;border-radius:10px;box-shadow:0 4px 15px rgba(0,0,0,0.1);}
input{width:100%;padding:10px;margin:8px 0;border:1px solid #ccc;border-radius:5px;}
button{width:100%;padding:10px;background:#007bff;color:white;border:none;border-radius:5px;}
button:hover{background:#0069d9;}
.msg{text-align:center;color:red;}
</style>
</head>
<body>
<div class="box">
<h2>Customer Login</h2>
<p class="msg"><?php echo $msg; ?></p>
<form method="POST">
<input type="text" name="username" placeholder="Username" required>
<input type="password" name="password" placeholder="Password" required>
<button name="login">Login</button>
</form>
<br>
<a href="customer_register.php">Create Account</a>
</div>
</body>
</html>