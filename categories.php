<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
requireLogin();

$message = '';
$msgType = 'success';

// Add category (admin only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    if (!isAdmin()) { header("Location: dashboard.php?error=access_denied"); exit(); }
    $name = trim($_POST['category_name']);
    $desc = trim($_POST['description']);
    if ($name !== '') {
        $stmt = $conn->prepare("INSERT INTO categories (category_name, description) VALUES (?, ?)");
        $stmt->bind_param("ss", $name, $desc);
        $stmt->execute();
        $message = "Category added successfully.";
    }
}

// Edit category
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    if (!isAdmin()) { header("Location: dashboard.php?error=access_denied"); exit(); }
    $id = intval($_POST['category_id']);
    $name = trim($_POST['category_name']);
    $desc = trim($_POST['description']);
    $stmt = $conn->prepare("UPDATE categories SET category_name=?, description=? WHERE category_id=?");
    $stmt->bind_param("ssi", $name, $desc, $id);
    $stmt->execute();
    $message = "Category updated successfully.";
}

// Delete category
if (isset($_GET['delete'])) {
    if (!isAdmin()) { header("Location: dashboard.php?error=access_denied"); exit(); }
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM categories WHERE category_id=?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $message = "Category deleted.";
    } else {
        $message = "Could not delete — products may still reference this category.";
        $msgType = 'danger';
    }
}

$categories = $conn->query("
    SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.category_id) AS product_count
    FROM categories c ORDER BY c.category_id
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Categories — Bakeshop Inventory</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php include 'includes/navbar.php'; ?>

<div class="container">
    <div class="page-header">
        <h1>Categories</h1>
        <?php if (isAdmin()): ?>
        <button class="btn" onclick="document.getElementById('addModal').classList.add('open')">+ Add Category</button>
        <?php endif; ?>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-<?= $msgType ?>"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <div class="card">
        <table>
            <thead>
                <tr><th>Category Name</th><th>Description</th><th># Products</th><?php if (isAdmin()): ?><th>Actions</th><?php endif; ?></tr>
            </thead>
            <tbody>
                <?php while ($cat = $categories->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($cat['category_name']) ?></td>
                    <td><?= htmlspecialchars($cat['description']) ?></td>
                    <td><span class="badge badge-info"><?= $cat['product_count'] ?></span></td>
                    <?php if (isAdmin()): ?>
                    <td>
                        <button class="btn btn-sm" onclick='openEdit(<?= json_encode($cat) ?>)'>Edit</button>
                        <a href="categories.php?delete=<?= $cat['category_id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this category?')">Delete</a>
                    </td>
                    <?php endif; ?>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if (isAdmin()): ?>
<!-- Add Modal -->
<div class="modal-backdrop" id="addModal">
    <div class="modal-box">
        <button class="modal-close" onclick="document.getElementById('addModal').classList.remove('open')">&times;</button>
        <h2>Add Category</h2>
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <div class="form-group">
                <label>Category Name</label>
                <input type="text" name="category_name" required>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" rows="3"></textarea>
            </div>
            <button type="submit" class="btn">Save Category</button>
        </form>
    </div>
</div>

<!-- Edit Modal -->
<div class="modal-backdrop" id="editModal">
    <div class="modal-box">
        <button class="modal-close" onclick="document.getElementById('editModal').classList.remove('open')">&times;</button>
        <h2>Edit Category</h2>
        <form method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="category_id" id="edit_category_id">
            <div class="form-group">
                <label>Category Name</label>
                <input type="text" name="category_name" id="edit_category_name" required>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" id="edit_description" rows="3"></textarea>
            </div>
            <button type="submit" class="btn">Update Category</button>
        </form>
    </div>
</div>

<script>
function openEdit(cat) {
    document.getElementById('edit_category_id').value = cat.category_id;
    document.getElementById('edit_category_name').value = cat.category_name;
    document.getElementById('edit_description').value = cat.description;
    document.getElementById('editModal').classList.add('open');
}
</script>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
</body>
</html>
