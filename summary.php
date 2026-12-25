<?php
// summary.php - Displays the quiz results and post-campaign analysis.

require_once 'auth_check.php';
require_once 'config.php';
require_once 'db.php';

$user_id = $_SESSION['user_id'];
$quiz_id = (int)($_GET['quiz_id'] ?? 0);

if (empty($quiz_id)) {
    header('Location: dashboard.php');
    exit();
}

// --- Fetch Data ---

// 1. Get user's score and quiz title.
$stmt = $conn->prepare("SELECT s.total_score_budget, q.title FROM thread_scores s JOIN thread_quizzes q ON s.quiz_id = q.id WHERE s.user_id = ? AND s.quiz_id = ?");
$stmt->bind_param("ii", $user_id, $quiz_id);
$stmt->execute();
$summary_result = $stmt->get_result();

if ($summary_result->num_rows === 0) {
    $_SESSION['message'] = "Could not find your score for this quiz.";
    $_SESSION['message_type'] = 'error';
    header('Location: dashboard.php');
    exit();
}
$summary_data = $summary_result->fetch_assoc();
$stmt->close();

// 2. Get all questions and user's answers for the PCA.
$pca_sql = "
    SELECT 
        q.question_text, q.option_a, q.option_b, q.option_c, q.option_d, q.correct_answer, q.pca_text, q.pca_link,
        ua.chosen_answer, ua.is_correct, ua.budget_won_lost
    FROM thread_questions q
    JOIN thread_user_answers ua ON q.id = ua.question_id
    JOIN thread_categories c ON q.category_id = c.id
    WHERE ua.user_id = ? AND ua.quiz_id = ?
    ORDER BY c.id, q.id
";
$stmt = $conn->prepare($pca_sql);
$stmt->bind_param("ii", $user_id, $quiz_id);
$stmt->execute();
$pca_result = $stmt->get_result();
$pca_data = $pca_result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// 3. Get Percentile Rank
$percentile_sql = "
    SELECT
        (SELECT COUNT(*) FROM thread_scores s2 WHERE s2.quiz_id = s.quiz_id AND s2.total_score_budget < s.total_score_budget) AS lower_scores,
        (SELECT COUNT(*) FROM thread_scores s3 WHERE s3.quiz_id = s.quiz_id) AS total_players
    FROM thread_scores s
    WHERE s.user_id = ? AND s.quiz_id = ?
";
$stmt = $conn->prepare($percentile_sql);
$stmt->bind_param("ii", $user_id, $quiz_id);
$stmt->execute();
$percentile_data = $stmt->get_result()->fetch_assoc();
$percentile = 0;
if ($percentile_data && $percentile_data['total_players'] > 0) {
    $percentile = round(($percentile_data['lower_scores'] / $percentile_data['total_players']) * 100);
}
$stmt->close();

// 4. Get Score Distribution for Chart
$distribution_sql = "
    SELECT 
        FLOOR(total_score_budget / 10000) * 10000 as score_bucket,
        COUNT(*) as player_count
    FROM thread_scores
    WHERE quiz_id = ?
    GROUP BY score_bucket
    ORDER BY score_bucket ASC
";
$stmt = $conn->prepare($distribution_sql);
$stmt->bind_param("i", $quiz_id);
$stmt->execute();
$distribution_result = $stmt->get_result();
$distribution_data = $distribution_result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// 5. Check for and award any new achievements
require_once 'achievement_engine.php';
$newly_awarded_achievements = checkAndAwardAchievements($user_id, $quiz_id, $conn);


$conn->close();

// Process data for chart
$chart_data = [];
$max_players_in_bucket = 0;
foreach ($distribution_data as $row) {
    $chart_data[$row['score_bucket']] = $row['player_count'];
    if ($row['player_count'] > $max_players_in_bucket) {
        $max_players_in_bucket = $row['player_count'];
    }
}
$user_score_bucket = floor($summary_data['total_score_budget'] / 10000) * 10000;

