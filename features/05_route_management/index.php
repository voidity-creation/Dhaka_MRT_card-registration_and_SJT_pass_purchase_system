<?php
// FEATURE 05: add, edit, delete and view routes.
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../04_station_database/queries.php';
require __DIR__ . '/queries.php';

$stations = station_options($db);
$error = handle_post($db, function ($action) use ($db, $stations) {
    $routeId = (int)field($_POST, 'route_id');
    if ($action === 'create' || $action === 'update') {
        save_route($db, $action === 'update' ? $routeId : null, read_route_form($_POST, array_keys($stations)));
        done($action === 'update' ? 'Route updated.' : 'Route added.', 'index.php');
    }
    if ($action === 'delete') {
        delete_route($db, $routeId);
        done('Route deleted.', 'index.php');
    }
});

$routes = list_routes($db);
$edit = $routes[(int)field($_GET, 'edit')] ?? null;
if ($error && field($_POST, 'action') !== 'delete') {
    $values = $_POST;
} elseif ($edit) {
    $values = ['line_name' => $edit['Line_Name'], 'direction' => $edit['Direction'],
               'station_ids' => implode(', ', array_column($edit['stations'], 'Station_ID'))];
} else {
    $values = ['line_name' => 'MRT Line-6'];
}

$title = 'Routes';
$intro = 'A route is one direction of travel. A ticket can only be bought between stations that share a route.';
require __DIR__ . '/../../includes/header.php';
?>
<div class="columns">
    <form method="post" class="panel">
        <h2><?= $edit ? 'Edit route ' . h($edit['Route_ID']) : 'Add a route' ?></h2>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= $edit ? 'update' : 'create' ?>">
        <input type="hidden" name="route_id" value="<?= h($edit['Route_ID'] ?? '') ?>">
        <div class="fields">
            <div class="wide"><label for="line_name">Line name</label><input id="line_name" name="line_name" maxlength="100" required value="<?= h(field($values, 'line_name')) ?>"></div>
            <div class="wide"><label for="direction">Direction</label><input id="direction" name="direction" maxlength="100" required placeholder="Uttara North to Motijheel" value="<?= h(field($values, 'direction')) ?>"></div>
            <div class="wide"><label for="station_ids">Station IDs in travel order</label><textarea id="station_ids" name="station_ids" rows="3" required placeholder="1, 2, 3, 4"><?= h(field($values, 'station_ids')) ?></textarea><p class="hint">Sequence numbers are added for you.</p></div>
        </div>
        <div class="actions"><button><?= $edit ? 'Save changes' : 'Add route' ?></button><?php if ($edit): ?><a class="button plain" href="index.php">Cancel</a><?php endif; ?></div>
    </form>
    <section class="panel">
        <h2>Station IDs</h2>
        <ul class="stops" style="columns:2 160px">
        <?php foreach ($stations as $id => $name): ?><li><b><?= h($id) ?></b><?= h($name) ?></li><?php endforeach; ?>
        </ul>
    </section>
</div>
<?php foreach ($routes as $route): ?>
<section class="panel">
    <div class="head">
        <div><h2 style="margin:0"><?= h($route['Direction']) ?></h2><p class="hint">Route <?= h($route['Route_ID']) ?>, <?= h($route['Line_Name']) ?>, <?= count($route['stations']) ?> stations</p></div>
        <div class="actions"><a href="?edit=<?= h($route['Route_ID']) ?>">Edit</a><?= delete_button(['route_id' => $route['Route_ID']], 'Delete this route and its station order?') ?></div>
    </div>
    <ol class="stops">
    <?php foreach ($route['stations'] as $stop): ?><li><b><?= h($stop['Sequence_No']) ?></b><?= h($stop['Station_Name']) ?></li><?php endforeach; ?>
    </ol>
</section>
<?php endforeach; ?>
<?php if (!$routes): ?><p class="panel">No routes yet. Add the first one above.</p><?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
