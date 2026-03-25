<?php
session_start();
include "../database/db.php";

if(isset($_POST['login'])){
$username=$_POST['username'];
$password=$_POST['password'];

$res=mysqli_query($conn,"SELECT * FROM customers WHERE username='$username'");
$row=mysqli_fetch_assoc($res);

if($row && password_verify($password,$row['password'])){
$_SESSION['customer']=$row['username'];
header("Location: customer_dashboard.php");
}else{
echo "Invalid Login";
}
}
?>
