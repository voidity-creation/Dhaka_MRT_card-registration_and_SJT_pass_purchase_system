<?php
// FEATURE 04: list, search and delete stations.
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/queries.php';

$error = handle_post($db, function ($action) use ($db) {
    if ($action === 'delete') {
        $station = find_station($db, (int)field($_POST, 'id'));
        if (!$station) {
            throw new UserError('This station no longer exists.');
        }
        try {
            delete_station($db, (int)$station['Station_ID']);
        } catch (PDOException $e) {
            throw (int)$e->errorInfo[1] === 1451
                ? new UserError('Not deleted: ' . $station['Station_Name'] . ' is used by a route, a fare or a trip.') : $e;
        }
        done('Station deleted.', 'index.php');
    }
});
$search = field($_GET, 'search');
$stations = list_stations($db, $search);

$title = 'Stations';
$intro = 'Routes, fares and tickets all use the stations listed here.';
require __DIR__ . '/../../includes/header.php';
?>
<section class="panel">
    <form method="get" class="filters">
        <div><label for="search">Search by station or area</label><input id="search" name="search" value="<?= h($search) ?>"></div>
        <button>Search</button>
        <?php if ($search !== ''): ?><a class="button plain" href="index.php">Show all</a><?php endif; ?>
        <a class="button plain" href="form.php">Add a station</a>
    </form>
    <div class="table"><table>
        <thead><tr><th class="num">ID</th><th>Station</th><th>Area</th><th class="num">Latitude</th><th class="num">Longitude</th><th>Exit gates</th><th class="num">Routes</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($stations as $s): ?>
            <tr>
                <td class="num"><?= h($s['Station_ID']) ?></td>
                <td><?= h($s['Station_Name']) ?></td>
                <td><?= h($s['Area'] ?? '-') ?></td>
                <td class="num"><?= h($s['Latitude'] ?? '-') ?></td>
                <td class="num"><?= h($s['Longitude'] ?? '-') ?></td>
                <td><?= h($s['Gates'] ?? '-') ?></td>
                <td class="num"><?= h($s['Route_Count']) ?></td>
                <td><div class="actions"><a href="form.php?id=<?= h($s['Station_ID']) ?>">Edit</a>
                    <?= delete_button(['id' => $s['Station_ID']], 'Delete ' . $s['Station_Name'] . '?') ?></div></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$stations): ?><tr><td colspan="8">No stations found.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</section>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
