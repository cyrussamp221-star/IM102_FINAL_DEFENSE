<?php
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<link rel="stylesheet" href="assets/css/style.css">
<nav class="navbar">
    <div class="navbar-brand">
        <span class="navbar-logo">🍞</span>
        <span> A&N Bakeshop Inventory</span>
    </div>
    <ul class="navbar-links">
        <li><a href="dashboard.php" class="<?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">Dashboard</a></li>
        <li><a href="products.php" class="<?= $currentPage === 'products.php' ? 'active' : '' ?>">Products</a></li>
        <li><a href="categories.php" class="<?= $currentPage === 'categories.php' ? 'active' : '' ?>">Categories</a></li>
        <li><a href="stock.php" class="<?= $currentPage === 'stock.php' ? 'active' : '' ?>">Stock In/Out</a></li>
        <li>
    <a href="reports.php">Reports</a>
</li>
        <?php if (isAdmin()): ?>
        <li><a href="users.php" class="<?= $currentPage === 'users.php' ? 'active' : '' ?>">Users</a></li>
        <?php endif; ?>
    </ul>
    <div class="navbar-user">
        <span class="navbar-username">👤 <?= htmlspecialchars($_SESSION['full_name']) ?> <small>(<?= htmlspecialchars($_SESSION['role']) ?>)</small></span>
        <a href="logout.php" class="btn-logout">Logout</a>
    </div>
</nav>
