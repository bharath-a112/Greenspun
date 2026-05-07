<?php
include "../db.php";include "admin_security.php";

$name = $_POST['name'];
$email = $_POST['email'];
$phone = $_POST['phone'];
$address = $_POST['address'];

$conn->query("UPDATE settings SET 
site_name='$name',
email='$email',
phone='$phone',
address='$address' WHERE id=1");

echo "Saved";
?>