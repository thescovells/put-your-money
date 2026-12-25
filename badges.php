<?php
session_name('thread_session');
session_set_cookie_params([
    'path' => '/thread/',
    'secure' => true,
    'httponly' => true,
    'samesite' => 'Lax'
]);
session_start();
// badges.php - Displays a public list of all available achievements.

require_once 'config.php';
require_once 'db.php';

// Fetch all possible achievements from the database
$achievements_result = $conn->query("SELECT * FROM thread_achievements ORDER BY id ASC");
$all_achievements = $achievements_result->fetch_all(MYSQLI_ASSOC);
$conn->close();

include '_header.php';
?>

<main class="bg-white p-8 rounded-lg shadow-md max-w-4xl mx-auto">
    <h2 class="text-3xl font-bold mb-6 text-center">Available Achievements</h2>
    <p class="text-center text-gray-600 mb-8">Here are all the badges you can earn in The Thread. Good luck collecting them all! Your earned badges are visible on your <a href="profile.php" class="text-blue-600 hover:underline">profile page</a>.</p>

    <div class="space-y-6">
        <?php if (empty($all_achievements)): ?>
            <p class="text-center text-gray-500">No achievements are available at this time. Please check back later.</p>
        <?php else: ?>
            <?php foreach ($all_achievements as $achievement): ?>
                <div class="flex items-center bg-gray-50 p-4 rounded-lg shadow-sm">
                    <img src="<?php echo htmlspecialchars($achievement['icon_image_url']); ?>" 
                         alt="<?php echo htmlspecialchars($achievement['name']); ?>" 
                         class="w-24 h-24 mr-6">
                    <div>
                        <h3 class="text-xl font-bold text-gray-800"><?php echo htmlspecialchars($achievement['name']); ?></h3>
                        <p class="text-gray-600 mt-1"><?php echo htmlspecialchars($achievement['description']); ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</main>

<?php
include '_footer.php';
?>
