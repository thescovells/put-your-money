<?php
// db.php - Database Connection Manager

// Include the configuration file to get credentials.
require_once 'config.php';

// Create a new MySQLi object for the database connection.
// The '@' symbol suppresses warnings, allowing our custom error handling.
$conn = @new mysqli($servername, $username, $password, $dbname);

// Check for a connection error.
if ($conn->connect_error) {
    // If a connection fails, we stop the script and show a user-friendly message.
    // This prevents exposing detailed server errors.
    // In a live environment, you might log this error instead of showing it.
    die("
        <div style='font-family: sans-serif; border: 1px solid #ccc; padding: 20px; margin: 50px; background-color: #f9f9f9;'>
            <h2 style='color: #d9534f;'>Database Connection Error</h2>
            <p>We're sorry, but we couldn't connect to the database. Please try again later.</p>
            <p>If the problem persists, please contact the site administrator.</p>
        </div>
    ");
}

// Set the character set to utf8mb4 to support a wide range of characters.
$conn->set_charset("utf8mb4");

?>
