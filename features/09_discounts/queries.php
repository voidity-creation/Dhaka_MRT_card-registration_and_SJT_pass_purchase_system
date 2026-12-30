<?php
// FEATURE 09: Student half pass and other discounts. SQL and rules.
// Table: Discount (eligibility uses Student and Freedom_Fighter)

const DISCOUNT_TYPES = ['Student', 'Freedom Fighter', 'General'];

/**
 * The largest discount this passenger can get on a date, or null.
 * Student: needs a student ID that is still valid on the travel date.
 * Freedom Fighter: needs a Freedom_Fighter row. General: everyone.
 */
function best_discount(PDO $db, string $nid, string $travelDate): ?array
{
    $stmt = $db->prepare("
        SELECT d.* FROM Discount d
        WHERE ? BETWEEN d.Valid_From AND d.Valid_To
          AND (d.Discount_Type = 'General'
               OR (d.Discount_Type = 'Student'
                   AND EXISTS (SELECT 1 FROM Student s WHERE s.NID = ? AND s.ID_Valid_Until >= ?))
               OR (d.Discount_Type = 'Freedom Fighter'
                   AND EXISTS (SELECT 1 FROM Freedom_Fighter f WHERE f.NID = ?)))
        ORDER BY d.Percentage DESC, d.Discount_ID
        LIMIT 1");
    $stmt->execute([$travelDate, $nid, $travelDate, $nid]);
    return $stmt->fetch() ?: null;
}

/** All discounts with tracking: tickets that used them and money saved. */
function list_discounts(PDO $db): array
{
    return $db->query("
        SELECT d.*,
               COUNT(t.Ticket_ID) AS Ticket_Count,
               COALESCE(SUM(f.Amount - t.Amount_Paid), 0) AS Total_Saved,
               CASE WHEN CURDATE() < d.Valid_From THEN 'Upcoming'
                    WHEN CURDATE() > d.Valid_To THEN 'Ended' ELSE 'Running' END AS State
        FROM Discount d
        LEFT JOIN SJT_Ticket t ON t.Discount_ID = d.Discount_ID AND t.Ticket_Status <> 'Cancelled'
        LEFT JOIN Fare f ON f.Fare_ID = t.Fare_ID
        GROUP BY d.Discount_ID
        ORDER BY d.Discount_ID")->fetchAll();
}

function read_discount_form(array $post): array
{
    $d = [
        'type'       => field($post, 'discount_type'),
        'percentage' => require_amount(field($post, 'percentage'), 'Percentage', 1, 100),
        'from'       => require_date(field($post, 'valid_from'), 'Valid from'),
        'to'         => require_date(field($post, 'valid_to'), 'Valid to'),
    ];
    if (!in_array($d['type'], DISCOUNT_TYPES, true)) {
        throw new UserError('Choose who gets the discount.');
    }
    if ($d['to'] < $d['from']) {
        throw new UserError('Valid to cannot be before valid from.');
    }
    return $d;
}

/** Add a discount ($old null) or change one. */
function save_discount(PDO $db, ?array $old, array $d): void
{
    if ($old === null) {
        $db->prepare('INSERT INTO Discount (Discount_Type, Percentage, Valid_From, Valid_To) VALUES (?, ?, ?, ?)')
           ->execute([$d['type'], $d['percentage'], $d['from'], $d['to']]);
        return;
    }
    // Sold tickets show this type and percentage, so those stay fixed once used.
    if (($d['type'] !== $old['Discount_Type'] || (float)$d['percentage'] !== (float)$old['Percentage'])
        && discount_is_used($db, (int)$old['Discount_ID'])) {
        throw new UserError('Tickets already used this discount, so only its dates can change. End it and add a new one instead.');
    }
    $db->prepare('UPDATE Discount SET Discount_Type = ?, Percentage = ?, Valid_From = ?, Valid_To = ? WHERE Discount_ID = ?')
       ->execute([$d['type'], $d['percentage'], $d['from'], $d['to'], $old['Discount_ID']]);
}

function delete_discount(PDO $db, int $id): void
{
    if (discount_is_used($db, $id)) {
        throw new UserError('Not deleted: tickets used this discount. Change its end date instead.');
    }
    $db->prepare('DELETE FROM Discount WHERE Discount_ID = ?')->execute([$id]);
}

function discount_is_used(PDO $db, int $id): bool
{
    $stmt = $db->prepare('SELECT 1 FROM SJT_Ticket WHERE Discount_ID = ? LIMIT 1');
    $stmt->execute([$id]);
    return (bool)$stmt->fetchColumn();
}
