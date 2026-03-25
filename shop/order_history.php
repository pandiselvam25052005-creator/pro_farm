<?php
include "../database/db.php";
$result = mysqli_query($conn,"SELECT * FROM orders ORDER BY order_id DESC");
?>

<h2 style="text-align:center;">📦 Order History</h2>

<table border="1" cellpadding="10" width="90%" align="center">
<tr>
<th>Order ID</th>
<th>Name</th>
<th>Total</th>
<th>Payment</th>
<th>Status</th>
<th>Date</th>
</tr>

<?php while($row=mysqli_fetch_assoc($result)): ?>
<tr>
<td>#<?php echo $row['order_id']; ?></td>
<td><?php echo $row['customer_name']; ?></td>
<td>₹<?php echo $row['total_amount']; ?></td>
<td><?php echo $row['payment_method']; ?></td>
<td><?php echo $row['order_status']; ?></td>
<td><?php echo $row['order_date']; ?></td>
</tr>
<?php endwhile; ?>

</table>
