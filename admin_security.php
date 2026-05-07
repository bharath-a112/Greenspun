<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if the admin session is NOT set or NOT true
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    // Kick them back to the login page
    header("Location: index.php"); 
    exit();
}
?>