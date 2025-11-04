<?php
// Database connection for checking availability
try {
    require_once 'config/database.php';
    $db = new Database();
    $pdo = $db->getConnection();
    
    // Fetch booked dates
    $booked_dates = $pdo->query("
        SELECT check_in, check_out 
        FROM reservations 
        WHERE status = 'confirmed' 
        AND check_in >= CURDATE()
    ")->fetchAll();
    
    $unavailable_dates = [];
    foreach ($booked_dates as $booking) {
        $start = new DateTime($booking['check_in']);
        $end = new DateTime($booking['check_out']);
        $end->modify('-1 day');
        
        $interval = new DateInterval('P1D');
        $period = new DatePeriod($start, $interval, $end);
        
        foreach ($period as $date) {
            $unavailable_dates[] = $date->format('Y-m-d');
        }
    }
    $unavailable_dates = array_unique($unavailable_dates);
    
} catch (Exception $e) {
    $unavailable_dates = [];
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'make_reservation') {
    try {
        $stmt = $pdo->prepare("INSERT INTO reservations (name, email, phone, check_in, check_out, stay_type, adults, children, total_amount, payment_method, account_number, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
        
        $stmt->execute([
            $_POST['name'],
            $_POST['email'],
            $_POST['phone'],
            $_POST['check_in'],
            $_POST['check_out'],
            $_POST['stay_type'],
            $_POST['adults'],
            $_POST['children'],
            $_POST['total_amount'],
            $_POST['payment_method'],
            $_POST['account_number']
        ]);
        
        $reservation_success = true;
        $reservation_id = $pdo->lastInsertId();
        
    } catch (Exception $e) {
        $reservation_error = "Error making reservation: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Everpeak Nature Camp Booking</title>
    <link rel="stylesheet" href="booknow.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        .unavailable-date {
            background-color: #ffcccc !important;
            color: #999 !important;
            cursor: not-allowed !important;
            text-decoration: line-through;
        }
    </style>
</head>
<body>
    <nav>
        <ul>
            <a href="index.php">Home</a>
        </ul>
        <div class="logo">Everpeak Nature Camp</div>
    </nav>

    <?php if (isset($reservation_success)): ?>
        <div class="alert alert-success text-center">
            <h4>Reservation Submitted Successfully!</h4>
            <p>Your reservation ID is: <strong>#<?php echo $reservation_id; ?></strong></p>
            <p>We will contact you shortly to confirm your booking.</p>
        </div>
    <?php endif; ?>

    <?php if (isset($reservation_error)): ?>
        <div class="alert alert-danger text-center">
            <?php echo $reservation_error; ?>
        </div>
    <?php endif; ?>

    <div class="booking-container">
        <form method="POST" id="bookingForm">
            <input type="hidden" name="action" value="make_reservation">
            
            <div id="step1" class="step active">
                <h2>Guest Information</h2>
                <input type="text" id="name" name="name" placeholder="Name" required>
                <input type="email" id="email" name="email" placeholder="Gmail" required>
                <input type="tel" id="number" name="phone" placeholder="Number" required>
                <div id="numberError" class="error" aria-live="polite"></div>
                <button type="button" id="step1Confirm" class="accent-btn">Confirm</button>
            </div>

            <div id="step2" class="step">
                <h2>Select Your Stay</h2>
                
                <div id="summaryDisplay" class="summary-display">
                    <div class="summary-item clickable">
                        <span class="icon">&#128100;</span>
                        <p>Guests</p>
                        <span id="guestCountDisplay">1 adult, 0 children</span>
                    </div>
                    <div class="summary-item">
                        <span class="icon">&#128197;</span>
                        <p>Check-in</p>
                        <span id="checkInDisplay">Select Date</span>
                    </div>
                    <div class="summary-item">
                        <span class="icon">&#128197;</span>
                        <p>Check-out</p>
                        <span id="checkOutDisplay">Select Date</span>
                    </div>
                </div>

                <input type="hidden" id="checkInInput" name="check_in">
                <input type="hidden" id="checkOutInput" name="check_out">
                <input type="hidden" id="adultsInput" name="adults" value="1">
                <input type="hidden" id="childrenInput" name="children" value="0">
                <input type="hidden" id="stayTypeInput" name="stay_type">
                <input type="hidden" id="totalAmountInput" name="total_amount">

                <div class="calendar-controls wide-controls">
                    <button type="button" onclick="prevMonths()">&#9664; Prev</button>
                    <button type="button" onclick="nextMonths()">Next &#9654;</button>
                </div>

                <div class="calendars-container" id="calendarsContainer">
                    <!-- Calendars will be generated here -->
                </div>

                <div class="selection-group">
                    <select id="stayType" required>
                        <option value="">Select Stay Type</option>
                        <option value="day">Day Tour (8:00AM - 5:00PM)</option>
                        <option value="night">Night Tour (5:00PM - 7:00AM)</option>
                        <option value="whole">Whole Day Stay (3:00PM - 12:00NN)</option>
                    </select>
                    
                    <div id="totalAmountContainer" class="total-amount">
                        Total: <span id="totalAmount">P0.00</span>
                    </div>
                </div>

                <div class="payment-group">
                    <h3>Payment Details</h3>
                    <select id="paymentMethod" name="payment_method" required>
                        <option value="">Select Payment Method</option>
                        <option value="gcash">GCash</option>
                        <option value="paymaya">PayMaya</option>
                    </select>
                    <input type="text" id="accountNumber" name="account_number" placeholder="Account/Number">
                </div>

                <button type="submit" class="accent-btn">Confirm Payment</button>
            </div>
        </form>
    </div>

    <!-- Rest of your modals and JavaScript -->
    <div id="receiptModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('receiptModal')">&times;</span>
            <h2 class="modal-header">Booking Receipt</h2>
            <div id="receiptDetails"></div>
        </div>
    </div>

    <div id="guestModal" class="modal">
        <div class="modal-content guest-modal-content">
            <span class="close" onclick="closeModal('guestModal')">&times;</span>
            <h2 class="modal-header">Guests</h2>
            
            <p id="guestPaxNote" style="font-size: 13px; color: #ffeb3b; margin-top: -10px; margin-bottom: 20px; text-align: center;">
                12 Maximum Pax, add P300 to add up to 15 Pax.
            </p>
            <div class="guest-counter">
                <label for="adults">Adults (Ages 13 or above)</label>
                <div class="counter-controls">
                    <button type="button" class="count-btn" data-type="adults" data-action="minus" disabled>—</button>
                    <span id="adultsCount" class="count-value">1</span>
                    <button type="button" class="count-btn" data-type="adults" data-action="plus">+</button>
                </div>
            </div>

            <div class="guest-counter">
                <label for="children">Children (Ages 0-12)</label>
                <div class="counter-controls">
                    <button type="button" class="count-btn" data-type="children" data-action="minus" disabled>—</button>
                    <span id="childrenCount" class="count-value">0</span>
                    <button type="button" class="count-btn" data-type="children" data-action="plus">+</button>
                </div>
            </div>

            <button type="button" onclick="closeModal('guestModal')" class="accent-btn done-btn">DONE</button>
        </div>
    </div>

    <script>
        // Pass unavailable dates to JavaScript
        const unavailableDates = <?php echo json_encode($unavailable_dates); ?>;
        
        // Your existing JavaScript code here, but update the date selection
        // to check against unavailableDates array
        
        function isDateUnavailable(dateString) {
            return unavailableDates.includes(dateString);
        }
        
        // Modify your date selection logic to disable unavailable dates
        // Add this to your calendar generation code
    </script>
    <script src="booknow.js"></script>
</body>
</html>