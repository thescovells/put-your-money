<?php
// admin/auth_check.php - Protects admin pages.

// Start the session if it hasn't been already.
if (session_status() === PHP_SESSION_NONE) {
    session_name('thread_session');
    session_set_cookie_params([
        'path' => '/thread/',
        'secure' => true,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

// Check if the user is logged in AND is an admin.
// The 'is_admin' session variable is set during the main login process.
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    // User is not an admin or not logged in.
    
    // Set a message to inform them why they were redirected.
    $_SESSION['message'] = "You do not have permission to access the admin area.";
    $_SESSION['message_type'] = 'error';
    
    // Redirect to the main site index page.
    header('Location: ../index.php');
    exit();
}

// If the script reaches this point, the user is an authenticated admin.
// We also need to include the main config and db files for use in admin pages.
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
?>
