<?php
// admin/users.php - Lists and manages members of the active organization.

require_once 'auth_check.php';

// --- Handle Actions (POST for Remove / Toggle Org Admin) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    pym_require_csrf(false, 'users.php');

    $action = $_POST['action'] ?? '';
    $target_user_id = (int)($_POST['user_id'] ?? 0);

    if ($action === 'remove' && $target_user_id > 0) {
        if ($target_user_id === (int)$_SESSION['user_id']) {
            $_SESSION['message'] = "You cannot remove yourself from the organization.";
            $_SESSION['message_type'] = 'error';
        } else {
            $stmt = $conn->prepare("DELETE FROM thread_org_members WHERE org_id = ? AND user_id = ?");
            $stmt->bind_param("ii", $active_org_id, $target_user_id);
            $stmt->execute();
            $stmt->close();
            $_SESSION['message'] = "Member removed from organization.";
            $_SESSION['message_type'] = 'success';
        }
    } elseif ($action === 'toggle_admin' && $target_user_id > 0) {
        if ($target_user_id === (int)$_SESSION['user_id']) {
            $_SESSION['message'] = "You cannot change your own admin role.";
            $_SESSION['message_type'] = 'error';
        } else {
            $stmt = $conn->prepare("UPDATE thread_org_members SET role = IF(role = 'admin', 'member', 'admin') WHERE org_id = ? AND user_id = ?");
            $stmt->bind_param("ii", $active_org_id, $target_user_id);
            $stmt->execute();
            $stmt->close();
            $_SESSION['message'] = "Member admin role updated.";
            $_SESSION['message_type'] = 'success';
        }
    }
    $conn->close();
    header("Location: users.php");
    exit();
}

// --- Fetch Members of Active Organization ---
$users_sql = "
    SELECT u.id, u.email, u.first_name, u.last_name,
           COALESCE(om.company_name, u.company_name) AS company_name,
           om.role AS org_role,
           r.role_name
    FROM thread_org_members om
    JOIN thread_users u ON om.user_id = u.id
    LEFT JOIN thread_roles r ON COALESCE(om.role_id, u.role_id) = r.id
    WHERE om.org_id = ?
    ORDER BY om.joined_at DESC
";
$stmt = $conn->prepare($users_sql);
$stmt->bind_param("i", $active_org_id);
$stmt->execute();
$users = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$conn->close();
include '_header.php';
?>

<h1 class="text-2xl font-bold mb-6">Organization Members</h1>

<?php if (!empty($_SESSION['message'])): ?>
    <div class="p-4 mb-4 text-sm <?php echo ($_SESSION['message_type'] ?? '') === 'error' ? 'text-red-700 bg-red-100' : 'text-green-700 bg-green-100'; ?> rounded-lg" role="alert">
        <?php echo htmlspecialchars($_SESSION['message'], ENT_QUOTES, 'UTF-8'); ?>
    </div>
    <?php unset($_SESSION['message'], $_SESSION['message_type']); ?>
<?php endif; ?>

<div class="overflow-x-auto">
    <table class="min-w-full bg-white">
        <thead class="bg-gray-800 text-white">
            <tr>
                <th class="text-left py-3 px-4">Email</th>
                <th class="text-left py-3 px-4">Name</th>
                <th class="text-left py-3 px-4">Company</th>
                <th class="text-left py-3 px-4">Role</th>
                <th class="text-center py-3 px-4">Org Admin?</th>
                <th class="text-center py-3 px-4">Actions</th>
            </tr>
        </thead>
        <tbody class="text-gray-700">
            <?php foreach ($users as $user): ?>
                <tr class="border-b <?php echo ((int)$user['id'] === (int)$_SESSION['user_id']) ? 'bg-blue-50' : ''; ?>">
                    <td class="py-3 px-4"><?php echo htmlspecialchars($user['email']); ?></td>
                    <td class="py-3 px-4"><?php echo htmlspecialchars(trim($user['first_name'] . ' ' . $user['last_name'])); ?></td>
                    <td class="py-3 px-4"><?php echo htmlspecialchars($user['company_name'] ?? ''); ?></td>
                    <td class="py-3 px-4"><?php echo htmlspecialchars($user['role_name'] ?? 'N/A'); ?></td>
                    <td class="py-3 px-4 text-center"><?php echo ($user['org_role'] === 'admin') ? 'Yes' : 'No'; ?></td>
                    <td class="py-3 px-4 text-center">
                        <a href="user_edit.php?id=<?php echo (int)$user['id']; ?>" class="text-blue-600 hover:underline text-sm">Edit</a>

                        <?php if ((int)$user['id'] !== (int)$_SESSION['user_id']): ?>
                        <form action="users.php" method="POST" class="inline-block ml-2" onsubmit="return confirm('Toggle org admin role for this member?');">
                            <?php echo pym_csrf_field(); ?>
                            <input type="hidden" name="action" value="toggle_admin">
                            <input type="hidden" name="user_id" value="<?php echo (int)$user['id']; ?>">
                            <button type="submit" class="text-purple-600 hover:underline text-sm"><?php echo ($user['org_role'] === 'admin') ? 'Remove Admin' : 'Make Admin'; ?></button>
                        </form>
                        <form action="users.php" method="POST" class="inline-block ml-2" onsubmit="return confirm('Remove this member from your organization?');">
                            <?php echo pym_csrf_field(); ?>
                            <input type="hidden" name="action" value="remove">
                            <input type="hidden" name="user_id" value="<?php echo (int)$user['id']; ?>">
                            <button type="submit" class="text-red-600 hover:underline text-sm">Remove</button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include '_footer.php'; ?>
