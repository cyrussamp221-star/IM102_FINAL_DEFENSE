<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
requireLogin();

$message = '';
$msgType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'record') {
    $product_id = intval($_POST['product_id']);
    $type = $_POST['type'] === 'OUT' ? 'OUT' : 'IN';
    $quantity = intval($_POST['quantity']);
    $remarks = trim($_POST['remarks']);
    $user_id = $_SESSION['user_id'];

    if ($quantity <= 0) {
        $message = "Quantity must be greater than zero.";
        $msgType = 'danger';
    } else {
        // Check stock for OUT transactions
        $check = $conn->prepare("SELECT stock_quantity, product_name FROM products WHERE product_id=?");
        $check->bind_param("i", $product_id);
        $check->execute();
        $prod = $check->get_result()->fetch_assoc();

        if ($type === 'OUT' && $quantity > $prod['stock_quantity']) {
            $message = "Not enough stock for \"{$prod['product_name']}\". Current stock: {$prod['stock_quantity']}.";
            $msgType = 'danger';
        } else {
            $conn->begin_transaction();
            try {
                $stmt = $conn->prepare("INSERT INTO stock_transactions (product_id, user_id, type, quantity, remarks) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("iisis", $product_id, $user_id, $type, $quantity, $remarks);
                $stmt->execute();

                if ($type === 'IN') {
                    $upd = $conn->prepare("UPDATE products SET stock_quantity = stock_quantity + ? WHERE product_id=?");
                } else {
                    $upd = $conn->prepare("UPDATE products SET stock_quantity = stock_quantity - ? WHERE product_id=?");
                }
                $upd->bind_param("ii", $quantity, $product_id);
                $upd->execute();

                $conn->commit();
                $message = "Stock $type recorded for \"{$prod['product_name']}\".";
            } catch (Exception $e) {
                $conn->rollback();
                $message = "Transaction failed. Please try again.";
                $msgType = 'danger';
            }
        }
    }
}

$products = $conn->query("SELECT product_id, product_name, stock_quantity, unit FROM products WHERE status='active' ORDER BY product_name");
$productsForTable = $conn->query("SELECT product_id, product_name, stock_quantity, unit FROM products WHERE status='active' ORDER BY product_name");

$history = $conn->query("
    SELECT t.*, p.product_name, p.unit, u.full_name
    FROM stock_transactions t
    JOIN products p ON t.product_id = p.product_id
    JOIN users u ON t.user_id = u.user_id
    ORDER BY t.transaction_date DESC
    LIMIT 30
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Stock In/Out — Bakeshop Inventory</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php include 'includes/navbar.php'; ?>

<div class="container">
    <div class="page-header">
        <h1>Stock In / Out</h1>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-<?= $msgType ?>"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <div class="card">
        <h2 style="color:#1a4fa0; margin-bottom:14px;">Record a Transaction</h2>
        <form method="POST">
            <input type="hidden" name="action" value="record">
            <div class="form-row">
                <div class="form-group">
                    <label>Product</label>
                    <select name="product_id" required>
                        <?php while ($p = $products->fetch_assoc()): ?>
                            <option value="<?= $p['product_id'] ?>">
                                <?= htmlspecialchars($p['product_name']) ?> (current: <?= $p['stock_quantity'] ?> <?= htmlspecialchars($p['unit']) ?>)
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Type</label>
                    <select name="type" required>
                        <option value="IN">Stock IN (received / baked)</option>
                        <option value="OUT">Stock OUT (sold / spoiled)</option>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Quantity</label>
                    <input type="number" name="quantity" min="1" required>
                </div>
                <div class="form-group">
                    <label>Remarks (optional)</label>
                    <input type="text" name="remarks" placeholder="e.g. Morning batch, Customer order #12">
                </div>
            </div>
            <button type="submit" class="btn btn-success">Record Transaction</button>
        </form>
    </div>

    <div class="card">
        <h2 style="color:#1a4fa0; margin-bottom:14px;">Transaction History (last 30)</h2>
        <table>
            <thead>
                <tr><th>Date</th><th>Product</th><th>Type</th><th>Qty</th><th>Remarks</th><th>Recorded By</th></tr>
            </thead>
            <tbody>
                <?php if ($history->num_rows === 0): ?>
                    <tr><td colspan="6" style="text-align:center; color:#888; padding:24px;">No transactions yet.</td></tr>
                <?php endif; ?>
                <?php while ($h = $history->fetch_assoc()): ?>
                <tr>
                    <td><?= date('M d, Y g:i A', strtotime($h['transaction_date'])) ?></td>
                    <td><?= htmlspecialchars($h['product_name']) ?></td>
                    <td><span class="badge <?= $h['type'] === 'IN' ? 'badge-success' : 'badge-warning' ?>"><?= $h['type'] ?></span></td>
                    <td><?= $h['quantity'] ?> <?= htmlspecialchars($h['unit']) ?></td>
                    <td><?= htmlspecialchars($h['remarks']) ?></td>
                    <td><?= htmlspecialchars($h['full_name']) ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
</body>
</html>
