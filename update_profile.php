<?php
include "db.php";
session_start();

if (!isset($_SESSION['user_email'])) {
    header("Location: auth.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_SESSION['user_email'];
    $fname = mysqli_real_escape_string($conn, $_POST['first_name']);
    $lname = mysqli_real_escape_string($conn, $_POST['last_name']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    
    // Start building the query
    $update_fields = "first_name='$fname', last_name='$lname', phone='$phone'";

    // Handle Profile Picture Upload
    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] == 0) {
        $target_dir = "uploads/";
        
        // Create folder if it doesn't exist
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        $file_extension = pathinfo($_FILES["profile_pic"]["name"], PATHINFO_EXTENSION);
        $new_filename = "user_" . time() . "." . $file_extension;
        $target_file = $target_dir . $new_filename;

        if (move_uploaded_file($_FILES["profile_pic"]["tmp_name"], $target_file)) {
            $update_fields .= ", profile_pic='$new_filename'";
        }
    }

    $sql = "UPDATE users SET $update_fields WHERE email='$email'";

    if ($conn->query($sql)) {
        $_SESSION['user_name'] = $fname; // Update session name
        echo "<script>alert('Profile updated successfully!'); window.location.href='user_profile.php';</script>";
    } else {
        echo "Database Error: " . $conn->error;
    }
}
?>