<?php
// -------------------------------------------------------------
// Configuration for Put Your Money (scovell.xyz/put-your-money)
// -------------------------------------------------------------

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// Load shared scovell.xyz DB credentials when available
$sharedDbConfig = dirname(__DIR__) . '/api/db-config.php';
if (is_file($sharedDbConfig)) {
    require_once $sharedDbConfig;
}

// Optional standalone/local override (gitignored)
$localDbConfig = __DIR__ . '/config.local.php';
if (is_file($localDbConfig)) {
    require_once $localDbConfig;
}

$servername = defined('DB_HOST') ? DB_HOST : 'localhost';
$username   = defined('DB_USER') ? DB_USER : '';
$password   = defined('DB_PASS') ? DB_PASS : '';
$dbname     = defined('DB_NAME') ? DB_NAME : 'scovell';

// --- Timezone Setting ---
date_default_timezone_set('Pacific/Auckland');

// --- Application Settings ---
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443) ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'scovell.xyz';
$app_base_url = $protocol . '://' . $host . '/put-your-money';

// --- Email Settings ---
$email_from_address = "noreply@scovell.xyz";

// --- Session Helper ---
if (!function_exists('pym_start_session')) {
    function pym_start_session(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_name('put_your_money_session');
            session_set_cookie_params([
                'path' => '/put-your-money/',
                'secure' => true,
                'httponly' => true,
                'samesite' => 'Lax'
            ]);
            session_start();
        }
    }
}

// --- CSRF Protection Helpers ---
if (!function_exists('pym_csrf_token')) {
    function pym_csrf_token(): string {
        pym_start_session();
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('pym_csrf_field')) {
    function pym_csrf_field(): string {
        $token = htmlspecialchars(pym_csrf_token(), ENT_QUOTES, 'UTF-8');
        return '<input type="hidden" name="csrf_token" value="' . $token . '">';
    }
}

if (!function_exists('pym_verify_csrf')) {
    function pym_verify_csrf(?string $provided = null): bool {
        pym_start_session();
        $expected = $_SESSION['csrf_token'] ?? '';
        if ($provided === null) {
            $provided = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        }
        return is_string($expected) && $expected !== '' && is_string($provided) && hash_equals($expected, $provided);
    }
}

if (!function_exists('pym_require_csrf')) {
    function pym_require_csrf(bool $is_json = false, string $redirect_to = 'index.php'): void {
        if (!pym_verify_csrf()) {
            if ($is_json) {
                http_response_code(403);
                header('Content-Type: application/json');
                echo json_encode(['error' => 'Invalid or expired security token. Please reload the page and try again.']);
                exit();
            }
            $_SESSION['message'] = 'Your session security token expired. Please try again.';
            $_SESSION['message_type'] = 'error';
            header('Location: ' . $redirect_to);
            exit();
        }
    }
}

// --- Multi-Tenant Organization Helpers ---
if (!function_exists('pym_generate_invite_code')) {
    function pym_generate_invite_code(mysqli $conn): string {
        for ($i = 0; $i < 10; $i++) {
            $code = 'PYM' . strtoupper(bin2hex(random_bytes(4)));
            $stmt = $conn->prepare("SELECT id FROM thread_orgs WHERE invite_code = ?");
            $stmt->bind_param("s", $code);
            $stmt->execute();
            $exists = $stmt->get_result()->num_rows > 0;
            $stmt->close();
            if (!$exists) {
                return $code;
            }
        }
        return 'PYM' . strtoupper(bin2hex(random_bytes(6)));
    }
}

if (!function_exists('pym_generate_slug')) {
    function pym_generate_slug(mysqli $conn, string $name): string {
        $base = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $name), '-'));
        if ($base === '') {
            $base = 'org';
        }
        $base = substr($base, 0, 120);
        $slug = $base;
        $counter = 1;
        while (true) {
            $stmt = $conn->prepare("SELECT id FROM thread_orgs WHERE slug = ?");
            $stmt->bind_param("s", $slug);
            $stmt->execute();
            $exists = $stmt->get_result()->num_rows > 0;
            $stmt->close();
            if (!$exists) {
                return $slug;
            }
            $counter++;
            $slug = $base . '-' . $counter;
        }
    }
}

