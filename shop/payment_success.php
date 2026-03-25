<?php
//session_start();
include "../database/db.php";

$order_id = $_GET['order_id'];

mysqli_query($conn,"UPDATE orders SET payment_status='Paid' WHERE order_id='$order_id'");

foreach($_SESSION['cart'] as $id => $qty){

    $r = mysqli_query($conn,"SELECT price FROM farm_products WHERE product_id=$id");
    $p = mysqli_fetch_assoc($r);

    mysqli_query($conn,"INSERT INTO order_items 
    (order_id, product_id, quantity, price)
    VALUES ('$order_id','$id','$qty','".$p['price']."')");
}

unset($_SESSION['cart']);

echo "<h2>Payment Successful 🎉</h2>";
echo "<a href='index.php'>Back to Shop</a>";
?>
