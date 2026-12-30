<?php
// FEATURE 01: Passenger registration. SQL and validation.
// Tables: Passenger, Passenger_Phone, Student, Freedom_Fighter

/** Check the submitted form and return clean values. */
function read_passenger_form(array $post): array
{
    $nid = field($post, 'nid');
    if (!preg_match('/^(\d{10}|\d{13}|\d{17})$/D', $nid)) {
        throw new UserError('NID must have 10, 13 or 17 digits.');
    }
    $p = [
        'nid'        => $nid,
        'first_name' => require_text(field($post, 'first_name'), 'First name', 50),
        'last_name'  => require_text(field($post, 'last_name'), 'Last name', 50),
        'email'      => optional_text(field($post, 'email'), 'Email', 100),
        'dob'        => require_date(field($post, 'dob'), 'Date of birth'),
        'house_no'   => optional_text(field($post, 'house_no'), 'House no', 20),
        'road'       => optional_text(field($post, 'road'), 'Road', 50),
        'area'       => optional_text(field($post, 'area'), 'Area', 50),
        'city'       => optional_text(field($post, 'city'), 'City', 50),
        'type'       => field($post, 'type'),
    ];
    if ($p['email'] !== null && !filter_var($p['email'], FILTER_VALIDATE_EMAIL)) {
        throw new UserError('Enter a valid email address.');
    }
    if ($p['dob'] > date('Y-m-d')) {
        throw new UserError('Date of birth cannot be in the future.');
    }

    // Phone_No is multivalued: one or more numbers separated by commas.
    $p['phones'] = [];
    foreach (explode(',', field($post, 'phones')) as $phone) {
        $phone = preg_replace('/[\s-]+/', '', $phone);
        $phone = preg_replace('/^\+?88(?=01)/', '', $phone);
        if ($phone === '') {
            continue;
        }
        if (!preg_match('/^01[3-9]\d{8}$/D', $phone)) {
            throw new UserError('Phone numbers must look like 01712345678. Separate several numbers with commas.');
        }
        $p['phones'][$phone] = $phone;
    }
    if (!$p['phones']) {
        throw new UserError('Enter at least one phone number.');
    }

    if ($p['type'] === 'Student') {
        $p['institution_name'] = require_text(field($post, 'institution_name'), 'Institution name', 100);
        $p['student_id_no']    = require_text(field($post, 'student_id_no'), 'Student ID number', 30);
        $p['id_valid_until']   = require_date(field($post, 'id_valid_until'), 'Student ID valid until');
    } elseif ($p['type'] === 'Freedom Fighter') {
        $p['certificate_no'] = require_text(field($post, 'certificate_no'), 'Certificate number', 50);
    } elseif ($p['type'] !== 'General') {
        throw new UserError('Choose a passenger type.');
    }
    return $p;
}

