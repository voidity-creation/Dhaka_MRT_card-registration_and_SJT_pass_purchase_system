<?php
// FEATURE 07: Train schedule database. SQL and validation.
// Tables: Train, Schedule, Schedule_Operating_Day

/** Build the WHERE part shared by the schedule list and its summary. */
function schedule_filter(string $day, int $routeId, int $trainId): array
{
    $where = ['1 = 1'];
    $params = [];
    if (in_array($day, WEEK_DAYS, true)) {
        $where[] = 'EXISTS (SELECT 1 FROM Schedule_Operating_Day x WHERE x.Schedule_ID = s.Schedule_ID AND x.Operating_Day = ?)';
        $params[] = $day;
    }
    if ($routeId) {
        $where[] = 's.Route_ID = ?';
        $params[] = $routeId;
    }
    if ($trainId) {
        $where[] = 's.Train_ID = ?';
        $params[] = $trainId;
    }
    return [' WHERE ' . implode(' AND ', $where), $params];
}

/** Number of departures, and the first and last departure time. */
function schedule_summary(PDO $db, string $day, int $routeId, int $trainId): array
{
    [$where, $params] = schedule_filter($day, $routeId, $trainId);
    $stmt = $db->prepare('SELECT COUNT(*) AS Total, MIN(s.Departure_Time) AS First_Departure, MAX(s.Departure_Time) AS Last_Departure FROM Schedule s' . $where);
    $stmt->execute($params);
    return $stmt->fetch();
}

function list_schedules(PDO $db, string $day, int $routeId, int $trainId, int $limit, int $offset): array
{
    [$where, $params] = schedule_filter($day, $routeId, $trainId);
    $stmt = $db->prepare("
        SELECT s.Schedule_ID, s.Departure_Time, s.Arrival_Time, t.Train_No, t.No_of_Coaches, t.Capacity, r.Direction,
               (SELECT GROUP_CONCAT(LEFT(d.Operating_Day, 3) ORDER BY d.Operating_Day SEPARATOR ', ')
                FROM Schedule_Operating_Day d WHERE d.Schedule_ID = s.Schedule_ID) AS Operating_Days
        FROM Schedule s
        JOIN Train t ON t.Train_ID = s.Train_ID
        JOIN Route r ON r.Route_ID = s.Route_ID
        $where
        ORDER BY s.Route_ID, s.Departure_Time, s.Schedule_ID
        LIMIT $limit OFFSET $offset");
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function find_schedule(PDO $db, int $id): ?array
{
    $stmt = $db->prepare('SELECT * FROM Schedule WHERE Schedule_ID = ?');
    $stmt->execute([$id]);
    $schedule = $stmt->fetch();
    if (!$schedule) {
        return null;
    }
    $stmt = $db->prepare('SELECT Operating_Day FROM Schedule_Operating_Day WHERE Schedule_ID = ?');
    $stmt->execute([$id]);
    $schedule['days'] = $stmt->fetchAll(PDO::FETCH_COLUMN);
    return $schedule;
}

function read_schedule_form(array $post): array
{
    $s = [
        'departure' => require_time(field($post, 'departure_time'), 'Departure time'),
        'arrival'   => require_time(field($post, 'arrival_time'), 'Arrival time'),
        'train_id'  => require_whole_number(field($post, 'train_id'), 'Train', 1, 999999999),
        'route_id'  => require_whole_number(field($post, 'route_id'), 'Route', 1, 999999999),
        'days'      => array_values(array_intersect(WEEK_DAYS, (array)($post['days'] ?? []))),
    ];
    if ($s['arrival'] <= $s['departure']) {
        throw new UserError('Arrival time must be after the departure time.');
    }
    if (!$s['days']) {
        throw new UserError('Choose at least one operating day.');
    }
    return $s;
}

/** Add a departure ($id null) or change one. */
function save_schedule(PDO $db, ?int $id, array $s): void
{
    $db->beginTransaction();
    if ($id === null) {
        $db->prepare('INSERT INTO Schedule (Departure_Time, Arrival_Time, Train_ID, Route_ID) VALUES (?, ?, ?, ?)')
           ->execute([$s['departure'], $s['arrival'], $s['train_id'], $s['route_id']]);
        $id = (int)$db->lastInsertId();
    } else {
        $db->prepare('UPDATE Schedule SET Departure_Time = ?, Arrival_Time = ?, Train_ID = ?, Route_ID = ? WHERE Schedule_ID = ?')
           ->execute([$s['departure'], $s['arrival'], $s['train_id'], $s['route_id'], $id]);
        $db->prepare('DELETE FROM Schedule_Operating_Day WHERE Schedule_ID = ?')->execute([$id]);
    }
    $stmt = $db->prepare('INSERT INTO Schedule_Operating_Day (Schedule_ID, Operating_Day) VALUES (?, ?)');
    foreach ($s['days'] as $day) {
        $stmt->execute([$id, $day]);
    }
    $db->commit();
}

function delete_schedule(PDO $db, int $id): void
{
    // Operating days are removed too (ON DELETE CASCADE).
    $db->prepare('DELETE FROM Schedule WHERE Schedule_ID = ?')->execute([$id]);
}

// ---------- Trains ----------

function list_trains(PDO $db): array
{
    return $db->query('SELECT t.*, (SELECT COUNT(*) FROM Schedule s WHERE s.Train_ID = t.Train_ID) AS Departures
                       FROM Train t ORDER BY t.Train_No')->fetchAll();
}

function save_train(PDO $db, ?int $id, string $trainNo, int $coaches, int $capacity): void
{
    if ($id === null) {
        $db->prepare('INSERT INTO Train (Train_No, No_of_Coaches, Capacity) VALUES (?, ?, ?)')->execute([$trainNo, $coaches, $capacity]);
    } else {
        $db->prepare('UPDATE Train SET Train_No = ?, No_of_Coaches = ?, Capacity = ? WHERE Train_ID = ?')
           ->execute([$trainNo, $coaches, $capacity, $id]);
    }
}

function delete_train(PDO $db, int $id): void
{
    $stmt = $db->prepare('SELECT COUNT(*) FROM Schedule WHERE Train_ID = ?');
    $stmt->execute([$id]);
    if ($count = $stmt->fetchColumn()) {
        throw new UserError("Not deleted: $count scheduled departures use this train.");
    }
    $db->prepare('DELETE FROM Train WHERE Train_ID = ?')->execute([$id]);
}
