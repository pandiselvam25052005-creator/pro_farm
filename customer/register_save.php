<?php
include "../database/db.php";

if(isset($_POST['register'])){
if($_POST['password'] != $_POST['cpassword']){
die("Password not match");
}

$username=$_POST['username'];
$name=$_POST['name'];
$age=$_POST['age'];
$dob=$_POST['dob'];
$mobile=$_POST['mobile'];
$email=$_POST['email'];
$address=$_POST['address'];
$password=password_hash($_POST['password'], PASSWORD_DEFAULT);

mysqli_query($conn,"INSERT INTO customers
(username,name,age,dob,mobile,email,address,password)
VALUES('$username','$name','$age','$dob','$mobile','$email','$address','$password')");

header("Location: login.php");
}
?>
