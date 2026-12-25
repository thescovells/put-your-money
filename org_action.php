<?php
// org_action.php - Handles organization switching, creation, and joining by invite code.

require_once 'auth_check.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php');
    exit();
}

pym_require_csrf(false, 'dashboard.php');

$user_id = (int)$_SESSION['user_id'];
$action = $_POST['action'] ?? '';
$return_to = $_POST['return_to'] ?? 'dashboard.php';

// Restrict return_to to safe local PHP filenames
$allowed_returns = ['dashboard.php', 'leaderboard.php', 'performance.php', 'profile.php', 'badges.php', 'how-to-play.php', 'admin/index.php'];
if (!in_array($return_to, $allowed_returns, true)) {
    $return_to = 'dashboard.php';
}

// Helper to reset in-progress quiz session data when changing organizations
function pym_clear_quiz_session(): void {
    unset(
        $_SESSION['quiz_questions'],
        $_SESSION['quiz_budget_allocations'],
        $_SESSION['quiz_toolkit_used'],
        $_SESSION['running_total'],
        $_SESSION['answer_result'],
        $_SESSION['quiz_org_id']
    );
}

if ($action === 'switch') {
    $target_org_id = (int)($_POST['org_id'] ?? 0);
    $membership = pym_get_membership($conn, $user_id, $target_org_id);
    if ($membership) {
        pym_set_active_org_session($membership);
        pym_clear_quiz_session();
        $_SESSION['message'] = 'Switched organization to ' . htmlspecialchars($membership['name'], ENT_QUOTES, 'UTF-8') . '.';
        $_SESSION['message_type'] = 'success';
    } else {
        $_SESSION['message'] = 'You do not belong to that organization.';
        $_SESSION['message_type'] = 'error';
    }
} elseif ($action === 'create') {
    $org_name = trim($_POST['org_name'] ?? '');
    if ($org_name === '' || mb_strlen($org_name) > 150) {
        $_SESSION['message'] = 'Please enter a valid organization name (1-150 characters).';
        $_SESSION['message_type'] = 'error';
    } else {
        // Fetch user's current company/role defaults
        $stmt = $conn->prepare("SELECT company_name, role_id FROM thread_users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $u = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        $created = pym_create_org(
            $conn,
            $org_name,
            $user_id,
            $u['company_name'] ?? $org_name,
            !empty($u['role_id']) ? (int)$u['role_id'] : null
        );
        if ($created) {
            pym_set_active_org_session($created);
            pym_clear_quiz_session();
            $_SESSION['message'] = 'Created organization "' . htmlspecialchars($created['name'], ENT_QUOTES, 'UTF-8') . '"! Invite code: ' . htmlspecialchars($created['invite_code'], ENT_QUOTES, 'UTF-8');
            $_SESSION['message_type'] = 'success';
        } else {
            $_SESSION['message'] = 'Could not create organization. Please try again.';
            $_SESSION['message_type'] = 'error';
        }
    }
} elseif ($action === 'join') {
    $invite_code = trim($_POST['invite_code'] ?? '');
    if ($invite_code === '') {
        $_SESSION['message'] = 'Please enter an organization invite code.';
        $_SESSION['message_type'] = 'error';
    } else {
        $stmt = $conn->prepare("SELECT company_name, role_id FROM thread_users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $u = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        $joined = pym_join_org_by_code(
            $conn,
            $invite_code,
            $user_id,
            $u['company_name'] ?? null,
            !empty($u['role_id']) ? (int)$u['role_id'] : null
        );
        if ($joined) {
            pym_set_active_org_session($joined);
            pym_clear_quiz_session();
            $_SESSION['message'] = 'Joined organization "' . htmlspecialchars($joined['name'], ENT_QUOTES, 'UTF-8') . '"!';
            $_SESSION['message_type'] = 'success';
        } else {
            $_SESSION['message'] = 'Invalid invite code. Please double-check and try again.';
            $_SESSION['message_type'] = 'error';
        }
    }
}

$conn->close();
header('Location: ' . $return_to);
exit();
?>
