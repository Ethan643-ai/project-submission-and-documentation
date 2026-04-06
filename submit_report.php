<?php
// submit_report.php
session_start();
require_once 'config/database.php';
require_once 'includes/notifications.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Only farmers can submit reports
if ($_SESSION['role'] !== 'farmer') {
    header('Location: index.php');
    exit();
}

$msg = '';
$status = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $report_title = trim($_POST['report_title'] ?? '');
    $report_text = trim($_POST['report_text'] ?? '');

    if ($report_title && $report_text) {
        // Get farmer_id from user_id
        $farmer_stmt = $pdo->prepare('SELECT id FROM farmers WHERE user_id = ?');
        $farmer_stmt->execute([$_SESSION['user_id']]);
        $farmer = $farmer_stmt->fetch();

        if ($farmer) {
            $stmt = $pdo->prepare('INSERT INTO farmer_reports (farmer_id, report_title, report_text) VALUES (?, ?, ?)');
            if ($stmt->execute([$farmer['id'], $report_title, $report_text])) {
                $report_id = $pdo->lastInsertId();
                notify_new_farmer_report($report_id);
                $msg = 'Report submitted successfully!';
                $status = 'success';
            } else {
                $msg = 'Something went wrong. Please try again.';
                $status = 'error';
            }
        } else {
            $msg = 'Farmer profile not found. Please contact administrator.';
            $status = 'error';
        }
    } else {
        $msg = 'Please fill in all required fields.';
        $status = 'error';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Report | FTMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    <div class="main-content">
        <header>
            <h1>Submit Farmer Report</h1>
            <div class="fade-in">
                <div>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</div>
                <div><a href="logout.php" class="btn btn-secondary">Logout</a></div>
            </div>
        </header>

        <div class="content">
            <?php if ($msg): ?>
                <div class="alert alert-<?php echo $status; ?>">
                    <?php echo htmlspecialchars($msg); ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="form-container">
                <div class="form-group">
                    <label for="report_title">Report Title:</label>
                    <input type="text" id="report_title" name="report_title" required maxlength="255">
                </div>

                <div class="form-group">
                    <label for="report_text">Report Details:</label>
                    <textarea id="report_text" name="report_text" rows="10" required></textarea>
                </div>

                <button type="submit" class="btn btn-primary">Submit Report</button>
            </form>
        </div>
    </div>
    <?php include 'includes/footer.php'; ?>
</body>
</html>