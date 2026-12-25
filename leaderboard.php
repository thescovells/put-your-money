<?php
// leaderboard.php - Displays the weekly, monthly, and all-time leaderboards scoped to the active organization.

require_once 'auth_check.php';

$filter = $_GET['filter'] ?? 'weekly';
if (!in_array($filter, ['weekly', 'monthly', 'all-time'], true)) {
    $filter = 'weekly';
}

// Determine the most recent quiz ID for the active organization
$stmt = $conn->prepare("SELECT id FROM thread_quizzes WHERE org_id = ? AND (status = 'Closed' OR status = 'Active') ORDER BY end_date DESC LIMIT 1");
$stmt->bind_param("i", $active_org_id);
$stmt->execute();
$latest_row = $stmt->get_result()->fetch_assoc();
$latest_quiz_id = (int)($latest_row['id'] ?? 0);
$stmt->close();

$page_title = 'Weekly';
if ($filter === 'monthly') {
    $page_title = 'Monthly';
    $date_where = "AND q.start_date >= DATE_SUB(NOW(), INTERVAL 1 MONTH)";
    $extra_types = "";
    $extra_params = [];
} elseif ($filter === 'all-time') {
    $page_title = 'All-Time';
    $date_where = "";
    $extra_types = "";
    $extra_params = [];
} else {
    $page_title = 'Weekly';
    $date_where = "AND q.id = ?";
    $extra_types = "i";
    $extra_params = [$latest_quiz_id];
}

// 1. Individual Leaderboard (Top 10)
$individual_sql = "
    SELECT u.first_name, u.last_name, COALESCE(om.company_name, u.company_name) AS company_name, SUM(s.total_score_budget) AS total_score
    FROM thread_scores s
    JOIN thread_users u ON s.user_id = u.id
    JOIN thread_quizzes q ON s.quiz_id = q.id
    LEFT JOIN thread_org_members om ON om.user_id = u.id AND om.org_id = s.org_id
    WHERE s.org_id = ? AND q.org_id = ? {$date_where}
    GROUP BY u.id, u.first_name, u.last_name, company_name
    ORDER BY total_score DESC
    LIMIT 10
";
$stmt = $conn->prepare($individual_sql);
if ($extra_types !== '') {
    $stmt->bind_param("ii" . $extra_types, $active_org_id, $active_org_id, ...$extra_params);
} else {
    $stmt->bind_param("ii", $active_org_id, $active_org_id);
}
$stmt->execute();
$individual_leaderboard = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// 2. Company Leaderboard
$company_sql = "
    SELECT COALESCE(om.company_name, u.company_name) AS company_name, AVG(s.total_score_budget) AS average_score, COUNT(DISTINCT u.id) AS player_count
    FROM thread_scores s
    JOIN thread_users u ON s.user_id = u.id
    JOIN thread_quizzes q ON s.quiz_id = q.id
    LEFT JOIN thread_org_members om ON om.user_id = u.id AND om.org_id = s.org_id
    WHERE s.org_id = ? AND q.org_id = ? {$date_where}
    GROUP BY company_name
    HAVING player_count > 1
    ORDER BY average_score DESC
";
$stmt = $conn->prepare($company_sql);
if ($extra_types !== '') {
    $stmt->bind_param("ii" . $extra_types, $active_org_id, $active_org_id, ...$extra_params);
} else {
    $stmt->bind_param("ii", $active_org_id, $active_org_id);
}
$stmt->execute();
$company_leaderboard = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// 3. Sub-Leaderboards (Top 3 per Role)
$role_sql = "
    SELECT first_name, last_name, company_name, role_name, total_score
    FROM (
        SELECT
            u.first_name,
            u.last_name,
            COALESCE(om.company_name, u.company_name) AS company_name,
            r.role_name,
            SUM(s.total_score_budget) AS total_score,
            ROW_NUMBER() OVER(PARTITION BY r.id ORDER BY SUM(s.total_score_budget) DESC) AS rn
        FROM thread_scores s
        JOIN thread_users u ON s.user_id = u.id
        JOIN thread_quizzes q ON s.quiz_id = q.id
        LEFT JOIN thread_org_members om ON om.user_id = u.id AND om.org_id = s.org_id
        JOIN thread_roles r ON COALESCE(om.role_id, u.role_id) = r.id
        WHERE s.org_id = ? AND q.org_id = ? {$date_where}
        GROUP BY u.id, u.first_name, u.last_name, company_name, r.id, r.role_name
    ) AS ranked_scores
    WHERE rn <= 3
    ORDER BY role_name ASC, total_score DESC
