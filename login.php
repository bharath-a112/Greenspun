<?php

include "db.php";
session_start();

$phone = $_POST['phone'];

/* PASSWORD LOGIN */

if(isset($_POST['password']) && $_POST['password'] != ""){

    $password = $_POST['password'];

    $sql = "SELECT * FROM users WHERE phone='$phone'";
    $result = mysqli_query($conn,$sql);

    if(mysqli_num_rows($result) == 1){

        $row = mysqli_fetch_assoc($result);

        if(password_verify($password,$row['password'])){

            $_SESSION['user_id'] = $row['id'];
            $_SESSION['user_name'] = $row['first_name'];

            header("Location: dashboard.php");

        }else{
            echo "<script>
    alert('Invalid Password');
    window.history.back();
    </script>";

        }

    }else{
        echo "User not found";
    }

}

/* OTP LOGIN */

else if(isset($_POST['otp']) && $_POST['otp'] != ""){

    $otp = $_POST['otp'];

    /* Example OTP verification */

    if($otp == $_SESSION['otp']){

        $sql = "SELECT * FROM users WHERE phone='$phone'";
        $result = mysqli_query($conn,$sql);

        $row = mysqli_fetch_assoc($result);

        $_SESSION['user_id'] = $row['id'];
        $_SESSION['user_name'] = $row['first_name'];

        header("Location: dashboard.php");

    }else{

        echo "Invalid OTP";

    }

}

?>