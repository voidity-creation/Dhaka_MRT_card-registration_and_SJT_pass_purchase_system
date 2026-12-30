<?php
// FEATURE 06: fare calculator and full fare chart.
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../04_station_database/queries.php';
require __DIR__ . '/queries.php';

$stations = station_options($db);
$matrix = fare_matrix($db);
$from = (int)field($_GET, 'from');
$to = (int)field($_GET, 'to');
$asked = isset($stations[$from], $stations[$to]);
$error = $asked && $from === $to ? 'Choose two different stations.' : '';

$title = 'Fares';
$intro = 'Today\'s single journey fares in Taka. Choose a fare in the chart to change it.';
require __DIR__ . '/../../includes/header.php';
?>
<section class="panel">
    <h2>Check a fare</h2>
    <form method="get" class="filters">
        <div><label for="from">From</label><select id="from" name="from" required><?= options(['' => 'Choose a station'] + $stations, $from ?: '') ?></select></div>
        <div><label for="to">To</label><select id="to" name="to" required><?= options(['' => 'Choose a station'] + $stations, $to ?: '') ?></select></div>
        <button>Check fare</button>
    </form>
    <?php if ($asked && $from !== $to): ?>
        <?php if (isset($matrix[$from][$to])): ?>
            <p class="journey" style="margin:0"><?= h($stations[$from]) ?> <span>to</span> <?= h($stations[$to]) ?>: <?= money($matrix[$from][$to]) ?></p>
        <?php else: ?><p>No fare is set for this journey.</p><?php endif; ?>
        <p class="actions" style="margin:12px 0 0"><a href="edit.php?from=<?= $from ?>&amp;to=<?= $to ?>">Change this fare</a><a href="../08_ticket_purchase/index.php?from=<?= $from ?>&amp;to=<?= $to ?>">Buy a ticket</a></p>
    <?php endif; ?>
</section>
<section class="panel">
    <h2>Fare chart</h2>
    <div class="table"><table class="matrix">
        <thead><tr><th>From / to</th><?php foreach ($stations as $name): ?><th scope="col"><?= h($name) ?></th><?php endforeach; ?></tr></thead>
        <tbody>
        <?php foreach ($stations as $source => $name): ?>
            <tr><th scope="row"><?= h($name) ?></th>
            <?php foreach ($stations as $dest => $destName): ?>
                <td><?php if ($source !== $dest): ?><a href="edit.php?from=<?= $source ?>&amp;to=<?= $dest ?>" title="<?= h("$name to $destName") ?>"><?= isset($matrix[$source][$dest]) ? h((float)$matrix[$source][$dest]) : 'Set' ?></a><?php endif; ?></td>
            <?php endforeach; ?></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
