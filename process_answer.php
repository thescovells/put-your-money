<?php
// process_answer.php - Processes the user's answer submission.

require_once 'auth_check.php';
require_once 'config.php';
require_once 'db.php';

// 1. Basic validation and data retrieval
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$question_id = (int)($_POST['question_id'] ?? 0);
$chosen_answer = $_POST['chosen_answer'] ?? null;
$multiplier = (float)($_POST['multiplier'] ?? 1.0); // Default to 1.0 if not provided
$step = (int)($_POST['step'] ?? 0);

if (empty($question_id) || empty($chosen_answer) || empty($step)) {
    die("Invalid submission.");
}

// 2. Get quiz data from session
$quiz_questions = $_SESSION['quiz_questions'] ?? [];
$budget_allocations = $_SESSION['quiz_budget_allocations'] ?? [];
$toolkit_used = $_SESSION['quiz_toolkit_used'] ?? [];

// Find the current question from the session data to get quiz_id and category_id
$current_question = null;
foreach ($quiz_questions as $q) {
    if ($q['id'] == $question_id) {
        $current_question = $q;
        break;
    }
}

if (!$current_question) {
    die("Could not find the question data. Your session may have expired.");
}

$quiz_id = $current_question['quiz_id'];
$category_id = $current_question['category_id'];

// 3. Fetch correct answer from DB
$stmt = $conn->prepare("SELECT correct_answer FROM thread_questions WHERE id = ?");
$stmt->bind_param("i", $question_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    die("Invalid question ID.");
}
$correct_answer = $result->fetch_assoc()['correct_answer'];
$stmt->close();

// 4. Determine if the answer is correct and calculate score
$is_correct = ($chosen_answer === $correct_answer);
$budget_invested = $budget_allocations[$category_id] ?? 0;
$budget_won_lost = $is_correct ? ($budget_invested * $multiplier) : -($budget_invested * $multiplier);

// 5. Save the answer to the database
$stmt = $conn->prepare("INSERT INTO thread_user_answers (user_id, question_id, quiz_id, chosen_answer, is_correct, budget_invested, multiplier_used, budget_won_lost) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param("iiissidi", $user_id, $question_id, $quiz_id, $chosen_answer, $is_correct, $budget_invested, $multiplier, $budget_won_lost);
$stmt->execute();
$stmt->close();

// 6. Update session with multiplier usage
if ($multiplier == 0.5) $_SESSION['quiz_toolkit_used']['ab_test'] = true;
if ($multiplier == 2.0) $_SESSION['quiz_toolkit_used']['strong_insight'] = true;
if ($multiplier == 3.0) $_SESSION['quiz_toolkit_used']['big_idea'] = true;

// 7. Get running total
$stmt = $conn->prepare("SELECT SUM(budget_won_lost) as running_total FROM thread_user_answers WHERE user_id = ? AND quiz_id = ?");
$stmt->bind_param("ii", $user_id, $quiz_id);
$stmt->execute();
$running_total = $stmt->get_result()->fetch_assoc()['running_total'];
$stmt->close();

// --- Handle response ---

// Check if it's an AJAX request
$is_ajax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') || !empty($_POST['is_ajax']);

if ($is_ajax) {
    // 8. Prepare JSON response
    header('Content-Type: application/json');
    
    $next_url = ($step >= 10) ? "summary.php?quiz_id=" . $quiz_id : "quiz.php?step=" . ($step + 1);

    $response_data = [
        'is_correct' => $is_correct,
        'chosen_answer' => $chosen_answer,
        'correct_answer' => $correct_answer,
        'budget_won_lost' => $budget_won_lost,
        'running_total' => $running_total,
        'next_url' => $next_url,
        'is_finished' => ($step >= 10)
    ];

    // If quiz is finished, save final score and clean up session
    if ($step >= 10) {
        $stmt = $conn->prepare("INSERT INTO thread_scores (user_id, quiz_id, total_score_budget) VALUES (?, ?, ?)");
        $stmt->bind_param("iii", $user_id, $quiz_id, $running_total);
        $stmt->execute();
        $stmt->close();

        unset($_SESSION['quiz_questions']);
        unset($_SESSION['quiz_budget_allocations']);
        unset($_SESSION['quiz_toolkit_used']);
        unset($_SESSION['answer_result']);
    }

    echo json_encode($response_data);
    $conn->close();
    exit();

} else {
    // --- Fallback for non-AJAX requests ---

    // 8. Store result in session for feedback
    $_SESSION['answer_result'] = [
        'is_correct' => $is_correct,
        'chosen_answer' => $chosen_answer,
        'correct_answer' => $correct_answer,
        'budget_won_lost' => $budget_won_lost,
        'running_total' => $running_total
    ];

    // 9. Handle quiz completion or next step
    if ($step >= 10) {
        // Quiz is over. Save final score.
        $stmt = $conn->prepare("INSERT INTO thread_scores (user_id, quiz_id, total_score_budget) VALUES (?, ?, ?)");
        $stmt->bind_param("iii", $user_id, $quiz_id, $running_total);
        $stmt->execute();
        $stmt->close();

        // Clean up session data
        unset($_SESSION['quiz_questions']);
        unset($_SESSION['quiz_budget_allocations']);
        unset($_SESSION['quiz_toolkit_used']);
        unset($_SESSION['answer_result']);

        // Redirect to summary page
        header("Location: summary.php?quiz_id=" . $quiz_id);
        exit();
    } else {
        // Go back to the same question step to show the result
        header("Location: quiz.php?step=" . $step . "&result=show");
        exit();
    }
}

$conn->close();
?>
