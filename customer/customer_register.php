<?php
include "../database/db.php";
//session_start();

$msg = "";

if(isset($_POST['register'])){

    $first_name = mysqli_real_escape_string($conn,$_POST['first_name']);
    $last_name  = mysqli_real_escape_string($conn,$_POST['last_name']);
    $username   = mysqli_real_escape_string($conn,$_POST['username']);
    $email      = mysqli_real_escape_string($conn,$_POST['email']);
    $phone      = mysqli_real_escape_string($conn,$_POST['phone']);
    $gender     = $_POST['gender'];
    $dob        = $_POST['dob'];
    $address    = mysqli_real_escape_string($conn,$_POST['address']);
    $city       = mysqli_real_escape_string($conn,$_POST['city']);
    $state      = mysqli_real_escape_string($conn,$_POST['state']);
    $pincode    = mysqli_real_escape_string($conn,$_POST['pincode']);
    $password   = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $check = mysqli_query($conn,"SELECT * FROM customers WHERE username='$username' OR email='$email'");

    if(mysqli_num_rows($check)>0){
        $msg = "Username or Email already exists!";
    } else {

        mysqli_query($conn,"INSERT INTO customers
        (first_name,last_name,username,email,phone,gender,dob,address,city,state,pincode,password)
        VALUES
        ('$first_name','$last_name','$username','$email','$phone','$gender','$dob','$address','$city','$state','$pincode','$password')");

        $msg = "Registration Successful!";
    }
}
?>


<!DOCTYPE html>
<html>
<head>
<title>Customer Register</title>
<style>
body{font-family:Arial;background:#f2f4f8;padding:20px;}
.container{max-width:800px;margin:auto;background:#fff;padding:30px;border-radius:10px;box-shadow:0 4px 15px rgba(0,0,0,0.1);}
.row{display:flex;gap:15px;}
input,select,textarea{width:100%;padding:10px;margin:8px 0;border:1px solid #ccc;border-radius:5px;}
button{width:100%;padding:12px;background:#28a745;color:white;border:none;border-radius:5px;font-size:16px;}
button:hover{background:#218838;}
.msg{text-align:center;color:red;}
@media(max-width:600px){.row{flex-direction:column;}}
</style>
</head>
<body>

<div class="container">
<h2 style="text-align:center;">Customer Registration</h2>
<p class="msg"><?php echo $msg; ?></p>

<form method="POST" enctype="multipart/form-data">

<div class="row">
<input type="text" name="first_name" placeholder="First Name" required>
<input type="text" name="last_name" placeholder="Last Name" required>
</div>

<div class="row">
<input type="text" name="username" placeholder="Username" required>
<input type="email" name="email" placeholder="Email" required>
</div>

<div class="row">
<input type="text" name="phone" placeholder="Phone Number" required>
<select name="gender" required>
<option value="">Gender</option>
<option>Male</option>
<option>Female</option>
<option>Other</option>
</select>
</div>

<div class="row">
<input type="date" name="dob" required>
<input type="text" name="pincode" placeholder="Pincode" required>
</div>

<textarea name="address" placeholder="Full Address" required></textarea>

<div class="row">
<input type="text" name="city" placeholder="City" required>
<input type="text" name="state" placeholder="State" required>
</div>



<input type="password" name="password" placeholder="Create Password" required>

<button name="register">Register</button>

</form>
<br>
<a href="customer_login.php">Already have account? Login</a>
</div>

</body>
</html>
