<?php
session_start();

// If user is already logged in, go straight to booking
if (isset($_SESSION['user_email'])) {
    header("Location: booking.php");
} else {
    // If not logged in, save a message to show on the login page
    $_SESSION['auth_msg'] = "Please Login or Sign Up to book your stay at Greenspun.";
    header("Location: auth.php");
}
exit();
?>