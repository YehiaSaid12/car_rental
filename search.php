<?php
require 'common.php';
$title = 'Search';
try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        checkForm();
        $form = $_POST;
        if ($form['price'] === '') {
            $maximumPrice = 99999999;
        } else {
            $maximumPrice = $form['price'];
        }
        rentalDates($form);
        $sql = "SELECT c.id,c.model,c.year,c.plate,c.price,c.office_id,o.name AS office
               FROM car c
               JOIN office o ON c.office_id=o.id
               WHERE c.status = 'Active'
               AND c.model LIKE ?
               AND (?='' OR c.year=?)
               AND (?='' OR c.plate=?)
               AND (?=0 OR c.office_id=?)
               AND c.price<=?
               AND c.price>=?
               AND NOT EXISTS (SELECT 1
               FROM reservation r
               WHERE r.car_id=c.id
               AND r.status IN ('Reserved','Picked up')
               AND r.start_date<?
               AND (r.end_date>? OR (r.status='Picked up' AND r.end_date<=CURDATE())))";
        $stmt = $db->prepare($sql);
        $modelPattern = '%' . $form['model'] . '%';
        $priceLimit = $maximumPrice;
        $minimumPrice = $form['min_price'] === '' ? 0 : $form['min_price'];
        need(is_numeric($minimumPrice) && $minimumPrice >= 0 && $minimumPrice <= $priceLimit, 'Invalid price range.');
        $stmt->bind_param('sssssiiddss', $modelPattern, $form['year'], $form['year'], $form['plate'], $form['plate'], $form['office'], $form['office'], $priceLimit, $minimumPrice, $form['end'], $form['start']);
        $stmt->execute();
        $result = $stmt->get_result();
        $results = $result->fetch_all(MYSQLI_ASSOC);
    }
} catch (Throwable $e) {
    $message = errorMessage($e);
}
require 'header.php';
echo '<form method="post" id="car-search" class="search-form"><input type="hidden" name="token" value="'.h($_SESSION['token']).'">';
echo '<div class="search-grid">';
field('model', 'Model contains', 'text', false, $form['model'] ?? '');
field('year', 'Year', 'number', false, $form['year'] ?? '');
field('plate', 'Plate', 'text', false, $form['plate'] ?? '');
echo '<label>Office<select name="office"><option value="0">All offices</option>';
foreach ($db->query('SELECT * FROM office') as $o) {
    $selected = ($form['office'] ?? 0) == $o['id'] ? ' selected' : '';
    echo '<option value="'.h($o['id']).'"'.$selected.'>'.h($o['name']).'</option>';
}
echo '</select></label>';
field('min_price', 'Minimum daily price', 'number', false, $form['min_price'] ?? '');
field('price', 'Maximum daily price', 'number', false, $form['price'] ?? '');
field('start', 'Start date', 'date', true, $form['start'] ?? '');
field('end', 'End date', 'date', true, $form['end'] ?? '');
echo '</div><button class="btn btn-primary">Search</button> <a class="btn btn-outline-secondary" href="search.php">Clear filters</a></form>';
echo '<p id="selection-message" aria-live="polite">Select a car card to fill its details. Choose dates and search to confirm availability.</p>';
if ($results === null && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $results = $db->query('SELECT c.*,o.name AS office FROM car c JOIN office o ON c.office_id=o.id')->fetch_all(MYSQLI_ASSOC);
}
if ($results !== null) {
    echo '<div class="cards">';
    foreach ($results as $car) {
        echo '<article class="card shadow-sm p-3 selectable-car" tabindex="0" data-model="'.h($car['model']).'" data-year="'.h($car['year']).'" data-plate="'.h($car['plate']).'" data-office="'.h($car['office_id']).'"><i class="bi bi-car-front fs-2 text-primary"></i><h3>'.h($car['model']).'</h3><p>'.h($car['year']).' | '.h($car['plate']).'</p>';
        echo '<p>'.h($car['office']).' · EGP '.h($car['price']).' / day</p>';
        if (isset($form)) echo '<p class="badge text-bg-success align-self-start">Available for selected dates</p>';
        else echo '<p>'.h($car['status']).' — search dates to confirm availability</p>';
        if ($customer && isset($form)) echo '<a class="btn btn-primary" href="reserve.php?car='.h($car['id']).'&start='.h($form['start']).'&end='.h($form['end']).'">Reserve</a>';
        echo '</article>';
    }
    if (!$results) echo '<p>No available cars.</p>';
    echo '</div>';
}
?>
<script>
const searchForm = document.getElementById('car-search');
const cards = document.querySelectorAll('.selectable-car');
function selectCar(card) {
    for (const name of ['model', 'year', 'plate', 'office']) {
        searchForm.elements[name].value = card.dataset[name];
    }
    for (const other of cards) other.classList.remove('selected-car');
    card.classList.add('selected-car');
    document.getElementById('selection-message').textContent = card.dataset.model + ' selected. Search to check availability.';
}
for (const card of cards) {
    card.addEventListener('click', function(event) {
        if (!event.target.closest('a')) selectCar(card);
    });
    card.addEventListener('keydown', function(event) {
        if (event.target === card && (event.key === 'Enter' || event.key === ' ')) {
            event.preventDefault();
            selectCar(card);
        }
    });
}
</script>
<?php
require 'footer.php';
