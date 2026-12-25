<?php
// performance.php - Displays the user's score history and percentile ranks.

require_once 'auth_check.php';
require_once 'config.php';
require_once 'db.php';

$user_id = $_SESSION['user_id'];

// --- Fetch Data ---
// This query fetches all of a user's scores and calculates their percentile rank for each quiz.
$history_sql = "
    SELECT 
        s.quiz_id,
        s.total_score_budget,
        q.title,
        (
            SELECT COUNT(*) 
            FROM thread_scores s2 
            WHERE s2.quiz_id = s.quiz_id AND s2.total_score_budget < s.total_score_budget
        ) AS lower_scores,
        (
            SELECT COUNT(*) 
            FROM thread_scores s3 
            WHERE s3.quiz_id = s.quiz_id
        ) AS total_players
    FROM thread_scores s
    JOIN thread_quizzes q ON s.quiz_id = q.id
    WHERE s.user_id = ?
    ORDER BY q.start_date DESC
";

$stmt = $conn->prepare($history_sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$history_result = $stmt->get_result();
$history = $history_result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();

// Process data for the chart - reverse the array to show chronological order
$chart_history = array_reverse($history);
$chart_labels = json_encode(array_column($chart_history, 'title'));
$chart_data = json_encode(array_column($chart_history, 'total_score_budget'));

// --- Display Page ---
include '_header.php';
?>
<style>
    /* Responsive Table CSS */
    @media screen and (max-width: 768px) {
        .responsive-table thead {
            display: none;
        }
        .responsive-table tr {
            display: block;
            margin-bottom: 1rem;
            border-radius: 0.5rem;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
            border: 1px solid #e5e7eb;
        }
        .responsive-table td {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem 1rem;
            text-align: right;
            border-bottom: 1px solid #e5e7eb;
        }
        .responsive-table td:last-child {
            border-bottom: none;
        }
        .responsive-table td::before {
            content: attr(data-label);
            font-weight: 600;
            text-align: left;
            margin-right: 1rem;
        }
    }
</style>
<main class="bg-white p-4 md:p-6 rounded-lg shadow-lg max-w-4xl mx-auto">
    <h2 class="text-3xl font-bold text-center mb-8 font-logo">My Performance History</h2>

    <?php if (empty($history)): ?>
        <p class="text-center text-gray-600">You haven't completed any quizzes yet. Play your first quiz to see your performance history here!</p>
    <?php else: ?>
        <!-- Performance Chart -->
        <div class="mb-12">
            <h3 class="text-xl font-bold text-center mb-4">Your Score Over Time</h3>
            <div class="h-64">
                <canvas id="performanceChart"></canvas>
            </div>
        </div>

        <div class="overflow-x-auto">
            <h3 class="text-xl font-bold text-center mb-4">Detailed History</h3>
            <table class="min-w-full bg-white responsive-table">
                <thead class="bg-gray-800 text-white">
                    <tr>
                        <th class="text-left py-3 px-4 uppercase font-semibold text-sm">Quiz Title</th>
                        <th class="text-right py-3 px-4 uppercase font-semibold text-sm">Your Score</th>
                        <th class="text-right py-3 px-4 uppercase font-semibold text-sm">Percentile</th>
                        <th class="text-center py-3 px-4 uppercase font-semibold text-sm">Actions</th>
                    </tr>
                </thead>
                <tbody class="text-gray-700">
                    <?php foreach ($history as $item): ?>
                        <?php
                        // Calculate percentile
                        $percentile = 0;
                        if ($item['total_players'] > 0) {
                            $percentile = round(($item['lower_scores'] / $item['total_players']) * 100);
                        }
                        ?>
                        <tr>
                            <td data-label="Quiz"><?php echo htmlspecialchars($item['title']); ?></td>
                            <td data-label="Score" class="font-semibold <?php echo ($item['total_score_budget'] >= 0) ? 'text-green-600' : 'text-red-600'; ?>">
                                $<?php echo number_format($item['total_score_budget']); ?>
                            </td>
                            <td data-label="Percentile">
                                <span class="font-semibold">Top <?php echo 100 - $percentile; ?>%</span>
                            </td>
                            <td data-label="Actions" class="text-center">
                                <a href="summary.php?quiz_id=<?php echo $item['quiz_id']; ?>" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs py-1 px-3 rounded">
                                    View Details
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    <?php if (!empty($history)): ?>
    const ctx = document.getElementById('performanceChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?php echo $chart_labels; ?>,
            datasets: [{
                label: 'Score',
                data: <?php echo $chart_data; ?>,
                borderColor: 'rgba(79, 70, 229, 1)',
                backgroundColor: 'rgba(79, 70, 229, 0.1)',
                fill: true,
                tension: 0.1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    ticks: {
                        callback: function(value, index, values) {
                            return '$' + value.toLocaleString();
                        }
                    }
                }
            }
        }
    });
    <?php endif; ?>
});
</script>

<?php
include '_footer.php';
?>
