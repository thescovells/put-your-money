<?php
// get_question.php - AJAX endpoint to fetch data for the next question.

require_once 'auth_check.php';
require_once 'config.php';
require_once 'db.php';

header('Content-Type: application/json');

$user_id = $_SESSION['user_id'];
$step = (int)($_GET['step'] ?? 0);

if (empty($step) || $step > 10) {
    echo json_encode(['error' => 'Invalid step provided.']);
    exit();
}

// Ensure session data is available
if (!isset($_SESSION['quiz_questions']) || !isset($_SESSION['quiz_budget_allocations'])) {
    echo json_encode(['error' => 'Quiz session not found. Please start the quiz again.']);
    exit();
}

$question_index = $step - 1;
if (!isset($_SESSION['quiz_questions'][$question_index])) {
    echo json_encode(['error' => 'Question data not found for this step.']);
    exit();
}

$current_question = $_SESSION['quiz_questions'][$question_index];
$current_question['step'] = $step;
$category_id = $current_question['category_id'];
$investment = $_SESSION['quiz_budget_allocations'][$category_id] ?? 0;

// Prepare the data to be sent back
$response_data = [
    'step' => $step,
    'question' => $current_question,
    'investment' => $investment,
    'toolkit_used' => $_SESSION['quiz_toolkit_used'] ?? ['ab_test' => false, 'strong_insight' => false, 'big_idea' => false]
];

echo json_encode($response_data);

$conn->close();
?>
