<?php
// FEATURE 08: list and search tickets sold.
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/queries.php';

$search = field($_GET, 'search');
$status = field($_GET, 'status');
$tickets = list_tickets($db, $search, $status);
$statuses = ['Valid', 'Used', 'Cancelled', 'Expired'];

$title = 'Tickets sold';
$intro = 'The newest 200 tickets that match your search.';
require __DIR__ . '/../../includes/header.php';
?>
<section class="panel">
    <form method="get" class="filters">
        <div><label for="search">Search by ticket number, NID, name or transaction</label><input id="search" name="search" value="<?= h($search) ?>"></div>
        <div><label for="status">Status</label><select id="status" name="status"><?= options(['' => 'Any status'] + array_combine($statuses, $statuses), $status) ?></select></div>
        <button>Search</button>
        <a class="button plain" href="index.php">Buy a ticket</a>
    </form>
    <div class="table"><table>
        <thead><tr><th>Ticket</th><th>Passenger</th><th>Journey</th><th>Travel date</th><th>Discount</th><th class="num">Paid</th><th>Method</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($tickets as $t): ?>
            <tr>
                <td><a href="ticket.php?id=<?= h($t['Ticket_ID']) ?>">Ticket <?= h($t['Ticket_ID']) ?></a></td>
                <td><?= h($t['Passenger_Name']) ?></td>
                <td><?= h($t['Source_Name'] . ' to ' . $t['Dest_Name']) ?></td>
                <td class="nowrap"><?= show_date($t['Travel_Date']) ?></td>
                <td><?= $t['Discount_Type'] ? h($t['Discount_Type'] . ', ' . (float)$t['Percentage'] . '%') : 'None' ?></td>
                <td class="num"><?= money($t['Amount_Paid']) ?></td>
                <td><?= h($t['Pay_Method']) ?></td>
                <td><?= status_badge($t['Shown_Status']) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$tickets): ?><tr><td colspan="8">No tickets found.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</section>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
