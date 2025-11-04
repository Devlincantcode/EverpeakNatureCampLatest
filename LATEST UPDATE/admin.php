<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Database connection
try {
    require_once 'config/database.php';
    $db = new Database();
    $pdo = $db->getConnection();
    
    // Create reservations table if it doesn't exist
    $pdo->exec("CREATE TABLE IF NOT EXISTS reservations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        email VARCHAR(255) NOT NULL,
        phone VARCHAR(20) NOT NULL,
        check_in DATE NOT NULL,
        check_out DATE NOT NULL,
        stay_type ENUM('day', 'night', 'whole') NOT NULL,
        adults INT NOT NULL,
        children INT NOT NULL,
        total_amount DECIMAL(10,2) NOT NULL,
        payment_method VARCHAR(50) NOT NULL,
        account_number VARCHAR(100),
        status ENUM('pending', 'confirmed', 'cancelled') DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
} catch (Exception $e) {
    $error = "Database error: " . $e->getMessage();
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    try {
        switch ($_POST['action']) {
            case 'upload_carousel':
                if (isset($_FILES['carousel_image']) && $_FILES['carousel_image']['error'] === UPLOAD_ERR_OK) {
                    $upload_dir = 'uploads/';
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }
                    
                    $file_extension = pathinfo($_FILES['carousel_image']['name'], PATHINFO_EXTENSION);
                    $filename = uniqid() . '.' . $file_extension;
                    $destination = $upload_dir . $filename;
                    
                    if (move_uploaded_file($_FILES['carousel_image']['tmp_name'], $destination)) {
                        $stmt = $pdo->prepare("INSERT INTO carousel_images (image_url, alt_text) VALUES (?, ?)");
                        $stmt->execute([$destination, $_POST['alt_text'] ?? '']);
                        $success = "Carousel image uploaded successfully!";
                    }
                }
                break;

            case 'upload_gallery':
                if (isset($_FILES['gallery_image']) && $_FILES['gallery_image']['error'] === UPLOAD_ERR_OK) {
                    $upload_dir = 'uploads/';
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }
                    
                    $file_extension = pathinfo($_FILES['gallery_image']['name'], PATHINFO_EXTENSION);
                    $filename = uniqid() . '.' . $file_extension;
                    $destination = $upload_dir . $filename;
                    
                    if (move_uploaded_file($_FILES['gallery_image']['tmp_name'], $destination)) {
                        $stmt = $pdo->prepare("INSERT INTO gallery_images (image_url, alt_text) VALUES (?, ?)");
                        $stmt->execute([$destination, $_POST['alt_text'] ?? '']);
                        $success = "Gallery image uploaded successfully!";
                    }
                }
                break;
                
            case 'delete_carousel':
                if (isset($_POST['image_id'])) {
                    $stmt = $pdo->prepare("DELETE FROM carousel_images WHERE id = ?");
                    $stmt->execute([$_POST['image_id']]);
                    $success = "Carousel image deleted successfully!";
                }
                break;

            case 'delete_gallery':
                if (isset($_POST['image_id'])) {
                    $stmt = $pdo->prepare("DELETE FROM gallery_images WHERE id = ?");
                    $stmt->execute([$_POST['image_id']]);
                    $success = "Gallery image deleted successfully!";
                }
                break;

            case 'update_content':
                $content_fields = [
                    'site_title', 'navbar_title', 'main_title', 'main_tagline',
                    'content_title', 'content_price', 'content_tagline', 'content_location',
                    'amenities_left', 'amenities_right', 'access_left', 'access_right',
                    'transportation', 'footer_title', 'footer_description', 'copyright_text',
                    'facebook_url'
                ];
                
                foreach ($content_fields as $field) {
                    if (isset($_POST[$field])) {
                        $stmt = $pdo->prepare("INSERT INTO website_content (content_key, content_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE content_value = ?");
                        $stmt->execute([$field, $_POST[$field], $_POST[$field]]);
                    }
                }
                $success = "Content updated successfully!";
                break;

            case 'update_prices':
                $price_fields = [
                    // Weekday Promo
                    'weekday_daytour_original', 'weekday_daytour_promo',
                    'weekday_nighttour_original', 'weekday_nighttour_promo', 
                    'weekday_wholeday_original', 'weekday_wholeday_promo',
                    
                    // Weekend Promo
                    'weekend_daytour_original', 'weekend_daytour_promo',
                    'weekend_nighttour_original', 'weekend_nighttour_promo',
                    'weekend_wholeday_original', 'weekend_wholeday_promo',
                    
                    // Promo title
                    'promo_title'
                ];
                
                foreach ($price_fields as $field) {
                    if (isset($_POST[$field])) {
                        $stmt = $pdo->prepare("INSERT INTO website_content (content_key, content_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE content_value = ?");
                        $stmt->execute([$field, $_POST[$field], $_POST[$field]]);
                    }
                }
                $success = "Prices updated successfully!";
                break;

            case 'update_popup':
                $stmt = $pdo->prepare("INSERT INTO popup_content (title, message, is_active) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE title = ?, message = ?, is_active = ?");
                $stmt->execute([
                    $_POST['popup_title'] ?? '', 
                    $_POST['popup_message'] ?? '', 
                    isset($_POST['popup_active']) ? 1 : 0,
                    $_POST['popup_title'] ?? '', 
                    $_POST['popup_message'] ?? '', 
                    isset($_POST['popup_active']) ? 1 : 0
                ]);
                $success = "Popup content updated successfully!";
                break;

            // Add reservation management cases
            case 'cancel_reservation':
                if (isset($_POST['reservation_id'])) {
                    $stmt = $pdo->prepare("UPDATE reservations SET status = 'cancelled' WHERE id = ?");
                    $stmt->execute([$_POST['reservation_id']]);
                    $success = "Reservation cancelled successfully!";
                }
                break;

            case 'confirm_reservation':
                if (isset($_POST['reservation_id'])) {
                    $stmt = $pdo->prepare("UPDATE reservations SET status = 'confirmed' WHERE id = ?");
                    $stmt->execute([$_POST['reservation_id']]);
                    $success = "Reservation confirmed successfully!";
                }
                break;
        }
        
        // Refresh the page to show updated images
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
        
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Fetch current data
try {
    $carousel_images = $pdo->query("SELECT * FROM carousel_images ORDER BY id DESC")->fetchAll();
    $gallery_images = $pdo->query("SELECT * FROM gallery_images ORDER BY id DESC")->fetchAll();
    $website_content = $pdo->query("SELECT * FROM website_content")->fetchAll(PDO::FETCH_KEY_PAIR);
    $popup_content = $pdo->query("SELECT * FROM popup_content WHERE is_active = 1 ORDER BY updated_at DESC LIMIT 1")->fetch();
    $reservations = $pdo->query("SELECT * FROM reservations ORDER BY created_at DESC")->fetchAll();
} catch (Exception $e) {
    $carousel_images = [];
    $gallery_images = [];
    $website_content = [];
    $popup_content = [];
    $reservations = [];
}

$content = [];
foreach ($website_content as $key => $value) {
    $content[$key] = $value;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Everpeak</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        .image-preview {
            max-width: 100%;
            height: 150px;
            object-fit: cover;
            border-radius: 8px;
        }
        .image-card {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
        }
        .sidebar {
            background: #2c3e50;
            color: white;
            min-height: 100vh;
        }
        .sidebar .nav-link {
            color: white;
            padding: 10px 15px;
            margin: 5px 0;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            background: #34495e;
        }
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 15px;
        }
        .booked-dates {
            max-height: 200px;
            overflow-y: auto;
            border: 1px solid #ddd;
            padding: 10px;
            border-radius: 5px;
            background: #f8f9fa;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-3 col-lg-2 sidebar p-0">
                <div class="p-3">
                    <h4 class="text-white">Everpeak Admin</h4>
                </div>
                <nav class="nav flex-column">
                    <a class="nav-link active" href="#carousel">Carousel</a>
                    <a class="nav-link" href="#gallery">Gallery</a>
                    <a class="nav-link" href="#prices">Prices</a>
                    <a class="nav-link" href="#reservations">Reservations</a>
                    <a class="nav-link" href="#content">Content</a>
                    <a class="nav-link" href="#popup">Popup</a>
                    <a class="nav-link" href="/" target="_blank">View Site</a>
                </nav>
            </div>

            <div class="col-md-9 col-lg-10 p-4">
                <h2 class="mb-4">Admin Dashboard</h2>

                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <?php if (isset($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>

                <!-- Stats -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="stat-card">
                            <h4><?php echo count($carousel_images); ?></h4>
                            <p>Carousel Images</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <h4><?php echo count($gallery_images); ?></h4>
                            <p>Gallery Images</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <h4><?php echo count($reservations); ?></h4>
                            <p>Total Reservations</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <h4><?php 
                                $pending_count = array_filter($reservations, function($res) { 
                                    return $res['status'] == 'pending'; 
                                });
                                echo count($pending_count);
                            ?></h4>
                            <p>Pending Reservations</p>
                        </div>
                    </div>
                </div>

                <!-- Carousel Management -->
                <section id="carousel" class="mb-5">
                    <div class="card">
                        <div class="card-header">
                            <h5>Carousel Images (<?php echo count($carousel_images); ?>)</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" enctype="multipart/form-data" class="mb-4">
                                <input type="hidden" name="action" value="upload_carousel">
                                <div class="row">
                                    <div class="col-md-6">
                                        <label class="form-label">Upload Image</label>
                                        <input type="file" name="carousel_image" class="form-control" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Description</label>
                                        <input type="text" name="alt_text" class="form-control" required>
                                    </div>
                                    <div class="col-md-2">
                                        <button type="submit" class="btn btn-primary mt-4">Upload</button>
                                    </div>
                                </div>
                            </form>

                            <h6>Current Images</h6>
                            <div class="row">
                                <?php if (empty($carousel_images)): ?>
                                    <div class="col-12">
                                        <p class="text-muted">No carousel images uploaded yet.</p>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($carousel_images as $image): ?>
                                        <div class="col-md-3 mb-3">
                                            <div class="border p-2">
                                                <img src="<?php echo $image['image_url']; ?>" class="image-preview w-100 mb-2">
                                                <p class="small"><?php echo $image['alt_text']; ?></p>
                                                <form method="POST">
                                                    <input type="hidden" name="action" value="delete_carousel">
                                                    <input type="hidden" name="image_id" value="<?php echo $image['id']; ?>">
                                                    <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Delete?')">Delete</button>
                                                </form>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Gallery Management -->
                <section id="gallery" class="mb-5">
                    <div class="card">
                        <div class="card-header">
                            <h5>Gallery Images (<?php echo count($gallery_images); ?>)</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" enctype="multipart/form-data" class="mb-4">
                                <input type="hidden" name="action" value="upload_gallery">
                                <div class="row">
                                    <div class="col-md-6">
                                        <label class="form-label">Upload Image</label>
                                        <input type="file" name="gallery_image" class="form-control" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Description</label>
                                        <input type="text" name="alt_text" class="form-control" required>
                                    </div>
                                    <div class="col-md-2">
                                        <button type="submit" class="btn btn-primary mt-4">Upload</button>
                                    </div>
                                </div>
                            </form>

                            <h6>Current Images</h6>
                            <div class="row">
                                <?php if (empty($gallery_images)): ?>
                                    <div class="col-12">
                                        <p class="text-muted">No gallery images uploaded yet.</p>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($gallery_images as $image): ?>
                                        <div class="col-md-3 mb-3">
                                            <div class="border p-2">
                                                <img src="<?php echo $image['image_url']; ?>" class="image-preview w-100 mb-2">
                                                <p class="small"><?php echo $image['alt_text']; ?></p>
                                                <form method="POST">
                                                    <input type="hidden" name="action" value="delete_gallery">
                                                    <input type="hidden" name="image_id" value="<?php echo $image['id']; ?>">
                                                    <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Delete?')">Delete</button>
                                                </form>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Price Management -->
                <section id="prices" class="mb-5">
                    <div class="card">
                        <div class="card-header">
                            <h5>Price Management</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <input type="hidden" name="action" value="update_prices">
                                
                                <div class="mb-3">
                                    <label class="form-label">Promo Title</label>
                                    <input type="text" name="promo_title" class="form-control" value="<?php echo htmlspecialchars($content['promo_title'] ?? 'RAINY SEASON PROMO!!!'); ?>">
                                </div>

                                <h6>Weekday Promo (Monday - Thursday)</h6>
                                <div class="row mb-4">
                                    <div class="col-md-4">
                                        <div class="card">
                                            <div class="card-body">
                                                <h6>Day Tour</h6>
                                                <div class="mb-2">
                                                    <label class="form-label small">Original Price</label>
                                                    <input type="text" name="weekday_daytour_original" class="form-control" value="<?php echo htmlspecialchars($content['weekday_daytour_original'] ?? '9,000.00'); ?>">
                                                </div>
                                                <div class="mb-2">
                                                    <label class="form-label small">Promo Price</label>
                                                    <input type="text" name="weekday_daytour_promo" class="form-control" value="<?php echo htmlspecialchars($content['weekday_daytour_promo'] ?? '5,000.00'); ?>">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="card">
                                            <div class="card-body">
                                                <h6>Night Tour</h6>
                                                <div class="mb-2">
                                                    <label class="form-label small">Original Price</label>
                                                    <input type="text" name="weekday_nighttour_original" class="form-control" value="<?php echo htmlspecialchars($content['weekday_nighttour_original'] ?? '10,000.00'); ?>">
                                                </div>
                                                <div class="mb-2">
                                                    <label class="form-label small">Promo Price</label>
                                                    <input type="text" name="weekday_nighttour_promo" class="form-control" value="<?php echo htmlspecialchars($content['weekday_nighttour_promo'] ?? '6,000.00'); ?>">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="card">
                                            <div class="card-body">
                                                <h6>Whole Day Stay</h6>
                                                <div class="mb-2">
                                                    <label class="form-label small">Original Price</label>
                                                    <input type="text" name="weekday_wholeday_original" class="form-control" value="<?php echo htmlspecialchars($content['weekday_wholeday_original'] ?? '10,000.00'); ?>">
                                                </div>
                                                <div class="mb-2">
                                                    <label class="form-label small">Promo Price</label>
                                                    <input type="text" name="weekday_wholeday_promo" class="form-control" value="<?php echo htmlspecialchars($content['weekday_wholeday_promo'] ?? '10,000.00'); ?>">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <h6>Weekend Promo (Friday - Sunday)</h6>
                                <div class="row mb-4">
                                    <div class="col-md-4">
                                        <div class="card">
                                            <div class="card-body">
                                                <h6>Day Tour</h6>
                                                <div class="mb-2">
                                                    <label class="form-label small">Original Price</label>
                                                    <input type="text" name="weekend_daytour_original" class="form-control" value="<?php echo htmlspecialchars($content['weekend_daytour_original'] ?? '9,000.00'); ?>">
                                                </div>
                                                <div class="mb-2">
                                                    <label class="form-label small">Promo Price</label>
                                                    <input type="text" name="weekend_daytour_promo" class="form-control" value="<?php echo htmlspecialchars($content['weekend_daytour_promo'] ?? '6,000.00'); ?>">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="card">
                                            <div class="card-body">
                                                <h6>Night Tour</h6>
                                                <div class="mb-2">
                                                    <label class="form-label small">Original Price</label>
                                                    <input type="text" name="weekend_nighttour_original" class="form-control" value="<?php echo htmlspecialchars($content['weekend_nighttour_original'] ?? '10,000.00'); ?>">
                                                </div>
                                                <div class="mb-2">
                                                    <label class="form-label small">Promo Price</label>
                                                    <input type="text" name="weekend_nighttour_promo" class="form-control" value="<?php echo htmlspecialchars($content['weekend_nighttour_promo'] ?? '7,000.00'); ?>">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="card">
                                            <div class="card-body">
                                                <h6>Whole Day Stay</h6>
                                                <div class="mb-2">
                                                    <label class="form-label small">Original Price</label>
                                                    <input type="text" name="weekend_wholeday_original" class="form-control" value="<?php echo htmlspecialchars($content['weekend_wholeday_original'] ?? '10,000.00'); ?>">
                                                </div>
                                                <div class="mb-2">
                                                    <label class="form-label small">Promo Price</label>
                                                    <input type="text" name="weekend_wholeday_promo" class="form-control" value="<?php echo htmlspecialchars($content['weekend_wholeday_promo'] ?? '12,600.00'); ?>">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <button type="submit" class="btn btn-success">Update Prices</button>
                            </form>
                        </div>
                    </div>
                </section>

                <!-- Reservation Management -->
                <section id="reservations" class="mb-5">
                    <div class="card">
                        <div class="card-header">
                            <h5>Reservation Management (<?php echo count($reservations); ?>)</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <h6>Current Reservations</h6>
                                <?php if (empty($reservations)): ?>
                                    <p class="text-muted">No reservations yet.</p>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-striped">
                                            <thead>
                                                <tr>
                                                    <th>Name</th>
                                                    <th>Dates</th>
                                                    <th>Stay Type</th>
                                                    <th>Guests</th>
                                                    <th>Amount</th>
                                                    <th>Status</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($reservations as $reservation): ?>
                                                    <tr>
                                                        <td>
                                                            <strong><?php echo htmlspecialchars($reservation['name']); ?></strong><br>
                                                            <small class="text-muted"><?php echo htmlspecialchars($reservation['email']); ?></small><br>
                                                            <small class="text-muted"><?php echo htmlspecialchars($reservation['phone']); ?></small>
                                                        </td>
                                                        <td>
                                                            <?php echo date('M j, Y', strtotime($reservation['check_in'])); ?><br>
                                                            to<br>
                                                            <?php echo date('M j, Y', strtotime($reservation['check_out'])); ?>
                                                        </td>
                                                        <td>
                                                            <?php 
                                                            $stay_types = [
                                                                'day' => 'Day Tour',
                                                                'night' => 'Night Tour', 
                                                                'whole' => 'Whole Day Stay'
                                                            ];
                                                            echo $stay_types[$reservation['stay_type']] ?? $reservation['stay_type'];
                                                            ?>
                                                        </td>
                                                        <td>
                                                            <?php echo $reservation['adults']; ?> adults<br>
                                                            <?php echo $reservation['children']; ?> children
                                                        </td>
                                                        <td>₱<?php echo number_format($reservation['total_amount'], 2); ?></td>
                                                        <td>
                                                            <span class="badge 
                                                                <?php echo $reservation['status'] == 'confirmed' ? 'bg-success' : 
                                                                       ($reservation['status'] == 'cancelled' ? 'bg-danger' : 'bg-warning'); ?>">
                                                                <?php echo ucfirst($reservation['status']); ?>
                                                            </span>
                                                        </td>
                                                        <td>
                                                            <?php if ($reservation['status'] == 'pending' || $reservation['status'] == 'confirmed'): ?>
                                                                <form method="POST" style="display: inline;">
                                                                    <input type="hidden" name="action" value="cancel_reservation">
                                                                    <input type="hidden" name="reservation_id" value="<?php echo $reservation['id']; ?>">
                                                                    <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Cancel this reservation?')">Cancel</button>
                                                                </form>
                                                            <?php endif; ?>
                                                            
                                                            <?php if ($reservation['status'] == 'pending'): ?>
                                                                <form method="POST" style="display: inline;">
                                                                    <input type="hidden" name="action" value="confirm_reservation">
                                                                    <input type="hidden" name="reservation_id" value="<?php echo $reservation['id']; ?>">
                                                                    <button type="submit" class="btn btn-success btn-sm" onclick="return confirm('Confirm this reservation?')">Confirm</button>
                                                                </form>
                                                            <?php endif; ?>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="mb-3">
                                <h6>Booked Dates (Unavailable)</h6>
                                <?php
                                // Fetch all confirmed reservation dates
                                try {
                                    $booked_dates = $pdo->query("
                                        SELECT check_in, check_out 
                                        FROM reservations 
                                        WHERE status = 'confirmed' 
                                        AND check_in >= CURDATE()
                                    ")->fetchAll();
                                    
                                    $all_booked_dates = [];
                                    foreach ($booked_dates as $booking) {
                                        $start = new DateTime($booking['check_in']);
                                        $end = new DateTime($booking['check_out']);
                                        $end->modify('-1 day'); // Exclude check-out date
                                        
                                        $interval = new DateInterval('P1D');
                                        $period = new DatePeriod($start, $interval, $end);
                                        
                                        foreach ($period as $date) {
                                            $all_booked_dates[] = $date->format('Y-m-d');
                                        }
                                    }
                                    $all_booked_dates = array_unique($all_booked_dates);
                                    sort($all_booked_dates);
                                    
                                } catch (Exception $e) {
                                    $all_booked_dates = [];
                                }
                                ?>
                                
                                <?php if (empty($all_booked_dates)): ?>
                                    <p class="text-muted">No booked dates.</p>
                                <?php else: ?>
                                    <div class="booked-dates">
                                        <?php foreach ($all_booked_dates as $date): ?>
                                            <span class="badge bg-danger me-2 mb-2">
                                                <?php echo date('M j, Y', strtotime($date)); ?>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Content Management -->
                <section id="content" class="mb-5">
                    <div class="card">
                        <div class="card-header">
                            <h5>Website Content</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <input type="hidden" name="action" value="update_content">
                                
                                <div class="mb-3">
                                    <label class="form-label">Site Title</label>
                                    <input type="text" name="site_title" class="form-control" value="<?php echo $content['site_title'] ?? ''; ?>">
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Main Title</label>
                                    <input type="text" name="main_title" class="form-control" value="<?php echo $content['main_title'] ?? ''; ?>">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Main Tagline</label>
                                    <input type="text" name="main_tagline" class="form-control" value="<?php echo $content['main_tagline'] ?? ''; ?>">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Content Title</label>
                                    <input type="text" name="content_title" class="form-control" value="<?php echo $content['content_title'] ?? ''; ?>">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Content Price</label>
                                    <input type="text" name="content_price" class="form-control" value="<?php echo $content['content_price'] ?? ''; ?>">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Content Tagline</label>
                                    <input type="text" name="content_tagline" class="form-control" value="<?php echo $content['content_tagline'] ?? ''; ?>">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Location</label>
                                    <input type="text" name="content_location" class="form-control" value="<?php echo $content['content_location'] ?? ''; ?>">
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Amenities (Left Column - One per line)</label>
                                        <textarea name="amenities_left" class="form-control" rows="5"><?php echo $content['amenities_left'] ?? ''; ?></textarea>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Amenities (Right Column - One per line)</label>
                                        <textarea name="amenities_right" class="form-control" rows="5"><?php echo $content['amenities_right'] ?? ''; ?></textarea>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Accessibilities (Left Column - One per line)</label>
                                        <textarea name="access_left" class="form-control" rows="4"><?php echo $content['access_left'] ?? ''; ?></textarea>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Accessibilities (Right Column - One per line)</label>
                                        <textarea name="access_right" class="form-control" rows="4"><?php echo $content['access_right'] ?? ''; ?></textarea>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Transportation (Comma separated)</label>
                                    <input type="text" name="transportation" class="form-control" value="<?php echo $content['transportation'] ?? ''; ?>">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Footer Title</label>
                                    <input type="text" name="footer_title" class="form-control" value="<?php echo $content['footer_title'] ?? ''; ?>">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Footer Description</label>
                                    <textarea name="footer_description" class="form-control" rows="3"><?php echo $content['footer_description'] ?? ''; ?></textarea>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Copyright Text</label>
                                    <input type="text" name="copyright_text" class="form-control" value="<?php echo $content['copyright_text'] ?? ''; ?>">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Facebook URL</label>
                                    <input type="url" name="facebook_url" class="form-control" value="<?php echo $content['facebook_url'] ?? ''; ?>" placeholder="https://facebook.com/yourpage">
                                </div>
                                
                                <button type="submit" class="btn btn-success">Update Content</button>
                            </form>
                        </div>
                    </div>
                </section>

                <!-- Popup Management -->
                <section id="popup" class="mb-5">
                    <div class="card">
                        <div class="card-header">
                            <h5>Popup Content</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <input type="hidden" name="action" value="update_popup">
                                
                                <div class="mb-3">
                                    <div class="form-check">
                                        <input type="checkbox" name="popup_active" class="form-check-input" id="popupActive" <?php echo ($popup_content && $popup_content['is_active']) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="popupActive">Enable Popup</label>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Popup Title</label>
                                    <input type="text" name="popup_title" class="form-control" value="<?php echo $popup_content['title'] ?? ''; ?>">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Popup Message</label>
                                    <textarea name="popup_message" class="form-control" rows="4"><?php echo $popup_content['message'] ?? ''; ?></textarea>
                                </div>

                                <button type="submit" class="btn btn-success">Update Popup</button>
                            </form>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>