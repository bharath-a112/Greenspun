<?php 
if (session_status() === PHP_SESSION_NONE) {
    session_start(); 
}
include "db.php";

// ==========================================
// 1. FETCH GUEST PARAMETERS FOR SEARCH
// ==========================================
$s_adults   = isset($_GET['adults']) ? (int)$_GET['adults'] : 2;
$s_children = isset($_GET['children']) ? (int)$_GET['children'] : 0;

// ==========================================
// 2. CALCULATE EXACT AVAILABILITY PER ROOM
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
    <title>Greenspun Nature Stay | Coorg</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">

    <style>
        :root {
            --brand-green: #1a4a38; 
            --brand-light-green: #2e8b57;
            --brand-orange: #e67e22; 
            --bg-cream: #faf9f6;
        }

        html { scroll-behavior: smooth; }
        body { background-color: var(--bg-cream); font-family: 'Plus Jakarta Sans', sans-serif; color: #333; position: relative; overflow-x: hidden; padding-top: 76px; }
        .scroll-section { scroll-margin-top: 90px; }

        .fluid-title { font-size: clamp(2rem, 5vw, 3.5rem); font-weight: 800; line-height: 1.2; }
        .fluid-subtitle { font-size: clamp(1.2rem, 3vw, 1.8rem); font-weight: 400; }
        .fluid-text { font-size: clamp(0.9rem, 1.5vw, 1.1rem); line-height: 1.6; }
        .fluid-section-title { font-size: clamp(1.5rem, 4vw, 2rem); font-weight: 800; color: var(--brand-green); margin: 0; }

        .btn-brand-orange { background-color: var(--brand-orange); color: white; font-weight: 700; border: none; transition: 0.3s; text-transform: uppercase; letter-spacing: 1px; font-size: clamp(0.8rem, 2vw, 0.9rem); }
        .btn-brand-orange:hover { background-color: #d35400; color: white; transform: translateY(-2px); box-shadow: 0 5px 15px rgba(230, 126, 34, 0.4); }
        .btn-brand-green { background-color: var(--brand-green); color: white; font-weight: 700; transition: 0.3s; }
        .btn-brand-green:hover { background-color: #113326; color: white; transform: translateY(-2px); }

        .smart-navbar { transition: transform 0.3s ease-in-out, background-color 0.3s ease; background: rgba(255, 255, 255, 0.98); backdrop-filter: blur(10px); }
        .navbar-hidden { transform: translateY(-100%); }
        .navbar-logo { height: clamp(35px, 5vw, 45px); object-fit: contain; }

        .nav-link { transition: 0.3s; font-weight: 600; color: #555 !important; padding: 10px 15px; }
        .nav-link:hover { color: var(--brand-orange) !important; }
        @media (min-width: 992px) { .nav-link.active { color: var(--brand-orange) !important; border-bottom: 2px solid var(--brand-orange); } }

        .nav-profile-img { width: 40px; height: 40px; object-fit: cover; border-radius: 50%; border: 2px solid var(--brand-green); }
        .profile-dropdown .dropdown-toggle::after { display: none; }

        .hero-box { border-radius: clamp(20px, 4vw, 40px) 10px clamp(20px, 4vw, 40px) 10px; overflow: hidden; display: flex; flex-wrap: wrap; margin-bottom: 20px; box-shadow: 0 15px 40px rgba(26, 74, 56, 0.15); }
        .hero-text-area { background: linear-gradient(135deg, var(--brand-green) 0%, #113326 100%); padding: clamp(2rem, 5vw, 4rem); display: flex; flex-direction: column; justify-content: center; }
        .hero-image-area .carousel-item { height: 100%; min-height: clamp(300px, 50vw, 500px); }
        .hero-image-area .carousel-item img { width: 100%; height: 100%; object-fit: cover; }

        .search-bar-wrapper { background: white; border: 2px solid var(--brand-orange); width: 95%; max-width: 1200px; margin: -30px auto 50px; border-radius: 16px; padding: clamp(10px, 2vw, 20px); position: relative; z-index: 10; }
        
        /* ========================================= */
        /* CLEAN, MINIMALIST AIRBNB-STYLE CALENDAR   */
        /* ========================================= */
        .custom-date-input { background-color: #f8fafc !important; cursor: pointer; font-weight: 700; border: 1px solid transparent !important; border-radius: 10px !important; }
        .custom-date-input:focus { border-color: var(--brand-green) !important; }
        .input-group-text { background-color: #f8fafc !important; border: 1px solid transparent !important; }
        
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
            border-radius: 50% !important; 
            margin: 2px !important; 
            color: #334155 !important; 
            border: none !important;
        }
        
        .flatpickr-day:hover:not(.flatpickr-disabled) { background: #f0fdf4 !important; color: var(--brand-light-green) !important; }
        .flatpickr-day.selected, .flatpickr-day.startRange, .flatpickr-day.endRange { background: var(--brand-light-green) !important; color: white !important; }
        .flatpickr-day.inRange { background: rgba(46, 139, 87, 0.05) !important; border-radius: 0 !important; box-shadow: none !important; }
        
        .flatpickr-day.flatpickr-disabled { color: #cbd5e1 !important; background: transparent !important; opacity: 0.4 !important; }

        .avail-badge { font-size: 0.5rem; font-weight: 800; margin-top: 2px; letter-spacing: 0.5px; line-height: 1; }
        .flatpickr-day.selected .avail-badge, .flatpickr-day.startRange .avail-badge, .flatpickr-day.endRange .avail-badge { color: rgba(255,255,255,0.8) !important; }
        .avail-badge.free { color: var(--brand-light-green); }
        
        .flatpickr-day.booked-date { color: #ef4444 !important; text-decoration: line-through; opacity: 0.6; background: transparent !important; }
        .avail-badge.booked { display: none; } 
        /* ========================================= */

        .leaf-card { background: white; border-radius: 24px; padding: clamp(10px, 2vw, 15px); box-shadow: 0 10px 30px rgba(0,0,0,0.05); transition: all 0.3s ease; border: 1px solid rgba(46, 139, 87, 0.1); height: 100%; display: flex; flex-direction: column; }
        .leaf-card:hover { transform: translateY(-5px); box-shadow: 0 15px 35px rgba(230, 126, 34, 0.1); border-color: var(--brand-orange); }
        .card-img-custom { height: clamp(180px, 25vw, 240px); width: 100%; object-fit: cover; border-radius: 30px 8px 30px 8px; transition: 0.5s; }
        .leaf-card:hover .card-img-custom { transform: scale(1.03); }
        .img-wrapper { overflow: hidden; border-radius: 30px 8px 30px 8px; margin-bottom: 15px; position: relative; }
        .card-overlay-text { position: absolute; bottom: 15px; left: 15px; color: white; font-weight: 800; font-size: clamp(1rem, 2vw, 1.2rem); text-shadow: 1px 1px 4px rgba(0,0,0,0.8); z-index: 2; }
        .category-icon-box { width: clamp(50px, 8vw, 70px); height: clamp(50px, 8vw, 70px); background-color: var(--brand-light-green); color: white; border-radius: 20px 5px 20px 5px; display: flex; align-items: center; justify-content: center; font-size: clamp(1.2rem, 3vw, 1.8rem); margin-bottom: 15px; }

        .distance-list .list-group-item { background: transparent; padding: 8px 0; border-color: rgba(46, 139, 87, 0.1); font-size: 0.95rem; }
        .distance-list .list-group-item:last-child { border-bottom: none; }
        .plantation-badge { font-weight: 600; padding: 6px 12px; border-radius: 8px; margin: 3px; display: inline-block; background-color: #f0fdf4; color: var(--brand-light-green); border: 1px solid var(--brand-light-green); }

        @media (max-width: 991px) {
            .hero-text-area { text-align: center; }
            .navbar-collapse { background: white; padding: 15px 20px; border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); position: absolute; top: 100%; left: 0; right: 0; margin: 10px; z-index: 1000; border: 1px solid #eee; }
            .navbar-nav { text-align: left; }
            .nav-item { border-bottom: 1px solid rgba(0,0,0,0.05); }
            .nav-item:last-child { border-bottom: none; padding-top: 10px; }
            .nav-link.active { border-bottom: none; border-left: 4px solid var(--brand-orange); padding-left: 12px; background: rgba(230, 126, 34, 0.05); }
        }
    </style>
</head>

<body data-bs-spy="scroll" data-bs-target="#navbarNav" data-bs-offset="100" tabindex="0"> 

    <nav class="navbar navbar-expand-lg fixed-top smart-navbar shadow-sm" id="mainNavbar">
        <div class="container position-relative">
            <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="#home" style="color: var(--brand-green);">
                <img src="images/logo.png" alt="Logo" class="navbar-logo" onerror="this.src='https://via.placeholder.com/60?text=GS'">
            </a>
            <a class="navbar-brand-text d-flex flex-column gap-1" href="#home" style="text-decoration: none;">
    <span class="brand-name-text">Greenspun Nature Stay</span>
    <span class="brand-location-text">SOMWARPET • COORG</span>
</a>

<style>
    /* Styling for the entire brand text container */
    .navbar-brand-text {
        font-family: inherit; /* Standard navbar font-family */
        padding: 0.5rem;
        cursor: pointer;
    }

    /* Styling for the main name: "Greenspun Nature Stay" */
    .brand-name-text {
        /* This mimics the elegant script font.
           I've suggested a common Google Font substitute below. */
        font-family: 'Petit Formal Script', cursive; /* or 'Pacifico', cursive */
        font-size: 1.6rem; /* Make it larger and prominent */
        color: #4A6E4A; /* The original deep forest green color */
        line-height: 1.1;
    }

    /* Styling for the subtitle: "SOMWARPET • COORG" */
    .brand-location-text {
        /* This mimics the smaller serif font.
           I've suggested a common Google Font substitute below. */
        font-family: 'Merriweather', serif; /* or simple 'Open Sans', sans-serif */
        font-size: 0.85rem; /* Make it smaller */
        font-weight: normal;
        text-transform: uppercase; /* All caps format */
        color: #554433; /* The original darker brown color */
    }
</style>
            <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1">
                    <li class="nav-item"><a class="nav-link" href="#home">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="#rooms">Rooms</a></li>
                    <li class="nav-item"><a class="nav-link" href="#experiences">Experiences</a></li>
                    <li class="nav-item"><a class="nav-link" href="#dining">Dining</a></li>
                    <li class="nav-item"><a class="nav-link" href="#contact">Contact</a></li>

                    <?php if(isset($_SESSION['user_email'])): 
                        $email = $_SESSION['user_email'];
                        $u_res = $conn->query("SELECT profile_pic, first_name FROM users WHERE email = '$email'");
                        $u_data = $u_res->fetch_assoc();
                        $profile_img = !empty($u_data['profile_pic']) ? "uploads/".$u_data['profile_pic'] : "images/default-avatar.png";
                    ?>
                        <li class="nav-item dropdown profile-dropdown d-none d-lg-block ms-3">
                            <a class="nav-link dropdown-toggle p-0" href="#" id="profileMenu" role="button" data-bs-toggle="dropdown">
                                <img src="<?= $profile_img ?>" class="nav-profile-img" onerror="this.src='https://cdn-icons-png.flaticon.com/512/149/149071.png'">
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2">
                                <li class="px-3 py-2 small fw-bold text-muted border-bottom mb-2 text-truncate">Hi, <?= htmlspecialchars($u_data['first_name']) ?></li>
                                <li><a class="dropdown-item py-2" href="user_profile.php"><i class="bi bi-person me-2"></i> Dashboard</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item py-2 text-danger" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i> Logout</a></li>
                            </ul>
                        </li>
                        <li class="nav-item d-lg-none mt-2"><a class="nav-link text-brand-green fw-bold border-0" href="user_profile.php"><i class="bi bi-person-circle me-2"></i> My Dashboard</a></li>
                        <li class="nav-item d-lg-none"><a class="nav-link text-danger border-0" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i> Logout</a></li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link" href="auth.php">Login</a></li>
                    <?php endif; ?>

                    <li class="nav-item mt-2 mt-lg-0 ms-lg-3 border-0">
                        <a href="booking.php" class="btn btn-brand-orange w-100 rounded-pill px-4 py-2 text-center d-block">Book Now</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div id="home" class="scroll-section">
        
        <?php 
        if(isset($_SESSION['user_email'])):
            $upcoming_q = $conn->query("SELECT b.*, r.room_name FROM bookings b JOIN rooms r ON b.room_id = r.id WHERE b.email = '$email' AND b.checkout >= CURDATE() AND b.status != 'Cancelled' ORDER BY b.checkin ASC LIMIT 1");
            if($upcoming_q && $upcoming_q->num_rows > 0):
                $active_stay = $upcoming_q->fetch_assoc();
        ?>
        <div class="container mb-4">
            <div class="alert d-flex flex-wrap align-items-center rounded-4 shadow-sm border-0 gap-3" role="alert" style="background-color: var(--brand-light-green); color: white;">
                <i class="bi bi-bell-fill fs-3 d-none d-sm-block"></i>
                <div class="flex-grow-1">
                    <h6 class="fw-bold mb-1 fluid-text">Your Upcoming Stay</h6>
                    <small class="fluid-text">You are booked in the <strong><?= $active_stay['room_name'] ?></strong> from <strong><?= date('d M', strtotime($active_stay['checkin'])) ?></strong> to <strong><?= date('d M', strtotime($active_stay['checkout'])) ?></strong>.</small>
                </div>
                <a href="user_profile.php" class="btn btn-sm btn-light rounded-pill px-4 text-nowrap fw-bold text-success w-100 w-sm-auto mt-2 mt-sm-0">View Details</a>
            </div>
        </div>
        <?php endif; endif; ?>

        <div class="container">
            <div class="hero-box row g-0 mt-3">
                <div class="col-lg-5 hero-text-area">
                    <p class="text-white-50 mb-2 text-uppercase fw-bold fluid-text" style="letter-spacing: 2px;">Welcome to Paradise</p>
                    <h1 class="fluid-title mb-4" style="color: var(--brand-orange);">
                        Experience the Heart of Coorg. <br>
                        <span class="fluid-subtitle text-white d-block mt-2">Nature's Embrace Awaits.</span>
                    </h1>
                    <p class="text-white-50 fluid-text">Wake up to the aroma of fresh coffee and the melody of exotic birds in our premium estate.</p>
                </div>
                
                <div class="col-lg-7 hero-image-area">
                    <div id="heroCarousel" class="carousel slide carousel-fade h-100" data-bs-ride="carousel" data-bs-interval="3500">
                        <div class="carousel-inner h-100">
                            <div class="carousel-item active"><img src="uploads/820782661.jpg"></div>
                            <div class="carousel-item"><img src="uploads/Room_23_Main_1774234538_0.jpeg"></div>
                            <div class="carousel-item"><img src="uploads\809296402.jpg"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="search-bar-wrapper shadow-lg">
                <form action="booking.php" method="GET" class="row g-2 align-items-center">
                    
                    <div class="col-12 col-md-6 col-lg-2">
                        <div class="input-group dropdown w-100 h-100">
                            <input type="hidden" name="adults" id="hiddenAdults" value="<?= $s_adults ?>">
                            <input type="hidden" name="children" id="hiddenChildren" value="<?= $s_children ?>">

                            <button class="btn btn-light border-0 text-start text-dark fw-bold w-100 rounded-3 text-truncate" style="background:#f8fafc; padding:12px;" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside">
                                <i class="bi bi-people text-success me-2"></i><span id="guestSummary"><?= $s_adults ?> Adults</span>
                            </button>
                            
                            <div class="dropdown-menu p-3 shadow-lg border-0" style="min-width: 280px; border-radius: 15px;">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <div><h6 class="mb-0 fw-bold">Adults</h6><small class="text-muted">13+ yrs</small></div>
                                    <div class="input-group input-group-sm w-auto bg-light rounded-pill p-1">
                                        <button class="btn btn-outline-secondary border-0 rounded-circle" type="button" onclick="updateGuest('adults', -1)"><i class="bi bi-dash"></i></button>
                                        <input type="text" class="form-control text-center fw-bold bg-transparent border-0" id="adultCount" value="<?= $s_adults ?>" readonly style="width: 40px; padding:0;">
                                        <button class="btn btn-outline-secondary border-0 rounded-circle" type="button" onclick="updateGuest('adults', 1)"><i class="bi bi-plus"></i></button>
                                    </div>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <div><h6 class="mb-0 fw-bold">Children</h6><small class="text-muted">5-12 yrs</small></div>
                                    <div class="input-group input-group-sm w-auto bg-light rounded-pill p-1">
                                        <button class="btn btn-outline-secondary border-0 rounded-circle" type="button" onclick="updateGuest('children', -1)"><i class="bi bi-dash"></i></button>
                                        <input type="text" class="form-control text-center fw-bold bg-transparent border-0" id="childCount" value="<?= $s_children ?>" readonly style="width: 40px; padding:0;">
                                        <button class="btn btn-outline-secondary border-0 rounded-circle" type="button" onclick="updateGuest('children', 1)"><i class="bi bi-plus"></i></button>
                                    </div>
                                </div>
                                <button type="button" class="btn btn-dark w-100 rounded-pill fw-bold" onclick="reloadSearch()">Find Rooms</button>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-md-6 col-lg-3">
                        <div class="input-group h-100">
                            <span class="input-group-text border-0 text-success"><i class="bi bi-house-heart-fill"></i></span>
                            <select id="roomSelect" name="room_id" class="form-select border-0 fw-bold text-success" style="background:#f0fdf4;" onchange="updateRoomCalendar()" required>
                                <option value="" disabled selected>Select Room</option>
                                <?php
                                $best_fit_query = $conn->query("SELECT MIN(max_adults) as optimal_cap FROM rooms WHERE status = 'Available' AND max_adults >= $s_adults");
                                $optimal_capacity = $best_fit_query->fetch_assoc()['optimal_cap'];

                                if ($optimal_capacity) {
                                    $rooms = $conn->query("SELECT * FROM rooms WHERE status = 'Available' AND max_adults = $optimal_capacity");
                                    while($r = $rooms->fetch_assoc()){
                                        echo "<option value='".$r['id']."'>".$r['room_name']." (Fits ".$r['max_adults'].")</option>";
                                    }
                                } else {
                                    echo "<option value='' disabled>No rooms fit $s_adults adults.</option>";
                                }
                                ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="col-12 col-md-6 col-lg-3">
                        <div class="input-group h-100">
                            <span class="input-group-text border-0"><i class="bi bi-calendar-event text-success"></i></span>
                            <input type="text" id="checkin" name="checkin" class="form-control border-0 custom-date-input ps-0" placeholder="Check-in Date" required readonly>
                        </div>
                    </div>

                    <div class="col-12 col-md-6 col-lg-2">
                        <div class="input-group h-100">
                            <span class="input-group-text border-0"><i class="bi bi-calendar-x text-danger"></i></span>
                            <input type="text" id="checkout" name="checkout" class="form-control border-0 custom-date-input ps-0" placeholder="Check-out Date" required readonly>
                        </div>
                    </div>

                    <div class="col-12 col-lg-2 mt-3 mt-lg-0">
                        <button type="submit" class="btn btn-brand-orange w-100 rounded-3 shadow-sm" style="padding: 12px;">Book Now</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div id="rooms" class="container scroll-section mb-5 pt-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <h2 class="fluid-section-title">Our Accommodations</h2>
            <a href="rooms.php" class="text-decoration-none fw-bold text-nowrap" style="color: var(--brand-orange); font-size: clamp(0.85rem, 2vw, 1rem);">View All Rooms <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="row g-4">
            <div class="col-12 col-md-4">
                <div class="leaf-card text-center">
                    <div class="img-wrapper">
                        <video src="uploads/Room_1_Video_1774201995_12.mp4" class="card-img-custom" autoplay loop muted playsinline></video>
                        <span class="card-overlay-text">Master Suite</span>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="leaf-card text-center">
                    <div class="img-wrapper">
                        <video src="uploads/Gallery_Nearby_sad_1774236516.mp4" class="card-img-custom" autoplay loop muted playsinline></video>
                        <span class="card-overlay-text">Garden Cottage</span>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="leaf-card text-center">
                    <div class="img-wrapper">
                        <video src="uploads/Room_2_Video_1774201830_4.mp4" class="card-img-custom" autoplay loop muted playsinline></video>
                        <span class="card-overlay-text">Balcony Room</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="experiences" class="container mb-5 pt-4 scroll-section">
        <div class="text-center mb-5">
            <h2 class="fluid-section-title">Activities & Specialties</h2>
            <p class="text-muted fluid-text mt-2">Immerse yourself in the rich culture and natural beauty of Coorg.</p>
        </div>
    <div class="row g-4 mx-0">
        
        <div class="col-12 px-0">
            <div class="leaf-card p-4 h-100 rounded-0 border-start-0 border-end-0">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="category-icon-box shadow-sm m-0"><i class="bi bi-geo-alt-fill"></i></div>
                    <h4 class="fw-bold m-0" style="color: var(--brand-green);">Nature & Adventure</h4>
                </div>
                
                <div class="my-4">
                    <p class="text-muted small mb-3">Explore the best of Coorg. We are located at <strong>Kalkandur, Somwarpet (571236)</strong>, placing you close to these iconic spots:</p>

                    <div class="d-flex flex-nowrap overflow-auto gap-3 pb-3" style="scrollbar-width: thin;">

                        <div class="flex-shrink-0" style="width: 220px;">
                            <div class="card border-0 shadow-sm h-100">
                                <img src="images/honnamana-kere.jpg" class="card-img-top" alt="Honnamana Kere Lake" style="height: 160px; object-fit: cover;">
                                <div class="card-body p-2 d-flex justify-content-between align-items-center">
                                    <span class="small"><i class="bi bi-water text-primary me-1"></i>Honnamana Kere Lake</span>
                                    <span class="badge bg-light text-dark border">8 km</span>
                                </div>
                            </div>
                        </div>

                        <div class="flex-shrink-0" style="width: 220px;">
                            <div class="card border-0 shadow-sm h-100">
                                <img src="images/mallalli-falls.jpg" class="card-img-top" alt="Mallalli Falls" style="height: 160px; object-fit: cover;">
                                <div class="card-body p-2 d-flex justify-content-between align-items-center">
                                    <span class="small"><i class="bi bi-droplet-fill text-info me-1"></i>Mallalli Falls</span>
                                    <span class="badge bg-light text-dark border">22 km</span>
                                </div>
                            </div>
                        </div>

                        <div class="flex-shrink-0" style="width: 220px;">
                            <div class="card border-0 shadow-sm h-100">
                                <img src="images/harangi-elephant.jpg" class="card-img-top" alt="Harangi Elephant Camp" style="height: 160px; object-fit: cover;">
                                <div class="card-body p-2 d-flex justify-content-between align-items-center">
                                    <span class="small"><i class="bi bi-tree-fill text-success me-1"></i>Harangi Elephant Camp</span>
                                    <span class="badge bg-light text-dark border">25 km</span>
                                </div>
                            </div>
                        </div>

                        <div class="flex-shrink-0" style="width: 220px;">
                            <div class="card border-0 shadow-sm h-100">
                                <img src="images/pushpagiri.jpg" class="card-img-top" alt="Pushpagiri Wildlife Sanctuary" style="height: 160px; object-fit: cover;">
                                <div class="card-body p-2 d-flex justify-content-between align-items-center">
                                    <span class="small"><i class="bi bi-compass text-secondary me-1"></i>Pushpagiri Wildlife</span>
                                    <span class="badge bg-light text-dark border">28 km</span>
                                </div>
                            </div>
                        </div>

                        <div class="flex-shrink-0" style="width: 220px;">
                            <div class="card border-0 shadow-sm h-100">
                                <img src="images/mandal-patti.jpg" class="card-img-top" alt="Mandal Patti Peak" style="height: 160px; object-fit: cover;">
                                <div class="card-body p-2 d-flex justify-content-between align-items-center">
                                    <span class="small"><i class="bi bi-mountain text-success me-1"></i>Mandal Patti Peak</span>
                                    <span class="badge bg-light text-dark border">35 km</span>
                                </div>
                            </div>
                        </div>

                        <div class="flex-shrink-0" style="width: 220px;">
                            <div class="card border-0 shadow-sm h-100">
                                <img src="images/abbey-falls.jpg" class="card-img-top" alt="Abbey Falls" style="height: 160px; object-fit: cover;">
                                <div class="card-body p-2 d-flex justify-content-between align-items-center">
                                    <span class="small"><i class="bi bi-droplet-fill text-info me-1"></i>Abbey Falls</span>
                                    <span class="badge bg-light text-dark border">38 km</span>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
                
            </div>
        </div>
    </div>
</div>
<div class="container-fluid px-4 px-lg-5 mb-5 scroll-section">
    <div class="row g-4 justify-content-center">
        
        <div class="col-12">
            <div class="leaf-card p-4 h-100 shadow-sm rounded-4">
                
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="category-icon-box shadow-sm m-0">
                        <i class="bi bi-cup-hot-fill"></i>
                    </div>
                    <h4 class="fw-bold m-0" style="color: var(--brand-green);">Plantation Life</h4>
                </div>
                
                <p class="text-muted fluid-text mb-4">Take a guided walk through our lush estate. Witness the journey of spices and coffee from seed to your cup. Our fertile soils proudly grow:</p>
                
                <div class="d-flex flex-wrap gap-3">
                    <span class="plantation-badge"><i class="bi bi-cup-hot me-1"></i> Arabica Coffee</span>
                    <span class="plantation-badge"><i class="bi bi-cup-hot me-1"></i> Robusta Coffee</span>
                    <span class="plantation-badge"><i class="bi bi-record-circle-fill me-1 text-dark"></i> Black Pepper</span>
                    <span class="plantation-badge"><i class="bi bi-flower2 me-1 text-success"></i> Cardamom</span>
                    <span class="plantation-badge"><i class="bi bi-tree me-1 text-success"></i> Arecanut</span>
                    <span class="plantation-badge"><i class="bi bi-stars me-1 text-warning"></i> Vanilla</span>
                    <span class="plantation-badge"><i class="bi bi-flower2 me-1 text-warning"></i> Orange</span>
                    <span class="plantation-badge"><i class="bi bi-bee me-1 text-warning"></i> Honey Bee</span>
                </div>
                
            </div>
        </div>
        
    </div>
</div>

    <div id="dining" class="container mb-5 pt-4 scroll-section">
        <div class="row">
            <div class="col-12">
                <div class="leaf-card p-4 border border-success border-opacity-25" style="background-color: #f0fdf4;">
                    <div class="text-center mb-4">
                        <div class="category-icon-box shadow-sm bg-success mx-auto mb-2"><i class="bi bi-egg-fried"></i></div>
                        <h3 class="fw-bold text-success m-0">Authentic Kodava Dining</h3>
                        <p class="text-muted small mt-2 mb-0">Experience the true taste of Coorg with our specialized traditional menu.</p>
                    </div>
                    <div class="row g-4 mt-2">
                        <div class="col-md-6 border-md-end border-success border-opacity-25 px-md-4">
                            <h5 class="fw-bold text-dark mb-3"><i class="bi bi-sunrise-fill text-warning me-2"></i> Morning Breakfast</h5>
                            <ul class="list-group list-group-flush distance-list bg-transparent">
                                <li class="list-group-item bg-transparent"><strong>Kadambuttu</strong> <br><small class="text-muted">Steamed rice balls, a Coorg classic</small></li>
                                <li class="list-group-item bg-transparent"><strong>Akki Roti</strong> <br><small class="text-muted">Soft rice flatbreads</small></li>
                                <li class="list-group-item bg-transparent"><strong>Estate Coffee & Fresh Fruits</strong></li>
                            </ul>
                        </div>
                        <div class="col-md-6 px-md-4 mt-4 mt-md-0">
                            <h5 class="fw-bold text-dark mb-3"><i class="bi bi-moon-stars-fill text-primary me-2"></i> Traditional Dinner</h5>
                            <ul class="list-group list-group-flush distance-list bg-transparent">
                                <li class="list-group-item bg-transparent"><strong>Coorg Pandi Curry</strong> <br><small class="text-muted">The legendary, rich, and spicy pork curry</small></li>
                                <li class="list-group-item bg-transparent"><strong>Baimbale Curry</strong> (Veg) <br><small class="text-muted">Tender bamboo shoot curry</small></li>
                                <li class="list-group-item bg-transparent"><strong>Sannakki Ghee Rice</strong> <br><small class="text-muted">Fragrant local short-grain rice</small></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="container mb-5 pt-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <h2 class="fluid-section-title">Explore Nearby</h2>
            <a href="nearby.php" class="text-decoration-none fw-bold text-nowrap" style="color: var(--brand-orange); font-size: clamp(0.85rem, 2vw, 1rem);">Map View <i class="bi bi-geo-alt"></i></a>
        </div>
        <div class="row g-3">
            <div class="col-6 col-md-3">
                <div class="leaf-card text-center p-2">
                    <div class="img-wrapper mb-2"><img src="data:image/jpeg;base64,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" class="card-img-custom" style="height: clamp(120px, 20vw, 150px);"></div>
                    <span class="fw-bold text-dark fluid-text text-truncate d-block">Abbey Falls</span>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="leaf-card text-center p-2">
                    <div class="img-wrapper mb-2"><img src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRMenfKRGIS3IGBcSpClQUEeryvvih1JTKDnw&s" class="card-img-custom" style="height: clamp(120px, 20vw, 150px);"></div>
                    <span class="fw-bold text-dark fluid-text text-truncate d-block">Mandalpatti Peak</span>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="leaf-card text-center p-2">
                    <div class="img-wrapper mb-2"><img src="data:image/jpeg;base64,/9j/4AAQSkZJRgABAQAAAQABAAD/2wCEAAkGBxMTEhUSExMWFhUXGB0aGBgYFyAYGhcYFxcYGxoeGx8eHSggGxslGxgaITEhJSkrLi4uGB8zODMsNygtLisBCgoKDg0OGhAQGy0lHyUtLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLf/AABEIAJ8BPgMBIgACEQEDEQH/xAAcAAACAwEBAQEAAAAAAAAAAAAEBQIDBgEABwj/xABCEAABAgQEAwUGBQIEBAcAAAABAhEAAyExBBJBUQVhgSJxkaHwBhMyscHRFEJS4fEjYgeCotIkU3KSFRYzQ4Oywv/EABkBAAMBAQEAAAAAAAAAAAAAAAECAwAEBf/EACkRAAICAgICAgICAQUAAAAAAAABAhEDIRIxQVEEYRMiFHGxMkJSgfD/2gAMAwEAAhEDEQA/AMDMxhLJDVY+AZh5wJMQtPa0d73Pr6x7DFSj2UknkK0rFn4tSQQqoIsOQHnaI+SK+gPKcw1zkGoYX0+8NMQCpRCUOBqA9BSFfCyM6Sp7jvYV+/hDKZMAUtbtUBhuVO3/AGiCx/BccAl0kEpLBxurVrEAiK8TKUkljQCps3MRfh8YlRJYtWrkMPlE5soFF0up6ksKdXeFQgAUEihJrZtTr4ROWSPjYAVqGB5ed6RUlSR+Ys121Dt4/WI4aYXJzJJvUP8AMMzRmw0Wz1JfOLE0ra3eRteDJONDByb7u3d15d8CKnk3azW5u2gEcMxJLs3KnK3rwgmLcgPafxvv6/iCJQBBOam5rqYHm5AKKL66AgsOhHq1bJUmoJcjYVP7/vGfRhij3YACVEL3plodBUG1HgjDyFLNwHJNQO0N7GrHlFPD8IM57JLt2XcHazQyw2ACVukqDflBNH6WiMrFbE0+YtK8gVRILKAYF626ikX8OUonS5c6+e8HcTWogpINQ7s7s5Ne+OqkJSQjtMwV/wBR0eHT0bwT4cpOUuAQTegtzLkiJS55sMwIO/5Xr/EVYhbliwYAc76xxBINRlo41JbbX+ICQC/EKalWOpq99OsLcUohReganIQzBzJS1+5uvLvijESkAEu6hS5oLilIcCFyZo0BJfqbtqdukG4T+pQBTAdelN9IHShzlDMKOzUUz1epdvHSD5GC7YzKDACmrgaUjS0gy0FpwKikADXytWgIArvFUrB+7JmZnDVG/dT5x5ExJcJSp09okliWqAaHmekFy56EjUPckN8mrbSAskkJfkqxuNKVDK4A0J+LbWnfFS5wCSShnP6iHtoaNEZ2LlOS3a3FhU6k8oCVOmEVLsS3aqQbwLMj2MWp3UoJHe4ctRnp8ooTjS+VJIaoPPrp+0WJGYORXQGrxxwaKSxP5gLDl4fOHuilDSTiXBNTRzS/qkXyphIGcDu60gbDTiwBIY258zFil1D06PzvEZ5GyTI4wKJv2dMunQDzERkrLWewJIBNWrYk90VzMWHPwt1GsVJxmYvQbsPN+X1gKL7BQaZOpzN/dQH/ACu8UNMU7Fti7DoAHBtFU3GOSrQWJOg+dokZyVFLFSi9CKg0qHqSOsBJg2L+I5mymqQam4cbtr3iKFyUiWOyxYmh+KtKaUhrjFLY9lID6A7XLBtXgEBlbsLamlItHoorFCgUtlYEDRnGZ/nyizh09IJUpLqPwt+W+lvHyinGYntsQzb6noHbrB3DShSZqVpAKg2rABQIN3uBXlDT/wBPQ9DHAzQsMSQAXL1YEUZgHfr4xLE4wJ/Ss2qAGA3ctz0v4cmzQBklq2FmD7+txC8SQl3tS+/h3xzKKbtjxm1Fx8MRJKeyHI/uavPW0ensT2QWBp3c+cXyUJqXSVNUcjYxI8PI+IsKsLlwNPHxi67BYNLQ60poDamrvU/LwiYlhZOUuVKJyt/dTyESyP2mIY1bcFvm/hFmFkMEkrT2qEE1ABfwdx1MM+mHwVyhkzJP6bi2hMVrxIelRRj+0HYvBZZc0kjsulN7KUALmj/WBOHFCEMsZjSr3bk0DpGa0CJOYk9YLkFrAAkbb77UivIFlk0L09AQ1GCyJdXaS9VaVag1eMADThZnxKsTl6mgfl94jOy/DlIULFrsf5Dw3KEYiWlMsOUgOS6X20r3v8oukcOKSFFYSm2//Sz11rATFsQS55SSlQ+d6fX5QzkoJAyhSi9cpr0+XjDCdhUzZiQQAVKFSKk0+tSNecWYNTfoS3ZLGrvflSDurD9k8FJVL0rzNN6U9GDk4lTtpZheBppJLOwPr13xH3jA687xCrZJoJxRCklLaML0fozxP8Q6akaNoekL8JOeYkXBI8aN4RaagUa7d4P7+cXlD9SlaOLnjQljyH1vFCZ6kkvezNXe+kRxEsoAepG3N/TwOrEuGV6LwFEAzlYh0nucB7NpEs+eitBelLBn2hdIWNNma9zBKZpIMsKZQu5ALAgb0vDJUmA5g5Qz5npUB62q/KC0sASASCA7ihL7jk9Iq/DqAlswqpw93A8b/aIcQlmXPKETEqRl7QA/PR2JGbQVe4tAaT7GcbKJK0y1k5SzMzvcwbNWHdzRmD9nwA9UgNUvMldbJfpmSG6vE8OMpS5AGyQ5tqLC8bg5dC8bB8fNABAAIdy4rXSB8PimLgXPO3XSGPFsKEjMCD3UZ/l/EJpSFEvQ8ga8ucM4VphHqZwUHUWIGzARVMxstJqeTEc2+cATZigklKXppprAkibUZqgMWIq47+fzjRjow5CgpiC2veDuPCPS5iXzFVWamtRf19IFSkZszhiGLbt6EEy8NLdyog3yvS70O5Y0O8TkkuxWiK5ExRJLAcyKB/m1h3xxIUFB1hMtiM1KkB2u76xOdJSQXWXOgZhs71LQEVIUksGyjxrq5p0jJ3owwxWJQlDoso3PK7nXWgioYzKBlIL/ANtTXX94T4rEknLQpFPq/fBOCl5ku6ifIMeUN+NRWzJUMZWKAV2kkuQA5qSSGsLX10iyYUAFUxIJJYBu64owihEorSlj+YgubBw3SsG8RwqM6iailqDlu4YxKXFMzoQY7DgZJo7QBYnuNfIwXIQgkqrUM1QGOpaPYzCj3bIqCst1y/aIYbDgOHL0AS1LaHd6dYq2uJSfSIqQEqZJA3618osmy00dRNNHH19VirFYTKpyXBGmpIqx7y0Sl4YzEhIUezzAba5rqaQjaq7FdUCpwgzKKUA2ts1IaSuGdnMpTFnbUdYahGb4UpdqFrRVLAAOcuoUytfze9a0hJZtaF5MzGKwRSpzVKg6TYF1CnfS0W/hSZUtT1dWlAKa61HkYK4/NKkpcUBceQi333/BpSC4t/lzG3SHU7imWTbigLiM0qSEhg5zFjr+X6noIqwHCFKNA4Z7Q1wWCBQFzACVVBNGDUBr3WhhhVLA+EACgAt+8CWVeELKW6Qlx2CTLXRIS5JD6V+0HS8J7zDKCaPMPd8IhovIW95o7Pzs/OLsJISiWydVvd3o3dpaB+bV0a/ImwODVLGWtNhuXr0ifEZCiAprCos5eneBesNwA1we/aKlTQQ7A0s1jTxhFld2IZ/AYkCagAvcl+QNPJ4hVSqBqsWqKbxoMPwKXmCwWIzW5vfcetIZIw8sD4QCDXRzQ9amKT+VCPSC2kjPy5RLJAzH14RJEkpOVWUO7B3Ba7GzQ2VjQXzpCdqXPpork4nMchSlmodxty/aOf8ANe6E5AuEwWSYg5gahwdqW3iueSkDs0q9WrpfnDhWGJIyEZbN+8UYuVKSUpWgqe6noDzh18i0NdoUy0qUD2WILGpufXnAc7DrCqoLOKtcHbeNeJCEpdI+t44qYkkME0Z2r6tBhml4iBPRneGcPWlZXNPu0JBJWK0NAwcVNqteBZmGl/ilTU5sik5kk3UHSFEuzOkg2FFeLLjsyV2UTZmQGrF7ixIArt/EcRh8hBRMksFUQp0Olsuj0ICWJs2sdEeUldbo6ccY8G/J2SGKSzlKqb3r3PUwPwuSZoKnQHUokEqKrgaIrT0Ib4meU5kpCRue/wCtYyOMlSUzSo9rWjgAsHau4eNGEn3oEOtodcRAQCiUtQIHaKbqdi24toXjK++WJ3ZdqUJf+YNM7KxSSU2B1GzwpmTyqYsA2oTzEXiuIaRp8L7RIJMjKADQlQCkk6uIlx3AIk5Vy6oVZrJUQHHMUcdYzODlpE0PR38RDyVjQUlCmKTfXuaEnbdh4pqjpnTMhMslxcipAe49bxbIwJnKzUK7PbMCwcgfmqBzeJS8XKlJLEqJ3ZvTww9mFlEoqUGKy6X/AEix5Oa9zRCc3CNkncYsCm8EWPhSSHPS31PlBKOHgjLVRTfLrag2vDWbxJThmKcpeovy5c4gniAUKDteA0vt15xzPLNog5NgkrhobKxP6jvU7fTlFCMEhI7AZyanr4s8FonJSWe51Io38x1WNzkZksGZ3Yh7fxGU5IykZ7HYJQ7SR2gdgAQbvvHuGS1rSCkdn8w+Ec21MaGZh0EOsnLrz8ImhElTBJLUJAo4+37RR/I0FzQnxE9PwgfD+nR2vpWkQ45iElbOaoQ+lDLT/PWG6sCgLzKPZUGYjmGcg7t5wv4nggmaokBQyJSORSlIfy+caGSLCmqsFkkGQ6dFH/6vAuEWSe0QB8RcUsfuYZ4fDZJSgVOSpTmwH9Mj5N598TRgF5biwyuygDciocUp94ec4pD5H+qAMTMWQwZrhmrTQX2iCJKsubKA51uHsLtp5xeuQoKYEKL0ZJTYfms1zfxpHiAlP9RkuxoBcCxLh1V9VaakqomnqjRZFEGzCtKuxNuf3in3aVAunsh2URUEAjWvXXwiUvFtZBHdWgq9OZj0jE5wy00rShJFdAY5rYu2Zv2hAcpHjreKpiCJUlFiUgtyVQfIxL2iUFTXIIDCg2A2jns+VTpiFaplfJOVPWrx3LUEzrWopmiky0BIKy5ag0HQwJxjiBSwlkd5D9BWloSz+IuHNDqNiIh+MBANC9Fc/sRFYqkOopdHJInYgsoEhNMxokHmRSHows1KEzBMcUzACt6Av8Qr0eMxhJycxlmYwJBYm5/mNlg5gUMhVYUp1hMkqXQySp2SlBJ2BfyfkO+B5y8qioHd6b1i44NQJKQSxprSuXv2geRmUFAs9wXtoQQASKcqNHLpbs4/tBWFxCr1eh3cGzN3/KGSiprMRt3fz4QsSGVQOHAcEnvBG3ZO1oMlLLEsQN9A+nfWJTl5FrYJj5Mwl8ptopzQ7a0+UVYInMAoWvbXTvhqlKSzvuw+vKkck4QIerh3D1bZ3ofXdBU1RnE9OmiWAlIdyzAP5RROWx7Vdkiw5k/SOmYM2Ypa9Tty77QixPE+0T6EdXxsSf7SKwh5Y3mrBuPGB1KSmpISPnyhYjHFTsCe4Ex6bi5OX+o5WHUlNQHcJAO70LbCPUw1yt+Ni/I5cOMdW6tePshiFjFnKAgkBQPZGbIQ6a0uQRX9UWS5yU9lcpKlAZczZFuzAEj4tu0D0gXCY4E9pISo9kKSlIf+1gQkvpUdbQ54l7pcxMxOdJZJV2UNmSdQZoINA9/nCZZRlJyWiuGEoY1F7oRcUxC1lRE1fMZm6UqB1jOzZpdqsI1eI4QADNRMKk/mZApW5eZQc4ScPx6UGYMgVmCgkqSHD0cByxbwhOXoehnwrhhXLJWrLoNepG0JOLYNUhTGhLVFQQbEbiGPCsYoYgOsqQT2hYFIIPSoEaL23loxGHEySBmlA9kCpRc05M7czCSntIZRtWLPZbgEmZLRNxBJXmcAKpldg4Bq7E9Y0vHOBYUrWlCAEg9kpJBY10vrGclyFJkyZ0rOtJQLflLB23qCL02jQYBZ92SaF2YuCKnq9DHHllJbs5XN9FMv2dwxSCElCwLkmYhXeFnsnuJ7otVhJbuqYcwcO+nLe14n+KlqBRnKVbHRzXWuuvygAYP3iikuyS1OY53YawifLtgclLsYSpATZQGj7ixtapekclpCh/TLJ11cs32rvHkYbKA1AGDM9OltIsVJQmmZiGe1X3508oW0hUV4/ASgkqLlgCzvm7KiwfUkX+sJeF5ic2QZQWLh9KuDchz4iHuLAWgI5u9jYDp1iOFwpSSFKcaJygAb2vBlJVoZySLvdgihYbjR2/3QFjZcxLIlAZR4AOS5LX1bnB8+UopISplOSHsxoxrtC2Zi6k5idGR2qks7O/R+sR+kTnTZ5UpgVKU4B1qwI0pWrWio4gKKga0YDWrX1e3jAGP43kVlCKlsqagAUYmz0DQFiOLTUkqUaWyhXZqKCnp4osUn2Di2PkZZKGBJzGlQWrrvYdPIAYgguSCSaElhzsz6wslcbKiygybMnUPWulL+jE14xEwhIDqcBLBmFbAQzxu9hp+RmjGnIXu/i72tWukQmz8ichXlINxbUM4BJt5RQUJICS7351OrctS32hPwrVXKBGgCmZqD6+MCME3Rkhjg5yV/FSm5FA5OlKADmdYKlYySDQF3jMTZ6g5IrTRnDDat44ictnvTUse5jAli9MHFlvHFj3y60DaXcCC/ZHChYWoqCS7DuZyfE+UKMUgljlLkbWrrSDeFrUlBAfrarR0ZE1ipfR1zTWMB9p8P7ice1RXaGxe/m8CcNV710JBV3B6qoB3vDrjmB99KG6dbUMH+y6/wuHSqWAVlVVEPlqqvewAc/WHw5Lir/oEJ6Rm5bSVn34lmYh8qFADtMQC7HPcFrEgVjQcHmD36EHMUqAIY9plJehNyOd2gb2mw4mylTlKGdKsxc1qwLa9q/envirBTSJ2GmBrFI6P/ALm6Qcj7/wDfZSTqzczOHTkgEjOiwWHyqFL6hW6SxDVEcXhyTQDnRjoL78+cDHHsWNQaFiz307oJGOSkqJsGazn19I8yT9HG2vBOVIyhms/m8UzpiquHA5cucWycZKW2Z3Li9PtYQLxHFpQopSU058vMvSMotsHIpVKmJAY97kaGjXPlHZU9SVAH8w5kkv8AsYoXiu0BqXNdNB9dYsxePmhqEp/Vy668oooszkwLjeOAUtIJJCU99XMUcN4Gw95PVleoRc/5tH5V58l6pefGylucq0F//jOb6wxxPECtTJBPJIePSx6gkdeN3FDJfuQMqPR8mgiXw/DF88j3qgn4phdjlzEBIoMoa7l1CojOyRMExKlS15QQS6SBSoctQPrBs3GDKvPiU5F3SiWfeF7gdpstBXWzNd7SKpGZxGH7aggAJJLUZ06ZhuzUrreOrxOIy5VEZUilHUQNCq57uUHT5staSZMtjoSsk5hUasMwejddIUla1S1KZQHMUfkbQ0aaA7QXw3GFKhnok3rcRHiHBFZ1KkFJlsFJzE5iS/YDA1DXLBiIU+/lqbOSWoC8PcVihNQlAUUFP5gbuKgwHa6AqfZTwhU2UQJsiYnMez2D2ioABILXpa8MkcQKFlCgpJSwKVJyqFAagh9jXlFGAx8uWtMtT+6YFQzFXaTUKBNXzAGlmpG2xWKkcSTkxMpRmSwMmKkkBaUl8oXmosFrHnY1iUp099GUqFfs9ipSUmWlsruEbZr5eT6c4YKm0yoBcuwINN3fl84zuP4UiWvJKxKFmzLlqkkdTmR4KES/A4xBJelzlmeqxzZMUW7vslkxxbu6H07DJUrMRyP5Se8bdYlLlAEDagN63HhC72VxkzEqUlKFTFJSCWSc1bZmHffYxol8LxNHkThv2FHzb57xCcZp0RljcWLE4Zbk5i3e3h6EQ4fKUkdoOXfVx6eJqStNcxBGh0bmfX0tkroa9xBFa1t3eUJYh4kE2qNfXfHhKULHzt9+seCSzBtNa6eniaVHW/I/tCthKUldBlcVtblQfxSIzMEbJypDEUAftVoGvzg0Ko768oAxUwhTBTCNszMvxDgawsS5STMUpgVBJpyD+JaBP/DlIHujmzKskoJKg5qGq1H3YRrFT/zBVg1BuawPiOLKUQE9pqOakNb5+cdEcz6NyMPNwsx8iUPqSioZ23bxjsjCklh2FjnXawDl6+MaocPKgSxQSDWjivkeVrdRsBwWZ71JWslCXYirg72fw/LSLrNGtjKaLuEcJKR7wrLioYC7c330hiEKJ+Jub372N69IKTKqwDAHls0VKBzGvo89bRy/kt2I5FP4Xu7uUQ/BjYeAH0i9UgAGoe4ABryFGfrEzgyEuA52JI+wPR4dOXgMZSXX+ANeDB59IomSkhgzc/5r5Q0lBTVCadA38fOLEORZvAUjflY/5Z+ROqUFMl1Gmx+Zp0iEyUuXKUGOUBxqQxBNnp65Q993e3j69GIY2Wr3cy57CiP+09YaOd2GOV3VGYnyxOklrlj4Ha5uRbWKsJh8i0lj2BSjBySPv4xb7CIdU6rtlaupzOf9Mar8Or/mEjYsRFcuanxopmyVJxoSicrmO4QTJnGzHoH/AHhqlB/U/SnQxMSrhx1/iIqLl0iDjKXSFVSbFu402ia8Ek3SSd9YLVOymoF6EKd+nhFyVZh2WI3eEknHxRNxku0BScGE1Cjs1D4bRajCf3Of7k+XZIOlngqou3nFkpO4HjCNmpsX4nDJJBLOl6gFIYhmYnXltFaMTLAy5UhOwAD8zzhRj+JXa1fF/QgEcRCgxj0sUeEUjuhHjGjQTVyiGYgGEeK4NKHaCj1JIgb8WRrHU4x+6KDEFTVSlBSOzo6aGvdBPE+KgJSAr3imLkAoyGjMwCVVu4J5iAcbOBY7EfOBVTgS4NbRqNZcvhcqeylTPdTVVZhlXzJ/KeleUNZWGklMqRMSkTEHKieE5UqS75Z6Q3vCHop0qqHJAjOYrEAMSqrw1npUEo95RKhmQsEEUcEOHDjVJqHGhD5/2Yd/+RJZMxRnlBSgrACHQGQosylKWQ6P1PXWIeyXHpkjNIbPLWO2AK5m7OXUkKo2sb/2Ix0idhzmkvOlgArCyMwAOVRLuDdwB84Jk8Fw0tQmYeSlKnoqWoggFn7eZ/CEhCTj+zsmtakI8T7C4xTzj7kBZcFSvdrSmmUHMhwQAzQ34NxTDcPySsYE+/U4QvMpYKC3xkhk1o7FxreG+ElzMS6k0CSpK1KNUqDb1gfi3+HmExSkTZ01WZJGXKwBALspw5SelIdJaGpdB8nGJlFQw8mVIC1OvIkIzqs57PaPNonKxRmAFS3JA3ulShu38RPiOCarJXUVToXoSIBS4VVZtZI/uV94ohWYVfGpSccnCzArtrCQQA2aaeywvdQBPfSNvjvZnDoYKVNdSmYKS4FSTRIoAPEiMBxIYdGNRiFpKpkuZmCVHsvT7BrsR0j6BPx/v5aJoCSknMO12q0FCOl45I4caim12LGMWTT7H4ehE2YXs5TXyiR9kpP/ADJw1+Hv/t77RajELIys9WAfcteh6w1TNFkpPNrkbO9AN3iv8XF/xNxXoQzfY2SQQZs1PPsj5j5xSr2Dw9hOnKJ07P8Ath1PXMJ7KVt3jz1aLRiFhgxPebmte7lG/j4vRuEfQhl+wshI7K5hGoIfyKd4tT7JyrlcxI1YOKcwmHeMngDMtSmFT2soDakv6aA8B7QSJq1IRMUpQ/LSoDORSo7rcoD+Li8o3CPoWp9iZSi5mTuqKX7qx5XsBLFffzaaBH7Ro/fHZQG9CT5NE0z71Vo9LUparxl8XF6Bwj6MxP8AYNAb+vNqdEOflFU32Ckj458wvX4LeB5xr14jK7ZnY6UpvR4gccAAc3gKvXTbnBXxsa8G4R9Hx9cyZavyiAmTBqfGGKpfOIGXzjJHSBjEL1jonHXzESmECKlEbRqs1Fnvm0Hg0VTschilSUkFwRu9D4wPNnaQrn8usLwj6NS9B+FmypZPu5SE5hVnDjnXnEZ6xOUkBBKgXABJ76OzbwsmLIENxikyEBIB96UgqVtmqEjk3jGpXYUvJTjuKTZZYS6clCncz0hZM4rNN0kJ3Ku/Ro7iMQ5zFRfXrAc3FBlZiSWbmN++GMexuNKiO13Q59k8cc3ulfmqOTadYw03EAqOWkMeEYopmIW9lB/H7QZwUoNE5q1R9RKA+vj+8czpTrXmXPzilaqsAOm0VlduyA/m8eTRzfjZieIIKVEvRSlnwmLH084T4hZBePoavY/FYqWj3Mkk55naUQlLKmKNz3aPeH3Cv8GHAOMxLC5TJHzWsfJMepjbaOn+z44nF7xqPZv2SxuKSDLw62NlKGRDd6mB6PH2vhnszw3BAGRhULWPzkZ1U1zrdukHr44sigAJslNS3M2EWUWwOSR894d/g0SM2LxQSNUyh/8AtdP9PWHmH9g8Bhy8pUwrqczIUQw0KksOkOZ+JKr3Lmqsx9faAJqasVLU4VvqCwoKfOC4ULzFGIw8tAaWSp2JASguFFqsgBqHw1gKVgJZUl0S5aEhUsJZzkCSAPl0IEPMRhTmCldmiOy9KK1ba0BYRKXKAASlROa9WFfB+oiT06DYpxPsbKUAvDqXIWUigLpLitNu4i0N/ZTGLmST71eYpWtAWkUmJSKKA2uOkEy0MxWphUDcFzztR4ImTMqUsP8AMaUYxSPsDfguxCVKCkodIUdKZiQA6t2b5bQVjJS5DJEuhDOVOVaPy/fpCTiC1AXzgrSBsxISba1Ne6FmI4rIlqyuuWymCUzFga/3N3wk2rGiFSMbiPekSc2dyleektL0AIustVhSoh4hYAGdYDCrUdiQTyrpzjJYviah2UEpYg5lHMpQoWJU8VJOIxIXKQAtcwKTRLMFUcnQbmIL5CjKgSnG6Mtx1WYhbu6zXe/0jV8JnCXIlZpgPYCsmzinWsY/ivsnjMAnNiUhUsKrMQcyEksAFUBBO5DVAcmHGGlJXKSFuzNlezUHk0NnfFIRyUXo28jjSEEOUrlntMlyaaWYH7d0Tm+04VlPuZstFf6mVWXuzfCdqeVoA9m0YKUlMyaRNmLUEJlUUEFRHxi2rtoOdtnO4zLCcuQMAzMMoGzeEVxQyzVm5V2IZXtJKc9qYAD/AHVLacou/wDFpKyV+9Yg2dqaM/0hDxyfhSpZUlWHmAHKUVRMtTIKuTR072MJGmpvLNefi798QyZMuN06YP3ro32N4rJUFS/e/lbMC5ykNTnGf9luCYfCTjMVNMyYtGRJ+BKKuWFk5mGunOFeDRnd2SWrW4JAI8KdYDXiSqes6DR7gD7nygLPJ/sykG3Btn1KXxSUxacXH9wJJ9axWeLyQWzltyReg1+cfNlT0ggEeVH5c44ShSiGBY+rj00D+Y/RD8j9H0yTxCQpLqmtlJsfT0LRJGIk/F7wudyKtq3l05R80TJSBa/m+8dMpFwkvu/1e1IH81+gqf0LlcREUHiArWMv+MOkc/FkbRejrNMvHhoGVjtoRnGHeIfioZGscYjGsKQL+JeghVOxLxOROjUYZYhbpgyTiEzQe06gzlRqkWAYflv/ANsK/eO22sX4KaiQtlCkxSEks7gZjfSrU+0JIeJVMQxLwtKHXyNPGjmNDxxYKTMCSEmgoU/CSKUJalN3jLT8QKh+kNF2LJUCZAolhDDAYVTsdfmDFvBpiEsVAENV+6LcVxVIogAEm+1NPOG5bpC0fSvYaRKxakyZs1SFBNAG7bCoc2LVtoY+kYPhuBw57KElQ/MRnIpubW0aPhHsRiVKny61EwVsWo/kfOPsEyWkAV0DudfTwMeOFvWxJ/rtD2fxs/kTe2p+wgCfPmE5iqnOvgKAQEJqgT7tObyobtSLVh6vQD4TqWjpSRFybIMCcxck25ORpbQQSlJbQJ21gdOIOUJTLqDUkNEs4AZSmY29XggJplh8yjVIo3dby1ilc11DKDrejONoqOIqWTs7b7v3wPisQ1VqLipCdDW1LXgSegor4jMTQOSQH3s7Hvc+IELjisijmyoqOT+mhdxnj7MmWmpuxBy5VEMe9oQLStdZiie0VNWhPq0cWTMk9DcqNIPaRKLOssWf9Tq+jRViPaFawnsh6GtWPdaFKJAFrxcmQRZm73Mc0s86Ecn4L8NiZsyanMs/EmmlDoLCJcRwf/EjMApNTuXb5tVuUVyJmVQJALEHz84ecTktNTnyIIc3uw3ZqgkjWhdobDLknZTE207Ec2V2iClgGYuLaN61jSezuKEiStaVEZloBZNTfs0evao7BzCNayFEkGvz7oT+1HtDMlSUyZXZK1Zs4Z2BS4IIIIp5xvjV+ff2T/3H0DGzs8lXvRnRNz5kv8SVUA+3SMoqUNmJNwW8AXEZPh/tZi1zAhc9a0mhSQkD4aWSCLCNSJYF8wUwdx6eL/P7igtNRsEmI9xNE8OpLuUi+YUBYXf7RrpWMltmVndqJylnNyoivTlCPCJJUCNixahpCfEYqcmcUKNGuDziXx/kzxRaRbHjWSNs0fAsAMypsz+qsn/1FGoPIH4Rs28OZ0gGF/DU5UOGJIB52q58YNMwXIYxG77OqN1sQcflpkgTjU2QD+ti31hPgCMxzIGchyoUubPt9o1XGwFSiFWpzsaRmEDLML2y/Uxr/Vk8qqDoL909ixNok1r09ejFeYVbWIoysGJoPDT6RCzzLJLUoVSAdmDAu99opK16oIfUH94J909b9Kmt4uROWj4Aajv+dIPJDRl7Pmpila7x5c16CKpseqd5WZ0R/EVvA814oWrxggDBOgiXNhbLMXhTRjDZE6kFT0lSEn0/owjlz6Q5wCnQp7pLt0ic1oePZfiuIqmITKVQpAzKbTltqe8Qkx8gJ7Vfv3+MMMUtluPhUlKqdXhHjsZm8YEEGTC8DPfKDbbkI5MSFl2oTQiF5UyfLxjRcNSMqXt6F/V4d62It6NL7HScs6QGbNMSST3iPrS1JBACczF3uwG574+R4CdkmII0UCNdo+upmJSSlN3ryP7w/wAbfITP4IALNQcqXowiISGdiVVA18jrE1l20H3r9POPJmhBe57rHl5COk5yslShUNTXVqVgDEYxKZhSo5lChB7nHkYq4txkSz2iBuAXJDPp3Rgp2JUtZWXcmraj76O+0cubOo9GbpG6mY4olLOYAXe7doaX1vCPiXHDNzpQCKtme6aWrqXhUggsMzbA7XrodHg1MkUe9dNOg9NHHk+VJqhOb8AmHw1yW8ehi2XIpT5PeCTKD/E+lGJHKL2YAnx6/cGOPmxLkCykG/qkWswixSeR6kev4jkyVt6+8CzFBQFPeLcTilTCgqXmyF61JcN2nvSIhtAeltI5dqjnv+8MpuPTDGTXR5MtSz8V+n7WhH7WYZ5WdqhQryL/AFMO1oOyT1aA+N4bPh5gq4S6Q9SU1+kVwTrLGX2OmYHgwKcTKeypiW7ioJPm8b+alZve+xaMPLzZ8GvQqIH/AFJnuR/qj6Es2c2uBb+I7Pmva/7/AMlGyXCJnaSDq9Teo1+3OOYuUkzQlq9qp27DB96HxjktZzvpmB00iMyec4Gjk/6Q8ca6OnC9GgwU9kAWTpzgoqG0IJeImdlNAA2ofRtYdYdymotrv4QUysZW6K8ThEqHw+DOdaeEZ+XJK5rOUuk6VFQbGH2IkhaWKlMdixtY7wFK4SlBzCYsqsMygRzsOUNqgtWJkJEo5EkuL5i9H02iUqYdU+XUwVjpEwEkJd7kV0N3heVJQl+dXLVAPrpEmrPPniafQw94ANuu0SVPpfbTcQnXjQwLPqMrlzo28Tl4xxQV5AmM4CcX6PnMqeQxBYxfh16mr6wplzm7oNw07smPSO07ibtABqYvxMy7QGpUMgWElW0dzGK5Yi5aaRrMeBhnwiez9PnClKoP4NgZmImow8ostagkElgNSTyABPSA1aCnTHHB+CTsdO91K7KElWeYQ6JadH3NgE3PcCR3jP8AhxjJEuZNBlzJcsEkpJzZU1KmIFtQCbR9d4Vg5EmZMkywAEolqSkBmBzDNsSpQU+tK3hyO2CkU0rt3RWOKkSlktn5XCqh40PC5M9ScyJalpBbMgZtqMK6wv4zgwjFT5QoETZieXZWoD5Rof8AD72hOExGU1lzSEqF2VZJ826jaI5LrRSId7MH306Wh/imJfuBGbwDx9pXiUgC53rQOb/SM/g+ASfxh4ggAS1AlaKhpxpmAtlUHJG77077R8YTLSClL5sw2fskjwLQ+FqMXIlme6HC8alTTMwCSaBwHPN6wj4xx1IQoS1ZlEUILB+ujtGRGMUZXuyWDuFM521fnFEhV03JvRnpEMnynWjn5eggrUo5lOSbn7Vi8Jeh9dYqlqSA5JDdQKPbugmWulHI+fjHnynewSdnpeHBrlHT7/WCwNv2L87QN7+4IoOfUxNM9w1WF+v3hG/AhelYuR39P5iacSlqOQbEF4plnMzC55NrfePFTXcE3Y02gUzW0dxM1KSxep/KH29Ujq1AgZT5X8ftHZepD7nneOzg6fiIfUUIetxW0EJL3eXvOgLiK1y3uH+n0iGHUAB21Npru5Li7xNJbm9vT1g8VZteyMxIRckeYrvEwl3Du127n9d0BY6YpmKgCWISzsCeyesVfilIoSBfR6lq8raatDqCMSlcKlISke7YAumhNTr3mkFpRqAajUfeKPxJUGluopqdC4D0ejVtHZkybR0i5cOKbN0MPK72zcmXiXqUt9fX1jyUVzM+lvO9Ip/qEUV9dzqeUWgEpudqajSMisMjSK/w35iS/JyK03paCcLiPdkMognTQ+RaIMQmlh4mhgY40AJzOH2+bvygIZZH2PpM4kvlDUqkve5rpBRS9lMRvz3jPYbEgg5SWergVYbEcobYSWmb2w6S2l2Iem0Mjpx5b0ex3EZcgD3ywMxLUDBvOx3jqZ8iagLSUKSeW/8AIghK0rJSVZiNwKP3iKsRwRFDmUG1GVyx17MNounZScif/bAGpb5uIhNmSjQpDDmwHgfTQX+FmP8AHTbKD9RAuL4BLml5gBPd9jG15C0f/9k=" class="card-img-custom" style="height: clamp(120px, 20vw, 150px);"></div>
                    <span class="fw-bold text-dark fluid-text text-truncate d-block">Elephant Camp</span>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="leaf-card text-center p-2">
                    <div class="img-wrapper mb-2"><img src="data:image/jpeg;base64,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" class="card-img-custom" style="height: clamp(120px, 20vw, 150px);"></div>
                    <span class="fw-bold text-dark fluid-text text-truncate d-block">Raja's Seat</span>
                </div>
            </div>
        </div>
    </div>

    <div class="container mb-5 pt-4">
        <h2 class="fluid-section-title text-center mb-4">Guest Experiences</h2>
        <div class="row g-4 mb-5 text-start">
            <div class="col-12 col-md-4">
                <div class="leaf-card p-4">
                    <div class="text-warning mb-3 fs-5"><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i></div>
                    <p class="fst-italic mb-3 text-muted fluid-text">"A magical stay amidst nature! The coffee plantation walk was the highlight of our entire trip. Exceptional service."</p>
                    <p class="fw-bold m-0" style="color: var(--brand-green);">- Priya S.</p>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="leaf-card p-4">
                    <div class="text-warning mb-3 fs-5"><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i></div>
                    <p class="fst-italic mb-3 text-muted fluid-text">"The food is authentic and absolutely delicious. Truly the heart of Coorg. The morning mist from the balcony is unreal."</p>
                    <p class="fw-bold m-0" style="color: var(--brand-green);">- Rahul M.</p>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="leaf-card p-4">
                    <div class="text-warning mb-3 fs-5"><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-half"></i></div>
                    <p class="fst-italic mb-3 text-muted fluid-text">"Perfect getaway from city life. Peaceful, very well maintained, and the staff treats you like family."</p>
                    <p class="fw-bold m-0" style="color: var(--brand-green);">- Anjali K.</p>
                </div>
            </div>
        </div>
        <div class="text-center">
            <button class="btn btn-brand-green px-5 py-3 rounded-pill shadow-sm text-uppercase fw-bold" style="letter-spacing: 1px;" data-bs-toggle="modal" data-bs-target="#feedbackModal">Share Your Feedback</button>
        </div>
    </div>

    <div class="modal fade" id="feedbackModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
                <div class="modal-header border-0 pt-4 px-4 pb-0">
                    <h5 class="fw-bold m-0" style="color: var(--brand-green);">Share Your Experience</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <?php if(isset($_SESSION['user_email'])): ?>
                    <form action="save_feedback.php" method="POST">
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-muted">Your Name</label>
                            <input type="text" name="name" class="form-control" value="<?= isset($_SESSION['user_name']) ? htmlspecialchars($_SESSION['user_name']) : '' ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-muted">Rating</label>
                            <select name="rating" class="form-select">
                                <option value="5">⭐⭐⭐⭐⭐ Excellent</option>
                                <option value="4">⭐⭐⭐⭐ Very Good</option>
                                <option value="3">⭐⭐⭐ Average</option>
                            </select>
                        </div>
                        <div class="mb-4">
                            <label class="form-label small fw-bold text-muted">Your Message</label>
                            <textarea name="message" class="form-control" rows="4" placeholder="Tell us about your stay..." required></textarea>
                        </div>
                        <button type="submit" class="btn btn-brand-green w-100 py-3 fw-bold rounded-pill shadow text-uppercase">Submit Feedback</button>
                    </form>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="bi bi-person-lock display-4 text-muted mb-3 d-block"></i>
                            <p class="text-muted mb-4 fluid-text">Please log in or create an account to share your experience with us.</p>
                            <a href="auth.php" class="btn btn-brand-green px-5 py-3 rounded-pill shadow-sm text-decoration-none d-block w-100 fw-bold text-uppercase">Login to Share</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <footer id="contact" class="text-white pt-5 pb-3 scroll-section" style="background-color: var(--brand-green); border-radius: 60px 60px 0 0; margin-top: 40px;">
        <div class="container mt-3">
            <div class="row g-4">
                <div class="col-lg-4">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <img src="images/logo.png" style="height: 40px;">
                        <span class="fw-bold fs-4 text-white">Greenspun</span>
                    </div>
                    <p class="text-white-50 small pe-lg-4 fluid-text">Experience the tranquility of Coorg's lush coffee plantations. We provide a sustainable, authentic nature stay that rejuvenates the soul.</p>
                </div>
                <div class="col-lg-2 col-6">
                    <h6 class="fw-bold mb-4" style="color: var(--brand-orange);">Quick Links</h6>
                    <ul class="list-unstyled small fluid-text">
                        <li class="mb-2"><a href="#home" class="text-white-50 text-decoration-none">About Our Estate</a></li>
                        <li class="mb-2"><a href="#rooms" class="text-white-50 text-decoration-none">Room Categories</a></li>
                    </ul>
                </div>
                <div class="col-lg-3 col-6">
                    <h6 class="fw-bold mb-4" style="color: var(--brand-orange);">Contact Us</h6>
                    <ul class="list-unstyled small fluid-text">
                        <li class="mb-3 d-flex align-items-start gap-2 text-white-50"><i class="bi bi-geo-alt-fill mt-1" style="color: var(--brand-orange);"></i><span>Kalkandur, Somwarpet,<br>Coorg, Karnataka - 571236</span></li>
                        <li class="mb-3 d-flex align-items-center gap-2 text-white-50"><i class="bi bi-telephone-fill" style="color: var(--brand-orange);"></i><span>+91 98765 43210</span></li>
                    </ul>
                </div>
                <div class="col-lg-3">
                    <h6 class="fw-bold mb-4" style="color: var(--brand-orange);">Find Us</h6>
                    <div class="rounded-4 overflow-hidden shadow-sm border border-secondary border-opacity-25" style="height: 150px;">
                        <iframe 
                            src="https://www.google.com/maps/dir/12.3335348,76.6939064/GREENSPUN+NATURE+STAY,+Kalkandur,+Somwarpet,+Karnataka+571236/@12.4689117,75.9329603,10z/data=!3m1!4b1!4m9!4m8!1m1!4e1!1m5!1m1!1s0x3ba51bb54ba57d2b:0x64bf2be1a77a151d!2m2!1d75.8321972!2d12.6226541?hl=en&entry=ttu&g_ep=EgoyMDI2MDMyMy4xIKXMDSoASAFQAw%3D%3D" 
                            width="100%" 
                            height="100%" 
                            style="border:0;" 
                            allowfullscreen="" 
                            loading="lazy">
                        </iframe>
                    </div>
                </div>
            </div>
            <hr class="my-4 opacity-25">
            <div class="text-center"><p class="small text-white-50 mb-0">© 2026 Greenspun Nature Stay. All rights reserved.</p></div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    
    <script>
        // --- SMART NAVBAR LOGIC ---
        const navbar = document.getElementById('mainNavbar');
        const menuToggle = document.getElementById('navbarNav');
        let lastScrollY = window.scrollY;

        window.addEventListener('scroll', () => {
            let currentScrollY = window.scrollY;
            if (menuToggle.classList.contains('show') && Math.abs(currentScrollY - lastScrollY) > 10) {
                bootstrap.Collapse.getInstance(menuToggle).hide();
            }
            if (currentScrollY <= 0) {
                navbar.style.transform = 'translateY(0)';
                lastScrollY = currentScrollY;
                return;
            }
            if (currentScrollY > 100 && !menuToggle.classList.contains('show')) {
                if (currentScrollY > lastScrollY) {
                    navbar.style.transform = 'translateY(-100%)'; 
                } else {
                    navbar.style.transform = 'translateY(0)'; 
                }
            }
            lastScrollY = currentScrollY;
        });

        // --- GUEST LOGIC ---
        let adults = <?= $s_adults ?>; 
        let children = <?= $s_children ?>; 

        function updateGuest(type, change) {
            if (type === 'adults') {
                adults += change;
                if (adults < 1) adults = 1;
                document.getElementById('adultCount').value = adults;
                document.getElementById('hiddenAdults').value = adults;
            } else if (type === 'children') {
                children += change;
                if (children < 0) children = 0;
                if (children > 4) children = 4; 
                document.getElementById('childCount').value = children;
                document.getElementById('hiddenChildren').value = children;
            }
            updateSummaryText();
        }

        function updateSummaryText() {
            let text = `${adults} Adult${adults > 1 ? 's' : ''}`;
            if (children > 0) text += `, ${children} Child${children > 1 ? 'ren' : ''}`;
            document.getElementById('guestSummary').innerText = text;
        }

        function reloadSearch() {
            window.location.href = `index.php?adults=${adults}&children=${children}#home`;
        }

        // --- ROOM-SPECIFIC CALENDAR LOGIC ---
        const roomBookings = <?php echo $room_bookings_json; ?>;
        let currentDisabledDates = [];

        function renderDayInfo(dObj, dStr, fp, dayElem) {
            if (dayElem.querySelector('.avail-badge')) return; 

            if (dayElem.classList.contains('flatpickr-disabled') && dayElem.dateObj < new Date(new Date().setHours(0,0,0,0))) {
                return; 
            }

            const y = dayElem.dateObj.getFullYear();
            const m = String(dayElem.dateObj.getMonth() + 1).padStart(2, '0');
            const d = String(dayElem.dateObj.getDate()).padStart(2, '0');
            const isoDate = `${y}-${m}-${d}`;

            let badge = document.createElement("span");
            
            if (currentDisabledDates.includes(isoDate)) {
                badge.className = "avail-badge booked";
                dayElem.classList.add("booked-date"); 
            } else {
                badge.className = "avail-badge free";
                badge.innerText = "Free";
            }
            dayElem.appendChild(badge);
        }

        const checkoutPicker = flatpickr("#checkout", {
            minDate: new Date().fp_incr(1), 
            dateFormat: "Y-m-d",
            altInput: true,
            altFormat: "D, M j, Y",
            onDayCreate: renderDayInfo
        });

        const checkinPicker = flatpickr("#checkin", {
            minDate: "today",
            dateFormat: "Y-m-d",
            altInput: true,
            altFormat: "D, M j, Y",
            onDayCreate: renderDayInfo,
            onChange: function(selectedDates) {
                if(selectedDates.length > 0) {
                    let minOut = new Date(selectedDates[0]);
                    minOut.setDate(minOut.getDate() + 1); 
                    checkoutPicker.set("minDate", minOut);
                    setTimeout(() => checkoutPicker.open(), 100); 
                }
            }
        });

        function updateRoomCalendar() {
            let opt = document.getElementById('roomSelect');
            if(!opt || !opt.value) return;

            let roomId = opt.value;
            currentDisabledDates = roomBookings[roomId] || [];
            
            checkinPicker.set('disable', currentDisabledDates);
            checkoutPicker.set('disable', currentDisabledDates);
            
            checkinPicker.redraw();
            checkoutPicker.redraw();

            let ciVal = document.getElementById('checkin').value;
            if(ciVal && currentDisabledDates.includes(ciVal)) {
                checkinPicker.clear();
                checkoutPicker.clear();
            }
        }

        // Initialize Calendar with currently selected room on load
        document.addEventListener("DOMContentLoaded", () => { 
            updateRoomCalendar(); 
        });

    </script>
</body>
</html>