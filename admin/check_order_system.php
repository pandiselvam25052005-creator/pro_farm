<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<!DOCTYPE html>
<html>
<head>
    <title>Order System Diagnostic</title>
    <style>
        body { font-family: monospace; margin: 20px; background: #f5f5f5; }
        .section { background: white; margin: 20px 0; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .error { color: red; }
        .success { color: green; }
        .warning { color: orange; }
        table { border-collapse: collapse; width: 100%; margin-top: 10px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background: #f2f2f2; }
    </style>
</head>
<body>
    <h1>Order System Diagnostic Tool</h1>";

session_start();

// Check 1: Session
echo "<div class='section'>";
echo "<h2>1. Session Check</h2>";
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    echo "<p class='success'>✓ Admin is logged in</p>";
    echo "<p>Admin ID: " . (isset($_SESSION['admin_id']) ? $_SESSION['admin_id'] : 'Not set') . "</p>";
} else {
    echo "<p class='error'>✗ Admin not logged in. Please login first.</p>";
}
echo "</div>";

// Check 2: Database Connection
echo "<div class='section'>";
echo "<h2>2. Database Connection</h2>";
$db_path = __DIR__ . '/../database/db.php';
if (file_exists($db_path)) {
    echo "<p class='success'>✓ Database file found at: $db_path</p>";
    include_once $db_path;
    
    if (isset($conn) && $conn) {
        echo "<p class='success'>✓ Database connected successfully</p>";
        
        // Check tables
        $tables = ['orders', 'order_items', 'products', 'users', 'user_addresses', 'farmers'];
        echo "<h3>Table Status:</h3>";
        echo "<table>";
        echo "<tr><th>Table Name</th><th>Status</th><th>Record Count</th><th>Columns</th></tr>";
        
        foreach ($tables as $table) {
            $check = mysqli_query($conn, "SHOW TABLES LIKE '$table'");
            if ($check && mysqli_num_rows($check) > 0) {
                $count = mysqli_query($conn, "SELECT COUNT(*) as count FROM $table");
                $count_row = mysqli_fetch_assoc($count);
                $columns = mysqli_query($conn, "SHOW COLUMNS FROM $table");
                $col_count = mysqli_num_rows($columns);
                echo "<tr>";
                echo "<td>$table</td>";
                echo "<td class='success'>✓ Exists</td>";
                echo "<td>" . $count_row['count'] . " records</td>";
                echo "<td>$col_count columns</td>";
                echo "</tr>";
            } else {
                echo "<tr>";
                echo "<td>$table</td>";
                echo "<td class='error'>✗ Missing</td>";
                echo "<td>-</td>";
                echo "<td>-</td>";
                echo "</tr>";
            }
        }
        echo "</table>";
        
    } else {
        echo "<p class='error'>✗ Database connection failed</p>";
    }
} else {
    echo "<p class='error'>✗ Database file not found at: $db_path</p>";
}
echo "</div>";

// Check 3: Orders
echo "<div class='section'>";
echo "<h2>3. Orders in Database</h2>";
if (isset($conn) && $conn) {
    $result = mysqli_query($conn, "SELECT order_id, order_number, order_status, grand_total, created_at FROM orders ORDER BY order_id DESC LIMIT 10");
    if ($result && mysqli_num_rows($result) > 0) {
        echo "<table>";
        echo "<tr><th>Order ID</th><th>Order Number</th><th>Status</th><th>Grand Total</th><th>Created At</th><th>Action</th></tr>";
        while ($order = mysqli_fetch_assoc($result)) {
            echo "<tr>";
            echo "<td>{$order['order_id']}</td>";
            echo "<td>{$order['order_number']}</td>";
            echo "<td>{$order['order_status']}</td>";
            echo "<td>₹" . number_format($order['grand_total'], 2) . "</td>";
            echo "<td>{$order['created_at']}</td>";
            echo "<td><button onclick='testOrder({$order['order_id']})'>Test</button></td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p class='warning'>⚠ No orders found in database</p>";
    }
}
echo "</div>";

// Check 4: Test get_order_items.php directly
echo "<div class='section'>";
echo "<h2>4. Test get_order_items.php</h2>";
echo "<div id='testResult'></div>";
echo "<button onclick='runTest()'>Run Test with Order ID 1</button>";
echo "</div>";

?>

<script>
function testOrder(orderId) {
    document.getElementById('testResult').innerHTML = '<p>Testing Order ID: ' + orderId + '...</p>';
    
    fetch(`get_order_items.php?order_id=${orderId}`)
        .then(response => {
            console.log('Response status:', response.status);
            if (!response.ok) {
                return response.text().then(text => {
                    throw new Error(`HTTP ${response.status}: ${text.substring(0, 500)}`);
                });
            }
            return response.json();
        })
        .then(data => {
            console.log('Data:', data);
            document.getElementById('testResult').innerHTML = `
                <p class='success'>✓ Success! Order loaded.</p>
                <pre>${JSON.stringify(data, null, 2)}</pre>
            `;
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('testResult').innerHTML = `
                <p class='error'>✗ Error: ${error.message}</p>
                <p>Check browser console for more details.</p>
            `;
        });
}

function runTest() {
    testOrder(1);
}
</script>

</body>
</html>