<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Greenspun Nature Stay</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

</head>

<body class="bg-light">

<div class="container mt-5">

<div class="text-center mb-4">
<h2 class="fw-bold">Greenspun Nature Stay</h2>
</div>

<div class="row g-4">

<!-- SIGNUP CARD -->

<div class="col-md-8">

<div class="card shadow">

<div class="row g-0">

<!-- PHOTO -->

<div class="col-md-5">

<img src="https://images.unsplash.com/photo-1571896349842-33c89424de2d"
class="img-fluid h-100 rounded-start">

</div>

<!-- SIGNUP FORM -->

<div class="col-md-7 p-4">

<h4 class="mb-3 text-center">Sign Up</h4>

<form action="signup.php" method="POST">

<div class="row">

<div class="col">
<input type="text" name="first_name" class="form-control mb-2" placeholder="First Name" required>
</div>

<div class="col">
<input type="text" name="last_name" class="form-control mb-2" placeholder="Last Name" required>
</div>

</div>

<input type="text" name="phone" id="phone" class="form-control mb-2" placeholder="Mobile Number" required>

<button type="button" class="btn btn-outline-primary btn-sm mb-2" onclick="showOTP()">
Verify Number
</button>

<div id="otpBox" style="display:none;">
<input type="text" name="otp" class="form-control mb-2" placeholder="Enter OTP">
</div><input type="email" name="email" class="form-control mb-2" placeholder="Email" required>

<input type="password" name="password" class="form-control mb-2" placeholder="Password" required>

<input type="password" name="confirm_password" class="form-control mb-2" placeholder="Confirm Password" required>


<div class="form-check mb-3">

<input class="form-check-input" type="checkbox" name="terms" required>

<label class="form-check-label">
I agree to Terms & Conditions
</label>

</div>

<button type="submit" class="btn btn-success w-100">
Create Account
</button>

</form>

</div>

</div>

</div>

</div>


<!-- LOGIN CARD -->

<div class="col-md-4">

<div class="card shadow p-4">

<h4 class="text-center mb-3">Login</h4>

<form action="login.php" method="POST">

<input type="text" name="phone" class="form-control mb-3" placeholder="Mobile Number" required>

<input type="password" name="password" id="passwordLogin" class="form-control mb-2" placeholder="Password">

<div class="text-center mb-2">
OR
</div>

<button type="button" class="btn btn-outline-primary btn-sm w-100 mb-2" onclick="showLoginOTP()">
Login with OTP
</button>

<div id="loginOTP" style="display:none;">

<input type="text" name="otp" class="form-control mb-2" placeholder="Enter OTP">

</div>

<button type="submit" class="btn btn-primary w-100">
Sign In
</button>

</form>

</div>

</div>

</div>

</div>

<script>

function showLoginOTP(){
document.getElementById("loginOTP").style.display="block";
document.getElementById("passwordLogin").style.display="none";

}function showOTP(){
document.getElementById("otpBox").style.display="block";
}

</script>

</body>
</html>