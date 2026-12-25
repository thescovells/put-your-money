<?php
// index.php - The main login page for Put Your Money

require_once 'config.php';
pym_start_session();

// Include the header
include '_header.php';
?>

<h2 class="text-2xl font-bold mb-6 text-center">Login or Sign Up</h2>

<?php
// Display any success or error messages from the login process.
if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    $message_type = $_SESSION['message_type'] ?? 'info';

    $color_class = 'bg-blue-100 border-blue-500 text-blue-700';
    if ($message_type === 'error') {
        $color_class = 'bg-red-100 border-red-500 text-red-700';
    } elseif ($message_type === 'success') {
        $color_class = 'bg-green-100 border-green-500 text-green-700';
    }

    echo "<div class=\"border-l-4 p-4 mb-6 {$color_class}\" role=\"alert\">
            <p>" . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . "</p>
          </div>";

    unset($_SESSION['message'], $_SESSION['message_type']);
}
?>

<form action="request_login.php" method="POST">
    <?php echo pym_csrf_field(); ?>
    <div class="mb-4">
        <label for="email" class="block text-gray-700 text-sm font-bold mb-2">Work Email Address</label>
        <input type="email" id="email" name="email" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" placeholder="your.name@company.com" required>
    </div>
    <div class="mb-6">
        <label for="invite_code" class="block text-gray-700 text-sm font-bold mb-2">Organization Invite Code <span class="font-normal text-gray-500">(Optional)</span></label>
        <input type="text" id="invite_code" name="invite_code" value="<?php echo htmlspecialchars($_GET['invite'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline uppercase" placeholder="e.g. PYM1234ABCD">
        <p class="text-xs text-gray-500 mt-1">Have a team invite code? Enter it to join right away. Otherwise we'll match your domain or spin up your own workspace.</p>
    </div>
    <div class="flex items-center justify-between">
        <button type="submit" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline w-full">
            Send My Login Link
        </button>
    </div>
</form>

<div class="text-center mt-4">
    <p class="text-xs text-gray-600">
        Enter your email to receive a one-click magic link. No password required.
    </p>
</div>

<?php
include '_footer.php';
?>
