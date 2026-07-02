<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
requireLogin();

$message = '';
$msgType = 'success';

// Add product (admin only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    if (!isAdmin()) { header("Location: dashboard.php?error=access_denied"); exit(); }
    $name = trim($_POST['product_name']);
    $desc = trim($_POST['description']);
    $category_id = intval($_POST['category_id']);
    $unit = trim($_POST['unit']);
    $price = floatval($_POST['price']);
    $stock = intval($_POST['stock_quantity']);
    $reorder = intval($_POST['reorder_level']);

    $stmt = $conn->prepare("INSERT INTO products (product_name, description, category_id, unit, price, stock_quantity, reorder_level) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssisdii", $name, $desc, $category_id, $unit, $price, $stock, $reorder);
    $stmt->execute();
    $message = "Product added successfully.";
}

// Edit product (admin only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'edit') {
    if (!isAdmin()) { header("Location: dashboard.php?error=access_denied"); exit(); }
    $id = intval($_POST['product_id']);
    $name = trim($_POST['product_name']);
    $desc = trim($_POST['description']);
    $category_id = intval($_POST['category_id']);
    $unit = trim($_POST['unit']);
    $price = floatval($_POST['price']);
    $reorder = intval($_POST['reorder_level']);
    $status = $_POST['status'];

    $stmt = $conn->prepare("UPDATE products SET product_name=?, description=?, category_id=?, unit=?, price=?, reorder_level=?, status=? WHERE product_id=?");
    $stmt->bind_param("ssisdisi", $name, $desc, $category_id, $unit, $price, $reorder, $status, $id);
    $stmt->execute();
    $message = "Product updated successfully.";
}

// Delete product (admin only)
if (isset($_GET['delete'])) {
    if (!isAdmin()) { header("Location: dashboard.php?error=access_denied"); exit(); }
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM products WHERE product_id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $message = "Product deleted.";
}

// Filters
$categoryFilter = intval($_GET['category'] ?? 0);
$search = trim($_GET['search'] ?? '');

$sql = "SELECT p.*, c.category_name FROM products p LEFT JOIN categories c ON p.category_id = c.category_id WHERE 1=1";
$params = [];
$types = '';

if ($categoryFilter > 0) {
    $sql .= " AND p.category_id = ?";
    $params[] = $categoryFilter;
    $types .= 'i';
}
if ($search !== '') {
    $sql .= " AND p.product_name LIKE ?";
    $params[] = "%$search%";
    $types .= 's';
}
$sql .= " ORDER BY c.category_id, p.product_name";

$stmt = $conn->prepare($sql);
if ($params) { $stmt->bind_param($types, ...$params); }
$stmt->execute();
$products = $stmt->get_result();

