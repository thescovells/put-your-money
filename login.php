<?php
// login.php - Validates the magic link token and logs the user in.

session_name('thread_session');
session_set_cookie_params([
    'path' => '/thread/',
    'secure' => true,
    'httponly' => true,
    'samesite' => 'Lax'
]);
session_start();
require_once 'config.php';
require_once 'db.php';

// 1. Get the token from the URL.
$token = $_GET['token'] ?? null;

if ($token === null) {
    // No token provided.
    $error_message = "No login token provided. Please request a new link.";
    include '_login_error.php';
    exit();
}

// 2. Validate the token against the database.
$stmt = $conn->prepare("SELECT id, user_id, expires_at, is_used FROM thread_auth_tokens WHERE token = ?");
$stmt->bind_param("s", $token);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    // Token not found.
    $stmt->close();
    $conn->close();
    $error_message = "This login link is invalid. Please request a new one.";
    include '_login_error.php';
    exit();
}

$token_data = $result->fetch_assoc();
$stmt->close();

// 3. Check if the token is used or expired.
if ($token_data['is_used']) {
    $conn->close();
    $error_message = "This login link has already been used. Please request a new one.";
    include '_login_error.php';
    exit();
}

$expiry_time = strtotime($token_data['expires_at']);
if (time() > $expiry_time) {
    $conn->close();
    $error_message = "This login link has expired. Please request a new one.";
    include '_login_error.php';
    exit();
}

// 4. Token is valid. Mark it as used.
$stmt = $conn->prepare("UPDATE thread_auth_tokens SET is_used = 1 WHERE id = ?");
$stmt->bind_param("i", $token_data['id']);
$stmt->execute();
$stmt->close();

// 5. Fetch user data and store it in the session.
$stmt = $conn->prepare("SELECT id, email, first_name, last_name, company_name, role_id, is_admin FROM thread_users WHERE id = ?");
$stmt->bind_param("i", $token_data['user_id']);
$stmt->execute();
$user_result = $stmt->get_result();

if ($user_result->num_rows === 0) {
    // This should be rare, but handle it just in case.
    $conn->close();
    $error_message = "Could not find the user account associated with this link.";
    include '_login_error.php';
    exit();
}

$user = $user_result->fetch_assoc();
$stmt->close();
$conn->close();

// 6. Regenerate session ID for security and store user data.
session_regenerate_id(true);
$_SESSION['user_id'] = $user['id'];
$_SESSION['email'] = $user['email'];
$_SESSION['first_name'] = $user['first_name'];
$_SESSION['company_name'] = $user['company_name'];
$_SESSION['is_admin'] = $user['is_admin'];
$_SESSION['logged_in'] = true;

// 7. Redirect user based on profile completion.
if (empty($user['first_name']) || empty($user['last_name'])) {
    // If first name or last name is missing, redirect to profile page.
    $_SESSION['message'] = "Welcome! Please complete your profile to continue.";
    $_SESSION['message_type'] = 'info';
    header('Location: profile.php');
} else {
    // Profile is complete, redirect to the main dashboard.
    header('Location: dashboard.php');
}

exit();
?>
