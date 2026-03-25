<?php
include "../database/db.php";
session_start();

// Optional: protect admin page
// if(!isset($_SESSION['admin_id'])){
//     header("Location: admin_login.php");
//     exit();
// }

$result = mysqli_query($conn,"SELECT * FROM customers ORDER BY created_at DESC");
?>

<!DOCTYPE html>
<html>
<head>
<title>Admin - Customers</title>
<style>
body{
    margin:0;
    font-family:Arial;
    background:#f4f6f9;
}
.header{
    background:#343a40;
    color:white;
    padding:15px;
}
.container{
    padding:20px;
}
table{
    width:100%;
    border-collapse:collapse;
    background:white;
    box-shadow:0 3px 10px rgba(0,0,0,0.1);
}
th,td{
    padding:10px;
    border:1px solid #ddd;
    text-align:left;
}
th{
    background:#28a745;
    color:white;
}
tr:nth-child(even){
    background:#f2f2f2;
}
.badge{
    padding:5px 10px;
    background:#17a2b8;
    color:white;
    border-radius:20px;
    font-size:12px;
}
@media(max-width:768px){
    table{
        font-size:12px;
    }
}
</style>
</head>
<body>

<div class="header">
<h2>Admin Panel - Customer Details</h2>
</div>

<div class="container">

<table>
<tr>
<th>ID</th>
<th>Name</th>
<th>Username</th>
<th>Email</th>
<th>Phone</th>
<th>Gender</th>
<th>DOB</th>
<th>Address</th>
<th>Registered Date</th>
</tr>

<?php while($row=mysqli_fetch_assoc($result)): ?>
<tr>
<td><?php echo $row['customer_id']; ?></td>
<td><?php echo $row['first_name']." ".$row['last_name']; ?></td>
<td><?php echo $row['username']; ?></td>
<td><?php echo $row['email']; ?></td>
<td><?php echo $row['phone']; ?></td>
<td><?php echo $row['gender']; ?></td>
<td><?php echo $row['dob']; ?></td>
<td>
<?php echo $row['address'].", ".$row['city'].", ".$row['state']." - ".$row['pincode']; ?>
</td>
<td>
<span class="badge"><?php echo $row['created_at']; ?></span>
</td>
</tr>
<?php endwhile; ?>

</table>

</div>

</body>
</html>
