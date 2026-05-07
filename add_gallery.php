<?php
include "../db.php";
include "admin_security.php";

$title = mysqli_real_escape_string($conn, $_POST['title']);
$category = mysqli_real_escape_string($conn, $_POST['category']);
$description = mysqli_real_escape_string($conn, $_POST['description']);
$room_id = (isset($_POST['room_id']) && $_POST['room_id'] !== '') ? (int)$_POST['room_id'] : 'NULL';

$upload_dir = "../uploads/";
if (!is_dir($upload_dir)) { mkdir($upload_dir, 0777, true); }

if (isset($_FILES['file']) && $_FILES['file']['error'] == 0) {
    $ext = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
    
    if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4'])) {
        
        // ==========================================
        // SMART CODE WORD GENERATOR
        // ==========================================
        if ($category == 'rooms' && $room_id !== 'NULL') {
            // e.g., Gallery_Room_5_1710000000.jpg
            $new_name = "Gallery_Room_" . $room_id . "_" . time() . "." . $ext;
        } elseif ($category == 'nearby') {
            // Clean the title to use in the file name (e.g., "Abbey Falls" -> "AbbeyFalls")
            $clean_title = preg_replace('/[^A-Za-z0-9]/', '', $title);
            $new_name = "Gallery_Nearby_" . $clean_title . "_" . time() . "." . $ext;
        } else {
            $new_name = "Gallery_" . ucfirst($category) . "_" . time() . "." . $ext;
        }

        $upload_path = $upload_dir . $new_name;

        if (move_uploaded_file($_FILES['file']['tmp_name'], $upload_path)) {
            // Insert into DB
            $sql = "INSERT INTO gallery (title, category, room_id, description, image_path) 
                    VALUES ('$title', '$category', $room_id, '$description', '$new_name')";
            
            if ($conn->query($sql)) {
                echo "success";
            } else {
                echo "Database Error: " . $conn->error;
            }
        } else {
            echo "Failed to move uploaded file.";
        }
    } else {
        echo "Invalid file type.";
    }
} else {
    echo "No file received.";
}
?>