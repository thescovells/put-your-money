<?php
// admin/quizzes.php - Lists all quizzes and links to question management.

require_once 'auth_check.php';

// --- Fetch All Quizzes ---
$quizzes_sql = "
    SELECT 
        q.id, 
        q.title, 
        q.start_date, 
        q.end_date, 
        q.status,
        (SELECT COUNT(*) FROM thread_questions WHERE quiz_id = q.id) as question_count
    FROM thread_quizzes q
    ORDER BY q.start_date DESC
";
$quizzes_result = $conn->query($quizzes_sql);
$quizzes = $quizzes_result->fetch_all(MYSQLI_ASSOC);

$conn->close();
include '_header.php';
?>

<div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold">Quiz Management</h1>
    <a href="quiz_edit.php" class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded">
        + Add New Quiz
    </a>
</div>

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
                    <td class="py-3 px-4 text-center"><?php echo $quiz['question_count']; ?> / 10</td>
                    <td class="py-3 px-4 text-center">
                        <a href="questions.php?quiz_id=<?php echo $quiz['id']; ?>" class="bg-blue-500 hover:bg-blue-700 text-white font-bold text-xs py-1 px-3 rounded">
                            Manage Questions
                        </a>
                        <a href="quiz_edit.php?id=<?php echo $quiz['id']; ?>" class="text-blue-600 hover:underline ml-2 text-sm">Edit</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include '_footer.php'; ?>