/** Add a passenger. Call inside a transaction. */
function insert_passenger(PDO $db, array $p): void
{
    if (find_passenger($db, $p['nid'])) {
        throw new UserError('A passenger with this NID is already registered.');
    }
    $db->prepare('INSERT INTO Passenger (NID, First_Name, Last_Name, Email, DOB, House_No, Road, Area, City)
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
       ->execute([$p['nid'], $p['first_name'], $p['last_name'], $p['email'], $p['dob'],
                  $p['house_no'], $p['road'], $p['area'], $p['city']]);
    save_passenger_details($db, $p);
}

/** Change a passenger. Call inside a transaction. */
function update_passenger(PDO $db, array $p): void
{
    if (!find_passenger($db, $p['nid'])) {
        throw new UserError('This passenger no longer exists.');
    }
    if ($p['type'] !== 'Student') {
        $stmt = $db->prepare("SELECT COUNT(*) FROM MRT_Pass_Card WHERE NID = ? AND Card_Type = 'Student'");
        $stmt->execute([$p['nid']]);
        if ($stmt->fetchColumn()) {
            throw new UserError('This passenger has a Student card. Change the card type first, then the passenger type.');
        }
    }
    $db->prepare('UPDATE Passenger
                  SET First_Name = ?, Last_Name = ?, Email = ?, DOB = ?, House_No = ?, Road = ?, Area = ?, City = ?
                  WHERE NID = ?')
       ->execute([$p['first_name'], $p['last_name'], $p['email'], $p['dob'],
                  $p['house_no'], $p['road'], $p['area'], $p['city'], $p['nid']]);
    save_passenger_details($db, $p);
}

/** Replace phone numbers and the Student / Freedom_Fighter row. */
function save_passenger_details(PDO $db, array $p): void
{
    foreach (['Passenger_Phone', 'Student', 'Freedom_Fighter'] as $table) {
        $db->prepare("DELETE FROM $table WHERE NID = ?")->execute([$p['nid']]);
    }
    $stmt = $db->prepare('INSERT INTO Passenger_Phone (NID, Phone_No) VALUES (?, ?)');
    foreach ($p['phones'] as $phone) {
        $stmt->execute([$p['nid'], $phone]);
    }
    // Disjoint specialization: at most one of these two rows is written.
    if ($p['type'] === 'Student') {
        $db->prepare('INSERT INTO Student (NID, Institution_Name, Student_ID_No, ID_Valid_Until) VALUES (?, ?, ?, ?)')
           ->execute([$p['nid'], $p['institution_name'], $p['student_id_no'], $p['id_valid_until']]);
    } elseif ($p['type'] === 'Freedom Fighter') {
        $db->prepare('INSERT INTO Freedom_Fighter (NID, Certificate_No) VALUES (?, ?)')
           ->execute([$p['nid'], $p['certificate_no']]);
    }
}

function delete_passenger(PDO $db, string $nid): void
{
    $stmt = $db->prepare('SELECT (SELECT COUNT(*) FROM MRT_Pass_Card WHERE NID = ?) + (SELECT COUNT(*) FROM SJT_Ticket WHERE NID = ?)');
    $stmt->execute([$nid, $nid]);
    if ($stmt->fetchColumn()) {
        throw new UserError('Not deleted: this passenger has a pass card or tickets.');
    }
    // Phone, Student and Freedom_Fighter rows go too (ON DELETE CASCADE).
    $stmt = $db->prepare('DELETE FROM Passenger WHERE NID = ?');
    $stmt->execute([$nid]);
    if (!$stmt->rowCount()) {
        throw new UserError('This passenger no longer exists.');
    }
}

/** SELECT shared by the list and the single-passenger lookup. Age is derived here. */
const PASSENGER_SELECT = "
    SELECT p.*, TIMESTAMPDIFF(YEAR, p.DOB, CURDATE()) AS Age,
           s.Institution_Name, s.Student_ID_No, s.ID_Valid_Until, f.Certificate_No,
           CASE WHEN s.NID IS NOT NULL THEN 'Student'
                WHEN f.NID IS NOT NULL THEN 'Freedom Fighter'
                ELSE 'General' END AS Passenger_Type,
           (SELECT GROUP_CONCAT(ph.Phone_No ORDER BY ph.Phone_No SEPARATOR ', ')
            FROM Passenger_Phone ph WHERE ph.NID = p.NID) AS Phones,
           (SELECT COUNT(*) FROM MRT_Pass_Card c WHERE c.NID = p.NID) AS Card_Count
    FROM Passenger p
    LEFT JOIN Student s ON s.NID = p.NID
    LEFT JOIN Freedom_Fighter f ON f.NID = p.NID";

function find_passenger(PDO $db, string $nid): ?array
{
    $stmt = $db->prepare(PASSENGER_SELECT . ' WHERE p.NID = ?');
    $stmt->execute([$nid]);
    return $stmt->fetch() ?: null;
}

function list_passengers(PDO $db, string $search): array
{
    $sql = PASSENGER_SELECT;
    $params = [];
    if ($search !== '') {
        $sql .= " WHERE p.NID LIKE ? OR CONCAT(p.First_Name, ' ', p.Last_Name) LIKE ? OR p.Email LIKE ?
                  OR EXISTS (SELECT 1 FROM Passenger_Phone x WHERE x.NID = p.NID AND x.Phone_No LIKE ?)";
        $params = array_fill(0, 4, '%' . addcslashes($search, '%_\\') . '%');
    }
    $stmt = $db->prepare($sql . ' ORDER BY p.First_Name, p.Last_Name, p.NID');
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/** Turn a database row into form field values. */
function passenger_to_form(array $row): array
{
    return [
        'nid' => $row['NID'], 'first_name' => $row['First_Name'], 'last_name' => $row['Last_Name'],
        'email' => $row['Email'], 'dob' => $row['DOB'], 'house_no' => $row['House_No'], 'road' => $row['Road'],
        'area' => $row['Area'], 'city' => $row['City'], 'phones' => $row['Phones'], 'type' => $row['Passenger_Type'],
        'institution_name' => $row['Institution_Name'], 'student_id_no' => $row['Student_ID_No'],
        'id_valid_until' => $row['ID_Valid_Until'], 'certificate_no' => $row['Certificate_No'],
    ];
}
