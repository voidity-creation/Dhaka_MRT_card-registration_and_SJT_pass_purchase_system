<?php
// FEATURE 07: add, edit and delete trains.
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/queries.php';

$trains = array_column(list_trains($db), null, 'Train_ID');
$edit = $trains[(int)field($_GET, 'edit')] ?? null;

$error = handle_post($db, function ($action) use ($db, $edit) {
    if ($action === 'save') {
        save_train(
            $db,
            $edit ? (int)$edit['Train_ID'] : null,
            require_text(field($_POST, 'train_no'), 'Train number', 20),
            require_whole_number(field($_POST, 'coaches'), 'Coaches', 1, 20),
            require_whole_number(field($_POST, 'capacity'), 'Capacity', 1, 10000)
        );
        done($edit ? 'Train updated.' : 'Train added.', 'trains.php');
    }
    if ($action === 'delete') {
        delete_train($db, (int)field($_POST, 'id'));
        done('Train deleted.', 'trains.php');
    }
});
$values = $error && field($_POST, 'action') === 'save' ? $_POST
    : ($edit ? ['train_no' => $edit['Train_No'], 'coaches' => (string)$edit['No_of_Coaches'], 'capacity' => (string)$edit['Capacity']] : ['coaches' => '6']);

$title = 'Trains';
require __DIR__ . '/../../includes/header.php';
?>
<p><a href="index.php">Back to the schedule</a></p>
<form method="post" class="panel">
    <h2><?= $edit ? 'Edit ' . h($edit['Train_No']) : 'Add a train' ?></h2>
    <?= csrf_field() ?><input type="hidden" name="action" value="save">
    <div class="fields">
        <div><label for="train_no">Train number</label><input id="train_no" name="train_no" maxlength="20" required placeholder="MRT-25" value="<?= h(field($values, 'train_no')) ?>"></div>
        <div><label for="coaches">Coaches</label><input id="coaches" type="number" name="coaches" min="1" max="20" required value="<?= h(field($values, 'coaches')) ?>"></div>
        <div><label for="capacity">Capacity (passengers)</label><input id="capacity" type="number" name="capacity" min="1" max="10000" required value="<?= h(field($values, 'capacity')) ?>"></div>
    </div>
    <div class="actions"><button><?= $edit ? 'Save changes' : 'Add train' ?></button><?php if ($edit): ?><a class="button plain" href="trains.php">Cancel</a><?php endif; ?></div>
</form>
<section class="panel"><div class="table"><table>
    <thead><tr><th>Train</th><th class="num">Coaches</th><th class="num">Capacity</th><th class="num">Departures</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($trains as $t): ?>
        <tr><td><?= h($t['Train_No']) ?></td><td class="num"><?= h($t['No_of_Coaches']) ?></td><td class="num"><?= h($t['Capacity']) ?></td>
            <td class="num"><a href="index.php?day=&amp;train_id=<?= h($t['Train_ID']) ?>"><?= h($t['Departures']) ?></a></td>
            <td><div class="actions"><a href="?edit=<?= h($t['Train_ID']) ?>">Edit</a><?= delete_button(['id' => $t['Train_ID']], 'Delete ' . $t['Train_No'] . '?') ?></div></td></tr>
    <?php endforeach; ?>
    <?php if (!$trains): ?><tr><td colspan="5">No trains yet. Add the first one above.</td></tr><?php endif; ?>
    </tbody>
</table></div></section>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
