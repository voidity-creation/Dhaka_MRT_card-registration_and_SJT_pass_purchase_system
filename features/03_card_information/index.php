<?php
// FEATURE 03: list and search cards.
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/queries.php';

$search = field($_GET, 'search');
$status = field($_GET, 'status');
$cards = list_cards($db, $search, $status);

$title = 'Card information';
$intro = 'Open a card to top it up, change its details, or block it.';
require __DIR__ . '/../../includes/header.php';
?>
<section class="panel">
    <form method="get" class="filters">
        <div><label for="search">Search by card ID, NID or name</label><input id="search" name="search" placeholder="MRT1001" value="<?= h($search) ?>"></div>
        <div><label for="status">Status</label><select id="status" name="status"><?= options(['' => 'Any status'] + array_combine(CARD_STATUSES, CARD_STATUSES), $status) ?></select></div>
        <button>Search</button>
        <?php if ($search !== '' || $status !== ''): ?><a class="button plain" href="index.php">Show all</a><?php endif; ?>
        <a class="button plain" href="../02_card_registration/index.php">Register a card</a>
    </form>
    <div class="table"><table>
        <thead><tr><th>Card ID</th><th>Passenger</th><th>Type</th><th>Issued</th><th>Expires</th><th class="num">Balance</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($cards as $c): ?>
            <tr>
                <td><a href="card.php?id=<?= urlencode($c['Card_ID']) ?>"><?= h($c['Card_ID']) ?></a></td>
                <td><?= h($c['Passenger_Name']) ?></td>
                <td><?= h($c['Card_Type']) ?></td>
                <td class="nowrap"><?= show_date($c['Issue_Date']) ?></td>
                <td class="nowrap"><?= show_date($c['Expiry_Date']) ?></td>
                <td class="num"><?= money($c['Balance']) ?></td>
                <td><?= status_badge($c['Shown_Status']) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$cards): ?><tr><td colspan="7">No cards found. Try another search or register a card.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</section>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
