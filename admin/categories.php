<?php
// admin/categories.php - CRUD for org-scoped quiz categories (plus shared defaults).

require_once 'auth_check.php';

$message = '';
$message_type = '';
$edit_category = null;

// --- Handle Actions (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    pym_require_csrf(false, 'categories.php');

    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = trim((string)($_POST['name'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        if ($name !== '') {
            $stmt = $conn->prepare("INSERT INTO thread_categories (org_id, name, description) VALUES (?, ?, ?)");
            $stmt->bind_param("iss", $active_org_id, $name, $description);
            if ($stmt->execute()) {
                $message = "Category added successfully.";
                $message_type = 'success';
            } else {
                $message = "Error adding category (it may already exist).";
                $message_type = 'error';
            }
            $stmt->close();
        }
    } elseif ($action === 'update') {
        $category_id = (int)($_POST['category_id'] ?? 0);
        $name = trim((string)($_POST['name'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        if ($name !== '' && $category_id > 0) {
            $stmt = $conn->prepare("UPDATE thread_categories SET name = ?, description = ? WHERE id = ? AND org_id = ?");
            $stmt->bind_param("ssii", $name, $description, $category_id, $active_org_id);
            if ($stmt->execute()) {
                $message = "Category updated successfully.";
                $message_type = 'success';
            } else {
                $message = "Error updating category.";
                $message_type = 'error';
            }
            $stmt->close();
        }
    } elseif ($action === 'delete') {
        $category_id = (int)($_POST['category_id'] ?? 0);
        if ($category_id > 0) {
            $stmt = $conn->prepare("DELETE FROM thread_categories WHERE id = ? AND org_id = ?");
            $stmt->bind_param("ii", $category_id, $active_org_id);
            if ($stmt->execute()) {
                $message = "Category deleted successfully.";
                $message_type = 'success';
            } else {
                $message = "Error deleting category.";
                $message_type = 'error';
            }
            $stmt->close();
        }
    }
}

// --- Handle Edit Action (GET) ---
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $category_id = (int)$_GET['id'];
    $stmt = $conn->prepare("SELECT id, name, description FROM thread_categories WHERE id = ? AND org_id = ?");
    $stmt->bind_param("ii", $category_id, $active_org_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $edit_category = $result->fetch_assoc();
    }
    $stmt->close();
}

// --- Fetch Categories (Shared defaults + Active org custom categories) ---
$stmt = $conn->prepare("SELECT id, org_id, name, description FROM thread_categories WHERE org_id IS NULL OR org_id = ? ORDER BY org_id IS NULL DESC, name ASC");
$stmt->bind_param("i", $active_org_id);
$stmt->execute();
$categories = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$conn->close();
include '_header.php';
?>

<h1 class="text-2xl font-bold mb-6">Category Management</h1>

<?php if ($message): ?>
    <div class="p-4 mb-4 text-sm <?php echo $message_type === 'success' ? 'text-green-700 bg-green-100' : 'text-red-700 bg-red-100'; ?> rounded-lg" role="alert">
        <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
    </div>
<?php endif; ?>

<div class="bg-gray-50 p-6 rounded-lg mb-8">
    <h2 class="text-xl font-bold mb-4"><?php echo $edit_category ? 'Edit Custom Category' : 'Add Custom Category'; ?></h2>
    <form action="categories.php" method="POST">
        <?php echo pym_csrf_field(); ?>
        <?php if ($edit_category): ?>
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="category_id" value="<?php echo (int)$edit_category['id']; ?>">
        <?php else: ?>
            <input type="hidden" name="action" value="add">
        <?php endif; ?>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
            <div class="md:col-span-1">
                <label for="name" class="block text-sm font-medium text-gray-700">Category Name</label>
                <input type="text" name="name" id="name" value="<?php echo htmlspecialchars($edit_category['name'] ?? ''); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 border" required>
            </div>
            <div class="md:col-span-1">
                <label for="description" class="block text-sm font-medium text-gray-700">Description</label>
                <input type="text" name="description" id="description" value="<?php echo htmlspecialchars($edit_category['description'] ?? ''); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 border">
            </div>
            <div>
                <button type="submit" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded w-full">
                    <?php echo $edit_category ? 'Update Category' : 'Add Category'; ?>
                </button>
                <?php if ($edit_category): ?>
                    <a href="categories.php" class="text-sm text-gray-600 hover:underline text-center block mt-2">Cancel</a>
                <?php endif; ?>
            </div>
        </div>
    </form>
</div>

<div class="overflow-x-auto">
    <h2 class="text-xl font-bold mb-4">Available Categories</h2>
    <table class="min-w-full bg-white">
        <thead class="bg-gray-800 text-white">
            <tr>
                <th class="text-left py-3 px-4">ID</th>
                <th class="text-left py-3 px-4">Name</th>
                <th class="text-left py-3 px-4">Description</th>
                <th class="text-center py-3 px-4">Scope</th>
                <th class="text-center py-3 px-4">Actions</th>
            </tr>
        </thead>
        <tbody class="text-gray-700">
            <?php foreach ($categories as $category): ?>
                <tr class="border-b">
                    <td class="py-3 px-4"><?php echo (int)$category['id']; ?></td>
                    <td class="py-3 px-4"><?php echo htmlspecialchars($category['name']); ?></td>
                    <td class="py-3 px-4"><?php echo htmlspecialchars($category['description'] ?? ''); ?></td>
                    <td class="py-3 px-4 text-center">
                        <?php if ($category['org_id'] === null): ?>
                            <span class="px-2 py-0.5 text-xs bg-gray-200 text-gray-700 rounded">Shared Default</span>
                        <?php else: ?>
                            <span class="px-2 py-0.5 text-xs bg-indigo-100 text-indigo-800 rounded">Organization</span>
                        <?php endif; ?>
                    </td>
                    <td class="py-3 px-4 text-center">
                        <?php if ($category['org_id'] !== null): ?>
                            <a href="?action=edit&id=<?php echo (int)$category['id']; ?>" class="text-blue-600 hover:underline">Edit</a>
                            <form action="categories.php" method="POST" class="inline-block ml-4" onsubmit="return confirm('Are you sure you want to delete this custom category?');">
                                <?php echo pym_csrf_field(); ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="category_id" value="<?php echo (int)$category['id']; ?>">
                                <button type="submit" class="text-red-600 hover:underline">Delete</button>
                            </form>
                        <?php else: ?>
                            <span class="text-xs text-gray-400">Default</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include '_footer.php'; ?>
