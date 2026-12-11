<?php
session_name('car_rental_hybrid');
session_start();
date_default_timezone_set('Africa/Cairo');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$db = new mysqli('localhost', 'root', '', 'car_rental_hybrid');
$db->set_charset('utf8mb4');
$offset = date('P');
$db->query("SET time_zone = '$offset'");
if (!isset($_SESSION['token'])) {
    $_SESSION['token'] = bin2hex(random_bytes(24));
}
$staff = !empty($_SESSION['staff']);
$customer = $_SESSION['customer'] ?? 0;
$message = '';
$results = null;
function h($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

// Display query results as an HTML table.
function table($data) {
    if (!$data) {
        echo '<p>No results.</p>';
        return;
    }
    echo '<div class="table-responsive"><table class="table table-striped table-hover align-middle"><tr>';
    foreach (array_keys($data[0]) as $key) {
        echo '<th>' . h($key) . '</th>';
    }
    echo '</tr>';
    foreach ($data as $row) {
        echo '<tr>';
        foreach ($row as $v) {
            echo '<td>' . h($v) . '</td>';
        }
        echo '</tr>';
    }
    echo '</table></div>';
}
function need($ok, $message) {
    if (!$ok) throw new Exception($message);
}

function field($name, $label, $type = 'text', $required = true, $value = '') {
    $extra = '';
    if ($type === 'number') {
        $extra = 'min="1" step="1" ';
        if ($name === 'year') $extra = 'min="1900" max="'.(date('Y')+1).'" step="1" ';
        if (in_array($name, ['price','min_price'])) $extra = 'min="0.01" step="0.01" ';
    }
    if ($type === 'date' && in_array(basename($_SERVER['PHP_SELF']), ['search.php','reserve.php'])) $extra .= 'min="'.date('Y-m-d').'" ';
    if ($name === 'min_price') $extra = 'min="0" step="0.01" ';
    if ($required) {
        $extra .= 'required';
    }
    echo '<label>' . h($label) . '<input class="form-control" name="' . h($name) . '" type="' . h($type) . '" ' . $extra . ' value="'.h($value).'"></label>';
}
function startForm() {
    echo '<form method="post"><input type="hidden" name="token" value="' . h($_SESSION['token']) . '">';
}
function endForm($label) {
    echo '<button class="btn btn-primary">' . h($label) . '</button></form>';
}
function offices($selected = 0) {
    echo '<label>Office<select name="office">';
    global $db;
    $result = $db->query('SELECT * FROM office');
    while ($row = $result->fetch_assoc()) {
        $choice = $row['id'] == $selected ? ' selected' : '';
        echo '<option value="'.h($row['id']).'"'.$choice.'>'.h($row['name']).'</option>';
    }
    echo '</select></label>';
}


// Protect every submitted form against cross-site requests.
function checkForm() {
    foreach (['car','reservation','year','price','customer','office','min_price'] as $key) {
        if (isset($_POST[$key]) && $_POST[$key] !== '') {
            $value = $_POST[$key];
            $minimum = in_array($key, ['office','min_price']) ? 0 : 1;
            if ($key === 'price') $minimum = 0.01;
            need(is_string($value) && is_numeric($value) && $value >= $minimum, 'Invalid numeric input.');
            if (!in_array($key, ['price','min_price'])) need(ctype_digit($value), 'Enter whole numbers.');
            if ($key === 'year') need($value >= 1900 && $value <= date('Y')+1, 'Invalid year.');
        }
    }
    need(hash_equals($_SESSION['token'], $_POST['token'] ?? ''), 'Invalid form token.');
}
function statusChange($db, $id, $status) {
    $stmt = $db->prepare('UPDATE car SET status=? WHERE id=?');
    $stmt->bind_param('si', $status, $id);
    $stmt->execute();
    $stmt = $db->prepare('INSERT INTO car_history(car_id,status) VALUES (?,?)');
    $stmt->bind_param('is', $id, $status);
    $stmt->execute();
}

// Hide internal database errors from users.
function errorMessage($error) {
    if ($error instanceof mysqli_sql_exception) {
        return 'Database operation failed. Check your values.';
    }
    return $error->getMessage();
}
function validDate($value) {
    if (!is_string($value)) return false;
    $date = DateTime::createFromFormat('!Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value;
}
function rentalDates($form) {
    need(validDate($form['start'] ?? null) && validDate($form['end'] ?? null), 'Invalid date.');
    need($form['start'] >= date('Y-m-d') && $form['end'] > $form['start'], 'Choose valid future dates.');
}
function choices($name, $label, $sql, $optional = false) {
    global $db;
    echo '<label>'.h($label).'<select name="'.h($name).'">';
    if ($optional) echo '<option value="">Select if needed</option>';
    foreach ($db->query($sql) as $row) {
        echo '<option value="'.h($row['id']).'">'.h($row['label']).'</option>';
    }
    echo '</select></label>';
}
