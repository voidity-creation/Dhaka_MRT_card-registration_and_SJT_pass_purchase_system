<?php
// FEATURE 04: Metro station database. SQL and validation.
// Tables: Station, Station_Exit_Gate

function read_station_form(array $post): array
{
    $s = [
        'name' => require_text(field($post, 'station_name'), 'Station name', 100),
        'area' => optional_text(field($post, 'area'), 'Area', 100),
        'latitude'  => field($post, 'latitude') === '' ? null : field($post, 'latitude'),
        'longitude' => field($post, 'longitude') === '' ? null : field($post, 'longitude'),
        'gates' => [],
    ];
    foreach (['latitude' => 90, 'longitude' => 180] as $key => $limit) {
        if ($s[$key] !== null && (!preg_match('/^-?\d{1,3}(\.\d{1,6})?$/D', $s[$key]) || abs((float)$s[$key]) > $limit)) {
            throw new UserError(ucfirst($key) . " must be a number from -$limit to $limit with at most 6 decimals.");
        }
    }
    if (($s['latitude'] === null) !== ($s['longitude'] === null)) {
        throw new UserError('Enter both latitude and longitude, or leave both empty.');
    }
    // Exit_Gate is multivalued: gate names separated by commas.
    foreach (explode(',', field($post, 'gates')) as $gate) {
        $gate = trim($gate);
        if ($gate !== '') {
            $s['gates'][mb_strtolower($gate)] = require_text($gate, 'Each exit gate', 20);
        }
    }
    return $s;
}

/** Add a station ($id null) or change one. Returns the station ID. */
function save_station(PDO $db, ?int $id, array $s): int
{
    $db->beginTransaction();
    if ($id === null) {
        $db->prepare('INSERT INTO Station (Station_Name, Area, Latitude, Longitude) VALUES (?, ?, ?, ?)')
           ->execute([$s['name'], $s['area'], $s['latitude'], $s['longitude']]);
        $id = (int)$db->lastInsertId();
    } else {
        $db->prepare('UPDATE Station SET Station_Name = ?, Area = ?, Latitude = ?, Longitude = ? WHERE Station_ID = ?')
           ->execute([$s['name'], $s['area'], $s['latitude'], $s['longitude'], $id]);
    }
    $db->prepare('DELETE FROM Station_Exit_Gate WHERE Station_ID = ?')->execute([$id]);
    $stmt = $db->prepare('INSERT INTO Station_Exit_Gate (Station_ID, Exit_Gate) VALUES (?, ?)');
    foreach ($s['gates'] as $gate) {
        $stmt->execute([$id, $gate]);
    }
    $db->commit();
    return $id;
}

function delete_station(PDO $db, int $id): void
{
    $db->prepare('DELETE FROM Station WHERE Station_ID = ?')->execute([$id]);
}

const STATION_SELECT = "
    SELECT s.*,
           (SELECT GROUP_CONCAT(g.Exit_Gate ORDER BY g.Exit_Gate SEPARATOR ', ')
            FROM Station_Exit_Gate g WHERE g.Station_ID = s.Station_ID) AS Gates,
           (SELECT COUNT(*) FROM Route_Station rs WHERE rs.Station_ID = s.Station_ID) AS Route_Count
    FROM Station s";

function list_stations(PDO $db, string $search = ''): array
{
    $like = '%' . addcslashes($search, '%_\\') . '%';
    $stmt = $db->prepare(STATION_SELECT . " WHERE s.Station_Name LIKE ? OR COALESCE(s.Area, '') LIKE ? ORDER BY s.Station_ID");
    $stmt->execute([$like, $like]);
    return $stmt->fetchAll();
}

function find_station(PDO $db, int $id): ?array
{
    $stmt = $db->prepare(STATION_SELECT . ' WHERE s.Station_ID = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

/** Station_ID => Station_Name, for drop-down lists. */
function station_options(PDO $db): array
{
    return $db->query('SELECT Station_ID, Station_Name FROM Station ORDER BY Station_ID')->fetchAll(PDO::FETCH_KEY_PAIR);
}
