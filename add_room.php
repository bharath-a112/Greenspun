<?php
include "../db.php";
include "admin_security.php";

// 1. Grab and sanitize text inputs
$room_name = mysqli_real_escape_string($conn, $_POST['room_name']);
$room_number = mysqli_real_escape_string($conn, $_POST['room_number']);
$type = mysqli_real_escape_string($conn, $_POST['type']);
$price = $_POST['price'];

// Capacities
$max_adults = $_POST['max_adults'];
$max_children = $_POST['max_children'];

// Layout Details
$washrooms = $_POST['washrooms'];
$dressing_rooms = $_POST['dressing_rooms'];
$sitouts = $_POST['sitouts'];
$description = mysqli_real_escape_string($conn, $_POST['description']);

$status = "Available";

// Directory setup
$upload_dir = "../uploads/";
if (!is_dir($upload_dir)) { mkdir($upload_dir, 0777, true); }

// Variables to hold sorted media
$main_image_name = "";
$video_name = "";
$gallery_array = [];

// ==========================================
// 2. SMART MEDIA SORTER
// ==========================================
if (isset($_FILES['media_files'])) {
    $total_files = count($_FILES['media_files']['name']);
    
    for ($i = 0; $i < $total_files; $i++) {
        if ($_FILES['media_files']['error'][$i] == 0) {
            
            $ext = strtolower(pathinfo($_FILES['media_files']['name'][$i], PATHINFO_EXTENSION));
            $tmp_name = $_FILES['media_files']['tmp_name'][$i];
            $timestamp = time() . "_" . $i; 

            // CHECK IF VIDEO
            if (in_array($ext, ['mp4', 'webm', 'mov', 'avi'])) {
                if (empty($video_name)) { // Only save the first video
                    $video_name = "Room_" . $room_number . "_Video_" . $timestamp . "." . $ext;
                    move_uploaded_file($tmp_name, $upload_dir . $video_name);
                }
            } 
            // CHECK IF IMAGE
            elseif (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                if (empty($main_image_name)) {
                    // First image becomes Main Thumbnail
                    $main_image_name = "Room_" . $room_number . "_Main_" . $timestamp . "." . $ext;
                    move_uploaded_file($tmp_name, $upload_dir . $main_image_name);
                } else {
                    // Rest go to Gallery
                    $gal_name = "Room_" . $room_number . "_Gallery_" . $timestamp . "." . $ext;
                    if (move_uploaded_file($tmp_name, $upload_dir . $gal_name)) {
                        $gallery_array[] = $gal_name;
                    }
                }
            }
        }
    }
}

// Convert gallery array to a string (e.g., "img1.jpg,img2.jpg")
$gallery_string = implode(",", $gallery_array);

// ==========================================
// 3. INSERT INTO DATABASE
// ==========================================
$sql = "INSERT INTO rooms (room_name, room_number, type, price, max_adults, max_children, washrooms, dressing_rooms, sitouts, description, image, video_path, gallery_images, status)
        VALUES ('$room_name', '$room_number', '$type', '$price', '$max_adults', '$max_children', '$washrooms', '$dressing_rooms', '$sitouts', '$description', '$main_image_name', '$video_name', '$gallery_string', '$status')";

if ($conn->query($sql)) {
    echo "success";
} else {
    echo "DB Error: " . $conn->error;
}
?>