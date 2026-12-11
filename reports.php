<?php
require 'common.php';
$title = 'Reports';
try {
    need($staff, 'Staff login required.');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        checkForm();
        $form = $_POST;
        if (in_array($form['report'], ['period', 'payments'])) need(validDate($form['start']) && validDate($form['end']) && $form['start'] <= $form['end'], 'Choose a valid date range.');
        if ($form['report'] === 'status') need(validDate($form['start']), 'Choose a status date.');
        if ($form['report'] === 'customer') need((int)$form['customer'] > 0, 'Enter a customer ID.');
        $base = 'SELECT r.id AS reservation,r.start_date,r.end_date,r.pickup_date,r.return_date,r.rate,r.status,c.id AS customer_id,c.name,c.email,c.phone,a.id AS car_id,a.model,a.year,a.plate,a.price,a.status AS current_car_status,o.name AS office
               FROM reservation r
               JOIN customer c ON r.customer_id=c.id
               JOIN car a ON r.car_id=a.id
               JOIN office o ON a.office_id=o.id';
        if ($form['report'] === 'period') {
            $sql = $base . '
               WHERE r.start_date<=?
               AND r.end_date>?';
            $stmt = $db->prepare($sql);
            $stmt->bind_param('ss', $form['end'], $form['start']);
            $stmt->execute();
            $result = $stmt->get_result();
            $results = $result->fetch_all(MYSQLI_ASSOC);
        } else if ($form['report'] === 'status') {
            $sql = "SELECT c.id,c.model,c.plate,o.name AS office,COALESCE(h.status, 'Unknown') AS status
               FROM car c JOIN office o ON c.office_id=o.id
               LEFT JOIN car_history h ON h.id=(SELECT h2.id
               FROM car_history h2
               WHERE h2.car_id=c.id
               AND h2.changed_at<DATE_ADD(?,INTERVAL 1 DAY)
               ORDER BY h2.changed_at DESC,h2.id DESC LIMIT 1)";
            $stmt = $db->prepare($sql);
            $stmt->bind_param('s', $form['start']);
            $stmt->execute();
            $result = $stmt->get_result();
            $results = $result->fetch_all(MYSQLI_ASSOC);
        } else if ($form['report'] === 'customer') {
            $sql = $base . '
               WHERE c.id=?';
            $stmt = $db->prepare($sql);
            $stmt->bind_param('i', $form['customer']);
            $stmt->execute();
            $result = $stmt->get_result();
            $results = $result->fetch_all(MYSQLI_ASSOC);
        } else if ($form['report'] === 'payments') {
            $sql = 'SELECT paid_on,SUM(amount) AS total,COUNT(*) AS payments
               FROM payment
               WHERE paid_on BETWEEN ?
               AND ?
               GROUP BY paid_on
               ORDER BY paid_on';
            $stmt = $db->prepare($sql);
            $stmt->bind_param('ss', $form['start'], $form['end']);
            $stmt->execute();
            $result = $stmt->get_result();
            $results = $result->fetch_all(MYSQLI_ASSOC);
        }
    }
} catch (Throwable $e) {
    $message = errorMessage($e);
}
require 'header.php';
if ($staff) {
    startForm();
    echo '<label>Report<select name="report"><option value="period">Reservations in period</option><option value="status">Car status on date (use start)</option><option value="customer">Customer reservations (use ID)</option><option value="payments">Daily payments</option></select></label>';
    field('start', 'Start / status date', 'date', false);
    field('end', 'End date', 'date', false);
    choices('customer', 'Customer', 'SELECT id,name AS label FROM customer', true);
    endForm('Generate');
    if ($results !== null) {
        table($results);
        if ($form['report'] === 'payments') echo '<p>Grand total: EGP '.h(array_sum(array_column($results, 'total'))).'</p>';
    }
}
require 'footer.php';
