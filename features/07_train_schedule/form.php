<?php
// FEATURE 07: add a departure, or edit one with ?id=...
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../05_route_management/queries.php';
require __DIR__ . '/queries.php';

$schedule = null;
if (isset($_GET['id'])) {
    $schedule = find_schedule($db, (int)field($_GET, 'id')) ?: not_found('No departure has this ID.');
}
$values = $schedule ? [
    'departure_time' => substr($schedule['Departure_Time'], 0, 5), 'arrival_time' => substr($schedule['Arrival_Time'], 0, 5),
    'train_id' => (string)$schedule['Train_ID'], 'route_id' => (string)$schedule['Route_ID'], 'days' => $schedule['days'],
] : ['days' => []];

$error = handle_post($db, function ($action) use ($db, $schedule) {
    save_schedule($db, $schedule ? (int)$schedule['Schedule_ID'] : null, read_schedule_form($_POST));
    done($schedule ? 'Departure updated.' : 'Departure added.', 'index.php');
});
if ($error) {
    $values = $_POST;
}
$days = (array)($values['days'] ?? []);
$trains = array_column(list_trains($db), 'Train_No', 'Train_ID');

$title = $schedule ? 'Edit departure' : 'Add a departure';
require __DIR__ . '/../../includes/header.php';
?>
<form method="post" class="panel">
    <?= csrf_field() ?>
    <div class="fields">
        <div><label for="route_id">Route</label><select id="route_id" name="route_id" required><?= options(['' => 'Choose a route'] + route_options($db), field($values, 'route_id')) ?></select></div>
        <div><label for="train_id">Train</label><select id="train_id" name="train_id" required><?= options(['' => 'Choose a train'] + $trains, field($values, 'train_id')) ?></select></div>
        <div><label for="departure_time">Departs first station</label><input id="departure_time" type="time" name="departure_time" required value="<?= h(field($values, 'departure_time')) ?>"></div>
        <div><label for="arrival_time">Arrives last station</label><input id="arrival_time" type="time" name="arrival_time" required value="<?= h(field($values, 'arrival_time')) ?>"></div>
    </div>
    <fieldset><legend>Operating days</legend><div class="choices">
        <?php foreach (WEEK_DAYS as $day): ?><label><input type="checkbox" name="days[]" value="<?= $day ?>"<?= in_array($day, $days, true) ? ' checked' : '' ?>><?= $day ?></label><?php endforeach; ?>
    </div></fieldset>
    <div class="actions"><button><?= $schedule ? 'Save changes' : 'Add departure' ?></button><a class="button plain" href="index.php">Cancel</a></div>
</form>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
