<?php
// FEATURE 08: choose a journey, see the price, then pay.
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../01_passenger_registration/queries.php';
require __DIR__ . '/../04_station_database/queries.php';
require __DIR__ . '/../06_fare_management/queries.php';
require __DIR__ . '/../09_discounts/queries.php';
require __DIR__ . '/queries.php';

$stations = station_options($db);
$nid = field($_GET, 'nid');
$from = (int)field($_GET, 'from');
$to = (int)field($_GET, 'to');
$travelDate = field($_GET, 'travel_date') ?: date('Y-m-d');

$error = handle_post($db, function ($action) use ($db, $nid, $from, $to, $travelDate) {
    $method = field($_POST, 'pay_method');
    if (!in_array($method, PAY_METHODS, true)) {
        throw new UserError('Choose a payment method.');
    }
    // The price is worked out again here and never taken from the form.
    $quote = quote_ticket($db, $nid, $from, $to, $travelDate);
    if (field($_POST, 'shown_price') !== $quote['payable']) {
        throw new UserError('The price has changed to ' . money($quote['payable']) . '. Check it and pay again.');
    }
    $id = buy_ticket($db, $quote, $travelDate, $method);
    done('Ticket bought.', "ticket.php?id=$id");
});

$quote = null;
if ($nid !== '') {
    try {
        $quote = quote_ticket($db, $nid, $from, $to, $travelDate);
    } catch (UserError $e) {
        $error = $e->getMessage();
    }
}

$title = 'Buy a ticket';
$intro = 'A single journey ticket is for one trip on one date. Students and Freedom Fighters get their discount automatically.';
require __DIR__ . '/../../includes/header.php';
?>
<section class="panel">
    <form method="get">
        <div class="fields">
            <div><label for="nid">Passenger NID</label><input id="nid" name="nid" inputmode="numeric" maxlength="17" required value="<?= h($nid) ?>"></div>
            <div><label for="from">From</label><select id="from" name="from" required><?= options(['' => 'Choose a station'] + $stations, $from ?: '') ?></select></div>
            <div><label for="to">To</label><select id="to" name="to" required><?= options(['' => 'Choose a station'] + $stations, $to ?: '') ?></select></div>
            <div><label for="travel_date">Travel date</label><input id="travel_date" type="date" name="travel_date" required min="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d', strtotime('+' . MAX_DAYS_AHEAD . ' days')) ?>" value="<?= h($travelDate) ?>"></div>
        </div>
        <div class="actions"><button>Show price</button><a href="tickets.php">See tickets sold</a><a href="../01_passenger_registration/form.php">Register a passenger</a></div>
    </form>
</section>
<?php if ($quote): ?>
<form method="post" class="ticket">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="buy">
    <input type="hidden" name="shown_price" value="<?= h($quote['payable']) ?>">
    <p class="journey"><?= h($stations[$from]) ?> <span>to</span> <?= h($stations[$to]) ?></p>
    <dl class="facts">
        <div><dt>Passenger</dt><dd><?= h($quote['passenger']['First_Name'] . ' ' . $quote['passenger']['Last_Name']) ?></dd></div>
        <div><dt>Travel date</dt><dd><?= show_date($travelDate) ?></dd></div>
        <div><dt>Route</dt><dd><?= h($quote['route']['Direction']) ?></dd></div>
        <div><dt>Trains that day</dt><dd><?= h($quote['route']['Trains']) ?>, <?= show_time($quote['route']['First_Departure']) ?> to <?= show_time($quote['route']['Last_Departure']) ?></dd></div>
        <div><dt>Full fare</dt><dd><?= money($quote['fare']['Amount']) ?></dd></div>
        <div><dt>Discount</dt><dd><?= $quote['discount'] ? h($quote['discount']['Discount_Type'] . ', ' . (float)$quote['discount']['Percentage'] . '%') : 'None' ?></dd></div>
        <div><dt>To pay</dt><dd class="big"><?= money($quote['payable']) ?></dd></div>
    </dl>
    <?php if ($quote['passenger']['Passenger_Type'] === 'Student' && $quote['passenger']['ID_Valid_Until'] < $travelDate): ?>
        <p class="hint">No student discount: the student ID expires before the travel date.</p>
    <?php endif; ?>
    <fieldset><legend>Pay with</legend>
        <div class="choices"><?php foreach (PAY_METHODS as $m): ?><label><input type="radio" name="pay_method" required value="<?= h($m) ?>"<?= field($_POST, 'pay_method') === $m ? ' checked' : '' ?>><?= h($m) ?></label><?php endforeach; ?></div>
        <p class="hint">This is a demo. No money is taken.</p>
    </fieldset>
    <div class="actions"><button>Buy ticket</button></div>
</form>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
