<?php
// admin/index.php - The main admin dashboard.

require_once 'auth_check.php';

// --- Fetch Dashboard Stats ---
$user_count = $conn->query("SELECT COUNT(*) as count FROM thread_users")->fetch_assoc()['count'];
$domain_count = $conn->query("SELECT COUNT(*) as count FROM thread_domains")->fetch_assoc()['count'];
$quiz_count = $conn->query("SELECT COUNT(*) as count FROM thread_quizzes")->fetch_assoc()['count'];
$question_count = $conn->query("SELECT COUNT(*) as count FROM thread_questions")->fetch_assoc()['count'];

$conn->close();

include '_header.php';
?>

<h1 class="text-2xl font-bold mb-6">Admin Dashboard</h1>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <div class="bg-blue-100 p-6 rounded-lg text-center">
        <p class="text-4xl font-bold"><?php echo $user_count; ?></p>
        <p class="text-lg text-blue-800">Total Users</p>
    </div>
    <div class="bg-green-100 p-6 rounded-lg text-center">
        <p class="text-4xl font-bold"><?php echo $domain_count; ?></p>
        <p class="text-lg text-green-800">Whitelisted Domains</p>
    </div>
    <div class="bg-yellow-100 p-6 rounded-lg text-center">
        <p class="text-4xl font-bold"><?php echo $quiz_count; ?></p>
        <p class="text-lg text-yellow-800">Total Quizzes</p>
    </div>
    <div class="bg-purple-100 p-6 rounded-lg text-center">
        <p class="text-4xl font-bold"><?php echo $question_count; ?></p>
        <p class="text-lg text-purple-800">Total Questions</p>
    </div>
</div>

<div class="bg-gray-50 p-6 rounded-lg">
    <h2 class="text-xl font-bold mb-4">Management Links</h2>
    <ul class="list-disc list-inside space-y-2">
        <li><a href="users.php" class="text-blue-600 hover:underline">User Management</a> - View, edit, and delete users.</li>
        <li><a href="domains.php" class="text-blue-600 hover:underline">Domain Whitelist</a> - Add or remove approved email domains.</li>
        <li><a href="roles.php" class="text-blue-600 hover:underline">Role Management</a> - Manage the user roles available for profiles.</li>
        <li><a href="categories.php" class="text-blue-600 hover:underline">Category Management</a> - Manage the quiz categories.</li>
        <li><a href="quizzes.php" class="text-blue-600 hover:underline">Quiz & Question Management</a> - Create, edit, and manage weekly quizzes and their associated questions.</li>
    </ul>
</div>

<?php
include '_footer.php';
?>
