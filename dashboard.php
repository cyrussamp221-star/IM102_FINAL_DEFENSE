<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
requireLogin();

$totalProducts = $conn->query("SELECT COUNT(*) c FROM products WHERE status='active'")->fetch_assoc()['c'];
$totalCategories = $conn->query("SELECT COUNT(*) c FROM categories")->fetch_assoc()['c'];
$totalStock = $conn->query("SELECT COALESCE(SUM(stock_quantity),0) s FROM products WHERE status='active'")->fetch_assoc()['s'];
$lowStockCount = $conn->query("SELECT COUNT(*) c FROM products WHERE stock_quantity <= reorder_level AND status='active'")->fetch_assoc()['c'];

$lowStockItems = $conn->query("
    SELECT p.product_name, p.stock_quantity, p.reorder_level, p.unit, c.category_name
    FROM products p LEFT JOIN categories c ON p.category_id = c.category_id
    WHERE p.stock_quantity <= p.reorder_level AND p.status='active'
    ORDER BY p.stock_quantity ASC
");

$recentTx = $conn->query("
    SELECT t.type, t.quantity, t.transaction_date, p.product_name, u.full_name
    FROM stock_transactions t
    JOIN products p ON t.product_id = p.product_id
    JOIN users u ON t.user_id = u.user_id
    ORDER BY t.transaction_date DESC LIMIT 8
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Dashboard — A&N Bakeshop Inventory</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php include 'includes/navbar.php'; ?>

<div class="container">
    <?php if (isset($_GET['error']) && $_GET['error'] === 'access_denied'): ?>
        <div class="alert alert-danger">You don't have permission to access that page.</div>
    <?php endif; ?>

    <div class="page-header">
        <h1>Dashboard</h1>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <h3>Total Products</h3>
            <div class="value"><?= $totalProducts ?></div>
        </div>
        <div class="stat-card">
            <h3>Categories</h3>
            <div class="value"><?= $totalCategories ?></div>
        </div>
        <div class="stat-card">
            <h3>Total Stock (units)</h3>
            <div class="value"><?= $totalStock ?></div>
        </div>
        <div class="stat-card <?= $lowStockCount > 0 ? 'danger' : '' ?>">
            <h3>Low Stock Alerts</h3>
            <div class="value"><?= $lowStockCount ?></div>
        </div>
    </div>

    <div class="card">
        <h2 style="color:#1a4fa0; margin-bottom:14px;">⚠️ Low Stock Items</h2>
        <?php if ($lowStockItems->num_rows === 0): ?>
            <p style="color:#666;">All products are sufficiently stocked. 🎉</p>
        <?php else: ?>
        <table>
            <thead>
                <tr><th>Product</th><th>Category</th><th>Stock</th><th>Reorder Level</th></tr>
            </thead>
            <tbody>
                <?php while ($row = $lowStockItems->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($row['product_name']) ?></td>
                    <td><?= htmlspecialchars($row['category_name']) ?></td>
                    <td><span class="badge badge-danger"><?= $row['stock_quantity'] ?> <?= htmlspecialchars($row['unit']) ?></span></td>
                    <td><?= $row['reorder_level'] ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2 style="color:#1a4fa0; margin-bottom:14px;">🕒 Recent Stock Activity</h2>
        <?php if ($recentTx->num_rows === 0): ?>
            <p style="color:#666;">No stock transactions recorded yet.</p>
        <?php else: ?>
        <table>
            <thead>
                <tr><th>Date</th><th>Product</th><th>Type</th><th>Qty</th><th>By</th></tr>
            </thead>
            <tbody>
                <?php while ($row = $recentTx->fetch_assoc()): ?>
                <tr>
                    <td><?= date('M d, Y g:i A', strtotime($row['transaction_date'])) ?></td>
                    <td><?= htmlspecialchars($row['product_name']) ?></td>
                    <td><span class="badge <?= $row['type'] === 'IN' ? 'badge-success' : 'badge-warning' ?>"><?= $row['type'] ?></span></td>
                    <td><?= $row['quantity'] ?></td>
                    <td><?= htmlspecialchars($row['full_name']) ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
</body>
</html>
