<?php 
// 1. Start the session and include DB
session_start();
include "db.php";

// 2. Security Check: Redirect if not logged in
if(!isset($_SESSION['user_email'])){
    header("Location: auth.php");
    exit();
}

// 3. Fetch search parameters 
$s_adults   = isset($_GET['adults']) ? (int)$_GET['adults'] : 2;
$s_children = isset($_GET['children']) ? (int)$_GET['children'] : 0;
$s_infants  = isset($_GET['infants']) ? (int)$_GET['infants'] : 0;
$s_room_id  = isset($_GET['room_id']) ? (int)$_GET['room_id'] : 0;
$s_checkin  = isset($_GET['checkin']) ? $_GET['checkin'] : (isset($_SESSION['search_checkin']) ? $_SESSION['search_checkin'] : '');
$s_checkout = isset($_GET['checkout']) ? $_GET['checkout'] : (isset($_SESSION['search_checkout']) ? $_SESSION['search_checkout'] : '');

$total_guests = $s_adults + $s_children; 

// ==========================================
// 4. CALCULATE EXACT AVAILABILITY PER ROOM
// ==========================================
$today = date('Y-m-d');
$bookings = $conn->query("SELECT room_id, checkin, checkout FROM bookings WHERE status != 'Cancelled' AND checkout > '$today'");

