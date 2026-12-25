<?php
// _login_error.php - A simple template to display login-related errors.

// This file is included by login.php when a token is invalid, expired, or used.
// It expects the variable $error_message to be set.

include '_header.php';
?>

<h2 class="text-2xl font-bold mb-6 text-center text-red-600">Login Failed</h2>

<div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6" role="alert">
    <p><?php echo htmlspecialchars($error_message ?? 'An unknown error occurred.'); ?></p>
</div>

<div class="text-center">
    <a href="index.php" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline">
        Return to Login Page
    </a>
</div>

<?php
include '_footer.php';
?>
