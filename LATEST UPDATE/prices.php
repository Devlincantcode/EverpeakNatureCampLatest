<?php
// Database connection for prices
$content = [];
$default_prices = [
    'promo_title' => 'RAINY SEASON PROMO!!!',
    'weekday_daytour_original' => '9,000.00',
    'weekday_daytour_promo' => '5,000.00',
    'weekday_nighttour_original' => '10,000.00',
    'weekday_nighttour_promo' => '6,000.00',
    'weekday_wholeday_original' => '10,000.00',
    'weekday_wholeday_promo' => '10,000.00',
    'weekend_daytour_original' => '9,000.00',
    'weekend_daytour_promo' => '6,000.00',
    'weekend_nighttour_original' => '10,000.00',
    'weekend_nighttour_promo' => '7,000.00',
    'weekend_wholeday_original' => '10,000.00',
    'weekend_wholeday_promo' => '12,600.00'
];

try {
    require_once 'config/database.php';
    $db = new Database();
    $pdo = $db->getConnection();
    
    // Fetch all website content
    $stmt = $pdo->query("SELECT content_key, content_value FROM website_content");
    $website_content = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    // Use database values if they exist, otherwise use defaults
    foreach ($default_prices as $key => $default_value) {
        $content[$key] = isset($website_content[$key]) ? $website_content[$key] : $default_value;
    }
    
} catch (Exception $e) {
    // If there's an error, use default values
    foreach ($default_prices as $key => $default_value) {
        $content[$key] = $default_value;
    }
    error_log("Prices.php database error: " . $e->getMessage());
}

// DEBUG: Show what prices are being used
echo "<!-- DEBUG: Using prices -->";
foreach ($content as $key => $value) {
    echo "<!-- $key: $value -->";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Everpeak Nature Camp - Prices and Deals</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="prices.css">
</head>
<body>
  
  <!-- Wood-like Navigation Bar -->
  <nav class="navbar navbar-expand-lg navbar-dark py-3 fixed-top">
    <div class="container">
      <a class="navbar-brand fw-bold" href="index.php">Everpeak Nature Camp</a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="navMenu">
        <ul class="navbar-nav ms-auto">
          <li class="nav-item"><a href="index.php" class="nav-link">Home</a></li>
          <li class="nav-item"><a href="prices.php" class="nav-link">Prices</a></li>
          <li class="nav-item"><a href="booknow.php" class="nav-link">Book Now</a></li>
        </ul>
      </div>
    </div>
  </nav>

  <!-- Keep your original content structure -->
  <header class="header">
    <h1>Everpeak Nature Camp Private Resort</h1>
    <h2>Prices and Deals</h2>
  </header>

  <div class="promo-container">
    <h2 class="promo-title"><?php echo $content['promo_title'] ?? 'RAINY SEASON PROMO!!!'; ?></h2>

    <div class="deals-grid">
      <div class="promo-group">
        <h3>WEEKDAY PROMO<br>(Monday - Thursday)</h3>

        <div class="price-box">
          <h4>Day Tour</h4>
          <p class="time-range">8:00AM - 5:00PM</p>
          <div class="price-details">
            <p class="original-price"><?php echo $content['weekday_daytour_original'] ?? '9,000.00'; ?></p>
            <p class="promo-price"><span>₱</span><?php echo $content['weekday_daytour_promo'] ?? '5,000.00'; ?></p>
          </div>
          <p class="guest-limit">Up to 12 guest</p>
        </div>

        <div class="price-box">
          <h4>Night Tour</h4>
          <p class="time-range">5:00PM - 7:00AM</p>
          <div class="price-details">
            <p class="original-price"><?php echo $content['weekday_nighttour_original'] ?? '10,000.00'; ?></p>
            <p class="promo-price"><span>₱</span><?php echo $content['weekday_nighttour_promo'] ?? '6,000.00'; ?></p>
          </div>
          <p class="guest-limit">Up to 12 guest</p>
        </div>

        <div class="price-box">
          <h4>Whole Day Stay</h4>
          <p class="time-range">3:00PM - 12:00NN</p>
          <div class="price-details">
            <p class="original-price"><?php echo $content['weekday_wholeday_original'] ?? '10,000.00'; ?></p>
            <p class="promo-price"><span>₱</span><?php echo $content['weekday_wholeday_promo'] ?? '10,000.00'; ?></p>
          </div>
          <p class="guest-limit">Up to 12 guest</p>
        </div>
      </div>

      <div class="promo-group">
        <h3>WEEKEND PROMO<br>(Friday - Sunday)</h3>

        <div class="price-box">
          <h4>Day Tour</h4>
          <p class="time-range">8:00AM - 5:00PM</p>
          <div class="price-details">
            <p class="original-price"><?php echo $content['weekend_daytour_original'] ?? '9,000.00'; ?></p>
            <p class="promo-price"><span>₱</span><?php echo $content['weekend_daytour_promo'] ?? '6,000.00'; ?></p>
          </div>
          <p class="guest-limit">Up to 12 guest</p>
        </div>

        <div class="price-box">
          <h4>Night Tour</h4>
          <p class="time-range">5:00PM - 7:00AM</p>
          <div class="price-details">
            <p class="original-price"><?php echo $content['weekend_nighttour_original'] ?? '10,000.00'; ?></p>
            <p class="promo-price"><span>₱</span><?php echo $content['weekend_nighttour_promo'] ?? '7,000.00'; ?></p>
          </div>
          <p class="guest-limit">Up to 12 guest</p>
        </div>

        <div class="price-box">
          <h4>Whole Day Stay</h4>
          <p class="time-range">3:00PM - 12:00NN</p>
          <div class="price-details">
            <p class="original-price"><?php echo $content['weekend_wholeday_original'] ?? '10,000.00'; ?></p>
            <p class="promo-price"><span>₱</span><?php echo $content['weekend_wholeday_promo'] ?? '12,600.00'; ?></p>
          </div>
          <p class="guest-limit">Up to 12 guest</p>
        </div>
      </div>
    </div>
  </div>

  <div class="book-now-container">
    <a href="index.php" class="book-now-btn">← Back to Home</a>
    <a href="booknow.php" class="book-now-btn">📖 Book Now</a>
  </div>

  <div class="promo-popup" id="promoPopup">
    <div class="popup-box" id="popupBox">
      <button class="close-btn" onclick="closePopup()">✖</button>
      <h2>🌧️ Rainy Season Promo!</h2>
      <p>WE ARE IN RAINY SEASON PROMO!!!<br>BOOK NOW FOR AN EVEN GREATER EXPERIENCE 🌴</p>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="prices.js"></script>
</body>
</html>