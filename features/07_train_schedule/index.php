<?php
// FEATURE 07: view the schedule by day, route and train.
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../05_route_management/queries.php';
require __DIR__ . '/queries.php';

$error = handle_post($db, function ($action) use ($db) {
    if ($action === 'delete') {
        delete_schedule($db, (int)field($_POST, 'id'));
        done('Departure deleted.', 'index.php');
    }
});

// The first visit shows today's trains.
$day = isset($_GET['day']) ? field($_GET, 'day') : date('l');
$routeId = (int)field($_GET, 'route_id');
$trainId = (int)field($_GET, 'train_id');
$summary = schedule_summary($db, $day, $routeId, $trainId);
$perPage = 50;
$pages = max(1, (int)ceil($summary['Total'] / $perPage));
$page = min($pages, max(1, (int)field($_GET, 'page')));
$schedules = list_schedules($db, $day, $routeId, $trainId, $perPage, ($page - 1) * $perPage);
$trains = array_column(list_trains($db), 'Train_No', 'Train_ID');
$pageLink = fn($n) => '?' . h(http_build_query(['day' => $day, 'route_id' => $routeId ?: '', 'train_id' => $trainId ?: '', 'page' => $n]));

$title = 'Train schedule';
$intro = 'Times are the departure from the first station and the arrival at the last station of the route.';
require __DIR__ . '/../../includes/header.php';
?>
<section class="panel">
    <form method="get" class="filters">
        <div><label for="day">Day</label><select id="day" name="day"><?= options(['' => 'All days'] + array_combine(WEEK_DAYS, WEEK_DAYS), $day) ?></select></div>
        <div><label for="route_id">Route</label><select id="route_id" name="route_id"><?= options(['' => 'All routes'] + route_options($db), $routeId ?: '') ?></select></div>
        <div><label for="train_id">Train</label><select id="train_id" name="train_id"><?= options(['' => 'All trains'] + $trains, $trainId ?: '') ?></select></div>
        <button>Show trains</button>
    </form>
    <div class="actions"><a href="form.php">Add a departure</a><a href="trains.php">Manage trains</a></div>
</section>
<section class="panel">
    <dl class="facts">
        <div><dt>Departures</dt><dd class="big"><?= h($summary['Total']) ?></dd></div>
        <div><dt>First departure</dt><dd class="big"><?= $summary['Total'] ? show_time($summary['First_Departure']) : '-' ?></dd></div>
        <div><dt>Last departure</dt><dd class="big"><?= $summary['Total'] ? show_time($summary['Last_Departure']) : '-' ?></dd></div>
    </dl>
</section>
<section class="panel">
    <div class="table"><table>
        <thead><tr><th>Departs</th><th>Arrives</th><th>Route</th><th>Train</th><th class="num">Coaches</th><th class="num">Capacity</th><th>Days</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($schedules as $s): ?>
            <tr>
                <td class="nowrap"><?= show_time($s['Departure_Time']) ?></td>
                <td class="nowrap"><?= show_time($s['Arrival_Time']) ?></td>
                <td><?= h($s['Direction']) ?></td>
                <td class="nowrap"><?= h($s['Train_No']) ?></td>
                <td class="num"><?= h($s['No_of_Coaches']) ?></td>
                <td class="num"><?= h($s['Capacity']) ?></td>
                <td><?= h($s['Operating_Days']) ?></td>
                <td><div class="actions"><a href="form.php?id=<?= h($s['Schedule_ID']) ?>">Edit</a><?= delete_button(['id' => $s['Schedule_ID']], 'Delete this departure?') ?></div></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$schedules): ?><tr><td colspan="8">No trains match. Choose another day, route or train.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
    <?php if ($pages > 1): ?>
    <div class="pages">
        <?php if ($page > 1): ?><a href="<?= $pageLink($page - 1) ?>">Previous</a><?php endif; ?>
        <span>Page <?= $page ?> of <?= $pages ?></span>
        <?php if ($page < $pages): ?><a href="<?= $pageLink($page + 1) ?>">Next</a><?php endif; ?>
    </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
