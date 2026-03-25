<?php
session_start();
include "../database/db.php";

if(empty($_SESSION['cart'])){
    header("Location: cart.php");
    exit;
}

$name = mysqli_real_escape_string($conn,$_POST['name']);
$phone = mysqli_real_escape_string($conn,$_POST['phone']);
$address = mysqli_real_escape_string($conn,$_POST['address']);
$payment = mysqli_real_escape_string($conn,$_POST['payment_method']);

$total = 0;

foreach($_SESSION['cart'] as $id => $qty){
    $id = intval($id);
    $qty = intval($qty);

    $r = mysqli_query($conn,"SELECT product_name, price FROM farm_products WHERE product_id=$id");
    $p = mysqli_fetch_assoc($r);

    $total += $p['price'] * $qty;
}

/* Insert into orders */
mysqli_query($conn,"INSERT INTO orders 
(customer_name, phone, address, total_amount, payment_method, payment_status)
VALUES ('$name','$phone','$address','$total','$payment','Paid')");

$order_id = mysqli_insert_id($conn);

/* Insert order items */
foreach($_SESSION['cart'] as $id => $qty){

    $r = mysqli_query($conn,"SELECT product_name, price FROM farm_products WHERE product_id=$id");
    $p = mysqli_fetch_assoc($r);

    mysqli_query($conn,"INSERT INTO order_items 
    (order_id, product_id, product_name, quantity, price)
    VALUES ('$order_id','$id','".$p['product_name']."','$qty','".$p['price']."')");
}

unset($_SESSION['cart']);

?>

<!DOCTYPE html>
<html>
<head>
<title>Order Success</title>
<style>
body{text-align:center;font-family:Segoe UI;background:#f4f6f9;}
.box{
    margin:80px auto;
    background:#fff;
    padding:30px;
    width:400px;
    border-radius:12px;
    box-shadow:0 5px 15px rgba(0,0,0,0.1);
}
a{display:inline-block;margin-top:15px;color:#2e7d32;text-decoration:none;font-weight:bold;}
</style>
</head>
<body>

<div class="box">
<h2>🎉 Order Placed Successfully!</h2>
<p>Your Order ID: <strong>#<?php echo $order_id; ?></strong></p>
<p>Total Paid: ₹<?php echo $total; ?></p>
<a href="index.php">Continue Shopping</a>
</div>

</body>
</html>
