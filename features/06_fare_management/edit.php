<?php
// FEATURE 06: set the fare between two stations and see its history.
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../04_station_database/queries.php';
require __DIR__ . '/queries.php';

$stations = station_options($db);
$from = (int)field($_GET, 'from');
$to = (int)field($_GET, 'to');
if (!isset($stations[$from], $stations[$to]) || $from === $to) {
    not_found('Choose two different stations on the Fares page.');
}
$self = "edit.php?from=$from&to=$to";

$error = handle_post($db, function ($action) use ($db, $from, $to, $self) {
    if ($action === 'set') {
        $amount = require_amount(field($_POST, 'amount'), 'Fare', 1, 10000);
        $date = require_date(field($_POST, 'effective_date'), 'Effective date');
        if ($date < date('Y-m-d')) {
            throw new UserError('Effective date cannot be in the past.');
        }
        $db->beginTransaction();
        set_fare($db, $from, $to, $amount, $date);
        if (isset($_POST['both_ways'])) {
            set_fare($db, $to, $from, $amount, $date);
        }
        $db->commit();
        done('Fare saved. It applies from ' . show_date($date) . '.', $self);
    }
    if ($action === 'delete') {
        delete_fare($db, (int)field($_POST, 'fare_id'));
        done('Fare deleted.', $self);
    }
});
$history = fare_history($db, $from, $to);
$current = find_fare($db, $from, $to, date('Y-m-d'));

$title = $stations[$from] . ' to ' . $stations[$to];
$intro = $current ? 'The fare today is ' . money($current['Amount']) . '.' : 'No fare is set for today.';
require __DIR__ . '/../../includes/header.php';
?>
<div class="columns">
    <form method="post" class="panel">
        <h2>Set a new fare</h2>
        <?= csrf_field() ?><input type="hidden" name="action" value="set">
        <div class="fields">
            <div><label for="amount">Fare (Tk)</label><input id="amount" type="number" name="amount" min="1" max="10000" step="0.01" required value="<?= h(field($_POST, 'amount')) ?>"></div>
            <div><label for="effective_date">Effective from</label><input id="effective_date" type="date" name="effective_date" min="<?= date('Y-m-d') ?>" required value="<?= h(field($_POST, 'effective_date') ?: date('Y-m-d')) ?>"></div>
            <div class="wide choices"><label><input type="checkbox" name="both_ways" value="1"<?= $error && !isset($_POST['both_ways']) ? '' : ' checked' ?>>Use the same fare for <?= h($stations[$to] . ' to ' . $stations[$from]) ?></label></div>
        </div>
        <div class="actions"><button>Save fare</button><a class="button plain" href="index.php">Back to fares</a></div>
    </form>
    <section class="panel">
        <h2>Fare history</h2>
        <div class="table"><table>
            <thead><tr><th>Effective from</th><th class="num">Fare</th><th class="num">Tickets sold</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($history as $f): ?>
                <tr><td><?= show_date($f['Effective_Date']) ?><?= $current && $f['Fare_ID'] === $current['Fare_ID'] ? ' ' . status_badge('Running') : '' ?></td>
                    <td class="num"><?= money($f['Amount']) ?></td><td class="num"><?= h($f['Ticket_Count']) ?></td>
                    <td><?= delete_button(['fare_id' => $f['Fare_ID']], 'Delete this fare?') ?></td></tr>
            <?php endforeach; ?>
            <?php if (!$history): ?><tr><td colspan="4">No fares yet.</td></tr><?php endif; ?>
            </tbody>
        </table></div>
    </section>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
