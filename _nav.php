<?php
// _nav.php - Navigation bar for authenticated users.
// This is included in the header for pages that require login.
?>
<nav class="bg-white shadow-md rounded-lg mb-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16">
            <div class="flex items-center">
                <a href="dashboard.php" class="font-bold text-blue-600">Play the Thread</a>
            </div>
            <div class="hidden md:block">
                <div class="ml-10 flex items-baseline space-x-4">
                    <a href="how-to-play.php" class="text-gray-700 hover:bg-gray-200 px-3 py-2 rounded-md text-sm font-medium">How to Play</a>
                    <a href="performance.php" class="text-gray-700 hover:bg-gray-200 px-3 py-2 rounded-md text-sm font-medium">History</a>
                    <a href="leaderboard.php" class="text-gray-700 hover:bg-gray-200 px-3 py-2 rounded-md text-sm font-medium">Leaderboards</a>
                    <a href="badges.php" class="text-gray-700 hover:bg-gray-200 px-3 py-2 rounded-md text-sm font-medium">Badges</a>
                    <a href="profile.php" class="text-gray-700 hover:bg-gray-200 px-3 py-2 rounded-md text-sm font-medium">My Profile</a>
                    <a href="logout.php" class="text-red-500 hover:bg-red-100 px-3 py-2 rounded-md text-sm font-medium">Logout</a>
                </div>
            </div>
            <div class="-mr-2 flex md:hidden">
                <!-- Mobile menu button -->
                <button type="button" id="mobile-menu-button" class="bg-gray-200 inline-flex items-center justify-center p-2 rounded-md text-gray-600 hover:text-white hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-offset-gray-800 focus:ring-white" aria-controls="mobile-menu" aria-expanded="false">
                    <span class="sr-only">Open main menu</span>
                    <svg class="block h-6 w-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                    <svg class="hidden h-6 w-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Mobile menu, show/hide based on menu state. -->
    <div class="md:hidden hidden" id="mobile-menu">
        <div class="px-2 pt-2 pb-3 space-y-1 sm:px-3">
            <a href="how-to-play.php" class="text-gray-700 hover:bg-gray-200 block px-3 py-2 rounded-md text-base font-medium">How to Play</a>
            <a href="performance.php" class="text-gray-700 hover:bg-gray-200 block px-3 py-2 rounded-md text-base font-medium">History</a>
            <a href="leaderboard.php" class="text-gray-700 hover:bg-gray-200 block px-3 py-2 rounded-md text-base font-medium">Leaderboards</a>
            <a href="badges.php" class="text-gray-700 hover:bg-gray-200 block px-3 py-2 rounded-md text-base font-medium">Badges</a>
            <a href="profile.php" class="text-gray-700 hover:bg-gray-200 block px-3 py-2 rounded-md text-base font-medium">My Profile</a>
            <a href="logout.php" class="text-red-500 hover:bg-red-100 block px-3 py-2 rounded-md text-base font-medium">Logout</a>
        </div>
    </div>
</nav>

<script>
    const btn = document.getElementById('mobile-menu-button');
    const menu = document.getElementById('mobile-menu');
    btn.addEventListener('click', () => {
        menu.classList.toggle('hidden');
    });
</script>
