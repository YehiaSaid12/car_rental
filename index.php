<?php
require 'common.php';
$title = 'Home';
try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        checkForm();
        need($customer, 'Customer login required.');
        $stmt = $db->prepare("UPDATE reservation SET status='Cancelled' WHERE id=? AND customer_id=? AND status='Reserved' AND start_date>=CURDATE()");
        $stmt->bind_param('ii', $_POST['reservation'], $customer);
        $stmt->execute();
        need($stmt->affected_rows === 1, 'Reservation cannot be cancelled.');
        $message = 'Reservation cancelled.';
    }
} catch (Throwable $e) { $message = errorMessage($e); }
require 'header.php';
?>
<div class="menu">
<?php if ($staff) { ?>
    <a href="cars.php">Register car</a>
    <a href="status.php">Update status</a>
    <a href="pickup.php">Pick up</a>
    <a href="return.php">Return</a>
    <a href="payment.php">Record payment</a>
    <a href="reports.php">Reports</a>
<?php } elseif ($customer) { ?>
    <a href="search.php">Search cars</a>
    <a href="reserve.php">Reserve car</a>
<?php } else { ?>
    <a href="register.php">Create account</a>
    <a href="login.php">Customer login</a>
    <a href="staff.php">Staff login</a>
<?php } ?>
</div>
<?php
if ($staff) {
    $stats = $db->query("SELECT (SELECT COUNT(*) FROM car) AS Cars,(SELECT COUNT(*) FROM car WHERE status='Active') AS Active,(SELECT COUNT(*) FROM reservation WHERE status='Reserved') AS Pending,(SELECT COALESCE(SUM(amount),0) FROM payment) AS Revenue")->fetch_assoc();
    echo '<div class="cards mb-4">';
    foreach ($stats as $label => $value) {
        echo '<article class="card shadow-sm p-3"><span>'.h($label).'</span><h3>'.h($value).'</h3></article>';
    }
    echo '</div>';
}
if ($customer) {
    echo '<h3>Browse cars</h3><div class="cards mb-4">';
    foreach ($db->query("SELECT model,price,status FROM car ORDER BY id LIMIT 4") as $car) {
        echo '<article class="card p-3"><i class="bi bi-car-front fs-3"></i><h3>'.h($car['model']).'</h3><p>EGP '.h($car['price']).'/day</p><p>'.h($car['status']).'</p><a href="search.php">Check dates</a></article>';
    }
    echo '</div><h3>My reservations and payments</h3>'; 
    $sql = 'SELECT r.id,r.start_date,r.end_date,r.status,c.model,c.plate,r.rate,p.amount,p.id AS receipt
            FROM reservation r JOIN car c ON r.car_id=c.id LEFT JOIN payment p ON p.reservation_id=r.id WHERE customer_id=? ORDER BY r.id DESC';
    $stmt = $db->prepare($sql);
    $stmt->bind_param('i', $customer);
    $stmt->execute();
    $result = $stmt->get_result();
    echo '<div class="cards">';
    foreach ($result as $row) {
        echo '<article class="card shadow-sm p-3"><h3>#'.h($row['id']).' — '.h($row['model']).'</h3><p>'.h($row['plate']).' | '.h($row['status']).'</p>';
        echo '<p>'.h($row['start_date']).' to '.h($row['end_date']).' · EGP '.h($row['rate']).'/day</p>';
        if ($row['receipt']) echo '<a class="btn btn-outline-primary" href="receipt.php?id='.h($row['receipt']).'">Receipt: EGP '.h($row['amount']).'</a>';
        elseif ($row['status'] === 'Completed') echo '<p>Unpaid</p>';
        if ($row['status'] === 'Reserved' && $row['start_date'] >= date('Y-m-d')) {
            startForm();
            echo '<input type="hidden" name="reservation" value="'.h($row['id']).'">';
            endForm('Cancel reservation');
        }
        echo '</article>';
    }
    echo '</div>';
}
require 'footer.php';
