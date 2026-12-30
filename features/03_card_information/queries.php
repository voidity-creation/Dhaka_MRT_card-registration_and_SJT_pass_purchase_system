<?php
// FEATURE 03: Card information. SQL.
// Table: MRT_Pass_Card (joined with Passenger)

const CARD_STATUSES = ['Active', 'Blocked', 'Expired'];

/** Shown_Status is 'Expired' once the expiry date has passed, whatever is stored. */
const CARD_SELECT = "
    SELECT * FROM (
        SELECT c.*, CONCAT(p.First_Name, ' ', p.Last_Name) AS Passenger_Name, p.Email,
               CASE WHEN c.Status = 'Active' AND c.Expiry_Date < CURDATE() THEN 'Expired' ELSE c.Status END AS Shown_Status
        FROM MRT_Pass_Card c
        JOIN Passenger p ON p.NID = c.NID
    ) cards";

function list_cards(PDO $db, string $search, string $status): array
{
    $where = [];
    $params = [];
    if ($search !== '') {
        $where[] = '(Card_ID LIKE ? OR NID LIKE ? OR Passenger_Name LIKE ?)';
        $params = array_fill(0, 3, '%' . addcslashes($search, '%_\\') . '%');
    }
    if (in_array($status, CARD_STATUSES, true)) {
        $where[] = 'Shown_Status = ?';
        $params[] = $status;
    }
    $stmt = $db->prepare(CARD_SELECT . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY Card_ID');
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function find_card(PDO $db, string $cardId): ?array
{
    $stmt = $db->prepare(CARD_SELECT . ' WHERE Card_ID = ?');
    $stmt->execute([$cardId]);
    return $stmt->fetch() ?: null;
}

/** Top-up changes the balance only. The Recharge table is not used. */
function top_up_card(PDO $db, string $cardId, string $amount): void
{
    $stmt = $db->prepare("UPDATE MRT_Pass_Card SET Balance = Balance + ?
                          WHERE Card_ID = ? AND Status = 'Active' AND Expiry_Date >= CURDATE() AND Balance + ? <= 99999");
    $stmt->execute([$amount, $cardId, $amount]);
    if (!$stmt->rowCount()) {
        throw new UserError('Not topped up. The card must be active and not expired, and its balance cannot go over Tk 99,999.');
    }
}

function update_card(PDO $db, string $cardId, string $type, string $issueDate, string $expiryDate, string $status): void
{
    $db->prepare('UPDATE MRT_Pass_Card SET Card_Type = ?, Issue_Date = ?, Expiry_Date = ?, Status = ? WHERE Card_ID = ?')
       ->execute([$type, $issueDate, $expiryDate, $status, $cardId]);
}

function delete_card(PDO $db, string $cardId): void
{
    $db->prepare('DELETE FROM MRT_Pass_Card WHERE Card_ID = ?')->execute([$cardId]);
}
