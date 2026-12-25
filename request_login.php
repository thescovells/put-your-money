<?php
// request_login.php - Handles the magic link request from the user.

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

// Redirect back to the index page if this script is accessed directly or not via POST.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit();
}

// 1. Get and sanitize the email address.
$email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['message'] = "Invalid email address format.";
    $_SESSION['message_type'] = 'error';
    header('Location: index.php');
    exit();
}

// 2. Extract the domain from the email.
$domain = substr(strrchr($email, "@"), 1);
if ($domain === false) {
    $_SESSION['message'] = "Could not determine the domain from the email address.";
    $_SESSION['message_type'] = 'error';
    header('Location: index.php');
    exit();
}

// 3. Check domain whitelist (if any domains are configured; otherwise open-access default).
$whitelistCountRes = $conn->query("SELECT COUNT(*) AS cnt FROM thread_domains");
$whitelistCount = $whitelistCountRes ? (int)$whitelistCountRes->fetch_assoc()['cnt'] : 0;

if ($whitelistCount > 0) {
    $stmt = $conn->prepare("SELECT company_name FROM thread_domains WHERE domain_name = ?");
    $stmt->bind_param("s", $domain);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        $_SESSION['message'] = "Your email domain is not currently on this instance's approved whitelist.";
        $_SESSION['message_type'] = 'error';
        header('Location: index.php');
        exit();
    }

    $domain_data = $result->fetch_assoc();
    $company_name = $domain_data['company_name'];
    $stmt->close();
} else {
    $company_name = ucfirst(explode('.', $domain)[0] ?: $domain);
}

// 4. Domain is whitelisted. Check if user exists, or create them.
$user_id = null;
$stmt = $conn->prepare("SELECT id FROM thread_users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$user_result = $stmt->get_result();

if ($user_result->num_rows > 0) {
    // User exists.
    $user_data = $user_result->fetch_assoc();
    $user_id = $user_data['id'];
} else {
    // User does not exist. Create a new user record.
    // We leave first_name and last_name blank to be filled out on first login.
    // Auto-promote the very first user to admin
    $userCountRes = $conn->query("SELECT COUNT(*) AS cnt FROM thread_users");
    $isAdmin = ($userCountRes && (int)$userCountRes->fetch_assoc()['cnt'] === 0) ? 1 : 0;

    $stmt_insert = $conn->prepare("INSERT INTO thread_users (email, company_name, first_name, last_name, is_admin) VALUES (?, ?, '', '', ?)");
    $stmt_insert->bind_param("ssi", $email, $company_name, $isAdmin);
    if ($stmt_insert->execute()) {
        $user_id = $conn->insert_id;
    } else {
        $_SESSION['message'] = "There was an error creating your account. Please try again.";
        $_SESSION['message_type'] = 'error';
        header('Location: index.php');
        exit();
    }
    $stmt_insert->close();
}
$stmt->close();

// 5. Generate a secure, single-use token.
$token = bin2hex(random_bytes(32)); // 64 characters long
$expires_at = date('Y-m-d H:i:s', time() + (15 * 60)); // Token expires in 15 minutes.

// 6. Store the token in the database.
$stmt = $conn->prepare("INSERT INTO thread_auth_tokens (user_id, token, expires_at) VALUES (?, ?, ?)");
$stmt->bind_param("iss", $user_id, $token, $expires_at);
if (!$stmt->execute()) {
    $_SESSION['message'] = "Could not generate a login token. Please try again.";
    $_SESSION['message_type'] = 'error';
    header('Location: index.php');
    exit();
}
$stmt->close();

// 7. Send the magic link email.
$login_link = $app_base_url . '/login.php?token=' . $token;

$subject = "Your Login Link for The Thread";
$body = "
<html>
<head>
  <title>Your Login Link</title>
</head>
<body>
  <p>Hello,</p>
  <p>Click the link below to log in to The Thread. This link is valid for 15 minutes and can only be used once.</p>
  <p><a href='{$login_link}'>{$login_link}</a></p>
  <p>If you did not request this link, you can safely ignore this email.</p>
  <p>Thanks,<br>The Thread Team</p>
</body>
</html>
";
$headers = "MIME-Version: 1.0" . "\r\n";
$headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
$headers .= "From: <{$email_from_address}>" . "\r\n";

// Note: PHP's mail() function can be unreliable on some server configurations.
// For a production application, using a dedicated email library (like PHPMailer)
// with an SMTP service (like SendGrid, Mailgun) is strongly recommended.
if (mail($email, $subject, $body, $headers)) {
    $_SESSION['message'] = "Success! Please check your email for your magic login link.";
    $_SESSION['message_type'] = 'success';
} else {
    $_SESSION['message'] = "There was a problem sending your login link. Please contact an administrator.";
    $_SESSION['message_type'] = 'error';
}

$conn->close();
header('Location: index.php');
exit();
?>
