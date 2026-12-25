<?php
// admin/question_edit.php - Add or edit a question for a quiz.

require_once 'auth_check.php';

$quiz_id = (int)($_GET['quiz_id'] ?? 0);
$question_id = (int)($_GET['id'] ?? 0);

if (empty($quiz_id)) {
    header('Location: quizzes.php');
    exit();
}

$edit_question = null;
$page_title = $question_id ? 'Edit Question' : 'Add New Question';

// --- Handle Form Submission (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $posted_quiz_id = (int)($_POST['quiz_id'] ?? 0);
    $posted_question_id = (int)($_POST['question_id'] ?? 0);

    // Basic validation
    if ($posted_quiz_id === $quiz_id) {
        $category_id = (int)$_POST['category_id'];
        $question_text = trim($_POST['question_text']);
        $option_a = trim($_POST['option_a']);
        $option_b = trim($_POST['option_b']);
        $option_c = trim($_POST['option_c']);
        $option_d = trim($_POST['option_d']);
        $correct_answer = trim($_POST['correct_answer']);
        $pca_text = trim($_POST['pca_text']);
        $pca_link = trim($_POST['pca_link']);

        if ($posted_question_id) { // Update
            $stmt = $conn->prepare("UPDATE thread_questions SET category_id=?, question_text=?, option_a=?, option_b=?, option_c=?, option_d=?, correct_answer=?, pca_text=?, pca_link=? WHERE id=? AND quiz_id=?");
            $stmt->bind_param("issssssssii", $category_id, $question_text, $option_a, $option_b, $option_c, $option_d, $correct_answer, $pca_text, $pca_link, $posted_question_id, $posted_quiz_id);
        } else { // Insert
            $stmt = $conn->prepare("INSERT INTO thread_questions (quiz_id, category_id, question_text, option_a, option_b, option_c, option_d, correct_answer, pca_text, pca_link) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("iissssssss", $posted_quiz_id, $category_id, $question_text, $option_a, $option_b, $option_c, $option_d, $correct_answer, $pca_text, $pca_link);
        }

        if ($stmt->execute()) {
            $_SESSION['message'] = "Question saved successfully.";
            $_SESSION['message_type'] = 'success';
            header('Location: questions.php?quiz_id=' . $quiz_id);
            exit();
        } else {
            $message = "Error saving question: " . $conn->error;
            $message_type = 'error';
        }
        $stmt->close();
    }
}

// --- Fetch Data for Form (GET) ---
// Get Quiz Title
$stmt = $conn->prepare("SELECT title FROM thread_quizzes WHERE id = ?");
$stmt->bind_param("i", $quiz_id);
$stmt->execute();
$quiz = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Get Categories for dropdown
$categories_result = $conn->query("SELECT id, name FROM thread_categories ORDER BY name ASC");
$categories = $categories_result->fetch_all(MYSQLI_ASSOC);

// If editing, get question data
if ($question_id) {
    $stmt = $conn->prepare("SELECT * FROM thread_questions WHERE id = ? AND quiz_id = ?");
    $stmt->bind_param("ii", $question_id, $quiz_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $edit_question = $result->fetch_assoc();
    }
    $stmt->close();
}

$conn->close();
include '_header.php';
?>

<a href="questions.php?quiz_id=<?php echo $quiz_id; ?>" class="text-sm text-blue-600 hover:underline mb-6 block">&larr; Back to Questions for <?php echo htmlspecialchars($quiz['title']); ?></a>
<h1 class="text-2xl font-bold mb-6"><?php echo $page_title; ?></h1>

<?php if (!empty($message)): ?>
    <div class="p-4 mb-4 text-sm text-red-700 bg-red-100 rounded-lg" role="alert"><?php echo $message; ?></div>
<?php endif; ?>

<form action="question_edit.php?quiz_id=<?php echo $quiz_id; ?><?php echo $question_id ? '&id='.$question_id : ''; ?>" method="POST" class="bg-gray-50 p-6 rounded-lg">
    <input type="hidden" name="quiz_id" value="<?php echo $quiz_id; ?>">
    <input type="hidden" name="question_id" value="<?php echo $question_id; ?>">
    
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="md:col-span-2">
            <label for="question_text" class="block text-sm font-medium text-gray-700">Question Text</label>
            <textarea name="question_text" id="question_text" rows="4" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required><?php echo htmlspecialchars($edit_question['question_text'] ?? ''); ?></textarea>
        </div>

        <div>
            <label for="category_id" class="block text-sm font-medium text-gray-700">Category</label>
            <select name="category_id" id="category_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
                <option value="">-- Select Category --</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?php echo $category['id']; ?>" <?php echo ($edit_question['category_id'] ?? '') == $category['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($category['name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="correct_answer" class="block text-sm font-medium text-gray-700">Correct Answer</label>
            <select name="correct_answer" id="correct_answer" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
                <option value="A" <?php echo ($edit_question['correct_answer'] ?? '') == 'A' ? 'selected' : ''; ?>>Option A</option>
                <option value="B" <?php echo ($edit_question['correct_answer'] ?? '') == 'B' ? 'selected' : ''; ?>>Option B</option>
                <option value="C" <?php echo ($edit_question['correct_answer'] ?? '') == 'C' ? 'selected' : ''; ?>>Option C</option>
                <option value="D" <?php echo ($edit_question['correct_answer'] ?? '') == 'D' ? 'selected' : ''; ?>>Option D</option>
            </select>
        </div>

        <div>
            <label for="option_a" class="block text-sm font-medium text-gray-700">Option A</label>
            <input type="text" name="option_a" id="option_a" value="<?php echo htmlspecialchars($edit_question['option_a'] ?? ''); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
        </div>
        <div>
            <label for="option_b" class="block text-sm font-medium text-gray-700">Option B</label>
            <input type="text" name="option_b" id="option_b" value="<?php echo htmlspecialchars($edit_question['option_b'] ?? ''); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
        </div>
        <div>
            <label for="option_c" class="block text-sm font-medium text-gray-700">Option C</label>
            <input type="text" name="option_c" id="option_c" value="<?php echo htmlspecialchars($edit_question['option_c'] ?? ''); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
        </div>
        <div>
            <label for="option_d" class="block text-sm font-medium text-gray-700">Option D</label>
            <input type="text" name="option_d" id="option_d" value="<?php echo htmlspecialchars($edit_question['option_d'] ?? ''); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
        </div>

        <div class="md:col-span-2">
            <label for="pca_text" class="block text-sm font-medium text-gray-700">PCA Text (Post-Campaign Analysis)</label>
            <textarea name="pca_text" id="pca_text" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"><?php echo htmlspecialchars($edit_question['pca_text'] ?? ''); ?></textarea>
        </div>
        <div class="md:col-span-2">
            <label for="pca_link" class="block text-sm font-medium text-gray-700">PCA Link (Optional)</label>
            <input type="url" name="pca_link" id="pca_link" value="<?php echo htmlspecialchars($edit_question['pca_link'] ?? ''); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
        </div>
    </div>

    <div class="mt-6 border-t pt-6 flex justify-end space-x-4">
        <a href="questions.php?quiz_id=<?php echo $quiz_id; ?>" class="bg-gray-200 hover:bg-gray-300 text-black font-bold py-2 px-4 rounded">Cancel</a>
        <button type="submit" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">Save Question</button>
    </div>
</form>

<?php include '_footer.php'; ?>
