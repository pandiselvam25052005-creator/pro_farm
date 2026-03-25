<?php
// admin/integrated_farming.php
session_start();
include_once "../database/db.php";

// Set page title for header
$page_title = "Integrated Farming";

// Check admin login
if(!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: admin_login.php");
    exit;
}

// Get statistics for dashboard
$stats = [];

// Crop Statistics
$crop_query = "SELECT 
                COUNT(*) as total_crops,
                COALESCE(SUM(area_acres), 0) as total_area,
                SUM(CASE WHEN status = 'growing' THEN 1 ELSE 0 END) as growing_crops,
                SUM(CASE WHEN status = 'harvested' THEN 1 ELSE 0 END) as harvested_crops,
                COALESCE(SUM(actual_yield), 0) as total_yield
                FROM crop_production";
$crop_result = mysqli_query($conn, $crop_query);
$stats['crops'] = mysqli_fetch_assoc($crop_result);

// Livestock Statistics
$livestock_query = "SELECT 
                    COUNT(*) as total_types,
                    COALESCE(SUM(count), 0) as total_animals,
                    COALESCE(SUM(healthy_count), 0) as healthy_animals,
                    COALESCE(SUM(sick_count), 0) as sick_animals,
                    COALESCE(SUM(milk_production), 0) as total_milk,
                    COALESCE(SUM(egg_production), 0) as total_eggs
                    FROM livestock_management";
$livestock_result = mysqli_query($conn, $livestock_query);
$stats['livestock'] = mysqli_fetch_assoc($livestock_result);

// Fish Farming Statistics
$fish_query = "SELECT 
               COUNT(*) as total_ponds,
               COALESCE(SUM(fish_count), 0) as total_fish,
               COALESCE(SUM(area_sqft), 0) as total_area,
               SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_ponds
               FROM fish_farming";
$fish_result = mysqli_query($conn, $fish_query);
$stats['fish'] = mysqli_fetch_assoc($fish_result);

// Recycling Statistics
$recycling_query = "SELECT 
                    COUNT(*) as total_recycling,
                    COALESCE(SUM(quantity_kg), 0) as total_waste,
                    COALESCE(SUM(recycled_quantity), 0) as total_recycled,
                    COALESCE(SUM(revenue), 0) as total_revenue,
                    COALESCE(SUM(cost), 0) as total_cost
                    FROM resource_recycling";
$recycling_result = mysqli_query($conn, $recycling_query);
$stats['recycling'] = mysqli_fetch_assoc($recycling_result);

// Get all data (no limit for full management)
$all_crops = mysqli_query($conn, "SELECT * FROM crop_production ORDER BY created_at DESC");
$all_livestock = mysqli_query($conn, "SELECT * FROM livestock_management ORDER BY created_at DESC");
$all_fish = mysqli_query($conn, "SELECT * FROM fish_farming ORDER BY created_at DESC");
$all_recycling = mysqli_query($conn, "SELECT * FROM resource_recycling ORDER BY created_at DESC");

// Handle Add/Edit/Delete operations
$message = '';
$error = '';

