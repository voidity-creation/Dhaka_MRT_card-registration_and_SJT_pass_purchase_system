<?php
// FEATURE 06: Fare management. SQL.
// Table: Fare. The current fare of a pair is its row with the latest
// Effective_Date that is not after the day in question.

function find_fare(PDO $db, int $from, int $to, string $onDate): ?array
{
    $stmt = $db->prepare('SELECT * FROM Fare
                          WHERE Source_Station_ID = ? AND Dest_Station_ID = ? AND Effective_Date <= ?
                          ORDER BY Effective_Date DESC LIMIT 1');
    $stmt->execute([$from, $to, $onDate]);
    return $stmt->fetch() ?: null;
}

/** Today's fares as $matrix[source][destination] = amount. */
function fare_matrix(PDO $db): array
{
    $rows = $db->query('
        SELECT f.Source_Station_ID, f.Dest_Station_ID, f.Amount
        FROM Fare f
        JOIN (SELECT Source_Station_ID, Dest_Station_ID, MAX(Effective_Date) AS Latest
              FROM Fare WHERE Effective_Date <= CURDATE()
              GROUP BY Source_Station_ID, Dest_Station_ID) cur
          ON cur.Source_Station_ID = f.Source_Station_ID
         AND cur.Dest_Station_ID = f.Dest_Station_ID
         AND cur.Latest = f.Effective_Date
    ')->fetchAll();
    $matrix = [];
    foreach ($rows as $row) {
        $matrix[$row['Source_Station_ID']][$row['Dest_Station_ID']] = $row['Amount'];
    }
    return $matrix;
}

/** Every price of one pair, newest first, with the number of tickets sold at it. */
function fare_history(PDO $db, int $from, int $to): array
{
    $stmt = $db->prepare('SELECT f.*, (SELECT COUNT(*) FROM SJT_Ticket t WHERE t.Fare_ID = f.Fare_ID) AS Ticket_Count
                          FROM Fare f WHERE f.Source_Station_ID = ? AND f.Dest_Station_ID = ?
                          ORDER BY f.Effective_Date DESC');
    $stmt->execute([$from, $to]);
    return $stmt->fetchAll();
}

/** Set a fare from a date, as a new row unless that date already has an unused one. */
function set_fare(PDO $db, int $from, int $to, string $amount, string $effectiveDate): void
{
    $stmt = $db->prepare('SELECT Fare_ID FROM Fare
                          WHERE Source_Station_ID = ? AND Dest_Station_ID = ? AND Effective_Date = ? FOR UPDATE');
    $stmt->execute([$from, $to, $effectiveDate]);
    $fareId = $stmt->fetchColumn();
    if (!$fareId) {
        $db->prepare('INSERT INTO Fare (Amount, Effective_Date, Source_Station_ID, Dest_Station_ID) VALUES (?, ?, ?, ?)')
           ->execute([$amount, $effectiveDate, $from, $to]);
        return;
    }
    $stmt = $db->prepare('SELECT COUNT(*) FROM SJT_Ticket WHERE Fare_ID = ?');
    $stmt->execute([$fareId]);
    if ($stmt->fetchColumn()) {
        throw new UserError('Tickets were already sold at the fare for this date. Choose a later date.');
    }
    $db->prepare('UPDATE Fare SET Amount = ? WHERE Fare_ID = ?')->execute([$amount, $fareId]);
}

function delete_fare(PDO $db, int $fareId): void
{
    $stmt = $db->prepare('SELECT COUNT(*) FROM SJT_Ticket WHERE Fare_ID = ?');
    $stmt->execute([$fareId]);
    if ($stmt->fetchColumn()) {
        throw new UserError('Not deleted: tickets were sold at this fare.');
    }
    $db->prepare('DELETE FROM Fare WHERE Fare_ID = ?')->execute([$fareId]);
}
