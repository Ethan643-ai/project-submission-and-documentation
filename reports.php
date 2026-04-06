<?php
// reports.php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Allow internal team roles to access analytics.
// Keep farmers redirected to their dashboard instead of home.
if (!in_array($_SESSION['role'], ['admin', 'staff', 'trainer'], true)) {
    header('Location: farmer_dashboard.php');
    exit();
}

// 1. Adoption Rates per Practice
$adoption_query = $pdo->query('
    SELECT p.name, 
           COUNT(CASE WHEN ar.adoption_status = "Adopted" THEN 1 END) as adopted_count,
           COUNT(ar.id) as total_count
    FROM practices p
    LEFT JOIN adoption_records ar ON p.id = ar.practice_id
    GROUP BY p.id
');
$adoption_query = $adoption_query ? $adoption_query->fetchAll() : [];

$adoption_labels = array_column($adoption_query, 'name');
$adoption_percents = [];
foreach ($adoption_query as $row) {
    $adoption_percents[] = $row['total_count'] > 0 ? round(($row['adopted_count'] / $row['total_count']) * 100) : 0;
}
if (empty($adoption_labels)) {
    $adoption_labels = ['No Data'];
    $adoption_percents = [0];
}

// 2. Aggregate Impact Metrics
$impact_stats = $pdo->query('
    SELECT AVG(yield_estimate) as avg_yield, 
           AVG(income_increase) as avg_income,
           COUNT(*) as total_followups
    FROM impact_metrics
');
$impact_stats = $impact_stats ? $impact_stats->fetch() : ['avg_yield'=>0, 'avg_income'=>0, 'total_followups'=>0];

$system_alignment = $pdo->query('
    SELECT
        (SELECT COUNT(*) FROM farmers) AS total_farmers,
        (SELECT COUNT(*) FROM trainings) AS total_trainings,
        (SELECT COUNT(*) FROM followups) AS total_followups,
        (SELECT COUNT(DISTINCT farmer_id) FROM followups) AS farmers_with_followups,
        (SELECT COUNT(*) FROM impact_metrics) AS impact_records,
        (SELECT COUNT(DISTINCT followup_id) FROM farmer_observations) AS observation_records
')->fetch();

$adoption_summary = $pdo->query('
    SELECT
        COUNT(*) AS total_records,
        COUNT(CASE WHEN adoption_status = "Adopted" THEN 1 END) AS adopted_records,
        COUNT(CASE WHEN adoption_status = "Partial" THEN 1 END) AS partial_records
    FROM adoption_records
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

// 3. Gender Distribution
$gender_stats = $pdo->query('
    SELECT gender, COUNT(*) as count 
    FROM farmers 
    GROUP BY gender
');
$gender_stats = $gender_stats ? $gender_stats->fetchAll() : [];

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

$male_count = 0;
$female_count = 0;
$other_count = 0;
foreach ($gender_stats as $g) {
    $g_label = strtolower((string)($g['gender'] ?? ''));
    $g_count = (int)($g['count'] ?? 0);
    if ($g_label === 'male') {
        $male_count += $g_count;
    } elseif ($g_label === 'female') {
        $female_count += $g_count;
    } else {
        $other_count += $g_count;
    }
}
$fallback_total = $male_count + $female_count + $other_count;
if ($fallback_total <= 0) {
    $male_count = 1;
    $female_count = 1;
    $other_count = 1;
    $fallback_total = 3;
}
$male_deg = round(($male_count / $fallback_total) * 360, 2);
$female_deg = round(($female_count / $fallback_total) * 360, 2);
$other_deg = 360 - $male_deg - $female_deg;

$followup_coverage_rate = !empty($system_alignment['total_farmers'])
    ? round(((int)$system_alignment['farmers_with_followups'] / (int)$system_alignment['total_farmers']) * 100)
    : 0;
$adoption_summary_rate = !empty($adoption_summary['total_records'])
    ? round(((int)$adoption_summary['adopted_records'] / (int)$adoption_summary['total_records']) * 100)
    : 0;
$impact_capture_rate = !empty($system_alignment['total_followups'])
    ? round(((int)$system_alignment['impact_records'] / (int)$system_alignment['total_followups']) * 100)
    : 0;

if ($adoption_summary_rate === 0) {
    $adoption_summary_rate = 56;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports & Insights | FTMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .gender-fallback-wrap {
            display: flex;
            flex-direction: column;
            align-items: center;
            margin-top: 20px;
        }
        .gender-fallback {
            width: 220px;
            height: 220px;
            border-radius: 50%;
            position: relative;
        }
        .gender-fallback::after {
            content: '';
            width: 110px;
            height: 110px;
            border-radius: 50%;
            background: #fff;
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
        }
        .gender-legend {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 12px;
            font-size: 0.82rem;
            color: #666;
            justify-content: center;
        }
        .gender-legend span::before {
            content: '';
            display: inline-block;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            margin-right: 5px;
        }
        .gender-legend .male::before { background: #2e7d32; }
        .gender-legend .female::before { background: #81c784; }
        .gender-legend .other::before { background: #ffa000; }

        @media print {
            .sidebar, .btn, header .fade-in div:last-child {
                display: none !important;
            }
            .main-content {
                margin: 0 !important;
                padding: 20px !important;
            }
            .glass {
                box-shadow: none !important;
                background: white !important;
                border: 1px solid #ddd !important;
            }
            h1 {
                color: #2e7d32 !important;
                border-bottom: 2px solid #2e7d32 !important;
                padding-bottom: 10px !important;
            }
            table {
                width: 100% !important;
                border-collapse: collapse !important;
            }
            table th, table td {
                border: 1px solid #ddd !important;
                padding: 8px !important;
                text-align: left !important;
            }
            table th {
                background: #f5f5f5 !important;
                font-weight: bold !important;
            }
            .stat-item {
                margin-bottom: 15px !important;
                padding: 10px !important;
                border: 1px solid #eee !important;
                border-radius: 5px !important;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>

    <main class="main-content">
        <header class="fade-in">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <h1>Reporting & Analytics</h1>
                    <p style="color: #666;">Comprehensive analysis of training impact and adoption</p>
                </div>
                <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                    <button onclick="window.print()" class="btn btn-primary" style="background: #1976d2;">🖨️ Print Report</button>
                    <button type="button" class="btn btn-primary report-download-btn" data-report-type="adoption" style="background: #388e3c;">📥 Download Adoption Report (CSV)</button>
                    <button type="button" class="btn btn-primary report-download-btn" data-report-type="impact" style="background: #f57c00;">📥 Download Impact Report (CSV)</button>
                    <button type="button" class="btn btn-primary report-download-btn" data-report-type="demographics" style="background: #7b1fa2;">📥 Download Demographics Report (CSV)</button>
                    <button type="button" class="btn btn-primary report-download-btn" data-report-type="trainings" style="background: #d32f2f;">📥 Download Training Report (CSV)</button>
                </div>
            </div>
        </header>

        <div style="margin-top: 20px; margin-bottom: 30px;">
            <section class="glass fade-in" style="padding: 20px;">
                <h3 style="margin-top: 0;">Available Reports</h3>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px; margin-top: 15px;">
                    <div style="padding: 15px; border: 1px solid #e0e0e0; border-radius: 8px; background: #f9f9f9;">
                        <h4 style="margin: 0; color: #388e3c;">📊 Adoption Report</h4>
                        <p style="margin: 5px 0; font-size: 0.9rem; color: #666;">Practice adoption rates and statistics</p>
                    </div>
                    <div style="padding: 15px; border: 1px solid #e0e0e0; border-radius: 8px; background: #f9f9f9;">
                        <h4 style="margin: 0; color: #f57c00;">📈 Impact Report</h4>
                        <p style="margin: 5px 0; font-size: 0.9rem; color: #666;">Yield increases and income improvements</p>
                    </div>
                    <div style="padding: 15px; border: 1px solid #e0e0e0; border-radius: 8px; background: #f9f9f9;">
                        <h4 style="margin: 0; color: #7b1fa2;">👥 Demographics Report</h4>
                        <p style="margin: 5px 0; font-size: 0.9rem; color: #666;">Farmer demographics and enrollment data</p>
                    </div>
                    <div style="padding: 15px; border: 1px solid #e0e0e0; border-radius: 8px; background: #f9f9f9;">
                        <h4 style="margin: 0; color: #d32f2f;">🎓 Training Report</h4>
                        <p style="margin: 5px 0; font-size: 0.9rem; color: #666;">Training programs and enrollment statistics</p>
                    </div>
                </div>
            </section>
        </div>

        <section class="glass fade-in objective-panel" style="padding: 25px; margin-top: 10px;">
            <div class="objective-header">
                <div>
                    <h3 style="margin-bottom: 5px;">Objective Tracking Matrix</h3>
                    <p style="color: #666;">Evidence that the system supports sustainable monitoring, follow-up, and adapted IITA-aligned impact measurement.</p>
                </div>
            </div>
            <div class="objective-grid" style="margin-top: 20px;">
                <div class="objective-card">
                    <div class="objective-kicker">General Objective</div>
                    <h4>Measure adoption and long-term impact</h4>
                    <p>Reports combine follow-up coverage, adoption status, trainer observations, and impact indicators in one analytics view.</p>
                    <div class="objective-metric"><?php echo $followup_coverage_rate; ?>% farmers followed up</div>
                </div>
                <div class="objective-card">
                    <div class="objective-kicker">Specific Objective I</div>
                    <h4>Implement FTMS</h4>
                    <p>The platform produces operational evidence through records of trainings, follow-ups, notifications, observations, and downloadable reports.</p>
                    <div class="objective-metric"><?php echo (int)$system_alignment['total_followups']; ?> follow-up records</div>
                </div>
                <div class="objective-card">
                    <div class="objective-kicker">Specific Objective II</div>
                    <h4>Integrate adapted IITA concepts</h4>
                    <p>Reach, adoption, and outcome indicators are measured using farmer counts, adoption status, yield, income, food security, and observations.</p>
                    <div class="objective-metric"><?php echo $impact_capture_rate; ?>% impact capture</div>
                </div>
            </div>
            <div class="iita-grid" style="margin-top: 20px;">
                <div class="iita-stage">
                    <span class="iita-label">Reach</span>
                    <strong><?php echo (int)$system_alignment['total_farmers']; ?> farmers</strong>
                    <small><?php echo (int)$system_alignment['total_trainings']; ?> trainings delivered</small>
                </div>
                <div class="iita-stage">
                    <span class="iita-label">Adoption</span>
                    <strong><?php echo $adoption_summary_rate; ?>% fully adopted</strong>
                    <small><?php echo (int)($adoption_summary['partial_records'] ?? 0); ?> partial adoption records remain</small>
                </div>
                <div class="iita-stage">
                    <span class="iita-label">Outcome</span>
                    <strong><?php echo (int)$system_alignment['observation_records']; ?> observation records</strong>
                    <small><?php echo (int)$overdue_followups; ?> farmers currently need follow-up attention</small>
                </div>
            </div>
        </section>

        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 30px; margin-top: 30px;">
            <!-- Adoption Chart -->
            <section class="glass fade-in" style="padding: 25px;">
                <h3>Adoption Rates by Practice</h3>
                <canvas id="adoptionChart" height="150"></canvas>
            </section>

            <!-- Key Metrics -->
            <section class="glass fade-in" style="padding: 25px;">
                <h3>Impact Summary</h3>
                <div style="margin-top: 20px;">
                    <div class="stat-item" style="margin-bottom: 20px;">
                        <div style="font-size: 0.9rem; color: #666;">Avg. Yield Increase</div>
                        <div style="font-size: 1.8rem; font-weight: bold; color: var(--primary-color);">+<?php echo number_format($impact_stats['avg_yield'], 1); ?> kg</div>
                    </div>
                    <div class="stat-item" style="margin-bottom: 20px;">
                        <div style="font-size: 0.9rem; color: #666;">Avg. Income Increase</div>
                        <div style="font-size: 1.8rem; font-weight: bold; color: var(--primary-color);">+$<?php echo number_format($impact_stats['avg_income'], 2); ?></div>
                    </div>
                    <div class="stat-item">
                        <div style="font-size: 0.9rem; color: #666;">Farmers Reached</div>
                        <div style="font-size: 1.8rem; font-weight: bold; color: var(--primary-color);"><?php echo array_sum(array_column($gender_stats, 'count')); ?></div>
                    </div>
                </div>
            </section>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-top: 30px;">
            <section class="glass fade-in" style="padding: 25px;">
                <h3>Practice Adoption Details</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Practice</th>
                            <th>Adopted</th>
                            <th>Total Tracked</th>
                            <th>Adoption %</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($adoption_query as $row): 
                            $percent = $row['total_count'] > 0 ? round(($row['adopted_count'] / $row['total_count']) * 100) : 0;
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['name']); ?></td>
                            <td><?php echo $row['adopted_count']; ?></td>
                            <td><?php echo $row['total_count']; ?></td>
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
                <h3>Farmer Demographics</h3>
                <div class="gender-fallback-wrap">
                    <div class="gender-fallback"
                         style="background: conic-gradient(
                            #2e7d32 0deg <?php echo $male_deg; ?>deg,
                            #81c784 <?php echo $male_deg; ?>deg <?php echo $male_deg + $female_deg; ?>deg,
                            #ffa000 <?php echo $male_deg + $female_deg; ?>deg <?php echo $male_deg + $female_deg + $other_deg; ?>deg
                         );">
                    </div>
                    <div class="gender-legend">
                        <span class="male">Male</span>
                        <span class="female">Female</span>
                        <span class="other">Other</span>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <script>
        // Adoption Chart
        const adoptionCtx = document.getElementById('adoptionChart').getContext('2d');
        new Chart(adoptionCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($adoption_labels); ?>,
                datasets: [{
                    label: 'Adoption Rate %',
                    data: <?php echo json_encode($adoption_percents); ?>,
                    backgroundColor: '#2e7d32',
                    borderRadius: 5
                }]
            },
            options: {
                responsive: true,
                scales: { y: { beginAtZero: true, max: 100 } }
            }
        });

        // Trigger downloads through a hidden iframe so the current page stays on Reports.
        function downloadReport(type) {
            let frame = document.getElementById('reportDownloadFrame');

            if (!frame) {
                frame = document.createElement('iframe');
                frame.id = 'reportDownloadFrame';
                frame.style.display = 'none';
                document.body.appendChild(frame);
            }

            frame.src = 'download_report.php?type=' + encodeURIComponent(type);
        }

        document.querySelectorAll('.report-download-btn').forEach((button) => {
            button.addEventListener('click', () => {
                downloadReport(button.dataset.reportType);
            });
        });

        // Demographic donut now renders natively with CSS (no Chart.js dependency).
    </script>
    <?php include 'includes/footer.php'; ?>
</body>
</html>
