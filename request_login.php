<?php
// request_login.php - Handles the magic link request from the user.

require_once 'config.php';
pym_start_session();
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit();
}

pym_require_csrf(false, 'index.php');

// 1. Get and validate the email address.
$email = strtolower(trim((string)filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL)));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['message'] = "Invalid email address format.";
    $_SESSION['message_type'] = 'error';
    header('Location: index.php');
    exit();
}

// 2. Extract the domain from the email.
$domain = substr(strrchr($email, "@"), 1);
if ($domain === false || $domain === '') {
    $_SESSION['message'] = "Could not determine the domain from the email address.";
    $_SESSION['message_type'] = 'error';
    header('Location: index.php');
    exit();
}

// 3. Optional invite code lookup
$invite_code = strtoupper(trim((string)($_POST['invite_code'] ?? '')));
$target_org_id = null;
$company_name = ucfirst(explode('.', $domain)[0] ?: $domain);

if ($invite_code !== '') {
    $stmt = $conn->prepare("SELECT id, name FROM thread_orgs WHERE UPPER(invite_code) = ? LIMIT 1");
    $stmt->bind_param("s", $invite_code);
    $stmt->execute();
    $inv_res = $stmt->get_result();
    if ($inv_res->num_rows === 0) {
        $stmt->close();
        $conn->close();
        $_SESSION['message'] = "That organization invite code was not found. Please check the code or leave it blank to create your own workspace.";
        $_SESSION['message_type'] = 'error';
        header('Location: index.php');
        exit();
    }
    $inv_org = $inv_res->fetch_assoc();
    $target_org_id = (int)$inv_org['id'];
    $stmt->close();
}

// 4. Domain matching: check if email domain matches any organization's whitelist
$stmt = $conn->prepare("SELECT org_id, company_name FROM thread_domains WHERE LOWER(domain_name) = ? LIMIT 1");
$stmt->bind_param("s", $domain);
$stmt->execute();
$dom_res = $stmt->get_result();
if ($dom_res->num_rows > 0) {
    $dom_row = $dom_res->fetch_assoc();
    $company_name = $dom_row['company_name'];
    if ($target_org_id === null) {
        $target_org_id = (int)$dom_row['org_id'];
    }
}
$stmt->close();

// 5. Find or create user
$user_id = null;
$stmt = $conn->prepare("SELECT id, company_name, role_id FROM thread_users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$user_result = $stmt->get_result();

if ($user_result->num_rows > 0) {
    $user_data = $user_result->fetch_assoc();
    $user_id = (int)$user_data['id'];
    if (!empty($user_data['company_name'])) {
        $company_name = $user_data['company_name'];
    }
    $existing_role_id = !empty($user_data['role_id']) ? (int)$user_data['role_id'] : null;
} else {
    $userCountRes = $conn->query("SELECT COUNT(*) AS cnt FROM thread_users");
    $isAdmin = ($userCountRes && (int)$userCountRes->fetch_assoc()['cnt'] === 0) ? 1 : 0;

    $stmt_insert = $conn->prepare("INSERT INTO thread_users (email, company_name, first_name, last_name, is_admin) VALUES (?, ?, '', '', ?)");
    $stmt_insert->bind_param("ssi", $email, $company_name, $isAdmin);
    if ($stmt_insert->execute()) {
        $user_id = (int)$conn->insert_id;
    } else {
        $stmt_insert->close();
        $conn->close();
        $_SESSION['message'] = "There was an error creating your account. Please try again.";
        $_SESSION['message_type'] = 'error';
        header('Location: index.php');
        exit();
    }
    $stmt_insert->close();
    $existing_role_id = null;
}
$stmt->close();

// 6. If matched to a target org via invite code or domain, enroll user now (member by default)
if ($target_org_id !== null) {
    $stmt = $conn->prepare("INSERT IGNORE INTO thread_org_members (org_id, user_id, role, company_name, role_id) VALUES (?, ?, 'member', ?, ?)");
    $stmt->bind_param("iisi", $target_org_id, $user_id, $company_name, $existing_role_id);
    $stmt->execute();
    $stmt->close();
    $_SESSION['pending_org_id'] = $target_org_id;
}

// 7. Generate a secure, single-use token.
$token = bin2hex(random_bytes(32));
$expires_at = date('Y-m-d H:i:s', time() + (15 * 60));

$stmt = $conn->prepare("INSERT INTO thread_auth_tokens (user_id, token, expires_at) VALUES (?, ?, ?)");
$stmt->bind_param("iss", $user_id, $token, $expires_at);
if (!$stmt->execute()) {
    $stmt->close();
    $conn->close();
    $_SESSION['message'] = "Could not generate a login token. Please try again.";
    $_SESSION['message_type'] = 'error';
    header('Location: index.php');
    exit();
}
$stmt->close();

// 8. Send the magic link email.
$login_link = $app_base_url . '/login.php?token=' . urlencode($token);

$subject = "Your Login Link for Put Your Money";
$body = "
<html>
<head>
  <title>Your Login Link</title>
</head>
<body>
  <p>Hello,</p>
  <p>Click the link below to log in to <strong>Put Your Money</strong>. This link is valid for 15 minutes and can only be used once.</p>
  <p><a href='{$login_link}'>{$login_link}</a></p>
  <p>If you did not request this link, you can safely ignore this email.</p>
  <p>Thanks,<br>The Put Your Money Team</p>
</body>
</html>
";
$headers = "MIME-Version: 1.0\r\n";
$headers .= "Content-type:text/html;charset=UTF-8\r\n";
$headers .= "From: <{$email_from_address}>\r\n";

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
