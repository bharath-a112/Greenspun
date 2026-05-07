<?php
include "db.php";

$code = $_GET['code'];

$res = $conn->query("SELECT * FROM coupons WHERE code='$code'");

if($res->num_rows > 0){
    $row = $res->fetch_assoc();

    echo json_encode([
        "status" => "success",
        "discount" => $row['discount']
    ]);
}else{
    echo json_encode([
        "status" => "error"
    ]);
}
?>