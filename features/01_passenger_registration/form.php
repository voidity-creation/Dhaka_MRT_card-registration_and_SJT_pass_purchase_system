<?php
// FEATURE 01: register a passenger, or edit one with ?nid=...
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/queries.php';

$passenger = null;
if (isset($_GET['nid'])) {
    $passenger = find_passenger($db, field($_GET, 'nid')) ?: not_found('No passenger has this NID.');
}
$values = $passenger ? passenger_to_form($passenger) : [];

$error = handle_post($db, function ($action) use ($db, $passenger) {
    $post = $_POST;
    if ($passenger) {
        $post['nid'] = $passenger['NID'];
    }
    $p = read_passenger_form($post);
    $db->beginTransaction();
    $passenger ? update_passenger($db, $p) : insert_passenger($db, $p);
    $db->commit();
    done($passenger ? 'Passenger updated.' : 'Passenger registered.', 'index.php?search=' . urlencode($p['nid']));
});
if ($error) {
    $values = $_POST;
}

$title = $passenger ? 'Edit passenger' : 'Register a passenger';
$lockNid = (bool)$passenger;
require __DIR__ . '/../../includes/header.php';
?>
<form method="post" class="panel">
    <?= csrf_field() ?>
    <?php require __DIR__ . '/passenger_fields.php'; ?>
    <div class="actions">
        <button><?= $passenger ? 'Save changes' : 'Register passenger' ?></button>
        <a class="button plain" href="index.php">Cancel</a>
    </div>
</form>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
