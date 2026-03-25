<?php
include "../database/db.php";
//session_start();

if(!isset($_SESSION['customer_id'])){
    header("Location: customer_login.php");
    exit();
}

$id=$_SESSION['customer_id'];

/* UPDATE PROFILE */
if(isset($_POST['update'])){
mysqli_query($conn,"UPDATE customers SET
first_name='$_POST[first_name]',
last_name='$_POST[last_name]',
email='$_POST[email]',
phone='$_POST[phone]',
address='$_POST[address]',
city='$_POST[city]',
state='$_POST[state]',
pincode='$_POST[pincode]'
WHERE customer_id=$id");
}

/* DELETE ACCOUNT */
if(isset($_POST['delete'])){
mysqli_query($conn,"DELETE FROM customers WHERE customer_id=$id");
session_destroy();
header("Location: customer_register.php");
exit();
}

$user=mysqli_fetch_assoc(mysqli_query($conn,
"SELECT * FROM customers WHERE customer_id=$id"));

$orders=mysqli_query($conn,
"SELECT * FROM orders WHERE customer_id=$id ORDER BY order_date DESC");
?>

<!DOCTYPE html>
<html>
<head>
<title>Dashboard</title>
<style>
body{margin:0;font-family:Arial;background:#f4f6f9;}
.header{background:#28a745;color:white;padding:15px;display:flex;justify-content:space-between;}
.container{padding:20px;}
.card{background:white;padding:20px;margin-bottom:20px;border-radius:8px;box-shadow:0 3px 10px rgba(0,0,0,0.1);}
input,textarea{width:100%;padding:8px;margin:5px 0;border:1px solid #ccc;border-radius:5px;}
button{padding:8px 15px;border:none;border-radius:5px;color:white;}
.update{background:#007bff;}
.delete{background:#dc3545;}
.logout{color:white;text-decoration:none;}
table{width:100%;border-collapse:collapse;margin-top:10px;}
th,td{padding:8px;border:1px solid #ddd;}
th{background:#343a40;color:white;}
@media(max-width:768px){table{font-size:12px;}}
</style>
</head>
<body>

<div class="header">
<h3>Welcome <?php echo $user['first_name']; ?></h3>
<a class="logout" href="http://localhost/pro_farm/">Logout</a>
</div>

<div class="container">

<div class="card">
<h3>My Profile</h3>

<form method="POST">
<input name="first_name" value="<?php echo $user['first_name']; ?>">
<input name="last_name" value="<?php echo $user['last_name']; ?>">
<input name="email" value="<?php echo $user['email']; ?>">
<input name="phone" value="<?php echo $user['phone']; ?>">
<textarea name="address"><?php echo $user['address']; ?></textarea>
<input name="city" value="<?php echo $user['city']; ?>">
<input name="state" value="<?php echo $user['state']; ?>">
<input name="pincode" value="<?php echo $user['pincode']; ?>">

<button name="update" class="update">Update</button>
<button name="delete" class="delete"
onclick="return confirm('Delete Account?')">Delete</button>
</form>
</div>

<div class="card">
<h3>My Orders</h3>
<table>
<tr>
<th>ID</th>
<th>Total</th>
<th>Status</th>
<th>Date</th>
</tr>
<?php while($row=mysqli_fetch_assoc($orders)): ?>
<tr>
<td>#<?php echo $row['order_id']; ?></td>
<td>₹<?php echo $row['total_amount']; ?></td>
<td><?php echo $row['status']; ?></td>
<td><?php echo $row['order_date']; ?></td>
</tr>
<?php endwhile; ?>
</table>
</div>

</div>
</body>
</html>
