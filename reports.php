<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
requireLogin();

$totalProducts = $conn->query("SELECT COUNT(*) total FROM products")->fetch_assoc()['total'];
$totalCategories = $conn->query("SELECT COUNT(*) total FROM categories")->fetch_assoc()['total'];
$totalStock = $conn->query("SELECT SUM(stock_quantity) total FROM products")->fetch_assoc()['total'];

$inventory = $conn->query("
SELECT
    p.product_name,
    c.category_name,
    p.stock_quantity,
    p.reorder_level,
    p.unit,
    p.price
FROM products p
LEFT JOIN categories c
ON p.category_id = c.category_id
ORDER BY p.product_name
");

$lowStock = $conn->query("
SELECT product_name, stock_quantity, reorder_level
FROM products
WHERE stock_quantity <= reorder_level
");
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Inventory Reports</title>
<link rel="stylesheet" href="assets/css/style.css">



</head>
<body>

<?php include 'includes/navbar.php'; ?>

<div class="container">

<h1>Inventory Report</h1>



<div class="stats-grid">

<div class="stat-card">
<h3>Total Products</h3>
<div class="value"><?= $totalProducts ?></div>
</div>

<div class="stat-card">
<h3>Total Categories</h3>
<div class="value"><?= $totalCategories ?></div>
</div>

<div class="stat-card">
<h3>Total Stock</h3>
<div class="value"><?= $totalStock ?></div>
</div>

</div>

<br>

<div class="card">
<h2>Inventory List</h2>

<table>

<thead>
<tr>
<th>Product</th>
<th>Category</th>
<th>Stock</th>
<th>Unit</th>
<th>Price</th>
</tr>
</thead>

<tbody>

<?php while($row = $inventory->fetch_assoc()): ?>

<tr <?= ($row['stock_quantity'] <= $row['reorder_level']) ? 'style="background:#ffe5e5;"' : ''; ?>>

    <td><?= htmlspecialchars($row['product_name']) ?></td>

    <td><?= htmlspecialchars($row['category_name']) ?></td>

    <td>
        <?php if($row['stock_quantity'] <= $row['reorder_level']) { ?>
            <span style="
                background:#dc3545;
                color:white;
                padding:5px 12px;
                border-radius:5px;
                font-weight:bold;">
                <?= $row['stock_quantity']; ?> (LOW STOCK)
            </span>
        <?php } else { ?>
            <span style="
                background:#198754;
                color:white;
                padding:5px 12px;
                border-radius:5px;
                font-weight:bold;">
                <?= $row['stock_quantity']; ?>
            </span>
        <?php } ?>
    </td>

    <td><?= htmlspecialchars($row['unit']) ?></td>

    <td>₱<?= number_format($row['price'],2) ?></td>

</tr>

<?php endwhile; ?>

</tbody>

</table>

</div>

<br>

<div class="card">

<h2>Low Stock Report</h2>

<table>

<thead>
<tr>
<th>Product</th>
<th>Current Stock</th>
<th>Reorder Level</th>
</tr>
</thead>

<tbody>

<?php while($row=$lowStock->fetch_assoc()): ?>

<tr>
<td><?= htmlspecialchars($row['product_name']) ?></td>
<td><?= $row['stock_quantity'] ?></td>
<td><?= $row['reorder_level'] ?></td>
</tr>

<?php endwhile; ?>

</tbody>

</table>

</div>

</div>

</body>
</html>