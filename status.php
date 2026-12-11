<?php
require 'common.php';
$title = 'Status';
try {
    need($staff, 'Staff login required.');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        checkForm();
        $form = $_POST;
        need(in_array($form['status'], ['Active', 'Out of service']), 'Invalid status.');
        $db->begin_transaction();
        $sql = 'SELECT status
               FROM car
               WHERE id=? FOR UPDATE';
        $stmt = $db->prepare($sql);
        $stmt->bind_param('i', $form['car']);
        $stmt->execute();
        $result = $stmt->get_result();
        $car = $result->fetch_assoc();
        need($car && $car['status'] !== 'Rented', 'Car missing or currently rented.');
        if ($form['status'] === 'Out of service') {
            $sql = "SELECT id
               FROM reservation
               WHERE car_id=?
               AND status='Reserved'
               AND end_date>=CURDATE()";
            $stmt = $db->prepare($sql);
            $stmt->bind_param('i', $form['car']);
            $stmt->execute();
            $result = $stmt->get_result();
            $data = $result->fetch_all(MYSQLI_ASSOC);
            need(!$data, 'Car has upcoming reservations.');
        }
        statusChange($db, $form['car'], $form['status']);
        $db->commit();
        $message = 'Status updated.';
    }
} catch (Throwable $e) {
    $db->rollback();
    $message = errorMessage($e);
}
require 'header.php';
if ($staff) {
    startForm();
    choices('car', 'Car', "SELECT id,CONCAT(model,' / ',plate) AS label FROM car WHERE status<>'Rented'");
    echo '<label>Status<select name="status"><option>Active</option><option>Out of service</option></select></label>';
    endForm('Update');
    $sql = 'SELECT * FROM car';
    $result = $db->query($sql);
    $data = $result->fetch_all(MYSQLI_ASSOC);
    table($data);
}
require 'footer.php';
