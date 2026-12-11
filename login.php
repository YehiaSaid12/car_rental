<?php
require 'common.php';
$title = 'Login';
try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        checkForm();
        $form = $_POST;
        $sql = 'SELECT *
               FROM customer
               WHERE email=?';
        $stmt = $db->prepare($sql);
        $stmt->bind_param('s', $form['email']);
        $stmt->execute();
        $result = $stmt->get_result();
        $customerRow = $result->fetch_assoc();
        need($customerRow && password_verify($form['password'], $customerRow['password']), 'Incorrect login.');
        session_regenerate_id(true);
        $_SESSION['customer'] = $customerRow['id'];
        unset($_SESSION['staff']);
        header('Location: index.php');
        exit;
    }
} catch (Throwable $e) {
    $message = errorMessage($e);
}
require 'header.php';
startForm();
field('email', 'Email', 'email');
field('password', 'Password', 'password');
endForm('Log in');
require 'footer.php';
