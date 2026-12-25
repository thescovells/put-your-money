<?php
// admin/user_edit.php - Edit a member's details within the active organization.

require_once 'auth_check.php';

$target_user_id = (int)($_GET['id'] ?? 0);
if ($target_user_id <= 0) {
    $conn->close();
    header('Location: users.php');
    exit();
}

// Ensure target user belongs to active org
$stmt = $conn->prepare("
    SELECT u.email, u.first_name, u.last_name,
           COALESCE(om.company_name, u.company_name) AS company_name,
           COALESCE(om.role_id, u.role_id) AS role_id
    FROM thread_org_members om
    JOIN thread_users u ON om.user_id = u.id
    WHERE om.org_id = ? AND om.user_id = ?
");
$stmt->bind_param("ii", $active_org_id, $target_user_id);
$stmt->execute();
$user_result = $stmt->get_result();
if ($user_result->num_rows === 0) {
    $stmt->close();
    $conn->close();
    header('Location: users.php');
    exit();
}
$user = $user_result->fetch_assoc();
$stmt->close();

$message = '';
$message_type = '';

// --- Handle Form Submission (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    pym_require_csrf(false, 'user_edit.php?id=' . $target_user_id);

    $posted_user_id = (int)($_POST['user_id'] ?? 0);
    $first_name = trim((string)($_POST['first_name'] ?? ''));
    $last_name = trim((string)($_POST['last_name'] ?? ''));
    $company_name = trim((string)($_POST['company_name'] ?? ''));
    $role_id = (int)($_POST['role_id'] ?? 0);

    if ($posted_user_id === $target_user_id) {
        $stmt = $conn->prepare("UPDATE thread_users SET first_name = ?, last_name = ? WHERE id = ?");
        $stmt->bind_param("ssi", $first_name, $last_name, $target_user_id);
        $stmt->execute();
        $stmt->close();

        $role_param = $role_id > 0 ? $role_id : null;
        $stmt = $conn->prepare("UPDATE thread_org_members SET company_name = ?, role_id = ? WHERE org_id = ? AND user_id = ?");
        $stmt->bind_param("siii", $company_name, $role_param, $active_org_id, $target_user_id);
        if ($stmt->execute()) {
            $stmt->close();
            $conn->close();
            $_SESSION['message'] = "Member updated successfully.";
            $_SESSION['message_type'] = 'success';
            header('Location: users.php');
            exit();
        } else {
            $message = "Error updating member.";
            $message_type = 'error';
            $stmt->close();
        }
    }
}

// Fetch roles visible to active org
$stmt = $conn->prepare("SELECT id, role_name FROM thread_roles WHERE org_id IS NULL OR org_id = ? ORDER BY role_name ASC");
$stmt->bind_param("i", $active_org_id);
$stmt->execute();
$roles = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$conn->close();
include '_header.php';
?>

<h1 class="text-2xl font-bold mb-6">Edit Member: <?php echo htmlspecialchars($user['email']); ?></h1>

<?php if ($message): ?>
    <div class="p-4 mb-4 text-sm <?php echo $message_type === 'success' ? 'text-green-700 bg-green-100' : 'text-red-700 bg-red-100'; ?> rounded-lg" role="alert">
        <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
    </div>
<?php endif; ?>

<form action="user_edit.php?id=<?php echo $target_user_id; ?>" method="POST" class="bg-gray-50 p-6 rounded-lg">
    <?php echo pym_csrf_field(); ?>
    <input type="hidden" name="user_id" value="<?php echo $target_user_id; ?>">

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div>
            <label for="first_name" class="block text-sm font-medium text-gray-700">First Name</label>
            <input type="text" name="first_name" id="first_name" value="<?php echo htmlspecialchars($user['first_name']); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 border" required>
        </div>
        <div>
            <label for="last_name" class="block text-sm font-medium text-gray-700">Last Name</label>
            <input type="text" name="last_name" id="last_name" value="<?php echo htmlspecialchars($user['last_name']); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 border" required>
        </div>
        <div>
            <label for="company_name" class="block text-sm font-medium text-gray-700">Company Name</label>
            <input type="text" name="company_name" id="company_name" value="<?php echo htmlspecialchars($user['company_name'] ?? ''); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 border" required>
        </div>
        <div>
            <label for="role_id" class="block text-sm font-medium text-gray-700">Role</label>
            <select name="role_id" id="role_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 border" required>
                <option value="">-- Select Role --</option>
                <?php foreach ($roles as $role): ?>
                    <option value="<?php echo (int)$role['id']; ?>" <?php echo ((int)$user['role_id'] === (int)$role['id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($role['role_name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div class="mt-6 border-t pt-6 flex justify-end space-x-4">
        <a href="users.php" class="bg-gray-200 hover:bg-gray-300 text-black font-bold py-2 px-4 rounded">Cancel</a>
        <button type="submit" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
            Save Changes
        </button>
    </div>
</form>

<?php include '_footer.php'; ?>
