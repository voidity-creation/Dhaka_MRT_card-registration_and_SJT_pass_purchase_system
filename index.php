<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/features/05_route_management/queries.php';

$routes = list_routes($db);
$mapRoute = reset($routes) ?: null;
$counts = $db->query("
    SELECT (SELECT COUNT(*) FROM Passenger)     AS passengers,
           (SELECT COUNT(*) FROM MRT_Pass_Card) AS cards,
           (SELECT COUNT(*) FROM Station)       AS stations,
           (SELECT COUNT(*) FROM Schedule)      AS departures,
           (SELECT COUNT(*) FROM SJT_Ticket)    AS tickets
")->fetch();

$groups = [
    'Passengers and cards' => [
        ['01_passenger_registration', 'Passengers', "Register people and keep their details up to date. {$counts['passengers']} registered."],
        ['02_card_registration', 'Register a card', 'Issue an MRT Pass to a new or existing passenger.'],
        ['03_card_information', 'Card information', "Look up a card, top it up, or block it. {$counts['cards']} issued."],
    ],
    'Line and fares' => [
        ['04_station_database', 'Stations', "Areas, coordinates and exit gates for {$counts['stations']} stations."],
        ['05_route_management', 'Routes', 'The order of stations in each direction.'],
        ['06_fare_management', 'Fares', 'Check or change the fare between two stations.'],
    ],
    'Trains and tickets' => [
        ['07_train_schedule', 'Train schedule', "{$counts['departures']} departures by day, route and train."],
        ['08_ticket_purchase', 'Buy a ticket', "Single journey tickets. {$counts['tickets']} sold."],
        ['09_discounts', 'Discounts', 'Half fare for students, and other discounts.'],
    ],
];

$title = 'MRT Pass and single journey tickets';
$intro = $mapRoute ? $mapRoute['Line_Name'] . ', ' . $mapRoute['Direction'] . '. Choose a station to see its details.' : '';
require __DIR__ . '/includes/header.php';
?>
<?php if ($mapRoute && $mapRoute['stations']): ?>
<div class="map" tabindex="0" role="region" aria-label="Line map">
    <ol>
    <?php foreach ($mapRoute['stations'] as $stop): ?>
        <li><a href="features/04_station_database/form.php?id=<?= h($stop['Station_ID']) ?>"><?= h($stop['Station_Name']) ?></a></li>
    <?php endforeach; ?>
    </ol>
</div>
<?php endif; ?>
<div class="tasks">
<?php foreach ($groups as $group => $items): ?>
    <section>
        <h2><?= h($group) ?></h2>
        <ul>
        <?php foreach ($items as [$folder, $name, $text]): ?>
            <li><a href="features/<?= $folder ?>/index.php"><?= h($name) ?></a><p><?= h($text) ?></p></li>
        <?php endforeach; ?>
        </ul>
    </section>
<?php endforeach; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
