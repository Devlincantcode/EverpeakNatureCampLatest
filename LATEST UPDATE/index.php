<?php
require_once 'config/database.php';
$db = new Database();
$pdo = $db->getConnection();
function getContent($key, $default = '') {
    global $pdo;
    $stmt = $pdo->prepare("SELECT content_value FROM website_content WHERE content_key = ?");
    $stmt->execute([$key]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result ? $result['content_value'] : $default;
}
$carousel_stmt = $pdo->query("SELECT * FROM carousel_images ORDER BY display_order");
$carousel_images = $carousel_stmt->fetchAll(PDO::FETCH_ASSOC);
$gallery_stmt = $pdo->query("SELECT * FROM gallery_images ORDER BY display_order LIMIT 3");
$gallery_images = $gallery_stmt->fetchAll(PDO::FETCH_ASSOC);
$all_gallery_stmt = $pdo->query("SELECT * FROM gallery_images ORDER BY display_order");
$all_gallery_images = $all_gallery_stmt->fetchAll(PDO::FETCH_ASSOC);
$popup_stmt = $pdo->query("SELECT * FROM popup_content WHERE is_active = 1 ORDER BY updated_at DESC LIMIT 1");
$popup_content = $popup_stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?php echo getContent('site_title', 'Everpeak PH'); ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="homepagestyle.css">
</head>

<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-black py-3 fixed-top">
  <div class="container">
    <a class="navbar-brand fw-bold text-white" href="#"><?php echo getContent('navbar_title', 'Everpeak Nature Camp'); ?></a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navMenu">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item"><a href="#" class="nav-link text-white">Home</a></li>
        <li class="nav-item"><a href="prices.php" class="nav-link text-white">Prices</a></li>
        <li class="nav-item"><a href="booknow.php" class="nav-link text-white">Booknow!</a></li>
      </ul>
    </div>
  </div>
</nav>

<header>
  <div id="Carousel" class="carousel slide" data-bs-ride="carousel">
    <div class="carousel-inner" id="carouselContainer">
      <?php if (!empty($carousel_images)): ?>
        <?php foreach ($carousel_images as $index => $image): ?>
          <div class="carousel-item <?php echo $index === 0 ? 'active' : ''; ?>">
            <img src="<?php echo htmlspecialchars($image['image_url']); ?>" alt="<?php echo htmlspecialchars($image['alt_text']); ?>" class="d-block w-100">
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <!-- Default carousel images -->
        <div class="carousel-item active">
          <img src="/WEBSYS/FinalProj/Carousel/Carousel3.jpg" alt="Everpeak Pool" class="d-block w-100">
        </div>
        <div class="carousel-item">
          <img src="/WEBSYS/FinalProj/Carousel/Carousel5.jpg" alt="Everpeak Interior Room" class="d-block w-100">
        </div>
      <?php endif; ?>
    </div>
    <div class="carousel-caption d-none d-md-block static-caption">
      <h1 class="display-5 fw-bold" id="mainTitle"><?php echo getContent('main_title', 'Welcome to Everpeak'); ?></h1>
      <p class="lead" id="mainTagline"><?php echo getContent('main_tagline', 'Your one step to tranquility 🌴'); ?></p>
    </div>
    <button class="carousel-control-prev" type="button" data-bs-target="#Carousel" data-bs-slide="prev">
      <span class="carousel-control-prev-icon"></span>
    </button>
    <button class="carousel-control-next" type="button" data-bs-target="#Carousel" data-bs-slide="next">
      <span class="carousel-control-next-icon"></span>
    </button>
  </div>
</header>

<main style="padding-top: 3rem; padding-bottom: 3rem;">
  <section class="container my-4 main-gallery">
    <div class="row g-3 align-items-stretch" id="galleryContainer">
      <?php if (!empty($gallery_images)): ?>
        <?php foreach ($gallery_images as $index => $image): ?>
          <?php if ($index === 0): ?>
            <div class="col-lg-8">
              <div class="img-holder">
                <img src="<?php echo htmlspecialchars($image['image_url']); ?>" class="gallery-img rounded-4" alt="<?php echo htmlspecialchars($image['alt_text']); ?>" data-index="<?php echo $index; ?>">
              </div>
            </div>
            <div class="col-lg-4 d-flex flex-column gap-3">
          <?php else: ?>
            <div class="img-holder flex-fill <?php echo $index === 2 ? 'position-relative show-more-wrapper' : ''; ?>" data-bs-toggle="modal" data-bs-target="#galleryModal">
              <img src="<?php echo htmlspecialchars($image['image_url']); ?>" class="gallery-img rounded-4" alt="<?php echo htmlspecialchars($image['alt_text']); ?>" data-index="<?php echo $index; ?>">
              <?php if ($index === 2): ?>
                <div class="show-more-overlay">+ Show More</div>
              <?php endif; ?>
            </div>
          <?php endif; ?>
        <?php endforeach; ?>
        </div>
      <?php else: ?>
        <!-- Default gallery layout -->
        <div class="col-lg-8">
          <div class="img-holder">
            <img src="/WEBSYS/FinalProj/Carousel/Carousel5.jpg" class="gallery-img rounded-4" alt="Main Camp Image" data-index="0">
          </div>
        </div>
        <div class="col-lg-4 d-flex flex-column gap-3">
          <div class="img-holder flex-fill">
            <img src="/WEBSYS/FinalProj/Carousel/Carousel3.jpg" class="gallery-img rounded-4" alt="Right Top" data-index="1">
          </div>
          <div class="img-holder flex-fill position-relative show-more-wrapper" data-bs-toggle="modal" data-bs-target="#galleryModal">
            <img src="/WEBSYS/FinalProj/Carousel/Carousel.jpg" class="gallery-img rounded-4" alt="Show More" data-index="2">
            <div class="show-more-overlay">+ Show More</div>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <!-- Gallery Modal -->
  <div class="modal fade" id="galleryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-fullscreen-md-down modal-xl">
      <div class="modal-content bg-black">
        <div class="modal-body p-0 position-relative">
          <div id="galleryCarousel" class="carousel slide" data-bs-ride="false">
            <div class="carousel-inner" id="modalGalleryContainer">
              <?php if (!empty($all_gallery_images)): ?>
                <?php foreach ($all_gallery_images as $index => $image): ?>
                  <div class="carousel-item <?php echo $index === 0 ? 'active' : ''; ?>">
                    <img src="<?php echo htmlspecialchars($image['image_url']); ?>" class="d-block w-100 modal-img" alt="<?php echo htmlspecialchars($image['alt_text']); ?>">
                  </div>
                <?php endforeach; ?>
              <?php else: ?>
                <!-- Default modal images -->
                <div class="carousel-item active">
                  <img src="/WEBSYS/FinalProj/Carousel/Carousel.jpg" class="d-block w-100 modal-img" alt="Main Camp Image">
                </div>
                <div class="carousel-item">
                  <img src="/WEBSYS/FinalProj/Carousel/Carousel3.jpg" class="d-block w-100 modal-img" alt="Right Top">
                </div>
              <?php endif; ?>
            </div>

            <button class="carousel-control-prev" type="button" data-bs-target="#galleryCarousel" data-bs-slide="prev">
              <span class="carousel-control-prev-icon" aria-hidden="true"></span>
            </button>
            <button class="carousel-control-next" type="button" data-bs-target="#galleryCarousel" data-bs-slide="next">
              <span class="carousel-control-next-icon" aria-hidden="true"></span>
            </button>

            <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
        </div>
      </div>
    </div>
  </div>

  <section class="container mb-5">
    <div class="row">
      <div class="col-lg-12">
        <h2 class="fw-bold" id="contentTitle"><?php echo getContent('content_title', 'Everpeak'); ?></h2>
        <p class="text-success fw-semibold" id="contentPrice"><?php echo getContent('content_price', 'Starts at ₱8,400.00/night'); ?></p>
        <p id="contentTagline"><?php echo getContent('content_tagline', 'Your one step to tranquility 🌴'); ?></p>
        <p><i class="bi bi-geo-alt-fill"></i> <span id="contentLocation"><?php echo getContent('content_location', 'Purok 6, Pintong Bocaue, San Mateo Rizal, San Mateo, Philippines'); ?></span></p>

        <hr>

        <h5 class="fw-bold mt-4 collapse-title" data-bs-toggle="collapse" data-bs-target="#amenitiesCollapse" aria-expanded="false" aria-controls="amenitiesCollapse">
          Amenities <i class="bi bi-chevron-down ms-2"></i>
        </h5>
        <div class="collapse" id="amenitiesCollapse">
          <div class="row mt-3">
            <div class="col-md-6">
              <ul class="list-unstyled" id="amenitiesLeft">
                <?php
                $amenities_left = getContent('amenities_left', "Swimming Pool\nFree WiFi\nAir Conditioning\nHot Shower");
                $amenities_left_items = explode("\n", $amenities_left);
                foreach ($amenities_left_items as $item): 
                  if (trim($item)): ?>
                    <li><i class="bi bi-check-circle"></i> <?php echo htmlspecialchars(trim($item)); ?></li>
                <?php endif; endforeach; ?>
              </ul>
            </div>
            <div class="col-md-6">
              <ul class="list-unstyled" id="amenitiesRight">
                <?php
                $amenities_right = getContent('amenities_right', "Parking Space\nKitchen Facilities\nBBQ Area\nSecurity");
                $amenities_right_items = explode("\n", $amenities_right);
                foreach ($amenities_right_items as $item): 
                  if (trim($item)): ?>
                    <li><i class="bi bi-check-circle"></i> <?php echo htmlspecialchars(trim($item)); ?></li>
                <?php endif; endforeach; ?>
              </ul>
            </div>
          </div>
        </div>
     
        <hr class="mt-4">

        <h5 class="fw-bold mt-4 collapse-title" data-bs-toggle="collapse" data-bs-target="#accessCollapse" aria-expanded="false" aria-controls="accessCollapse">
          Accessibilities <i class="bi bi-chevron-down ms-2"></i>
        </h5>
        <div class="collapse" id="accessCollapse">
          <div class="row mt-3">
            <div class="col-md-6">
              <ul class="list-unstyled" id="accessLeft">
                <?php
                $access_left = getContent('access_left', "Wheelchair Access\nElevator\nRamp Access");
                $access_left_items = explode("\n", $access_left);
                foreach ($access_left_items as $item): 
                  if (trim($item)): ?>
                    <li><i class="bi bi-check-circle"></i> <?php echo htmlspecialchars(trim($item)); ?></li>
                <?php endif; endforeach; ?>
              </ul>
            </div>
            <div class="col-md-6">
              <ul class="list-unstyled" id="accessRight">
                <?php
                $access_right = getContent('access_right', "Braille Signage\nAccessible Restrooms\nHandrails");
                $access_right_items = explode("\n", $access_right);
                foreach ($access_right_items as $item): 
                  if (trim($item)): ?>
                    <li><i class="bi bi-check-circle"></i> <?php echo htmlspecialchars(trim($item)); ?></li>
                <?php endif; endforeach; ?>
              </ul>
            </div>
          </div>
        </div>

        <hr class="mt-4">

        <h5 class="fw-bold mt-4">Transportation</h5>
        <div class="d-flex gap-2 mb-4" id="transportationContainer">
          <?php
          $transportation = getContent('transportation', 'Private Car, Public Jeepney, Taxi, Grab');
          $transportation_items = explode(',', $transportation);
          foreach ($transportation_items as $item): 
            if (trim($item)): ?>
              <span class="badge bg-light text-dark border"><?php echo htmlspecialchars(trim($item)); ?></span>
          <?php endif; endforeach; ?>
        </div>
      </div>
    </div>
  </section>
</main>

<footer class="new-footer text-white bg-black pt-5 pb-3">
  <div class="container">
    <div class="row mb-4">
      <div class="col-md-4 mb-4 mb-md-0">
        <h5 class="fw-bold text-uppercase" id="footerTitle"><?php echo getContent('footer_title', 'Everpeak<br>Philippines'); ?></h5>
        <p class="text-white-50 mt-3" id="footerDescription">
          <?php echo getContent('footer_description', 'Connects campers to campgrounds and stores, making every camping adventure seamless and memorable.'); ?>
        </p>
        <div class="social-icons d-flex gap-2 mt-4">
          <a href="<?php echo getContent('facebook_url', '#'); ?>" class="social-circle" target="_blank" id="facebookLink">
            <i class="bi bi-facebook"></i>
          </a>
        </div>
      </div>
    </div>
    <hr class="border-secondary mb-3">
    <div class="row align-items-center">
      <div class="col-md-6 mb-2 mb-md-0 d-flex align-items-center">
        <span class="fw-bold fs-5 me-4">Everpeak PH</span>
        <span class="small text-white-50" id="copyrightText"><?php echo getContent('copyright_text', '© 2025 Everpeak P.H. All Rights Reserved.'); ?></span>
      </div>
      <div class="col-md-6 text-md-end d-flex justify-content-center justify-content-md-end gap-3 small">
        <a href="#" class="text-white-50 text-decoration-none">Privacy Policy</a>
        <a href="#" class="text-white-50 text-decoration-none">Terms and Conditions</a>
      </div>
    </div>
  </div>
</footer>

<?php if ($popup_content): ?>
<div class="promo-popup" id="promoPopup">
  <div class="popup-box" id="popupBox">
    <button class="close-btn" onclick="closePopup()">✖</button>
    <h2><?php echo htmlspecialchars($popup_content['title']); ?></h2>
    <p><?php echo nl2br(htmlspecialchars($popup_content['message'])); ?></p>
  </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
  document.addEventListener('DOMContentLoaded', function() {
    setTimeout(() => {
      document.querySelectorAll('.gallery-img').forEach(function(img) {
        img.addEventListener('click', function() {
          const index = this.getAttribute('data-index');
          const modal = new bootstrap.Modal(document.getElementById('galleryModal'));
          const carousel = new bootstrap.Carousel(document.getElementById('galleryCarousel'));
          carousel.to(parseInt(index));
          modal.show();
        });
      });
    }, 100);
  });

  <?php if ($popup_content): ?>
  window.addEventListener('load', function() {
    setTimeout(function() {
      document.getElementById('promoPopup').classList.add('show');
    }, 1000);
  });

  function closePopup() {
    document.getElementById('promoPopup').classList.remove('show');
  }
  
  document.getElementById('promoPopup').addEventListener('click', function(e) {
    if (e.target === this) {
      closePopup();
    }
  });
  <?php endif; ?>
</script>

</body>
</html>