if(isset($_POST['action'])) {
    $action = $_POST['action'];
    $table = $_POST['table'];
    
    if($action == 'add') {
        if($table == 'crop') {
            $crop_name = mysqli_real_escape_string($conn, $_POST['crop_name']);
            $variety = mysqli_real_escape_string($conn, $_POST['variety']);
            $season = mysqli_real_escape_string($conn, $_POST['season']);
            $area_acres = mysqli_real_escape_string($conn, $_POST['area_acres']);
            $expected_yield = mysqli_real_escape_string($conn, $_POST['expected_yield']);
            $planting_date = mysqli_real_escape_string($conn, $_POST['planting_date']);
            $status = mysqli_real_escape_string($conn, $_POST['status']);
            
            $query = "INSERT INTO crop_production (crop_name, variety, season, area_acres, expected_yield, planting_date, status) 
                      VALUES ('$crop_name', '$variety', '$season', '$area_acres', '$expected_yield', '$planting_date', '$status')";
            if(mysqli_query($conn, $query)) {
                $message = "Crop added successfully!";
                header("Location: integrated_farming.php?msg=added");
                exit;
            } else {
                $error = "Error adding crop: " . mysqli_error($conn);
            }
        }
        elseif($table == 'livestock') {
            $animal_type = mysqli_real_escape_string($conn, $_POST['animal_type']);
            $breed = mysqli_real_escape_string($conn, $_POST['breed']);
            $count = mysqli_real_escape_string($conn, $_POST['count']);
            $feed_consumption = mysqli_real_escape_string($conn, $_POST['feed_consumption']);
            $vaccination_date = mysqli_real_escape_string($conn, $_POST['vaccination_date']);
            
            $query = "INSERT INTO livestock_management (animal_type, breed, count, healthy_count, feed_consumption, vaccination_date) 
                      VALUES ('$animal_type', '$breed', '$count', '$count', '$feed_consumption', '$vaccination_date')";
            if(mysqli_query($conn, $query)) {
                $message = "Livestock added successfully!";
                header("Location: integrated_farming.php?msg=added");
                exit;
            } else {
                $error = "Error adding livestock: " . mysqli_error($conn);
            }
        }
        elseif($table == 'fish') {
            $pond_name = mysqli_real_escape_string($conn, $_POST['pond_name']);
            $fish_type = mysqli_real_escape_string($conn, $_POST['fish_type']);
            $area_sqft = mysqli_real_escape_string($conn, $_POST['area_sqft']);
            $fish_count = mysqli_real_escape_string($conn, $_POST['fish_count']);
            $feed_type = mysqli_real_escape_string($conn, $_POST['feed_type']);
            
            $query = "INSERT INTO fish_farming (pond_name, fish_type, area_sqft, fish_count, feed_type) 
                      VALUES ('$pond_name', '$fish_type', '$area_sqft', '$fish_count', '$feed_type')";
            if(mysqli_query($conn, $query)) {
                $message = "Fish pond added successfully!";
                header("Location: integrated_farming.php?msg=added");
                exit;
            } else {
                $error = "Error adding fish pond: " . mysqli_error($conn);
            }
        }
        elseif($table == 'recycling') {
            $waste_type = mysqli_real_escape_string($conn, $_POST['waste_type']);
            $source = mysqli_real_escape_string($conn, $_POST['source']);
            $quantity_kg = mysqli_real_escape_string($conn, $_POST['quantity_kg']);
            $recycled_product = mysqli_real_escape_string($conn, $_POST['recycled_product']);
            $recycling_date = mysqli_real_escape_string($conn, $_POST['recycling_date']);
            
            $query = "INSERT INTO resource_recycling (waste_type, source, quantity_kg, recycled_product, recycling_date) 
                      VALUES ('$waste_type', '$source', '$quantity_kg', '$recycled_product', '$recycling_date')";
            if(mysqli_query($conn, $query)) {
                $message = "Recycling record added successfully!";
                header("Location: integrated_farming.php?msg=added");
                exit;
            } else {
                $error = "Error adding recycling record: " . mysqli_error($conn);
            }
        }
    }
    elseif($action == 'edit') {
        $id = mysqli_real_escape_string($conn, $_POST['id']);
        
        if($table == 'crop') {
            $crop_name = mysqli_real_escape_string($conn, $_POST['crop_name']);
            $variety = mysqli_real_escape_string($conn, $_POST['variety']);
            $season = mysqli_real_escape_string($conn, $_POST['season']);
            $area_acres = mysqli_real_escape_string($conn, $_POST['area_acres']);
            $expected_yield = mysqli_real_escape_string($conn, $_POST['expected_yield']);
            $actual_yield = mysqli_real_escape_string($conn, $_POST['actual_yield']);
            $planting_date = mysqli_real_escape_string($conn, $_POST['planting_date']);
            $harvest_date = mysqli_real_escape_string($conn, $_POST['harvest_date']);
            $status = mysqli_real_escape_string($conn, $_POST['status']);
            $notes = mysqli_real_escape_string($conn, $_POST['notes']);
            
            $query = "UPDATE crop_production SET 
                      crop_name='$crop_name', variety='$variety', season='$season', 
                      area_acres='$area_acres', expected_yield='$expected_yield', 
                      actual_yield='$actual_yield', planting_date='$planting_date', 
                      harvest_date='$harvest_date', status='$status', notes='$notes' 
                      WHERE crop_id='$id'";
        }
        elseif($table == 'livestock') {
            $animal_type = mysqli_real_escape_string($conn, $_POST['animal_type']);
            $breed = mysqli_real_escape_string($conn, $_POST['breed']);
            $count = mysqli_real_escape_string($conn, $_POST['count']);
            $healthy_count = mysqli_real_escape_string($conn, $_POST['healthy_count']);
            $sick_count = mysqli_real_escape_string($conn, $_POST['sick_count']);
            $feed_consumption = mysqli_real_escape_string($conn, $_POST['feed_consumption']);
            $milk_production = mysqli_real_escape_string($conn, $_POST['milk_production']);
            $egg_production = mysqli_real_escape_string($conn, $_POST['egg_production']);
            $vaccination_date = mysqli_real_escape_string($conn, $_POST['vaccination_date']);
            $next_vaccination = mysqli_real_escape_string($conn, $_POST['next_vaccination']);
            $status = mysqli_real_escape_string($conn, $_POST['status']);
            $notes = mysqli_real_escape_string($conn, $_POST['notes']);
            
            $query = "UPDATE livestock_management SET 
                      animal_type='$animal_type', breed='$breed', count='$count', 
                      healthy_count='$healthy_count', sick_count='$sick_count', 
                      feed_consumption='$feed_consumption', milk_production='$milk_production', 
                      egg_production='$egg_production', vaccination_date='$vaccination_date', 
                      next_vaccination='$next_vaccination', status='$status', notes='$notes' 
                      WHERE livestock_id='$id'";
        }
        elseif($table == 'fish') {
            $pond_name = mysqli_real_escape_string($conn, $_POST['pond_name']);
            $fish_type = mysqli_real_escape_string($conn, $_POST['fish_type']);
            $area_sqft = mysqli_real_escape_string($conn, $_POST['area_sqft']);
            $water_depth = mysqli_real_escape_string($conn, $_POST['water_depth']);
            $fish_count = mysqli_real_escape_string($conn, $_POST['fish_count']);
            $feed_type = mysqli_real_escape_string($conn, $_POST['feed_type']);
            $feed_quantity = mysqli_real_escape_string($conn, $_POST['feed_quantity']);
            $water_quality = mysqli_real_escape_string($conn, $_POST['water_quality']);
            $last_cleaning = mysqli_real_escape_string($conn, $_POST['last_cleaning']);
            $next_cleaning = mysqli_real_escape_string($conn, $_POST['next_cleaning']);
            $status = mysqli_real_escape_string($conn, $_POST['status']);
            $notes = mysqli_real_escape_string($conn, $_POST['notes']);
            
            $query = "UPDATE fish_farming SET 
                      pond_name='$pond_name', fish_type='$fish_type', area_sqft='$area_sqft', 
                      water_depth='$water_depth', fish_count='$fish_count', feed_type='$feed_type', 
                      feed_quantity='$feed_quantity', water_quality='$water_quality', 
                      last_cleaning='$last_cleaning', next_cleaning='$next_cleaning', 
                      status='$status', notes='$notes' 
                      WHERE pond_id='$id'";
        }
        elseif($table == 'recycling') {
            $waste_type = mysqli_real_escape_string($conn, $_POST['waste_type']);
            $source = mysqli_real_escape_string($conn, $_POST['source']);
            $quantity_kg = mysqli_real_escape_string($conn, $_POST['quantity_kg']);
            $recycled_product = mysqli_real_escape_string($conn, $_POST['recycled_product']);
            $recycled_quantity = mysqli_real_escape_string($conn, $_POST['recycled_quantity']);
            $conversion_rate = mysqli_real_escape_string($conn, $_POST['conversion_rate']);
            $recycling_date = mysqli_real_escape_string($conn, $_POST['recycling_date']);
            $cost = mysqli_real_escape_string($conn, $_POST['cost']);
            $revenue = mysqli_real_escape_string($conn, $_POST['revenue']);
            $status = mysqli_real_escape_string($conn, $_POST['status']);
            $notes = mysqli_real_escape_string($conn, $_POST['notes']);
            
            $query = "UPDATE resource_recycling SET 
                      waste_type='$waste_type', source='$source', quantity_kg='$quantity_kg', 
                      recycled_product='$recycled_product', recycled_quantity='$recycled_quantity', 
                      conversion_rate='$conversion_rate', recycling_date='$recycling_date', 
                      cost='$cost', revenue='$revenue', status='$status', notes='$notes' 
                      WHERE recycling_id='$id'";
        }
        
        if(mysqli_query($conn, $query)) {
            $message = "Record updated successfully!";
        } else {
            $error = "Error updating record: " . mysqli_error($conn);
        }
    }
    elseif($action == 'delete') {
        $id = mysqli_real_escape_string($conn, $_POST['id']);
        if($table == 'crop') {
            $query = "DELETE FROM crop_production WHERE crop_id = '$id'";
        } elseif($table == 'livestock') {
            $query = "DELETE FROM livestock_management WHERE livestock_id = '$id'";
        } elseif($table == 'fish') {
            $query = "DELETE FROM fish_farming WHERE pond_id = '$id'";
        } elseif($table == 'recycling') {
            $query = "DELETE FROM resource_recycling WHERE recycling_id = '$id'";
        }
        
        if(mysqli_query($conn, $query)) {
            $message = "Record deleted successfully!";
        } else {
            $error = "Error deleting record: " . mysqli_error($conn);
        }
    }
}

