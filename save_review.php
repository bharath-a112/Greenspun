<?php
include "db.php";

$name = $_POST['name'];
$message = $_POST['message'];
$rating = $_POST['rating'];

$conn->query("
INSERT INTO reviews(name,message,rating)
VALUES('$name','$message','$rating')
");

echo "<script>alert('Review Submitted'); window.location='index.php';</script>";
?>