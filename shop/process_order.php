<?php
// Start session safely
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include "../database/db.php";

/* Check if cart exists */
if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    header("Location: cart.php");
    exit;
}

/* Razorpay SDK Path */
require __DIR__ . '/razorpay-php/Razorpay.php';

use Razorpay\Api\Api;

/* Get customer data safely */
$name    = mysqli_real_escape_string($conn, $_POST['name']);
$phone   = mysqli_real_escape_string($conn, $_POST['phone']);
$address = mysqli_real_escape_string($conn, $_POST['address']);

/* Calculate Total */
$total = 0;

foreach($_SESSION['cart'] as $id => $qty){

    $id = intval($id);
    $qty = intval($qty);

    $r = mysqli_query($conn,"SELECT price FROM farm_products WHERE product_id=$id");

    if($p = mysqli_fetch_assoc($r)){
        $total += $p['price'] * $qty;
    }
}

/* Save Order First */
mysqli_query($conn,"INSERT INTO orders 
(customer_name, phone, address, total_amount, order_date, payment_status) 
VALUES ('$name','$phone','$address','$total',NOW(),'Pending')");

$order_id = mysqli_insert_id($conn);

/* Razorpay Setup */
$keyId = "YOUR_RAZORPAY_KEY";
$keySecret = "YOUR_RAZORPAY_SECRET";

$api = new Api($keyId, $keySecret);

$razorpayOrder = $api->order->create([
    'receipt'  => $order_id,
    'amount'   => $total * 100, // in paisa
    'currency' => 'INR'
]);
?>

<!DOCTYPE html>
<html>
<head>
<title>Processing Payment</title>
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
</head>
<body>

<script>
var options = {
    "key": "<?php echo $keyId; ?>",
    "amount": "<?php echo $total * 100; ?>",
    "currency": "INR",
    "name": "Smart Farm Shop",
    "description": "Order #<?php echo $order_id; ?>",
    "order_id": "<?php echo $razorpayOrder['id']; ?>",
    "handler": function (response){
        window.location.href = "payment_success.php?order_id=<?php echo $order_id; ?>";
    },
    "theme": {
        "color": "#2e7d32"
    }
};

var rzp1 = new Razorpay(options);
rzp1.open();
</script>

</body>
</html>
