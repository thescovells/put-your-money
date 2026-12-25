<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>The Thread</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@700&family=Inter:wght@400;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4f46e5;
            --secondary-color: #10b981;
            --background-color: #f3f4f6;
            --text-color: #1f2937;
            --card-background: #ffffff;
        }
        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--background-color);
            color: var(--text-color);
        }
        .font-logo {
            font-family: 'Poppins', sans-serif;
        }
        .logo-gradient {
            background: -webkit-linear-gradient(45deg, var(--primary-color), var(--secondary-color));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
    </style>
</head>
<body class="antialiased min-h-screen flex flex-col">
    <?php $app_slug = 'thread'; require_once __DIR__ . '/../components/brand-bar.php'; ?>
    <div class="container mx-auto p-4 md:p-6 flex-grow">
        <header class="text-center mb-8">
            <h1 class="font-logo text-5xl md:text-6xl font-bold logo-gradient" style="text-shadow: 2px 2px 4px rgba(0,0,0,0.05);">The Thread</h1>
            <p class="text-lg text-gray-500 mt-2">"Put your budget where your brain is."</p>
        </header>

        <?php
        // If the user is logged in, display the main navigation bar.
        if (session_status() === PHP_SESSION_NONE) {
            session_name('thread_session');
            session_set_cookie_params([
                'path' => '/thread/',
                'secure' => true,
                'httponly' => true,
                'samesite' => 'Lax'
            ]);
            session_start();
        }
        if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
            include '_nav.php';
        }
        ?>

        <main class="bg-white p-6 rounded-lg shadow-lg max-w-4xl mx-auto">
