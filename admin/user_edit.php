<?php
// admin/user_edit.php - Form to edit a user's details.

require_once 'auth_check.php';

$user_id = (int)($_GET['id'] ?? 0);
if (empty($user_id)) {
    header('Location: users.php');
    exit();
}

$message = '';
$message_type = '';

// --- Handle Form Submission (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $posted_user_id = (int)($_POST['user_id'] ?? 0);
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $company_name = trim($_POST['company_name']);
    $role_id = (int)($_POST['role_id']);

    if ($posted_user_id === $user_id) {
        $stmt = $conn->prepare("UPDATE thread_users SET first_name = ?, last_name = ?, company_name = ?, role_id = ? WHERE id = ?");
        $stmt->bind_param("sssii", $first_name, $last_name, $company_name, $role_id, $user_id);
        if ($stmt->execute()) {
            // Using session to pass message back to users.php
            $_SESSION['message'] = "User updated successfully.";
            $_SESSION['message_type'] = 'success';
            header('Location: users.php');
            exit();
        } else {
            $message = "Error updating user: " . $conn->error;
            $message_type = 'error';
        }
        $stmt->close();
    }
}

// --- Fetch Data for Form (GET) ---
// Fetch user data
$stmt = $conn->prepare("SELECT email, first_name, last_name, company_name, role_id FROM thread_users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_result = $stmt->get_result();
if ($user_result->num_rows === 0) {
    header('Location: users.php');
    exit();
}
$user = $user_result->fetch_assoc();
$stmt->close();

// Fetch roles for the dropdown
$roles_result = $conn->query("SELECT id, role_name FROM thread_roles ORDER BY role_name ASC");
$roles = $roles_result->fetch_all(MYSQLI_ASSOC);

$conn->close();
include '_header.php';
?>

<h1 class="text-2xl font-bold mb-6">Edit User: <?php echo htmlspecialchars($user['email']); ?></h1>

<?php if ($message): ?>
    <div class="p-4 mb-4 text-sm <?php echo $message_type === 'success' ? 'text-green-700 bg-green-100' : 'text-red-700 bg-red-100'; ?> rounded-lg" role="alert">
        <?php echo $message; ?>
    </div>
<?php endif; ?>

<form action="user_edit.php?id=<?php echo $user_id; ?>" method="POST" class="bg-gray-50 p-6 rounded-lg">
    <input type="hidden" name="user_id" value="<?php echo $user_id; ?>">
    
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div>
            <label for="first_name" class="block text-sm font-medium text-gray-700">First Name</label>
            <input type="text" name="first_name" id="first_name" value="<?php echo htmlspecialchars($user['first_name']); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
        </div>
        <div>
            <label for="last_name" class="block text-sm font-medium text-gray-700">Last Name</label>
            <input type="text" name="last_name" id="last_name" value="<?php echo htmlspecialchars($user['last_name']); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
        </div>
        <div>
            <label for="company_name" class="block text-sm font-medium text-gray-700">Company Name</label>
            <input type="text" name="company_name" id="company_name" value="<?php echo htmlspecialchars($user['company_name']); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
        </div>
        <div>
            <label for="role_id" class="block text-sm font-medium text-gray-700">Role</label>
            <select name="role_id" id="role_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
                <option value="">-- Select Role --</option>
                <?php foreach ($roles as $role): ?>
                    <option value="<?php echo $role['id']; ?>" <?php echo ($user['role_id'] == $role['id']) ? 'selected' : ''; ?>>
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
