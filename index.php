<?php
session_start();

// If admin is already logged in, send them straight to the dashboard
if(isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true){
    header("Location: manage_rooms.php");
    exit();
}

include "../db.php"; 

$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Grab inputs securely
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = mysqli_real_escape_string($conn, $_POST['password']); 

    // Try to query your admin table (adjust table/column names to match your DB)
    // NOTE: In a live environment, ALWAYS use password_verify() with hashed passwords!
    $query = "SELECT * FROM admin_users WHERE username = '$username' AND password = '$password'";
    
    // Use @ to suppress errors in case the table doesn't exist yet
    $result = @$conn->query($query);

    if ($result && $result->num_rows == 1) {
        // Success: Database Match
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_user'] = $username;
        header("Location: manage_rooms.php");
        exit();
    } else {
        // FAILSAFE: Hardcoded fallback just in case the DB table isn't set up yet.
        // You can remove this block once your database admin table is fully working!
        if ($username === 'admin' && $password === 'admin123') {
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_user'] = $username;
            header("Location: manage_rooms.php");
            exit();
        } else {
            $error = "Invalid Username or Password!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | Greenspun Naturestay</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --brand-green: #1a4a38; 
            --brand-orange: #e67e22; 
            --bg-cream: #faf9f6;
        }
        
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: linear-gradient(135deg, var(--brand-green) 0%, #113326 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .login-card {
            background: white;
            border-radius: 24px;
            box-shadow: 0 20px 50px rgba(0,0,0,0.3);
            overflow: hidden;
            border: none;
            width: 100%;
            max-width: 420px;
        }

        .login-header {
            background-color: var(--bg-cream);
            padding: 30px 20px;
            text-align: center;
            border-bottom: 1px solid rgba(0,0,0,0.05);
        }

        .admin-badge {
            background-color: rgba(230, 126, 34, 0.15);
            color: var(--brand-orange);
            font-size: 0.75rem;
            font-weight: 800;
            padding: 6px 12px;
            border-radius: 50px;
            letter-spacing: 1px;
            text-transform: uppercase;
            display: inline-block;
            margin-bottom: 15px;
        }

        .form-control {
            padding: 12px 15px;
            border-radius: 12px;
            border: 1px solid #dee2e6;
            transition: all 0.3s;
        }

        .form-control:focus {
            border-color: var(--brand-green);
            box-shadow: 0 0 0 4px rgba(26, 74, 56, 0.1);
        }

        .form-label {
            font-size: 0.85rem;
            font-weight: 600;
            color: #6c757d;
        }

        .btn-login {
            background-color: var(--brand-green);
            color: white;
            font-weight: 700;
            padding: 14px;
            border-radius: 12px;
            border: none;
            width: 100%;
            transition: 0.3s;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .btn-login:hover {
            background-color: var(--brand-orange);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(230, 126, 34, 0.3);
        }
    </style>
</head>
<body>

    <div class="container px-3">
        <div class="row justify-content-center">
            <div class="login-card p-0">
                
                <div class="login-header">
                    <span class="admin-badge"><i class="bi bi-shield-lock-fill me-1"></i> Secure Portal</span>
                    <h3 class="fw-bold mb-0" style="color: var(--brand-green);">Greenspun Admin</h3>
                </div>

                <div class="p-4 p-md-5">
                    <?php if($error != ""): ?>
                        <div class="alert alert-danger border-0 bg-danger bg-opacity-10 text-danger fw-bold text-center rounded-3 mb-4" role="alert">
                            <i class="bi bi-exclamation-octagon-fill me-2"></i> <?= $error ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <div class="mb-4">
                            <label class="form-label">Username / Email</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-person-fill"></i></span>
                                <input type="text" name="username" class="form-control border-start-0 ps-0" placeholder="Enter admin username" required>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label">Password</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-key-fill"></i></span>
                                <input type="password" name="password" class="form-control border-start-0 ps-0" placeholder="Enter password" required>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <div class="form-check">
                                <input class="form-check-input shadow-none" type="checkbox" id="rememberMe">
                                <label class="form-check-label small text-muted fw-bold" for="rememberMe">Remember me</label>
                            </div>
                            <a href="#" class="small text-decoration-none fw-bold" style="color: var(--brand-orange);">Need help?</a>
                        </div>

                        <button type="submit" class="btn btn-login shadow-sm">
                            Authorize Access <i class="bi bi-arrow-right ms-2"></i>
                        </button>
                    </form>
                </div>
                
            </div>
        </div>
        
        <div class="text-center mt-4">
            <p class="text-white-50 small mb-0"><i class="bi bi-c-circle"></i> 2026 Greenspun Naturestay. All rights reserved.</p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>