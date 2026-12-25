<?php
// logout.php - Destroys the user session and logs them out.

require_once 'config.php';
pym_start_session();

$_SESSION = [];

if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 42000,
        'path' => $params["path"],
        'domain' => $params["domain"],
        'secure' => $params["secure"],
        'httponly' => $params["httponly"],
        'samesite' => $params["samesite"] ?? 'Lax'
    ]);
}

session_destroy();

pym_start_session();
$_SESSION['message'] = "You have been successfully logged out.";
$_SESSION['message_type'] = 'success';

header("Location: index.php");
exit();
?>
