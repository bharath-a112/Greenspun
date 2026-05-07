<?php

include "db.php";

$first = $_POST['first_name'];
$last = $_POST['last_name'];
$phone = $_POST['phone'];
$email = $_POST['email'];

$password = $_POST['password'];
$confirm_password = $_POST['confirm_password'];

$terms = isset($_POST['terms']) ? 1 : 0;


/* CHECK TERMS */

if($terms == 0){
    echo "<script>
    alert('Please accept Terms & Conditions');
    window.history.back();
    </script>";
    exit;
}


/* PASSWORD MATCH */

if($password != $confirm_password){
    echo "<script>
    alert('Passwords do not match');
    window.history.back();
    </script>";
    exit;
}


/* CHECK DUPLICATE USER */

$check = "SELECT id FROM users WHERE phone='$phone' OR email='$email'";
$result = mysqli_query($conn,$check);

if(mysqli_num_rows($result) > 0){

    echo "<script>
    alert('Account already exists. Please login.');
    window.location.href='registration.php';
    </script>";
    exit;

}


/* HASH PASSWORD */

$hash = password_hash($password, PASSWORD_DEFAULT);


/* INSERT USER */

$sql = "INSERT INTO users
(first_name,last_name,phone,email,password,terms_accepted,terms_accepted_at)
VALUES
('$first','$last','$phone','$email','$hash','$terms',NOW())";

if(mysqli_query($conn,$sql)){

    echo "<script>
    alert('Registration successful. Please login.');
    window.location.href='registration.php';
    </script>";

}else{

    echo "<script>
    alert('Something went wrong. Please try again.');
    window.history.back();
    </script>";

}

?>