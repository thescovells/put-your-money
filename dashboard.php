<?php
// dashboard.php - The main user dashboard after login.

require_once 'auth_check.php';

$user_id = (int)$_SESSION['user_id'];

// --- Fetch Game State (Scoped to Active Organization) ---

// 1. Find the current active quiz for the active organization.
$stmt = $conn->prepare("SELECT id, title FROM thread_quizzes WHERE org_id = ? AND status = 'Active' AND NOW() BETWEEN start_date AND end_date LIMIT 1");
$stmt->bind_param("i", $active_org_id);
$stmt->execute();
$active_quiz = $stmt->get_result()->fetch_assoc();
$stmt->close();

$has_played = false;
$user_score = 0;
if ($active_quiz) {
    // 2. Check if the user has already played this quiz.
    $stmt = $conn->prepare("SELECT total_score_budget FROM thread_scores WHERE user_id = ? AND quiz_id = ? AND org_id = ?");
    $stmt->bind_param("iii", $user_id, $active_quiz['id'], $active_org_id);
    $stmt->execute();
    $score_result = $stmt->get_result();
    if ($score_result->num_rows > 0) {
        $has_played = true;
        $user_score = (int)$score_result->fetch_assoc()['total_score_budget'];
    }
    $stmt->close();
}

$conn->close();

// --- Display Page ---
include '_header.php';
?>

<?php
if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    $message_type = $_SESSION['message_type'] ?? 'info';
    $color_class = 'bg-green-100 border-green-500 text-green-700';
    if ($message_type === 'error') $color_class = 'bg-red-100 border-red-500 text-red-700';
    elseif ($message_type === 'info') $color_class = 'bg-blue-100 border-blue-500 text-blue-700';
    echo "<div class=\"border-l-4 p-4 mb-6 {$color_class}\" role=\"alert\"><p>" . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . "</p></div>";
    unset($_SESSION['message'], $_SESSION['message_type']);
}
?>

<div class="text-center p-6">
    <p class="text-xs uppercase tracking-widest font-semibold text-indigo-600 mb-3">
        Organization: <?php echo htmlspecialchars($_SESSION['active_org_name'] ?? 'Workspace', ENT_QUOTES, 'UTF-8'); ?>
    </p>

    <?php if ($active_quiz): ?>
        <?php if ($has_played): ?>
            <h3 class="text-xl font-semibold mb-2">You've already completed <?php echo htmlspecialchars($active_quiz['title']); ?>!</h3>
            <p class="text-gray-700 mb-4">Your final score for the week was <span class="font-bold text-blue-600">$<?php echo number_format($user_score); ?></span>.</p>
            <p class="mb-6">Come back next week for a new challenge. In the meantime, see how you stack up!</p>
            <a href="leaderboard.php" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                View Leaderboards
            </a>
        <?php else: ?>
            <h3 class="text-xl font-semibold mb-2">Welcome to <?php echo htmlspecialchars($active_quiz['title']); ?>!</h3>
            <p class="text-gray-700 mb-4">Your weekly campaign budget is ready.</p>
            <div class="my-6">
                <p class="text-5xl font-bold text-green-600">$100,000</p>
            </div>
            <p class="mb-6">It's time to allocate your budget across this week's categories before you begin.</p>
            <a href="quiz.php" class="bg-green-500 hover:bg-green-700 text-white font-bold py-3 px-6 rounded-lg text-lg">
                Start Now
            </a>
        <?php endif; ?>
    <?php else: ?>
        <h3 class="text-xl font-semibold mb-2">The next quiz is being prepared.</h3>
        <p class="text-gray-700">Please check back soon for your organization's next weekly challenge!</p>
        <?php if (!empty($_SESSION['is_org_admin'])): ?>
            <div class="mt-6">
                <a href="admin/quizzes.php" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded">
                    Create a Quiz in Org Admin
                </a>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php
include '_footer.php';
?>
