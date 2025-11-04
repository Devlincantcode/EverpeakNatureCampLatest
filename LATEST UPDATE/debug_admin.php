<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Database connection
try {
    require_once 'config/database.php';
    $db = new Database();
    $pdo = $db->getConnection();
} catch (Exception $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Fetch all images
$carousel_images = $pdo->query("SELECT * FROM carousel_images ORDER BY created_at DESC")->fetchAll();
$gallery_images = $pdo->query("SELECT * FROM gallery_images ORDER BY created_at DESC")->fetchAll();

echo "<h1>Image Debug Information</h1>";

echo "<h2>Carousel Images (" . count($carousel_images) . ")</h2>";
if (empty($carousel_images)) {
    echo "<p>No carousel images found in database</p>";
} else {
    foreach ($carousel_images as $image) {
        echo "<div style='border: 2px solid red; padding: 10px; margin: 10px;'>";
        echo "<h3>Image ID: " . $image['id'] . "</h3>";
        echo "<p><strong>Image URL:</strong> " . $image['image_url'] . "</p>";
        echo "<p><strong>Alt Text:</strong> " . $image['alt_text'] . "</p>";
        echo "<p><strong>File exists:</strong> " . (file_exists($image['image_url']) ? 'YES' : 'NO') . "</p>";
        echo "<p><strong>Uploaded:</strong> " . $image['created_at'] . "</p>";
        
        if (file_exists($image['image_url'])) {
            echo "<img src='" . $image['image_url'] . "' style='max-width: 300px; border: 2px solid green;'>";
        } else {
            echo "<p style='color: red;'>FILE NOT FOUND: " . $image['image_url'] . "</p>";
        }
        echo "</div>";
    }
}

echo "<h2>Gallery Images (" . count($gallery_images) . ")</h2>";
if (empty($gallery_images)) {
    echo "<p>No gallery images found in database</p>";
} else {
    foreach ($gallery_images as $image) {
        echo "<div style='border: 2px solid blue; padding: 10px; margin: 10px;'>";
        echo "<h3>Image ID: " . $image['id'] . "</h3>";
        echo "<p><strong>Image URL:</strong> " . $image['image_url'] . "</p>";
        echo "<p><strong>Alt Text:</strong> " . $image['alt_text'] . "</p>";
        echo "<p><strong>File exists:</strong> " . (file_exists($image['image_url']) ? 'YES' : 'NO') . "</p>";
        echo "<p><strong>Uploaded:</strong> " . $image['created_at'] . "</p>";
        
        if (file_exists($image['image_url'])) {
            echo "<img src='" . $image['image_url'] . "' style='max-width: 300px; border: 2px solid green;'>";
        } else {
            echo "<p style='color: red;'>FILE NOT FOUND: " . $image['image_url'] . "</p>";
        }
        echo "</div>";
    }
}

// Test uploads directory
echo "<h2>Uploads Directory Check</h2>";
$upload_dir = 'uploads/';
if (!is_dir($upload_dir)) {
    echo "<p style='color: red;'>Uploads directory does not exist: " . $upload_dir . "</p>";
} else {
    echo "<p style='color: green;'>Uploads directory exists: " . $upload_dir . "</p>";
    echo "<p><strong>Permissions:</strong> " . substr(sprintf('%o', fileperms($upload_dir)), -4) . "</p>";
    
    $files = scandir($upload_dir);
    echo "<p><strong>Files in uploads directory:</strong></p>";
    echo "<ul>";
    foreach ($files as $file) {
        if ($file != '.' && $file != '..') {
            echo "<li>" . $file . " (" . filesize($upload_dir . $file) . " bytes)</li>";
        }
    }
    echo "</ul>";
}
?>