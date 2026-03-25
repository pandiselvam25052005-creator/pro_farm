<?php
// create_default.php
$upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/pro_farm/uploads/products/';

// Create directory if it doesn't exist
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
    echo "Created directory: $upload_dir<br>";
}

// Create a simple default image
$default_image = $upload_dir . "default.jpg";

if (!file_exists($default_image)) {
    // Try to use GD library
    if (extension_loaded('gd')) {
        // Create a 300x300 image
        $im = imagecreatetruecolor(300, 300);
        
        // Green background
        $green = imagecolorallocate($im, 46, 125, 50);
        $white = imagecolorallocate($im, 255, 255, 255);
        
        // Fill background
        imagefilledrectangle($im, 0, 0, 300, 300, $green);
        
        // Add text
        $text = "No Image";
        $font_size = 5;
        $x = (300 - (imagefontwidth($font_size) * strlen($text))) / 2;
        $y = (300 - imagefontheight($font_size)) / 2;
        
        imagestring($im, $font_size, $x, $y, $text, $white);
        
        // Save image
        imagejpeg($im, $default_image, 90);
        imagedestroy($im);
        
        echo "Default image created using GD library: $default_image<br>";
    } else {
        // If GD not available, create a text file as fallback
        file_put_contents($default_image, "Default Image Placeholder");
        echo "GD library not found. Created placeholder file.<br>";
    }
} else {
    echo "Default image already exists<br>";
}

echo "<h3>Testing image URL:</h3>";
echo "<img src='http://localhost/pro_farm/uploads/products/default.jpg' style='max-width:200px; border:1px solid #ccc;' onerror='this.onerror=null; this.src=\"https://via.placeholder.com/200?text=Error\";'><br>";
echo "<br>";
echo "<a href='index.php'>Go to Shop</a>";
?>