<?php
// FEATURE 05: Route management. SQL and validation.
// Tables: Route, Route_Station

/** Check the route form. $validIds are the existing station IDs. */
function read_route_form(array $post, array $validIds): array
{
    $line = require_text(field($post, 'line_name'), 'Line name', 100);
    $direction = require_text(field($post, 'direction'), 'Direction', 100);
    $raw = field($post, 'station_ids');
    if (!preg_match('/^[1-9]\d{0,8}(\s*,\s*[1-9]\d{0,8})+$/D', $raw)) {
        throw new UserError('Enter at least two station IDs, separated by commas.');
    }
    $ids = array_map('intval', explode(',', $raw));
    if (count($ids) !== count(array_unique($ids))) {
        throw new UserError('Each station can appear only once in a route.');
    }
    if ($unknown = array_diff($ids, $validIds)) {
        throw new UserError('No station has this ID: ' . implode(', ', $unknown) . '.');
    }
    return ['line' => $line, 'direction' => $direction, 'station_ids' => $ids];
}

/** Add a route ($routeId null) or change one, then rebuild its sequence. */
function save_route(PDO $db, ?int $routeId, array $route): void
{
    $db->beginTransaction();
    if ($routeId === null) {
        $db->prepare('INSERT INTO Route (Line_Name, Direction) VALUES (?, ?)')->execute([$route['line'], $route['direction']]);
        $routeId = (int)$db->lastInsertId();
    } else {
        lock_route($db, $routeId);
        $db->prepare('UPDATE Route SET Line_Name = ?, Direction = ? WHERE Route_ID = ?')
           ->execute([$route['line'], $route['direction'], $routeId]);
        $db->prepare('DELETE FROM Route_Station WHERE Route_ID = ?')->execute([$routeId]);
    }
    $stmt = $db->prepare('INSERT INTO Route_Station (Route_ID, Station_ID, Sequence_No) VALUES (?, ?, ?)');
    foreach ($route['station_ids'] as $index => $stationId) {
        $stmt->execute([$routeId, $stationId, $index + 1]);
    }
    $db->commit();
}

function delete_route(PDO $db, int $routeId): void
{
    $db->beginTransaction();
    lock_route($db, $routeId);
    $stmt = $db->prepare('SELECT COUNT(*) FROM Schedule WHERE Route_ID = ?');
    $stmt->execute([$routeId]);
    if ($count = $stmt->fetchColumn()) {
        throw new UserError("Not deleted: $count scheduled departures use this route.");
    }
    // Route_Station rows are removed too (ON DELETE CASCADE).
    $db->prepare('DELETE FROM Route WHERE Route_ID = ?')->execute([$routeId]);
    $db->commit();
}

function lock_route(PDO $db, int $routeId): void
{
    $stmt = $db->prepare('SELECT Route_ID FROM Route WHERE Route_ID = ? FOR UPDATE');
    $stmt->execute([$routeId]);
    if (!$stmt->fetch()) {
        throw new UserError('This route no longer exists.');
    }
}

/** All routes, each with its stations in travel order. Keyed by Route_ID. */
function list_routes(PDO $db): array
{
    $rows = $db->query('
        SELECT r.Route_ID, r.Line_Name, r.Direction, rs.Sequence_No, s.Station_ID, s.Station_Name
        FROM Route r
        LEFT JOIN Route_Station rs ON rs.Route_ID = r.Route_ID
        LEFT JOIN Station s ON s.Station_ID = rs.Station_ID
        ORDER BY r.Route_ID, rs.Sequence_No
    ')->fetchAll();
    $routes = [];
    foreach ($rows as $row) {
        $id = $row['Route_ID'];
        $routes[$id] = $routes[$id] ?? ['Route_ID' => $id, 'Line_Name' => $row['Line_Name'], 'Direction' => $row['Direction'], 'stations' => []];
        if ($row['Station_ID'] !== null) {
            $routes[$id]['stations'][] = $row;
        }
    }
    return $routes;
}

/** Route_ID => label, for drop-down lists. */
function route_options(PDO $db): array
{
    return $db->query("SELECT Route_ID, CONCAT(Line_Name, ': ', Direction) FROM Route ORDER BY Route_ID")->fetchAll(PDO::FETCH_KEY_PAIR);
}
