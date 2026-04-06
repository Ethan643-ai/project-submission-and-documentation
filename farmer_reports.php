<?php
// farmer_reports.php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit();
}

// Fetch all farmer reports with farmer details
$reports_stmt = $pdo->prepare('
    SELECT fr.*, f.name as farmer_name, f.location, u.full_name as submitted_by
    FROM farmer_reports fr
    JOIN farmers f ON fr.farmer_id = f.id
    LEFT JOIN users u ON f.user_id = u.id
    ORDER BY fr.submitted_at DESC
');
$reports_stmt->execute();
$reports = $reports_stmt->fetchAll();

// Get report statistics
$total_reports = count($reports);
$reports_this_month = $pdo->query('
    SELECT COUNT(*) FROM farmer_reports 
    WHERE MONTH(submitted_at) = MONTH(CURRENT_DATE) 
    AND YEAR(submitted_at) = YEAR(CURRENT_DATE)
')->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Farmer Reports | FTMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>

    <main class="main-content">
        <header class="fade-in">
            <h1>Farmer Reports</h1>
            <p style="color: #666;">Review and manage farmer-submitted reports</p>
        </header>

        <section class="card-grid fade-in">
            <div class="stat-card glass">
                <div class="value"><?php echo $total_reports; ?></div>
                <div class="label">Total Reports</div>
            </div>
            <div class="stat-card glass">
                <div class="value"><?php echo $reports_this_month; ?></div>
                <div class="label">Reports This Month</div>
            </div>
            <div class="stat-card glass">
                <div class="value"><?php echo $total_reports > 0 ? round($reports_this_month / $total_reports * 100) : 0; ?>%</div>
                <div class="label">Monthly Activity</div>
            </div>
        </section>

        <section class="glass fade-in" style="padding: 25px;">
            <h2>All Farmer Reports</h2>
            <?php if (empty($reports)): ?>
                <p style="text-align: center; color: #666;">No reports have been submitted yet.</p>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>Farmer</th>
                                <th>Location</th>
                                <th>Report Title</th>
                                <th>Submitted Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reports as $report): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($report['farmer_name']); ?></td>
                                    <td><?php echo htmlspecialchars($report['location']); ?></td>
                                    <td><?php echo htmlspecialchars($report['report_title']); ?></td>
                                    <td><?php echo date('M d, Y H:i', strtotime($report['submitted_at'])); ?></td>
                                    <td>
                                        <button class="btn btn-secondary" onclick="viewReport(<?php echo $report['id']; ?>, '<?php echo addslashes($report['report_title']); ?>', '<?php echo addslashes($report['report_text']); ?>')">View</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <!-- Modal for viewing report details -->
    <div id="reportModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000;">
        <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 30px; border-radius: 8px; max-width: 600px; width: 90%; max-height: 80%; overflow-y: auto;">
            <h3 id="modalTitle"></h3>
            <div id="modalContent" style="margin-top: 20px; white-space: pre-wrap;"></div>
            <div style="margin-top: 20px; text-align: right;">
                <button class="btn btn-secondary" onclick="closeModal()">Close</button>
            </div>
        </div>
    </div>

    <script>
        function viewReport(id, title, content) {
            document.getElementById('modalTitle').textContent = title;
            document.getElementById('modalContent').textContent = content;
            document.getElementById('reportModal').style.display = 'block';
        }

        function closeModal() {
            document.getElementById('reportModal').style.display = 'none';
        }

        // Close modal when clicking outside
        document.getElementById('reportModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });
    </script>

    <?php include 'includes/footer.php'; ?>
</body>
</html>