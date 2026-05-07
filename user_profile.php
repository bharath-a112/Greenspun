<?php 
include "db.php"; 
session_start();

// 1. SECURITY: Redirect to login if not authenticated
if(!isset($_SESSION['user_email'])){
    header("Location: auth.php");
    exit();
}

$user_email = $_SESSION['user_email']; 

// 2. FETCH USER DETAILS
$user_q = $conn->query("SELECT * FROM users WHERE email = '$user_email'");
$u_data = $user_q->fetch_assoc();
$user_name = $u_data['first_name'] ?? 'Guest';

// 3. FETCH SUMMARY STATS
$stats_q = $conn->query("SELECT 
    COUNT(*) as total_bookings, 
    SUM(total_price) as total_spent 
    FROM bookings 
    WHERE email = '$user_email' AND status != 'Cancelled'");
$user_stats = ($stats_q) ? $stats_q->fetch_assoc() : ['total_bookings' => 0, 'total_spent' => 0];

// 4. Determine Profile Image (Root Uploads folder)
$profile_img = !empty($u_data['profile_pic']) ? "uploads/" . $u_data['profile_pic'] : "images/default-avatar.png"; 
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | GREENSPUN</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;600;800&display=swap" rel="stylesheet">

    <style>
        :root { --forest: #1a3a32; --accent: #198754; --bg: #f8faf9; }
        body { background-color: var(--bg); font-family: 'Plus Jakarta Sans', sans-serif; color: #333; }
        
        /* Sidebar */
        .sidebar { width: 280px; height: 100vh; background: white; position: fixed; border-right: 1px solid #eee; z-index: 100; transition: 0.3s; }
        .sidebar-logo { padding: 30px; text-align: center; border-bottom: 1px solid #f4f4f4; }
        .nav-link { color: #666; padding: 12px 25px; margin: 5px 15px; border-radius: 12px; transition: 0.3s; font-weight: 500; }
        .nav-link:hover { background: #f0f4f2; color: var(--forest); }
        .nav-link.active { background: var(--forest); color: white !important; }
        
        /* Main Layout */
        .main-content { margin-left: 280px; padding: 40px; min-height: 100vh; }
        .profile-header { background: var(--forest); color: white; border-radius: 24px; padding: 45px; margin-bottom: 40px; position: relative; overflow: hidden; }
        
        /* Booking Cards */
        .booking-card { border: none; border-radius: 20px; background: white; box-shadow: 0 10px 30px rgba(0,0,0,0.03); margin-bottom: 20px; transition: 0.3s; border: 1px solid transparent; }
        .booking-card:hover { transform: translateY(-5px); border-color: #e0e0e0; }
        .room-thumb { height: 120px; width: 100%; object-fit: cover; border-radius: 15px; }
        
        .status-badge { font-size: 0.7rem; padding: 6px 14px; border-radius: 50px; font-weight: 700; text-transform: uppercase; }
        .status-Confirmed { background: #e8f5e9; color: #2e7d32; }
        .status-Pending { background: #fff8e1; color: #f9a825; }
        .status-Cancelled { background: #ffebee; color: #c62828; }

        .profile-pic-main { width: 100px; height: 100px; object-fit: cover; border-radius: 50%; border: 4px solid white; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }

        @media (max-width: 992px) { .sidebar { transform: translateX(-100%); } .main-content { margin-left: 0; padding: 20px; } }
    </style>
</head>
<body>

<div class="sidebar d-flex flex-column shadow-sm">
    <div class="sidebar-logo">
        <h4 class="fw-bold text-success mb-0">GREENSPUN</h4>
        <small class="text-muted text-uppercase tracking-widest" style="font-size: 0.6rem;">Naturestay Resort</small>
    </div>
    
    <nav class="nav flex-column mt-4 flex-grow-1">
        <a href="user_profile.php" class="nav-link active"><i class="bi bi-grid-1x2-fill me-2"></i> My Dashboard</a>
        <a href="index.php" class="nav-link"><i class="bi bi-house me-2"></i> Back to Home</a>
        <a href="booking.php" class="nav-link"><i class="bi bi-plus-circle me-2"></i> New Booking</a>
        <a href="#" class="nav-link" data-bs-toggle="modal" data-bs-target="#editProfileModal"><i class="bi bi-pencil-square me-2"></i> Edit Profile</a>
    </nav>

    <div class="p-4 border-top">
        <a href="logout.php" class="nav-link text-danger m-0 p-0"><i class="bi bi-box-arrow-right me-2"></i> Sign Out</a>
    </div>
</div>

<div class="main-content">
    
    <div class="profile-header shadow-lg">
        <div class="row align-items-center">
            <div class="col-md-8 d-flex align-items-center">
                <img src="<?= $profile_img ?>" class="profile-pic-main me-4" onerror="this.src='images/logo.png';">
                <div>
                    <h1 class="fw-bold mb-1">Hello, <?= htmlspecialchars($user_name) ?>!</h1>
                    <p class="opacity-75 mb-0">Your personal sanctuary dashboard.</p>
                </div>
            </div>
            <div class="col-md-4 text-md-end d-none d-md-block border-start border-white border-opacity-25">
                <div class="h2 fw-bold mb-0"><?= $user_stats['total_bookings'] ?? 0 ?></div>
                <small class="opacity-75 text-uppercase fw-bold" style="font-size: 0.7rem;">Stays Completed</small>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <h4 class="fw-bold mb-4">Reservation History</h4>
            
            <?php
            $query = "SELECT b.*, r.room_name, r.image, r.room_number 
                      FROM bookings b 
                      JOIN rooms r ON b.room_id = r.id 
                      WHERE b.email = '$user_email' 
                      ORDER BY b.id DESC";
            $q = $conn->query($query);
            
            if($q && $q->num_rows > 0):
                while($row = $q->fetch_assoc()):
                    // ROOM IMAGE: Shared root folder
                    $room_img_src = "uploads/" . $row['image']; 
            ?>
            <div class="card booking-card p-3 border-0">
                <div class="row align-items-center">
                    <div class="col-md-3">
                        <img src="<?= $room_img_src ?>" class="room-thumb" onerror="this.src='images/logo.png';">
                    </div>
                    <div class="col-md-5">
                        <span class="status-badge status-<?= $row['status'] ?> mb-2 d-inline-block"><?= $row['status'] ?></span>
                        <h6 class="fw-bold mb-1 text-dark"><?= $row['room_name'] ?> <small class="text-muted">#<?= $row['room_number'] ?></small></h6>
                        <div class="small text-muted mb-1"><i class="bi bi-calendar3 me-2"></i><?= date('d M Y', strtotime($row['checkin'])) ?></div>
                        <div class="small text-muted"><i class="bi bi-people me-2"></i><?= $row['guests'] ?> Guests</div>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <div class="fw-bold text-success fs-4 mb-2">₹<?= number_format($row['total_price']) ?></div>
                        <a href="view_invoice.php?id=<?= $row['id'] ?>" target="_blank" class="btn btn-sm btn-dark rounded-pill px-4">Invoice</a>
                    </div>
                </div>
            </div>
            <?php endwhile; else: ?>
                <div class="text-center py-5 bg-white rounded-4 border">
                    <p class="text-muted">No bookings found under this account.</p>
                    <a href="booking.php" class="btn btn-success rounded-pill px-4">Book Now</a>
                </div>
            <?php endif; ?>
        </div>

        <div class="col-lg-4">
            <h4 class="fw-bold mb-4">Account Summary</h4>
            <div class="card p-4 shadow-sm border-0 rounded-4 bg-white text-center">
                <h5 class="fw-bold mb-1"><?= htmlspecialchars($user_name) ?></h5>
                <p class="small text-muted mb-4"><?= $user_email ?></p>
                <hr class="opacity-25 mb-4">
                <button class="btn btn-light w-100 mb-2 py-2 text-start rounded-3 border-0" data-bs-toggle="modal" data-bs-target="#editProfileModal">
                    <i class="bi bi-pencil-square me-2 text-primary"></i> Edit Profile & Photo
                </button>
                <button class="btn btn-light w-100 py-2 text-start rounded-3 border-0 text-danger" onclick="location.href='logout.php'">
                    <i class="bi bi-box-arrow-right me-2"></i> Sign Out
                </button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="editProfileModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 24px;">
            <div class="modal-header border-0 pt-4 px-4 pb-0">
                <h5 class="fw-bold m-0">Update Information</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <form action="update_profile.php" method="POST" enctype="multipart/form-data">
                    <div class="mb-3 text-center">
                        <img src="<?= $profile_img ?>" class="profile-pic-main mb-2" onerror="this.src='images/logo.png';">
                        <label class="d-block small text-muted mb-2">Change Profile Photo</label>
                        <input type="file" name="profile_pic" class="form-control form-control-sm">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted text-uppercase">First Name</label>
                        <input type="text" name="first_name" class="form-control" value="<?= htmlspecialchars($u_data['first_name']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted text-uppercase">Last Name</label>
                        <input type="text" name="last_name" class="form-control" value="<?= htmlspecialchars($u_data['last_name']) ?>" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label small fw-bold text-muted text-uppercase">Phone</label>
                        <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($u_data['phone']) ?>" required>
                    </div>
                    <button type="submit" class="btn btn-success w-100 py-3 fw-bold rounded-3 shadow">SAVE ALL CHANGES</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>