$room_bookings = [];
if($bookings && $bookings->num_rows > 0) {
    while($b = $bookings->fetch_assoc()) {
        $rid = $b['room_id'];
        if(!isset($room_bookings[$rid])) {
            $room_bookings[$rid] = [];
        }
        
        $start = new DateTime($b['checkin']);
        $end = new DateTime($b['checkout']);
        $interval = new DateInterval('P1D');
        $period = new DatePeriod($start, $interval, $end);
        
        foreach($period as $dt) {
            $room_bookings[$rid][] = $dt->format('Y-m-d');
        }
    }
}
$room_bookings_json = json_encode($room_bookings);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Your Stay | GREENSPUN</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">

    <style>
        :root { 
            --primary-green: #1a4a38; 
            --light-green: #2e8b57;
            --brand-orange: #e67e22; 
            --bg-cream: #faf9f6; 
            --input-bg: #f8fafc;
            --glass-bg: #ffffff; 
        }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--bg-cream); color: #2d3436; padding-top: 76px; }
        
        .booking-container { padding: 50px 0; }
        .booking-card { border: none; border-radius: 30px; overflow: hidden; box-shadow: 0 15px 40px rgba(0, 0, 0, 0.04); background: var(--glass-bg); }
        
        /* PREMIUM FORM STYLING */
        .form-label { font-weight: 700; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.5px; color: #64748b; margin-bottom: 8px; }
        .form-control, .form-select { background-color: var(--input-bg); border: 1px solid #e2e8f0; padding: 12px 16px; border-radius: 12px; font-weight: 500; transition: all 0.3s ease; color: #334155; }
        .form-control:focus, .form-select:focus { background-color: #fff; border-color: var(--primary-green); box-shadow: 0 0 0 4px rgba(26, 74, 56, 0.1); }
        .input-group-text { background-color: var(--input-bg); border: 1px solid #e2e8f0; border-radius: 12px; padding: 0 16px; }
        
        /* STEP HEADERS */
        .step-header { display: flex; align-items: center; border-bottom: 2px solid #f1f5f9; padding-bottom: 12px; margin-bottom: 20px; margin-top: 10px; }
        .step-badge { background: var(--primary-green); color: white; border-radius: 50%; width: 28px; height: 28px; display: flex; align-items: center; justify-content: center; font-size: 0.9rem; font-weight: 800; margin-right: 12px; }
        .step-title { font-weight: 800; color: #1e293b; margin: 0; font-size: 1.15rem; }

        /* COMPACT GUEST ROSTER */
        .guest-roster-row { display: flex; gap: 10px; align-items: center; padding: 10px 0; border-bottom: 1px solid #f1f5f9; }
        .guest-roster-row:last-child { border-bottom: none; }
        .guest-roster-label { width: 85px; font-size: 0.85rem; font-weight: 700; color: var(--primary-green); flex-shrink: 0; }
        
        /* SUMMARY RECEIPT CARD */
        .summary-card { background: #ffffff; border-radius: 16px; padding: 20px; border: 1px solid #e2e8f0; box-shadow: 0 4px 15px rgba(0,0,0,0.02); }
        .summary-row { display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 0.95rem; color: #475569; font-weight: 500; }
        .summary-divider { border-top: 1px dashed #cbd5e1; margin: 15px 0; }
        
        .btn-confirm { background: var(--primary-green); border: none; border-radius: 12px; padding: 16px; font-weight: 800; font-size: 1.1rem; color: white; transition: all 0.3s; text-transform: uppercase; letter-spacing: 1px; }
        .btn-confirm:hover { background: var(--brand-orange); transform: translateY(-2px); box-shadow: 0 10px 20px rgba(230, 126, 34, 0.2); }

        /* CAROUSEL */
        .carousel-item img { object-fit: cover; min-height: 100%; height: 100%; width: 100%; }
        .carousel-overlay { position: absolute; inset: 0; background: linear-gradient(to top, rgba(0,0,0,0.8) 0%, transparent 100%); pointer-events: none; z-index: 1; }
        .image-caption { position: absolute; bottom: 40px; left: 40px; right: 40px; z-index: 2; color: white; }
        .gallery-column { min-height: 100%; display: flex; flex-direction: column; position: relative; border-radius: 30px 0 0 30px; overflow: hidden; }

        /* ========================================= */
        /* CLEAN, MINIMALIST AIRBNB-STYLE CALENDAR   */
        /* ========================================= */
        .custom-date-input { background-color: #fff !important; cursor: pointer; font-weight: 700; border: 1px solid #e2e8f0 !important; }
        
        .flatpickr-calendar { 
            font-family: 'Plus Jakarta Sans', sans-serif !important;
            z-index: 9999 !important; 
            box-shadow: 0 20px 40px rgba(0,0,0,0.1) !important; 
            border-radius: 16px !important; 
            padding: 10px !important; 
            width: 340px !important; 
            border: 1px solid #e2e8f0 !important;
        }
        .flatpickr-month { height: 40px; margin-bottom: 10px; }
        .flatpickr-current-month { font-size: 1.1rem; font-weight: 800; color: #1e293b !important; }
        .flatpickr-weekday { color: #94a3b8 !important; font-weight: 700; font-size: 0.75rem; }
        
        .flatpickr-day { 
            height: 44px !important; 
            max-width: 44px !important; 
            display: flex; 
            flex-direction: column; 
            justify-content: center; 
            align-items: center; 
            font-weight: 600; 
            border-radius: 50% !important; /* Perfect circles */
            margin: 2px !important; 
            color: #334155 !important; 
            border: none !important;
        }
        
        /* Available Hover */
        .flatpickr-day:hover:not(.flatpickr-disabled) { background: #f0fdf4 !important; color: var(--primary-green) !important; }
        
        /* Selected State */
        .flatpickr-day.selected, .flatpickr-day.startRange, .flatpickr-day.endRange { 
            background: var(--primary-green) !important; 
            color: white !important; 
        }
        .flatpickr-day.inRange { background: rgba(26, 74, 56, 0.05) !important; border-radius: 0 !important; box-shadow: none !important; }
        
        /* Faded Past Dates */
        .flatpickr-day.flatpickr-disabled { 
            color: #cbd5e1 !important; 
            background: transparent !important;
            opacity: 0.4 !important; 
        }

        /* Tiny, Elegant Status Indicators */
        .avail-badge { 
            font-size: 0.5rem; 
            font-weight: 800; 
            margin-top: 2px; 
            letter-spacing: 0.5px; 
            line-height: 1;
        }
        .flatpickr-day.selected .avail-badge, .flatpickr-day.startRange .avail-badge, .flatpickr-day.endRange .avail-badge { color: rgba(255,255,255,0.8) !important; }
        .avail-badge.free { color: var(--light-green); }
        .avail-badge.few { color: var(--brand-orange); }
        
        /* Clean Red Strikethrough for Booked Dates */
        .flatpickr-day.booked-date { 
            color: #ef4444 !important; 
            text-decoration: line-through; 
            opacity: 0.6; 
            background: transparent !important;
        }
        .avail-badge.booked { display: none; } /* Hide the text, the strikethrough is enough */
        /* ========================================= */

        .smart-navbar { transition: transform 0.3s ease-in-out; background: rgba(255, 255, 255, 0.98); backdrop-filter: blur(10px); }
        .nav-link { font-weight: 600; color: #555 !important; }
        .nav-link:hover, .nav-link.active { color: var(--brand-orange) !important; }

        .layout-badge { background: rgba(255,255,255,0.2); backdrop-filter: blur(5px); border: 1px solid rgba(255,255,255,0.3); font-weight: 500; font-size: 0.75rem; padding: 6px 10px; border-radius: 8px; margin-right: 6px; margin-top: 8px; display: inline-block; }
    </style>
</head>
<body data-bs-spy="scroll" data-bs-target="#mainNavbar" tabindex="0">

<nav class="navbar navbar-expand-lg fixed-top smart-navbar shadow-sm" id="mainNavbar">
    <div class="container">
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="index.php" style="color: var(--primary-green);">
            <img src="images/logo.png" alt="Logo" height="40" onerror="this.src='https://via.placeholder.com/60?text=GS'"> Greenspun
        </a>
        <div class="ms-auto d-flex align-items-center gap-3">
            <a href="user_profile.php" class="text-decoration-none fw-bold text-dark"><i class="bi bi-person-circle me-1"></i> Dashboard</a>
            <a href="logout.php" class="text-danger fw-bold text-decoration-none"><i class="bi bi-box-arrow-right"></i></a>
        </div>
    </div>
</nav>

<div class="booking-container container">
    <div class="row justify-content-center w-100 m-0">
        <div class="col-xl-12">
            <div class="card booking-card">
                <div class="row g-0 align-items-stretch">
                    
                    <div class="col-lg-5 d-none d-lg-flex gallery-column p-0">
                        <div id="roomCarousel" class="carousel slide h-100 w-100" data-bs-ride="carousel" style="position: absolute; inset: 0;">
                            <div class="carousel-inner h-100" id="carouselInner">
                                <div class="carousel-item active h-100">
                                    <img src="images/logo.png" class="d-block w-100" alt="Room Image">
                                </div>
                            </div>
                            <div class="carousel-overlay"></div>
                            <button class="carousel-control-prev" type="button" data-bs-target="#roomCarousel" data-bs-slide="prev" style="z-index: 3;"><span class="carousel-control-prev-icon"></span></button>
                            <button class="carousel-control-next" type="button" data-bs-target="#roomCarousel" data-bs-slide="next" style="z-index: 3;"><span class="carousel-control-next-icon"></span></button>
                            <div class="image-caption">
                                <h2 id="displayRoomName" class="fw-bold mb-2 display-6">Select a Room</h2>
                                <p class="mb-3 opacity-75 fs-5"><i class="bi bi-geo-alt-fill text-warning"></i> Coorg, India</p>
                                <div id="roomDetailsContainer"></div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-7 p-4 p-md-5 bg-white">
                        
                        <form method="POST" action="save_booking.php" id="mainBookingForm" enctype="multipart/form-data">
                            <input type="hidden" id="pricePerNight">
                            <input type="hidden" name="total_price" id="totalInput">
                            <input type="hidden" name="coupon_code" id="couponInput">
                            <input type="hidden" name="discount_amount" id="discountInput" value="0">
                            <input type="hidden" name="payment_status" id="paymentStatus" value="Unpaid">
                            <input type="hidden" name="utr_number" id="utrInput">

                            <div class="row g-3">
                                
                                <div class="col-12 mt-1">
                                    <div class="step-header">
                                        <span class="step-badge">1</span>
                                        <h4 class="step-title">Contact Info</h4>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Booking Email</label>
                                    <input type="email" name="email" class="form-control bg-light border-0" value="<?= htmlspecialchars($_SESSION['user_email'] ?? '') ?>" readonly>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Contact Number <span class="text-danger">*</span></label>
                                    <input type="tel" name="phone" class="form-control" placeholder="e.g. +91 9876543210" required>
                                </div>

                                <div class="col-12 mt-4">
                                    <div class="step-header">
                                        <span class="step-badge">2</span>
                                        <h4 class="step-title">Room & Dates</h4>
                                    </div>
                                </div>

                                <div class="col-md-12 mb-2">
                                    <label class="form-label">Total Guests</label>
                                    <div class="dropdown position-relative" id="guestDropdownContainer">
                                        <input type="hidden" name="adults" id="hiddenAdults" value="<?= $s_adults ?>">
                                        <input type="hidden" name="children" id="hiddenChildren" value="<?= $s_children ?>">
                                        
                                        <button class="form-select text-start fs-6 py-3 fw-bold" type="button" id="guestDropdownBtn">
                                            <i class="bi bi-people-fill text-success me-2"></i> <span id="guestSummary">Loading...</span>
                                        </button>
                                        
                                        <div class="guest-dropdown-menu mt-2" id="guestDropdownMenu" style="display: none; position: absolute; top: 100%; left: 0; width: 100%; z-index: 1050; background: white;">
                                            <div class="d-flex justify-content-between align-items-center mb-4">
                                                <div><h6 class="mb-0 fw-bold text-dark">Adults</h6><small class="text-muted">13+ yrs</small></div>
                                                <div class="input-group input-group-sm w-auto align-items-center bg-light rounded-pill p-1">
                                                    <button class="btn btn-outline-secondary border-0 rounded-circle" type="button" onclick="updateGuest('adults', -1)"><i class="bi bi-dash"></i></button>
                                                    <input type="text" class="form-control text-center fw-bold bg-transparent border-0" id="adultCount" value="<?= $s_adults ?>" readonly style="width: 40px; padding:0;">
                                                    <button class="btn btn-outline-secondary border-0 rounded-circle" type="button" onclick="updateGuest('adults', 1)"><i class="bi bi-plus"></i></button>
                                                </div>
                                            </div>
                                            <div class="d-flex justify-content-between align-items-center mb-3">
                                                <div><h6 class="mb-0 fw-bold text-dark">Children</h6><small class="text-muted">5-12 yrs</small></div>
                                                <div class="input-group input-group-sm w-auto align-items-center bg-light rounded-pill p-1">
                                                    <button class="btn btn-outline-secondary border-0 rounded-circle" type="button" onclick="updateGuest('children', -1)"><i class="bi bi-dash"></i></button>
                                                    <input type="text" class="form-control text-center fw-bold bg-transparent border-0" id="childCount" value="<?= $s_children ?>" readonly style="width: 40px; padding:0;">
                                                    <button class="btn btn-outline-secondary border-0 rounded-circle" type="button" onclick="updateGuest('children', 1)"><i class="bi bi-plus"></i></button>
                                                </div>
                                            </div>
                                            <div class="mt-4 pt-3 border-top">
                                                <button type="button" class="btn btn-dark w-100 rounded-pill fw-bold" onclick="reloadRooms()">Update Rooms</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-12 mb-2">
                                    <label class="form-label text-success">Recommended Room</label>
                                    <select id="roomSelect" name="room_id" class="form-select fw-bold py-3 text-success" style="background-color: #f0fdf4; border-color: #bbf7d0;" onchange="updateRoom()" required>
                                        <option value="" disabled <?= ($s_room_id == 0) ? 'selected' : '' ?>>Select a room...</option>
                                        <?php
                                        $best_fit_query = $conn->query("SELECT MIN(max_adults) as optimal_cap FROM rooms WHERE status = 'Available' AND max_adults >= $s_adults");
                                        $optimal_capacity = $best_fit_query->fetch_assoc()['optimal_cap'];
                                        if ($optimal_capacity) {
                                            $query = "SELECT * FROM rooms WHERE status = 'Available' AND max_adults = $optimal_capacity";
                                            $rooms = $conn->query($query);
                                            while($r = $rooms->fetch_assoc()){
                                                $img_path = (strpos($r['image'], 'http') !== false) ? $r['image'] : "uploads/" . $r['image'];
                                                $selected = ($r['id'] == $s_room_id) ? 'selected' : '';
                                                echo "<option value='".$r['id']."' $selected data-price='".$r['price']."' data-image='".$img_path."' data-name='".$r['room_name']."' data-washrooms='".($r['washrooms'] ?? 1)."' data-dressing='".($r['dressing_rooms'] ?? 0)."' data-sitouts='".($r['sitouts'] ?? 0)."'>★ ".$r['room_name']." (Fits ".$r['max_adults']." Adults) - ₹".$r['price']."/Adult</option>";
                                            }
                                        }
                                        ?>
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Check-in Date <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-calendar-check text-success"></i></span>
                                        <input type="text" id="checkin" name="checkin" class="form-control border-start-0 custom-date-input ps-0" value="<?= $s_checkin ?>" placeholder="Select Date" required readonly>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Check-out Date <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-calendar-x text-danger"></i></span>
                                        <input type="text" id="checkout" name="checkout" class="form-control border-start-0 custom-date-input ps-0" value="<?= $s_checkout ?>" placeholder="Select Date" required readonly>
                                    </div>
                                </div>

                                <div class="col-12 mt-4">
                                    <div class="step-header">
                                        <span class="step-badge">3</span>
                                        <h4 class="step-title">Guest Details</h4>
                                    </div>
                                    <div class="card bg-white border border-light-subtle rounded-4 p-3 shadow-sm" id="dynamicGuestFields"></div>
                                </div>

                                <div class="col-12 mt-4">
                                    <div class="step-header">
                                        <span class="step-badge">4</span>
                                        <h4 class="step-title">Verification & Payment</h4>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <label class="form-label">Lead Govt ID Number <span class="text-danger">*</span></label>
                                    <input type="text" name="govt_id_number" class="form-control" placeholder="Aadhaar/Passport No." required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Upload Lead Govt ID <span class="text-danger">*</span></label>
                                    <input type="file" name="govt_id_file" class="form-control bg-white" accept="image/*,.pdf" required>
                                </div>

                                <div class="col-12 mt-3">
                                    <label class="form-label">Promo Code</label>
                                    <div class="input-group mb-2">
                                        <input type="text" id="coupon" class="form-control border-end-0" placeholder="e.g. SAVE10">
                                        <button type="button" onclick="applyCoupon()" class="btn btn-dark px-4 fw-bold">Apply</button>
                                    </div>
                                </div>

                                <div class="col-12 mt-3">
                                    <div class="summary-card">
                                        <div class="summary-row"><span>Duration</span><span class="fw-bold text-dark"><span id="nights">0</span> Nights</span></div>
                                        <div id="priceBreakdown" style="display:none;"></div>
                                        <div class="summary-divider"></div>
                                        <div class="summary-total d-flex justify-content-between align-items-center mt-2">
                                            <h5 class="fw-bold mb-0 text-success">Total Amount</h5>
                                            <h3 class="fw-bold text-success mb-0" id="grandTotalDisplay">₹0</h3>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-12 mt-4">
                                    <button type="button" id="payBtn" class="btn btn-confirm w-100">Pay via UPI & Confirm Booking <i class="bi bi-check2-circle ms-1"></i></button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<footer class="text-white pt-4 pb-3 mt-5" style="background-color: var(--primary-green);">
    <div class="container text-center">
        <p class="small text-white-50 mb-0">© 2026 Greenspun Nature Stay. All rights reserved.</p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

<script>
    let adults = <?php echo $s_adults; ?>;
    let children = <?php echo $s_children; ?>;
    let discountPercent = 0;
    const loggedInUserName = "<?= htmlspecialchars($_SESSION['user_name'] ?? '') ?>";

    const guestBtn = document.getElementById('guestDropdownBtn');
    const guestMenu = document.getElementById('guestDropdownMenu');
    if(guestBtn) { guestBtn.onclick = (e) => { e.preventDefault(); guestMenu.style.display = guestMenu.style.display === 'none' ? 'block' : 'none'; }; }

    function updateGuest(type, change) {
        if (type === 'adults') adults = Math.max(1, adults + change);
        else if (type === 'children') children = Math.max(0, children + change);
        document.getElementById('adultCount').value = adults;
        document.getElementById('childCount').value = children;
        document.getElementById('guestSummary').innerText = `${adults} Adults, ${children} Children`;
    }

    function reloadRooms() { window.location.href = `booking.php?adults=${adults}&children=${children}`; }

    function renderGuestForms() {
        const container = document.getElementById('dynamicGuestFields');
        let html = '';
        for(let i=1; i<=adults; i++) {
            let leadName = (i === 1) ? `value="${loggedInUserName}"` : "";
            html += `<div class="guest-roster-row"><div class="guest-roster-label">${(i==1)?'Lead Guest':'Adult '+i}</div><div class="flex-grow-1"><input type="text" name="guest_adult_name[]" class="form-control form-control-sm border-0 bg-light" placeholder="Full Name" ${leadName} required></div><div style="width:70px"><input type="number" name="guest_adult_age[]" class="form-control form-control-sm border-0 bg-light" placeholder="Age" min="13" required></div></div>`;
        }
        for(let i=1; i<=children; i++) {
            html += `<div class="guest-roster-row"><div class="guest-roster-label text-warning-emphasis">Child ${i}</div><div class="flex-grow-1"><input type="text" name="guest_child_name[]" class="form-control form-control-sm border-0 bg-light" placeholder="Full Name" required></div><div style="width:70px"><input type="number" name="guest_child_age[]" class="form-control form-control-sm border-0 bg-light" placeholder="Age" min="1" max="12" required></div></div>`;
        }
        container.innerHTML = html;
    }

    const roomBookings = <?php echo $room_bookings_json; ?>;
    let currentDisabledDates = [];

    function renderDayInfo(dObj, dStr, fp, dayElem) {
        const isoDate = `${dayElem.dateObj.getFullYear()}-${String(dayElem.dateObj.getMonth()+1).padStart(2,'0')}-${String(dayElem.dateObj.getDate()).padStart(2,'0')}`;
        if (currentDisabledDates.includes(isoDate)) { dayElem.classList.add("booked-date"); }
        else if (!dayElem.classList.contains('flatpickr-disabled')) {
            let b = document.createElement("span"); b.className="avail-badge free"; b.innerText="free"; dayElem.appendChild(b);
        }
    }

    const checkoutPicker = flatpickr("#checkout", { minDate: new Date().fp_incr(1), dateFormat: "Y-m-d", altInput: true, altFormat: "D, M j, Y", onDayCreate: renderDayInfo, onChange: () => calculateTotal() });
    const checkinPicker = flatpickr("#checkin", { minDate: "today", dateFormat: "Y-m-d", altInput: true, altFormat: "D, M j, Y", onDayCreate: renderDayInfo, onChange: function(selectedDates) { if(selectedDates.length > 0) { checkoutPicker.set("minDate", new Date(selectedDates[0]).fp_incr(1)); setTimeout(() => checkoutPicker.open(), 150); } calculateTotal(); } });

    function updateRoom() {
        const opt = document.getElementById('roomSelect').options[document.getElementById('roomSelect').selectedIndex];
        if(!opt.value) return;
        document.getElementById('displayRoomName').innerText = opt.dataset.name;
        document.getElementById('pricePerNight').value = opt.dataset.price;
        currentDisabledDates = roomBookings[opt.value] || [];
        checkinPicker.set('disable', currentDisabledDates); checkoutPicker.set('disable', currentDisabledDates);
        checkinPicker.redraw(); checkoutPicker.redraw();
        calculateTotal();
    }

    function applyCoupon() {
        let code = document.getElementById("coupon").value.trim();
        if(!code) return;
        fetch("check_coupon.php?code=" + code).then(res => res.json()).then(data => {
            if (data.status == "success") { discountPercent = data.discount; document.getElementById("couponInput").value = code; Swal.fire('Success', data.discount + '% Applied', 'success'); }
            else { discountPercent = 0; Swal.fire('Error', 'Invalid Coupon', 'error'); }
            calculateTotal();
        });
    }

    function calculateTotal() {
        const ci = document.getElementById('checkin').value, co = document.getElementById('checkout').value, price = parseInt(document.getElementById('pricePerNight').value) || 0;
        if(ci && co) {
            const nights = Math.ceil((new Date(co) - new Date(ci)) / 86400000);
            if(nights <= 0) return;
            document.getElementById("nights").innerText = nights;
            const adultTotal = nights * price * adults;
            const childTotal = nights * (price / 2) * children;
            let rawTotal = adultTotal + childTotal;
            let discAmt = (rawTotal * discountPercent / 100);
            let finalTotal = rawTotal - discAmt;
            document.getElementById("discountInput").value = discAmt;
            document.getElementById('totalInput').value = finalTotal;
            document.getElementById('grandTotalDisplay').innerText = "₹" + finalTotal.toLocaleString();
            let bHtml = `<div class="summary-row"><span>Adults Stay</span><span class="text-dark fw-bold">₹${adultTotal.toLocaleString()}</span></div>`;
            if(children > 0) bHtml += `<div class="summary-row"><span>Children Stay (50%)</span><span class="text-dark fw-bold">₹${childTotal.toLocaleString()}</span></div>`;
            if(discAmt > 0) bHtml += `<div class="summary-row text-danger"><span>Discount Applied</span><span class="fw-bold">- ₹${discAmt.toLocaleString()}</span></div>`;
            document.getElementById("priceBreakdown").innerHTML = bHtml;
            document.getElementById("priceBreakdown").style.display = "block";
        }
    }

    document.getElementById('payBtn').onclick = function() {
        const form = document.getElementById('mainBookingForm');
        if (!form.checkValidity()) { form.reportValidity(); return; }
        const total = document.getElementById('totalInput').value;
        const upiId = "salamrpsssd@ybl"; // REPLACE WITH YOUR UPI ID
        const upiLink = `upi://pay?pa=${upiId}&pn=Greenspun&am=${total}&cu=INR`;

        Swal.fire({
            title: 'Direct UPI Payment',
            html: `<p>Payable: <b class="text-success">₹${total}</b></p><img src="https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=${encodeURIComponent(upiLink)}" class="mb-3 border p-2"><div class="d-grid mb-3"><a href="${upiLink}" class="btn btn-primary btn-sm d-md-none">Open UPI App</a></div><input type="text" id="utr_val" class="form-control text-center" placeholder="12-digit UPI UTR Number" maxlength="12">`,
            showCancelButton: true,
            confirmButtonText: 'Verify & Confirm',
            preConfirm: () => {
                const utr = document.getElementById('utr_val').value;
                if(!/^\d{12}$/.test(utr)) return Swal.showValidationMessage("Enter valid 12-digit UTR");
                return utr;
            }
        }).then((res) => {
            if(res.isConfirmed) {
                document.getElementById('utrInput').value = res.value;
                document.getElementById('paymentStatus').value = "Paid (Pending Verification)";
                form.submit();
            }
        });
    };

    document.addEventListener("DOMContentLoaded", () => { renderGuestForms(); updateRoom(); });
</script>
</body>
</html>