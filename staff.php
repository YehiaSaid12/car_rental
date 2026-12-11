<?php
require 'common.php';
$title = 'Staff';
try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        checkForm();
        $form = $_POST;
        $sql = 'SELECT password FROM staff WHERE username=?';
        $stmt = $db->prepare($sql);
        $stmt->bind_param('s', $form['username']);
        $stmt->execute();
        $result = $stmt->get_result();
        $account = $result->fetch_assoc();
        need($account && password_verify($form['password'], $account['password']), 'Incorrect staff login.');
        session_regenerate_id(true);
        $_SESSION['staff'] = true;
        unset($_SESSION['customer']);
        header('Location: index.php');
        exit;
    }
} catch (Throwable $e) {
    $message = errorMessage($e);
}
require 'header.php';
startForm();
field('username', 'Username');
field('password', 'Password', 'password');
endForm('Log in');
require 'footer.php';
