<?php
// get_question.php - AJAX endpoint to fetch data for the next question.

require_once 'auth_check.php';

header('Content-Type: application/json');

$step = (int)($_GET['step'] ?? 0);

if ($step < 1 || $step > 10) {
    echo json_encode(['error' => 'Invalid step provided.']);
    $conn->close();
    exit();
}

// Ensure session data is available and matches active organization
if (
    !isset($_SESSION['quiz_questions']) ||
    !isset($_SESSION['quiz_budget_allocations']) ||
    (int)($_SESSION['quiz_org_id'] ?? 0) !== $active_org_id
) {
    echo json_encode(['error' => 'Quiz session not found for this organization. Please start the quiz again.']);
    $conn->close();
    exit();
}

$question_index = $step - 1;
if (!isset($_SESSION['quiz_questions'][$question_index])) {
    echo json_encode(['error' => 'Question data not found for this step.']);
    $conn->close();
    exit();
}

$current_question = $_SESSION['quiz_questions'][$question_index];
$current_question['step'] = $step;
$category_id = $current_question['category_id'];
$investment = $_SESSION['quiz_budget_allocations'][$category_id] ?? 0;

$response_data = [
    'step' => $step,
    'question' => $current_question,
    'investment' => $investment,
    'toolkit_used' => $_SESSION['quiz_toolkit_used'] ?? ['ab_test' => false, 'strong_insight' => false, 'big_idea' => false]
];

echo json_encode($response_data);

$conn->close();
?>
