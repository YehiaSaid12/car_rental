<?php
require 'common.php';
$title = 'Pickup';
try {
    need($staff, 'Staff login required.');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        checkForm();
        $form = $_POST;
        $db->begin_transaction();
        $sql = 'SELECT *
               FROM reservation
               WHERE id=?';
        $stmt = $db->prepare($sql);
        $stmt->bind_param('i', $form['reservation']);
        $stmt->execute();
        $result = $stmt->get_result();
        $reservation = $result->fetch_assoc();
        need($reservation, 'Reservation not found.');
        $sql = 'SELECT status
               FROM car
               WHERE id=? FOR UPDATE';
        $stmt = $db->prepare($sql);
        $stmt->bind_param('i', $reservation['car_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        $car = $result->fetch_assoc();
        $stmt = $db->prepare('SELECT * FROM reservation WHERE id=? FOR UPDATE');
        $stmt->bind_param('i', $form['reservation']);
        $stmt->execute();
        $reservation = $stmt->get_result()->fetch_assoc();
        need($reservation['status'] === 'Reserved' && $car['status'] === 'Active' && date('Y-m-d') >= $reservation['start_date'] && date('Y-m-d') < $reservation['end_date'], 'Pickup not allowed today.');
        $sql = "UPDATE reservation
               SET status='Picked up', pickup_date=CURDATE()
               WHERE id=?";
        $stmt = $db->prepare($sql);
        $stmt->bind_param('i', $reservation['id']);
        $stmt->execute();
        statusChange($db, $reservation['car_id'], 'Rented');
        $db->commit();
        $message = 'Operation completed.';
    }
} catch (Throwable $e) {
    $db->rollback();
    $message = errorMessage($e);
}
require 'header.php';
if ($staff) {
    startForm();
    choices('reservation', 'Reservation', "SELECT id,CONCAT('#',id,' / car ',car_id) AS label FROM reservation WHERE status='Reserved' AND start_date<=CURDATE() AND end_date>CURDATE()");
    endForm('Pickup');
    $sql = 'SELECT * FROM reservation';
    $result = $db->query($sql);
    $data = $result->fetch_all(MYSQLI_ASSOC);
    table($data);
}
require 'footer.php';
