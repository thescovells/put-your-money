<?php
// leaderboard.php - Displays the weekly, monthly, and all-time leaderboards.

require_once 'auth_check.php';
require_once 'config.php';
require_once 'db.php';

// --- Filtering Logic ---
$filter = $_GET['filter'] ?? 'weekly'; // 'weekly', 'monthly', 'all-time'
$date_condition = '';
$page_title = 'Weekly';

// Determine the most recent quiz ID for the weekly filter.
$latest_quiz_id = $conn->query("SELECT id FROM thread_quizzes WHERE status = 'Closed' OR status = 'Active' ORDER BY end_date DESC LIMIT 1")->fetch_assoc()['id'] ?? 0;

switch ($filter) {
    case 'monthly':
        $date_condition = "AND q.start_date >= DATE_SUB(NOW(), INTERVAL 1 MONTH)";
        $page_title = 'Monthly';
        break;
    case 'all-time':
        $date_condition = ""; // No date condition for all-time
        $page_title = 'All-Time';
        break;
    case 'weekly':
    default:
        $date_condition = "AND q.id = " . $latest_quiz_id;
        $page_title = 'Weekly';
        break;
}


// --- Data Fetching ---

// 1. Individual Leaderboard (Top 10)
$individual_sql = "
    SELECT u.first_name, u.last_name, u.company_name, SUM(s.total_score_budget) as total_score
    FROM thread_scores s
    JOIN thread_users u ON s.user_id = u.id
    JOIN thread_quizzes q ON s.quiz_id = q.id
    WHERE 1=1 {$date_condition}
    GROUP BY u.id, u.first_name, u.last_name, u.company_name
    ORDER BY total_score DESC
    LIMIT 10
";
$individual_result = $conn->query($individual_sql);
$individual_leaderboard = $individual_result->fetch_all(MYSQLI_ASSOC);

// 2. Company Leaderboard
$company_sql = "
    SELECT u.company_name, AVG(s.total_score_budget) as average_score, COUNT(DISTINCT u.id) as player_count
    FROM thread_scores s
    JOIN thread_users u ON s.user_id = u.id
    JOIN thread_quizzes q ON s.quiz_id = q.id
    WHERE 1=1 {$date_condition}
    GROUP BY u.company_name
    HAVING player_count > 1 -- Only include companies with more than 1 player for a meaningful average
    ORDER BY average_score DESC
";
$company_result = $conn->query($company_sql);
$company_leaderboard = $company_result->fetch_all(MYSQLI_ASSOC);

// 3. Sub-Leaderboards (Top 3 per Role)
$role_sql = "
    SELECT first_name, last_name, company_name, role_name, total_score
    FROM (
        SELECT 
            u.first_name, 
            u.last_name, 
            u.company_name, 
            r.role_name, 
            SUM(s.total_score_budget) as total_score,
            ROW_NUMBER() OVER(PARTITION BY r.id ORDER BY SUM(s.total_score_budget) DESC) as rn
        FROM thread_scores s
        JOIN thread_users u ON s.user_id = u.id
        JOIN thread_roles r ON u.role_id = r.id
        JOIN thread_quizzes q ON s.quiz_id = q.id
        WHERE 1=1 {$date_condition} AND u.role_id IS NOT NULL
        GROUP BY u.id, u.first_name, u.last_name, u.company_name, r.id, r.role_name
    ) as ranked_scores
    WHERE rn <= 3
    ORDER BY role_name ASC, total_score DESC
";
$role_result = $conn->query($role_sql);
$role_leaderboards_raw = $role_result->fetch_all(MYSQLI_ASSOC);

// Group role data for easier display
$role_leaderboards = [];
foreach ($role_leaderboards_raw as $row) {
    $role_leaderboards[$row['role_name']][] = $row;
}

