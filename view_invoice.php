<?php
include "db.php";
session_start();

if(!isset($_SESSION['user_email']) || !isset($_GET['id'])){
    die("Unauthorized access");
}

$id = intval($_GET['id']);
$user_email = $_SESSION['user_email'];

// Ensure user can only see THEIR OWN invoice
$q = $conn->query("SELECT b.*, r.room_name FROM bookings b JOIN rooms r ON b.room_id = r.id WHERE b.id = $id AND b.email = '$user_email'");
$data = $q->fetch_assoc();

if(!$data) die("Booking not found");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Invoice #<?= $data['id'] ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-5">
    <div class="card p-4 mx-auto shadow" style="max-width: 600px;">
        <div class="text-center mb-4">
            <h3 class="fw-bold text-success">GREENSPUN NATURESTAY</h3>
            <p class="text-muted small">Official Booking Receipt</p>
        </div>
        <hr>
        <p><strong>Booking ID:</strong> #BK-<?= $data['id'] ?></p>
        <p><strong>Guest Name:</strong> <?= $data['name'] ?></p>
        <p><strong>Room:</strong> <?= $data['room_name'] ?></p>
        <p><strong>Stay:</strong> <?= $data['checkin'] ?> to <?= $data['checkout'] ?></p>
        <hr>
        <h4 class="text-end">Total Amount: ₹<?= number_format($data['total_price']) ?></h4>
        <div class="mt-4 text-center">
            <button onclick="window.print()" class="btn btn-dark btn-sm">Print Invoice</button>
        </div>
    </div>
    
</body>
</html>