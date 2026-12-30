<?php
// FEATURE 04: add a station, or edit one with ?id=...
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/queries.php';

$station = null;
if (isset($_GET['id'])) {
    $station = find_station($db, (int)field($_GET, 'id')) ?: not_found('No station has this ID.');
}
$values = $station ? [
    'station_name' => $station['Station_Name'], 'area' => $station['Area'], 'gates' => $station['Gates'],
    'latitude' => $station['Latitude'], 'longitude' => $station['Longitude'],
] : [];

$error = handle_post($db, function ($action) use ($db, $station) {
    save_station($db, $station ? (int)$station['Station_ID'] : null, read_station_form($_POST));
    done($station ? 'Station updated.' : 'Station added. Next, add it to a route and set its fares.', 'index.php');
});
if ($error) {
    $values = $_POST;
}

$title = $station ? $station['Station_Name'] : 'Add a station';
require __DIR__ . '/../../includes/header.php';
?>
<form method="post" class="panel">
    <?= csrf_field() ?>
    <div class="fields">
        <div><label for="station_name">Station name</label><input id="station_name" name="station_name" maxlength="100" required value="<?= h(field($values, 'station_name')) ?>"></div>
        <div><label for="area">Area (optional)</label><input id="area" name="area" maxlength="100" value="<?= h(field($values, 'area')) ?>"></div>
        <div><label for="latitude">Latitude (optional)</label><input id="latitude" name="latitude" inputmode="decimal" placeholder="23.869355" value="<?= h(field($values, 'latitude')) ?>"></div>
        <div><label for="longitude">Longitude (optional)</label><input id="longitude" name="longitude" inputmode="decimal" placeholder="90.367485" value="<?= h(field($values, 'longitude')) ?>"></div>
        <div class="wide"><label for="gates">Exit gates (optional)</label><input id="gates" name="gates" placeholder="Gate A, Gate B" value="<?= h(field($values, 'gates')) ?>"><p class="hint">Separate gates with commas</p></div>
    </div>
    <div class="actions">
        <button><?= $station ? 'Save changes' : 'Add station' ?></button>
        <a class="button plain" href="index.php">Cancel</a>
    </div>
</form>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
