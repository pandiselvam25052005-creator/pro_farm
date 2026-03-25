<?php
include "../database/db.php";

$id = intval($_GET['id']);

$order = mysqli_fetch_assoc(mysqli_query($conn,
"SELECT * FROM orders WHERE order_id=$id"));

if(!$order){
    die("Invalid Order ID");
}

$items = mysqli_query($conn,
"SELECT oi.*, fp.product_name 
FROM order_items oi
JOIN farm_products fp 
ON oi.product_id=fp.product_id
WHERE oi.order_id=$id");

$total = 0;
?>

<!DOCTYPE html>
<html>
<head>
<title>Invoice #<?php echo $id; ?></title>

<style>
body{
    font-family:Segoe UI;
    background:#f4f6f9;
    padding:20px;
}
.invoice-box{
    max-width:800px;
    margin:auto;
    background:#fff;
    padding:30px;
    border-radius:10px;
    box-shadow:0 5px 20px rgba(0,0,0,0.1);
}
.header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:20px;
}
.company{
    font-size:22px;
    font-weight:bold;
    color:#2e7d32;
}
.badge{
    padding:5px 12px;
    border-radius:20px;
    color:#fff;
    font-size:12px;
}
.Pending{background:orange;}
.Shipped{background:#3b82f6;}
.Delivered{background:#16a34a;}

.details{
    margin-bottom:20px;
}
.details p{
    margin:5px 0;
}

table{
    width:100%;
    border-collapse:collapse;
}
th,td{
    padding:10px;
    border:1px solid #ddd;
    text-align:center;
}
th{
    background:#f1f1f1;
}
.total-section{
    text-align:right;
    margin-top:15px;
    font-size:18px;
    font-weight:bold;
}
.print-btn{
    margin-top:20px;
    padding:10px 20px;
    background:#2e7d32;
    color:#fff;
    border:none;
    border-radius:6px;
    cursor:pointer;
}

/* Hide button during print */
@media print{
    .print-btn{
        display:none;
    }
    body{
        background:#fff;
    }
}
</style>
</head>
<body>

<div class="invoice-box">

<div class="header">
<div class="company">
🌾 Smart Farm Shop
</div>

<div>
<strong>Invoice #<?php echo $id; ?></strong><br>
Date: <?php echo date("d-m-Y H:i", strtotime($order['order_date'])); ?><br>
<span class="badge <?php echo $order['status']; ?>">
<?php echo $order['status']; ?>
</span>
</div>
</div>

<div class="details">
<p><strong>Customer:</strong> <?php echo $order['customer_name']; ?></p>
<p><strong>Phone:</strong> <?php echo $order['phone']; ?></p>
<p><strong>Address:</strong> <?php echo $order['address']; ?></p>
</div>

<table>
<tr>
<th>#</th>
<th>Product</th>
<th>Qty</th>
<th>Price</th>
<th>Subtotal</th>
</tr>

<?php 
$no=1;
while($item=mysqli_fetch_assoc($items)):
$subtotal = $item['quantity'] * $item['price'];
$total += $subtotal;
?>

<tr>
<td><?php echo $no++; ?></td>
<td><?php echo $item['product_name']; ?></td>
<td><?php echo $item['quantity']; ?></td>
<td>₹<?php echo number_format($item['price'],2); ?></td>
<td>₹<?php echo number_format($subtotal,2); ?></td>
</tr>

<?php endwhile; ?>

</table>

<div class="total-section">
Grand Total: ₹<?php echo number_format($total,2); ?>
</div>

<button class="print-btn" onclick="window.print()">
🖨 Print Invoice
</button>

</div>

</body>
</html>