$categories = $conn->query("SELECT * FROM categories ORDER BY category_name");
$categoriesForForm = $conn->query("SELECT * FROM categories ORDER BY category_name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Products — Bakeshop Inventory</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php include 'includes/navbar.php'; ?>

<div class="container">
    <div class="page-header">
        <h1>Products</h1>
        <?php if (isAdmin()): ?>
        <button class="btn" onclick="document.getElementById('addModal').classList.add('open')">+ Add Product</button>
        <?php endif; ?>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-<?= $msgType ?>"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <div class="card">
        <form method="GET" class="form-row" style="margin-bottom:0;">
            <div class="form-group">
                <label>Search Product</label>
                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="e.g. Pandesal">
            </div>
            <div class="form-group">
                <label>Filter by Category</label>
                <select name="category">
                    <option value="0">All Categories</option>
                    <?php while ($c = $categories->fetch_assoc()): ?>
                        <option value="<?= $c['category_id'] ?>" <?= $categoryFilter == $c['category_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['category_name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group" style="align-self:end;">
                <button type="submit" class="btn">Filter</button>
                <a href="products.php" class="btn btn-secondary">Reset</a>
            </div>
        </form>
    </div>

    <div class="card">
        <table>
            <thead>
                <tr>
                    <th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th>
                    <?php if (isAdmin()): ?><th>Actions</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if ($products->num_rows === 0): ?>
                    <tr><td colspan="6" style="text-align:center; color:#888; padding:30px;">No products found.</td></tr>
                <?php endif; ?>
                <?php while ($p = $products->fetch_assoc()): ?>
                <tr>
                    <td>
                        <strong><?= htmlspecialchars($p['product_name']) ?></strong><br>
                        <small style="color:#777;"><?= htmlspecialchars($p['description']) ?></small>
                    </td>
                    <td><?= htmlspecialchars($p['category_name'] ?? '—') ?></td>
                    <td>₱<?= number_format($p['price'], 2) ?></td>
                    <td>
                        <?php if ($p['stock_quantity'] <= $p['reorder_level']): ?>
                            <span class="badge badge-danger"><?= $p['stock_quantity'] ?> <?= htmlspecialchars($p['unit']) ?></span>
                        <?php else: ?>
                            <span class="badge badge-success"><?= $p['stock_quantity'] ?> <?= htmlspecialchars($p['unit']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="badge <?= $p['status'] === 'active' ? 'badge-info' : 'badge-warning' ?>"><?= ucfirst($p['status']) ?></span>
                    </td>
                    <?php if (isAdmin()): ?>
                    <td>
                        <button class="btn btn-sm" onclick='openEdit(<?= json_encode($p) ?>)'>Edit</button>
                        <a href="products.php?delete=<?= $p['product_id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this product?')">Delete</a>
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
        <h2>Add Product</h2>
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <div class="form-group">
                <label>Product Name</label>
                <input type="text" name="product_name" required>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" rows="2"></textarea>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Category</label>
                    <select name="category_id" required>
                        <?php $categoriesForForm->data_seek(0); while ($c = $categoriesForForm->fetch_assoc()): ?>
                            <option value="<?= $c['category_id'] ?>"><?= htmlspecialchars($c['category_name']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Unit</label>
                    <input type="text" name="unit" value="pcs" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Price (₱)</label>
                    <input type="number" step="0.01" name="price" required>
                </div>
                <div class="form-group">
                    <label>Initial Stock</label>
                    <input type="number" name="stock_quantity" value="0" required>
                </div>
            </div>
            <div class="form-group">
                <label>Reorder Level (low-stock alert threshold)</label>
                <input type="number" name="reorder_level" value="20" required>
            </div>
            <button type="submit" class="btn">Save Product</button>
        </form>
    </div>
</div>

<!-- Edit Modal -->
<div class="modal-backdrop" id="editModal">
    <div class="modal-box">
        <button class="modal-close" onclick="document.getElementById('editModal').classList.remove('open')">&times;</button>
        <h2>Edit Product</h2>
        <form method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="product_id" id="edit_product_id">
            <div class="form-group">
                <label>Product Name</label>
                <input type="text" name="product_name" id="edit_product_name" required>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" id="edit_description" rows="2"></textarea>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Category</label>
                    <select name="category_id" id="edit_category_id" required>
                        <?php $categoriesForForm->data_seek(0); while ($c = $categoriesForForm->fetch_assoc()): ?>
                            <option value="<?= $c['category_id'] ?>"><?= htmlspecialchars($c['category_name']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Unit</label>
                    <input type="text" name="unit" id="edit_unit" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Price (₱)</label>
                    <input type="number" step="0.01" name="price" id="edit_price" required>
                </div>
                <div class="form-group">
                    <label>Reorder Level</label>
                    <input type="number" name="reorder_level" id="edit_reorder_level" required>
                </div>
            </div>
            <div class="form-group">
                <label>Status</label>
                <select name="status" id="edit_status">
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>
            <p style="font-size:0.85rem; color:#777; margin-bottom:12px;">Note: Use the "Stock In/Out" page to adjust stock quantity — it keeps a transaction history.</p>
            <button type="submit" class="btn">Update Product</button>
        </form>
    </div>
</div>

<script>
function openEdit(p) {
    document.getElementById('edit_product_id').value = p.product_id;
    document.getElementById('edit_product_name').value = p.product_name;
    document.getElementById('edit_description').value = p.description;
    document.getElementById('edit_category_id').value = p.category_id;
    document.getElementById('edit_unit').value = p.unit;
    document.getElementById('edit_price').value = p.price;
    document.getElementById('edit_reorder_level').value = p.reorder_level;
    document.getElementById('edit_status').value = p.status;
    document.getElementById('editModal').classList.add('open');
}
</script>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
</body>
</html>
