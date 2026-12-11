<?php
require 'common.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkForm();
    session_destroy();
}
header('Location: index.php');
exit;
