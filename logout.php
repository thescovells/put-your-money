<?php
// logout.php - Destroys the user session and logs them out.

session_name('thread_session');
session_set_cookie_params([
    'path' => '/thread/',
    'secure' => true,
    'httponly' => true,
    'samesite' => 'Lax'
]);
session_start();

// Unset all of the session variables.
$_SESSION = array();

// If it's desired to kill the session, also delete the session cookie.
// Note: This will destroy the session, and not just the session data!
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Finally, destroy the session.
session_destroy();

// Restart session to set a final message.
session_name('thread_session');
session_set_cookie_params([
    'path' => '/thread/',
    'secure' => true,
    'httponly' => true,
    'samesite' => 'Lax'
]);
session_start();
$_SESSION['message'] = "You have been successfully logged out.";
$_SESSION['message_type'] = 'success';

// Redirect to the login page.
header("Location: index.php");
exit();
?>
