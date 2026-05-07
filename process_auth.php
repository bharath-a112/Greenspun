<?php
include "db.php";
session_start();

// Ensure action is set
if (!isset($_POST['action'])) {
    header("Location: auth.php");
    exit();
}

$action = $_POST['action'];

// --- SIGNUP LOGIC ---
if ($action == 'signup') {
    // Sanitize inputs to prevent SQL Injection
    $fname = mysqli_real_escape_string($conn, $_POST['first_name']);
    $lname = mysqli_real_escape_string($conn, $_POST['last_name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $pass  = password_hash($_POST['password'], PASSWORD_DEFAULT); // Hash the password

    // 1. Check if Phone or Email already exists to avoid Fatal Errors
    $checkUser = $conn->query("SELECT * FROM users WHERE phone='$phone' OR email='$email'");
    
    if ($checkUser->num_rows > 0) {
        echo "<script>
                alert('This Phone Number or Email is already registered. Please login.');
                window.location.href='auth.php';
              </script>";
        exit();
    } else {
        // 2. Insert new user
        $sql = "INSERT INTO users (first_name, last_name, email, phone, password) 
                VALUES ('$fname', '$lname', '$email', '$phone', '$pass')";
        
        if ($conn->query($sql)) {
            $_SESSION['user_email'] = $email;
            $_SESSION['user_name'] = $fname;
            header("Location: user_profile.php");
            exit();
        } else {
            echo "Error: " . $conn->error;
        }
    }
}

// --- LOGIN LOGIC ---
if ($action == 'login') {
    $login_id = mysqli_real_escape_string($conn, $_POST['login_id']);
    $password = $_POST['password'];

    // Search by email OR phone
    $res = $conn->query("SELECT * FROM users WHERE email='$login_id' OR phone='$login_id'");
    
    if ($res->num_rows > 0) {
        $user = $res->fetch_assoc();
        
        // Verify the hashed password
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_name'] = $user['first_name'];
            
            // Success! Send to profile
            header("Location: user_profile.php");
            exit();
        } else {
            // Password wrong
            echo "<script>alert('Invalid Password. Please try again.'); window.location.href='auth.php';</script>";
        }
    } else {
        // User not found
        echo "<script>alert('No account found with that Email/Phone.'); window.location.href='auth.php';</script>";
    }
}
?>