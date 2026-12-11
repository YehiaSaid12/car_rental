<?php
require 'common.php';
$title = 'Reserve';
try {
    need($customer, 'Customer login required.');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        checkForm();
        $form = $_POST;
        rentalDates($form);
        $db->begin_transaction();
        $sql = 'SELECT *
               FROM car
               WHERE id=? FOR UPDATE';
        $stmt = $db->prepare($sql);
        $stmt->bind_param('i', $form['car']);
        $stmt->execute();
        $result = $stmt->get_result();
        $car = $result->fetch_assoc();
        need($car && $car['status'] === 'Active', 'Car unavailable.');
        $sql = "SELECT id
               FROM reservation
               WHERE car_id=?
               AND status IN ('Reserved','Picked up')
               AND start_date<?
               AND (end_date>? OR (status='Picked up' AND end_date<=CURDATE())) FOR UPDATE";
        $stmt = $db->prepare($sql);
        $stmt->bind_param('iss', $form['car'], $form['end'], $form['start']);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = $result->fetch_all(MYSQLI_ASSOC);
        need(!$data, 'Dates overlap another reservation.');
        if (!isset($form['confirm'])) {
            $db->rollback();
            $preview = $car;
            $days = (new DateTime($form['start']))->diff(new DateTime($form['end']))->days;
        } else {
            need(isset($form['rate']) && (float)$form['rate'] === (float)$car['price'], 'Price changed. Please review again.');
            $sql = 'INSERT INTO reservation(customer_id,car_id,start_date,end_date,rate)
                   VALUES (?,?,?,?,?)';
            $stmt = $db->prepare($sql);
            $stmt->bind_param('iissd', $customer, $form['car'], $form['start'], $form['end'], $car['price']);
            $stmt->execute();
            $db->commit();
            $message = 'Reservation created.';
        }
    }
} catch (Throwable $e) {
    $db->rollback();
    $message = errorMessage($e);
}
require 'header.php';
if ($customer) {
    startForm();
    if (isset($preview)) {
        echo '<h3>Confirm '.h($preview['model']).'</h3><p>'.h($form['start']).' to '.h($form['end']).'</p>';
        echo '<p>Estimated total: EGP '.h($days * $preview['price']).'</p>';
        foreach (['car','start','end'] as $key) echo '<input type="hidden" name="'.$key.'" value="'.h($form[$key]).'">';
        echo '<input type="hidden" name="confirm" value="1"><input type="hidden" name="rate" value="'.h($preview['price']).'">';
        endForm('Confirm reservation');
    } else {
        $selected = (int)($_GET['car'] ?? 0);
        echo '<label>Car<select name="car">';
        foreach ($db->query("SELECT * FROM car WHERE status='Active'") as $row) {
            $choice = $selected === (int)$row['id'] ? ' selected' : '';
            echo '<option value="'.h($row['id']).'"'.$choice.'>'.h($row['model']).' — EGP '.h($row['price']).'</option>';
        }
        echo '</select></label>';
        foreach (['start','end'] as $key) echo '<label>'.h($key).'<input type="date" name="'.$key.'" min="'.date('Y-m-d').'" value="'.h($_GET[$key] ?? '').'" required></label>';
        endForm('Review reservation');
    }
}
require 'footer.php';
