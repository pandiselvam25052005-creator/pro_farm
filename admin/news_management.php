<?php
session_start();
include_once "../database/db.php";

// Set page title for header
$page_title = "News & Price Management";

// Check admin authentication
if(!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    if(!isset($_SESSION['admin_id'])){
        header("Location: admin_login.php");
        exit;
    }
}

// Handle form submissions
$message = '';
$message_type = '';

// Delete record
if(isset($_GET['delete']) && isset($_GET['type'])) {
    $id = (int)$_GET['delete'];
    $type = mysqli_real_escape_string($conn, $_GET['type']);
    
    if($type == 'news') {
        $query = "DELETE FROM market_news WHERE news_id = $id";
        $message = "News article deleted successfully!";
    } elseif($type == 'price') {
        $query = "DELETE FROM market_prices WHERE price_id = $id";
        $message = "Price entry deleted successfully!";
    }
    
    if(mysqli_query($conn, $query)) {
        $message_type = 'success';
    }
}

// Add/Update News
if(isset($_POST['save_news'])) {
    $news_id = (int)$_POST['news_id'];
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $content = mysqli_real_escape_string($conn, $_POST['content']);
    $category = mysqli_real_escape_string($conn, $_POST['category']);
    $source = mysqli_real_escape_string($conn, $_POST['source']);
    $author = mysqli_real_escape_string($conn, $_POST['author']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    $published_date = $_POST['published_date'] ?: date('Y-m-d H:i:s');

    // Handle image upload
    $image = '';
    if(isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $target_dir = "../uploads/news/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        $image = time() . '_' . basename($_FILES['image']['name']);
        move_uploaded_file($_FILES['image']['tmp_name'], $target_dir . $image);
    }

    if($news_id > 0) {
        // Update
        if($image) {
            $query = "UPDATE market_news SET 
                      title='$title', content='$content', category='$category', 
                      image='$image', source='$source', author='$author', 
                      status='$status', is_featured=$is_featured, published_date='$published_date'
                      WHERE news_id=$news_id";
        } else {
            $query = "UPDATE market_news SET 
                      title='$title', content='$content', category='$category', 
                      source='$source', author='$author', status='$status', 
                      is_featured=$is_featured, published_date='$published_date'
                      WHERE news_id=$news_id";
        }
        $message = "News article updated successfully!";
    } else {
        // Insert
        $query = "INSERT INTO market_news (title, content, category, image, source, author, status, is_featured, published_date) 
                  VALUES ('$title', '$content', '$category', '$image', '$source', '$author', '$status', $is_featured, '$published_date')";
        $message = "News article added successfully!";
    }
    
    if(mysqli_query($conn, $query)) {
        $message_type = 'success';
        // Clear edit data after successful save
        $edit_news = null;
    } else {
        $message = "Error: " . mysqli_error($conn);
        $message_type = 'error';
    }
}

// Add/Update Price
if(isset($_POST['save_price'])) {
    $price_id = (int)$_POST['price_id'];
    $commodity = mysqli_real_escape_string($conn, $_POST['commodity']);
    $category = mysqli_real_escape_string($conn, $_POST['category']);
    $variety = mysqli_real_escape_string($conn, $_POST['variety']);
    $min_price = (float)$_POST['min_price'];
    $max_price = (float)$_POST['max_price'];
    $modal_price = (float)$_POST['modal_price'];
    $unit = mysqli_real_escape_string($conn, $_POST['unit']);
    $market_name = mysqli_real_escape_string($conn, $_POST['market_name']);
    $district = mysqli_real_escape_string($conn, $_POST['district']);
    $state = mysqli_real_escape_string($conn, $_POST['state']);
    $price_date = mysqli_real_escape_string($conn, $_POST['price_date']);
    $trend = mysqli_real_escape_string($conn, $_POST['trend']);

    if($price_id > 0) {
        $query = "UPDATE market_prices SET 
                  commodity='$commodity', category='$category', variety='$variety',
                  min_price=$min_price, max_price=$max_price, modal_price=$modal_price,
                  unit='$unit', market_name='$market_name', district='$district',
                  state='$state', price_date='$price_date', trend='$trend'
                  WHERE price_id=$price_id";
        $message = "Price entry updated successfully!";
    } else {
        $query = "INSERT INTO market_prices (commodity, category, variety, min_price, max_price, modal_price, unit, market_name, district, state, price_date, trend) 
                  VALUES ('$commodity', '$category', '$variety', $min_price, $max_price, $modal_price, '$unit', '$market_name', '$district', '$state', '$price_date', '$trend')";
        $message = "Price entry added successfully!";
    }
    
    if(mysqli_query($conn, $query)) {
        $message_type = 'success';
        $edit_price = null;
    } else {
        $message = "Error: " . mysqli_error($conn);
        $message_type = 'error';
    }
}

// Get data for editing
$edit_news = null;
$edit_price = null;
if(isset($_GET['edit_news'])) {
    $id = (int)$_GET['edit_news'];
    $result = mysqli_query($conn, "SELECT * FROM market_news WHERE news_id = $id");
    $edit_news = mysqli_fetch_assoc($result);
}
if(isset($_GET['edit_price'])) {
    $id = (int)$_GET['edit_price'];
    $result = mysqli_query($conn, "SELECT * FROM market_prices WHERE price_id = $id");
    $edit_price = mysqli_fetch_assoc($result);
}

// Get all news and prices
$news_result = mysqli_query($conn, "SELECT * FROM market_news ORDER BY created_at DESC");
$prices_result = mysqli_query($conn, "SELECT * FROM market_prices ORDER BY price_date DESC, commodity ASC");
$categories = ['Vegetables', 'Fruits', 'Grains', 'Pulses', 'Spices', 'Others'];
$news_categories = ['Market News', 'Price Update', 'Government Scheme', 'Weather Alert', 'Farming Tips'];
$trends = ['up', 'down', 'stable'];

// Include header
include 'components/header.php';

// Include sidebar
include 'components/sidebar.php';
?>

<main class="main-content">
    <div class="top-header">
        <div class="header-title">
            <h1>
                <i class="fas fa-newspaper"></i>
                News & Market Price Management
            </h1>
            <p>Manage market news articles and commodity price updates</p>
        </div>
        
        <div class="header-actions">
            <button class="btn-primary" onclick="openModal('newsModal')">
                <i class="fas fa-plus"></i> Add News
            </button>
            <button class="btn-success" onclick="openModal('priceModal')">
                <i class="fas fa-plus"></i> Add Price
            </button>
            <div class="user-profile">
                <i class='bx bx-user-circle'></i>
                <span>Administrator</span>
            </div>
        </div>
    </div>

    <!-- Message -->
    <?php if($message): ?>
        <div class="alert alert-<?php echo $message_type; ?>">
            <i class="fas fa-<?php echo $message_type == 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <!-- Tabs -->
    <div class="tabs">
        <button class="tab active" onclick="showTab('news')">
            <i class="fas fa-newspaper"></i> News Articles
        </button>
        <button class="tab" onclick="showTab('prices')">
            <i class="fas fa-chart-line"></i> Market Prices
        </button>
    </div>

    <!-- News Tab -->
    <div id="newsTab" class="tab-pane active">
        <div class="table-card">
            <div class="table-header">
                <h2><i class="fas fa-list"></i> All News Articles</h2>
                <span class="table-count">
                    <i class="fas fa-newspaper"></i> Total: <?php echo mysqli_num_rows($news_result); ?>
                </span>
            </div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Category</th>
                            <th>Author</th>
                            <th>Published</th>
                            <th>Views</th>
                            <th>Status</th>
                            <th>Featured</th>
                            <th>Actions</th>
                        </thead>
                        <tbody>
                            <?php if(mysqli_num_rows($news_result) > 0): ?>
                                <?php while($news = mysqli_fetch_assoc($news_result)): ?>
                                    <tr>
                                        <td data-label="ID">#<?php echo $news['news_id']; ?></td>
                                        <td data-label="Title">
                                            <strong><?php echo htmlspecialchars(substr($news['title'], 0, 50)); ?></strong>
                                            <?php if(strlen($news['title']) > 50) echo '...'; ?>
                                        </td>
                                        <td data-label="Category">
                                            <span class="category-badge"><?php echo $news['category']; ?></span>
                                        </td>
                                        <td data-label="Author"><?php echo $news['author'] ?: 'FarmCare'; ?></td>
                                        <td data-label="Published"><?php echo date('d-m-Y', strtotime($news['published_date'])); ?></td>
                                        <td data-label="Views">
                                            <i class="fas fa-eye"></i> <?php echo number_format($news['views']); ?>
                                        </td>
                                        <td data-label="Status">
                                            <span class="status-badge status-<?php echo $news['status']; ?>">
                                                <?php echo ucfirst($news['status']); ?>
                                            </span>
                                        </td>
                                        <td data-label="Featured" class="text-center">
                                            <?php if($news['is_featured']): ?>
                                                <i class="fas fa-star featured-star"></i>
                                            <?php else: ?>
                                                <i class="far fa-star"></i>
                                            <?php endif; ?>
                                        </td>
                                        <td data-label="Actions">
                                            <div class="action-buttons">
                                                <a href="?edit_news=<?php echo $news['news_id']; ?>" class="btn-edit" title="Edit">
                                                    <i class="fas fa-edit"></i> Edit
                                                </a>
                                                <a href="?delete=<?php echo $news['news_id']; ?>&type=news" class="btn-delete" onclick="return confirm('Delete this article?')" title="Delete">
                                                    <i class="fas fa-trash-alt"></i> Delete
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="9" class="no-data">
                                        <i class="fas fa-newspaper"></i>
                                        <h3>No News Articles Found</h3>
                                        <p>Add your first news article using the button above.</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Prices Tab -->
        <div id="pricesTab" class="tab-pane">
            <div class="table-card">
                <div class="table-header">
                    <h2><i class="fas fa-chart-line"></i> All Market Prices</h2>
                    <span class="table-count">
                        <i class="fas fa-tag"></i> Total: <?php echo mysqli_num_rows($prices_result); ?>
                    </span>
                </div>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Commodity</th>
                                <th>Variety</th>
                                <th>Market</th>
                                <th>Min (₹)</th>
                                <th>Max (₹)</th>
                                <th>Modal (₹)</th>
                                <th>Unit</th>
                                <th>Trend</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(mysqli_num_rows($prices_result) > 0): ?>
                                <?php while($price = mysqli_fetch_assoc($prices_result)): ?>
                                    <tr>
                                        <td data-label="Date">
                                            <i class="far fa-calendar-alt"></i> <?php echo date('d-m-Y', strtotime($price['price_date'])); ?>
                                        </td>
                                        <td data-label="Commodity">
                                            <strong><?php echo htmlspecialchars($price['commodity']); ?></strong>
                                        </td>
                                        <td data-label="Variety"><?php echo $price['variety'] ?: '-'; ?></td>
                                        <td data-label="Market"><?php echo $price['market_name'] ?: 'All Markets'; ?></td>
                                        <td data-label="Min" class="price-cell">₹<?php echo number_format($price['min_price'], 2); ?></td>
                                        <td data-label="Max" class="price-cell">₹<?php echo number_format($price['max_price'], 2); ?></td>
                                        <td data-label="Modal" class="price-cell"><strong>₹<?php echo number_format($price['modal_price'], 2); ?></strong></td>
                                        <td data-label="Unit">/<?php echo $price['unit']; ?></td>
                                        <td data-label="Trend">
                                            <span class="trend-badge <?php echo $price['trend']; ?>">
                                                <i class="fas fa-arrow-<?php echo $price['trend'] == 'up' ? 'up' : ($price['trend'] == 'down' ? 'down' : 'right'); ?>"></i>
                                                <?php echo ucfirst($price['trend']); ?>
                                            </span>
                                        </td>
                                        <td data-label="Actions">
                                            <div class="action-buttons">
                                                <a href="?edit_price=<?php echo $price['price_id']; ?>" class="btn-edit" title="Edit">
                                                    <i class="fas fa-edit"></i> Edit
                                                </a>
                                                <a href="?delete=<?php echo $price['price_id']; ?>&type=price" class="btn-delete" onclick="return confirm('Delete this price entry?')" title="Delete">
                                                    <i class="fas fa-trash-alt"></i> Delete
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="10" class="no-data">
                                        <i class="fas fa-chart-line"></i>
                                        <h3>No Price Entries Found</h3>
                                        <p>Add your first price entry using the button above.</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <!-- News Modal -->
    <div class="modal" id="newsModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-<?php echo $edit_news ? 'edit' : 'plus'; ?>"></i> <?php echo $edit_news ? 'Edit News' : 'Add News'; ?></h3>
                <span class="modal-close" onclick="closeModal('newsModal')">&times;</span>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="news_id" value="<?php echo $edit_news['news_id'] ?? 0; ?>">
                    
                    <div class="form-group">
                        <label><i class="fas fa-heading"></i> Title *</label>
                        <input type="text" name="title" value="<?php echo htmlspecialchars($edit_news['title'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-paragraph"></i> Content *</label>
                        <textarea name="content" rows="6" required><?php echo htmlspecialchars($edit_news['content'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-tag"></i> Category *</label>
                            <select name="category" required>
                                <option value="">Select Category</option>
                                <?php foreach($news_categories as $cat): ?>
                                    <option value="<?php echo $cat; ?>" <?php echo (($edit_news['category'] ?? '') == $cat) ? 'selected' : ''; ?>>
                                        <?php echo $cat; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label><i class="fas fa-image"></i> Image</label>
                            <input type="file" name="image" accept="image/*">
                            <?php if(!empty($edit_news['image'])): ?>
                                <small class="form-hint">Current: <?php echo $edit_news['image']; ?></small>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-globe"></i> Source</label>
                            <input type="text" name="source" value="<?php echo htmlspecialchars($edit_news['source'] ?? ''); ?>" placeholder="e.g., Times of India">
                        </div>

                        <div class="form-group">
                            <label><i class="fas fa-user"></i> Author</label>
                            <input type="text" name="author" value="<?php echo htmlspecialchars($edit_news['author'] ?? 'FarmCare'); ?>">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-calendar-alt"></i> Published Date</label>
                            <input type="datetime-local" name="published_date" 
                                   value="<?php echo $edit_news ? date('Y-m-d\TH:i', strtotime($edit_news['published_date'])) : date('Y-m-d\TH:i'); ?>">
                        </div>

                        <div class="form-group">
                            <label><i class="fas fa-flag-checkered"></i> Status</label>
                            <select name="status">
                                <option value="published" <?php echo (($edit_news['status'] ?? '') == 'published') ? 'selected' : ''; ?>>Published</option>
                                <option value="draft" <?php echo (($edit_news['status'] ?? '') == 'draft') ? 'selected' : ''; ?>>Draft</option>
                                <option value="archived" <?php echo (($edit_news['status'] ?? '') == 'archived') ? 'selected' : ''; ?>>Archived</option>
                            </select>
                        </div>
                    </div>

                    <div class="checkbox-group">
                        <input type="checkbox" name="is_featured" id="is_featured" <?php echo (($edit_news['is_featured'] ?? 0) ? 'checked' : ''); ?>>
                        <label for="is_featured"><i class="fas fa-star"></i> Feature this article (highlighted on homepage)</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel" onclick="closeModal('newsModal')">Cancel</button>
                    <button type="submit" name="save_news" class="btn-save">Save Article</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Price Modal -->
    <div class="modal" id="priceModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-<?php echo $edit_price ? 'edit' : 'plus'; ?>"></i> <?php echo $edit_price ? 'Edit Price' : 'Add Price'; ?></h3>
                <span class="modal-close" onclick="closeModal('priceModal')">&times;</span>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="price_id" value="<?php echo $edit_price['price_id'] ?? 0; ?>">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-apple-alt"></i> Commodity *</label>
                            <input type="text" name="commodity" value="<?php echo htmlspecialchars($edit_price['commodity'] ?? ''); ?>" required>
                        </div>

                        <div class="form-group">
                            <label><i class="fas fa-tag"></i> Category *</label>
                            <select name="category" required>
                                <option value="">Select Category</option>
                                <?php foreach($categories as $cat): ?>
                                    <option value="<?php echo $cat; ?>" <?php echo (($edit_price['category'] ?? '') == $cat) ? 'selected' : ''; ?>>
                                        <?php echo $cat; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-leaf"></i> Variety</label>
                            <input type="text" name="variety" value="<?php echo htmlspecialchars($edit_price['variety'] ?? ''); ?>" placeholder="e.g., Desi, Hybrid">
                        </div>

                        <div class="form-group">
                            <label><i class="fas fa-weight-hanging"></i> Unit *</label>
                            <select name="unit" required>
                                <option value="kg" <?php echo (($edit_price['unit'] ?? '') == 'kg') ? 'selected' : ''; ?>>Kilogram (kg)</option>
                                <option value="quintal" <?php echo (($edit_price['unit'] ?? '') == 'quintal') ? 'selected' : ''; ?>>Quintal</option>
                                <option value="ton" <?php echo (($edit_price['unit'] ?? '') == 'ton') ? 'selected' : ''; ?>>Ton</option>
                                <option value="dozen" <?php echo (($edit_price['unit'] ?? '') == 'dozen') ? 'selected' : ''; ?>>Dozen</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-arrow-down"></i> Min Price (₹) *</label>
                            <input type="number" step="0.01" name="min_price" value="<?php echo $edit_price['min_price'] ?? ''; ?>" required>
                        </div>

                        <div class="form-group">
                            <label><i class="fas fa-arrow-up"></i> Max Price (₹) *</label>
                            <input type="number" step="0.01" name="max_price" value="<?php echo $edit_price['max_price'] ?? ''; ?>" required>
                        </div>

                        <div class="form-group">
                            <label><i class="fas fa-chart-line"></i> Modal Price (₹) *</label>
                            <input type="number" step="0.01" name="modal_price" value="<?php echo $edit_price['modal_price'] ?? ''; ?>" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-store"></i> Market Name</label>
                            <input type="text" name="market_name" value="<?php echo htmlspecialchars($edit_price['market_name'] ?? ''); ?>" placeholder="e.g., Azadpur Mandi">
                        </div>

                        <div class="form-group">
                            <label><i class="fas fa-map-marker-alt"></i> District</label>
                            <input type="text" name="district" value="<?php echo htmlspecialchars($edit_price['district'] ?? ''); ?>">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-map"></i> State</label>
                            <input type="text" name="state" value="<?php echo htmlspecialchars($edit_price['state'] ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label><i class="fas fa-calendar-day"></i> Price Date *</label>
                            <input type="date" name="price_date" value="<?php echo $edit_price['price_date'] ?? date('Y-m-d'); ?>" required>
                        </div>

                        <div class="form-group">
                            <label><i class="fas fa-chart-simple"></i> Trend</label>
                            <select name="trend">
                                <?php foreach($trends as $t): ?>
                                    <option value="<?php echo $t; ?>" <?php echo (($edit_price['trend'] ?? '') == $t) ? 'selected' : ''; ?>>
                                        <?php echo ucfirst($t); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel" onclick="closeModal('priceModal')">Cancel</button>
                    <button type="submit" name="save_price" class="btn-save">Save Price</button>
                </div>
            </form>
        </div>
    </div>

    <style>
        /* News Management specific styles */
        .header-actions {
            display: flex;
            gap: 12px;
            align-items: center;
        }

        .btn-primary, .btn-success {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }

        .btn-primary {
            background: #2e7d32;
            color: white;
        }

        .btn-primary:hover {
            background: #1b5e20;
            transform: translateY(-2px);
        }

        .btn-success {
            background: #ff9800;
            color: white;
        }

        .btn-success:hover {
            background: #f57c00;
            transform: translateY(-2px);
        }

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
        .alert-error { background: #ffebee; color: #c62828; border-left: 4px solid #f44336; }

        .tabs {
            display: flex;
            gap: 12px;
            margin-bottom: 25px;
        }

        .tab {
            padding: 12px 24px;
            background: white;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s;
            color: #64748b;
        }

        .tab i {
            margin-right: 8px;
        }

        .tab.active {
            background: #2e7d32;
            border-color: #2e7d32;
            color: white;
        }

        .tab:hover:not(.active) {
            background: #f8fafc;
            border-color: #2e7d32;
            transform: translateY(-2px);
        }

        .tab-pane {
            display: none;
        }

        .tab-pane.active {
            display: block;
            animation: fadeIn 0.3s;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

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
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e2e8f0;
            flex-wrap: wrap;
            gap: 15px;
        }

        .table-header h2 {
            font-size: 18px;
            color: #1e293b;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .table-header h2 i {
            color: #2e7d32;
        }

        .table-count {
            background: #2e7d32;
            color: white;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
        }

        .table-responsive {
            overflow-x: auto;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table th {
            background: #f8fafc;
            padding: 14px;
            text-align: left;
            font-weight: 600;
            color: #64748b;
            font-size: 12px;
            text-transform: uppercase;
            border-bottom: 2px solid #e2e8f0;
        }

        .data-table td {
            padding: 14px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: middle;
        }

        .data-table tbody tr:hover {
            background: #f8fafc;
        }

        .category-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            background: #e3f2fd;
            color: #1976d2;
            font-size: 11px;
            font-weight: 600;
        }

        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }

        .status-published {
            background: #e8f5e9;
            color: #2e7d32;
        }

        .status-draft {
            background: #fff3e0;
            color: #f57c00;
        }

        .status-archived {
            background: #ffebee;
            color: #c62828;
        }

        .featured-star {
            color: #ff9800;
            font-size: 16px;
        }

        .price-cell {
            font-weight: 500;
        }

        .trend-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }

        .trend-badge.up {
            background: #ffebee;
            color: #f44336;
        }

        .trend-badge.down {
            background: #e8f5e9;
            color: #4caf50;
        }

        .trend-badge.stable {
            background: #fff3e0;
            color: #ff9800;
        }

        .action-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .btn-edit, .btn-delete {
            padding: 5px 12px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 11px;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .btn-edit {
            background: #2196f3;
            color: white;
        }

        .btn-edit:hover {
            background: #1976d2;
            transform: translateY(-2px);
        }

        .btn-delete {
            background: #f44336;
            color: white;
        }

        .btn-delete:hover {
            background: #d32f2f;
            transform: translateY(-2px);
        }

        .text-center {
            text-align: center;
        }

        .no-data {
            text-align: center;
            padding: 60px !important;
        }

        .no-data i {
            font-size: 60px;
            color: #cbd5e1;
            margin-bottom: 15px;
            display: block;
        }

        .no-data h3 {
            color: #64748b;
            margin-bottom: 10px;
        }

        .no-data p {
            color: #94a3b8;
            font-size: 14px;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            justify-content: center;
            align-items: center;
            animation: fadeIn 0.3s;
        }

        .modal.show {
            display: flex;
        }

        .modal-content {
            background-color: white;
            border-radius: 12px;
            width: 90%;
            max-width: 700px;
            max-height: 85vh;
            overflow-y: auto;
            animation: slideUp 0.3s;
        }

        @keyframes slideUp {
            from { transform: translateY(50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .modal-header {
            padding: 20px 25px;
            border-bottom: 2px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            background: white;
            z-index: 1;
        }

        .modal-header h3 {
            color: #1e293b;
            font-size: 18px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .modal-header h3 i {
            color: #2e7d32;
        }

        .modal-close {
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            color: #64748b;
            transition: color 0.3s;
        }

        .modal-close:hover {
            color: #f44336;
        }

        .modal-body {
            padding: 25px;
        }

        .modal-footer {
            padding: 20px 25px;
            border-top: 1px solid #e2e8f0;
            display: flex;
            gap: 12px;
            justify-content: flex-end;
        }

        .btn-cancel {
            background: #f8fafc;
            color: #64748b;
            padding: 10px 24px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s;
        }

        .btn-cancel:hover {
            background: #ffebee;
            border-color: #f44336;
            color: #c62828;
        }

        .btn-save {
            background: #2e7d32;
            color: white;
            padding: 10px 24px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s;
        }

        .btn-save:hover {
            background: #1b5e20;
            transform: translateY(-2px);
        }

        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 0;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #1e293b;
            font-size: 13px;
        }

        .form-group label i {
            color: #2e7d32;
            margin-right: 5px;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px 12px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: #2e7d32;
            outline: none;
            box-shadow: 0 0 0 3px rgba(46,125,50,0.1);
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 10px;
            padding: 10px;
            background: #f8fafc;
            border-radius: 8px;
        }

        .checkbox-group input {
            width: auto;
        }

        .checkbox-group label {
            margin-bottom: 0;
            cursor: pointer;
        }

        .form-hint {
            display: block;
            margin-top: 5px;
            font-size: 11px;
            color: #94a3b8;
        }

        @media (max-width: 768px) {
            .header-actions {
                flex-wrap: wrap;
            }
            
            .btn-primary, .btn-success {
                width: 100%;
                justify-content: center;
            }
            
            .tabs {
                flex-direction: column;
            }
            
            .tab {
                text-align: center;
            }
            
            .table-header {
                flex-direction: column;
                text-align: center;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .btn-edit, .btn-delete {
                width: 100%;
                justify-content: center;
            }
            
            .form-row {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            
            .modal-content {
                width: 95%;
                margin: 20px;
            }
            
            .modal-footer {
                flex-direction: column;
            }
            
            .btn-cancel, .btn-save {
                width: 100%;
                justify-content: center;
            }
        }
    </style>

    <script>
        // Tab switching
        function showTab(tab) {
            // Update tab buttons
            document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
            if(tab === 'news') {
                document.querySelectorAll('.tab')[0].classList.add('active');
            } else {
                document.querySelectorAll('.tab')[1].classList.add('active');
            }
            
            // Update tab panes
            document.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active'));
            if(tab === 'news') {
                document.getElementById('newsTab').classList.add('active');
            } else {
                document.getElementById('pricesTab').classList.add('active');
            }
        }

        // Modal functions
        function openModal(modalId) {
            document.getElementById(modalId).classList.add('show');
            document.body.style.overflow = 'hidden';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('show');
            document.body.style.overflow = 'auto';
        }

        // Auto open edit modals
        <?php if($edit_news): ?>
            window.onload = function() {
                openModal('newsModal');
            }
        <?php elseif($edit_price): ?>
            window.onload = function() {
                openModal('priceModal');
            }
        <?php endif; ?>

        // Close modal when clicking outside
        window.onclick = function(event) {
            if(event.target.classList.contains('modal')) {
                event.target.classList.remove('show');
                document.body.style.overflow = 'auto';
            }
        }

        // Close modal with Escape key
        document.addEventListener('keydown', function(event) {
            if(event.key === 'Escape') {
                document.querySelectorAll('.modal').forEach(modal => {
                    modal.classList.remove('show');
                });
                document.body.style.overflow = 'auto';
            }
        });

        // Auto-hide alerts after 3 seconds
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(alert => {
                alert.style.transition = 'opacity 0.5s';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            });
        }, 3000);
    </script>

<?php
// Close body and html tags
?>
</body>
</html>