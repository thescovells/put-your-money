<?php
// achievement_engine.php

/**
 * Checks all achievement conditions for a user after they complete a quiz
 * and awards any new achievements they have earned.
 *
 * @param int $user_id The ID of the user.
 * @param int $quiz_id The ID of the quiz just completed.
 * @param mysqli $conn The database connection object.
 * @return array An array of newly awarded achievement objects.
 */
function checkAndAwardAchievements($user_id, $quiz_id, $conn) {
    $newly_awarded = [];

    // 1. Get all achievement IDs the user has already earned
    $stmt = $conn->prepare("SELECT achievement_id FROM thread_user_achievements WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $earned_achievement_ids = [];
    while ($row = $result->fetch_assoc()) {
        $earned_achievement_ids[] = $row['achievement_id'];
    }
    $stmt->close();

    // 2. Get all data needed for checking achievements for this quiz
    // User's answers for this quiz, joined with questions to get category_id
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

    // User's budget for this quiz
    $stmt = $conn->prepare("SELECT allocations FROM thread_user_budgets WHERE user_id = ? AND quiz_id = ?");
    $stmt->bind_param("ii", $user_id, $quiz_id);
    $stmt->execute();
    $budget_result = $stmt->get_result();
    $user_budget = [];
    if ($budget_data = $budget_result->fetch_assoc()) {
        $user_budget = json_decode($budget_data['allocations'], true);
    }
    $stmt->close();

    // User's final score for this quiz
    $stmt = $conn->prepare("SELECT total_score_budget FROM thread_scores WHERE user_id = ? AND quiz_id = ?");
    $stmt->bind_param("ii", $user_id, $quiz_id);
    $stmt->execute();
    $score_result = $stmt->get_result();
    $user_score = 0; // Default to 0 if not found
    if ($score_data = $score_result->fetch_assoc()) {
        $user_score = $score_data['total_score_budget'];
    }
    $stmt->close();
    
    // --- Achievement Check: #1 "First Blood" ---
    $achievement_id = 1;
    if (!in_array($achievement_id, $earned_achievement_ids)) {
        // Check how many quizzes the user has completed
        $stmt = $conn->prepare("SELECT COUNT(id) as count FROM thread_scores WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $quiz_count_result = $stmt->get_result();
        $quiz_count = 0;
        if ($count_data = $quiz_count_result->fetch_assoc()) {
            $quiz_count = $count_data['count'];
        }
        $stmt->close();

        if ($quiz_count === 1) {
            $newly_awarded[] = awardAchievement($user_id, $achievement_id, $conn);
            $earned_achievement_ids[] = $achievement_id; // Add to list to prevent re-awarding in same run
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
    $max_streak = max($max_streak, $correct_streak); // Final check in case streak went to the end

    // Achievement #11: "The Perfect Game" (10 correct)
    $achievement_id = 11;
    if ($total_correct === 10 && !in_array($achievement_id, $earned_achievement_ids)) {
        $newly_awarded[] = awardAchievement($user_id, $achievement_id, $conn);
        $earned_achievement_ids[] = $achievement_id;
    }
    // Achievement #4: "Hot Streak (Gold)" (also 10 correct)
    $achievement_id = 4;
    if ($max_streak >= 10 && !in_array($achievement_id, $earned_achievement_ids)) {
        $newly_awarded[] = awardAchievement($user_id, $achievement_id, $conn);
        $earned_achievement_ids[] = $achievement_id;
    }
    // Achievement #3: "Hot Streak (Silver)" (5 correct)
    $achievement_id = 3;
    if ($max_streak >= 5 && !in_array($achievement_id, $earned_achievement_ids)) {
        $newly_awarded[] = awardAchievement($user_id, $achievement_id, $conn);
        $earned_achievement_ids[] = $achievement_id;
    }
    // Achievement #2: "Hot Streak (Bronze)" (3 correct)
    $achievement_id = 2;
    if ($max_streak >= 3 && !in_array($achievement_id, $earned_achievement_ids)) {
        $newly_awarded[] = awardAchievement($user_id, $achievement_id, $conn);
        $earned_achievement_ids[] = $achievement_id;
    }

    // --- Multiplier and Investment Checks ---
    foreach ($user_answers as $answer) {
        // Achievement #5: "High Roller"
        $achievement_id = 5;
        if ($answer['multiplier_used'] == 3.0 && $answer['is_correct'] && !in_array($achievement_id, $earned_achievement_ids)) {
            $newly_awarded[] = awardAchievement($user_id, $achievement_id, $conn);
            $earned_achievement_ids[] = $achievement_id;
        }
        // Achievement #12: "Calculated Risk"
        $achievement_id = 12;
        if ($answer['multiplier_used'] == 0.5 && !$answer['is_correct'] && !in_array($achievement_id, $earned_achievement_ids)) {
            $newly_awarded[] = awardAchievement($user_id, $achievement_id, $conn);
            $earned_achievement_ids[] = $achievement_id;
        }
        
        $category_id = $answer['category_id'];
        $investment = $user_budget[$category_id] ?? 0;

        // Achievement #7: "Specialist"
        $achievement_id = 7;
        if ($investment > 30000 && $answer['is_correct'] && !in_array($achievement_id, $earned_achievement_ids)) {
            $newly_awarded[] = awardAchievement($user_id, $achievement_id, $conn);
            $earned_achievement_ids[] = $achievement_id;
        }
        // Achievement #8: "All In"
        $achievement_id = 8;
        if ($investment >= 50000 && $answer['is_correct'] && !in_array($achievement_id, $earned_achievement_ids)) {
            $newly_awarded[] = awardAchievement($user_id, $achievement_id, $conn);
            $earned_achievement_ids[] = $achievement_id;
        }
    }

    // --- Budget and Score Checks ---
    // Achievement #9: "Comeback Kid"
    $achievement_id = 9;
    if (isset($user_answers[0]) && !$user_answers[0]['is_correct'] && $user_score > 125000 && !in_array($achievement_id, $earned_achievement_ids)) {
        $newly_awarded[] = awardAchievement($user_id, $achievement_id, $conn);
        $earned_achievement_ids[] = $achievement_id;
    }

    // Achievement #10: "Diversified Portfolio"
    $achievement_id = 10;
    $is_diversified = true;
    foreach ($user_budget as $allocation) {
        if ($allocation > 15000) {
            $is_diversified = false;
            break;
        }
    }
    if ($is_diversified && !in_array($achievement_id, $earned_achievement_ids)) {
        $newly_awarded[] = awardAchievement($user_id, $achievement_id, $conn);
        $earned_achievement_ids[] = $achievement_id;
    }

    // --- Leaderboard Checks ---
    // Achievement #6: "Top 10 Finish"
    $achievement_id = 6;
    if (!in_array($achievement_id, $earned_achievement_ids)) {
        $rank_sql = "SELECT COUNT(*) + 1 as `rank` FROM thread_scores WHERE quiz_id = ? AND total_score_budget > ?";
        $stmt = $conn->prepare($rank_sql);
        $stmt->bind_param("ii", $quiz_id, $user_score);
        $stmt->execute();
        $rank_result = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($rank_result && $rank_result['rank'] <= 10) {
            $newly_awarded[] = awardAchievement($user_id, $achievement_id, $conn);
            $earned_achievement_ids[] = $achievement_id;
        }
    }

    // Return only the valid, newly awarded achievements
    return array_filter($newly_awarded);
}

/**
 * Helper function to insert the achievement into the database and return its data.
 *
 * @param int $user_id The ID of the user.
 * @param int $achievement_id The ID of the achievement to award.
 * @param mysqli $conn The database connection object.
 * @return array|null The achievement data if successful, null otherwise.
 */
function awardAchievement($user_id, $achievement_id, $conn) {
    $stmt = $conn->prepare("INSERT INTO thread_user_achievements (user_id, achievement_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $user_id, $achievement_id);
    if ($stmt->execute()) {
        $stmt->close(); // Close the insert statement

        $stmt_select = $conn->prepare("SELECT * FROM thread_achievements WHERE id = ?");
        $stmt_select->bind_param("i", $achievement_id);
        $stmt_select->execute();
        $result = $stmt_select->get_result();
        $achievement_data = $result->fetch_assoc();
        $stmt_select->close();
        return $achievement_data;
    }
    $stmt->close();
    return null;
}
?>
