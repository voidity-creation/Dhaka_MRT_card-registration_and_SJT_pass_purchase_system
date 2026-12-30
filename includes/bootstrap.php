<?php
// First file loaded by every page: session, time zone, database, helpers.
date_default_timezone_set('Asia/Dhaka');
session_start();

require __DIR__ . '/../config/db.php';
require __DIR__ . '/functions.php';

// $base leads from the current page back to the project folder, so links work
// in htdocs/dhaka_mrt/ and at the root of the Codespaces server.
$projectRoot = str_replace('\\', '/', realpath(__DIR__ . '/..'));
$currentFile = str_replace('\\', '/', realpath($_SERVER['SCRIPT_FILENAME']));
$base = str_repeat('../', substr_count(substr($currentFile, strlen($projectRoot) + 1), '/'));
