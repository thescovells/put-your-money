<?php
// admin/users.php - Lists all users.

require_once 'auth_check.php';

// --- Handle Actions (POST for Delete/Toggle Admin) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $user_id = (int)($_POST['user_id'] ?? 0);

    if ($action === 'delete' && $user_id > 0) {
        // Prevent admin from deleting themselves
        if ($user_id === $_SESSION['user_id']) {
            // Set error message
        } else {
            $stmt = $conn->prepare("DELETE FROM thread_users WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $stmt->close();
        }
    } elseif ($action === 'toggle_admin' && $user_id > 0) {
        // Prevent admin from removing their own admin status
        if ($user_id !== $_SESSION['user_id']) {
            $stmt = $conn->prepare("UPDATE thread_users SET is_admin = !is_admin WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $stmt->close();
        }
    }
    // Redirect to the same page to see changes
    header("Location: users.php");
    exit();
}


// --- Fetch All Users ---
$users_sql = "
    SELECT u.id, u.email, u.first_name, u.last_name, u.company_name, u.is_admin, r.role_name 
    FROM thread_users u
    LEFT JOIN thread_roles r ON u.role_id = r.id
    ORDER BY u.created_at DESC
";
$users_result = $conn->query($users_sql);
$users = $users_result->fetch_all(MYSQLI_ASSOC);

$conn->close();
include '_header.php';
?>

<h1 class="text-2xl font-bold mb-6">User Management</h1>

<div class="overflow-x-auto">
    <table class="min-w-full bg-white">
        <thead class="bg-gray-800 text-white">
            <tr>
                <th class="text-left py-3 px-4">Email</th>
                <th class="text-left py-3 px-4">Name</th>
                <th class="text-left py-3 px-4">Company</th>
                <th class="text-left py-3 px-4">Role</th>
                <th class="text-center py-3 px-4">Admin?</th>
                <th class="text-center py-3 px-4">Actions</th>
            </tr>
        </thead>
        <tbody class="text-gray-700">
            <?php foreach ($users as $user): ?>
                <tr class="border-b <?php echo $user['id'] === $_SESSION['user_id'] ? 'bg-blue-50' : ''; ?>">
                    <td class="py-3 px-4"><?php echo htmlspecialchars($user['email']); ?></td>
                    <td class="py-3 px-4"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></td>
                    <td class="py-3 px-4"><?php echo htmlspecialchars($user['company_name']); ?></td>
                    <td class="py-3 px-4"><?php echo htmlspecialchars($user['role_name'] ?? 'N/A'); ?></td>
                    <td class="py-3 px-4 text-center"><?php echo $user['is_admin'] ? 'Yes' : 'No'; ?></td>
                    <td class="py-3 px-4 text-center">
                        <a href="user_edit.php?id=<?php echo $user['id']; ?>" class="text-blue-600 hover:underline text-sm">Edit</a>
                        
                        <?php if ($user['id'] !== $_SESSION['user_id']): // Can't delete or toggle self ?>
                        <form action="users.php" method="POST" class="inline-block ml-2" onsubmit="return confirm('Are you sure you want to toggle admin status for this user?');">
                            <input type="hidden" name="action" value="toggle_admin">
                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                            <button type="submit" class="text-purple-600 hover:underline text-sm"><?php echo $user['is_admin'] ? 'Remove Admin' : 'Make Admin'; ?></button>
                        </form>
                        <form action="users.php" method="POST" class="inline-block ml-2" onsubmit="return confirm('Are you sure you want to DELETE this user? This is irreversible.');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                            <button type="submit" class="text-red-600 hover:underline text-sm">Delete</button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include '_footer.php'; ?>
