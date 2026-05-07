<?php
include "db.php";

$id = $_GET['id'];

$data = $conn->query("SELECT b.*, r.room_name 
FROM bookings b 
JOIN rooms r ON b.room_id=r.id 
WHERE b.id='$id'")->fetch_assoc();
?>

<!DOCTYPE html>
<html>
<head>
<title>Invoice</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="p-5">

<div class="card p-4">
<h2>🧾 Booking Invoice</h2>
<hr>

<p><b>Booking ID:</b> <?= $data['id'] ?></p>
<p><b>Name:</b> <?= $data['name'] ?></p>
<p><b>Email:</b> <?= $data['email'] ?></p>
<p><b>Room:</b> <?= $data['room_name'] ?></p>
<p><b>Check-In:</b> <?= $data['checkin'] ?></p>
<p><b>Check-Out:</b> <?= $data['checkout'] ?></p>

<p><b>Coupon:</b> <?= $data['coupon_code'] ?></p>
<p><b>Discount:</b> <?= $data['discount_amount'] ?>%</p>

<h4>Total: ₹<?= $data['total_price'] ?></h4>

<button onclick="window.print()" class="btn btn-dark mt-3">Print</button>

</div>

</body>
</html>