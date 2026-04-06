<?php
// farmer_dashboard.php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

if ($_SESSION['role'] !== 'farmer') {
    header('Location: index.php');
    exit();
}

// Get farmer details
$farmer_stmt = $pdo->prepare('SELECT * FROM farmers WHERE user_id = ?');
$farmer_stmt->execute([$_SESSION['user_id']]);
$farmer = $farmer_stmt->fetch();

if (!$farmer) {
    // Farmer profile not found
    header('Location: index.php');
    exit();
}

// Get farmer's trainings
$trainings_stmt = $pdo->prepare('
    SELECT t.*, e.enrollment_date
    FROM trainings t
    JOIN enrollment e ON t.id = e.training_id
    WHERE e.farmer_id = ?
    ORDER BY t.start_date DESC
');
$trainings_stmt->execute([$farmer['id']]);
$trainings = $trainings_stmt->fetchAll();

// Get recent followups
$followups_stmt = $pdo->prepare('
    SELECT f.*, u.full_name as staff_name
    FROM followups f
    JOIN users u ON f.staff_id = u.id
    WHERE f.farmer_id = ?
    ORDER BY f.visit_date DESC
    LIMIT 5
');
$followups_stmt->execute([$farmer['id']]);
$followups = $followups_stmt->fetchAll();

// Get farmer's reports
$reports_stmt = $pdo->prepare('
    SELECT * FROM farmer_reports
    WHERE farmer_id = ?
    ORDER BY submitted_at DESC
    LIMIT 5
');
$reports_stmt->execute([$farmer['id']]);
$reports = $reports_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Farmer Dashboard | FTMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>

    <main class="main-content">
        <header class="fade-in">
            <h1>Welcome, <?php echo htmlspecialchars($farmer['name']); ?>!</h1>
            <p style="color: #666;">Your Training Progress and Activities</p>
        </header>

        <section class="card-grid fade-in">
            <div class="stat-card glass">
                <div class="value"><?php echo count($trainings); ?></div>
                <div class="label">Enrolled Programs</div>
            </div>
            <div class="stat-card glass">
                <div class="value"><?php echo count($followups); ?></div>
                <div class="label">Follow-up Visits</div>
            </div>
            <div class="stat-card glass">
                <div class="value"><?php echo count($reports); ?></div>
                <div class="label">Reports Submitted</div>
            </div>
            <a href="submit_report.php" style="text-decoration: none; color: inherit;">
                <div class="stat-card glass" style="cursor: pointer;">
                    <div class="value">+</div>
                    <div class="label">Submit New Report</div>
                </div>
            </a>
        </section>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-top: 30px;">
            <!-- My Trainings -->
            <section class="glass fade-in" style="padding: 25px;">
                <h2>My Training Programs</h2>
                <?php if (empty($trainings)): ?>
                    <p style="text-align: center; color: #666;">No training programs enrolled yet.</p>
                <?php else: ?>
                    <div style="max-height: 300px; overflow-y: auto;">
                        <?php foreach ($trainings as $training): ?>
                            <div style="border-bottom: 1px solid #eee; padding: 15px 0;">
                                <h3 style="margin: 0; color: var(--primary-color);"><?php echo htmlspecialchars($training['title']); ?></h3>
                                <p style="margin: 5px 0; color: #666;"><?php echo htmlspecialchars($training['description']); ?></p>
                                <small>Enrolled: <?php echo date('M d, Y', strtotime($training['enrollment_date'])); ?> | 
                                Duration: <?php echo date('M d', strtotime($training['start_date'])); ?> - <?php echo date('M d, Y', strtotime($training['end_date'])); ?></small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <!-- Recent Follow-ups -->
            <section class="glass fade-in" style="padding: 25px;">
                <h2>Recent Follow-up Visits</h2>
                <?php if (empty($followups)): ?>
                    <p style="text-align: center; color: #666;">No follow-up visits recorded yet.</p>
                <?php else: ?>
                    <div style="max-height: 300px; overflow-y: auto;">
                        <?php foreach ($followups as $followup): ?>
                            <div style="border-bottom: 1px solid #eee; padding: 15px 0;">
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <strong><?php echo htmlspecialchars($followup['staff_name']); ?></strong>
                                    <small><?php echo date('M d, Y', strtotime($followup['visit_date'])); ?></small>
                                </div>
                                <p style="margin: 5px 0; color: #666;"><?php echo htmlspecialchars(substr($followup['notes'], 0, 100)) . (strlen($followup['notes']) > 100 ? '...' : ''); ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </div>

        <!-- My Reports -->
        <section class="glass fade-in" style="padding: 25px; margin-top: 30px;">
            <h2>My Submitted Reports</h2>
            <?php if (empty($reports)): ?>
                <p style="text-align: center; color: #666;">No reports submitted yet. <a href="submit_report.php">Submit your first report</a></p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Submitted Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reports as $report): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($report['report_title']); ?></td>
                                <td><?php echo date('M d, Y H:i', strtotime($report['submitted_at'])); ?></td>
                                <td><span style="color: var(--primary-color);">Submitted</span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <div style="margin-top: 20px; text-align: center;">
                    <a href="submit_report.php" class="btn btn-primary">Submit New Report</a>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <?php include 'includes/footer.php'; ?>
</body>
</html>