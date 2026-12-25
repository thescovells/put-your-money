<?php
// profile.php - User profile creation and editing (org-scoped role & company).

require_once 'auth_check.php';

$user_id = (int)$_SESSION['user_id'];
$message = '';
$message_type = '';

// --- Handle Form Submission (POST Request) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    pym_require_csrf(false, 'profile.php');

    $first_name = trim((string)($_POST['first_name'] ?? ''));
    $last_name = trim((string)($_POST['last_name'] ?? ''));
    $company_name = trim((string)($_POST['company_name'] ?? ''));
    $role_id = (int)($_POST['role_id'] ?? 0);

    if ($first_name === '' || $last_name === '' || $role_id <= 0) {
        $message = "First name, last name, and role are required.";
        $message_type = 'error';
    } else {
        // Verify role is shared default or belongs to active org
        $stmt = $conn->prepare("SELECT id FROM thread_roles WHERE id = ? AND (org_id IS NULL OR org_id = ?)");
        $stmt->bind_param("ii", $role_id, $active_org_id);
        $stmt->execute();
        $valid_role = $stmt->get_result()->num_rows > 0;
        $stmt->close();

        if (!$valid_role) {
            $message = "Please select a valid role.";
            $message_type = 'error';
        } else {
            // Update user record
            $stmt = $conn->prepare("UPDATE thread_users SET first_name = ?, last_name = ?, company_name = ?, role_id = ? WHERE id = ?");
            $stmt->bind_param("sssii", $first_name, $last_name, $company_name, $role_id, $user_id);
            $ok_user = $stmt->execute();
            $stmt->close();

            // Update org membership record
            $stmt = $conn->prepare("UPDATE thread_org_members SET company_name = ?, role_id = ? WHERE org_id = ? AND user_id = ?");
            $stmt->bind_param("siii", $company_name, $role_id, $active_org_id, $user_id);
            $stmt->execute();
            $stmt->close();

            if ($ok_user) {
                $_SESSION['first_name'] = $first_name;
                $_SESSION['company_name'] = $company_name;
                $_SESSION['message'] = "Your profile has been updated successfully!";
                $_SESSION['message_type'] = 'success';
                $conn->close();
                header('Location: dashboard.php');
                exit();
            } else {
                $message = "There was an error updating your profile. Please try again.";
                $message_type = 'error';
            }
        }
    }
}

// --- Fetch Data for Form (GET Request) ---
$stmt = $conn->prepare("SELECT id, role_name FROM thread_roles WHERE org_id IS NULL OR org_id = ? ORDER BY role_name ASC");
$stmt->bind_param("i", $active_org_id);
$stmt->execute();
$roles = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$stmt = $conn->prepare("
    SELECT u.first_name, u.last_name, COALESCE(om.company_name, u.company_name) AS company_name, COALESCE(om.role_id, u.role_id) AS role_id
    FROM thread_users u
    LEFT JOIN thread_org_members om ON om.user_id = u.id AND om.org_id = ?
    WHERE u.id = ?
");
$stmt->bind_param("ii", $active_org_id, $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

$all_achievements_result = $conn->query("SELECT * FROM thread_achievements ORDER BY id ASC");
$all_achievements = $all_achievements_result ? $all_achievements_result->fetch_all(MYSQLI_ASSOC) : [];

// Prepared statement (fixes legacy SQL interpolation)
$stmt = $conn->prepare("SELECT achievement_id FROM thread_user_achievements WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$earned_res = $stmt->get_result();
$earned_achievement_ids = [];
while ($row = $earned_res->fetch_assoc()) {
    $earned_achievement_ids[] = (int)$row['achievement_id'];
}
$stmt->close();

$conn->close();

include '_header.php';
?>

<main class="max-w-4xl mx-auto">
    <div class="bg-white p-8 rounded-lg shadow-md">
        <h2 class="text-2xl font-bold mb-6 text-center">Your Profile</h2>

        <?php
        if (isset($_SESSION['message'])) {
            $session_message = $_SESSION['message'];
            $session_message_type = $_SESSION['message_type'] ?? 'info';
            $color_class = 'bg-blue-100 border-blue-500 text-blue-700';
            if ($session_message_type === 'error') $color_class = 'bg-red-100 border-red-500 text-red-700';
            elseif ($session_message_type === 'success') $color_class = 'bg-green-100 border-green-500 text-green-700';
            echo "<div class=\"border-l-4 p-4 mb-6 {$color_class}\" role=\"alert\"><p>" . htmlspecialchars($session_message, ENT_QUOTES, 'UTF-8') . "</p></div>";
            unset($_SESSION['message'], $_SESSION['message_type']);
        }

        if ($message) {
            $color_class = 'bg-red-100 border-red-500 text-red-700';
            echo "<div class=\"border-l-4 p-4 mb-6 {$color_class}\" role=\"alert\"><p>" . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . "</p></div>";
        }
        ?>

        <form action="profile.php" method="POST">
            <?php echo pym_csrf_field(); ?>
            <div class="mb-4">
                <label for="first_name" class="block text-gray-700 text-sm font-bold mb-2">First Name</label>
                <input type="text" id="first_name" name="first_name" value="<?php echo htmlspecialchars($user['first_name'] ?? ''); ?>" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700" required>
            </div>
            <div class="mb-4">
                <label for="last_name" class="block text-gray-700 text-sm font-bold mb-2">Last Name</label>
                <input type="text" id="last_name" name="last_name" value="<?php echo htmlspecialchars($user['last_name'] ?? ''); ?>" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700" required>
            </div>
            <div class="mb-4">
                <label for="company_name" class="block text-gray-700 text-sm font-bold mb-2">Company / Team</label>
                <input type="text" id="company_name" name="company_name" value="<?php echo htmlspecialchars($user['company_name'] ?? ''); ?>" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700" required>
            </div>
            <div class="mb-6">
                <label for="role_id" class="block text-gray-700 text-sm font-bold mb-2">Your Role</label>
                <select id="role_id" name="role_id" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700" required>
                    <option value="">-- Select your role --</option>
                    <?php foreach ($roles as $role): ?>
                        <option value="<?php echo (int)$role['id']; ?>" <?php echo ((int)($user['role_id'] ?? 0) === (int)$role['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($role['role_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="flex items-center justify-center">
                <button type="submit" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline w-full">
                    Save Profile &amp; Continue
                </button>
            </div>
        </form>
    </div>

    <div class="bg-white p-8 rounded-lg shadow-md mt-8">
        <h2 class="text-2xl font-bold mb-6 text-center">Your Achievements</h2>
        <?php if (empty($all_achievements)): ?>
            <p class="text-center text-gray-500">Achievements are not available at this time.</p>
        <?php else: ?>
            <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-6 gap-4 text-center">
                <?php foreach ($all_achievements as $achievement): ?>
                    <?php $is_earned = in_array((int)$achievement['id'], $earned_achievement_ids, true); ?>
                    <div class="p-2 flex flex-col items-center" title="<?php echo htmlspecialchars($achievement['name']) . ': ' . htmlspecialchars($achievement['description']); ?>">
                        <img src="<?php echo htmlspecialchars($achievement['icon_image_url']); ?>"
                             alt="<?php echo htmlspecialchars($achievement['name']); ?>"
                             class="w-20 h-20 mb-2 <?php echo $is_earned ? '' : 'filter grayscale'; ?>">
                        <p class="text-xs font-semibold <?php echo $is_earned ? 'text-gray-800' : 'text-gray-400'; ?>">
                            <?php echo htmlspecialchars($achievement['name']); ?>
                        </p>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php
include '_footer.php';
?>
