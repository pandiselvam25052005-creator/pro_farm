<?php
// order_success.php - Clean version without delivery verification code
session_start();
include "../database/db.php";

// Check if user is logged in
if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Get payment and order details
$payment_details = isset($_SESSION['payment_details']) ? $_SESSION['payment_details'] : null;

if(!$payment_details) {
    header("Location: index.php");
    exit;
}

$is_cod = ($payment_details['payment_method'] == 'cod');
$order_id = $payment_details['order_id'] ?? null;
$order_type = $payment_details['order_type'] ?? 'farm';

// Get order ID if not set
if(!$order_id && isset($payment_details['transaction_id'])) {
    $find_order = mysqli_query($conn, "SELECT order_id FROM orders WHERE order_number = '{$payment_details['transaction_id']}'");
    if($find_order && mysqli_num_rows($find_order) > 0) {
        $order_data = mysqli_fetch_assoc($find_order);
        $order_id = $order_data['order_id'];
        $order_type = 'farm';
    }
}

// Clear session data
unset($_SESSION['payment_details']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order <?php echo $is_cod ? 'Placed' : 'Successful'; ?> - Smart Farm</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background: #f1f3f6;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }

        .success-card {
            background: white;
            border-radius: 20px;
            padding: 40px;
            max-width: 600px;
            width: 100%;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            text-align: center;
        }

        .success-icon {
            width: 100px;
            height: 100px;
            background: <?php echo $is_cod ? '#ff9800' : '#2e7d32'; ?>;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 30px;
            font-size: 50px;
            color: white;
            animation: scaleIn 0.5s ease;
        }

        @keyframes scaleIn {
            from {
                transform: scale(0);
            }
            to {
                transform: scale(1);
            }
        }

        h1 {
            color: #333;
            margin-bottom: 10px;
            font-size: 28px;
        }

        .order-number {
            background: #e8f5e9;
            padding: 10px 20px;
            border-radius: 50px;
            display: inline-block;
            margin: 20px 0;
            font-size: 18px;
            color: #2e7d32;
        }

        .payment-details {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin: 30px 0;
            text-align: left;
        }

        .payment-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }

        .payment-row:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }

        .payment-label {
            color: #666;
            font-weight: 500;
        }

        .payment-value {
            color: #333;
            font-weight: 600;
        }

        .cod-message {
            background: #fff3e0;
            color: #f57c00;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .total-amount {
            font-size: 24px;
            color: #2e7d32;
            font-weight: bold;
            margin: 20px 0;
        }

        .actions {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 30px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 12px 30px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: #2e7d32;
            color: white;
        }

        .btn-primary:hover {
            background: #1b5e20;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(46,125,50,0.3);
        }

        .btn-secondary {
            background: #f1f3f6;
            color: #333;
        }

        .btn-secondary:hover {
            background: #e0e0e0;
        }

        @media (max-width: 480px) {
            .success-card {
                padding: 30px;
            }
            
            .actions {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="success-card">
        <div class="success-icon">
            <i class="fas <?php echo $is_cod ? 'fa-truck' : 'fa-check'; ?>"></i>
        </div>
        
        <h1><?php echo $is_cod ? 'Order Placed Successfully!' : 'Payment Successful!'; ?></h1>
        <p><?php echo $is_cod ? 'Your order has been confirmed' : 'Thank you for your payment'; ?></p>
        
        <div class="order-number">
            Order #<?php echo $payment_details['transaction_id']; ?>
        </div>

        <?php if($is_cod): ?>
        <div class="cod-message">
            <i class="fas fa-info-circle"></i>
            <div>
                <strong>Cash on Delivery</strong>
                <p style="font-size: 14px; margin-top: 5px;">Pay ₹<?php echo number_format($payment_details['amount'], 2); ?> at the time of delivery</p>
            </div>
        </div>
        <?php endif; ?>

        <div class="payment-details">
            <div class="payment-row">
                <span class="payment-label">Transaction ID:</span>
                <span class="payment-value"><?php echo $payment_details['transaction_id']; ?></span>
            </div>
            <div class="payment-row">
                <span class="payment-label">Payment Method:</span>
                <span class="payment-value">
                    <?php 
                    $methods = [
                        'cod' => 'Cash on Delivery',
                        'card' => 'Credit/Debit Card',
                        'upi' => 'UPI',
                        'netbanking' => 'Net Banking',
                        'wallet' => 'Wallet'
                    ];
                    echo $methods[$payment_details['payment_method']] ?? ucfirst($payment_details['payment_method']);
                    ?>
                </span>
            </div>
            <div class="payment-row">
                <span class="payment-label">Date & Time:</span>
                <span class="payment-value"><?php echo date('d M Y, h:i A', strtotime($payment_details['date'])); ?></span>
            </div>
            <div class="payment-row">
                <span class="payment-label">Payment Status:</span>
                <span class="payment-value" style="color: <?php echo $is_cod ? '#f57c00' : '#2e7d32'; ?>;">
                    <?php echo $is_cod ? 'Pending (Pay on Delivery)' : 'Success'; ?>
                </span>
            </div>
        </div>

        <div class="total-amount">
            Total Amount: ₹<?php echo number_format($payment_details['amount'], 2); ?>
        </div>

        <p style="color: #666; margin-bottom: 20px;">
            <?php echo $is_cod ? 
                'You will pay at the time of delivery. Our delivery partner will contact you soon.' : 
                'A confirmation email has been sent to your registered email address.'; ?>
        </p>

        <div class="actions">
            <?php if($order_id): ?>
                <a href="invoice.php?order_id=<?php echo $order_id; ?>&type=<?php echo $order_type; ?>" class="btn btn-primary" target="_blank">
                    <i class="fas fa-file-invoice"></i> View Invoice
                </a>
            <?php endif; ?>
            
            <a href="orders.php" class="btn btn-primary">
                <i class="fas fa-shopping-bag"></i> View Orders
            </a>
            <a href="index.php" class="btn btn-secondary">
                <i class="fas fa-home"></i> Continue Shopping
            </a>
        </div>
    </div>
</body>
</html>