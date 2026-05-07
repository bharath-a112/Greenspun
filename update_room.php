<?php
include "../db.php";
include "admin_security.php";

if (isset($_POST['edit_id'])) {
    $id = (int)$_POST['edit_id'];
    
    // Sanitize inputs
    $name = mysqli_real_escape_string($conn, $_POST['room_name']);
    $number = mysqli_real_escape_string($conn, $_POST['room_number']);
    $type = mysqli_real_escape_string($conn, $_POST['type']);
    $price = (float)$_POST['price'];
    $max_adults = (int)$_POST['max_adults'];
    $max_children = (int)$_POST['max_children'];
    $washrooms = (int)$_POST['washrooms'];
    $dressing_rooms = (int)$_POST['dressing_rooms'];
    $sitouts = (int)$_POST['sitouts'];
    $description = mysqli_real_escape_string($conn, $_POST['description']);

    // Update query
    $sql = "UPDATE rooms SET 
                room_name = '$name', 
                room_number = '$number', 
                type = '$type', 
                price = '$price', 
                max_adults = '$max_adults', 
                max_children = '$max_children', 
                washrooms = '$washrooms', 
                dressing_rooms = '$dressing_rooms', 
                sitouts = '$sitouts', 
                description = '$description' 
            WHERE id = $id";

    if ($conn->query($sql) === TRUE) {
        echo "success";
    } else {
        echo "Database Error: " . $conn->error;
    }
} else {
    echo "Invalid request.";
}
?>