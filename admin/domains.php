<?php
// admin/domains.php - Org-scoped CRUD for whitelisted domains.

require_once 'auth_check.php';

$message = '';
$message_type = '';
$edit_domain = null;
$admin_id = (int)$_SESSION['user_id'];

// --- Handle Actions (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    pym_require_csrf(false, 'domains.php');

    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $domain_name = strtolower(trim((string)($_POST['domain_name'] ?? '')));
        $company_name = trim((string)($_POST['company_name'] ?? ''));
        if ($domain_name !== '' && $company_name !== '') {
            $stmt = $conn->prepare("INSERT INTO thread_domains (org_id, domain_name, company_name, added_by_admin_id) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("issi", $active_org_id, $domain_name, $company_name, $admin_id);
            if ($stmt->execute()) {
                $message = "Domain added successfully.";
                $message_type = 'success';
            } else {
                $message = "Error adding domain (it may already exist in this organization).";
                $message_type = 'error';
            }
            $stmt->close();
        }
    } elseif ($action === 'update') {
        $domain_id = (int)($_POST['domain_id'] ?? 0);
        $domain_name = strtolower(trim((string)($_POST['domain_name'] ?? '')));
        $company_name = trim((string)($_POST['company_name'] ?? ''));
        if ($domain_name !== '' && $company_name !== '' && $domain_id > 0) {
            $stmt = $conn->prepare("UPDATE thread_domains SET domain_name = ?, company_name = ? WHERE id = ? AND org_id = ?");
            $stmt->bind_param("ssii", $domain_name, $company_name, $domain_id, $active_org_id);
            if ($stmt->execute()) {
                $message = "Domain updated successfully.";
                $message_type = 'success';
            } else {
                $message = "Error updating domain.";
                $message_type = 'error';
            }
            $stmt->close();
        }
    } elseif ($action === 'delete') {
        $domain_id = (int)($_POST['domain_id'] ?? 0);
        if ($domain_id > 0) {
            $stmt = $conn->prepare("DELETE FROM thread_domains WHERE id = ? AND org_id = ?");
            $stmt->bind_param("ii", $domain_id, $active_org_id);
            if ($stmt->execute()) {
                $message = "Domain deleted successfully.";
                $message_type = 'success';
            } else {
                $message = "Error deleting domain.";
                $message_type = 'error';
            }
            $stmt->close();
        }
    }
}

// --- Handle Edit Action (GET) ---
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $domain_id = (int)$_GET['id'];
    $stmt = $conn->prepare("SELECT id, domain_name, company_name FROM thread_domains WHERE id = ? AND org_id = ?");
    $stmt->bind_param("ii", $domain_id, $active_org_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $edit_domain = $result->fetch_assoc();
    }
    $stmt->close();
}

// --- Fetch Org Domains ---
$stmt = $conn->prepare("SELECT d.id, d.domain_name, d.company_name, u.email as admin_email FROM thread_domains d LEFT JOIN thread_users u ON d.added_by_admin_id = u.id WHERE d.org_id = ? ORDER BY d.domain_name ASC");
$stmt->bind_param("i", $active_org_id);
$stmt->execute();
$domains = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$conn->close();
include '_header.php';
?>

<h1 class="text-2xl font-bold mb-6">Domain Whitelist Management</h1>

<?php if ($message): ?>
    <div class="p-4 mb-4 text-sm <?php echo $message_type === 'success' ? 'text-green-700 bg-green-100' : 'text-red-700 bg-red-100'; ?> rounded-lg" role="alert">
        <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
    </div>
<?php endif; ?>

<div class="bg-gray-50 p-6 rounded-lg mb-8">
    <h2 class="text-xl font-bold mb-4"><?php echo $edit_domain ? 'Edit Domain' : 'Add New Domain'; ?></h2>
    <form action="domains.php" method="POST">
        <?php echo pym_csrf_field(); ?>
        <?php if ($edit_domain): ?>
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="domain_id" value="<?php echo (int)$edit_domain['id']; ?>">
        <?php else: ?>
            <input type="hidden" name="action" value="add">
        <?php endif; ?>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
            <div class="md:col-span-1">
                <label for="domain_name" class="block text-sm font-medium text-gray-700">Domain Name (e.g., acme.com)</label>
                <input type="text" name="domain_name" id="domain_name" value="<?php echo htmlspecialchars($edit_domain['domain_name'] ?? ''); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 border" required>
            </div>
            <div class="md:col-span-1">
                <label for="company_name" class="block text-sm font-medium text-gray-700">Associated Company Name</label>
                <input type="text" name="company_name" id="company_name" value="<?php echo htmlspecialchars($edit_domain['company_name'] ?? ''); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 border" required>
            </div>
            <div>
                <button type="submit" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded w-full">
                    <?php echo $edit_domain ? 'Update Domain' : 'Add Domain'; ?>
                </button>
                <?php if ($edit_domain): ?>
                    <a href="domains.php" class="text-sm text-gray-600 hover:underline text-center block mt-2">Cancel</a>
                <?php endif; ?>
            </div>
        </div>
    </form>
</div>

<div class="overflow-x-auto">
    <h2 class="text-xl font-bold mb-4">Organization Domains</h2>
    <table class="min-w-full bg-white">
        <thead class="bg-gray-800 text-white">
            <tr>
                <th class="text-left py-3 px-4">Domain</th>
                <th class="text-left py-3 px-4">Company</th>
                <th class="text-left py-3 px-4">Added By</th>
                <th class="text-center py-3 px-4">Actions</th>
            </tr>
        </thead>
        <tbody class="text-gray-700">
            <?php if (empty($domains)): ?>
                <tr><td colspan="4" class="py-4 text-center text-gray-500">No domains configured yet. Users can still join using your organization invite code.</td></tr>
            <?php else: ?>
                <?php foreach ($domains as $domain): ?>
                    <tr class="border-b">
                        <td class="py-3 px-4"><?php echo htmlspecialchars($domain['domain_name']); ?></td>
                        <td class="py-3 px-4"><?php echo htmlspecialchars($domain['company_name']); ?></td>
                        <td class="py-3 px-4"><?php echo htmlspecialchars($domain['admin_email'] ?? 'N/A'); ?></td>
                        <td class="py-3 px-4 text-center">
                            <a href="?action=edit&id=<?php echo (int)$domain['id']; ?>" class="text-blue-600 hover:underline">Edit</a>
                            <form action="domains.php" method="POST" class="inline-block ml-4" onsubmit="return confirm('Are you sure you want to delete this domain?');">
                                <?php echo pym_csrf_field(); ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="domain_id" value="<?php echo (int)$domain['id']; ?>">
                                <button type="submit" class="text-red-600 hover:underline">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include '_footer.php'; ?>
