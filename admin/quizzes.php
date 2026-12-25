<?php
// admin/quizzes.php - Lists org-scoped quizzes and links to question management.

require_once 'auth_check.php';

$quizzes_sql = "
    SELECT
        q.id,
        q.title,
        q.start_date,
        q.end_date,
        q.status,
        (SELECT COUNT(*) FROM thread_questions WHERE quiz_id = q.id) as question_count
    FROM thread_quizzes q
    WHERE q.org_id = ?
    ORDER BY q.start_date DESC
";
$stmt = $conn->prepare($quizzes_sql);
$stmt->bind_param("i", $active_org_id);
$stmt->execute();
$quizzes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$conn->close();
include '_header.php';
?>

<div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold">Quiz Management</h1>
    <a href="quiz_edit.php" class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded">
        + Add New Quiz
    </a>
</div>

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
                <th class="text-left py-3 px-4">Title</th>
                <th class="text-left py-3 px-4">Start Date</th>
                <th class="text-left py-3 px-4">End Date</th>
                <th class="text-center py-3 px-4">Status</th>
                <th class="text-center py-3 px-4">Questions</th>
                <th class="text-center py-3 px-4">Actions</th>
            </tr>
        </thead>
        <tbody class="text-gray-700">
            <?php if (empty($quizzes)): ?>
                <tr><td colspan="6" class="py-6 text-center text-gray-500">No quizzes yet for this organization. Create your first quiz above!</td></tr>
            <?php else: ?>
                <?php foreach ($quizzes as $quiz): ?>
                    <tr class="border-b">
                        <td class="py-3 px-4 font-semibold"><?php echo htmlspecialchars($quiz['title']); ?></td>
                        <td class="py-3 px-4"><?php echo date('d M Y, H:i', strtotime($quiz['start_date'])); ?></td>
                        <td class="py-3 px-4"><?php echo date('d M Y, H:i', strtotime($quiz['end_date'])); ?></td>
                        <td class="py-3 px-4 text-center">
                            <span class="px-2 py-1 font-semibold leading-tight text-xs rounded-full
                                <?php
                                    switch ($quiz['status']) {
                                        case 'Active': echo 'bg-green-100 text-green-800'; break;
                                        case 'Draft': echo 'bg-yellow-100 text-yellow-800'; break;
                                        case 'Closed': echo 'bg-red-100 text-red-800'; break;
                                    }
                                ?>">
                                <?php echo htmlspecialchars($quiz['status']); ?>
                            </span>
                        </td>
                        <td class="py-3 px-4 text-center"><?php echo (int)$quiz['question_count']; ?> / 10</td>
                        <td class="py-3 px-4 text-center">
                            <a href="questions.php?quiz_id=<?php echo (int)$quiz['id']; ?>" class="bg-blue-500 hover:bg-blue-700 text-white font-bold text-xs py-1 px-3 rounded">
                                Manage Questions
                            </a>
                            <a href="quiz_edit.php?id=<?php echo (int)$quiz['id']; ?>" class="text-blue-600 hover:underline ml-2 text-sm">Edit</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include '_footer.php'; ?>
