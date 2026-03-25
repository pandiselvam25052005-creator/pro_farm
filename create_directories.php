<?php
// create_directories.php
// Run this file once to create all required directories

$directories = [
    'uploads',
    'uploads/farmer-profiles',
    'uploads/products',
    'uploads/verification',
    'uploads/delivery-boys',
    'assets',
    'assets/css',
    'assets/js',
    'assets/images'
];

foreach ($directories as $dir) {
    if (!file_exists($dir)) {
        if (mkdir($dir, 0777, true)) {
            echo "Created directory: $dir<br>";
        } else {
            echo "Failed to create directory: $dir<br>";
        }
    } else {
        echo "Directory already exists: $dir<br>";
    }
}

// Create default images
$default_image_dir = 'assets/images';
if (!file_exists($default_image_dir . '/default-farmer.png')) {
    // You can copy a default image here
    echo "Please add default images to assets/images/";
}

echo "<br>Directory creation completed!";
?>