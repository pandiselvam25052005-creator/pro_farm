<?php
session_start();
include_once "../database/db.php";

// Check if farmer is logged in
if(!isset($_SESSION['farmer_id'])) {
    header("Location: login.php");
    exit;
}

$farmer_id = $_SESSION['farmer_id'];
$error = '';
$success = '';

// Get farmer details for verification check
$farmer_query = mysqli_query($conn, "SELECT is_verified FROM farmers WHERE farmer_id = $farmer_id");
$farmer = mysqli_fetch_assoc($farmer_query);
$is_verified = $farmer['is_verified'];

// Categories for dropdown
$categories = [
    'Vegetables' => ['Leafy Greens', 'Root Vegetables', 'Cruciferous', 'Squash', 'Others'],
    'Fruits' => ['Citrus', 'Berries', 'Tropical', 'Stone Fruits', 'Melons', 'Others'],
    'Grains' => ['Rice', 'Wheat', 'Millets', 'Pulses', 'Corn', 'Others'],
    'Dairy' => ['Milk', 'Curd', 'Butter', 'Paneer', 'Ghee', 'Others'],
    'Spices' => ['Turmeric', 'Chilli', 'Coriander', 'Cumin', 'Pepper', 'Others'],
    'Others' => ['Honey', 'Herbs', 'Flowers', 'Others']
];

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Sanitize inputs
    $product_name = mysqli_real_escape_string($conn, $_POST['product_name']);
    $category = mysqli_real_escape_string($conn, $_POST['category']);
    $sub_category = mysqli_real_escape_string($conn, $_POST['sub_category']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $price = (float)$_POST['price'];
    $quantity_available = (float)$_POST['quantity_available'];
    $quantity_unit = mysqli_real_escape_string($conn, $_POST['quantity_unit']);
    $min_order_quantity = (float)$_POST['min_order_quantity'];
    $is_organic = isset($_POST['is_organic']) ? 1 : 0;
    $harvest_date = !empty($_POST['harvest_date']) ? $_POST['harvest_date'] : null;
    $expiry_date = !empty($_POST['expiry_date']) ? $_POST['expiry_date'] : null;
    $status = mysqli_real_escape_string($conn, $_POST['status']);

    // Validation
    if($price <= 0) {
        $error = "Price must be greater than 0";
    } elseif($quantity_available <= 0) {
        $error = "Quantity must be greater than 0";
    } else {
        // Handle image uploads
        $uploaded_images = [];
        $target_dir = "../uploads/products/";
        
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        if(isset($_FILES['product_images'])) {
            $files = $_FILES['product_images'];
            $file_count = count($files['name']);
            
            for($i = 0; $i < $file_count; $i++) {
                if($files['error'][$i] == 0) {
                    $extension = pathinfo($files['name'][$i], PATHINFO_EXTENSION);
                    $filename = time() . '_' . $i . '.' . $extension;
                    $target_file = $target_dir . $filename;
                    
                    if(move_uploaded_file($files['tmp_name'][$i], $target_file)) {
                        $uploaded_images[] = $filename;
                    }
                }
            }
        }
        
        $product_images = !empty($uploaded_images) ? json_encode($uploaded_images) : null;
        
        // Insert product
        $query = "INSERT INTO farmer_products (
            farmer_id, product_name, category, sub_category, description, 
            price, quantity_available, quantity_unit, min_order_quantity, 
            is_organic, harvest_date, expiry_date, product_images, status
        ) VALUES (
            $farmer_id, '$product_name', '$category', '$sub_category', '$description',
            $price, $quantity_available, '$quantity_unit', $min_order_quantity,
            $is_organic, " . ($harvest_date ? "'$harvest_date'" : "NULL") . ", 
            " . ($expiry_date ? "'$expiry_date'" : "NULL") . ", 
            " . ($product_images ? "'$product_images'" : "NULL") . ", 
            '$status'
        )";
        
        if(mysqli_query($conn, $query)) {
            $success = "Product added successfully!";
        } else {
            $error = "Error adding product: " . mysqli_error($conn);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Product - Farmer Dashboard</title>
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

        .alert-warning {
            background: #fff3e0;
            color: var(--accent-dark);
            border-left: 4px solid var(--accent);
        }

        /* Form Card */
        .form-card {
            background: white;
            border-radius: 15px;
            box-shadow: var(--shadow);
            overflow: hidden;
        }

        .form-header {
            background: var(--primary-light);
            padding: 20px 30px;
            border-bottom: 2px solid var(--primary);
        }

        .form-header h2 {
            color: var(--primary-dark);
            font-size: 20px;
        }

        .form-header h2 i {
            margin-right: 10px;
            color: var(--accent);
        }

        .form-body {
            padding: 30px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group.full-width {
            grid-column: span 2;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--text-dark);
            font-size: 14px;
        }

        label .required {
            color: var(--danger);
            margin-left: 3px;
        }

        input, select, textarea {
            width: 100%;
            padding: 12px 15px;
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
            height: 100px;
            resize: vertical;
        }

        .file-input {
            padding: 10px;
            background: #f9f9f9;
            border: 2px dashed #ccc;
            cursor: pointer;
        }

        .file-input:hover {
            border-color: var(--primary);
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .checkbox-group input {
            width: auto;
        }

        .checkbox-group label {
            margin-bottom: 0;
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

        .info-text {
            font-size: 13px;
            color: var(--text-light);
            margin-top: 5px;
        }

        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .form-group.full-width {
                grid-column: span 1;
            }
            
            .form-body {
                padding: 20px;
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
                    <span><?php echo htmlspecialchars($_SESSION['farm_name'] ?? 'Farmer'); ?></span>
                </div>
                <a href="dashboard.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
            </div>
        </div>
    </header>

    <!-- Main Container -->
    <div class="main-container">
        <div class="page-header">
            <h1><i class="fas fa-plus-circle"></i> Add New Product</h1>
        </div>

        <?php if(!$is_verified): ?>
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i>
                Your account is pending verification. Products added will be visible only after admin approval.
            </div>
        <?php endif; ?>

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

        <div class="form-card">
            <div class="form-header">
                <h2><i class="fas fa-box"></i> Product Information</h2>
            </div>
            <div class="form-body">
                <form method="POST" enctype="multipart/form-data" id="productForm">
                    <div class="form-grid">
                        <div class="form-group full-width">
                            <label>Product Name <span class="required">*</span></label>
                            <input type="text" name="product_name" required placeholder="e.g., Fresh Tomatoes, Organic Rice">
                        </div>

                        <div class="form-group">
                            <label>Category <span class="required">*</span></label>
                            <select name="category" id="category" required>
                                <option value="">Select Category</option>
                                <?php foreach(array_keys($categories) as $cat): ?>
                                    <option value="<?php echo $cat; ?>"><?php echo $cat; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Sub Category</label>
                            <select name="sub_category" id="sub_category">
                                <option value="">Select Sub Category</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Price (₹) <span class="required">*</span></label>
                            <input type="number" name="price" step="0.01" min="0.01" required placeholder="0.00">
                        </div>

                        <div class="form-group">
                            <label>Quantity Available <span class="required">*</span></label>
                            <input type="number" name="quantity_available" step="0.01" min="0.01" required placeholder="0">
                        </div>

                        <div class="form-group">
                            <label>Unit <span class="required">*</span></label>
                            <select name="quantity_unit" required>
                                <option value="">Select Unit</option>
                                <option value="kg">Kilogram (kg)</option>
                                <option value="g">Gram (g)</option>
                                <option value="dozen">Dozen</option>
                                <option value="piece">Piece</option>
                                <option value="liter">Liter</option>
                                <option value="bundle">Bundle</option>
                                <option value="box">Box</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Min Order Quantity</label>
                            <input type="number" name="min_order_quantity" step="0.01" min="0" value="1" placeholder="1">
                            <div class="info-text">Minimum quantity customers can order</div>
                        </div>

                        <div class="form-group">
                            <label>Status</label>
                            <select name="status">
                                <option value="available">Available</option>
                                <option value="out_of_stock">Out of Stock</option>
                                <option value="discontinued">Discontinued</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Harvest Date</label>
                            <input type="date" name="harvest_date">
                        </div>

                        <div class="form-group">
                            <label>Expiry Date</label>
                            <input type="date" name="expiry_date">
                        </div>

                        <div class="form-group full-width">
                            <label>Description</label>
                            <textarea name="description" placeholder="Describe your product..."></textarea>
                        </div>

                        <div class="form-group full-width">
                            <label>Product Images</label>
                            <input type="file" name="product_images[]" class="file-input" multiple accept="image/*">
                            <div class="info-text">You can select multiple images. First image will be the main product image.</div>
                        </div>

                        <div class="form-group checkbox-group">
                            <input type="checkbox" name="is_organic" id="is_organic">
                            <label for="is_organic">This is an organic product</label>
                        </div>
                    </div>

                    <div class="form-actions">
                        <a href="dashboard.php" class="btn-secondary">Cancel</a>
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-save"></i> Save Product
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Dynamic subcategories
        const categories = <?php echo json_encode($categories); ?>;

        document.getElementById('category').addEventListener('change', function() {
            const category = this.value;
            const subCategorySelect = document.getElementById('sub_category');
            
            // Clear existing options
            subCategorySelect.innerHTML = '<option value="">Select Sub Category</option>';
            
            if(category && categories[category]) {
                categories[category].forEach(function(sub) {
                    const option = document.createElement('option');
                    option.value = sub;
                    option.textContent = sub;
                    subCategorySelect.appendChild(option);
                });
            }
        });

        // Form validation
        document.getElementById('productForm').addEventListener('submit', function(e) {
            const price = parseFloat(document.querySelector('input[name="price"]').value);
            const quantity = parseFloat(document.querySelector('input[name="quantity_available"]').value);
            
            if(price <= 0) {
                e.preventDefault();
                alert('Price must be greater than 0');
            }
            
            if(quantity <= 0) {
                e.preventDefault();
                alert('Quantity must be greater than 0');
            }
        });

        // Preview images
        document.querySelector('input[name="product_images[]"]').addEventListener('change', function(e) {
            const files = e.target.files;
            if(files.length > 5) {
                alert('Maximum 5 images allowed');
                this.value = '';
            }
        });
    </script>
</body>
</html>