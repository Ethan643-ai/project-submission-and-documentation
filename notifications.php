<?php
session_start();
require_once 'config/database.php';
require_once 'includes/notifications.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$notifications = get_user_notifications($_SESSION['user_id'], 100);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Notifications | FTMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="app-reflect-bg">
    <?php include 'includes/sidebar.php'; ?>

    <main class="main-content">
        <header class="fade-in">
            <h1>My Notifications</h1>
            <p style="color: #666;">All alerts and updates for your account.</p>
        </header>

        <section class="glass fade-in" style="padding: 25px; margin-top: 30px;">
            <?php if (empty($notifications)): ?>
                <p style="text-align: center; color: #666;">No notifications yet.</p>
            <?php else: ?>
                <?php foreach ($notifications as $notification): ?>
                    <div style="padding: 16px 0; border-bottom: 1px solid #eee; <?php echo !$notification['is_read'] ? 'background: rgba(33, 150, 243, 0.06); margin: 0 -10px; padding-left: 10px; padding-right: 10px; border-radius: 10px;' : ''; ?>">
                        <div style="display: flex; justify-content: space-between; gap: 15px; align-items: flex-start;">
                            <div style="flex: 1;">
                                <div style="font-weight: 700; color: var(--primary-color);"><?php echo htmlspecialchars($notification['title']); ?></div>
                                <div style="color: #666; margin-top: 6px; line-height: 1.5;"><?php echo htmlspecialchars($notification['message']); ?></div>
                                <div style="font-size: 0.8rem; color: #999; margin-top: 8px;"><?php echo date('M d, Y H:i', strtotime($notification['created_at'])); ?></div>
                            </div>
                            <?php if (!$notification['is_read']): ?>
                                <button type="button" class="btn glass" onclick="markSingleNotification(<?php echo (int)$notification['id']; ?>)" style="border: 1px solid #ddd;">Mark as read</button>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
    </main>

    <script>
    function markSingleNotification(notificationId) {
        fetch('mark_notification_read.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'notification_id=' + notificationId
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            }
        });
    }
    </script>

    <?php include 'includes/footer.php'; ?>
</body>
</html>
