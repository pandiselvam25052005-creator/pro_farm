<?php
session_start();
if(!isset($_SESSION['farmer_id'])) {
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html>
<head><title>Edit Product</title></head>
<body>
    <h1>Edit Product Page</h1>
    <p>Product ID: <?php echo $_GET['id'] ?? 'Not specified'; ?></p>
    <a href="products.php">Back to Products</a>
</body>
</html>