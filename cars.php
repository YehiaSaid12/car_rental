<?php
require 'common.php';
$title = 'Cars';
try {
    need($staff, 'Staff login required.');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        checkForm();
        $form = $_POST;
        need((int)$form['office'] > 0, 'Select an office.');
        need($form['price'] > 0 && $form['year'] >= 1900 && $form['year'] <= date('Y') + 1, 'Invalid price or year.');
        $db->begin_transaction();
        need(trim($form['model']) !== '' && trim($form['plate']) !== '', 'Model and plate required.');
        if (!empty($form['car'])) {
            $sql = 'UPDATE car SET model=?,year=?,plate=?,office_id=?,price=? WHERE id=?';
            $stmt = $db->prepare($sql);
            $stmt->bind_param('sisidi', $form['model'], $form['year'], $form['plate'], $form['office'], $form['price'], $form['car']);
            $stmt->execute();
        } else {
            $sql = 'INSERT INTO car(model,year,plate,office_id,price)
                   VALUES (?,?,?,?,?)';
            $stmt = $db->prepare($sql);
            $stmt->bind_param('sisid', $form['model'], $form['year'], $form['plate'], $form['office'], $form['price']);
            $stmt->execute();
            statusChange($db, $db->insert_id, 'Active');
        }
        $db->commit();
        $message = 'Car saved.';
    }
} catch (Throwable $e) {
    $db->rollback();
    $message = errorMessage($e);
}
require 'header.php';
if ($staff) {
    $edit = [];
    if (isset($_GET['edit']) && ctype_digit($_GET['edit'])) {
        $stmt = $db->prepare('SELECT * FROM car WHERE id=?');
        $stmt->bind_param('i', $_GET['edit']);
        $stmt->execute();
        $edit = $stmt->get_result()->fetch_assoc() ?? [];
    }
    echo '<h3>'.($edit ? 'Edit car' : 'Register car').'</h3>';
    startForm();
    if ($edit) echo '<input type="hidden" name="car" value="'.h($edit['id']).'">';
    field('model', 'Model', 'text', true, $edit['model'] ?? '');
    field('year', 'Year', 'number', true, $edit['year'] ?? '');
    field('plate', 'Plate', 'text', true, $edit['plate'] ?? '');
    offices($edit['office_id'] ?? 0);
    field('price', 'Daily rate (EGP)', 'number', true, $edit['price'] ?? '');
    endForm('Save car');
    $sql = 'SELECT * FROM car';
    $result = $db->query($sql);
    $data = $result->fetch_all(MYSQLI_ASSOC);
    table($data);
    echo '<h3>Edit existing car</h3><div class="menu">';
    foreach ($data as $row) echo '<a href="cars.php?edit='.h($row['id']).'">'.h($row['model']).' / '.h($row['plate']).'</a>';
    echo '</div><a href="cars.php">Register another car</a>';
}
require 'footer.php';
