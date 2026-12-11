<?php
require 'common.php';
$title = 'Payment';
try {
    need($staff, 'Staff login required.');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        checkForm();
        $form = $_POST;
        $db->begin_transaction();
        $sql = 'SELECT *
               FROM reservation
               WHERE id=? FOR UPDATE';
        $stmt = $db->prepare($sql);
        $stmt->bind_param('i', $form['reservation']);
        $stmt->execute();
        $result = $stmt->get_result();
        $reservation = $result->fetch_assoc();
        need($reservation, 'Reservation not found.');
        need($reservation['status'] === 'Completed', 'Complete the rental first.');
        $sql = 'INSERT INTO payment(reservation_id,amount,paid_on)
               SELECT id,GREATEST(1,DATEDIFF(return_date,pickup_date))*rate,CURDATE()
               FROM reservation
               WHERE id=?';
        $stmt = $db->prepare($sql);
        $stmt->bind_param('i', $reservation['id']);
        $stmt->execute();
        $receiptId = $db->insert_id;
        $db->commit();
        $message = 'Payment recorded.';
    }
} catch (Throwable $e) {
    $db->rollback();
    $message = errorMessage($e);
}
require 'header.php';
if ($staff) {
    if (!empty($receiptId)) echo '<a href="receipt.php?id='.h($receiptId).'">View receipt</a>';
    startForm();
    choices('reservation', 'Reservation', "SELECT id,CONCAT('#',id,' / car ',car_id) AS label FROM reservation WHERE status='Completed' AND id NOT IN (SELECT reservation_id FROM payment)");
    endForm('Payment');
    $sql = "SELECT r.id,r.car_id,r.status,p.amount,IF(p.id IS NULL,'Unpaid','Paid') AS payment_status FROM reservation r LEFT JOIN payment p ON p.reservation_id=r.id WHERE r.status='Completed'";
    $result = $db->query($sql);
    $data = $result->fetch_all(MYSQLI_ASSOC);
    table($data);
    echo '<h3>Existing receipts</h3><div class="menu">';
    foreach ($db->query("SELECT id,reservation_id FROM payment ORDER BY id DESC") as $row) {
        echo '<a href="receipt.php?id='.h($row['id']).'">Reservation #'.h($row['reservation_id']).'</a>';
    }
    echo '</div>';
}
require 'footer.php';
