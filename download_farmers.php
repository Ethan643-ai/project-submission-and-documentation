<?php
// admin_users.php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: dashboard.php');
    exit();
}

$msg = '';

// Delete User
if (isset($_GET['delete_id']) && $_SESSION['role'] === 'admin') {
    $delete_id = filter_input(INPUT_GET, 'delete_id', FILTER_VALIDATE_INT);
    if ($delete_id && $delete_id !== $_SESSION['user_id']) {
        $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
        if ($stmt->execute([$delete_id])) {
            $msg = "User deleted successfully.";
        } else {
            $msg = "Error deleting user.";
        }
    } elseif ($delete_id === (int)$_SESSION['user_id']) {
        $msg = "You cannot delete your own account.";
    }
}

// Fetch Users
$users = $pdo->query('SELECT id, username, full_name, role, created_at FROM users ORDER BY created_at DESC')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management | FTMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>

    <main class="main-content">
        <header class="fade-in" style="display: flex; justify-content: space-between; align-items: flex-end;">
            <div>
                <h1>User Management</h1>
                <p style="color: #666;">View and manage active users.</p>
            </div>
        </header>

        <?php if ($msg): ?>
            <div class="fade-in" style="margin-top: 20px; padding: 15px; background: #e8f5e9; border: 1px solid var(--primary-color); color: var(--primary-color); border-radius: 8px;">
                <?php echo $msg; ?>
            </div>
        <?php endif; ?>


        <div style="margin-top: 30px;">
            <section class="glass fade-in" style="padding: 25px;">
                <h3>System Users</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Username</th>
                            <th>Role</th>
                            <th>Registration Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($u['full_name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($u['username']); ?></td>
                                <td><span style="background: #e0e0e0; padding: 4px 10px; border-radius: 20px; font-size: 0.8rem;"><?php echo strtoupper($u['role']); ?></span></td>
                                <td><?php echo date('M d, Y', strtotime($u['created_at'])); ?></td>
                                <td>
                                    <?php if ($u['id'] !== $_SESSION['user_id']): ?>
                                        <a href="?delete_id=<?php echo $u['id']; ?>" onclick="return confirm('Are you sure you want to delete this user?');" style="color: #d32f2f; font-weight: 600; text-decoration: none;">Delete</a>
                                    <?php else: ?>
                                        <span style="color: #999; font-size: 0.9rem;">(Current User)</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </section>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>
</body>
</html>
