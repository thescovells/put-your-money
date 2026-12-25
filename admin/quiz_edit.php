<?php
// admin/quiz_edit.php - Add or edit a quiz.

require_once 'auth_check.php';

$quiz_id = (int)($_GET['id'] ?? 0);
$edit_quiz = null;
$page_title = $quiz_id ? 'Edit Quiz' : 'Add New Quiz';

// --- Handle Form Submission (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $posted_quiz_id = (int)($_POST['quiz_id'] ?? 0);
    $title = trim($_POST['title']);
    $start_date = trim($_POST['start_date']);
    $end_date = trim($_POST['end_date']);
    $status = trim($_POST['status']);

    if ($posted_quiz_id) { // Update
        $stmt = $conn->prepare("UPDATE thread_quizzes SET title = ?, start_date = ?, end_date = ?, status = ? WHERE id = ?");
        $stmt->bind_param("ssssi", $title, $start_date, $end_date, $status, $posted_quiz_id);
    } else { // Insert
        $stmt = $conn->prepare("INSERT INTO thread_quizzes (title, start_date, end_date, status) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $title, $start_date, $end_date, $status);
    }

    if ($stmt->execute()) {
        $_SESSION['message'] = "Quiz saved successfully.";
        $_SESSION['message_type'] = 'success';
        header('Location: quizzes.php');
        exit();
    } else {
        $message = "Error saving quiz: " . $conn->error;
        $message_type = 'error';
    }
    $stmt->close();
}

// --- Fetch Data for Form (GET) ---
if ($quiz_id) {
    $stmt = $conn->prepare("SELECT id, title, start_date, end_date, status FROM thread_quizzes WHERE id = ?");
    $stmt->bind_param("i", $quiz_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $edit_quiz = $result->fetch_assoc();
        // Format dates for datetime-local input
        $edit_quiz['start_date'] = date('Y-m-d\TH:i', strtotime($edit_quiz['start_date']));
        $edit_quiz['end_date'] = date('Y-m-d\TH:i', strtotime($edit_quiz['end_date']));
    }
    $stmt->close();
}

$conn->close();
include '_header.php';
?>

<h1 class="text-2xl font-bold mb-6"><?php echo $page_title; ?></h1>

<?php if (!empty($message)): ?>
    <div class="p-4 mb-4 text-sm text-red-700 bg-red-100 rounded-lg" role="alert">
        <?php echo $message; ?>
    </div>
<?php endif; ?>

<form action="quiz_edit.php<?php echo $quiz_id ? '?id='.$quiz_id : ''; ?>" method="POST" class="bg-gray-50 p-6 rounded-lg">
    <input type="hidden" name="quiz_id" value="<?php echo $quiz_id; ?>">
    
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="md:col-span-2">
            <label for="title" class="block text-sm font-medium text-gray-700">Quiz Title</label>
            <input type="text" name="title" id="title" value="<?php echo htmlspecialchars($edit_quiz['title'] ?? ''); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
        </div>
        <div>
            <label for="start_date" class="block text-sm font-medium text-gray-700">Start Date</label>
            <input type="datetime-local" name="start_date" id="start_date" value="<?php echo $edit_quiz['start_date'] ?? ''; ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
        </div>
        <div>
            <label for="end_date" class="block text-sm font-medium text-gray-700">End Date</label>
            <input type="datetime-local" name="end_date" id="end_date" value="<?php echo $edit_quiz['end_date'] ?? ''; ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
        </div>
        <div>
            <label for="status" class="block text-sm font-medium text-gray-700">Status</label>
            <select name="status" id="status" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
                <option value="Draft" <?php echo ($edit_quiz['status'] ?? '') === 'Draft' ? 'selected' : ''; ?>>Draft</option>
                <option value="Active" <?php echo ($edit_quiz['status'] ?? '') === 'Active' ? 'selected' : ''; ?>>Active</option>
                <option value="Closed" <?php echo ($edit_quiz['status'] ?? '') === 'Closed' ? 'selected' : ''; ?>>Closed</option>
            </select>
        </div>
    </div>

    <div class="mt-6 border-t pt-6 flex justify-end space-x-4">
        <a href="quizzes.php" class="bg-gray-200 hover:bg-gray-300 text-black font-bold py-2 px-4 rounded">Cancel</a>
        <button type="submit" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
            Save Quiz
        </button>
    </div>
</form>

<?php include '_footer.php'; ?>
