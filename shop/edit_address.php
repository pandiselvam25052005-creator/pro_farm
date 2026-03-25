<?php
// edit_address.php
session_start();
include "../database/db.php";

// Check login
if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Check if address ID is provided
if(!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: checkout.php");
    exit;
}

$address_id = (int)$_GET['id'];

// Get address details
$address_query = mysqli_query($conn, "SELECT * FROM user_addresses WHERE address_id = $address_id AND user_id = $user_id");
if(mysqli_num_rows($address_query) == 0) {
    header("Location: checkout.php");
    exit;
}

$address = mysqli_fetch_assoc($address_query);

// Handle address update
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_address'])) {
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $address_line1 = mysqli_real_escape_string($conn, $_POST['address_line1']);
    $address_line2 = mysqli_real_escape_string($conn, $_POST['address_line2']);
    $landmark = mysqli_real_escape_string($conn, $_POST['landmark']);
    $city = mysqli_real_escape_string($conn, $_POST['city']);
    $state = mysqli_real_escape_string($conn, $_POST['state']);
    $pincode = mysqli_real_escape_string($conn, $_POST['pincode']);
    $address_type = mysqli_real_escape_string($conn, $_POST['address_type']);
    $is_default = isset($_POST['is_default']) ? 1 : 0;
    
    // If this is default, remove other defaults
    if($is_default) {
        mysqli_query($conn, "UPDATE user_addresses SET is_default = 0 WHERE user_id = $user_id");
    }
    
    $update = "UPDATE user_addresses SET 
               full_name = '$full_name',
               phone = '$phone',
               address_line1 = '$address_line1',
               address_line2 = '$address_line2',
               landmark = '$landmark',
               city = '$city',
               state = '$state',
               pincode = '$pincode',
               address_type = '$address_type',
               is_default = $is_default
               WHERE address_id = $address_id AND user_id = $user_id";
    
    if(mysqli_query($conn, $update)) {
        $success = "Address updated successfully!";
        // Redirect back to checkout after 1 second
        header("refresh:1; url=checkout.php");
    } else {
        $error = "Failed to update address: " . mysqli_error($conn);
    }
}

// Get user details for default values
$user_query = mysqli_query($conn, "SELECT * FROM users WHERE user_id = $user_id");
$user = mysqli_fetch_assoc($user_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Address - Smart Farm</title>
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
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .header {
            background: #2e7d32;
            color: white;
            padding: 15px 20px;
        }

        .header-container {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 24px;
            font-weight: bold;
            color: white;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .container {
            max-width: 600px;
            margin: 40px auto;
            padding: 0 20px;
            flex: 1;
        }

        .form-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .form-card h2 {
            margin-bottom: 20px;
            color: #2e7d32;
            border-bottom: 2px solid #2e7d32;
            padding-bottom: 10px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #555;
        }

        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #eee;
            border-radius: 8px;
            font-size: 15px;
            transition: 0.3s;
        }

        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            border-color: #2e7d32;
            outline: none;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .checkbox-group input {
            width: auto;
        }

        .btn-save {
            width: 100%;
            padding: 14px;
            background: #2e7d32;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
            margin-top: 10px;
        }

        .btn-save:hover {
            background: #1b5e20;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(46,125,50,0.3);
        }

        .btn-cancel {
            display: block;
            text-align: center;
            margin-top: 15px;
            color: #666;
            text-decoration: none;
        }

        .btn-cancel:hover {
            color: #2e7d32;
        }

        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-success {
            background: #e8f5e9;
            color: #2e7d32;
            border-left: 4px solid #2e7d32;
        }

        .alert-error {
            background: #ffebee;
            color: #c62828;
            border-left: 4px solid #c62828;
        }

        @media (max-width: 576px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="header-container">
            <a href="index.php" class="logo">
                <i class="fas fa-seedling"></i>
                Smart Farm
            </a>
            <a href="checkout.php" style="color: white; text-decoration: none;">
                <i class="fas fa-arrow-left"></i> Back to Checkout
            </a>
        </div>
    </header>

    <div class="container">
        <div class="form-card">
            <h2><i class="fas fa-edit"></i> Edit Address</h2>

            <?php if($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <?php if($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label>Full Name *</label>
                        <input type="text" name="full_name" value="<?php echo htmlspecialchars($address['full_name']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Phone Number *</label>
                        <input type="tel" name="phone" value="<?php echo htmlspecialchars($address['phone']); ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label>Address Line 1 *</label>
                    <input type="text" name="address_line1" value="<?php echo htmlspecialchars($address['address_line1']); ?>" required>
                </div>

                <div class="form-group">
                    <label>Address Line 2</label>
                    <input type="text" name="address_line2" value="<?php echo htmlspecialchars($address['address_line2']); ?>">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Landmark</label>
                        <input type="text" name="landmark" value="<?php echo htmlspecialchars($address['landmark']); ?>">
                    </div>
                    <div class="form-group">
                        <label>City *</label>
                        <input type="text" name="city" value="<?php echo htmlspecialchars($address['city']); ?>" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>State *</label>
                        <input type="text" name="state" value="<?php echo htmlspecialchars($address['state']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Pincode *</label>
                        <input type="text" name="pincode" value="<?php echo htmlspecialchars($address['pincode']); ?>" required pattern="[0-9]{6}">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Address Type</label>
                        <select name="address_type">
                            <option value="home" <?php echo $address['address_type'] == 'home' ? 'selected' : ''; ?>>Home</option>
                            <option value="work" <?php echo $address['address_type'] == 'work' ? 'selected' : ''; ?>>Work</option>
                            <option value="other" <?php echo $address['address_type'] == 'other' ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                    <div class="form-group checkbox-group" style="display: flex; align-items: center; padding-top: 25px;">
                        <input type="checkbox" name="is_default" id="is_default" <?php echo $address['is_default'] ? 'checked' : ''; ?>>
                        <label for="is_default">Set as default address</label>
                    </div>
                </div>

                <button type="submit" name="update_address" class="btn-save">
                    <i class="fas fa-save"></i> Update Address
                </button>
            </form>
            <a href="checkout.php" class="btn-cancel"><i class="fas fa-times"></i> Cancel</a>
        </div>
    </div>
</body>
</html>