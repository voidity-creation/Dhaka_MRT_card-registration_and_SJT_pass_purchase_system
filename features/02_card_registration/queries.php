<?php
// FEATURE 02: MRT Pass card registration. SQL and validation.
// Table: MRT_Pass_Card (linked to Passenger by NID)

const CARD_TYPES = ['Regular', 'Student', 'Senior Citizen'];

/** Next free ID in the MRT1001, MRT1002, ... series. */
function next_card_id(PDO $db): string
{
    $last = $db->query("SELECT MAX(CAST(SUBSTRING(Card_ID, 4) AS UNSIGNED)) FROM MRT_Pass_Card WHERE Card_ID REGEXP '^MRT[0-9]{4,9}$'")->fetchColumn();
    return 'MRT' . max(1001, (int)$last + 1);
}

function read_card_form(array $post): array
{
    $card = [
        'card_id'     => strtoupper(field($post, 'card_id')),
        'card_type'   => field($post, 'card_type'),
        'issue_date'  => require_date(field($post, 'issue_date'), 'Issue date'),
        'expiry_date' => require_date(field($post, 'expiry_date'), 'Expiry date'),
        'balance'     => require_amount(field($post, 'balance'), 'Starting balance', 0, 10000),
    ];
    if (!preg_match('/^[A-Z0-9-]{4,30}$/D', $card['card_id'])) {
        throw new UserError('Card ID must have 4 to 30 letters, digits or hyphens, for example MRT1003.');
    }
    if (!in_array($card['card_type'], CARD_TYPES, true)) {
        throw new UserError('Choose a card type.');
    }
    if ($card['expiry_date'] < $card['issue_date']) {
        throw new UserError('Expiry date cannot be before the issue date.');
    }
    return $card;
}

/** Student cards need a Student row; Senior Citizen cards need age 60 or more. */
function check_card_type(array $passenger, string $cardType): void
{
    if ($cardType === 'Student' && $passenger['Passenger_Type'] !== 'Student') {
        throw new UserError('A Student card can only go to a passenger whose type is Student.');
    }
    if ($cardType === 'Senior Citizen' && $passenger['Age'] < 60) {
        throw new UserError('A Senior Citizen card needs a passenger aged 60 or over.');
    }
}

function insert_card(PDO $db, string $nid, array $card): void
{
    $stmt = $db->prepare('SELECT 1 FROM MRT_Pass_Card WHERE Card_ID = ?');
    $stmt->execute([$card['card_id']]);
    if ($stmt->fetchColumn()) {
        throw new UserError('Card ID ' . $card['card_id'] . ' is already in use.');
    }
    $db->prepare("INSERT INTO MRT_Pass_Card (Card_ID, Card_Type, Issue_Date, Expiry_Date, Status, Balance, NID, Reg_Date)
                  VALUES (?, ?, ?, ?, 'Active', ?, ?, CURDATE())")
       ->execute([$card['card_id'], $card['card_type'], $card['issue_date'], $card['expiry_date'], $card['balance'], $nid]);
}
