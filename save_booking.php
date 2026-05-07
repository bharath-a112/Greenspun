<?php
session_start();
include "db.php";

// Ensure user is logged in
if (!isset($_SESSION['user_email'])) {
    die("Error: You must be logged in to book.");
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // 1. Grab the Session Email
    $email = $_SESSION['user_email'];

    // 2. Sanitize Main Booking Inputs
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $room_id = (int)$_POST['room_id'];
    $checkin = mysqli_real_escape_string($conn, $_POST['checkin']);
    $checkout = mysqli_real_escape_string($conn, $_POST['checkout']);
    $adults = (int)$_POST['adults'];
    $children = (int)$_POST['children'];
    $infants = (int)$_POST['infants'];
    
    // Calculate your existing 'guests' column
    $guests = $adults + $children;

    $total_price = (float)$_POST['total_price'];
    $payment_status = mysqli_real_escape_string($conn, $_POST['payment_status']);
    $coupon_code = mysqli_real_escape_string($conn, $_POST['coupon_code'] ?? '');
    $discount_amount = (float)($_POST['discount_amount'] ?? 0);
    $govt_id_number = mysqli_real_escape_string($conn, $_POST['govt_id_number']);

    // 3. Handle Govt ID File Upload
    $govt_id_file_name = "";
    if (isset($_FILES['govt_id_file']) && $_FILES['govt_id_file']['error'] == 0) {
        $allowed_ext = ['jpg', 'jpeg', 'png', 'pdf'];
        $file_name = $_FILES['govt_id_file']['name'];
        $file_tmp = $_FILES['govt_id_file']['tmp_name'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        if (in_array($file_ext, $allowed_ext)) {
            // Create a unique file name
            $new_file_name = "ID_" . time() . "_" . rand(1000, 9999) . "." . $file_ext;
            $upload_path = "uploads/" . $new_file_name;
            
            if (!is_dir('uploads')) { mkdir('uploads', 0777, true); }

            if (move_uploaded_file($file_tmp, $upload_path)) {
                $govt_id_file_name = $new_file_name;
            } else {
                die("Error: Failed to upload Govt ID file.");
            }
        } else {
            die("Error: Invalid file format for Govt ID. Only JPG, PNG, and PDF allowed.");
        }
    } else {
        die("Error: Govt ID file is required.");
    }

    // 4. Insert Main Booking Record (Matching your exact columns)
    $sql_booking = "INSERT INTO bookings 
        (name, email, checkin, checkout, guests, room_id, adults, children, infants, total_price, coupon_code, discount_amount, status, payment_status, govt_id_number, govt_id_file) 
        VALUES 
        ('$name', '$email', '$checkin', '$checkout', '$guests', '$room_id', '$adults', '$children', '$infants', '$total_price', '$coupon_code', '$discount_amount', 'Confirmed', '$payment_status', '$govt_id_number', '$govt_id_file_name')";

    if ($conn->query($sql_booking) === TRUE) {
        // Get the ID of the booking we just created
        $booking_id = $conn->insert_id; 

        // 5. Insert Individual Adult Guests
        if (isset($_POST['guest_adult_name'])) {
            $adult_names = $_POST['guest_adult_name'];
            $adult_ages = $_POST['guest_adult_age'];
            $adult_genders = $_POST['guest_adult_gender'];

            for ($i = 0; $i < count($adult_names); $i++) {
                $g_name = mysqli_real_escape_string($conn, $adult_names[$i]);
                $g_age = (int)$adult_ages[$i];
                $g_gender = mysqli_real_escape_string($conn, $adult_genders[$i]);

                if (!empty($g_name)) {
                    $conn->query("INSERT INTO booking_guests (booking_id, guest_type, name, age, gender) VALUES ('$booking_id', 'Adult', '$g_name', '$g_age', '$g_gender')");
                }
            }
        }

        // 6. Insert Individual Child Guests
        if (isset($_POST['guest_child_name'])) {
            $child_names = $_POST['guest_child_name'];
            $child_ages = $_POST['guest_child_age'];
            $child_genders = $_POST['guest_child_gender'];

            for ($i = 0; $i < count($child_names); $i++) {
                $c_name = mysqli_real_escape_string($conn, $child_names[$i]);
                $c_age = (int)$child_ages[$i];
                $c_gender = mysqli_real_escape_string($conn, $child_genders[$i]);

                if (!empty($c_name)) {
                    $conn->query("INSERT INTO booking_guests (booking_id, guest_type, name, age, gender) VALUES ('$booking_id', 'Child', '$c_name', '$c_age', '$c_gender')");
                }
            }
        }

        // 7. Clear search sessions
        unset($_SESSION['search_checkin']);
        unset($_SESSION['search_checkout']);
        unset($_SESSION['search_adults']);
        unset($_SESSION['search_children']);
        unset($_SESSION['search_infants']);

        // 8. Success! Redirect to the user's dashboard
        echo "<script>
            window.location.href = 'user_profile.php?booking=success';
        </script>";
        exit();

    } else {
        echo "Database Error: " . $conn->error;
    }
} else {
    echo "Invalid Request.";
}
?>