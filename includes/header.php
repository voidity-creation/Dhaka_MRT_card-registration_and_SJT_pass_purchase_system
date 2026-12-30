<?php
// Page top and navigation. A page sets $title, and may set $intro and $error.
$features = [
    '01_passenger_registration' => 'Passengers',
    '02_card_registration'      => 'Register a card',
    '03_card_information'       => 'Card information',
    '04_station_database'       => 'Stations',
    '05_route_management'       => 'Routes',
    '06_fare_management'        => 'Fares',
    '07_train_schedule'         => 'Train schedule',
    '08_ticket_purchase'        => 'Buy a ticket',
    '09_discounts'              => 'Discounts',
];
$currentFeature = basename(dirname($_SERVER['SCRIPT_FILENAME']));
$message = $_SESSION['message'] ?? '';
unset($_SESSION['message']);
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?> | Dhaka MRT</title>
<link rel="stylesheet" href="<?= $base ?>assets/style.css">
</head>
<body>
<a class="skip" href="#content">Skip to content</a>
<aside class="side">
    <a class="brand" href="<?= $base ?>index.php"><span class="line-mark">6</span> Dhaka MRT</a>
    <nav aria-label="Features">
        <ol class="nav-line">
        <?php foreach ($features as $folder => $label): ?>
            <li><a href="<?= $base ?>features/<?= $folder ?>/index.php"<?= $folder === $currentFeature ? ' aria-current="page"' : '' ?>><?= h($label) ?></a></li>
        <?php endforeach; ?>
        </ol>
    </nav>
</aside>
<main id="content">
<h1><?= h($title) ?></h1>
<?php if (!empty($intro)): ?><p class="intro"><?= h($intro) ?></p><?php endif; ?>
<?php if ($message): ?><p class="alert good" role="status"><?= h($message) ?></p><?php endif; ?>
<?php if (!empty($error)): ?><p class="alert bad" role="alert"><?= h($error) ?></p><?php endif; ?>
