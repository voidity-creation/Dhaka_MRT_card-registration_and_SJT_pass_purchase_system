<?php
// Database connection used by every page.
// XAMPP: the defaults below work without any change.
// GitHub Codespaces: dev.sh passes its own values as environment variables.
$dbHost = getenv('DB_HOST') ?: '127.0.0.1';
$dbPort = getenv('DB_PORT') ?: '3306';
$dbName = getenv('DB_NAME') ?: 'dhaka_mrt';
$dbUser = getenv('DB_USER') ?: 'root';
$dbPass = getenv('DB_PASS') ?: '';

try {
    $db = new PDO("mysql:host=$dbHost;port=$dbPort;dbname=$dbName;charset=utf8mb4", $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    // Same rules on every machine: Dhaka time, and reject bad values.
    $db->exec("SET time_zone = '+06:00', sql_mode = 'STRICT_TRANS_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,NO_ENGINE_SUBSTITUTION'");
} catch (PDOException $e) {
    http_response_code(500);
    error_log($e->getMessage());
    exit('Could not connect to the database. In XAMPP, start MySQL and import database/dhaka_mrt.sql in phpMyAdmin. '
        . 'If your MySQL password or port is different, change it in config/db.php.');
}
