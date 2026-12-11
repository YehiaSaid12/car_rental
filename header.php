<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Car Rental System</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header>
    <h1><i class="bi bi-car-front"></i> Car Rental System</h1>
    <nav>
        <a href="index.php">Home</a>
        <a href="search.php">Search cars</a>
        <?php if ($staff) { ?>
            <a href="cars.php">Cars</a><a href="status.php">Status</a><a href="pickup.php">Pickup</a>
            <a href="return.php">Return</a><a href="payment.php">Payments</a><a href="reports.php">Reports</a>
        <?php } elseif ($customer) { ?>
            <a href="reserve.php">Reserve</a><a href="index.php">My rentals</a>
        <?php } else { ?>
            <a href="login.php">Login</a><a href="register.php">Register</a><a href="staff.php">Staff</a>
        <?php } ?>
        <?php if ($staff || $customer) { ?>
            <form method="post" action="logout.php">
                <input type="hidden" name="token" value="<?= h($_SESSION['token']) ?>">
                <button>Log out</button>
            </form>
        <?php } ?>
    </nav>
</header>
<main class="container my-4">
<h2><?= h($title) ?></h2>
<?php if ($message !== '') { ?>
    <p class="alert alert-info"><?= h($message) ?></p>
<?php } ?>
