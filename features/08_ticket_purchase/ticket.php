<?php
// FEATURE 08: one ticket - view, mark as used, cancel.
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/queries.php';

$id = (int)field($_GET, 'id');
$ticket = find_ticket($db, $id) ?: not_found('No ticket has this number.');

$error = handle_post($db, function ($action) use ($db, $id) {
    if ($action === 'use') {
        change_ticket_status($db, $id, 'Used');
        done('Ticket marked as used.', "ticket.php?id=$id");
    }
    if ($action === 'cancel') {
        change_ticket_status($db, $id, 'Cancelled');
        done('Ticket cancelled.', "ticket.php?id=$id");
    }
});

$title = 'Ticket ' . $id;
require __DIR__ . '/../../includes/header.php';
?>
<div class="ticket" style="margin-top:20px">
    <div class="head"><p class="journey"><?= h($ticket['Source_Name']) ?> <span>to</span> <?= h($ticket['Dest_Name']) ?></p><?= status_badge($ticket['Shown_Status']) ?></div>
    <dl class="facts">
        <div><dt>Passenger</dt><dd><?= h($ticket['Passenger_Name']) ?></dd></div>
        <div><dt>NID</dt><dd><?= h($ticket['NID']) ?></dd></div>
        <div><dt>Travel date</dt><dd><?= show_date($ticket['Travel_Date']) ?></dd></div>
        <div><dt>Bought</dt><dd><?= show_date($ticket['Purchase_Time']) ?>, <?= show_time($ticket['Purchase_Time']) ?></dd></div>
        <div><dt>Full fare</dt><dd><?= money($ticket['Full_Fare']) ?></dd></div>
        <div><dt>Discount</dt><dd><?= $ticket['Discount_Type'] ? h($ticket['Discount_Type'] . ', ' . (float)$ticket['Percentage'] . '%') : 'None' ?></dd></div>
        <div><dt>Paid</dt><dd class="big"><?= money($ticket['Amount_Paid']) ?></dd></div>
        <div><dt>Payment</dt><dd><?= h($ticket['Pay_Method']) ?><br><?= h($ticket['Txn_ID']) ?></dd></div>
    </dl>
</div>
<div class="actions">
    <?php if ($ticket['Shown_Status'] === 'Valid'): ?>
        <?php if ($ticket['Travel_Date'] === date('Y-m-d')): ?>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="use"><button>Mark as used</button></form>
        <?php endif; ?>
        <?= delete_button([], 'Cancel this ticket? It cannot be used after that.', 'cancel', 'Cancel ticket', 'Yes, cancel ticket') ?>
    <?php endif; ?>
    <a href="index.php">Buy another ticket</a><a href="tickets.php">See tickets sold</a>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
