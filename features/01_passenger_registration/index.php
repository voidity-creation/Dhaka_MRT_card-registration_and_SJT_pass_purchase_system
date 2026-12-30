<?php
// FEATURE 01: list, search and delete passengers.
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/queries.php';

$error = handle_post($db, function ($action) use ($db) {
    if ($action === 'delete') {
        delete_passenger($db, field($_POST, 'nid'));
        done('Passenger deleted.', 'index.php');
    }
});
$search = field($_GET, 'search');
$passengers = list_passengers($db, $search);

$title = 'Passengers';
$intro = 'The NID identifies each passenger and links them to their cards and tickets.';
require __DIR__ . '/../../includes/header.php';
?>
<section class="panel">
    <form method="get" class="filters">
        <div><label for="search">Search by NID, name, phone or email</label><input id="search" name="search" value="<?= h($search) ?>"></div>
        <button>Search</button>
        <?php if ($search !== ''): ?><a class="button plain" href="index.php">Show all</a><?php endif; ?>
        <a class="button plain" href="form.php">Register a passenger</a>
    </form>
    <div class="table"><table>
        <thead><tr><th>NID</th><th>Name</th><th class="num">Age</th><th>Type</th><th>Phone</th><th>Email</th><th>Address</th><th class="num">Cards</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($passengers as $p): ?>
            <tr>
                <td><?= h($p['NID']) ?></td>
                <td><?= h($p['First_Name'] . ' ' . $p['Last_Name']) ?></td>
                <td class="num"><?= h($p['Age']) ?></td>
                <td><?= h($p['Passenger_Type']) ?></td>
                <td><?= h($p['Phones']) ?></td>
                <td><?= h($p['Email'] ?? '-') ?></td>
                <td><?= h(implode(', ', array_filter([$p['House_No'], $p['Road'], $p['Area'], $p['City']])) ?: '-') ?></td>
                <td class="num"><?php if ($p['Card_Count']): ?><a href="../03_card_information/index.php?search=<?= urlencode($p['NID']) ?>"><?= h($p['Card_Count']) ?></a><?php else: ?>0<?php endif; ?></td>
                <td><div class="actions"><a href="form.php?nid=<?= urlencode($p['NID']) ?>">Edit</a>
                    <?= delete_button(['nid' => $p['NID']], 'Delete ' . $p['First_Name'] . ' ' . $p['Last_Name'] . '?') ?></div></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$passengers): ?><tr><td colspan="9">No passengers found. Try another search or register a new one.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</section>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
