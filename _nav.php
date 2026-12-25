<?php
// _nav.php - Navigation bar for authenticated users with org switcher and create/join modal.
$nav_orgs = $user_orgs ?? [];
if (empty($nav_orgs) && !empty($_SESSION['active_org_id'])) {
    $nav_orgs = [[
        'id' => (int)$_SESSION['active_org_id'],
        'name' => $_SESSION['active_org_name'] ?? 'Workspace',
        'role' => $_SESSION['active_org_role'] ?? 'member',
        'invite_code' => $_SESSION['active_org_invite_code'] ?? ''
    ]];
}
$current_org_id = (int)($_SESSION['active_org_id'] ?? 0);
$current_org_name = $_SESSION['active_org_name'] ?? 'Workspace';
$current_org_invite = $_SESSION['active_org_invite_code'] ?? '';
$is_current_org_admin = !empty($_SESSION['is_org_admin']);
$current_page = basename($_SERVER['PHP_SELF'] ?? 'dashboard.php');
?>
<nav class="bg-white shadow-md rounded-lg mb-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16">
            <div class="flex items-center gap-3">
                <a href="dashboard.php" class="font-bold text-indigo-600 whitespace-nowrap">Put Your Money</a>

                <!-- Org Switcher -->
                <div class="hidden sm:flex items-center gap-2 border-l pl-3">
                    <form action="org_action.php" method="POST" class="inline-flex items-center">
                        <?php echo pym_csrf_field(); ?>
                        <input type="hidden" name="action" value="switch">
                        <input type="hidden" name="return_to" value="<?php echo htmlspecialchars($current_page, ENT_QUOTES, 'UTF-8'); ?>">
                        <select name="org_id" onchange="this.form.submit()" aria-label="Switch Organization" class="text-xs font-semibold bg-gray-100 border border-gray-300 rounded px-2 py-1 text-gray-800 max-w-[160px] truncate">
                            <?php foreach ($nav_orgs as $org): ?>
                                <option value="<?php echo (int)$org['id']; ?>" <?php echo ((int)$org['id'] === $current_org_id) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($org['name'], ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                    <button type="button" id="open-org-modal-btn" class="text-xs bg-indigo-50 text-indigo-700 hover:bg-indigo-100 border border-indigo-200 px-2 py-1 rounded font-semibold">
                        + Org
                    </button>
                </div>
            </div>

            <div class="hidden md:block">
                <div class="ml-4 flex items-baseline space-x-2">
                    <a href="how-to-play.php" class="text-gray-700 hover:bg-gray-200 px-2.5 py-2 rounded-md text-sm font-medium">How to Play</a>
                    <a href="performance.php" class="text-gray-700 hover:bg-gray-200 px-2.5 py-2 rounded-md text-sm font-medium">History</a>
                    <a href="leaderboard.php" class="text-gray-700 hover:bg-gray-200 px-2.5 py-2 rounded-md text-sm font-medium">Leaderboards</a>
                    <a href="badges.php" class="text-gray-700 hover:bg-gray-200 px-2.5 py-2 rounded-md text-sm font-medium">Badges</a>
                    <a href="profile.php" class="text-gray-700 hover:bg-gray-200 px-2.5 py-2 rounded-md text-sm font-medium">Profile</a>
                    <?php if ($is_current_org_admin): ?>
                        <a href="admin/index.php" class="bg-gray-800 text-white hover:bg-gray-700 px-2.5 py-2 rounded-md text-sm font-medium">Admin</a>
                    <?php endif; ?>
                    <a href="logout.php" class="text-red-500 hover:bg-red-100 px-2.5 py-2 rounded-md text-sm font-medium">Logout</a>
                </div>
            </div>

            <div class="-mr-2 flex md:hidden">
                <button type="button" id="mobile-menu-button" class="bg-gray-200 inline-flex items-center justify-center p-2 rounded-md text-gray-600 hover:text-white hover:bg-gray-700 focus:outline-none" aria-controls="mobile-menu" aria-expanded="false">
                    <span class="sr-only">Open main menu</span>
                    <svg class="block h-6 w-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Mobile menu -->
    <div class="md:hidden hidden" id="mobile-menu">
        <div class="px-3 pt-2 pb-3 space-y-2 border-t">
            <div class="flex items-center gap-2 pb-2 border-b">
                <form action="org_action.php" method="POST" class="flex-grow">
                    <?php echo pym_csrf_field(); ?>
                    <input type="hidden" name="action" value="switch">
                    <input type="hidden" name="return_to" value="<?php echo htmlspecialchars($current_page, ENT_QUOTES, 'UTF-8'); ?>">
                    <select name="org_id" onchange="this.form.submit()" class="w-full text-sm bg-gray-100 border border-gray-300 rounded px-2 py-1.5">
                        <?php foreach ($nav_orgs as $org): ?>
                            <option value="<?php echo (int)$org['id']; ?>" <?php echo ((int)$org['id'] === $current_org_id) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($org['name'], ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
                <button type="button" id="open-org-modal-btn-mobile" class="text-xs bg-indigo-50 text-indigo-700 border border-indigo-200 px-2.5 py-1.5 rounded font-semibold">+ Org</button>
            </div>
            <a href="how-to-play.php" class="text-gray-700 hover:bg-gray-200 block px-3 py-2 rounded-md text-base font-medium">How to Play</a>
            <a href="performance.php" class="text-gray-700 hover:bg-gray-200 block px-3 py-2 rounded-md text-base font-medium">History</a>
            <a href="leaderboard.php" class="text-gray-700 hover:bg-gray-200 block px-3 py-2 rounded-md text-base font-medium">Leaderboards</a>
            <a href="badges.php" class="text-gray-700 hover:bg-gray-200 block px-3 py-2 rounded-md text-base font-medium">Badges</a>
            <a href="profile.php" class="text-gray-700 hover:bg-gray-200 block px-3 py-2 rounded-md text-base font-medium">My Profile</a>
            <?php if ($is_current_org_admin): ?>
                <a href="admin/index.php" class="bg-gray-800 text-white block px-3 py-2 rounded-md text-base font-medium">Org Admin</a>
            <?php endif; ?>
            <a href="logout.php" class="text-red-500 hover:bg-red-100 block px-3 py-2 rounded-md text-base font-medium">Logout</a>
        </div>
    </div>
</nav>

<!-- Organization Create / Join Modal -->
<div id="org-modal" class="fixed inset-0 bg-gray-900 bg-opacity-50 hidden z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-lg shadow-xl max-w-md w-full p-6 space-y-6">
        <div class="flex justify-between items-center border-b pb-3">
            <h3 class="text-lg font-bold text-gray-800">Organizations</h3>
            <button type="button" id="close-org-modal-btn" class="text-gray-500 hover:text-gray-800 font-bold">&times;</button>
        </div>

        <div class="bg-gray-50 p-3 rounded border text-xs">
            <p class="text-gray-600">Active Organization: <strong class="text-gray-900"><?php echo htmlspecialchars($current_org_name, ENT_QUOTES, 'UTF-8'); ?></strong></p>
            <?php if ($is_current_org_admin && $current_org_invite !== ''): ?>
                <p class="text-gray-600 mt-1">Invite Code: <code class="bg-indigo-100 text-indigo-800 font-bold px-1.5 py-0.5 rounded select-all"><?php echo htmlspecialchars($current_org_invite, ENT_QUOTES, 'UTF-8'); ?></code></p>
            <?php endif; ?>
        </div>

        <!-- Join via Invite Code -->
        <form action="org_action.php" method="POST" class="space-y-2">
            <?php echo pym_csrf_field(); ?>
            <input type="hidden" name="action" value="join">
            <input type="hidden" name="return_to" value="<?php echo htmlspecialchars($current_page, ENT_QUOTES, 'UTF-8'); ?>">
            <label class="block text-sm font-bold text-gray-700">Join an Organization</label>
            <div class="flex gap-2">
                <input type="text" name="invite_code" required placeholder="Enter invite code" class="flex-grow border rounded px-3 py-2 text-sm uppercase">
                <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold px-4 py-2 rounded">Join</button>
            </div>
        </form>

        <hr>

        <!-- Create New Organization -->
        <form action="org_action.php" method="POST" class="space-y-2">
            <?php echo pym_csrf_field(); ?>
            <input type="hidden" name="action" value="create">
            <input type="hidden" name="return_to" value="<?php echo htmlspecialchars($current_page, ENT_QUOTES, 'UTF-8'); ?>">
            <label class="block text-sm font-bold text-gray-700">Create New Organization</label>
            <div class="flex gap-2">
                <input type="text" name="org_name" required maxlength="150" placeholder="e.g. Acme Marketing" class="flex-grow border rounded px-3 py-2 text-sm">
                <button type="submit" class="bg-green-600 hover:bg-green-700 text-white text-sm font-bold px-4 py-2 rounded">Create</button>
            </div>
        </form>
    </div>
</div>

<script>
    (function() {
        const btn = document.getElementById('mobile-menu-button');
        const menu = document.getElementById('mobile-menu');
        if (btn && menu) {
            btn.addEventListener('click', () => menu.classList.toggle('hidden'));
        }
        const modal = document.getElementById('org-modal');
        const openDesktop = document.getElementById('open-org-modal-btn');
        const openMobile = document.getElementById('open-org-modal-btn-mobile');
        const closeBtn = document.getElementById('close-org-modal-btn');
        const openModal = () => modal && modal.classList.remove('hidden');
        const closeModal = () => modal && modal.classList.add('hidden');
        if (openDesktop) openDesktop.addEventListener('click', openModal);
        if (openMobile) openMobile.addEventListener('click', openModal);
        if (closeBtn) closeBtn.addEventListener('click', closeModal);
        if (modal) {
            modal.addEventListener('click', (e) => {
                if (e.target === modal) closeModal();
            });
        }
    })();
</script>
