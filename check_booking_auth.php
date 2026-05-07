<?php
session_start();

// 1. SAVE SEARCH DATA TO MEMORY
if (isset($_GET['checkin'])) {
    $_SESSION['search_checkin']  = $_GET['checkin'];
    $_SESSION['search_checkout'] = $_GET['checkout'];
    
    // Save new detailed guest data
    $_SESSION['search_adults']   = $_GET['adults'];
    $_SESSION['search_children'] = $_GET['children'];
    $_SESSION['search_infants']  = $_GET['infants'];
    
    // Save child ages if children were selected
    if(isset($_GET['child_ages'])) {
        $_SESSION['search_child_ages'] = $_GET['child_ages']; // This is an Array
    } else {
        $_SESSION['search_child_ages'] = [];
    }
}

// 2. CHECK LOGIN
if (isset($_SESSION['user_email'])) {
    header("Location: booking.php");
    exit();
} else {
    echo "<script>
            alert('Please login or create an account to view available rooms for these dates.');
            window.location.href='auth.php';
          </script>";
    exit();
}
?>