<?php
// admin/roles.php - CRUD for user roles.

require_once 'auth_check.php';

$message = '';
$message_type = '';
$edit_role = null;

// --- Handle Actions (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $role_name = trim($_POST['role_name']);
        if (!empty($role_name)) {
            $stmt = $conn->prepare("INSERT INTO thread_roles (role_name) VALUES (?)");
            $stmt->bind_param("s", $role_name);
            if ($stmt->execute()) {
                $message = "Role added successfully.";
                $message_type = 'success';
            } else {
                $message = "Error adding role: " . $conn->error;
                $message_type = 'error';
            }
            $stmt->close();
        }
    } elseif ($action === 'update') {
        $role_id = (int)$_POST['role_id'];
        $role_name = trim($_POST['role_name']);
        if (!empty($role_name) && !empty($role_id)) {
            $stmt = $conn->prepare("UPDATE thread_roles SET role_name = ? WHERE id = ?");
            $stmt->bind_param("si", $role_name, $role_id);
            if ($stmt->execute()) {
                $message = "Role updated successfully.";
                $message_type = 'success';
            } else {
                $message = "Error updating role: " . $conn->error;
                $message_type = 'error';
            }
            $stmt->close();
        }
    } elseif ($action === 'delete') {
        $role_id = (int)$_POST['role_id'];
        if (!empty($role_id)) {
            $stmt = $conn->prepare("UPDATE thread_users SET role_id = NULL WHERE role_id = ?");
            $stmt->bind_param("i", $role_id);
            $stmt->execute();
            $stmt->close();

            $stmt = $conn->prepare("DELETE FROM thread_roles WHERE id = ?");
            $stmt->bind_param("i", $role_id);
            if ($stmt->execute()) {
                $message = "Role deleted successfully.";
                $message_type = 'success';
            } else {
                $message = "Error deleting role: " . $conn->error;
                $message_type = 'error';
            }
            $stmt->close();
        }
    }
}

// --- Handle Edit Action (GET) ---
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $role_id = (int)$_GET['id'];
    $stmt = $conn->prepare("SELECT id, role_name FROM thread_roles WHERE id = ?");
    $stmt->bind_param("i", $role_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $edit_role = $result->fetch_assoc();
    }
    $stmt->close();
}

// --- Fetch All Roles ---
$roles_result = $conn->query("SELECT id, role_name FROM thread_roles ORDER BY role_name ASC");
$roles = $roles_result->fetch_all(MYSQLI_ASSOC);

$conn->close();
include '_header.php';
?>

<h1 class="text-2xl font-bold mb-6">Role Management</h1>

<?php if ($message): ?>
    <div class="p-4 mb-4 text-sm <?php echo $message_type === 'success' ? 'text-green-700 bg-green-100' : 'text-red-700 bg-red-100'; ?> rounded-lg" role="alert">
        <?php echo $message; ?>
    </div>
<?php endif; ?>

<!-- Add/Edit Form -->
<div class="bg-gray-50 p-6 rounded-lg mb-8">
    <h2 class="text-xl font-bold mb-4"><?php echo $edit_role ? 'Edit Role' : 'Add New Role'; ?></h2>
    <form action="roles.php" method="POST">
        <?php if ($edit_role): ?>
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="role_id" value="<?php echo $edit_role['id']; ?>">
        <?php else: ?>
            <input type="hidden" name="action" value="add">
        <?php endif; ?>
        
        <div class="flex items-end">
            <div class="flex-grow">
                <label for="role_name" class="block text-sm font-medium text-gray-700">Role Name</label>
                <input type="text" name="role_name" id="role_name" value="<?php echo htmlspecialchars($edit_role['role_name'] ?? ''); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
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

<!-- Roles List -->
<div class="overflow-x-auto">
    <h2 class="text-xl font-bold mb-4">Existing Roles</h2>
    <table class="min-w-full bg-white">
        <thead class="bg-gray-800 text-white">
            <tr>
                <th class="text-left py-3 px-4">ID</th>
                <th class="text-left py-3 px-4">Role Name</th>
                <th class="text-center py-3 px-4">Actions</th>
            </tr>
        </thead>
        <tbody class="text-gray-700">
            <?php foreach ($roles as $role): ?>
                <tr class="border-b">
                    <td class="py-3 px-4"><?php echo $role['id']; ?></td>
                    <td class="py-3 px-4"><?php echo htmlspecialchars($role['role_name']); ?></td>
                    <td class="py-3 px-4 text-center">
                        <a href="?action=edit&id=<?php echo $role['id']; ?>" class="text-blue-600 hover:underline">Edit</a>
                        <form action="roles.php" method="POST" class="inline-block ml-4" onsubmit="return confirm('Are you sure you want to delete this role?');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="role_id" value="<?php echo $role['id']; ?>">
                            <button type="submit" class="text-red-600 hover:underline">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include '_footer.php'; ?>
