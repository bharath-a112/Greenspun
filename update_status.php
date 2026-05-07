<?php
include "../db.php";
include "admin_security.php";

$id = $_POST['id'];
$status = $_POST['status'];

$sql = "UPDATE rooms SET status='$status' WHERE id=$id";

if($conn->query($sql)){
    echo "success";
}else{
    echo "error";
}
?>