if (!function_exists('pym_get_user_orgs')) {
    function pym_get_user_orgs(mysqli $conn, int $user_id): array {
        $stmt = $conn->prepare("
            SELECT o.id, o.name, o.slug, o.invite_code, m.role, m.company_name, m.role_id
            FROM thread_org_members m
            JOIN thread_orgs o ON m.org_id = o.id
            WHERE m.user_id = ?
            ORDER BY o.name ASC
        ");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $orgs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $orgs;
    }
}

if (!function_exists('pym_get_membership')) {
    function pym_get_membership(mysqli $conn, int $user_id, int $org_id): ?array {
        $stmt = $conn->prepare("
            SELECT o.id, o.name, o.slug, o.invite_code, m.role, m.company_name, m.role_id
            FROM thread_org_members m
            JOIN thread_orgs o ON m.org_id = o.id
            WHERE m.user_id = ? AND m.org_id = ?
            LIMIT 1
        ");
        $stmt->bind_param("ii", $user_id, $org_id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }
}

if (!function_exists('pym_create_org')) {
    function pym_create_org(mysqli $conn, string $name, int $creator_user_id, ?string $company_name = null, ?int $role_id = null): ?array {
        $name = trim($name);
        if ($name === '') {
            return null;
        }
        $slug = pym_generate_slug($conn, $name);
        $invite_code = pym_generate_invite_code($conn);

        $stmt = $conn->prepare("INSERT INTO thread_orgs (name, slug, invite_code) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $name, $slug, $invite_code);
        if (!$stmt->execute()) {
            $stmt->close();
            return null;
        }
        $org_id = (int)$conn->insert_id;
        $stmt->close();

        $company = $company_name ?: $name;
        $stmt = $conn->prepare("INSERT INTO thread_org_members (org_id, user_id, role, company_name, role_id) VALUES (?, ?, 'admin', ?, ?)");
        $stmt->bind_param("iisi", $org_id, $creator_user_id, $company, $role_id);
        $stmt->execute();
        $stmt->close();

        return [
            'id' => $org_id,
            'name' => $name,
            'slug' => $slug,
            'invite_code' => $invite_code,
            'role' => 'admin',
            'company_name' => $company,
            'role_id' => $role_id,
        ];
    }
}

if (!function_exists('pym_join_org_by_code')) {
    function pym_join_org_by_code(mysqli $conn, string $invite_code, int $user_id, ?string $company_name = null, ?int $role_id = null): ?array {
        $invite_code = strtoupper(trim($invite_code));
        if ($invite_code === '') {
            return null;
        }
        $stmt = $conn->prepare("SELECT id, name, slug, invite_code FROM thread_orgs WHERE UPPER(invite_code) = ? LIMIT 1");
        $stmt->bind_param("s", $invite_code);
        $stmt->execute();
        $org = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$org) {
            return null;
        }
        $org_id = (int)$org['id'];

        $existing = pym_get_membership($conn, $user_id, $org_id);
        if ($existing) {
            return $existing;
        }

        $stmt = $conn->prepare("INSERT INTO thread_org_members (org_id, user_id, role, company_name, role_id) VALUES (?, ?, 'member', ?, ?)");
        $stmt->bind_param("iisi", $org_id, $user_id, $company_name, $role_id);
        $stmt->execute();
        $stmt->close();

        return pym_get_membership($conn, $user_id, $org_id);
    }
}

if (!function_exists('pym_set_active_org_session')) {
    function pym_set_active_org_session(array $membership): void {
        $_SESSION['active_org_id'] = (int)$membership['id'];
        $_SESSION['active_org_name'] = $membership['name'];
        $_SESSION['active_org_slug'] = $membership['slug'];
        $_SESSION['active_org_invite_code'] = $membership['invite_code'];
        $_SESSION['active_org_role'] = $membership['role'];
        $_SESSION['is_org_admin'] = ($membership['role'] === 'admin');
        if (!empty($membership['company_name'])) {
            $_SESSION['company_name'] = $membership['company_name'];
        }
    }
}

if (!function_exists('pym_ensure_active_org')) {
    function pym_ensure_active_org(mysqli $conn, int $user_id): int {
        // 1. Validate existing session active_org_id
        if (!empty($_SESSION['active_org_id'])) {
            $membership = pym_get_membership($conn, $user_id, (int)$_SESSION['active_org_id']);
            if ($membership) {
                pym_set_active_org_session($membership);
                return (int)$membership['id'];
            }
        }

        // 2. Pick first existing membership
        $orgs = pym_get_user_orgs($conn, $user_id);
        if (!empty($orgs)) {
            pym_set_active_org_session($orgs[0]);
            return (int)$orgs[0]['id'];
        }

        // 3. Auto-create a personal org for users without any org membership
        $stmt = $conn->prepare("SELECT email, first_name, company_name, role_id FROM thread_users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        $label = '';
        if (!empty($user['first_name'])) {
            $label = $user['first_name'] . "'s Workspace";
        } elseif (!empty($user['email'])) {
            $prefix = explode('@', $user['email'])[0];
            $label = ucfirst($prefix) . "'s Workspace";
        } else {
            $label = 'Personal Workspace';
        }

        $company_name = !empty($user['company_name']) ? $user['company_name'] : $label;
        $role_id = !empty($user['role_id']) ? (int)$user['role_id'] : null;

        $created = pym_create_org($conn, $label, $user_id, $company_name, $role_id);
        if ($created) {
            pym_set_active_org_session($created);
            return (int)$created['id'];
        }

        return 0;
    }
}
