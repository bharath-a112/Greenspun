<?php
$conn = new mysqli("localhost", "root", "", "greenspun");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>