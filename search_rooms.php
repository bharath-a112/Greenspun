<?php
include "db.php";

$checkin = $_POST['checkin'];
$checkout = $_POST['checkout'];
$guests = $_POST['guests'];

$query = "
SELECT * FROM rooms 
WHERE capacity >= '$guests'
AND id NOT IN (
    SELECT room_id FROM bookings 
    WHERE ('$checkin' BETWEEN checkin AND checkout)
    OR ('$checkout' BETWEEN checkin AND checkout)
)
";

$result = $conn->query($query);
?>

<h2>Available Rooms</h2>

<?php while($row = $result->fetch_assoc()) { ?>
    <div>
        <h3><?= $row['room_name'] ?></h3>
        <img src="<?= $row['image'] ?>" width="200">
        <p>₹<?= $row['price'] ?></p>
        <a href="booking.php?room_id=<?= $row['id'] ?>">Book Now</a>
    </div>
<?php } ?>