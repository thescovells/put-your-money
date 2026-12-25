<?php
// achievement_engine.php

/**
 * Checks all achievement conditions for a user after they complete a quiz
 * and awards any new achievements they have earned.
 *
 * @param int $user_id The ID of the user.
 * @param int $quiz_id The ID of the quiz just completed.
 * @param mysqli $conn The database connection object.
 * @param int|null $org_id Optional active organization ID to scope leaderboard checks.
 * @return array An array of newly awarded achievement objects.
 */
function checkAndAwardAchievements($user_id, $quiz_id, $conn, $org_id = null) {
    $newly_awarded = [];

    // 1. Get all achievement IDs the user has already earned
    $stmt = $conn->prepare("SELECT achievement_id FROM thread_user_achievements WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $earned_achievement_ids = [];
    while ($row = $result->fetch_assoc()) {
        $earned_achievement_ids[] = (int)$row['achievement_id'];
    }
    $stmt->close();

    // 2. Get all data needed for checking achievements for this quiz
    $answers_sql = "
        SELECT ua.*, q.category_id
        FROM thread_user_answers ua
        JOIN thread_questions q ON ua.question_id = q.id
        WHERE ua.user_id = ? AND ua.quiz_id = ?
        ORDER BY ua.id ASC
    ";
    $stmt = $conn->prepare($answers_sql);
    $stmt->bind_param("ii", $user_id, $quiz_id);
    $stmt->execute();
    $user_answers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $stmt = $conn->prepare("SELECT allocations FROM thread_user_budgets WHERE user_id = ? AND quiz_id = ?");
    $stmt->bind_param("ii", $user_id, $quiz_id);
    $stmt->execute();
    $budget_result = $stmt->get_result();
    $user_budget = [];
    if ($budget_data = $budget_result->fetch_assoc()) {
        $user_budget = json_decode($budget_data['allocations'], true) ?: [];
    }
    $stmt->close();

    $stmt = $conn->prepare("SELECT total_score_budget FROM thread_scores WHERE user_id = ? AND quiz_id = ?");
    $stmt->bind_param("ii", $user_id, $quiz_id);
    $stmt->execute();
    $score_result = $stmt->get_result();
    $user_score = 0;
    if ($score_data = $score_result->fetch_assoc()) {
        $user_score = (int)$score_data['total_score_budget'];
    }
    $stmt->close();

    // --- Achievement Check: #1 "First Blood" ---
    $achievement_id = 1;
    if (!in_array($achievement_id, $earned_achievement_ids, true)) {
        $stmt = $conn->prepare("SELECT COUNT(id) as count FROM thread_scores WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $quiz_count_result = $stmt->get_result();
        $quiz_count = 0;
        if ($count_data = $quiz_count_result->fetch_assoc()) {
            $quiz_count = (int)$count_data['count'];
        }
        $stmt->close();

        if ($quiz_count >= 1) {
            $newly_awarded[] = awardAchievement($user_id, $achievement_id, $conn);
            $earned_achievement_ids[] = $achievement_id;
        }
    }

    // --- Streak and Perfection Checks ---
    $correct_streak = 0;
    $max_streak = 0;
    $total_correct = 0;
    foreach ($user_answers as $answer) {
        if ($answer['is_correct']) {
            $correct_streak++;
            $total_correct++;
        } else {
            $max_streak = max($max_streak, $correct_streak);
            $correct_streak = 0;
        }
    }
    $max_streak = max($max_streak, $correct_streak);

    $achievement_id = 11;
    if ($total_correct === 10 && !in_array($achievement_id, $earned_achievement_ids, true)) {
        $newly_awarded[] = awardAchievement($user_id, $achievement_id, $conn);
        $earned_achievement_ids[] = $achievement_id;
    }
    $achievement_id = 4;
    if ($max_streak >= 10 && !in_array($achievement_id, $earned_achievement_ids, true)) {
        $newly_awarded[] = awardAchievement($user_id, $achievement_id, $conn);
        $earned_achievement_ids[] = $achievement_id;
    }
    $achievement_id = 3;
    if ($max_streak >= 5 && !in_array($achievement_id, $earned_achievement_ids, true)) {
        $newly_awarded[] = awardAchievement($user_id, $achievement_id, $conn);
        $earned_achievement_ids[] = $achievement_id;
    }
    $achievement_id = 2;
    if ($max_streak >= 3 && !in_array($achievement_id, $earned_achievement_ids, true)) {
        $newly_awarded[] = awardAchievement($user_id, $achievement_id, $conn);
        $earned_achievement_ids[] = $achievement_id;
    }

    // --- Multiplier and Investment Checks ---
    foreach ($user_answers as $answer) {
        $achievement_id = 5;
        if ((float)$answer['multiplier_used'] == 3.0 && $answer['is_correct'] && !in_array($achievement_id, $earned_achievement_ids, true)) {
            $newly_awarded[] = awardAchievement($user_id, $achievement_id, $conn);
            $earned_achievement_ids[] = $achievement_id;
        }
        $achievement_id = 12;
        if ((float)$answer['multiplier_used'] == 0.5 && !$answer['is_correct'] && !in_array($achievement_id, $earned_achievement_ids, true)) {
            $newly_awarded[] = awardAchievement($user_id, $achievement_id, $conn);
            $earned_achievement_ids[] = $achievement_id;
        }

        $category_id = $answer['category_id'];
        $investment = (int)($user_budget[$category_id] ?? 0);

        $achievement_id = 7;
        if ($investment > 30000 && $answer['is_correct'] && !in_array($achievement_id, $earned_achievement_ids, true)) {
            $newly_awarded[] = awardAchievement($user_id, $achievement_id, $conn);
            $earned_achievement_ids[] = $achievement_id;
        }
        $achievement_id = 8;
        if ($investment >= 50000 && $answer['is_correct'] && !in_array($achievement_id, $earned_achievement_ids, true)) {
            $newly_awarded[] = awardAchievement($user_id, $achievement_id, $conn);
            $earned_achievement_ids[] = $achievement_id;
        }
    }

    // --- Budget and Score Checks ---
    $achievement_id = 9;
    if (isset($user_answers[0]) && !$user_answers[0]['is_correct'] && $user_score > 125000 && !in_array($achievement_id, $earned_achievement_ids, true)) {
        $newly_awarded[] = awardAchievement($user_id, $achievement_id, $conn);
        $earned_achievement_ids[] = $achievement_id;
    }

    $achievement_id = 10;
    $is_diversified = !empty($user_budget);
    foreach ($user_budget as $allocation) {
        if ($allocation > 15000) {
            $is_diversified = false;
            break;
        }
    }
    if ($is_diversified && !in_array($achievement_id, $earned_achievement_ids, true)) {
        $newly_awarded[] = awardAchievement($user_id, $achievement_id, $conn);
        $earned_achievement_ids[] = $achievement_id;
    }

    // --- Leaderboard Checks (Org-scoped when org_id is provided) ---
    $achievement_id = 6;
    if (!in_array($achievement_id, $earned_achievement_ids, true)) {
        if ($org_id !== null) {
            $rank_sql = "SELECT COUNT(*) + 1 as `rank` FROM thread_scores WHERE quiz_id = ? AND org_id = ? AND total_score_budget > ?";
            $stmt = $conn->prepare($rank_sql);
            $stmt->bind_param("iii", $quiz_id, $org_id, $user_score);
        } else {
            $rank_sql = "SELECT COUNT(*) + 1 as `rank` FROM thread_scores WHERE quiz_id = ? AND total_score_budget > ?";
            $stmt = $conn->prepare($rank_sql);
            $stmt->bind_param("ii", $quiz_id, $user_score);
        }
        $stmt->execute();
        $rank_result = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($rank_result && (int)$rank_result['rank'] <= 10) {
            $newly_awarded[] = awardAchievement($user_id, $achievement_id, $conn);
            $earned_achievement_ids[] = $achievement_id;
        }
    }

    return array_filter($newly_awarded);
}

/**
 * Helper function to insert the achievement into the database and return its data.
 */
function awardAchievement($user_id, $achievement_id, $conn) {
    $stmt = $conn->prepare("INSERT IGNORE INTO thread_user_achievements (user_id, achievement_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $user_id, $achievement_id);
    if ($stmt->execute() && $stmt->affected_rows > 0) {
        $stmt->close();

        $stmt_select = $conn->prepare("SELECT * FROM thread_achievements WHERE id = ?");
        $stmt_select->bind_param("i", $achievement_id);
        $stmt_select->execute();
        $achievement_data = $stmt_select->get_result()->fetch_assoc();
        $stmt_select->close();
        return $achievement_data;
    }
    $stmt->close();
    return null;
}
?>
