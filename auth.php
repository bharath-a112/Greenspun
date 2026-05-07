<?php include "db.php";
if(isset($_SESSION['auth_error'])) {
    echo '<div class="alert alert-warning text-center rounded-4 mb-4">
            <i class="bi bi-lock-fill"></i> ' . $_SESSION['auth_error'] . '
          </div>';
    unset($_SESSION['auth_error']); // Clear message after showing
}
 ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login & Signup | GREENSPUN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;700&display=swap" rel="stylesheet">
    <style>
        :root { --forest: #1a3a32; --accent: #198754; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #f0f4f2; }
        .auth-card { border: none; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); overflow: hidden; }
        .btn-forest { background: var(--forest); color: white; border-radius: 10px; transition: 0.3s; }
        .btn-forest:hover { background: #122b25; color: white; transform: translateY(-2px); }
        .form-control { border-radius: 10px; padding: 12px; border: 1px solid #ddd; }
        .side-img { object-fit: cover; height: 100%; min-height: 400px; }
    </style>
</head>
<body>

<div class="container py-5">
    <div class="text-center mb-5">
        <h2 class="fw-800 text-success">🌿 GREENSPUN</h2>
        <small class="text-muted tracking-widest text-uppercase">Naturestay Resort Portal</small>
    </div>

    <div class="row g-4 justify-content-center">
        <div class="col-lg-8">
            <div class="card auth-card bg-white">
                <div class="row g-0">
                    <div class="col-md-5 d-none d-md-block">
                        <img src="https://images.unsplash.com/photo-1571896349842-33c89424de2d" class="side-img w-100">
                    </div>
                    <div class="col-md-7 p-4 p-lg-5">
                        <h4 class="fw-bold mb-4">Create Account</h4>
                        <form action="process_auth.php" method="POST">
                            <input type="hidden" name="action" value="signup">
                            <div class="row g-2 mb-3">
                                <div class="col"><input type="text" name="first_name" class="form-control" placeholder="First Name" required></div>
                                <div class="col"><input type="text" name="last_name" class="form-control" placeholder="Last Name" required></div>
                            </div>
                            <input type="email" name="email" class="form-control mb-3" placeholder="Email Address" required>
                            <input type="text" name="phone" class="form-control mb-3" placeholder="Mobile Number" required>
                            
                            <div class="row g-2 mb-3">
                                <div class="col"><input type="password" name="password" class="form-control" placeholder="Password" required></div>
                                <div class="col"><input type="password" name="confirm_password" class="form-control" placeholder="Confirm" required></div>
                            </div>

                            <div class="form-check mb-4 small">
                                <input class="form-check-input" type="checkbox" required>
                                <label class="form-check-label text-muted">I agree to the Terms & Privacy Policy</label>
                            </div>
                            <button type="submit" class="btn btn-forest w-100 py-2 fw-bold">REGISTER NOW</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card auth-card p-4 p-lg-5 bg-white h-100">
                <h4 class="fw-bold mb-4">Sign In</h4>
                <form action="process_auth.php" method="POST">
                    <input type="hidden" name="action" value="login">
                    <div class="mb-3">
                        <label class="small fw-bold text-muted">PHONE OR EMAIL</label>
                        <input type="text" name="login_id" class="form-control" placeholder="Enter details" required>
                    </div>
                    <div class="mb-4">
                        <label class="small fw-bold text-muted">PASSWORD</label>
                        <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                    </div>
                    <button type="submit" class="btn btn-success w-100 py-2 fw-bold rounded-3">LOGIN</button>
                    
                    <div class="text-center my-3 text-muted small">OR</div>
                    
                    <button type="button" class="btn btn-outline-dark w-100 py-2 small" onclick="alert('OTP Sent to your mobile!')">
                        LOGIN WITH OTP
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

</body>
</html>