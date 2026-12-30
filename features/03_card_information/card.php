<?php
// FEATURE 03: one card - details, top-up, edit, delete.
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../01_passenger_registration/queries.php';
require __DIR__ . '/../02_card_registration/queries.php';
require __DIR__ . '/queries.php';

$cardId = field($_GET, 'id');
$card = find_card($db, $cardId) ?: not_found('No card has this ID.');
$cardId = $card['Card_ID'];
$self = 'card.php?id=' . urlencode($cardId);

$error = handle_post($db, function ($action) use ($db, $card, $cardId, $self) {
    if ($action === 'topup') {
        $amount = require_amount(field($_POST, 'amount'), 'Top-up amount', 1, 10000);
        top_up_card($db, $cardId, $amount);
        done(money($amount) . ' added to the card.', $self);
    }
    if ($action === 'update') {
        $new = read_card_form(['card_id' => $cardId, 'balance' => '0'] + $_POST);
        $status = field($_POST, 'status');
        if (!in_array($status, CARD_STATUSES, true)) {
            throw new UserError('Choose a status.');
        }
        if ($new['card_type'] !== $card['Card_Type']) {
            check_card_type(find_passenger($db, $card['NID']), $new['card_type']);
        }
        if ($status === 'Active' && $new['expiry_date'] < date('Y-m-d')) {
            throw new UserError('An active card needs an expiry date that has not passed.');
        }
        update_card($db, $cardId, $new['card_type'], $new['issue_date'], $new['expiry_date'], $status);
        done('Card updated.', $self);
    }
    if ($action === 'delete') {
        if ((float)$card['Balance'] > 0) {
            throw new UserError('Not deleted: this card still has a balance. Block it instead.');
        }
        delete_card($db, $cardId);
        done("Card $cardId deleted.", 'index.php');
    }
});
$card = find_card($db, $cardId);
$edit = $error && field($_POST, 'action') === 'update' ? $_POST : [
    'card_type' => $card['Card_Type'], 'issue_date' => $card['Issue_Date'],
    'expiry_date' => $card['Expiry_Date'], 'status' => $card['Shown_Status'],
];

$title = 'Card ' . $cardId;
require __DIR__ . '/../../includes/header.php';
?>
<div class="columns" style="margin-top:20px">
    <div>
        <div class="pass">
            <div class="head"><span>MRT Pass, <?= h($card['Card_Type']) ?></span><?= status_badge($card['Shown_Status']) ?></div>
            <div><strong><?= h($card['Card_ID']) ?></strong><br><?= h($card['Passenger_Name']) ?></div>
            <div>Balance <?= money($card['Balance']) ?></div>
        </div>
        <form method="post" class="panel" style="margin-top:22px">
            <h2>Top up</h2>
            <?= csrf_field() ?><input type="hidden" name="action" value="topup">
            <label for="amount">Amount (Tk)</label><input id="amount" type="number" name="amount" min="1" max="10000" step="0.01" required>
            <div class="actions"><button>Top up card</button></div>
        </form>
    </div>
    <div>
        <section class="panel">
            <h2>Details</h2>
            <dl class="facts">
                <div><dt>Passenger NID</dt><dd><a href="../01_passenger_registration/form.php?nid=<?= urlencode($card['NID']) ?>"><?= h($card['NID']) ?></a></dd></div>
                <div><dt>Registered on</dt><dd><?= show_date($card['Reg_Date']) ?></dd></div>
                <div><dt>Issue date</dt><dd><?= show_date($card['Issue_Date']) ?></dd></div>
                <div><dt>Expiry date</dt><dd><?= show_date($card['Expiry_Date']) ?></dd></div>
                <div><dt>Email</dt><dd><?= h($card['Email'] ?? '-') ?></dd></div>
            </dl>
        </section>
        <form method="post" class="panel">
            <h2>Change card</h2>
            <?= csrf_field() ?><input type="hidden" name="action" value="update">
            <div class="fields">
                <div><label for="card_type">Card type</label><select id="card_type" name="card_type"><?= options(array_combine(CARD_TYPES, CARD_TYPES), field($edit, 'card_type')) ?></select></div>
                <div><label for="status">Status</label><select id="status" name="status"><?= options(array_combine(CARD_STATUSES, CARD_STATUSES), field($edit, 'status')) ?></select></div>
                <div><label for="issue_date">Issue date</label><input id="issue_date" type="date" name="issue_date" required value="<?= h(field($edit, 'issue_date')) ?>"></div>
                <div><label for="expiry_date">Expiry date</label><input id="expiry_date" type="date" name="expiry_date" required value="<?= h(field($edit, 'expiry_date')) ?>"></div>
            </div>
            <div class="actions"><button>Save changes</button></div>
        </form>
        <?= delete_button([], "Delete card $cardId? This cannot be undone.", 'delete', 'Delete this card') ?>
    </div>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
