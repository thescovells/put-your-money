<?php
// admin/index.php - The main org-scoped admin dashboard.

require_once 'auth_check.php';

// --- Fetch Org-Scoped Dashboard Stats ---
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM thread_org_members WHERE org_id = ?");
$stmt->bind_param("i", $active_org_id);
$stmt->execute();
$user_count = (int)$stmt->get_result()->fetch_assoc()['count'];
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) as count FROM thread_domains WHERE org_id = ?");
$stmt->bind_param("i", $active_org_id);
$stmt->execute();
$domain_count = (int)$stmt->get_result()->fetch_assoc()['count'];
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) as count FROM thread_quizzes WHERE org_id = ?");
$stmt->bind_param("i", $active_org_id);
$stmt->execute();
$quiz_count = (int)$stmt->get_result()->fetch_assoc()['count'];
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) as count FROM thread_questions q JOIN thread_quizzes qz ON q.quiz_id = qz.id WHERE qz.org_id = ?");
$stmt->bind_param("i", $active_org_id);
$stmt->execute();
$question_count = (int)$stmt->get_result()->fetch_assoc()['count'];
$stmt->close();

$conn->close();

include '_header.php';
?>

<div class="flex flex-wrap justify-between items-center gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold">Organization Admin Dashboard</h1>
        <p class="text-sm text-gray-600">Managing <strong><?php echo htmlspecialchars($active_org['name'], ENT_QUOTES, 'UTF-8'); ?></strong></p>
    </div>
    <div class="bg-indigo-50 border border-indigo-200 px-4 py-2 rounded-lg text-sm">
        <span class="text-gray-600">Team Invite Code:</span>
        <code class="ml-1 font-bold text-indigo-800 select-all"><?php echo htmlspecialchars($active_org['invite_code'], ENT_QUOTES, 'UTF-8'); ?></code>
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <div class="bg-blue-100 p-6 rounded-lg text-center">
        <p class="text-4xl font-bold"><?php echo $user_count; ?></p>
        <p class="text-lg text-blue-800">Org Members</p>
    </div>
    <div class="bg-green-100 p-6 rounded-lg text-center">
        <p class="text-4xl font-bold"><?php echo $domain_count; ?></p>
        <p class="text-lg text-green-800">Whitelisted Domains</p>
    </div>
    <div class="bg-yellow-100 p-6 rounded-lg text-center">
        <p class="text-4xl font-bold"><?php echo $quiz_count; ?></p>
        <p class="text-lg text-yellow-800">Org Quizzes</p>
    </div>
    <div class="bg-purple-100 p-6 rounded-lg text-center">
        <p class="text-4xl font-bold"><?php echo $question_count; ?></p>
        <p class="text-lg text-purple-800">Total Questions</p>
    </div>
</div>

<div class="bg-gray-50 p-6 rounded-lg">
    <h2 class="text-xl font-bold mb-4">Management Links</h2>
    <ul class="list-disc list-inside space-y-2">
        <li><a href="users.php" class="text-blue-600 hover:underline">Member Management</a> - View, edit, promote/demote, and remove organization members.</li>
        <li><a href="domains.php" class="text-blue-600 hover:underline">Domain Whitelist</a> - Auto-enroll email domains into this organization.</li>
        <li><a href="roles.php" class="text-blue-600 hover:underline">Role Management</a> - View shared defaults and manage custom roles for your organization.</li>
        <li><a href="categories.php" class="text-blue-600 hover:underline">Category Management</a> - View shared defaults and manage custom quiz categories.</li>
        <li><a href="quizzes.php" class="text-blue-600 hover:underline">Quiz &amp; Question Management</a> - Create, edit, and manage weekly quizzes and their questions.</li>
    </ul>
</div>

<?php
include '_footer.php';
?>