// Check for success message from redirect
if(isset($_GET['msg']) && $_GET['msg'] == 'added') {
    $message = "Record added successfully!";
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
                <i class="fas fa-leaf"></i>
                Integrated Farming Management
            </h1>
            <p>Manage Crop Production, Livestock, Fish Farming, and Resource Recycling</p>
        </div>
        
        <div class="header-actions">
            <div class="user-profile">
                <i class='bx bx-user-circle'></i>
                <span>Administrator</span>
            </div>
        </div>
    </div>
    
    <!-- Display Messages -->
    <?php if($message): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?php echo $message; ?>
        </div>
    <?php endif; ?>
    <?php if($error): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
        </div>
    <?php endif; ?>
    
    <!-- Statistics Dashboard -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-seedling"></i>
            </div>
            <div class="stat-info">
                <h3>Crop Production</h3>
                <div class="stat-number"><?php echo number_format($stats['crops']['total_crops']); ?></div>
                <div class="stat-trend"><?php echo number_format($stats['crops']['total_area']); ?> acres</div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-cow"></i>
            </div>
            <div class="stat-info">
                <h3>Livestock</h3>
                <div class="stat-number"><?php echo number_format($stats['livestock']['total_animals']); ?></div>
                <div class="stat-trend"><?php echo number_format($stats['livestock']['healthy_animals']); ?> healthy</div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-fish"></i>
            </div>
            <div class="stat-info">
                <h3>Fish Farming</h3>
                <div class="stat-number"><?php echo number_format($stats['fish']['total_fish']); ?></div>
                <div class="stat-trend"><?php echo number_format($stats['fish']['total_ponds']); ?> ponds</div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-recycle"></i>
            </div>
            <div class="stat-info">
                <h3>Resource Recycling</h3>
                <div class="stat-number"><?php echo number_format($stats['recycling']['total_recycled']); ?> kg</div>
                <div class="stat-trend">₹<?php echo number_format($stats['recycling']['total_revenue']); ?> revenue</div>
            </div>
        </div>
    </div>
    
    <!-- Crop Production Section -->
    <div class="section-card">
        <div class="section-header">
            <h2><i class="fas fa-seedling"></i> Crop Production Management</h2>
            <button class="btn-add" onclick="openAddModal('crop')">
                <i class="fas fa-plus"></i> Add Crop
            </button>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Crop Name</th>
                        <th>Variety</th>
                        <th>Season</th>
                        <th>Area (acres)</th>
                        <th>Expected Yield</th>
                        <th>Actual Yield</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($crop = mysqli_fetch_assoc($all_crops)): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($crop['crop_name']); ?></strong></td>
                        <td><?php echo htmlspecialchars($crop['variety']); ?></td>
                        <td><?php echo htmlspecialchars($crop['season']); ?></td>
                        <td><?php echo $crop['area_acres']; ?></td>
                        <td><?php echo $crop['expected_yield']; ?> kg</td>
                        <td><?php echo $crop['actual_yield']; ?> kg</td>
                        <td>
                            <span class="badge <?php echo $crop['status'] == 'growing' ? 'badge-warning' : ($crop['status'] == 'harvested' ? 'badge-success' : 'badge-secondary'); ?>">
                                <?php echo ucfirst($crop['status']); ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn-edit" onclick="openEditModal('crop', <?php echo $crop['crop_id']; ?>)">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this crop?')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="table" value="crop">
                                    <input type="hidden" name="id" value="<?php echo $crop['crop_id']; ?>">
                                    <button type="submit" class="btn-delete"><i class="fas fa-trash"></i> Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Livestock Management Section -->
    <div class="section-card">
        <div class="section-header">
            <h2><i class="fas fa-cow"></i> Livestock Management</h2>
            <button class="btn-add" onclick="openAddModal('livestock')">
                <i class="fas fa-plus"></i> Add Livestock
            </button>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Animal Type</th>
                        <th>Breed</th>
                        <th>Count</th>
                        <th>Healthy</th>
                        <th>Sick</th>
                        <th>Feed (kg/day)</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($livestock = mysqli_fetch_assoc($all_livestock)): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($livestock['animal_type']); ?></strong></td>
                        <td><?php echo htmlspecialchars($livestock['breed']); ?></td>
                        <td><?php echo $livestock['count']; ?></td>
                        <td><?php echo $livestock['healthy_count']; ?></td>
                        <td><?php echo $livestock['sick_count']; ?></td>
                        <td><?php echo $livestock['feed_consumption']; ?></td>
                        <td>
                            <span class="badge <?php echo $livestock['status'] == 'active' ? 'badge-success' : 'badge-warning'; ?>">
                                <?php echo ucfirst($livestock['status']); ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn-edit" onclick="openEditModal('livestock', <?php echo $livestock['livestock_id']; ?>)">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this livestock record?')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="table" value="livestock">
                                    <input type="hidden" name="id" value="<?php echo $livestock['livestock_id']; ?>">
                                    <button type="submit" class="btn-delete"><i class="fas fa-trash"></i> Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Fish Farming Section -->
    <div class="section-card">
        <div class="section-header">
            <h2><i class="fas fa-fish"></i> Fish Farming Management</h2>
            <button class="btn-add" onclick="openAddModal('fish')">
                <i class="fas fa-plus"></i> Add Fish Pond
            </button>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Pond Name</th>
                        <th>Fish Type</th>
                        <th>Area (sq ft)</th>
                        <th>Fish Count</th>
                        <th>Feed Type</th>
                        <th>Water Quality</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($fish = mysqli_fetch_assoc($all_fish)): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($fish['pond_name']); ?></strong></td>
                        <td><?php echo htmlspecialchars($fish['fish_type']); ?></td>
                        <td><?php echo $fish['area_sqft']; ?></td>
                        <td><?php echo number_format($fish['fish_count']); ?></td>
                        <td><?php echo htmlspecialchars($fish['feed_type']); ?></td>
                        <td><?php echo $fish['water_quality']; ?></td>
                        <td>
                            <span class="badge <?php echo $fish['status'] == 'active' ? 'badge-success' : 'badge-warning'; ?>">
                                <?php echo ucfirst($fish['status']); ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn-edit" onclick="openEditModal('fish', <?php echo $fish['pond_id']; ?>)">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this pond?')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="table" value="fish">
                                    <input type="hidden" name="id" value="<?php echo $fish['pond_id']; ?>">
                                    <button type="submit" class="btn-delete"><i class="fas fa-trash"></i> Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Resource Recycling Section -->
    <div class="section-card">
        <div class="section-header">
            <h2><i class="fas fa-recycle"></i> Resource Recycling Management</h2>
            <button class="btn-add" onclick="openAddModal('recycling')">
                <i class="fas fa-plus"></i> Add Recycling Record
            </button>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Waste Type</th>
                        <th>Source</th>
                        <th>Quantity (kg)</th>
                        <th>Recycled Product</th>
                        <th>Recycled Qty</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($recycle = mysqli_fetch_assoc($all_recycling)): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($recycle['waste_type']); ?></strong></td>
                        <td><?php echo htmlspecialchars($recycle['source']); ?></td>
                        <td><?php echo $recycle['quantity_kg']; ?></td>
                        <td><?php echo htmlspecialchars($recycle['recycled_product']); ?></td>
                        <td><?php echo $recycle['recycled_quantity']; ?></td>
                        <td><?php echo $recycle['recycling_date']; ?></td>
                        <td>
                            <span class="badge <?php echo $recycle['status'] == 'completed' ? 'badge-success' : 'badge-warning'; ?>">
                                <?php echo ucfirst($recycle['status']); ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn-edit" onclick="openEditModal('recycling', <?php echo $recycle['recycling_id']; ?>)">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this record?')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="table" value="recycling">
                                    <input type="hidden" name="id" value="<?php echo $recycle['recycling_id']; ?>">
                                    <button type="submit" class="btn-delete"><i class="fas fa-trash"></i> Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<style>
    /* Integrated Farming specific styles */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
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

    .stat-card:nth-child(1)::before { background: #4caf50; }
    .stat-card:nth-child(2)::before { background: #ff9800; }
    .stat-card:nth-child(3)::before { background: #2196f3; }
    .stat-card:nth-child(4)::before { background: #9c27b0; }

    .stat-icon {
        width: 60px;
        height: 60px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
    }

    .stat-card:nth-child(1) .stat-icon { background: #e8f5e9; color: #4caf50; }
    .stat-card:nth-child(2) .stat-icon { background: #fff3e0; color: #ff9800; }
    .stat-card:nth-child(3) .stat-icon { background: #e3f2fd; color: #2196f3; }
    .stat-card:nth-child(4) .stat-icon { background: #f3e5f5; color: #9c27b0; }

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

    .stat-info .stat-trend {
        font-size: 12px;
        margin-top: 5px;
        color: #64748b;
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

    .section-card {
        background: white;
        border-radius: 12px;
        margin-bottom: 30px;
        overflow: hidden;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        border: 1px solid #e2e8f0;
    }

    .section-header {
        background: linear-gradient(135deg, #2e7d32, #1b5e20);
        color: white;
        padding: 15px 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 15px;
    }

    .section-header h2 {
        font-size: 18px;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .btn-add {
        background: #ff9800;
        color: white;
        border: none;
        padding: 8px 16px;
        border-radius: 6px;
        cursor: pointer;
        transition: 0.3s;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-weight: 500;
    }

    .btn-add:hover {
        background: #f57c00;
        transform: translateY(-2px);
    }

    .table-responsive {
        overflow-x: auto;
        padding: 20px;
    }

    .data-table {
        width: 100%;
        border-collapse: collapse;
    }

    .data-table th {
        background: #f8fafc;
        padding: 12px;
        text-align: left;
        font-weight: 600;
        color: #64748b;
        font-size: 12px;
        text-transform: uppercase;
        border-bottom: 2px solid #e2e8f0;
    }

    .data-table td {
        padding: 12px;
        border-bottom: 1px solid #e2e8f0;
        vertical-align: middle;
    }

    .data-table tbody tr:hover {
        background: #f8fafc;
    }

    .badge {
        display: inline-block;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
    }

    .badge-success {
        background: #e8f5e9;
        color: #2e7d32;
    }

    .badge-warning {
        background: #fff3e0;
        color: #f57c00;
    }

    .badge-secondary {
        background: #f5f5f5;
        color: #666;
    }

    .badge-info {
        background: #e3f2fd;
        color: #1976d2;
    }

    .action-buttons {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }

    .btn-edit, .btn-delete {
        padding: 5px 10px;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        font-size: 11px;
        transition: 0.3s;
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

    /* Modal Styles */
    .modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.5);
        z-index: 2000;
        justify-content: center;
        align-items: center;
        animation: fadeIn 0.3s;
    }

    .modal.active {
        display: flex;
    }

    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }

    .modal-content {
        background: white;
        border-radius: 12px;
        max-width: 600px;
        width: 90%;
        max-height: 85vh;
        overflow-y: auto;
        animation: slideUp 0.3s ease;
    }

    @keyframes slideUp {
        from { transform: translateY(50px); opacity: 0; }
        to { transform: translateY(0); opacity: 1; }
    }

    .modal-header {
        background: linear-gradient(135deg, #2e7d32, #1b5e20);
        color: white;
        padding: 15px 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        position: sticky;
        top: 0;
    }

    .modal-header h3 {
        margin: 0;
        font-size: 18px;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .modal-close {
        font-size: 24px;
        cursor: pointer;
        color: white;
        transition: 0.3s;
    }

    .modal-close:hover {
        color: #ffebee;
    }

    .modal-body {
        padding: 20px;
    }

    .form-group {
        margin-bottom: 15px;
    }

    .form-group label {
        display: block;
        margin-bottom: 6px;
        font-weight: 500;
        color: #1e293b;
        font-size: 13px;
    }

    .form-group input, 
    .form-group select, 
    .form-group textarea {
        width: 100%;
        padding: 8px 12px;
        border: 2px solid #e2e8f0;
        border-radius: 8px;
        font-size: 14px;
        transition: 0.3s;
    }

    .form-group input:focus, 
    .form-group select:focus, 
    .form-group textarea:focus {
        border-color: #2e7d32;
        outline: none;
    }

    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 15px;
    }

    .btn-submit {
        background: #2e7d32;
        color: white;
        border: none;
        padding: 10px 20px;
        border-radius: 8px;
        cursor: pointer;
        width: 100%;
        font-weight: 600;
        transition: 0.3s;
        margin-top: 10px;
    }

    .btn-submit:hover {
        background: #1b5e20;
        transform: translateY(-2px);
    }

    @media (max-width: 768px) {
        .stats-grid {
            grid-template-columns: 1fr;
            gap: 15px;
        }
        
        .section-header {
            flex-direction: column;
            text-align: center;
        }
        
        .form-row {
            grid-template-columns: 1fr;
            gap: 10px;
        }
        
        .action-buttons {
            flex-direction: column;
        }
        
        .btn-edit, .btn-delete {
            width: 100%;
            justify-content: center;
        }
        
        .data-table th,
        .data-table td {
            padding: 8px;
            font-size: 12px;
        }
    }
</style>

<script>
    // Add Modal Functions
    function openAddModal(table) {
        const modal = document.getElementById('addModal');
        const modalTitle = document.getElementById('modalTitle');
        const formFields = document.getElementById('formFields');
        const tableName = document.getElementById('tableName');
        
        tableName.value = table;
        
        if(table === 'crop') {
            modalTitle.innerHTML = '<i class="fas fa-seedling"></i> Add New Crop';
            formFields.innerHTML = `
                <div class="form-row">
                    <div class="form-group">
                        <label>Crop Name *</label>
                        <input type="text" name="crop_name" required>
                    </div>
                    <div class="form-group">
                        <label>Variety</label>
                        <input type="text" name="variety">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Season</label>
                        <select name="season">
                            <option value="Kharif">Kharif (Monsoon)</option>
                            <option value="Rabi">Rabi (Winter)</option>
                            <option value="Summer">Summer</option>
                            <option value="Perennial">Perennial</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Area (acres)</label>
                        <input type="number" name="area_acres" step="0.01" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Expected Yield (kg)</label>
                        <input type="number" name="expected_yield" step="0.01" required>
                    </div>
                    <div class="form-group">
                        <label>Planting Date</label>
                        <input type="date" name="planting_date" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="planned">Planned</option>
                        <option value="growing">Growing</option>
                        <option value="harvested">Harvested</option>
                        <option value="failed">Failed</option>
                    </select>
                </div>
            `;
        }
        else if(table === 'livestock') {
            modalTitle.innerHTML = '<i class="fas fa-cow"></i> Add New Livestock';
            formFields.innerHTML = `
                <div class="form-row">
                    <div class="form-group">
                        <label>Animal Type *</label>
                        <input type="text" name="animal_type" required>
                    </div>
                    <div class="form-group">
                        <label>Breed</label>
                        <input type="text" name="breed">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Count *</label>
                        <input type="number" name="count" required>
                    </div>
                    <div class="form-group">
                        <label>Feed Consumption (kg/day)</label>
                        <input type="number" name="feed_consumption" step="0.01">
                    </div>
                </div>
                <div class="form-group">
                    <label>Vaccination Date</label>
                    <input type="date" name="vaccination_date">
                </div>
            `;
        }
        else if(table === 'fish') {
            modalTitle.innerHTML = '<i class="fas fa-fish"></i> Add New Fish Pond';
            formFields.innerHTML = `
                <div class="form-row">
                    <div class="form-group">
                        <label>Pond Name *</label>
                        <input type="text" name="pond_name" required>
                    </div>
                    <div class="form-group">
                        <label>Fish Type *</label>
                        <input type="text" name="fish_type" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Area (sq ft) *</label>
                        <input type="number" name="area_sqft" required>
                    </div>
                    <div class="form-group">
                        <label>Fish Count *</label>
                        <input type="number" name="fish_count" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Feed Type</label>
                    <input type="text" name="feed_type">
                </div>
            `;
        }
        else if(table === 'recycling') {
            modalTitle.innerHTML = '<i class="fas fa-recycle"></i> Add Recycling Record';
            formFields.innerHTML = `
                <div class="form-row">
                    <div class="form-group">
                        <label>Waste Type *</label>
                        <input type="text" name="waste_type" required>
                    </div>
                    <div class="form-group">
                        <label>Source</label>
                        <input type="text" name="source">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Quantity (kg) *</label>
                        <input type="number" name="quantity_kg" step="0.01" required>
                    </div>
                    <div class="form-group">
                        <label>Recycled Product</label>
                        <input type="text" name="recycled_product">
                    </div>
                </div>
                <div class="form-group">
                    <label>Recycling Date</label>
                    <input type="date" name="recycling_date" required>
                </div>
            `;
        }
        
        modal.classList.add('active');
    }
    
    function openEditModal(table, id) {
        const modal = document.getElementById('editModal');
        const modalTitle = document.getElementById('editModalTitle');
        const editFormFields = document.getElementById('editFormFields');
        const editTableName = document.getElementById('editTableName');
        const editId = document.getElementById('editId');
        
        editTableName.value = table;
        editId.value = id;
        
        // Fetch data via AJAX
        fetch(`get_record.php?table=${table}&id=${id}`)
            .then(response => response.json())
            .then(data => {
                if(data.success) {
                    if(table === 'crop') {
                        modalTitle.innerHTML = '<i class="fas fa-seedling"></i> Edit Crop';
                        editFormFields.innerHTML = generateCropEditForm(data);
                    }
                    else if(table === 'livestock') {
                        modalTitle.innerHTML = '<i class="fas fa-cow"></i> Edit Livestock';
                        editFormFields.innerHTML = generateLivestockEditForm(data);
                    }
                    else if(table === 'fish') {
                        modalTitle.innerHTML = '<i class="fas fa-fish"></i> Edit Fish Pond';
                        editFormFields.innerHTML = generateFishEditForm(data);
                    }
                    else if(table === 'recycling') {
                        modalTitle.innerHTML = '<i class="fas fa-recycle"></i> Edit Recycling Record';
                        editFormFields.innerHTML = generateRecyclingEditForm(data);
                    }
                    modal.classList.add('active');
                } else {
                    alert('Error loading data: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error loading data');
            });
    }
    
    function generateCropEditForm(data) {
        return `
            <div class="form-row">
                <div class="form-group">
                    <label>Crop Name *</label>
                    <input type="text" name="crop_name" value="${escapeHtml(data.crop_name)}" required>
                </div>
                <div class="form-group">
                    <label>Variety</label>
                    <input type="text" name="variety" value="${escapeHtml(data.variety)}">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Season</label>
                    <select name="season">
                        <option value="Kharif" ${data.season == 'Kharif' ? 'selected' : ''}>Kharif (Monsoon)</option>
                        <option value="Rabi" ${data.season == 'Rabi' ? 'selected' : ''}>Rabi (Winter)</option>
                        <option value="Summer" ${data.season == 'Summer' ? 'selected' : ''}>Summer</option>
                        <option value="Perennial" ${data.season == 'Perennial' ? 'selected' : ''}>Perennial</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Area (acres)</label>
                    <input type="number" name="area_acres" step="0.01" value="${data.area_acres}" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Expected Yield (kg)</label>
                    <input type="number" name="expected_yield" step="0.01" value="${data.expected_yield}" required>
                </div>
                <div class="form-group">
                    <label>Actual Yield (kg)</label>
                    <input type="number" name="actual_yield" step="0.01" value="${data.actual_yield}">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Planting Date</label>
                    <input type="date" name="planting_date" value="${data.planting_date}" required>
                </div>
                <div class="form-group">
                    <label>Harvest Date</label>
                    <input type="date" name="harvest_date" value="${data.harvest_date}">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="planned" ${data.status == 'planned' ? 'selected' : ''}>Planned</option>
                        <option value="growing" ${data.status == 'growing' ? 'selected' : ''}>Growing</option>
                        <option value="harvested" ${data.status == 'harvested' ? 'selected' : ''}>Harvested</option>
                        <option value="failed" ${data.status == 'failed' ? 'selected' : ''}>Failed</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Notes</label>
                    <textarea name="notes" rows="2">${escapeHtml(data.notes || '')}</textarea>
                </div>
            </div>
        `;
    }
    
    function generateLivestockEditForm(data) {
        return `
            <div class="form-row">
                <div class="form-group">
                    <label>Animal Type *</label>
                    <input type="text" name="animal_type" value="${escapeHtml(data.animal_type)}" required>
                </div>
                <div class="form-group">
                    <label>Breed</label>
                    <input type="text" name="breed" value="${escapeHtml(data.breed)}">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Total Count *</label>
                    <input type="number" name="count" value="${data.count}" required>
                </div>
                <div class="form-group">
                    <label>Healthy Count</label>
                    <input type="number" name="healthy_count" value="${data.healthy_count}">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Sick Count</label>
                    <input type="number" name="sick_count" value="${data.sick_count}">
                </div>
                <div class="form-group">
                    <label>Feed Consumption (kg/day)</label>
                    <input type="number" name="feed_consumption" step="0.01" value="${data.feed_consumption}">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Milk Production (litres/day)</label>
                    <input type="number" name="milk_production" step="0.01" value="${data.milk_production}">
                </div>
                <div class="form-group">
                    <label>Egg Production (per day)</label>
                    <input type="number" name="egg_production" value="${data.egg_production}">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Vaccination Date</label>
                    <input type="date" name="vaccination_date" value="${data.vaccination_date}">
                </div>
                <div class="form-group">
                    <label>Next Vaccination</label>
                    <input type="date" name="next_vaccination" value="${data.next_vaccination}">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="active" ${data.status == 'active' ? 'selected' : ''}>Active</option>
                        <option value="quarantine" ${data.status == 'quarantine' ? 'selected' : ''}>Quarantine</option>
                        <option value="inactive" ${data.status == 'inactive' ? 'selected' : ''}>Inactive</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Notes</label>
                    <textarea name="notes" rows="2">${escapeHtml(data.notes || '')}</textarea>
                </div>
            </div>
        `;
    }
    
    function generateFishEditForm(data) {
        return `
            <div class="form-row">
                <div class="form-group">
                    <label>Pond Name *</label>
                    <input type="text" name="pond_name" value="${escapeHtml(data.pond_name)}" required>
                </div>
                <div class="form-group">
                    <label>Fish Type *</label>
                    <input type="text" name="fish_type" value="${escapeHtml(data.fish_type)}" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Area (sq ft) *</label>
                    <input type="number" name="area_sqft" value="${data.area_sqft}" required>
                </div>
                <div class="form-group">
                    <label>Water Depth (ft)</label>
                    <input type="number" name="water_depth" step="0.1" value="${data.water_depth}">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Fish Count *</label>
                    <input type="number" name="fish_count" value="${data.fish_count}" required>
                </div>
                <div class="form-group">
                    <label>Feed Type</label>
                    <input type="text" name="feed_type" value="${escapeHtml(data.feed_type)}">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Feed Quantity (kg/day)</label>
                    <input type="number" name="feed_quantity" step="0.01" value="${data.feed_quantity}">
                </div>
                <div class="form-group">
                    <label>Water Quality</label>
                    <select name="water_quality">
                        <option value="Good" ${data.water_quality == 'Good' ? 'selected' : ''}>Good</option>
                        <option value="Average" ${data.water_quality == 'Average' ? 'selected' : ''}>Average</option>
                        <option value="Poor" ${data.water_quality == 'Poor' ? 'selected' : ''}>Poor</option>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Last Cleaning Date</label>
                    <input type="date" name="last_cleaning" value="${data.last_cleaning}">
                </div>
                <div class="form-group">
                    <label>Next Cleaning Date</label>
                    <input type="date" name="next_cleaning" value="${data.next_cleaning}">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="active" ${data.status == 'active' ? 'selected' : ''}>Active</option>
                        <option value="maintenance" ${data.status == 'maintenance' ? 'selected' : ''}>Maintenance</option>
                        <option value="inactive" ${data.status == 'inactive' ? 'selected' : ''}>Inactive</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Notes</label>
                    <textarea name="notes" rows="2">${escapeHtml(data.notes || '')}</textarea>
                </div>
            </div>
        `;
    }
    
    function generateRecyclingEditForm(data) {
        return `
            <div class="form-row">
                <div class="form-group">
                    <label>Waste Type *</label>
                    <input type="text" name="waste_type" value="${escapeHtml(data.waste_type)}" required>
                </div>
                <div class="form-group">
                    <label>Source</label>
                    <input type="text" name="source" value="${escapeHtml(data.source)}">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Quantity (kg) *</label>
                    <input type="number" name="quantity_kg" step="0.01" value="${data.quantity_kg}" required>
                </div>
                <div class="form-group">
                    <label>Recycled Product</label>
                    <input type="text" name="recycled_product" value="${escapeHtml(data.recycled_product)}">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Recycled Quantity (kg)</label>
                    <input type="number" name="recycled_quantity" step="0.01" value="${data.recycled_quantity}">
                </div>
                <div class="form-group">
                    <label>Conversion Rate (%)</label>
                    <input type="number" name="conversion_rate" step="0.01" value="${data.conversion_rate}">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Recycling Date *</label>
                    <input type="date" name="recycling_date" value="${data.recycling_date}" required>
                </div>
                <div class="form-group">
                    <label>Cost (₹)</label>
                    <input type="number" name="cost" step="0.01" value="${data.cost}">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Revenue (₹)</label>
                    <input type="number" name="revenue" step="0.01" value="${data.revenue}">
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="pending" ${data.status == 'pending' ? 'selected' : ''}>Pending</option>
                        <option value="processing" ${data.status == 'processing' ? 'selected' : ''}>Processing</option>
                        <option value="completed" ${data.status == 'completed' ? 'selected' : ''}>Completed</option>
                        <option value="failed" ${data.status == 'failed' ? 'selected' : ''}>Failed</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>Notes</label>
                <textarea name="notes" rows="2">${escapeHtml(data.notes || '')}</textarea>
            </div>
        `;
    }
    
    function escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    function closeModal() {
        document.getElementById('addModal').classList.remove('active');
    }
    
    function closeEditModal() {
        document.getElementById('editModal').classList.remove('active');
    }
    
    // Close modal when clicking outside
    window.onclick = function(event) {
        const addModal = document.getElementById('addModal');
        const editModal = document.getElementById('editModal');
        if(event.target === addModal) {
            addModal.classList.remove('active');
        }
        if(event.target === editModal) {
            editModal.classList.remove('active');
        }
    }
    
    // Auto-hide alerts after 3 seconds
    setTimeout(() => {
        document.querySelectorAll('.alert').forEach(a => {
            a.style.transition = 'opacity 0.5s';
            a.style.opacity = '0';
            setTimeout(() => a.remove(), 500);
        });
    }, 3000);
</script>

<!-- Add Modal -->
<div class="modal" id="addModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="modalTitle"><i class="fas fa-plus"></i> Add Record</h3>
            <span class="modal-close" onclick="closeModal()">&times;</span>
        </div>
        <div class="modal-body">
            <form method="POST" id="addForm">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="table" id="tableName">
                <div id="formFields"></div>
                <button type="submit" class="btn-submit">Save Record</button>
            </form>
        </div>
    </div>
</div>

<!-- Edit Modal -->
<div class="modal" id="editModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="editModalTitle"><i class="fas fa-edit"></i> Edit Record</h3>
            <span class="modal-close" onclick="closeEditModal()">&times;</span>
        </div>
        <div class="modal-body">
            <form method="POST" id="editForm">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="table" id="editTableName">
                <input type="hidden" name="id" id="editId">
                <div id="editFormFields"></div>
                <button type="submit" class="btn-submit">Update Record</button>
            </form>
        </div>
    </div>
</div>

<?php
// Close body and html tags
?>
</body>
</html>