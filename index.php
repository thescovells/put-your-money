<?php
// index.php - The main login page for The Thread

// Start a session to handle user authentication status and messages.
session_name('thread_session');
session_set_cookie_params([
    'path' => '/thread/',
    'secure' => true,
    'httponly' => true,
    'samesite' => 'Lax'
]);
session_start();

// Include the header
include '_header.php';
?>

<h2 class="text-2xl font-bold mb-6 text-center">Login or Sign Up</h2>

<?php
// Display any success or error messages from the login process.
if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    $message_type = $_SESSION['message_type'] ?? 'info'; // Default to 'info'
    
    $color_class = 'bg-blue-100 border-blue-500 text-blue-700'; // Info
    if ($message_type === 'error') {
        $color_class = 'bg-red-100 border-red-500 text-red-700';
    } elseif ($message_type === 'success') {
        $color_class = 'bg-green-100 border-green-500 text-green-700';
    }

    echo "<div class=\"border-l-4 p-4 mb-6 {$color_class}\" role=\"alert\">
            <p>{$message}</p>
          </div>";
    
    // Clear the message after displaying it.
    unset($_SESSION['message']);
    unset($_SESSION['message_type']);
}
?>

<form action="request_login.php" method="POST">
    <div class="mb-4">
        <label for="email" class="block text-gray-700 text-sm font-bold mb-2">Work Email Address</label>
        <input type="email" id="email" name="email" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" placeholder="your.name@company.co.nz" required>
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
// Include the footer
include '_footer.php';
?>
