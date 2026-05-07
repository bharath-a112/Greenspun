<?php 
if (session_status() === PHP_SESSION_NONE) {
    session_start(); 
}
include "db.php"; 

// ==========================================
// 1. FETCH SEARCH PARAMETERS
// ==========================================
$checkin  = isset($_GET['checkin']) ? $_GET['checkin'] : '';
$checkout = isset($_GET['checkout']) ? $_GET['checkout'] : '';
$adults   = isset($_GET['adults']) ? (int)$_GET['adults'] : 2;
$children = isset($_GET['children']) ? (int)$_GET['children'] : 0;
$infants  = isset($_GET['infants']) ? (int)$_GET['infants'] : 0;

// Save to session so if they go to booking.php directly, it remembers
if(!empty($checkin)) $_SESSION['search_checkin'] = $checkin;
if(!empty($checkout)) $_SESSION['search_checkout'] = $checkout;
$_SESSION['search_adults'] = $adults;
$_SESSION['search_children'] = $children;
$_SESSION['search_infants'] = $infants;

// ==========================================
// 2. CALCULATE FLATPICKR CALENDAR AVAILABILITY
// ==========================================
$rooms_query = $conn->query("SELECT COUNT(*) as total FROM rooms WHERE status != 'Maintenance'");
$total_rooms = $rooms_query->fetch_assoc()['total'] ?? 0;

$today = date('Y-m-d');
$six_months = date('Y-m-d', strtotime('+6 months'));
$bookings = $conn->query("SELECT checkin, checkout FROM bookings WHERE status != 'Cancelled' AND checkout > '$today'");

$booked_dates = [];
if($bookings) {
    while($b = $bookings->fetch_assoc()) {
        $start = new DateTime($b['checkin']);
        $end = new DateTime($b['checkout']);
        $interval = new DateInterval('P1D');
        $period = new DatePeriod($start, $interval, $end);
        foreach($period as $dt) {
            $d = $dt->format('Y-m-d');
            if(!isset($booked_dates[$d])) $booked_dates[$d] = 0;
            $booked_dates[$d]++;
        }
    }
}

$availability_data = [];
$disabled_dates = [];
$start_date = new DateTime($today);
$end_date = new DateTime($six_months);
$interval = new DateInterval('P1D');
$period = new DatePeriod($start_date, $interval, $end_date);

foreach($period as $dt) {
    $d = $dt->format('Y-m-d');
    $booked_count = $booked_dates[$d] ?? 0;
    $rooms_left = max(0, $total_rooms - $booked_count);
    $availability_data[$d] = $rooms_left;
    if($rooms_left <= 0) $disabled_dates[] = $d; 
}
$avail_json = json_encode($availability_data);
$disabled_json = json_encode($disabled_dates);

// ==========================================
// 3. STRICT BEST-FIT ROOM ALGORITHM (ADULTS ONLY)
// ==========================================
// A. Find rooms already booked for these dates
$booked_rooms = [];
$booked_condition = "";
if (!empty($checkin) && !empty($checkout)) {
    $b_query = "SELECT room_id FROM bookings WHERE status != 'Cancelled' AND (checkin < '$checkout' AND checkout > '$checkin')";
    $b_res = $conn->query($b_query);
    if($b_res) {
        while($br = $b_res->fetch_assoc()) {
            $booked_rooms[] = $br['room_id'];
        }
    }
    if (count($booked_rooms) > 0) {
        $booked_str = implode(',', $booked_rooms);
        $booked_condition = " AND id NOT IN ($booked_str) ";
    }
}

