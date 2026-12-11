<?php
require 'common.php';
$title = 'Payment receipt';
try {
    need($staff || $customer, 'Login required.');
    $id = (int)($_GET['id'] ?? 0);
    $sql = 'SELECT p.id,p.paid_on,p.amount,r.id AS reservation,r.customer_id,c.name,a.model,a.plate FROM payment p JOIN reservation r ON p.reservation_id=r.id JOIN customer c ON r.customer_id=c.id JOIN car a ON r.car_id=a.id WHERE p.id=?';
    $stmt = $db->prepare($sql);
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $receipt = $stmt->get_result()->fetch_assoc();
    need($receipt && ($staff || $receipt['customer_id'] == $customer), 'Receipt unavailable.');
    $results = [$receipt];
} catch (Throwable $e) { $message = errorMessage($e); }
require 'header.php';
if ($results) { table($results); echo '<p>Print using Ctrl+P or Cmd+P.</p>'; }
require 'footer.php';
