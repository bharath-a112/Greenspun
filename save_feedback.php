<?php
include "db.php";
session_start();

// 1. STRICT SECURITY: Block anyone who is not logged in
if (!isset($_SESSION['user_email'])) {
    // Kick them out to the login page
    header("Location: auth.php");
    exit();
}

// Check if the form was submitted via POST
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // 2. Sanitize inputs
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $rating = intval($_POST['rating']); 
    $message = mysqli_real_escape_string($conn, $_POST['message']);
    
    // We already know they are logged in, so we grab their email securely from the session
    $email = $_SESSION['user_email'];

    // 3. Insert into the database
    $sql = "INSERT INTO feedback (name, email, rating, message) 
            VALUES ('$name', '$email', '$rating', '$message')";

    if ($conn->query($sql)) {
        echo "<script>
                alert('Thank you for your feedback! We truly appreciate it.');
                window.location.href='index.php#experiences';
              </script>";
    } else {
        echo "<script>
                alert('Oops! Something went wrong: " . $conn->error . "');
                window.location.href='index.php';
              </script>";
    }
} else {
    header("Location: index.php");
    exit();
}
?>