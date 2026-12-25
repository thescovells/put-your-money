<?php
// admin/auth_check.php - Protects admin pages using per-org admin role check.

require_once __DIR__ . '/../config.php';
pym_start_session();

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || empty($_SESSION['user_id'])) {
    $_SESSION['message'] = "You do not have permission to access the admin area.";
    $_SESSION['message_type'] = 'error';
    header('Location: ../index.php');
    exit();
}

require_once __DIR__ . '/../db.php';

// Validate active org membership and verify org-admin role
$active_org_id = pym_ensure_active_org($conn, (int)$_SESSION['user_id']);
$membership = pym_get_membership($conn, (int)$_SESSION['user_id'], $active_org_id);

if (!$membership || $membership['role'] !== 'admin') {
    $conn->close();
    $_SESSION['message'] = "You must be an organization administrator to access the admin area.";
    $_SESSION['message_type'] = 'error';
    header('Location: ../dashboard.php');
    exit();
}

$active_org = $membership;
?>
