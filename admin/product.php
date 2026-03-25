<?php
session_start();
include "../database/db.php";

// Set page title for header
$page_title = "Product Management";

// Security check
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    if (!isset($_SESSION['admin_id'])) {
        header("Location: admin_login.php");
        exit;
    }
}

error_reporting(E_ALL);
ini_set('display_errors', 1);

/* ================= AUTO DELETE EXPIRED PRODUCTS ================= */
function autoDeleteExpiredProducts($conn) {
    $today = date('Y-m-d');
    
    $expired_query = "SELECT product_id, product_img FROM farm_products 
                      WHERE expiry_date IS NOT NULL 
                      AND expiry_date < '$today'";
    $result = $conn->query($expired_query);
    
    $deleted_count = 0;
    if($result && $result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            if(!empty($row['product_img']) && file_exists("../".$row['product_img'])) {
                unlink("../".$row['product_img']);
            }
            $deleted_count++;
        }
    }
    
    $delete_query = "DELETE FROM farm_products 
                     WHERE expiry_date IS NOT NULL 
                     AND expiry_date < '$today'";
    
    if($conn->query($delete_query)) {
        $deleted = $conn->affected_rows;
        if($deleted > 0) {
            error_log("Auto-deleted $deleted expired products on " . date('Y-m-d H:i:s'));
        }
        return $deleted;
    }
    return 0;
}

$auto_deleted_count = autoDeleteExpiredProducts($conn);
if($auto_deleted_count > 0) {
    $success_msg = "🗑️ " . $auto_deleted_count . " expired product(s) automatically deleted.";
}

/* ================= IMAGE UPLOAD FUNCTION ================= */
function uploadProductImage($file){
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) return '';
    $allowedExt = ['jpg','jpeg','png','gif','webp'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt)) return '';

    $folder = "../uploads/products/";
    if (!is_dir($folder)) mkdir($folder, 0777, true);

    $newName = time().'_'.rand(100,999).'.'.$ext;
    $path = $folder.$newName;

    if (move_uploaded_file($file['tmp_name'], $path)) return "uploads/products/".$newName;
    return '';
}

/* ================= CHECK AND UPDATE EXPIRED STATUS ================= */
function updateExpiredStatus($conn) {
    $today = date('Y-m-d');
    $update_query = "UPDATE farm_products 
                     SET status = 'Out of Stock' 
                     WHERE expiry_date IS NOT NULL 
                     AND expiry_date < '$today'
                     AND status != 'Out of Stock'";
    $conn->query($update_query);
}

updateExpiredStatus($conn);

/* ================= DEFAULTS ================= */
$edit_mode = false;
$success_msg = $success_msg ?? '';
$edit_data = [
    'product_id'=>'','product_name'=>'','product_img'=>'',
    'category'=>'','description'=>'','quantity'=>'',
    'unit'=>'','price'=>'','supplier_name'=>'','supplier_contact'=>'',
    'manufacture_date'=>'','expiry_date'=>'','quality_grade'=>'A',
    'status'=>'Available'
];

// Get counts for sidebar badges (will be handled by sidebar component)
// We'll keep these for backward compatibility
$productCount = 0;
$pendingOrders = 0;
$workerCount = 0;
$farmerCount = 0;

$check = mysqli_query($conn, "SHOW TABLES LIKE 'farm_products'");
if(mysqli_num_rows($check) == 1) {
    $res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM farm_products");
    if ($res) {
        $row = mysqli_fetch_assoc($res);
        $productCount = $row['total'];
    }
}

$check = mysqli_query($conn, "SHOW TABLES LIKE 'orders'");
if(mysqli_num_rows($check) == 1) {
    $res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM orders WHERE order_status = 'pending'");
    if ($res) {
        $row = mysqli_fetch_assoc($res);
        $pendingOrders = $row['total'];
    }
}

$check = mysqli_query($conn, "SHOW TABLES LIKE 'workers'");
if(mysqli_num_rows($check) == 1) {
    $res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM workers");
    if ($res) {
        $row = mysqli_fetch_assoc($res);
        $workerCount = $row['total'];
    }
}

