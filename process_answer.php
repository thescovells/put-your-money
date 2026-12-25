<?php
// process_answer.php - Processes the user's answer submission.

require_once 'auth_check.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $conn->close();
    header('Location: dashboard.php');
    exit();
}

$is_ajax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || !empty($_POST['is_ajax']);

pym_require_csrf($is_ajax, 'quiz.php');

$user_id = (int)$_SESSION['user_id'];
$question_id = (int)($_POST['question_id'] ?? 0);
$chosen_answer = strtoupper(trim((string)($_POST['chosen_answer'] ?? '')));
$multiplier = (float)($_POST['multiplier'] ?? 1.0);
$step = (int)($_POST['step'] ?? 0);

$allowed_answers = ['A', 'B', 'C', 'D'];
$allowed_multipliers = [0.5, 1.0, 2.0, 3.0];

if ($question_id <= 0 || !in_array($chosen_answer, $allowed_answers, true) || !in_array($multiplier, $allowed_multipliers, true) || $step <= 0) {
    $conn->close();
    if ($is_ajax) {
        header('Content-Type: application/json');
        http_response_code(400);
        echo json_encode(['error' => 'Invalid submission.']);
        exit();
    }
    die("Invalid submission.");
}

// 2. Get quiz data from session and validate org context
if ((int)($_SESSION['quiz_org_id'] ?? 0) !== $active_org_id) {
    $conn->close();
    if ($is_ajax) {
        header('Content-Type: application/json');
        http_response_code(400);
        echo json_encode(['error' => 'Organization changed mid-quiz. Please restart from the dashboard.']);
        exit();
    }
    header('Location: dashboard.php');
    exit();
}

$quiz_questions = $_SESSION['quiz_questions'] ?? [];
$budget_allocations = $_SESSION['quiz_budget_allocations'] ?? [];
$total_questions = count($quiz_questions);

$current_question = null;
foreach ($quiz_questions as $q) {
    if ((int)$q['id'] === $question_id) {
        $current_question = $q;
        break;
    }
}

if (!$current_question) {
    $conn->close();
    if ($is_ajax) {
        header('Content-Type: application/json');
        http_response_code(400);
        echo json_encode(['error' => 'Could not find the question data. Your session may have expired.']);
        exit();
    }
    die("Could not find the question data. Your session may have expired.");
}

$quiz_id = (int)$current_question['quiz_id'];
$category_id = (int)$current_question['category_id'];

// Verify quiz belongs to active organization
$stmt = $conn->prepare("SELECT id FROM thread_quizzes WHERE id = ? AND org_id = ?");
$stmt->bind_param("ii", $quiz_id, $active_org_id);
$stmt->execute();
if ($stmt->get_result()->num_rows === 0) {
    $stmt->close();
    $conn->close();
    if ($is_ajax) {
        header('Content-Type: application/json');
        http_response_code(403);
        echo json_encode(['error' => 'Quiz does not belong to your active organization.']);
        exit();
    }
    header('Location: dashboard.php');
    exit();
}
$stmt->close();

// 3. Fetch correct answer from DB
$stmt = $conn->prepare("SELECT correct_answer FROM thread_questions WHERE id = ? AND quiz_id = ?");
$stmt->bind_param("ii", $question_id, $quiz_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    $stmt->close();
    $conn->close();
    if ($is_ajax) {
        header('Content-Type: application/json');
        http_response_code(404);
        echo json_encode(['error' => 'Invalid question ID.']);
        exit();
    }
    die("Invalid question ID.");
}
$correct_answer = $result->fetch_assoc()['correct_answer'];
$stmt->close();

// 4. Determine if the answer is correct and calculate score
$is_correct = ($chosen_answer === $correct_answer) ? 1 : 0;
$budget_invested = (int)($budget_allocations[$category_id] ?? 0);
$budget_won_lost = (int)round($is_correct ? ($budget_invested * $multiplier) : -($budget_invested * $multiplier));

// 5. Save the answer to the database
$stmt = $conn->prepare("INSERT INTO thread_user_answers (user_id, question_id, quiz_id, chosen_answer, is_correct, budget_invested, multiplier_used, budget_won_lost) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param("iiisiidi", $user_id, $question_id, $quiz_id, $chosen_answer, $is_correct, $budget_invested, $multiplier, $budget_won_lost);
$stmt->execute();
$stmt->close();

// 6. Update session with multiplier usage
if ($multiplier == 0.5) $_SESSION['quiz_toolkit_used']['ab_test'] = true;
if ($multiplier == 2.0) $_SESSION['quiz_toolkit_used']['strong_insight'] = true;
if ($multiplier == 3.0) $_SESSION['quiz_toolkit_used']['big_idea'] = true;

// 7. Get running total
$stmt = $conn->prepare("SELECT COALESCE(SUM(budget_won_lost), 0) as running_total FROM thread_user_answers WHERE user_id = ? AND quiz_id = ?");
$stmt->bind_param("ii", $user_id, $quiz_id);
$stmt->execute();
$running_total = (int)$stmt->get_result()->fetch_assoc()['running_total'];
$stmt->close();

$is_finished = ($step >= $total_questions || $step >= 10);

if ($is_finished) {
    $stmt = $conn->prepare("INSERT INTO thread_scores (user_id, quiz_id, org_id, total_score_budget) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE total_score_budget = VALUES(total_score_budget)");
    $stmt->bind_param("iiii", $user_id, $quiz_id, $active_org_id, $running_total);
    $stmt->execute();
    $stmt->close();

    unset(
        $_SESSION['quiz_questions'],
        $_SESSION['quiz_budget_allocations'],
        $_SESSION['quiz_toolkit_used'],
        $_SESSION['answer_result'],
        $_SESSION['quiz_org_id']
    );
}

if ($is_ajax) {
    header('Content-Type: application/json');
    $next_url = $is_finished ? ("summary.php?quiz_id=" . $quiz_id) : ("quiz.php?step=" . ($step + 1));

    echo json_encode([
        'is_correct' => (bool)$is_correct,
        'chosen_answer' => $chosen_answer,
        'correct_answer' => $correct_answer,
        'budget_won_lost' => $budget_won_lost,
        'running_total' => $running_total,
        'next_url' => $next_url,
        'is_finished' => $is_finished
    ]);
    $conn->close();
    exit();
} else {
    $conn->close();
    if ($is_finished) {
        header("Location: summary.php?quiz_id=" . $quiz_id);
    } else {
        header("Location: quiz.php?step=" . ($step + 1));
    }
    exit();
}
?>
