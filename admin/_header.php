<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Put Your Money</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <nav class="bg-gray-800 text-white p-4">
        <div class="container mx-auto flex flex-wrap justify-between items-center gap-4">
            <div class="flex items-center gap-3">
                <a href="index.php" class="font-bold">Put Your Money - Admin</a>
                <span class="text-xs bg-indigo-600 text-white px-2 py-0.5 rounded font-semibold">
                    <?php echo htmlspecialchars($_SESSION['active_org_name'] ?? 'Organization', ENT_QUOTES, 'UTF-8'); ?>
                </span>
            </div>
            <div class="flex flex-wrap items-center gap-1 text-sm">
                <a href="users.php" class="px-3 py-1 hover:text-gray-300">Members</a>
                <a href="domains.php" class="px-3 py-1 hover:text-gray-300">Domains</a>
                <a href="roles.php" class="px-3 py-1 hover:text-gray-300">Roles</a>
                <a href="categories.php" class="px-3 py-1 hover:text-gray-300">Categories</a>
                <a href="quizzes.php" class="px-3 py-1 hover:text-gray-300">Quizzes</a>
                <a href="../dashboard.php" class="px-3 py-1 text-indigo-300 hover:text-white">Back to App</a>
                <a href="../logout.php" class="px-3 py-1 text-red-300 hover:text-white">Logout</a>
            </div>
        </div>
    </nav>
    <div class="container mx-auto p-8">
        <main class="bg-white p-6 rounded-lg shadow-md">
