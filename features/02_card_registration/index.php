<?php
// FEATURE 02: register an MRT Pass card and link it to a passenger.
// Step 1 asks for the NID. Step 2 shows the card form, plus the passenger
// form if that NID is new.
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../01_passenger_registration/queries.php';
require __DIR__ . '/queries.php';

$nid = field($_GET, 'nid');
$error = '';
if ($nid !== '' && !preg_match('/^(\d{10}|\d{13}|\d{17})$/D', $nid)) {
    $error = 'NID must have 10, 13 or 17 digits.';
    $nid = '';
}
$passenger = $nid !== '' ? find_passenger($db, $nid) : null;
$values = ['nid' => $nid, 'card_id' => next_card_id($db), 'card_type' => 'Regular', 'balance' => '0',
           'issue_date' => date('Y-m-d'), 'expiry_date' => date('Y-m-d', strtotime('+1 year'))];

$postError = handle_post($db, function ($action) use ($db, $nid) {
    if ($nid === '') {
        throw new UserError('Enter the passenger\'s NID first.');
    }
    $card = read_card_form($_POST);
    // Passenger and card are saved together, or not at all.
    $db->beginTransaction();
    if (!find_passenger($db, $nid)) {
        insert_passenger($db, read_passenger_form(['nid' => $nid] + $_POST));
    }
    check_card_type(find_passenger($db, $nid), $card['card_type']);
    insert_card($db, $nid, $card);
    $db->commit();
    done('Card ' . $card['card_id'] . ' registered.', '../03_card_information/card.php?id=' . urlencode($card['card_id']));
});
if ($postError) {
    $error = $postError;
    $values = ['nid' => $nid] + $_POST;
}

$title = 'Register a card';
$intro = 'Every MRT Pass belongs to one passenger. A passenger can have more than one card.';
require __DIR__ . '/../../includes/header.php';
?>
<section class="panel">
    <form method="get" class="filters">
        <div><label for="find-nid">Passenger NID</label><input id="find-nid" name="nid" inputmode="numeric" maxlength="17" required value="<?= h($nid ?: field($_GET, 'nid')) ?>"></div>
        <button>Continue</button>
    </form>
    <p class="hint">If this NID is not registered yet, you can add the passenger on the next step.</p>
</section>
<?php if ($nid !== ''): ?>
<form method="post" class="panel">
    <?= csrf_field() ?>
    <?php if ($passenger): ?>
        <h2>Passenger</h2>
        <dl class="facts">
            <div><dt>Name</dt><dd><?= h($passenger['First_Name'] . ' ' . $passenger['Last_Name']) ?></dd></div>
            <div><dt>Type</dt><dd><?= h($passenger['Passenger_Type']) ?></dd></div>
            <div><dt>Age</dt><dd><?= h($passenger['Age']) ?></dd></div>
            <div><dt>Cards already issued</dt><dd><?= h($passenger['Card_Count']) ?></dd></div>
        </dl>
    <?php else: ?>
        <h2>New passenger</h2>
        <?php $lockNid = true; require __DIR__ . '/../01_passenger_registration/passenger_fields.php'; ?>
    <?php endif; ?>
    <fieldset>
        <legend>Card</legend>
        <div class="fields">
            <div><label for="card_id">Card ID</label><input id="card_id" name="card_id" maxlength="30" required value="<?= h(field($values, 'card_id')) ?>"></div>
            <div><label for="card_type">Card type</label><select id="card_type" name="card_type"><?= options(array_combine(CARD_TYPES, CARD_TYPES), field($values, 'card_type')) ?></select></div>
            <div><label for="issue_date">Issue date</label><input id="issue_date" type="date" name="issue_date" required value="<?= h(field($values, 'issue_date')) ?>"></div>
            <div><label for="expiry_date">Expiry date</label><input id="expiry_date" type="date" name="expiry_date" required value="<?= h(field($values, 'expiry_date')) ?>"></div>
            <div><label for="balance">Starting balance (Tk)</label><input id="balance" type="number" name="balance" min="0" max="10000" step="0.01" required value="<?= h(field($values, 'balance')) ?>"></div>
        </div>
    </fieldset>
    <div class="actions"><button><?= $passenger ? 'Register card' : 'Register passenger and card' ?></button></div>
</form>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