$conn->close();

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
<main class="bg-white p-4 md:p-6 rounded-lg shadow-lg max-w-6xl mx-auto">
    <h2 class="text-3xl font-bold text-center mb-4 font-logo">Leaderboards</h2>
    <div class="text-center mb-6">
        <div class="inline-flex rounded-md shadow-sm" role="group">
            <a href="?filter=weekly" class="py-2 px-4 text-sm font-medium <?php echo $filter === 'weekly' ? 'text-white bg-indigo-600' : 'text-gray-900 bg-white'; ?> rounded-l-lg border border-gray-200 hover:bg-gray-100">Weekly</a>
            <a href="?filter=monthly" class="py-2 px-4 text-sm font-medium <?php echo $filter === 'monthly' ? 'text-white bg-indigo-600' : 'text-gray-900 bg-white'; ?> border-t border-b border-gray-200 hover:bg-gray-100">Monthly</a>
            <a href="?filter=all-time" class="py-2 px-4 text-sm font-medium <?php echo $filter === 'all-time' ? 'text-white bg-indigo-600' : 'text-gray-900 bg-white'; ?> rounded-r-md border border-gray-200 hover:bg-gray-100">All-Time</a>
        </div>
    </div>
    <h3 class="text-2xl font-bold text-center mb-6 text-indigo-600"><?php echo $page_title; ?> Rankings</h3>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Individual Leaderboard -->
        <div class="lg:col-span-2">
            <h4 class="text-xl font-bold mb-4">Top 10 Players</h4>
            <div class="overflow-x-auto">
                <table class="min-w-full responsive-table">
                    <thead class="bg-gray-800 text-white">
                        <tr>
                            <th class="text-left py-3 px-4">Rank</th>
                            <th class="text-left py-3 px-4">Player</th>
                            <th class="text-left py-3 px-4">Company</th>
                            <th class="text-right py-3 px-4">Score</th>
                        </tr>
                    </thead>
                    <tbody class="text-gray-700">
                        <?php foreach ($individual_leaderboard as $index => $row): ?>
                            <tr>
                                <td data-label="Rank"><?php echo $index + 1; ?></td>
                                <td data-label="Player"><?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?></td>
                                <td data-label="Company"><?php echo htmlspecialchars($row['company_name']); ?></td>
                                <td data-label="Score" class="font-semibold">$<?php echo number_format($row['total_score']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Company Leaderboard -->
        <div>
            <h4 class="text-xl font-bold mb-4">Company Rankings</h4>
            <div class="overflow-x-auto">
                <table class="min-w-full responsive-table">
                    <thead class="bg-gray-800 text-white">
                        <tr>
                            <th class="text-left py-3 px-4">Rank</th>
                            <th class="text-left py-3 px-4">Company</th>
                            <th class="text-right py-3 px-4">Avg. Score</th>
                        </tr>
                    </thead>
                    <tbody class="text-gray-700">
                        <?php foreach ($company_leaderboard as $index => $row): ?>
                            <tr>
                                <td data-label="Rank"><?php echo $index + 1; ?></td>
                                <td data-label="Company"><?php echo htmlspecialchars($row['company_name']); ?></td>
                                <td data-label="Avg. Score" class="font-semibold">$<?php echo number_format($row['average_score'], 0); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Role-based Sub-Leaderboards -->
    <div class="mt-8">
        <h4 class="text-xl font-bold mb-4 text-center">Top 3 by Role</h4>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($role_leaderboards as $role_name => $players): ?>
                <div class="bg-gray-50 p-4 rounded-lg shadow-sm">
                    <h5 class="font-bold text-center mb-3 text-indigo-700"><?php echo htmlspecialchars($role_name); ?></h5>
                    <ul>
                        <?php foreach ($players as $index => $player): ?>
                            <li class="text-sm mb-2 border-b pb-2">
                                <div class="flex justify-between">
                                    <span><span class="font-bold"><?php echo $index + 1; ?>.</span> <?php echo htmlspecialchars($player['first_name'] . ' ' . $player['last_name']); ?></span>
                                    <span class="font-semibold text-indigo-600">$<?php echo number_format($player['total_score']); ?></span>
                                </div>
                                <span class="block text-xs text-gray-600"><?php echo htmlspecialchars($player['company_name']); ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</main>
<?php
include '_footer.php';
?>
