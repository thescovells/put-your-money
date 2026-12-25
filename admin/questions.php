<?php
// admin/questions.php - List and manage questions for a specific quiz.

require_once 'auth_check.php';

$quiz_id = (int)($_GET['quiz_id'] ?? 0);
if (empty($quiz_id)) {
    header('Location: quizzes.php');
    exit();
}

// --- Handle Delete Action (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $question_id = (int)($_POST['question_id'] ?? 0);
    if ($question_id > 0) {
        $stmt = $conn->prepare("DELETE FROM thread_questions WHERE id = ? AND quiz_id = ?");
        $stmt->bind_param("ii", $question_id, $quiz_id);
        $stmt->execute();
        $stmt->close();
        // Redirect to refresh the page
        header("Location: questions.php?quiz_id=" . $quiz_id);
        exit();
    }
}

// --- Fetch Data ---
// Get Quiz Title
$stmt = $conn->prepare("SELECT title FROM thread_quizzes WHERE id = ?");
$stmt->bind_param("i", $quiz_id);
$stmt->execute();
$quiz_result = $stmt->get_result();
if ($quiz_result->num_rows === 0) {
    header('Location: quizzes.php');
    exit();
}
$quiz = $quiz_result->fetch_assoc();
$stmt->close();

// Get Questions for this quiz
$questions_sql = "
    SELECT q.id, q.question_text, q.correct_answer, c.name as category_name
    FROM thread_questions q
    LEFT JOIN thread_categories c ON q.category_id = c.id
    WHERE q.quiz_id = ?
    ORDER BY c.name, q.id
";
$stmt = $conn->prepare($questions_sql);
$stmt->bind_param("i", $quiz_id);
$stmt->execute();
$questions_result = $stmt->get_result();
$questions = $questions_result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$conn->close();
include '_header.php';
?>

<div class="flex justify-between items-center mb-6">
    <div>
        <a href="quizzes.php" class="text-sm text-blue-600 hover:underline">&larr; Back to Quizzes</a>
        <h1 class="text-2xl font-bold">Manage Questions for: <?php echo htmlspecialchars($quiz['title']); ?></h1>
    </div>
    <a href="question_edit.php?quiz_id=<?php echo $quiz_id; ?>" class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded">
        + Add New Question
    </a>
</div>

<div class="overflow-x-auto">
    <table class="min-w-full bg-white">
        <thead class="bg-gray-800 text-white">
            <tr>
                <th class="text-left py-3 px-4">Category</th>
                <th class="text-left py-3 px-4">Question Text</th>
                <th class="text-center py-3 px-4">Correct Answer</th>
                <th class="text-center py-3 px-4">Actions</th>
            </tr>
        </thead>
        <tbody class="text-gray-700">
            <?php if (empty($questions)): ?>
                <tr>
                    <td colspan="4" class="text-center py-6">No questions have been added to this quiz yet.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($questions as $question): ?>
                    <tr class="border-b">
                        <td class="py-3 px-4"><?php echo htmlspecialchars($question['category_name'] ?? 'N/A'); ?></td>
                        <td class="py-3 px-4"><?php echo htmlspecialchars(substr($question['question_text'], 0, 100)); ?>...</td>
                        <td class="py-3 px-4 text-center font-bold"><?php echo htmlspecialchars($question['correct_answer']); ?></td>
                        <td class="py-3 px-4 text-center">
                            <a href="question_edit.php?quiz_id=<?php echo $quiz_id; ?>&id=<?php echo $question['id']; ?>" class="text-blue-600 hover:underline text-sm">Edit</a>
                            <form action="questions.php?quiz_id=<?php echo $quiz_id; ?>" method="POST" class="inline-block ml-2" onsubmit="return confirm('Are you sure you want to delete this question?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="question_id" value="<?php echo $question['id']; ?>">
                                <button type="submit" class="text-red-600 hover:underline text-sm">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include '_footer.php'; ?>
