<?php
require 'common.php';
$title = 'Register';
try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        checkForm();
        $form = $_POST;
        need(trim($form['name']) !== '' && trim($form['phone']) !== '', 'Name and phone required.');
        need(filter_var($form['email'], FILTER_VALIDATE_EMAIL) && strlen($form['password']) >= 8, 'Valid email and password of at least 8 characters required.');
        $sql = 'INSERT INTO customer(name,email,phone,password)
               VALUES (?,?,?,?)';
        $stmt = $db->prepare($sql);
        $hashedPassword = password_hash($form['password'], PASSWORD_DEFAULT);
        $stmt->bind_param('ssss', $form['name'], $form['email'], $form['phone'], $hashedPassword);
        $stmt->execute();
        $message = 'Account created. Please log in.';
    }
} catch (Throwable $e) {
    $message = errorMessage($e);
}
require 'header.php';
startForm();
field('name', 'Name');
field('email', 'Email', 'email');
field('phone', 'Phone');
field('password', 'Password (8+ characters)', 'password');
endForm('Register');
require 'footer.php';
