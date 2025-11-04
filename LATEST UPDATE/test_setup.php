<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h1>Everpeak Setup Test</h1>";

// Test 1: PHP Version
echo "<p>PHP Version: " . phpversion() . " ✓</p>";

// Test 2: Database Connection
echo "<h3>Testing Database Connection:</h3>";
try {
    require_once 'config/database.php';
    $db = new Database();
    $pdo = $db->getConnection();
    
    if ($pdo) {
        echo "<p style='color: green;'>✓ Database Connection: SUCCESS</p>";
        
        // Test if tables exist
        $tables = ['carousel_images', 'gallery_images', 'website_content', 'popup_content'];
        foreach ($tables as $table) {
            $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
            if ($stmt->rowCount() > 0) {
                echo "<p style='color: green;'>✓ Table '$table' exists</p>";
            } else {
                echo "<p style='color: orange;'>⚠ Table '$table' missing - you need to run the SQL</p>";
            }
        }
    } else {
        echo "<p style='color: red;'>✗ Database Connection: FAILED</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Database Error: " . $e->getMessage() . "</p>";
}

// Test 3: File Permissions
echo "<h3>Testing File Permissions:</h3>";
$folders = ['config', 'uploads'];
foreach ($folders as $folder) {
    if (is_writable($folder)) {
        echo "<p style='color: green;'>✓ Folder '$folder' is writable</p>";
    } else {
        echo "<p style='color: red;'>✗ Folder '$folder' is NOT writable</p>";
    }
}

// Test 4: Required Extensions
echo "<h3>Testing Required PHP Extensions:</h3>";
$extensions = ['pdo_mysql', 'gd', 'mbstring'];
foreach ($extensions as $ext) {
    if (extension_loaded($ext)) {
        echo "<p style='color: green;'>✓ Extension '$ext' loaded</p>";
    } else {
        echo "<p style='color: orange;'>⚠ Extension '$ext' not loaded</p>";
    }
}
?>