$check = mysqli_query($conn, "SHOW TABLES LIKE 'farmers'");
if(mysqli_num_rows($check) == 1) {
    $res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM farmers");
    if ($res) {
        $row = mysqli_fetch_assoc($res);
        $farmerCount = $row['total'];
    }
}

/* ================= ADD ================= */
if (isset($_POST['save'])) {
    if(!empty($_POST['expiry_date']) && strtotime($_POST['expiry_date']) < strtotime(date('Y-m-d'))) {
        $success_msg = "❌ Cannot add product with past expiry date!";
    } else {
        $imgPath = uploadProductImage($_FILES['product_img']);
        $stmt = $conn->prepare("INSERT INTO farm_products
            (product_name, product_img, category, description, quantity, unit, price, 
             supplier_name, supplier_contact, manufacture_date, expiry_date, quality_grade, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssissssssss",
            $_POST['product_name'], $imgPath, $_POST['category'], $_POST['description'],
            $_POST['quantity'], $_POST['unit'], $_POST['price'], 
            $_POST['supplier_name'], $_POST['supplier_contact'], 
            $_POST['manufacture_date'], $_POST['expiry_date'], 
            $_POST['quality_grade'], $_POST['status']);
        
        if($stmt->execute()) {
            $stmt->close();
            header("Location: ".$_SERVER['PHP_SELF']."?msg=added"); 
            exit;
        } else {
            $success_msg = "❌ Error adding product: " . $conn->error;
        }
    }
}

/* ================= UPDATE ================= */
elseif (isset($_POST['update'])) {
    $id = (int)$_POST['product_id'];
    
    if(!empty($_POST['expiry_date']) && strtotime($_POST['expiry_date']) < strtotime(date('Y-m-d'))) {
        $success_msg = "❌ Cannot update product with past expiry date!";
    } else {
        if (!empty($_FILES['product_img']['name'])) {
            $imgPath = uploadProductImage($_FILES['product_img']);
            $stmt = $conn->prepare("UPDATE farm_products SET
                product_name=?, category=?, description=?, quantity=?, unit=?,
                price=?, supplier_name=?, supplier_contact=?, manufacture_date=?,
                expiry_date=?, quality_grade=?, status=?, product_img=? WHERE product_id=?");
            $stmt->bind_param("sssisssssssssi",
                $_POST['product_name'], $_POST['category'], $_POST['description'],
                $_POST['quantity'], $_POST['unit'], $_POST['price'],
                $_POST['supplier_name'], $_POST['supplier_contact'],
                $_POST['manufacture_date'], $_POST['expiry_date'],
                $_POST['quality_grade'], $_POST['status'], $imgPath, $id);
        } else {
            $stmt = $conn->prepare("UPDATE farm_products SET
                product_name=?, category=?, description=?, quantity=?, unit=?,
                price=?, supplier_name=?, supplier_contact=?, manufacture_date=?,
                expiry_date=?, quality_grade=?, status=? WHERE product_id=?");
            $stmt->bind_param("sssissssssssi",
                $_POST['product_name'], $_POST['category'], $_POST['description'],
                $_POST['quantity'], $_POST['unit'], $_POST['price'],
                $_POST['supplier_name'], $_POST['supplier_contact'],
                $_POST['manufacture_date'], $_POST['expiry_date'],
                $_POST['quality_grade'], $_POST['status'], $id);
        }
        
        if($stmt->execute()) {
            $stmt->close();
            header("Location: ".$_SERVER['PHP_SELF']."?msg=updated"); 
            exit;
        } else {
            $success_msg = "❌ Error updating product: " . $conn->error;
        }
    }
}

/* ================= DELETE ================= */
elseif (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    $img_query = $conn->query("SELECT product_img FROM farm_products WHERE product_id = $id");
    if($img_query && $img_query->num_rows > 0) {
        $img_data = $img_query->fetch_assoc();
        if(!empty($img_data['product_img']) && file_exists("../".$img_data['product_img'])) {
            unlink("../".$img_data['product_img']);
        }
    }
    
    $stmt = $conn->prepare("DELETE FROM farm_products WHERE product_id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute(); 
    $stmt->close();
    header("Location: ".$_SERVER['PHP_SELF']."?msg=deleted"); 
    exit;
}

/* ================= EDIT ================= */
elseif (isset($_GET['edit'])) {
    $edit_mode = true;
    $id = (int)$_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM farm_products WHERE product_id=?");
    $stmt->bind_param("i",$id);
    $stmt->execute();
    $edit_data = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

/* ================= FETCH ================= */
$result = $conn->query("SELECT * FROM farm_products ORDER BY product_id DESC");

/* ================= MSG ================= */
if (isset($_GET['msg'])) {
    $success_msg = $_GET['msg']=='added' ? "✅ Product added successfully!" : 
                   ($_GET['msg']=='updated' ? "✅ Product updated successfully!" : 
                   "✅ Product deleted successfully!");
}

// Get product stats
$productStats = [
    'total' => 0,
    'available' => 0,
    'low_stock' => 0,
    'out_of_stock' => 0
];

$check = mysqli_query($conn, "SHOW TABLES LIKE 'farm_products'");
if(mysqli_num_rows($check) == 1) {
    $productStats['total'] = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as cnt FROM farm_products"))['cnt'];
    $productStats['available'] = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as cnt FROM farm_products WHERE status = 'Available'"))['cnt'];
    $productStats['low_stock'] = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as cnt FROM farm_products WHERE quantity < 10 AND quantity > 0"))['cnt'];
    $productStats['out_of_stock'] = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as cnt FROM farm_products WHERE quantity <= 0 OR status = 'Out of Stock'"))['cnt'];
}

// Include header
include 'components/header.php';

// Include sidebar
include 'components/sidebar.php';
?>

<main class="main-content">
    <div class="top-header">
        <div class="header-title">
            <h1>
                <i class='bx bx-package'></i>
                Product Management
            </h1>
            <p>Manage your farm products inventory</p>
        </div>
        
        <div class="header-actions">
            <div class="user-profile">
                <i class='bx bx-user-circle'></i>
                <span>Administrator</span>
            </div>
        </div>
    </div>

    <!-- Auto Delete Info -->
    <div class="auto-delete-info">
        <i class='bx bx-clock'></i>
        <span>Products expire automatically every day. Expired products are permanently deleted.</span>
    </div>

    <!-- Stats -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">
                <i class='bx bx-package'></i>
            </div>
            <div class="stat-info">
                <h3>Total Products</h3>
                <div class="stat-number"><?php echo $productStats['total']; ?></div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class='bx bx-check-circle'></i>
            </div>
            <div class="stat-info">
                <h3>Available</h3>
                <div class="stat-number available"><?php echo $productStats['available']; ?></div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class='bx bx-warning'></i>
            </div>
            <div class="stat-info">
                <h3>Low Stock</h3>
                <div class="stat-number low"><?php echo $productStats['low_stock']; ?></div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class='bx bx-x-circle'></i>
            </div>
            <div class="stat-info">
                <h3>Out of Stock</h3>
                <div class="stat-number out"><?php echo $productStats['out_of_stock']; ?></div>
            </div>
        </div>
    </div>

    <!-- Success Message -->
    <?php if($success_msg): ?>
        <div class="alert alert-success">
            <i class='bx bx-check-circle'></i>
            <?php echo $success_msg; ?>
        </div>
    <?php endif; ?>

    <!-- Add/Edit Form -->
    <div class="form-card">
        <h2>
            <i class='bx <?php echo $edit_mode ? 'bx-edit' : 'bx-plus-circle'; ?>'></i>
            <?php echo $edit_mode ? 'Edit Product' : 'Add New Product'; ?>
        </h2>
        
        <form class="product-form" method="POST" enctype="multipart/form-data" onsubmit="return validateForm()">
            <?php if($edit_mode): ?>
                <input type="hidden" name="product_id" value="<?php echo $edit_data['product_id']; ?>">
            <?php endif; ?>

            <div class="form-row">
                <input type="text" name="product_name" placeholder="Product Name *" 
                       value="<?php echo htmlspecialchars($edit_data['product_name']); ?>" required>
                <input type="file" name="product_img" accept="image/*" 
                       <?php echo $edit_mode ? '' : 'required'; ?>>
            </div>

            <div class="form-row">
                <select name="category" required>
                    <option value="">Select Category *</option>
                    <optgroup label="Farm Inputs">
                        <option value="Seeds" <?php if($edit_data['category']=='Seeds') echo "selected"; ?>>🌱 Seeds</option>
                        <option value="Fertilizer" <?php if($edit_data['category']=='Fertilizer') echo "selected"; ?>>🧪 Fertilizer</option>
                        <option value="Pesticide" <?php if($edit_data['category']=='Pesticide') echo "selected"; ?>>🐛 Pesticide</option>
                        <option value="Equipment" <?php if($edit_data['category']=='Equipment') echo "selected"; ?>>🔧 Equipment</option>
                    </optgroup>
                    <optgroup label="Fresh Produce">
                        <option value="Fresh Vegetables" <?php if($edit_data['category']=='Fresh Vegetables') echo "selected"; ?>>🥬 Fresh Vegetables</option>
                        <option value="Fresh Fruits" <?php if($edit_data['category']=='Fresh Fruits') echo "selected"; ?>>🍎 Fresh Fruits</option>
                        <option value="Harvest" <?php if($edit_data['category']=='Harvest') echo "selected"; ?>>🌾 Harvest</option>
                    </optgroup>
                    <optgroup label="Grains & Pulses">
                        <option value="Rice & Grains" <?php if($edit_data['category']=='Rice & Grains') echo "selected"; ?>>🍚 Rice & Grains</option>
                        <option value="Pulses & Lentils" <?php if($edit_data['category']=='Pulses & Lentils') echo "selected"; ?>>🫘 Pulses & Lentils</option>
                    </optgroup>
                    <optgroup label="Dairy & Animal Products">
                        <option value="Dairy Products" <?php if($edit_data['category']=='Dairy Products') echo "selected"; ?>>🥛 Dairy Products</option>
                        <option value="Eggs & Poultry" <?php if($edit_data['category']=='Eggs & Poultry') echo "selected"; ?>>🥚 Eggs & Poultry</option>
                        <option value="Honey" <?php if($edit_data['category']=='Honey') echo "selected"; ?>>🍯 Honey</option>
                    </optgroup>
                    <option value="Other" <?php if($edit_data['category']=='Other') echo "selected"; ?>>📦 Other</option>
                </select>

                <input type="number" name="quantity" placeholder="Quantity *" 
                       value="<?php echo $edit_data['quantity']; ?>" required min="0">

                <select name="unit" required>
                    <option value="">Select Unit *</option>
                    <?php $units = ['kg' => 'Kilogram', 'g' => 'Gram', 'litre' => 'Litre', 'ml' => 'Milliliter', 'pcs' => 'Pieces', 'bags' => 'Bags'];
                    foreach($units as $val => $label): ?>
                        <option value="<?php echo $val; ?>" <?php if($edit_data['unit']==$val) echo "selected"; ?>><?php echo $label; ?> (<?php echo $val; ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-row">
                <input type="number" name="price" placeholder="Price (₹) *" 
                       value="<?php echo $edit_data['price']; ?>" required min="0" step="0.01">
                <input type="text" name="supplier_name" placeholder="Supplier Name" value="<?php echo htmlspecialchars($edit_data['supplier_name']); ?>">
                <input type="text" name="supplier_contact" placeholder="Supplier Contact" value="<?php echo htmlspecialchars($edit_data['supplier_contact']); ?>">
            </div>

            <div class="form-row">
                <input type="date" name="manufacture_date" value="<?php echo $edit_data['manufacture_date']; ?>" min="2000-01-01" max="<?php echo date('Y-m-d'); ?>">
                <input type="date" name="expiry_date" value="<?php echo $edit_data['expiry_date']; ?>" min="<?php echo date('Y-m-d'); ?>" id="expiry_date">
                <select name="quality_grade">
                    <option value="A" <?php if($edit_data['quality_grade']=='A') echo "selected"; ?>>A - Premium</option>
                    <option value="B" <?php if($edit_data['quality_grade']=='B') echo "selected"; ?>>B - Standard</option>
                    <option value="C" <?php if($edit_data['quality_grade']=='C') echo "selected"; ?>>C - Economy</option>
                </select>
                <select name="status">
                    <option value="Available" <?php if($edit_data['status']=='Available') echo "selected"; ?>>✅ Available</option>
                    <option value="Low Stock" <?php if($edit_data['status']=='Low Stock') echo "selected"; ?>>⚠️ Low Stock</option>
                    <option value="Out of Stock" <?php if($edit_data['status']=='Out of Stock') echo "selected"; ?>>❌ Out of Stock</option>
                </select>
            </div>

            <div class="form-row">
                <textarea name="description" placeholder="Product Description" rows="3"><?php echo htmlspecialchars($edit_data['description']); ?></textarea>
            </div>

            <div class="form-actions">
                <?php if($edit_mode): ?>
                    <button type="submit" name="update" class="btn-update">
                        <i class='bx bx-save'></i> Update Product
                    </button>
                    <a href="<?php echo $_SERVER['PHP_SELF']; ?>" class="btn-cancel">
                        <i class='bx bx-x'></i> Cancel
                    </a>
                <?php else: ?>
                    <button type="submit" name="save" class="btn-save">
                        <i class='bx bx-plus-circle'></i> Add Product
                    </button>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Products Table -->
    <div class="table-card">
        <div class="table-header">
            <h2><i class='bx bx-box'></i> All Products</h2>
            <span class="product-count"><i class='bx bx-database'></i> Total: <?php echo $result->num_rows; ?></span>
        </div>

        <div class="table-container">
            <table class="products-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Image</th>
                        <th>Product Name</th>
                        <th>Category</th>
                        <th>Stock</th>
                        <th>Price</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($result && $result->num_rows > 0): ?>
                        <?php while($row = $result->fetch_assoc()): ?>
                            <?php 
                            $is_expired = !empty($row['expiry_date']) && strtotime($row['expiry_date']) < time();
                            $stock_class = '';
                            if($is_expired || $row['quantity'] <= 0) $stock_class = 'out-of-stock';
                            elseif($row['quantity'] < 10) $stock_class = 'low-stock';
                            ?>
                            <tr class="<?php echo $is_expired ? 'expired-row' : ''; ?>">
                                <td><strong>#<?php echo $row['product_id']; ?></strong></td>
                                <td>
                                    <?php if($row['product_img']): ?>
                                        <img src="../<?php echo $row['product_img']; ?>" class="product-img" onerror="this.onerror=null; this.src='https://via.placeholder.com/50x50?text=No+Image';">
                                    <?php else: ?>
                                        <div style="width:50px;height:50px;background:#f5f5f5;border-radius:8px;display:flex;align-items:center;justify-content:center;"><i class='bx bx-image' style="color:#ccc;"></i></div>
                                    <?php endif; ?>
                                </td>
                                <td><strong><?php echo htmlspecialchars($row['product_name']); ?></strong></td>
                                <td><span class="badge badge-category"><?php echo htmlspecialchars($row['category']); ?></span></td>
                                <td><strong><?php echo $row['quantity']; ?></strong> <?php echo $row['unit']; ?></td>
                                <td><span class="price">₹<?php echo number_format($row['price'], 2); ?></span></td>
                                <td>
                                    <span class="badge badge-status <?php echo $stock_class; ?>">
                                        <?php if($is_expired): ?><i class='bx bx-clock'></i> Expired
                                        <?php elseif($row['status'] == 'Available'): ?><i class='bx bx-check-circle'></i> Available
                                        <?php elseif($row['status'] == 'Low Stock'): ?><i class='bx bx-warning'></i> Low Stock
                                        <?php else: ?><i class='bx bx-x-circle'></i> Out of Stock
                                        <?php endif; ?>
                                    </span>
                                </td>
                                <td class="action-buttons">
                                    <?php if(!$is_expired): ?>
                                        <a class="btn-edit" href="?edit=<?php echo $row['product_id']; ?>"><i class='bx bx-edit'></i> Edit</a>
                                    <?php endif; ?>
                                    <a class="btn-delete" href="?delete=<?php echo $row['product_id']; ?>" onclick="return confirm('Delete <?php echo addslashes($row['product_name']); ?>?')"><i class='bx bx-trash'></i> Delete</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="no-data">
                                <i class='bx bx-box-open'></i>
                                <h3>No Products Found</h3>
                                <p>Start by adding your first product.</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<style>
    /* Product Management specific styles */
    .auto-delete-info {
        background: #e8f5e9;
        border: 1px solid #2e7d32;
        border-radius: 8px;
        padding: 10px 15px;
        margin-bottom: 15px;
        display: flex;
        align-items: center;
        gap: 10px;
        color: #2e7d32;
        font-size: 13px;
    }

    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }

    .stat-card {
        background: white;
        border-radius: 12px;
        padding: 24px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        display: flex;
        align-items: center;
        gap: 20px;
        transition: all 0.3s ease;
        border: 1px solid #e2e8f0;
        position: relative;
    }

    .stat-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 4px;
        height: 100%;
        background: #2e7d32;
        border-radius: 12px 0 0 12px;
    }

    .stat-card:nth-child(1)::before { background: #2e7d32; }
    .stat-card:nth-child(2)::before { background: #4caf50; }
    .stat-card:nth-child(3)::before { background: #ff9800; }
    .stat-card:nth-child(4)::before { background: #f44336; }

    .stat-icon {
        width: 60px;
        height: 60px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
    }

    .stat-card:nth-child(1) .stat-icon { background: #e8f5e9; color: #2e7d32; }
    .stat-card:nth-child(2) .stat-icon { background: #e8f5e9; color: #4caf50; }
    .stat-card:nth-child(3) .stat-icon { background: #fff3e0; color: #ff9800; }
    .stat-card:nth-child(4) .stat-icon { background: #ffebee; color: #f44336; }

    .stat-info h3 {
        font-size: 13px;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 5px;
    }

    .stat-info .stat-number {
        font-size: 28px;
        font-weight: 700;
        color: #1e293b;
    }

    .stat-info .stat-number.available { color: #4caf50; }
    .stat-info .stat-number.low { color: #ff9800; }
    .stat-info .stat-number.out { color: #f44336; }

    .alert {
        padding: 15px 20px;
        border-radius: 12px;
        margin-bottom: 25px;
        display: flex;
        align-items: center;
        gap: 12px;
        font-size: 15px;
        animation: slideDown 0.3s ease;
    }

    @keyframes slideDown {
        from { opacity: 0; transform: translateY(-20px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .alert-success { background: #e8f5e9; color: #2e7d32; border-left: 4px solid #2e7d32; }

    .form-card {
        background: white;
        border-radius: 12px;
        padding: 30px;
        margin-bottom: 30px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        border: 1px solid #e2e8f0;
    }

    .form-card h2 {
        color: #2e7d32;
        font-size: 20px;
        margin-bottom: 25px;
        padding-bottom: 15px;
        border-bottom: 2px solid #f8fafc;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .product-form { display: flex; flex-direction: column; gap: 20px; }

    .form-row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 20px;
    }

    .form-row input,
    .form-row select,
    .form-row textarea {
        width: 100%;
        padding: 12px 15px;
        border: 2px solid #e2e8f0;
        border-radius: 8px;
        font-size: 14px;
        transition: all 0.3s;
        background: #f8fafc;
    }

    .form-row input:focus,
    .form-row select:focus,
    .form-row textarea:focus {
        border-color: #2e7d32;
        outline: none;
        background: white;
        box-shadow: 0 0 0 3px rgba(46,125,50,0.1);
    }

    .form-actions {
        display: flex;
        gap: 15px;
        justify-content: flex-end;
        margin-top: 10px;
    }

    .btn-save, .btn-update {
        background: #2e7d32;
        color: white;
        padding: 12px 30px;
        border: none;
        border-radius: 8px;
        font-size: 15px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .btn-save:hover, .btn-update:hover {
        background: #1b5e20;
        transform: translateY(-2px);
    }

    .btn-cancel {
        background: #f8fafc;
        color: #64748b;
        padding: 12px 30px;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        font-size: 15px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .btn-cancel:hover { background: #ffebee; color: #f44336; border-color: #f44336; }

    .table-card {
        background: white;
        border-radius: 12px;
        padding: 25px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        border: 1px solid #e2e8f0;
    }

    .table-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 25px;
        padding-bottom: 15px;
        border-bottom: 2px solid #e2e8f0;
    }

    .table-header h2 {
        color: #1e293b;
        font-size: 18px;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .product-count {
        background: #2e7d32;
        color: white;
        padding: 8px 15px;
        border-radius: 20px;
        font-weight: 600;
        font-size: 14px;
    }

    .table-container { overflow-x: auto; }

    .products-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 14px;
    }

    .products-table thead { background: #f8fafc; }
    .products-table th {
        padding: 14px;
        text-align: left;
        font-weight: 600;
        color: #64748b;
        font-size: 12px;
        text-transform: uppercase;
        border-bottom: 2px solid #e2e8f0;
    }

    .products-table td {
        padding: 14px;
        border-bottom: 1px solid #e2e8f0;
        vertical-align: middle;
    }

    .products-table tbody tr:hover { background: #f8fafc; }
    .products-table tr.expired-row { background: #fff3f3; opacity: 0.8; }

    .badge {
        display: inline-block;
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
    }

    .badge-category { background: #e8f5e9; color: #2e7d32; }
    .badge-status { background: #e3f2fd; color: #2196f3; }
    .badge-status.out-of-stock { background: #ffebee; color: #f44336; }
    .badge-status.low-stock { background: #fff8e1; color: #ff8f00; }

    .action-buttons { display: flex; gap: 8px; }

    .btn-edit {
        background: #2196f3;
        color: white;
        padding: 6px 12px;
        border-radius: 5px;
        text-decoration: none;
        font-size: 12px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        transition: all 0.3s;
    }

    .btn-edit:hover { background: #1976d2; }

    .btn-delete {
        background: #f44336;
        color: white;
        padding: 6px 12px;
        border-radius: 5px;
        text-decoration: none;
        font-size: 12px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        transition: all 0.3s;
    }

    .btn-delete:hover { background: #c62828; }

    .product-img {
        width: 50px;
        height: 50px;
        border-radius: 8px;
        object-fit: cover;
        border: 2px solid #e2e8f0;
    }

    .price { font-weight: 700; color: #2e7d32; }

    .no-data { text-align: center; padding: 60px !important; }
    .no-data i { font-size: 60px; color: #ccc; margin-bottom: 15px; }

    @media (max-width: 1200px) { 
        .form-row { grid-template-columns: repeat(2, 1fr); } 
    }
    
    @media (max-width: 768px) {
        .form-row { grid-template-columns: 1fr; }
        .stats-grid { grid-template-columns: 1fr; }
        .table-header { flex-direction: column; gap: 10px; }
        .action-buttons { flex-direction: column; }
        .btn-edit, .btn-delete { justify-content: center; }
    }
</style>

<script>
    setTimeout(() => { document.querySelectorAll('.alert').forEach(a => a.remove()); }, 3000);

    function validateForm() {
        const expiryDate = document.getElementById('expiry_date');
        if(expiryDate && expiryDate.value) {
            const today = new Date().toISOString().split('T')[0];
            if(expiryDate.value < today) {
                alert('❌ Expiry date cannot be in the past!');
                expiryDate.focus();
                return false;
            }
        }
        return true;
    }
</script>

<?php
// Close body and html tags
?>
</body>
</html>