// --- Display Page ---
include '_header.php';
?>
<main class="bg-white p-6 rounded-lg shadow-md max-w-4xl mx-auto">
    <div class="text-center border-b pb-6 mb-6">
        <h2 class="text-3xl font-bold text-blue-600">Quiz Complete!</h2>
        <p class="text-lg mt-2">Here's your debrief for <span class="font-semibold"><?php echo htmlspecialchars($summary_data['title']); ?></span>.</p>
        <div class="mt-4">
            <p class="text-xl">Your Final Score:</p>
            <p class="text-6xl font-bold <?php echo ($summary_data['total_score_budget'] >= 0) ? 'text-green-600' : 'text-red-600'; ?>" id="final-score" data-score="<?php echo $summary_data['total_score_budget']; ?>">
                $0
            </p>
        </div>
    </div>

    <?php if (!empty($newly_awarded_achievements)): ?>
    <!-- Newly Unlocked Achievements Section -->
    <div id="new-achievements" class="bg-yellow-100 border-l-4 border-yellow-500 text-yellow-700 p-4 rounded-lg mb-8">
        <h3 class="text-xl font-bold mb-4 text-center">🏆 Achievement Unlocked! 🏆</h3>
        <div class="space-y-3">
            <?php foreach ($newly_awarded_achievements as $achievement): ?>
                <div class="flex items-center">
                    <img src="<?php echo htmlspecialchars($achievement['icon_image_url']); ?>" alt="<?php echo htmlspecialchars($achievement['name']); ?>" class="w-16 h-16 mr-4">
                    <div>
                        <h4 class="font-bold"><?php echo htmlspecialchars($achievement['name']); ?></h4>
                        <p class="text-sm"><?php echo htmlspecialchars($achievement['description']); ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>


    <!-- Score Detail & Comparison Block -->
    <div class="bg-gray-50 p-6 rounded-lg mb-8">
        <h3 class="text-xl font-bold mb-4 text-center">Your Performance Snapshot</h3>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-center">
            <div class="md:col-span-1 p-4 bg-white rounded-lg shadow">
                <p class="text-4xl font-bold text-blue-600"><?php echo 100 - $percentile; ?>%</p>
                <p class="text-sm text-gray-600">Percentile Rank</p>
            </div>
            <div class="md:col-span-2 p-4 bg-white rounded-lg shadow">
                <h4 class="font-bold mb-2">Score Distribution</h4>
                <div>
                    <canvas id="scoreDistributionChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Post-Campaign Analysis (PCA) Section -->
    <div>
        <h3 class="text-2xl font-bold text-center mb-6">Post-Campaign Analysis</h3>
        <div class="space-y-4">
            <?php foreach ($pca_data as $index => $item): ?>
                <div class="border rounded-lg p-4" x-data="{ open: false }">
                    <div class="flex justify-between items-center">
                        <div>
                            <h4 class="font-semibold text-lg">Question <?php echo $index + 1; ?>: 
                                <?php if ($item['is_correct']): ?>
                                    <span class="text-green-600">Correct</span>
                                    <span class="text-green-600 font-semibold">(+$<?php echo number_format($item['budget_won_lost']); ?>)</span>
                                <?php else: ?>
                                    <span class="text-red-600">Incorrect</span>
                                    <span class="text-red-600 font-semibold">($<?php echo number_format(abs($item['budget_won_lost'])); ?>)</span>
                                <?php endif; ?>
                            </h4>
                            <p class="text-sm text-gray-700 mt-1"><?php echo htmlspecialchars($item['question_text']); ?></p>
                        </div>
                        <button @click="open = !open" class="text-blue-500 hover:underline text-sm p-2">
                            <span x-text="open ? '&#9660;' : '&#9658;'"></span>
                        </button>
                    </div>
                    <div x-show="open" class="mt-4 border-t pt-4">
                        <p class="mb-2"><strong>Question:</strong> <?php echo htmlspecialchars($item['question_text']); ?></p>
                        <p class="mb-2"><strong>Your Answer (<?php echo htmlspecialchars($item['chosen_answer']); ?>):</strong> <?php echo htmlspecialchars($item['option_' . strtolower($item['chosen_answer'])]); ?></p>
                        <p class="mb-4"><strong>Correct Answer (<?php echo htmlspecialchars($item['correct_answer']); ?>):</strong> <?php echo htmlspecialchars($item['option_' . strtolower($item['correct_answer'])]); ?></p>
                        <div class="bg-blue-50 p-3 rounded-lg">
                            <h5 class="font-bold mb-2">Go Deeper:</h5>
                            <p class="mb-2"><?php echo nl2br(htmlspecialchars($item['pca_text'])); ?></p>
                            <?php if (!empty($item['pca_link'])): ?>
                                <a href="<?php echo htmlspecialchars($item['pca_link']); ?>" target="_blank" rel="noopener noreferrer" class="text-blue-600 hover:underline font-semibold">Read More &rarr;</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</main>

<!-- Include Alpine.js for the expand/collapse functionality -->
<script src="https://cdn.jsdelivr.net/gh/alpinejs/alpine@v2.x.x/dist/alpine.min.js" defer></script>
<!-- Include Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
document.addEventListener('DOMContentLoaded', () => {
    // Animate the final score
    const scoreElement = document.getElementById('final-score');
    const finalScore = parseInt(scoreElement.getAttribute('data-score'));
    const duration = 1500; // Animation duration in ms
    let startTime = null;

    function animateScore(timestamp) {
        if (!startTime) startTime = timestamp;
        const progress = Math.min((timestamp - startTime) / duration, 1);
        const currentScore = Math.floor(progress * finalScore);
        
        const sign = currentScore < 0 ? '-' : '';
        const absScore = Math.abs(currentScore);
        scoreElement.textContent = sign + '$' + absScore.toLocaleString();

        if (progress < 1) {
            requestAnimationFrame(animateScore);
        } else {
            const finalSign = finalScore < 0 ? '-' : '';
            scoreElement.textContent = finalSign + '$' + Math.abs(finalScore).toLocaleString();
        }
    }
    requestAnimationFrame(animateScore);

    // --- Initialize Score Distribution Chart ---
    const chartCtx = document.getElementById('scoreDistributionChart').getContext('2d');
    const chartData = <?php echo json_encode($chart_data); ?>;
    const userBucket = <?php echo $user_score_bucket; ?>;

    const labels = Object.keys(chartData).map(bucket => (parseInt(bucket) / 1000) + 'k');
    const data = Object.values(chartData);
    
    const backgroundColors = Object.keys(chartData).map(bucket => {
        return parseInt(bucket) === userBucket ? 'rgba(59, 130, 246, 0.8)' : 'rgba(156, 163, 175, 0.8)';
    });

    new Chart(chartCtx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Number of Players',
                data: data,
                backgroundColor: backgroundColors,
                borderColor: backgroundColors,
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        title: function(context) {
                            return 'Score Bucket: ' + context[0].label;
                        },
                        label: function(context) {
                            return 'Players: ' + context.raw;
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1 // Ensure y-axis has integer steps
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            }
        }
    });
});
</script>

<?php
include '_footer.php';
?>