// B. Find the Optimal Capacity based ONLY on Adults
if ($adults > 0) {
    // Find the smallest room size that fits the number of adults
    $opt_q = $conn->query("SELECT MIN(max_adults) as optimal_cap FROM rooms WHERE status = 'Available' $booked_condition AND max_adults >= $adults");
    $optimal_cap = $opt_q->fetch_assoc()['optimal_cap'];

    if ($optimal_cap) {
        // ONLY fetch rooms that match this exact optimal adult capacity (ignoring children)
        $final_query = "SELECT * FROM rooms WHERE status = 'Available' $booked_condition AND max_adults = $optimal_cap";
        $available_rooms = $conn->query($final_query);
    } else {
        $available_rooms = false; // No rooms fit or available
    }
} else {
    // If they just clicked "Rooms" without searching, show all available
    $final_query = "SELECT * FROM rooms WHERE status = 'Available' $booked_condition ORDER BY price ASC";
    $available_rooms = $conn->query($final_query);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Available Rooms | Greenspun Nature Stay</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;800&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="stylesheet" type="text/css" href="https://npmcdn.com/flatpickr/dist/themes/material_green.css">

    <style>
        :root { --brand-green: #1a4a38; --brand-light-green: #2e8b57; --brand-orange: #e67e22; --bg-cream: #faf9f6; }
        body { background-color: var(--bg-cream); font-family: 'Plus Jakarta Sans', sans-serif; color: #333; padding-top: 76px; }

        .fluid-title { font-size: clamp(2rem, 4vw, 3rem); font-weight: 800; line-height: 1.2; }
        .btn-brand-orange { background-color: var(--brand-orange); color: white; font-weight: 700; border: none; transition: 0.3s; text-transform: uppercase; letter-spacing: 1px; font-size: clamp(0.8rem, 2vw, 0.9rem); }
        .btn-brand-orange:hover { background-color: #d35400; color: white; transform: translateY(-2px); box-shadow: 0 5px 15px rgba(230, 126, 34, 0.4); }

        .smart-navbar { transition: transform 0.3s ease-in-out; background: rgba(255, 255, 255, 0.98); backdrop-filter: blur(10px); }
        .navbar-hidden { transform: translateY(-100%); }
        .nav-link { font-weight: 600; color: #555 !important; padding: 10px 15px; transition: 0.3s;}
        .nav-link:hover, .nav-link.active { color: var(--brand-orange) !important; }
        @media (min-width: 992px) { .nav-link.active { border-bottom: 2px solid var(--brand-orange); } }

        /* Search Bar */
        .search-bar-wrapper { background: white; border: 2px solid var(--brand-green); width: 100%; border-radius: 16px; padding: 15px; box-shadow: 0 15px 35px rgba(26, 74, 56, 0.08); }
        .custom-date-input { background-color: #fff !important; cursor: pointer; font-weight: 700; font-size: 0.95rem; }
        
        .flatpickr-calendar { z-index: 9999 !important; border-radius: 12px !important; }
        .flatpickr-day { height: 50px !important; display: flex; flex-direction: column; justify-content: center; align-items: center; font-weight: 600; }
        .flatpickr-day.disabled { background: #fff0f0 !important; color: #dc3545 !important; opacity: 0.8; }
        .avail-badge { font-size: 0.6rem; font-weight: 800; line-height: 1; margin-top: 3px; background: rgba(255,255,255,0.8); padding: 2px 4px; border-radius: 4px; }
        .avail-badge.full { color: #dc3545; }
        .avail-badge.few { color: #e67e22; }
        .avail-badge.plenty { color: #2e8b57; }

        /* Room Cards */
        .leaf-card { background: white; border-radius: 24px; padding: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); transition: all 0.3s ease; border: 1px solid rgba(46, 139, 87, 0.1); }
        .leaf-card:hover { transform: translateY(-5px); box-shadow: 0 15px 35px rgba(230, 126, 34, 0.1); border-color: var(--brand-orange); }
        .card-img-custom { height: 220px; width: 100%; object-fit: cover; border-radius: 15px; transition: 0.5s; }
        .img-wrapper { overflow: hidden; border-radius: 15px; margin-bottom: 15px; position: relative; }
        .leaf-card:hover .card-img-custom { transform: scale(1.05); }
        .layout-badge { background: #f8f9fa; border: 1px solid #dee2e6; font-weight: 600; font-size: 0.75rem; padding: 6px 10px; border-radius: 8px; color: #555; }

        @media (max-width: 991px) {
            .navbar-collapse { background: white; padding: 15px 20px; border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); position: absolute; top: 100%; left: 0; right: 0; margin: 10px; z-index: 1000; }
            .nav-link.active { border-bottom: none; border-left: 4px solid var(--brand-orange); padding-left: 12px; background: rgba(230, 126, 34, 0.05); }
        }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg fixed-top smart-navbar shadow-sm" id="mainNavbar">
        <div class="container position-relative">
            <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="index.php" style="color: var(--brand-green);">
                <img src="images/logo.png" alt="Logo" height="40" onerror="this.src='https://via.placeholder.com/60?text=GS'"> Greenspun
            </a>
            
            <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1">
                    <li class="nav-item"><a class="nav-link" href="index.php#home">Home</a></li>
                    <li class="nav-item"><a class="nav-link active" href="rooms.php">Rooms</a></li>
                    <li class="nav-item"><a class="nav-link" href="index.php#experiences">Experiences</a></li>
                    <li class="nav-item"><a class="nav-link" href="#contact">Contact</a></li>

                    <?php if(isset($_SESSION['user_email'])): ?>
                        <li class="nav-item d-none d-lg-block ms-3">
                            <a href="user_profile.php" class="btn btn-outline-success rounded-pill fw-bold px-4">Dashboard</a>
                        </li>
                        <li class="nav-item d-lg-none mt-2"><a class="nav-link text-brand-green fw-bold border-0" href="user_profile.php"><i class="bi bi-person-circle me-2"></i> My Dashboard</a></li>
                        <li class="nav-item d-lg-none"><a class="nav-link text-danger border-0" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i> Logout</a></li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link" href="auth.php">Login</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4 mb-5">
        <div class="text-center mb-4">
            <h1 class="fluid-title text-dark mb-2">Find Your Sanctuary</h1>
            <p class="text-muted">Modify your dates or guests to see the best-fit accommodations.</p>
        </div>

        <div class="search-bar-wrapper">
            <form action="rooms.php" method="GET" class="row g-3 align-items-center">
                <div class="col-12 col-md-6 col-lg-3">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-0"><i class="bi bi-calendar-event" style="color: var(--brand-green);"></i></span>
                        <input type="text" id="checkin" name="checkin" class="form-control border-0 custom-date-input" value="<?= $checkin ?>" placeholder="Check-In" required readonly>
                    </div>
                </div>
                <div class="col-12 col-md-6 col-lg-3">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-0"><i class="bi bi-calendar-event" style="color: var(--brand-green);"></i></span>
                        <input type="text" id="checkout" name="checkout" class="form-control border-0 custom-date-input" value="<?= $checkout ?>" placeholder="Check-Out" required readonly>
                    </div>
                </div>
                <div class="col-12 col-lg-4">
                    <div class="input-group dropdown w-100">
                        <span class="input-group-text bg-white border-0"><i class="bi bi-people" style="color: var(--brand-green);"></i></span>
                        <input type="hidden" name="adults" id="hiddenAdults" value="<?= $adults ?>">
                        <input type="hidden" name="children" id="hiddenChildren" value="<?= $children ?>">

                        <button class="btn btn-white border-0 text-start text-dark fw-bold w-100 bg-white text-truncate" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside">
                            <span id="guestSummary"><?= $adults ?> Adult(s), <?= $children ?> Child(ren)</span>
                        </button>
                        
                        <div class="dropdown-menu p-3 shadow-lg border-0" style="min-width: 280px; border-radius: 15px;">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div><h6 class="mb-0 fw-bold">Adults</h6><small class="text-muted">13+ yrs</small></div>
                                <div class="input-group input-group-sm w-auto">
                                    <button class="btn btn-outline-success" type="button" onclick="updateGuest('adults', -1)">-</button>
                                    <input type="text" class="form-control text-center fw-bold" id="adultCount" value="<?= $adults ?>" readonly style="width: 40px;">
                                    <button class="btn btn-outline-success" type="button" onclick="updateGuest('adults', 1)">+</button>
                                </div>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <div><h6 class="mb-0 fw-bold">Children</h6><small class="text-muted">5-12 yrs</small></div>
                                <div class="input-group input-group-sm w-auto">
                                    <button class="btn btn-outline-success" type="button" onclick="updateGuest('children', -1)">-</button>
                                    <input type="text" class="form-control text-center fw-bold" id="childCount" value="<?= $children ?>" readonly style="width: 40px;">
                                    <button class="btn btn-outline-success" type="button" onclick="updateGuest('children', 1)">+</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-lg-2 mt-3 mt-lg-0">
                    <button type="submit" class="btn btn-brand-orange w-100 py-2 rounded-3 shadow-sm">Update</button>
                </div>
            </form>
        </div>
    </div>

    <div class="container mb-5 pb-5">
        <?php if(isset($_GET['adults']) && $adults > 0): ?>
            <h4 class="fw-bold mb-4 text-dark"><i class="bi bi-stars text-warning me-2"></i> Best Fit for <?= $adults ?> Adult(s)</h4>
        <?php else: ?>
            <h4 class="fw-bold mb-4 text-dark">All Available Rooms</h4>
        <?php endif; ?>

        <div class="row g-4">
            <?php 
            if($available_rooms && $available_rooms->num_rows > 0): 
                while($r = $available_rooms->fetch_assoc()):
                    $img_path = (strpos($r['image'], 'http') !== false) ? $r['image'] : "uploads/" . $r['image'];
                    $capacity = $r['max_adults'] + $r['max_children'];
            ?>
            <div class="col-12 col-md-6 col-lg-4">
                <div class="leaf-card d-flex flex-column h-100">
                    <div class="img-wrapper mb-3">
                        <img src="<?= $img_path ?>" class="card-img-custom" onerror="this.src='images/logo.png'">
                    </div>
                    
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <h4 class="fw-bold m-0 text-dark"><?= htmlspecialchars($r['room_name']) ?></h4>
                        <div class="text-end">
                            <span class="fs-5 fw-bold text-success">₹<?= number_format($r['price']) ?></span>
                            <small class="d-block text-muted" style="font-size: 0.7rem;">Per Adult / Night</small>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <span class="badge" style="background-color: var(--brand-green);">Capacity: <?= $capacity ?> Guests</span>
                        <span class="badge bg-light text-dark border"><i class="bi bi-person-fill"></i> <?= $r['max_adults'] ?>A, <?= $r['max_children'] ?>C</span>
                    </div>
                    
                    <div class="mb-3 small text-muted flex-grow-1">
                        <?= htmlspecialchars($r['description'] ?? 'Experience ultimate comfort and tranquility in this beautifully appointed room.') ?>
                    </div>
                    
                    <div class="d-flex flex-wrap gap-2 mb-4">
                        <?php if($r['washrooms'] > 0): ?><span class="layout-badge"><i class="bi bi-droplet-fill text-info"></i> <?= $r['washrooms'] ?> Bath</span><?php endif; ?>
                        <?php if($r['dressing_rooms'] > 0): ?><span class="layout-badge"><i class="bi bi-person-lines-fill text-warning"></i> <?= $r['dressing_rooms'] ?> Dressing Rm</span><?php endif; ?>
                        <?php if($r['sitouts'] > 0): ?><span class="layout-badge"><i class="bi bi-tree-fill text-success"></i> <?= $r['sitouts'] ?> Sit-out</span><?php endif; ?>
                    </div>
                    
                    <a href="booking.php?checkin=<?= $checkin ?>&checkout=<?= $checkout ?>&adults=<?= $adults ?>&children=<?= $children ?>&room_id=<?= $r['id'] ?>" class="btn btn-brand-orange w-100 mt-auto rounded-pill py-3 shadow-sm text-center text-decoration-none">Select This Room</a>
                </div>
            </div>
            <?php 
                endwhile; 
            else: 
            ?>
            <div class="col-12">
                <div class="alert alert-warning border-0 rounded-4 p-5 text-center shadow-sm">
                    <i class="bi bi-emoji-frown display-1 text-warning mb-3 d-block"></i>
                    <h3 class="fw-bold text-dark">No Rooms Available</h3>
                    <p class="text-muted fs-5 mb-0">We don't have any rooms available that perfectly fit your group size on these dates.<br>Please try selecting different dates or adjusting the number of adults.</p>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <footer id="contact" class="text-white pt-5 pb-3" style="background-color: var(--brand-green); border-radius: 60px 60px 0 0;">
        <div class="container mt-3">
            <div class="row g-4">
                <div class="col-lg-4">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <img src="images/logo.png" style="height: 40px; filter: brightness(0) invert(1);" onerror="this.style.display='none'">
                        <span class="fw-bold fs-4 text-white">Greenspun</span>
                    </div>
                    <p class="text-white-50 small pe-lg-4 fluid-text">Experience the tranquility of Coorg's lush coffee plantations. We provide a sustainable, authentic nature stay that rejuvenates the soul.</p>
                </div>
                <div class="col-lg-4 col-6">
                    <h6 class="fw-bold mb-4" style="color: var(--brand-orange);">Contact Us</h6>
                    <ul class="list-unstyled small fluid-text">
                        <li class="mb-3 d-flex align-items-start gap-2 text-white-50"><i class="bi bi-geo-alt-fill mt-1" style="color: var(--brand-orange);"></i><span>Kalkandur, Somwarpet,<br>Coorg, Karnataka - 571236</span></li>
                        <li class="mb-3 d-flex align-items-center gap-2 text-white-50"><i class="bi bi-telephone-fill" style="color: var(--brand-orange);"></i><span>+91 98765 43210</span></li>
                    </ul>
                </div>
            </div>
            <hr class="my-4 opacity-25">
            <div class="text-center"><p class="small text-white-50 mb-0">© 2026 Greenspun Nature Stay. All rights reserved.</p></div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    
    <script>
        // --- SMART NAVBAR LOGIC ---
        const navbar = document.getElementById('mainNavbar');
        let lastScrollY = window.scrollY;

        window.addEventListener('scroll', () => {
            let currentScrollY = window.scrollY;
            if (currentScrollY <= 0) {
                navbar.style.transform = 'translateY(0)';
                lastScrollY = currentScrollY;
                return;
            }
            if (currentScrollY > 100) {
                if (currentScrollY > lastScrollY) {
                    navbar.style.transform = 'translateY(-100%)'; 
                } else {
                    navbar.style.transform = 'translateY(0)'; 
                }
            }
            lastScrollY = currentScrollY;
        });

        // --- GUEST DROPDOWN LOGIC ---
        let adults = <?= $adults ?>; let children = <?= $children ?>; 

        function updateGuest(type, change) {
            if (type === 'adults') {
                adults = Math.max(1, adults + change);
                document.getElementById('adultCount').value = adults;
                document.getElementById('hiddenAdults').value = adults;
            } else if (type === 'children') {
                children = Math.max(0, Math.min(4, children + change));
                document.getElementById('childCount').value = children;
                document.getElementById('hiddenChildren').value = children;
            }
            document.getElementById('guestSummary').innerText = `${adults} Adult(s), ${children} Child(ren)`;
        }

        // --- FLATPICKR CALENDAR LOGIC WITH AVAILABILITY ---
        const availData = <?php echo $avail_json; ?>;
        const disabledDates = <?php echo $disabled_json; ?>;

        function renderDayInfo(dObj, dStr, fp, dayElem) {
            const isoDate = `${dayElem.dateObj.getFullYear()}-${String(dayElem.dateObj.getMonth()+1).padStart(2,'0')}-${String(dayElem.dateObj.getDate()).padStart(2,'0')}`;
            if (availData[isoDate] !== undefined) {
                let left = availData[isoDate];
                let badge = document.createElement("span");
                badge.className = "avail-badge " + (left <= 0 ? "full" : (left <= 3 ? "few" : "plenty"));
                badge.innerText = left <= 0 ? "Sold Out" : `${left} free`;
                dayElem.appendChild(badge);
            }
        }

        const checkoutPicker = flatpickr("#checkout", {
            minDate: new Date().fp_incr(1),
            dateFormat: "Y-m-d",
            altInput: true, altFormat: "F j, Y"
        });

        const checkinPicker = flatpickr("#checkin", {
            minDate: "today",
            disable: disabledDates,
            dateFormat: "Y-m-d",
            altInput: true, altFormat: "F j, Y",
            onDayCreate: renderDayInfo,
            onChange: function(selectedDates) {
                if(selectedDates.length > 0) {
                    let minOut = new Date(selectedDates[0]);
                    minOut.setDate(minOut.getDate() + 1);
                    checkoutPicker.set("minDate", minOut);
                    setTimeout(() => checkoutPicker.open(), 150); 
                }
            }
        });
    </script>
</body>
</html>