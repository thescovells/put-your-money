<?php
// admin/categories.php - CRUD for quiz categories.

require_once 'auth_check.php';

$message = '';
$message_type = '';
$edit_category = null;

// --- Handle Actions (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        if (!empty($name)) {
            $stmt = $conn->prepare("INSERT INTO thread_categories (name, description) VALUES (?, ?)");
            $stmt->bind_param("ss", $name, $description);
            if ($stmt->execute()) {
                $message = "Category added successfully.";
                $message_type = 'success';
            } else {
                $message = "Error adding category: " . $conn->error;
                $message_type = 'error';
            }
            $stmt->close();
        }
    } elseif ($action === 'update') {
        $category_id = (int)$_POST['category_id'];
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        if (!empty($name) && !empty($category_id)) {
            $stmt = $conn->prepare("UPDATE thread_categories SET name = ?, description = ? WHERE id = ?");
            $stmt->bind_param("ssi", $name, $description, $category_id);
            if ($stmt->execute()) {
                $message = "Category updated successfully.";
                $message_type = 'success';
            } else {
                $message = "Error updating category: " . $conn->error;
                $message_type = 'error';
            }
            $stmt->close();
        }
    } elseif ($action === 'delete') {
        $category_id = (int)$_POST['category_id'];
        if (!empty($category_id)) {
            // Note: Deleting a category could orphan questions. A better approach
            // might be to prevent deletion if questions are associated with it.
            // For now, we'll just delete.
            $stmt = $conn->prepare("DELETE FROM thread_categories WHERE id = ?");
            $stmt->bind_param("i", $category_id);
            if ($stmt->execute()) {
                $message = "Category deleted successfully.";
                $message_type = 'success';
            } else {
                $message = "Error deleting category: " . $conn->error;
                $message_type = 'error';
            }
            $stmt->close();
        }
    }
}

// --- Handle Edit Action (GET) ---
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $category_id = (int)$_GET['id'];
    $stmt = $conn->prepare("SELECT id, name, description FROM thread_categories WHERE id = ?");
    $stmt->bind_param("i", $category_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $edit_category = $result->fetch_assoc();
    }
    $stmt->close();
}

// --- Fetch All Categories ---
$categories_result = $conn->query("SELECT id, name, description FROM thread_categories ORDER BY name ASC");
$categories = $categories_result->fetch_all(MYSQLI_ASSOC);

$conn->close();
include '_header.php';
?>

<h1 class="text-2xl font-bold mb-6">Category Management</h1>

<?php if ($message): ?>
    <div class="p-4 mb-4 text-sm <?php echo $message_type === 'success' ? 'text-green-700 bg-green-100' : 'text-red-700 bg-red-100'; ?> rounded-lg" role="alert">
        <?php echo $message; ?>
    </div>
<?php endif; ?>

<!-- Add/Edit Form -->
<div class="bg-gray-50 p-6 rounded-lg mb-8">
    <h2 class="text-xl font-bold mb-4"><?php echo $edit_category ? 'Edit Category' : 'Add New Category'; ?></h2>
    <form action="categories.php" method="POST">
        <?php if ($edit_category): ?>
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="category_id" value="<?php echo $edit_category['id']; ?>">
        <?php else: ?>
            <input type="hidden" name="action" value="add">
        <?php endif; ?>
        
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
            <div class="md:col-span-1">
                <label for="name" class="block text-sm font-medium text-gray-700">Category Name</label>
                <input type="text" name="name" id="name" value="<?php echo htmlspecialchars($edit_category['name'] ?? ''); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
            </div>
            <div class="md:col-span-1">
                <label for="description" class="block text-sm font-medium text-gray-700">Description</label>
                <input type="text" name="description" id="description" value="<?php echo htmlspecialchars($edit_category['description'] ?? ''); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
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

<!-- Categories List -->
<div class="overflow-x-auto">
    <h2 class="text-xl font-bold mb-4">Existing Categories</h2>
    <table class="min-w-full bg-white">
        <thead class="bg-gray-800 text-white">
            <tr>
                <th class="text-left py-3 px-4">ID</th>
                <th class="text-left py-3 px-4">Name</th>
                <th class="text-left py-3 px-4">Description</th>
                <th class="text-center py-3 px-4">Actions</th>
            </tr>
        </thead>
        <tbody class="text-gray-700">
            <?php foreach ($categories as $category): ?>
                <tr class="border-b">
                    <td class="py-3 px-4"><?php echo $category['id']; ?></td>
                    <td class="py-3 px-4"><?php echo htmlspecialchars($category['name']); ?></td>
                    <td class="py-3 px-4"><?php echo htmlspecialchars($category['description']); ?></td>
                    <td class="py-3 px-4 text-center">
                        <a href="?action=edit&id=<?php echo $category['id']; ?>" class="text-blue-600 hover:underline">Edit</a>
                        <form action="categories.php" method="POST" class="inline-block ml-4" onsubmit="return confirm('Are you sure you want to delete this category?');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="category_id" value="<?php echo $category['id']; ?>">
                            <button type="submit" class="text-red-600 hover:underline">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include '_footer.php'; ?>
