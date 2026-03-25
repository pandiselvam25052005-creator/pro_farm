<?php
// debug_images.php
echo "<h2>Image Path Debugger</h2>";

// Show current script location
echo "<h3>1. Current Script Location:</h3>";
echo "Script path: " . __FILE__ . "<br>";
echo "Script directory: " . __DIR__ . "<br>";

// Check uploads folder
echo "<h3>2. Uploads Folder Check:</h3>";
$uploads_path = $_SERVER['DOCUMENT_ROOT'] . '/pro_farm/uploads/products/';
echo "Full system path: " . $uploads_path . "<br>";
echo "Folder exists: " . (file_exists($uploads_path) ? 'YES' : 'NO') . "<br>";

if (file_exists($uploads_path)) {
    $files = scandir($uploads_path);
    echo "Files in folder:<br>";
    echo "<ul>";
    foreach($files as $file) {
        if($file != "." && $file != "..") {
            echo "<li>$file</li>";
        }
    }
    echo "</ul>";
}

// Test different image paths
echo "<h3>3. Testing Different Image Paths:</h3>";

$paths_to_test = [
    'Absolute URL: http://localhost/pro_farm/uploads/products/default.jpg',
    'Relative from root: /pro_farm/uploads/products/default.jpg',
    'Relative from shop: ../uploads/products/default.jpg',
    'Full system path: ' . $uploads_path . 'default.jpg'
];

foreach($paths_to_test as $path) {
    echo "<div style='margin:10px 0; padding:10px; border:1px solid #ccc;'>";
    echo "<strong>$path</strong><br>";
    
    // Check if file exists for local paths
    if(strpos($path, 'http') === false && strpos($path, 'system') === false) {
        $check_path = str_replace('../', $_SERVER['DOCUMENT_ROOT'] . '/pro_farm/', $path);
        $check_path = str_replace('/pro_farm', $_SERVER['DOCUMENT_ROOT'] . '/pro_farm', $check_path);
        echo "File exists: " . (file_exists(trim($check_path)) ? 'YES' : 'NO') . "<br>";
    } elseif(strpos($path, 'system') !== false) {
        $system_path = str_replace('Full system path: ', '', $path);
        echo "File exists: " . (file_exists($system_path) ? 'YES' : 'NO') . "<br>";
    }
    
    // Display image
    $img_src = str_replace('Full system path: ', '', $path);
    $img_src = str_replace('Absolute URL: ', '', $img_src);
    $img_src = str_replace('Relative from root: ', '', $img_src);
    $img_src = str_replace('Relative from shop: ', '', $img_src);
    
    echo "<img src='$img_src' style='max-width:200px; max-height:200px; border:1px solid #ccc; margin-top:10px;' onerror='this.onerror=null; this.src=\"https://via.placeholder.com/200?text=Error\";'><br>";
    echo "</div>";
}

// Create default image if needed
echo "<h3>4. Create Default Image:</h3>";
if (!file_exists($uploads_path . 'default.jpg')) {
    echo "Default image not found. <a href='create_default.php'>Click here to create default image</a>";
} else {
    echo "Default image exists!";
}
?>