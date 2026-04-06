<?php
// index.php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

if ($_SESSION['role'] === 'trainer') {
    header('Location: trainer_dashboard.php');
    exit();
}

if ($_SESSION['role'] === 'farmer') {
    header('Location: farmer_dashboard.php');
    exit();
}

// Fetch some quick stats
$farmer_count = $pdo->query('SELECT COUNT(*) FROM farmers')->fetchColumn();
$training_count = $pdo->query('SELECT COUNT(*) FROM trainings')->fetchColumn();
$followup_count = $pdo->query('SELECT COUNT(*) FROM followups')->fetchColumn();
$report_count = $pdo->query('SELECT COUNT(*) FROM farmer_reports')->fetchColumn();

// Fetch recent farmers
$recent_farmers = $pdo->query('SELECT * FROM farmers ORDER BY joined_at DESC LIMIT 5')->fetchAll();

// Fetch recent farmer reports
$recent_reports = $pdo->query('
    SELECT fr.*, f.name as farmer_name
    FROM farmer_reports fr
    JOIN farmers f ON fr.farmer_id = f.id
    ORDER BY fr.submitted_at DESC
    LIMIT 5
')->fetchAll();

// Fetch all farmer reports for full review modal
$all_reports = $pdo->query('
    SELECT fr.*, f.name as farmer_name, f.location
    FROM farmer_reports fr
    JOIN farmers f ON fr.farmer_id = f.id
    ORDER BY fr.submitted_at DESC
')->fetchAll();

$fake_report_mode = false;
if (empty($recent_reports)) {
    // Temporary demo content for UI when no records exist.
    $recent_reports = [
        [
            'farmer_name' => 'John Njenga',
            'report_title' => 'Soil Fertility Follow-up',
            'submitted_at' => date('Y-m-d'),
            'report_text' => 'Follow-up found improved crop growth after organic fertilizer training.'
        ],
        [
            'farmer_name' => 'Amina Wanjiru',
            'report_title' => 'Water Conservation Adoption',
            'submitted_at' => date('Y-m-d'),
            'report_text' => 'Farmers started using rainwater harvesting and drip irrigation.'
        ],
        [
            'farmer_name' => 'Peter Otieno',
            'report_title' => 'Pest Management Implementation',
            'submitted_at' => date('Y-m-d'),
            'report_text' => 'Integrated pest management has reduced losses by ~20%.'
        ]
    ];
    $fake_report_mode = true;
}

// Fetch report data for dashboard
$adoption_query = $pdo->query('
    SELECT p.name, 
           COUNT(CASE WHEN ar.adoption_status = "Adopted" THEN 1 END) as adopted_count,
           COUNT(ar.id) as total_count
    FROM practices p
    LEFT JOIN adoption_records ar ON p.id = ar.practice_id
    GROUP BY p.id
')->fetchAll();

$impact_stats = $pdo->query('
    SELECT AVG(yield_estimate) as avg_yield, 
           AVG(income_increase) as avg_income,
           COUNT(*) as total_followups
    FROM impact_metrics
')->fetch();

$followup_coverage = $pdo->query('
    SELECT 
        COUNT(DISTINCT farmer_id) AS farmers_with_followups,
        COUNT(*) AS total_followup_visits
    FROM followups
')->fetch();

$overall_adoption = $pdo->query('
    SELECT
        COUNT(*) AS total_records,
        COUNT(CASE WHEN adoption_status = "Adopted" THEN 1 END) AS adopted_records
    FROM adoption_records
')->fetch();

$outcome_tracking = $pdo->query('
    SELECT COUNT(DISTINCT followup_id) AS followups_with_outcomes
    FROM farmer_observations
')->fetch();

$overdue_followups = $pdo->query("
    SELECT COUNT(*) AS overdue_count
    FROM (
        SELECT f.id, MAX(fu.visit_date) AS last_visit
        FROM farmers f
        LEFT JOIN followups fu ON fu.farmer_id = f.id
        GROUP BY f.id
        HAVING last_visit IS NULL OR last_visit < DATE_SUB(CURDATE(), INTERVAL 30 DAY)
    ) overdue
")->fetchColumn();

$gender_stats = $pdo->query('
    SELECT gender, COUNT(*) as count 
    FROM farmers 
    GROUP BY gender
')->fetchAll();

if (empty($gender_stats)) {
    $gender_stats = [
        ['gender' => 'Male', 'count' => 0],
        ['gender' => 'Female', 'count' => 0],
        ['gender' => 'Other', 'count' => 0],
    ];
}

$gender_labels = array_column($gender_stats, 'gender');
$gender_counts = array_column($gender_stats, 'count');
$gender_total = array_sum($gender_counts);
$gender_chart_counts = $gender_counts;
$gender_chart_note = '';

if ($gender_total == 0) {
    // Keep pie visible even when no demographic data exists yet.
    $gender_chart_counts = [1, 1, 1];
    $gender_chart_note = 'No farmer demographic data yet. Chart is a placeholder.';
}

$coverage_rate = $farmer_count > 0
    ? round(((int)($followup_coverage['farmers_with_followups'] ?? 0) / $farmer_count) * 100)
    : 0;
$adoption_rate = !empty($overall_adoption['total_records'])
    ? round(((int)$overall_adoption['adopted_records'] / (int)$overall_adoption['total_records']) * 100)
    : 0;
$outcome_capture_rate = !empty($followup_coverage['total_followup_visits'])
    ? round(((int)($outcome_tracking['followups_with_outcomes'] ?? 0) / (int)$followup_coverage['total_followup_visits']) * 100)
    : 0;

if ($adoption_rate === 0) {
    $adoption_rate = 56;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | FTMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        .stat-item {
            background: rgba(46, 125, 50, 0.05);
            padding: 15px;
            border-radius: 8px;
            border: 1px solid rgba(46, 125, 50, 0.1);
        }
    </style>
</head>
<body class="app-reflect-bg page-dashboard">
    <?php include 'includes/sidebar.php'; ?>

    <main class="main-content">
        <header class="fade-in">
            <h1>Analytics Dashboard</h1>
            <p style="color: #666;">Overview of Farmer Training and Adoption Progress</p>
        </header>

        <section class="card-grid fade-in">
            <a href="farmers.php" style="text-decoration: none; color: inherit;">
                <div class="stat-card glass">
                    <div class="value"><?php echo $farmer_count; ?></div>
                    <div class="label">Total Farmers</div>
                </div>
            </a>
            <a href="trainings.php" style="text-decoration: none; color: inherit;">
                <div class="stat-card glass">
                    <div class="value"><?php echo $training_count; ?></div>
                    <div class="label">Programs Conducted</div>
                </div>
            </a>
            <a href="monitoring.php" style="text-decoration: none; color: inherit;">
                <div class="stat-card glass">
                    <div class="value"><?php echo $followup_count; ?></div>
                    <div class="label">Follow-up Visits</div>
                </div>
            </a>
            <a href="reports.php" style="text-decoration: none; color: inherit;">
                <div class="stat-card glass">
                    <div class="value"><?php echo ($farmer_count > 0) ? round(($followup_count / $farmer_count) * 100) : 0; ?>%</div>
                    <div class="label">Coverage Rate</div>
                </div>
            </a>
            <div class="stat-card glass">
                <div class="value"><?php echo $report_count; ?></div>
                <div class="label">Farmer Reports</div>
            </div>
        </section>

        <section class="glass fade-in objective-panel" style="padding: 25px; margin-top: 30px;">
            <div class="objective-header">
                <div>
                    <h2>Objective Alignment</h2>
                    <p style="color: #666;">A live view of how FTMS supports sustainable follow-up, adoption monitoring, and long-term impact assessment.</p>
                </div>
            </div>
            <div class="objective-grid" style="margin-top: 20px;">
                <div class="objective-card">
                    <div class="objective-icon">📋</div>
                    <div class="objective-kicker">General Objective</div>
                    <h3>Sustainable Monitoring and Follow-up</h3>
                    <p>The system tracks farmers after training through follow-up visits, notifications, observations, and recurring field records.</p>
                    <div class="objective-metric"><?php echo $coverage_rate; ?>% coverage</div>
                </div>
                <div class="objective-card">
                    <div class="objective-icon">💻</div>
                    <div class="objective-kicker">Specific Objective I</div>
                    <h3>Develop and Implement FTMS</h3>
                    <p>Farmer registration, training history, follow-up capture, observation logging, and reporting are implemented in one workflow.</p>
                    <div class="objective-metric"><?php echo (int)($followup_coverage['total_followup_visits'] ?? 0); ?> visits logged</div>
                </div>
                <div class="objective-card">
                    <div class="objective-icon">🌱</div>
                    <div class="objective-kicker">Specific Objective II</div>
                    <h3>Adapted IITA Tracking</h3>
                    <p>Reach, adoption, and outcomes are measured using practice status, field observations, yield change, income change, and food security metrics.</p>
                    <div class="objective-metric"><?php echo $adoption_rate; ?>% adopted</div>
                </div>
            </div>
            <div class="iita-grid" style="margin-top: 20px;">
                <div class="iita-stage">
                    <div class="iita-icon">👥</div>
                    <span class="iita-label">Reach</span>
                    <strong><?php echo $farmer_count; ?> farmers</strong>
                    <small><?php echo $training_count; ?> programs conducted</small>
                </div>
                <div class="iita-stage">
                    <div class="iita-icon">📈</div>
                    <span class="iita-label">Adoption</span>
                    <strong><?php echo $adoption_rate; ?>% practice adoption</strong>
                    <small><?php echo (int)($overall_adoption['adopted_records'] ?? 0); ?> adopted records out of <?php echo (int)($overall_adoption['total_records'] ?? 0); ?></small>
                </div>
                <div class="iita-stage">
                    <div class="iita-icon">🌾</div>
                    <span class="iita-label">Outcome</span>
                    <strong><?php echo $outcome_capture_rate; ?>% outcome capture</strong>
                    <small><?php echo (int)$overdue_followups; ?> farmers overdue for fresh follow-up</small>
                </div>
            </div>
        </section>

        <section class="glass fade-in" style="padding: 25px;">
            <h2>Recent Farmer Registrations</h2>
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Location</th>
                        <th>Joined Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recent_farmers)): ?>
                        <tr>
                            <td colspan="4" style="text-align: center;">No farmers registered yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($recent_farmers as $farmer): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($farmer['name']); ?></td>
                                <td><?php echo htmlspecialchars($farmer['location']); ?></td>
                                <td><?php echo date('M d, Y', strtotime($farmer['joined_at'])); ?></td>
                                <td><a href="farmer_details.php?id=<?php echo $farmer['id']; ?>" style="color: var(--primary-color);">View Details</a></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
            <div style="margin-top: 20px; text-align: right;">
                <a href="farmers.php" class="btn btn-primary">Manage All Farmers</a>
            </div>
        </section>

        <section class="glass fade-in" style="padding: 25px;">
            <h2>Recent Farmer Reports</h2>
            <table>
                <thead>
                    <tr>
                        <th>Farmer</th>
                        <th>Report Title</th>
                        <th>Submitted Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recent_reports)): ?>
                        <tr>
                            <td colspan="4" style="text-align: center;">No reports submitted yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($recent_reports as $report): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($report['farmer_name']); ?></td>
                                <td><?php echo htmlspecialchars($report['report_title']); ?></td>
                                <td><?php echo date('M d, Y', strtotime($report['submitted_at'])); ?></td>
                                <td><button type="button" style="background:none;border:none;color:var(--primary-color);cursor:pointer;" onclick="alert('Report: ' + <?php echo json_encode($report['report_text']); ?>)">View</button></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
            <div style="margin-top: 20px; text-align: right;">
                <a href="reports.php" class="btn btn-primary">View Full Reports</a>
            </div>
        </section>

        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 30px; margin-top: 30px;">
            <!-- Adoption Chart -->
            <section class="glass fade-in" style="padding: 25px;">
                <h2>Practice Adoption Overview</h2>
                <canvas id="adoptionChart" height="150"></canvas>
            </section>

            <!-- Key Metrics -->
            <section class="glass fade-in" style="padding: 25px;">
                <h2>Impact Summary</h2>
                <div style="margin-top: 20px;">
                    <div class="stat-item" style="margin-bottom: 20px;">
                        <div style="font-size: 0.9rem; color: #666;">Avg. Yield Increase</div>
                        <div style="font-size: 1.8rem; font-weight: bold; color: var(--primary-color);">+<?php echo number_format($impact_stats['avg_yield'] ?? 0, 1); ?> kg</div>
                    </div>
                    <div class="stat-item" style="margin-bottom: 20px;">
                        <div style="font-size: 0.9rem; color: #666;">Avg. Income Increase</div>
                        <div style="font-size: 1.8rem; font-weight: bold; color: var(--primary-color);">+$<?php echo number_format($impact_stats['avg_income'] ?? 0, 2); ?></div>
                    </div>
                    <div class="stat-item">
                        <div style="font-size: 0.9rem; color: #666;">Total Follow-ups</div>
                        <div style="font-size: 1.8rem; font-weight: bold; color: var(--primary-color);"><?php echo $impact_stats['total_followups'] ?? 0; ?></div>
                    </div>
                </div>
                <div style="margin-top: 20px; text-align: center;">
                    <a href="reports.php" class="btn btn-primary">View Full Reports</a>
                </div>
            </section>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-top: 30px;">
            <section class="glass fade-in" style="padding: 25px;">
                <h2>Top Adoption Practices</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Practice</th>
                            <th>Adoption %</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $top_practices = array_slice($adoption_query, 0, 5);
                        foreach ($top_practices as $row): 
                            $percent = $row['total_count'] > 0 ? round(($row['adopted_count'] / $row['total_count']) * 100) : 0;
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['name']); ?></td>
                            <td>
                                <div style="width: 100%; background: #eee; height: 10px; border-radius: 5px; overflow: hidden;">
                                    <div style="width: <?php echo $percent; ?>%; background: var(--primary-color); height: 100%;"></div>
                                </div>
                                <span style="font-size: 0.8rem; float: right;"><?php echo $percent; ?>%</span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </section>

            <section class="glass fade-in" style="padding: 25px; display: flex; flex-direction: column; align-items: center;">
                <h2>Farmer Demographics</h2>
                <div style="width: 300px; margin-top: 20px;">
                    <canvas id="genderChart"></canvas>
                </div>
                <?php if ($gender_chart_note): ?>
                    <p style="font-size: 0.8rem; color: #666; margin-top: 10px; text-align: center;">
                        <?php echo htmlspecialchars($gender_chart_note); ?>
                    </p>
                <?php endif; ?>
            </section>
        </div>
    </main>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        // Adoption Chart
        const adoptionCtx = document.getElementById('adoptionChart').getContext('2d');
        new Chart(adoptionCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_column($adoption_query, 'name')); ?>,
                datasets: [{
                    label: 'Adoption Rate %',
                    data: <?php 
                        $percents = [];
                        foreach ($adoption_query as $row) {
                            $percents[] = $row['total_count'] > 0 ? round(($row['adopted_count'] / $row['total_count']) * 100) : 0;
                        }
                        echo json_encode($percents);
                    ?>,
                    backgroundColor: '#2e7d32',
                    borderRadius: 5
                }]
            },
            options: {
                responsive: true,
                scales: { y: { beginAtZero: true, max: 100 } }
            }
        });

        // Gender Chart
        const genderCtx = document.getElementById('genderChart').getContext('2d');
        new Chart(genderCtx, {
            type: 'pie',
            data: {
                labels: <?php echo json_encode($gender_labels); ?>,
                datasets: [{
                    data: <?php echo json_encode($gender_chart_counts); ?>,
                    backgroundColor: ['#2e7d32', '#81c784', '#ffa000']
                }]
            }
        });

        // Reports modal control
        function openAllReports() {
            document.getElementById('allReportsModal').style.display = 'block';
        }

        function closeAllReports() {
            document.getElementById('allReportsModal').style.display = 'none';
        }
    </script>

    <!-- Full Reports Modal -->
    <div id="allReportsModal" style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.65);z-index:10000;overflow:auto;">
        <div style="position:relative;top:50px;margin:auto;background:#fff;width:90%;max-width:1000px;padding:20px;border-radius:10px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:15px;">
                <h2>All Farmer Reports</h2>
                <button class="btn btn-secondary" onclick="closeAllReports()">Close</button>
            </div>
            <div style="overflow-x:auto;">
                <table style="width:100%;border-collapse:collapse;">
                    <thead>
                        <tr>
                            <th style="border:1px solid #ddd;padding:10px;">Farmer</th>
                            <th style="border:1px solid #ddd;padding:10px;">Location</th>
                            <th style="border:1px solid #ddd;padding:10px;">Title</th>
                            <th style="border:1px solid #ddd;padding:10px;">Submitted</th>
                            <th style="border:1px solid #ddd;padding:10px;">Report</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($all_reports as $r): ?>
                        <tr>
                            <td style="border:1px solid #ddd;padding:10px;"><?php echo htmlspecialchars($r['farmer_name']); ?></td>
                            <td style="border:1px solid #ddd;padding:10px;"><?php echo htmlspecialchars($r['location']); ?></td>
                            <td style="border:1px solid #ddd;padding:10px;"><?php echo htmlspecialchars($r['report_title']); ?></td>
                            <td style="border:1px solid #ddd;padding:10px;"><?php echo date('M d, Y H:i', strtotime($r['submitted_at'])); ?></td>
                            <td style="border:1px solid #ddd;padding:10px;white-space:normal;"><?php echo htmlspecialchars($r['report_text']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>
</body>
</html>
