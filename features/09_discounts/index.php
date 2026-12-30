<?php
// FEATURE 09: manage discounts and track how they are used.
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/queries.php';

$discounts = array_column(list_discounts($db), null, 'Discount_ID');
$edit = $discounts[(int)field($_GET, 'edit')] ?? null;

$error = handle_post($db, function ($action) use ($db, $edit) {
    if ($action === 'save') {
        save_discount($db, $edit, read_discount_form($_POST));
        done($edit ? 'Discount updated.' : 'Discount added.', 'index.php');
    }
    if ($action === 'delete') {
        delete_discount($db, (int)field($_POST, 'id'));
        done('Discount deleted.', 'index.php');
    }
});
if ($error && field($_POST, 'action') === 'save') {
    $values = $_POST;
} elseif ($edit) {
    $values = ['discount_type' => $edit['Discount_Type'], 'percentage' => (string)(float)$edit['Percentage'],
               'valid_from' => $edit['Valid_From'], 'valid_to' => $edit['Valid_To']];
} else {
    $values = ['valid_from' => date('Y-m-d')];
}
$who = ['Student' => 'Students with a valid ID', 'Freedom Fighter' => 'Freedom Fighters', 'General' => 'Everyone'];

$title = 'Discounts';
$intro = 'Discounts apply when a ticket is bought. If a passenger qualifies for more than one, the largest is used.';
require __DIR__ . '/../../includes/header.php';
?>
<section class="panel"><div class="table"><table>
    <thead><tr><th>Type</th><th>Who gets it</th><th class="num">Percentage</th><th>Valid</th><th>Status</th><th class="num">Tickets</th><th class="num">Passengers saved</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($discounts as $d): ?>
        <tr>
            <td><?= h($d['Discount_Type']) ?></td><td><?= h($who[$d['Discount_Type']]) ?></td>
            <td class="num"><?= h((float)$d['Percentage']) ?>%</td>
            <td><?= show_date($d['Valid_From']) ?> to <?= show_date($d['Valid_To']) ?></td>
            <td><?= status_badge($d['State']) ?></td>
            <td class="num"><?= h($d['Ticket_Count']) ?></td><td class="num"><?= money($d['Total_Saved']) ?></td>
            <td><div class="actions"><a href="?edit=<?= h($d['Discount_ID']) ?>">Edit</a><?= delete_button(['id' => $d['Discount_ID']], 'Delete this discount?') ?></div></td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$discounts): ?><tr><td colspan="8">No discounts yet. Add the first one below.</td></tr><?php endif; ?>
    </tbody>
</table></div><p class="hint">Cancelled tickets are not counted.</p></section>
<form method="post" class="panel">
    <h2><?= $edit ? 'Edit discount' : 'Add a discount' ?></h2>
    <?= csrf_field() ?><input type="hidden" name="action" value="save">
    <div class="fields">
        <div><label for="discount_type">Who gets it</label><select id="discount_type" name="discount_type" required><?= options(['' => 'Choose'] + $who, field($values, 'discount_type')) ?></select></div>
        <div><label for="percentage">Percentage off</label><input id="percentage" type="number" name="percentage" min="1" max="100" step="0.01" required value="<?= h(field($values, 'percentage')) ?>"></div>
        <div><label for="valid_from">Valid from</label><input id="valid_from" type="date" name="valid_from" required value="<?= h(field($values, 'valid_from')) ?>"></div>
        <div><label for="valid_to">Valid to</label><input id="valid_to" type="date" name="valid_to" required value="<?= h(field($values, 'valid_to')) ?>"></div>
    </div>
    <div class="actions"><button><?= $edit ? 'Save changes' : 'Add discount' ?></button><?php if ($edit): ?><a class="button plain" href="index.php">Cancel</a><?php endif; ?></div>
</form>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
