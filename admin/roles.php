<?php
// admin/roles.php - CRUD for org-scoped user roles (plus read-only view of shared defaults).

require_once 'auth_check.php';

$message = '';
$message_type = '';
$edit_role = null;

// --- Handle Actions (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    pym_require_csrf(false, 'roles.php');

    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $role_name = trim((string)($_POST['role_name'] ?? ''));
        if ($role_name !== '') {
            $stmt = $conn->prepare("INSERT INTO thread_roles (org_id, role_name) VALUES (?, ?)");
            $stmt->bind_param("is", $active_org_id, $role_name);
            if ($stmt->execute()) {
                $message = "Role added successfully.";
                $message_type = 'success';
            } else {
                $message = "Error adding role (it may already exist).";
                $message_type = 'error';
            }
            $stmt->close();
        }
    } elseif ($action === 'update') {
        $role_id = (int)($_POST['role_id'] ?? 0);
        $role_name = trim((string)($_POST['role_name'] ?? ''));
        if ($role_name !== '' && $role_id > 0) {
            $stmt = $conn->prepare("UPDATE thread_roles SET role_name = ? WHERE id = ? AND org_id = ?");
            $stmt->bind_param("sii", $role_name, $role_id, $active_org_id);
            if ($stmt->execute() && $stmt->affected_rows >= 0) {
                $message = "Role updated successfully.";
                $message_type = 'success';
            } else {
                $message = "Error updating role.";
                $message_type = 'error';
            }
            $stmt->close();
        }
    } elseif ($action === 'delete') {
        $role_id = (int)($_POST['role_id'] ?? 0);
        if ($role_id > 0) {
            $stmt = $conn->prepare("UPDATE thread_org_members SET role_id = NULL WHERE role_id = ? AND org_id = ?");
            $stmt->bind_param("ii", $role_id, $active_org_id);
            $stmt->execute();
            $stmt->close();

            $stmt = $conn->prepare("DELETE FROM thread_roles WHERE id = ? AND org_id = ?");
            $stmt->bind_param("ii", $role_id, $active_org_id);
            if ($stmt->execute()) {
                $message = "Role deleted successfully.";
                $message_type = 'success';
            } else {
                $message = "Error deleting role.";
                $message_type = 'error';
            }
            $stmt->close();
        }
    }
}

// --- Handle Edit Action (GET) ---
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $role_id = (int)$_GET['id'];
    $stmt = $conn->prepare("SELECT id, role_name FROM thread_roles WHERE id = ? AND org_id = ?");
    $stmt->bind_param("ii", $role_id, $active_org_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $edit_role = $result->fetch_assoc();
    }
    $stmt->close();
}

// --- Fetch Roles (Shared defaults + Active org custom roles) ---
$stmt = $conn->prepare("SELECT id, org_id, role_name FROM thread_roles WHERE org_id IS NULL OR org_id = ? ORDER BY org_id IS NULL DESC, role_name ASC");
$stmt->bind_param("i", $active_org_id);
$stmt->execute();
$roles = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$conn->close();
include '_header.php';
?>

<h1 class="text-2xl font-bold mb-6">Role Management</h1>

<?php if ($message): ?>
    <div class="p-4 mb-4 text-sm <?php echo $message_type === 'success' ? 'text-green-700 bg-green-100' : 'text-red-700 bg-red-100'; ?> rounded-lg" role="alert">
        <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
    </div>
<?php endif; ?>

<div class="bg-gray-50 p-6 rounded-lg mb-8">
    <h2 class="text-xl font-bold mb-4"><?php echo $edit_role ? 'Edit Custom Role' : 'Add Custom Role'; ?></h2>
    <form action="roles.php" method="POST">
        <?php echo pym_csrf_field(); ?>
        <?php if ($edit_role): ?>
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="role_id" value="<?php echo (int)$edit_role['id']; ?>">
        <?php else: ?>
            <input type="hidden" name="action" value="add">
        <?php endif; ?>

        <div class="flex items-end">
            <div class="flex-grow">
                <label for="role_name" class="block text-sm font-medium text-gray-700">Role Name</label>
                <input type="text" name="role_name" id="role_name" value="<?php echo htmlspecialchars($edit_role['role_name'] ?? ''); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 border" required>
            </div>
            <div class="ml-4">
                <button type="submit" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                    <?php echo $edit_role ? 'Update Role' : 'Add Role'; ?>
                </button>
                <?php if ($edit_role): ?>
                    <a href="roles.php" class="text-sm text-gray-600 hover:underline ml-2">Cancel</a>
                <?php endif; ?>
            </div>
        </div>
    </form>
</div>

<div class="overflow-x-auto">
    <h2 class="text-xl font-bold mb-4">Available Roles</h2>
    <table class="min-w-full bg-white">
        <thead class="bg-gray-800 text-white">
            <tr>
                <th class="text-left py-3 px-4">ID</th>
                <th class="text-left py-3 px-4">Role Name</th>
                <th class="text-center py-3 px-4">Scope</th>
                <th class="text-center py-3 px-4">Actions</th>
            </tr>
        </thead>
        <tbody class="text-gray-700">
            <?php foreach ($roles as $role): ?>
                <tr class="border-b">
                    <td class="py-3 px-4"><?php echo (int)$role['id']; ?></td>
                    <td class="py-3 px-4"><?php echo htmlspecialchars($role['role_name']); ?></td>
                    <td class="py-3 px-4 text-center">
                        <?php if ($role['org_id'] === null): ?>
                            <span class="px-2 py-0.5 text-xs bg-gray-200 text-gray-700 rounded">Shared Default</span>
                        <?php else: ?>
                            <span class="px-2 py-0.5 text-xs bg-indigo-100 text-indigo-800 rounded">Organization</span>
                        <?php endif; ?>
                    </td>
                    <td class="py-3 px-4 text-center">
                        <?php if ($role['org_id'] !== null): ?>
                            <a href="?action=edit&id=<?php echo (int)$role['id']; ?>" class="text-blue-600 hover:underline">Edit</a>
                            <form action="roles.php" method="POST" class="inline-block ml-4" onsubmit="return confirm('Are you sure you want to delete this custom role?');">
                                <?php echo pym_csrf_field(); ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="role_id" value="<?php echo (int)$role['id']; ?>">
                                <button type="submit" class="text-red-600 hover:underline">Delete</button>
                            </form>
                        <?php else: ?>
                            <span class="text-xs text-gray-400">Default</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include '_footer.php'; ?>
