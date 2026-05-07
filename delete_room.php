<?php
include "../db.php";
include "admin_security.php";

$id = $_GET['id'];

$conn->query("DELETE FROM rooms WHERE id=$id");

header("Location: manage_rooms.php");
?>