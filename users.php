<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
requireAdmin();

$message = '';
$msgType = 'success';

// Add user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    $username = trim($_POST['username']);
    $full_name = trim($_POST['full_name']);
    $password = $_POST['password'];
    $role = $_POST['role'] === 'admin' ? 'admin' : 'staff';

    $check = $conn->prepare("SELECT user_id FROM users WHERE username=?");
    $check->bind_param("s", $username);
    $check->execute();
    if ($check->get_result()->num_rows > 0) {
        $message = "Username already exists.";
        $msgType = 'danger';
    } elseif (strlen($password) < 6) {
        $message = "Password must be at least 6 characters.";
        $msgType = 'danger';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (username, password, full_name, role) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $username, $hash, $full_name, $role);
        $stmt->execute();
        $message = "User created successfully.";
    }
}

// Edit user (role/status, optional password reset)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'edit') {
    $id = intval($_POST['user_id']);
    $full_name = trim($_POST['full_name']);
    $role = $_POST['role'] === 'admin' ? 'admin' : 'staff';
    $status = $_POST['status'] === 'disabled' ? 'disabled' : 'active';
    $newPassword = $_POST['new_password'] ?? '';

    if ($id === intval($_SESSION['user_id']) && $role !== 'admin') {
        $message = "You can't remove your own admin role.";
        $msgType = 'danger';
    } else {
        if ($newPassword !== '') {
            if (strlen($newPassword) < 6) {
                $message = "New password must be at least 6 characters.";
                $msgType = 'danger';
            } else {
                $hash = password_hash($newPassword, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET full_name=?, role=?, status=?, password=? WHERE user_id=?");
                $stmt->bind_param("ssssi", $full_name, $role, $status, $hash, $id);
                $stmt->execute();
                $message = "User updated (password reset).";
            }
        } else {
            $stmt = $conn->prepare("UPDATE users SET full_name=?, role=?, status=? WHERE user_id=?");
            $stmt->bind_param("sssi", $full_name, $role, $status, $id);
            $stmt->execute();
            $message = "User updated successfully.";
        }
    }
}

// Delete user
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    if ($id === intval($_SESSION['user_id'])) {
        $message = "You can't delete your own account.";
        $msgType = 'danger';
    } else {
        $stmt = $conn->prepare("DELETE FROM users WHERE user_id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $message = "User deleted.";
    }
}

$users = $conn->query("SELECT * FROM users ORDER BY role DESC, full_name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Users — Bakeshop Inventory</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php include 'includes/navbar.php'; ?>

<div class="container">
    <div class="page-header">
        <h1>User Management</h1>
        <button class="btn" onclick="document.getElementById('addModal').classList.add('open')">+ Add User</button>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-<?= $msgType ?>"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <div class="card">
        <table>
            <thead>
                <tr><th>Full Name</th><th>Username</th><th>Role</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php while ($u = $users->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($u['full_name']) ?></td>
                    <td><?= htmlspecialchars($u['username']) ?></td>
                    <td><span class="badge <?= $u['role'] === 'admin' ? 'badge-info' : 'badge-success' ?>"><?= ucfirst($u['role']) ?></span></td>
                    <td><span class="badge <?= $u['status'] === 'active' ? 'badge-success' : 'badge-danger' ?>"><?= ucfirst($u['status']) ?></span></td>
                    <td>
                        <button class="btn btn-sm" onclick='openEdit(<?= json_encode($u) ?>)'>Edit</button>
                        <?php if ($u['user_id'] != $_SESSION['user_id']): ?>
                        <a href="users.php?delete=<?= $u['user_id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this user?')">Delete</a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add Modal -->
<div class="modal-backdrop" id="addModal">
    <div class="modal-box">
        <button class="modal-close" onclick="document.getElementById('addModal').classList.remove('open')">&times;</button>
        <h2>Add User</h2>
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="full_name" required>
            </div>
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" required>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required minlength="6">
            </div>
            <div class="form-group">
                <label>Role</label>
                <select name="role">
                    <option value="staff">Staff</option>
                    <option value="admin">Admin</option>
                </select>
            </div>
            <button type="submit" class="btn">Create User</button>
        </form>
    </div>
</div>

<!-- Edit Modal -->
<div class="modal-backdrop" id="editModal">
    <div class="modal-box">
        <button class="modal-close" onclick="document.getElementById('editModal').classList.remove('open')">&times;</button>
        <h2>Edit User</h2>
        <form method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="user_id" id="edit_user_id">
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="full_name" id="edit_full_name" required>
            </div>
            <div class="form-group">
                <label>Role</label>
                <select name="role" id="edit_role">
                    <option value="staff">Staff</option>
                    <option value="admin">Admin</option>
                </select>
            </div>
            <div class="form-group">
                <label>Status</label>
                <select name="status" id="edit_status">
                    <option value="active">Active</option>
                    <option value="disabled">Disabled</option>
                </select>
            </div>
            <div class="form-group">
                <label>Reset Password (leave blank to keep current)</label>
                <input type="password" name="new_password" minlength="6" placeholder="New password (optional)">
            </div>
            <button type="submit" class="btn">Update User</button>
        </form>
    </div>
</div>

<script>
function openEdit(u) {
    document.getElementById('edit_user_id').value = u.user_id;
    document.getElementById('edit_full_name').value = u.full_name;
    document.getElementById('edit_role').value = u.role;
    document.getElementById('edit_status').value = u.status;
    document.getElementById('editModal').classList.add('open');
}
</script>

<?php include 'includes/footer.php'; ?>
</body>
</html>
