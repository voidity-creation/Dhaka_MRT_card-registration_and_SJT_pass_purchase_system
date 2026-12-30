<?php
// FEATURE 08: Single journey ticket purchase. SQL and rules.
// Table: SJT_Ticket (uses Passenger, Fare, Route_Station, Schedule, Discount)

const PAY_METHODS = ['bKash', 'Nagad', 'Rocket', 'Card', 'Cash'];
const MAX_DAYS_AHEAD = 7;

/** Find a route that goes from one station to the other and has trains that day. */
function find_route_for_trip(PDO $db, int $from, int $to, string $day): ?array
{
    $stmt = $db->prepare('
        SELECT r.Route_ID, r.Line_Name, r.Direction, b.Sequence_No - a.Sequence_No AS Stops,
               COUNT(d.Schedule_ID) AS Trains, MIN(s.Departure_Time) AS First_Departure,
               MAX(s.Departure_Time) AS Last_Departure, MAX(s.Arrival_Time) AS Last_Arrival
        FROM Route_Station a
        JOIN Route_Station b ON b.Route_ID = a.Route_ID AND b.Sequence_No > a.Sequence_No
        JOIN Route r ON r.Route_ID = a.Route_ID
        JOIN Schedule s ON s.Route_ID = r.Route_ID
        JOIN Schedule_Operating_Day d ON d.Schedule_ID = s.Schedule_ID AND d.Operating_Day = ?
        WHERE a.Station_ID = ? AND b.Station_ID = ?
        GROUP BY r.Route_ID, r.Line_Name, r.Direction, a.Sequence_No, b.Sequence_No
        ORDER BY Last_Arrival DESC, Stops
        LIMIT 1');
    $stmt->execute([$day, $from, $to]);
    return $stmt->fetch() ?: null;
}

/** Work out everything about a ticket before it is paid for. */
function quote_ticket(PDO $db, string $nid, int $from, int $to, string $travelDate): array
{
    $passenger = find_passenger($db, $nid);
    if (!$passenger) {
        throw new UserError('No passenger is registered with this NID. Register the passenger first.');
    }
    if ($from === $to) {
        throw new UserError('Choose two different stations.');
    }
    require_date($travelDate, 'Travel date');
    if ($travelDate < date('Y-m-d') || $travelDate > date('Y-m-d', strtotime('+' . MAX_DAYS_AHEAD . ' days'))) {
        throw new UserError('Travel date must be from today to ' . MAX_DAYS_AHEAD . ' days ahead.');
    }
    $route = find_route_for_trip($db, $from, $to, date('l', strtotime($travelDate)));
    if (!$route) {
        throw new UserError('No train runs between these stations on that day.');
    }
    if ($travelDate === date('Y-m-d') && $route['Last_Arrival'] < date('H:i:s')) {
        throw new UserError('The last train for today has gone. Choose another travel date.');
    }
    $fare = find_fare($db, $from, $to, $travelDate);
    if (!$fare) {
        throw new UserError('No fare is set for this journey. Set it on the Fares page first.');
    }
    $discount = best_discount($db, $nid, $travelDate);
    $percentage = $discount ? (float)$discount['Percentage'] : 0.0;
    return [
        'passenger' => $passenger, 'route' => $route, 'fare' => $fare, 'discount' => $discount,
        'payable' => number_format(round((float)$fare['Amount'] * (100 - $percentage) / 100, 2), 2, '.', ''),
    ];
}

/** Save a paid ticket. Payment is simulated, so the transaction ID is generated here. */
function buy_ticket(PDO $db, array $quote, string $travelDate, string $payMethod): int
{
    $txn = 'DEMO-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(5)));
    $db->prepare("INSERT INTO SJT_Ticket (Purchase_Time, Travel_Date, Amount_Paid, Ticket_Status, Pay_Method, Txn_ID, NID, Fare_ID, Discount_ID)
                  VALUES (NOW(), ?, ?, 'Valid', ?, ?, ?, ?, ?)")
       ->execute([$travelDate, $quote['payable'], $payMethod, $txn, $quote['passenger']['NID'],
                  $quote['fare']['Fare_ID'], $quote['discount']['Discount_ID'] ?? null]);
    return (int)$db->lastInsertId();
}

/** Shown_Status is 'Expired' for a valid ticket whose travel date has passed. */
const TICKET_SELECT = "
    SELECT * FROM (
        SELECT t.*, CONCAT(p.First_Name, ' ', p.Last_Name) AS Passenger_Name, f.Amount AS Full_Fare,
               src.Station_Name AS Source_Name, dst.Station_Name AS Dest_Name, d.Discount_Type, d.Percentage,
               CASE WHEN t.Ticket_Status = 'Valid' AND t.Travel_Date < CURDATE() THEN 'Expired' ELSE t.Ticket_Status END AS Shown_Status
        FROM SJT_Ticket t
        JOIN Passenger p ON p.NID = t.NID
        JOIN Fare f ON f.Fare_ID = t.Fare_ID
        JOIN Station src ON src.Station_ID = f.Source_Station_ID
        JOIN Station dst ON dst.Station_ID = f.Dest_Station_ID
        LEFT JOIN Discount d ON d.Discount_ID = t.Discount_ID
    ) tickets";

function find_ticket(PDO $db, int $id): ?array
{
    $stmt = $db->prepare(TICKET_SELECT . ' WHERE Ticket_ID = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function list_tickets(PDO $db, string $search, string $status): array
{
    $where = [];
    $params = [];
    if ($search !== '') {
        $like = '%' . addcslashes($search, '%_\\') . '%';
        $where[] = '(NID LIKE ? OR Passenger_Name LIKE ? OR Txn_ID LIKE ? OR Ticket_ID = ?)';
        $params = [$like, $like, $like, ctype_digit($search) ? $search : '0'];
    }
    if (in_array($status, ['Valid', 'Used', 'Cancelled', 'Expired'], true)) {
        $where[] = 'Shown_Status = ?';
        $params[] = $status;
    }
    $stmt = $db->prepare(TICKET_SELECT . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY Ticket_ID DESC LIMIT 200');
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/** Mark a valid ticket Used (on its travel date) or Cancelled (up to that date). */
function change_ticket_status(PDO $db, int $id, string $status): void
{
    $dateRule = $status === 'Used' ? 'Travel_Date = CURDATE()' : 'Travel_Date >= CURDATE()';
    $stmt = $db->prepare("UPDATE SJT_Ticket SET Ticket_Status = ? WHERE Ticket_ID = ? AND Ticket_Status = 'Valid' AND $dateRule");
    $stmt->execute([$status, $id]);
    if (!$stmt->rowCount()) {
        throw new UserError($status === 'Used'
            ? 'Only a valid ticket can be used, and only on its travel date.'
            : 'Only a valid ticket that has not expired can be cancelled.');
    }
}
