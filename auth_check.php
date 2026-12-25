<?php
// auth_check.php - Protects pages by verifying user is logged in and has a valid active org.

require_once __DIR__ . '/config.php';
pym_start_session();

// Check if the user is logged in.
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || empty($_SESSION['user_id'])) {
    $_SESSION['message'] = "You must be logged in to access that page.";
    $_SESSION['message_type'] = 'error';

    header('Location: index.php');
    exit();
}

require_once __DIR__ . '/db.php';

// Validate active organization membership (auto-creates personal org if none exists).
$active_org_id = pym_ensure_active_org($conn, (int)$_SESSION['user_id']);
$user_orgs = pym_get_user_orgs($conn, (int)$_SESSION['user_id']);
?>
