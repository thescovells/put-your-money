<?php
// -------------------------------------------------------------
// Configuration for The Thread (scovell.xyz/thread)
// -------------------------------------------------------------

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// Load shared scovell.xyz DB credentials when available
$sharedDbConfig = dirname(__DIR__) . '/api/db-config.php';
if (is_file($sharedDbConfig)) {
    require_once $sharedDbConfig;
}

// Optional standalone/local override (gitignored)
$localDbConfig = __DIR__ . '/config.local.php';
if (is_file($localDbConfig)) {
    require_once $localDbConfig;
}

$servername = defined('DB_HOST') ? DB_HOST : 'localhost';
$username   = defined('DB_USER') ? DB_USER : '';
$password   = defined('DB_PASS') ? DB_PASS : '';
$dbname     = defined('DB_NAME') ? DB_NAME : 'scovell';

// --- Timezone Setting ---
date_default_timezone_set('Pacific/Auckland');

// --- Application Settings ---
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443) ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'scovell.xyz';
$app_base_url = $protocol . '://' . $host . '/thread';

// --- Email Settings ---
$email_from_address = "noreply@scovell.xyz";
