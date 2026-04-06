<?php
// notifications_admin.php
session_start();
require_once 'config/database.php';
require_once 'includes/notifications.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit();
}

// Handle manual notification triggers
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    switch ($action) {
        case 'upcoming_trainings':
            notify_upcoming_trainings();
            $message = 'Upcoming training notifications sent!';
            break;
        case 'overdue_followups':
            notify_overdue_followups();
            $message = 'Overdue follow-up notifications sent!';
            break;
        case 'low_adoption':
            notify_low_adoption_rates();
            $message = 'Low adoption rate notifications sent!';
            break;
        case 'test_notification':
            notify_test_notification($_SESSION['user_id']);
            $message = 'Test notification sent to your account!';
            break;
        case 'clear_old':
            // Clear notifications older than 30 days
            $stmt = $pdo->prepare('DELETE FROM notifications WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)');
            $stmt->execute();
            $message = 'Old notifications cleared!';
            break;
    }
}

// Get notification statistics
$total_notifications = $pdo->query('SELECT COUNT(*) FROM notifications')->fetchColumn();
$unread_notifications = $pdo->query('SELECT COUNT(*) FROM notifications WHERE is_read = FALSE')->fetchColumn();
$notifications_today = $pdo->query('SELECT COUNT(*) FROM notifications WHERE DATE(created_at) = CURDATE()')->fetchColumn();

// Get notifications by type
$type_stats = $pdo->query('
    SELECT type, COUNT(*) as count
    FROM notifications
    GROUP BY type
    ORDER BY count DESC
')->fetchAll();

// Get recent notifications
$recent_notifications = $pdo->query('
    SELECT n.*, u.full_name as user_name
    FROM notifications n
    JOIN users u ON n.user_id = u.id
    ORDER BY n.created_at DESC
    LIMIT 20
')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications Admin | FTMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>

    <main class="main-content">
        <header class="fade-in">
            <h1>Notifications Management</h1>
            <p style="color: #666;">Monitor and manage system notifications</p>
        </header>

        <?php if (isset($message)): ?>
        <div class="alert alert-success fade-in">
            <?php echo htmlspecialchars($message); ?>
        </div>
        <?php endif; ?>

        <section class="card-grid fade-in">
            <div class="stat-card glass">
                <div class="value"><?php echo $total_notifications; ?></div>
                <div class="label">Total Notifications</div>
            </div>
            <div class="stat-card glass">
                <div class="value"><?php echo $unread_notifications; ?></div>
                <div class="label">Unread Notifications</div>
            </div>
            <div class="stat-card glass">
                <div class="value"><?php echo $notifications_today; ?></div>
                <div class="label">Notifications Today</div>
            </div>
            <div class="stat-card glass">
                <div class="value"><?php echo round($unread_notifications / max($total_notifications, 1) * 100); ?>%</div>
                <div class="label">Unread Rate</div>
            </div>
        </section>

        <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 30px; margin-top: 30px;">
            <section class="glass fade-in" style="padding: 25px;">
                <h2>Manual Actions</h2>
                <form method="POST" style="display: flex; flex-direction: column; gap: 15px;">
                    <button type="submit" name="action" value="upcoming_trainings" class="btn btn-primary">
                        Send Upcoming Training Reminders
                    </button>
                    <button type="submit" name="action" value="overdue_followups" class="btn btn-warning">
                        Send Overdue Follow-up Alerts
                    </button>
                    <button type="submit" name="action" value="low_adoption" class="btn btn-danger">
                        Send Low Adoption Rate Alerts
                    </button>
                    <button type="submit" name="action" value="test_notification" class="btn btn-primary">
                        Send Test Notification
                    </button>
                    <button type="submit" name="action" value="clear_old" class="btn btn-secondary" onclick="return confirm('Are you sure you want to clear old notifications?')">
                        Clear Notifications Older Than 30 Days
                    </button>
                </form>

                <div style="margin-top: 30px;">
                    <h3>Notification Types</h3>
                    <table>
                        <thead>
                            <tr>
                                <th>Type</th>
                                <th>Count</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($type_stats as $stat): ?>
                            <tr>
                                <td><?php echo ucfirst($stat['type']); ?></td>
                                <td><?php echo $stat['count']; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="glass fade-in" style="padding: 25px;">
                <h2>Recent Notifications</h2>
                <div style="max-height: 500px; overflow-y: auto;">
                    <?php if (empty($recent_notifications)): ?>
                        <p style="text-align: center; color: #666;">No notifications found.</p>
                    <?php else: ?>
                        <?php foreach ($recent_notifications as $notification): ?>
                            <div style="border-bottom: 1px solid #eee; padding: 15px 0;">
                                <div style="display: flex; justify-content: space-between; align-items: start;">
                                    <div style="flex: 1;">
                                        <strong><?php echo htmlspecialchars($notification['title']); ?></strong>
                                        <div style="color: #666; font-size: 0.9rem; margin: 5px 0;">
                                            <?php echo htmlspecialchars($notification['message']); ?>
                                        </div>
                                        <small style="color: #999;">
                                            To: <?php echo htmlspecialchars($notification['user_name']); ?> |
                                            <?php echo date('M d, Y H:i', strtotime($notification['created_at'])); ?> |
                                            <span style="color: <?php echo $notification['is_read'] ? '#4caf50' : '#ff9800'; ?>">
                                                <?php echo $notification['is_read'] ? 'Read' : 'Unread'; ?>
                                            </span>
                                        </small>
                                    </div>
                                    <div style="margin-left: 15px;">
                                        <span style="background: <?php
                                            switch($notification['type']) {
                                                case 'success': echo '#4caf50'; break;
                                                case 'warning': echo '#ff9800'; break;
                                                case 'error': echo '#f44336'; break;
                                                default: echo '#2196f3';
                                            }
                                        ?>; color: white; padding: 4px 8px; border-radius: 4px; font-size: 0.8rem;">
                                            <?php echo ucfirst($notification['type']); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>
</body>
</html>
