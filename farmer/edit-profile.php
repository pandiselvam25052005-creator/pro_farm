<?php
session_start();
include_once "../database/db.php";

// Check if farmer is logged in
if(!isset($_SESSION['farmer_id'])) {
    header("Location: login.php");
    exit;
}

$farmer_id = $_SESSION['farmer_id'];

// Get current farmer details
$query = "SELECT * FROM farmers WHERE farmer_id = $farmer_id";
$result = mysqli_query($conn, $query);
$farmer = mysqli_fetch_assoc($result);

$error = '';
$success = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Sanitize inputs
    $farm_name = mysqli_real_escape_string($conn, $_POST['farm_name']);
    $farm_phone = mysqli_real_escape_string($conn, $_POST['farm_phone']);
    $farm_location = mysqli_real_escape_string($conn, $_POST['farm_location']);
    $farm_address = mysqli_real_escape_string($conn, $_POST['farm_address']);
    $farm_city = mysqli_real_escape_string($conn, $_POST['farm_city']);
    $farm_state = mysqli_real_escape_string($conn, $_POST['farm_state']);
    $farm_pincode = mysqli_real_escape_string($conn, $_POST['farm_pincode']);
    $farm_size = (float)$_POST['farm_size'];
    $farm_size_unit = mysqli_real_escape_string($conn, $_POST['farm_size_unit']);
    $farming_type = mysqli_real_escape_string($conn, $_POST['farming_type']);
    $experience_years = (int)$_POST['experience_years'];
    $certification = mysqli_real_escape_string($conn, $_POST['certification']);
    $farm_description = mysqli_real_escape_string($conn, $_POST['farm_description']);
    $bank_account_no = mysqli_real_escape_string($conn, $_POST['bank_account_no']);
    $bank_name = mysqli_real_escape_string($conn, $_POST['bank_name']);
    $ifsc_code = mysqli_real_escape_string($conn, $_POST['ifsc_code']);
    
    // Handle profile image upload
    $profile_image = $farmer['profile_image'];
    if(isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0) {
        $target_dir = "../uploads/farmers/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        // Delete old image
        if($profile_image && file_exists($target_dir . $profile_image)) {
            unlink($target_dir . $profile_image);
        }
        
        $profile_image = time() . '_' . basename($_FILES['profile_image']['name']);
        move_uploaded_file($_FILES['profile_image']['tmp_name'], $target_dir . $profile_image);
    }
    
    // Update query
    $update_query = "UPDATE farmers SET 
        farm_name = '$farm_name',
        farm_phone = '$farm_phone',
        farm_location = '$farm_location',
        farm_address = '$farm_address',
        farm_city = '$farm_city',
        farm_state = '$farm_state',
        farm_pincode = '$farm_pincode',
        farm_size = $farm_size,
        farm_size_unit = '$farm_size_unit',
        farming_type = '$farming_type',
        experience_years = $experience_years,
        certification = '$certification',
        farm_description = '$farm_description',
        bank_account_no = '$bank_account_no',
        bank_name = '$bank_name',
        ifsc_code = '$ifsc_code',
        profile_image = " . ($profile_image ? "'$profile_image'" : "NULL") . "
        WHERE farmer_id = $farmer_id";
    
    if(mysqli_query($conn, $update_query)) {
        $_SESSION['farm_name'] = $farm_name;
        $success = "Profile updated successfully!";
        
        // Refresh farmer data
        $result = mysqli_query($conn, $query);
        $farmer = mysqli_fetch_assoc($result);
    } else {
        $error = "Error updating profile: " . mysqli_error($conn);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile - Farmer Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        :root {
            --primary: #2e7d32;
            --primary-dark: #1b5e20;
            --primary-light: #e8f5e9;
            --accent: #ff9800;
            --accent-dark: #f57c00;
            --danger: #f44336;
            --success: #4caf50;
            --text-dark: #333;
            --text-light: #666;
            --bg-light: #f5f5f5;
            --white: #fff;
            --shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #e9f0e9 100%);
        }

        /* Header */
        .header {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            padding: 0 30px;
            height: 70px;
            display: flex;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: var(--shadow);
        }

        .header-container {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
        }

        .logo {
            font-size: 24px;
            font-weight: 700;
            color: white;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .logo i {
            color: #ffd700;
        }

        .user-menu {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
            background: rgba(255,255,255,0.1);
            padding: 8px 20px;
            border-radius: 40px;
        }

        .user-info i {
            font-size: 20px;
        }

        .back-btn {
            background: rgba(255,255,255,0.2);
            color: white;
            padding: 8px 20px;
            border-radius: 40px;
            text-decoration: none;
            transition: 0.3s;
        }

        .back-btn:hover {
            background: rgba(255,255,255,0.3);
        }

        /* Main Container */
        .main-container {
            max-width: 1000px;
            margin: 30px auto;
            padding: 0 30px;
        }

        /* Page Header */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .page-header h1 {
            color: var(--primary-dark);
            font-size: 28px;
        }

        .page-header h1 i {
            color: var(--accent);
            margin-right: 10px;
        }

        /* Alert Messages */
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-success {
            background: #e8f5e9;
            color: var(--success);
            border-left: 4px solid var(--success);
        }

        .alert-error {
            background: #ffebee;
            color: var(--danger);
            border-left: 4px solid var(--danger);
        }

        /* Profile Card */
        .profile-card {
            background: white;
            border-radius: 15px;
            box-shadow: var(--shadow);
            overflow: hidden;
        }

        .profile-header {
            background: var(--primary-light);
            padding: 30px;
            text-align: center;
            border-bottom: 2px solid var(--primary);
        }

        .profile-image {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            margin: 0 auto 15px;
            overflow: hidden;
            border: 4px solid white;
            box-shadow: var(--shadow);
        }

        .profile-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .profile-header h2 {
            color: var(--primary-dark);
            margin-bottom: 5px;
        }

        .profile-header p {
            color: var(--text-light);
        }

        .profile-body {
            padding: 30px;
        }

        .form-section {
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid #eee;
        }

        .form-section h3 {
            color: var(--primary);
            font-size: 18px;
            margin-bottom: 20px;
        }

        .form-section h3 i {
            margin-right: 10px;
            color: var(--accent);
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group.full-width {
            grid-column: span 2;
        }

        label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: var(--text-dark);
            font-size: 14px;
        }

        input, select, textarea {
            width: 100%;
            padding: 10px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 15px;
            transition: 0.3s;
        }

        input:focus, select:focus, textarea:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 3px rgba(46,125,50,0.1);
        }

        textarea {
            height: 80px;
            resize: vertical;
        }

        .file-input {
            padding: 8px;
            background: #f9f9f9;
            border: 2px dashed #ccc;
            cursor: pointer;
        }

        .current-image {
            margin-top: 10px;
            font-size: 13px;
            color: var(--text-light);
        }

        .form-actions {
            margin-top: 30px;
            display: flex;
            gap: 15px;
            justify-content: flex-end;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(46,125,50,0.3);
        }

        .btn-secondary {
            background: #f5f5f5;
            color: var(--text-dark);
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
            text-decoration: none;
            display: inline-block;
        }

        .btn-secondary:hover {
            background: #e0e0e0;
        }

        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .form-group.full-width {
                grid-column: span 1;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="header-container">
            <a href="dashboard.php" class="logo">
                <i class="fas fa-tractor"></i> Farmer Dashboard
            </a>
            
            <div class="user-menu">
                <div class="user-info">
                    <i class="fas fa-user-circle"></i>
                    <span><?php echo htmlspecialchars($farmer['farm_name']); ?></span>
                </div>
                <a href="dashboard.php" class="back-btn"><i class="fas fa-arrow-left"></i> Dashboard</a>
            </div>
        </div>
    </header>

    <!-- Main Container -->
    <div class="main-container">
        <div class="page-header">
            <h1><i class="fas fa-user-edit"></i> Edit Profile</h1>
        </div>

        <?php if($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <?php if($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <div class="profile-card">
            <div class="profile-header">
                <div class="profile-image">
                    <?php if($farmer['profile_image'] && file_exists("../uploads/farmers/" . $farmer['profile_image'])): ?>
                        <img src="../uploads/farmers/<?php echo $farmer['profile_image']; ?>" alt="Profile">
                    <?php else: ?>
                        <img src="../assets/images/default-farmer.png" alt="Default Profile">
                    <?php endif; ?>
                </div>
                <h2><?php echo htmlspecialchars($farmer['farm_name']); ?></h2>
                <p>Member since <?php echo date('F Y', strtotime($farmer['created_at'])); ?></p>
            </div>

            <div class="profile-body">
                <form method="POST" enctype="multipart/form-data">
                    <!-- Farm Information -->
                    <div class="form-section">
                        <h3><i class="fas fa-tractor"></i> Farm Information</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Farm Name</label>
                                <input type="text" name="farm_name" value="<?php echo htmlspecialchars($farmer['farm_name']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Phone Number</label>
                                <input type="tel" name="farm_phone" value="<?php echo $farmer['farm_phone']; ?>" pattern="[0-9]{10}" required>
                            </div>
                            <div class="form-group full-width">
                                <label>Farm Location</label>
                                <input type="text" name="farm_location" value="<?php echo htmlspecialchars($farmer['farm_location']); ?>">
                            </div>
                            <div class="form-group full-width">
                                <label>Address</label>
                                <textarea name="farm_address"><?php echo htmlspecialchars($farmer['farm_address']); ?></textarea>
                            </div>
                            <div class="form-group">
                                <label>City</label>
                                <input type="text" name="farm_city" value="<?php echo htmlspecialchars($farmer['farm_city']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label>State</label>
                                <input type="text" name="farm_state" value="<?php echo htmlspecialchars($farmer['farm_state']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Pincode</label>
                                <input type="text" name="farm_pincode" value="<?php echo $farmer['farm_pincode']; ?>" pattern="[0-9]{6}" required>
                            </div>
                            <div class="form-group">
                                <label>Farm Size</label>
                                <input type="number" name="farm_size" step="0.01" value="<?php echo $farmer['farm_size']; ?>">
                            </div>
                            <div class="form-group">
                                <label>Size Unit</label>
                                <select name="farm_size_unit">
                                    <option value="acres" <?php echo $farmer['farm_size_unit'] == 'acres' ? 'selected' : ''; ?>>Acres</option>
                                    <option value="hectares" <?php echo $farmer['farm_size_unit'] == 'hectares' ? 'selected' : ''; ?>>Hectares</option>
                                    <option value="cents" <?php echo $farmer['farm_size_unit'] == 'cents' ? 'selected' : ''; ?>>Cents</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Farming Type</label>
                                <select name="farming_type">
                                    <option value="organic" <?php echo $farmer['farming_type'] == 'organic' ? 'selected' : ''; ?>>Organic</option>
                                    <option value="conventional" <?php echo $farmer['farming_type'] == 'conventional' ? 'selected' : ''; ?>>Conventional</option>
                                    <option value="mixed" <?php echo $farmer['farming_type'] == 'mixed' ? 'selected' : ''; ?>>Mixed</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Experience (Years)</label>
                                <input type="number" name="experience_years" min="0" value="<?php echo $farmer['experience_years']; ?>">
                            </div>
                            <div class="form-group">
                                <label>Certification</label>
                                <input type="text" name="certification" value="<?php echo htmlspecialchars($farmer['certification']); ?>">
                            </div>
                            <div class="form-group full-width">
                                <label>Farm Description</label>
                                <textarea name="farm_description"><?php echo htmlspecialchars($farmer['farm_description']); ?></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Bank Details -->
                    <div class="form-section">
                        <h3><i class="fas fa-university"></i> Bank Details</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Account Number</label>
                                <input type="text" name="bank_account_no" value="<?php echo $farmer['bank_account_no']; ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Bank Name</label>
                                <input type="text" name="bank_name" value="<?php echo htmlspecialchars($farmer['bank_name']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label>IFSC Code</label>
                                <input type="text" name="ifsc_code" value="<?php echo $farmer['ifsc_code']; ?>"" required>
                            </div>
                        </div>
                    </div>

                    <!-- Profile Image -->
                    <div class="form-section">
                        <h3><i class="fas fa-camera"></i> Profile Image</h3>
                        <div class="form-group">
                            <label>Update Profile Image</label>
                            <input type="file" name="profile_image" class="file-input" accept="image/*">
                            <?php if($farmer['profile_image']): ?>
                                <div class="current-image">
                                    Current: <?php echo $farmer['profile_image']; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="form-actions">
                        <a href="dashboard.php" class="btn-secondary">Cancel</a>
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-save"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>