";
$stmt = $conn->prepare($role_sql);
if ($extra_types !== '') {
    $stmt->bind_param("ii" . $extra_types, $active_org_id, $active_org_id, ...$extra_params);
} else {
    $stmt->bind_param("ii", $active_org_id, $active_org_id);
}
$stmt->execute();
$role_leaderboards_raw = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$role_leaderboards = [];
foreach ($role_leaderboards_raw as $row) {
    $role_leaderboards[$row['role_name']][] = $row;
}

$conn->close();

include '_header.php';
?>
<style>
    @media screen and (max-width: 768px) {
        .responsive-table thead { display: none; }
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
        .responsive-table td:last-child { border-bottom: none; }
        .responsive-table td::before {
            content: attr(data-label);
            font-weight: 600;
            text-align: left;
            margin-right: 1rem;
        }
    }
</style>
<main class="bg-white p-4 md:p-6 rounded-lg shadow-lg max-w-6xl mx-auto">
    <h2 class="text-3xl font-bold text-center mb-1 font-logo">Leaderboards</h2>
    <p class="text-center text-xs uppercase tracking-widest font-semibold text-indigo-600 mb-4">
        <?php echo htmlspecialchars($_SESSION['active_org_name'] ?? 'Workspace', ENT_QUOTES, 'UTF-8'); ?>
    </p>
    <div class="text-center mb-6">
        <div class="inline-flex rounded-md shadow-sm" role="group">
            <a href="?filter=weekly" class="py-2 px-4 text-sm font-medium <?php echo $filter === 'weekly' ? 'text-white bg-indigo-600' : 'text-gray-900 bg-white'; ?> rounded-l-lg border border-gray-200 hover:bg-gray-100">Weekly</a>
            <a href="?filter=monthly" class="py-2 px-4 text-sm font-medium <?php echo $filter === 'monthly' ? 'text-white bg-indigo-600' : 'text-gray-900 bg-white'; ?> border-t border-b border-gray-200 hover:bg-gray-100">Monthly</a>
            <a href="?filter=all-time" class="py-2 px-4 text-sm font-medium <?php echo $filter === 'all-time' ? 'text-white bg-indigo-600' : 'text-gray-900 bg-white'; ?> rounded-r-md border border-gray-200 hover:bg-gray-100">All-Time</a>
        </div>
    </div>
    <h3 class="text-2xl font-bold text-center mb-6 text-indigo-600"><?php echo $page_title; ?> Rankings</h3>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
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
                        <?php if (empty($individual_leaderboard)): ?>
                            <tr><td colspan="4" class="py-4 text-center text-gray-500">No scores recorded yet for this period.</td></tr>
                        <?php else: ?>
                            <?php foreach ($individual_leaderboard as $index => $row): ?>
                                <tr>
                                    <td data-label="Rank"><?php echo $index + 1; ?></td>
                                    <td data-label="Player"><?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?></td>
                                    <td data-label="Company"><?php echo htmlspecialchars($row['company_name'] ?? ''); ?></td>
                                    <td data-label="Score" class="font-semibold">$<?php echo number_format($row['total_score']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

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
                        <?php if (empty($company_leaderboard)): ?>
                            <tr><td colspan="3" class="py-4 text-center text-gray-500">Needs 2+ players per company.</td></tr>
                        <?php else: ?>
                            <?php foreach ($company_leaderboard as $index => $row): ?>
                                <tr>
                                    <td data-label="Rank"><?php echo $index + 1; ?></td>
                                    <td data-label="Company"><?php echo htmlspecialchars($row['company_name'] ?? ''); ?></td>
                                    <td data-label="Avg. Score" class="font-semibold">$<?php echo number_format($row['average_score'], 0); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="mt-8">
        <h4 class="text-xl font-bold mb-4 text-center">Top 3 by Role</h4>
        <?php if (empty($role_leaderboards)): ?>
            <p class="text-center text-gray-500 text-sm">No role rankings available yet.</p>
        <?php else: ?>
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
                                    <span class="block text-xs text-gray-600"><?php echo htmlspecialchars($player['company_name'] ?? ''); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</main>
<?php
include '_footer.php';
?>
