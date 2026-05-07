<?php 
// Start the session to check if the user is logged in
if (session_status() === PHP_SESSION_NONE) {
    session_start(); 
}
include "db.php"; 
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Greenspun Nature Stay | Coorg</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --brand-green: #22422c;
            --brand-gold: #cfa04e;
            --brand-cream: #f5f1e7;
            --brand-beige: #efe8d8;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            background-color: var(--brand-cream);
            font-family: 'Montserrat', sans-serif;
            color: #333;
        }

        .text-brand-green { color: var(--brand-green); }
        .text-brand-gold { color: var(--brand-gold); }
        .bg-brand-green { background-color: var(--brand-green); }
        .bg-brand-gold { background-color: var(--brand-gold); }

        .btn-brand-green {
            background-color: var(--brand-green);
            color: white;
            font-weight: 600;
            border: none;
            transition: 0.3s;
        }

        .btn-brand-green:hover {
            background-color: #172d1e;
            color: white;
        }

        .nav-link:hover {
            color: var(--brand-gold) !important;
        }

        .navbar-logo {
            height: 60px;
            object-fit: contain;
        }

        /* Profile Specific Styles */
        .nav-profile-img {
            width: 40px;
            height: 40px;
            object-fit: cover;
            border-radius: 50%;
            border: 2px solid var(--brand-gold);
        }
        
        .profile-dropdown .dropdown-toggle::after {
            display: none; /* Hide the default bootstrap arrow */
        }

        .dropdown-menu {
            border-radius: 12px;
            border: none;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
    </style>
</head>

<body id="home">

<nav class="navbar navbar-expand-lg bg-white py-2 sticky-top shadow-sm">
    <div class="container">
        <a class="navbar-brand" href="index.php">
            <img src="" class="navbar-logo"> GreenSpun
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
            <ul class="navbar-nav align-items-center gap-3">
                <li class="nav-item"><a class="nav-link text-dark" href="index.php#home">Home</a></li>
                <li class="nav-item"><a class="nav-link text-dark" href="index.php#rooms">Rooms</a></li>
                <li class="nav-item"><a class="nav-link text-dark" href="index.php#dining">Dining</a></li>
                <li class="nav-item"><a class="nav-link text-dark" href="index.php#experiences">Experiences</a></li>
                <li class="nav-item"><a class="nav-link text-dark" href="#contact">Contact</a></li>

                <?php if(isset($_SESSION['user_email'])): 
                    $email = $_SESSION['user_email'];
                    $user_res = $conn->query("SELECT profile_pic, first_name FROM users WHERE email = '$email'");
                    $user_data = $user_res->fetch_assoc();
                    $img = !empty($user_data['profile_pic']) ? "uploads/".$user_data['profile_pic'] : "images/default-avatar.png";
                ?>
                    <li class="nav-item dropdown profile-dropdown ms-lg-2">
                        <a class="nav-link dropdown-toggle p-0" href="#" id="profileMenu" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <img src="<?= $img ?>" class="nav-profile-img" onerror="this.src='https://cdn-icons-png.flaticon.com/512/149/149071.png'">
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end mt-2" aria-labelledby="profileMenu">
                            <li class="px-3 py-2 small fw-bold text-muted border-bottom mb-2">
                                Hi, <?= htmlspecialchars($user_data['first_name']) ?>
                            </li>
                            <li><a class="dropdown-item" href="user_profile.php"><i class="bi bi-person me-2"></i> My Profile</a></li>
                            <li><a class="dropdown-item" href="user_profile.php"><i class="bi bi-calendar-check me-2"></i> My Bookings</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i> Logout</a></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link text-dark fw-600" href="auth.php">Login</a>
                    </li>
                <?php endif; ?>

                <li class="nav-item ms-lg-2">
                    <a href="check_booking_auth.php" class="btn btn-brand-green px-4 py-2 rounded-1">Book Now</a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>