<?php
// auth_check.php - Protects pages by verifying user is logged in.

// Start the session to access session variables.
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

// Check if the user is logged in.
// The 'logged_in' session variable is set to true in login.php upon success.
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    // User is not logged in.
    // Set a message to inform them why they were redirected.
    $_SESSION['message'] = "You must be logged in to access that page.";
    $_SESSION['message_type'] = 'error';
    
    // Redirect to the login page.
    header('Location: index.php');
    exit();
}

// If the script reaches this point, the user is authenticated.
?>
