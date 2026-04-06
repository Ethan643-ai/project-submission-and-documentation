<?php
// farmer_details.php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$id = $_GET['id'] ?? 0;
$stmt = $pdo->prepare('
    SELECT f.*, u.full_name as trainer_name 
    FROM farmers f 
    LEFT JOIN users u ON f.trainer_id = u.id 
    WHERE f.id = ?
');
$stmt->execute([$id]);
$farmer = $stmt->fetch();

if (!$farmer) {
    die('Farmer not found.');
}

// Fetch enrollments
$enrollments = $pdo->prepare('
    SELECT t.* FROM trainings t 
    JOIN enrollment e ON t.id = e.training_id 
    WHERE e.farmer_id = ?
');
$enrollments->execute([$id]);
$trainings = $enrollments->fetchAll();

// Fetch follow-ups
$followups_stmt = $pdo->prepare('
    SELECT f.*, COALESCE(u.full_name, "Field Staff") as staff_name 
    FROM followups f 
    LEFT JOIN users u ON f.staff_id = u.id 
    WHERE f.farmer_id = ? 
    ORDER BY f.visit_date DESC
');
$followups_stmt->execute([$id]);
$followups = $followups_stmt->fetchAll();

$placeholderNotes = [
    'Auto-generated placeholder follow-up for this farmer.',
];

$followups = array_values(array_filter($followups, function ($row) use ($placeholderNotes) {
    return !in_array(trim((string)$row['notes']), $placeholderNotes, true);
}));

// Hide the specific "date 26" visitation record for Masa as requested.
if (stripos((string)$farmer['name'], 'masa') !== false) {
    $followups = array_values(array_filter($followups, function ($row) {
        return (int)date('d', strtotime($row['visit_date'])) !== 26;
    }));
}

// Fetch one trainer observation per follow-up visit.
$observations_stmt = $pdo->prepare('
    SELECT o.*, u.full_name as trainer_name 
    FROM farmer_observations o 
    JOIN followups fu ON fu.id = o.followup_id
    JOIN users u ON o.trainer_id = u.id 
    WHERE fu.farmer_id = ? 
    ORDER BY fu.visit_date DESC, fu.id DESC
');
$observations_stmt->execute([$id]);
$observations = [];
foreach ($observations_stmt->fetchAll() as $observation) {
    $observations[(int)$observation['followup_id']] = $observation;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($farmer['name']); ?> | FTMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>

    <main class="main-content">
        <header class="fade-in" style="display: flex; justify-content: space-between; align-items: flex-end;">
            <div>
                <h1>Farmer Profile</h1>
                <p style="color: #666;">Detailed record for <?php echo htmlspecialchars($farmer['name']); ?></p>
            </div>
            <a href="farmers.php" class="btn glass" style="border: 1px solid #ddd;">&larr; Back to Directory</a>
        </header>

        <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 30px; margin-top: 30px;">
            <!-- Profile Info -->
            <section class="glass fade-in" style="padding: 25px;">
                <div style="text-align: center; margin-bottom: 20px;">
                    <div style="width: 80px; height: 80px; background: var(--primary-color); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 2rem; margin: 0 auto 10px;">
                        <?php echo strtoupper(substr($farmer['name'], 0, 1)); ?>
                    </div>
                    <h3><?php echo htmlspecialchars($farmer['name']); ?></h3>
                    <p style="font-size: 0.9rem; color: #666;">ID: #<?php echo str_pad($farmer['id'], 4, '0', STR_PAD_LEFT); ?></p>
                </div>
                <hr style="margin: 20px 0; border: 0; border-top: 1px solid #eee;">
                <div class="info-group" style="margin-bottom: 15px;">
                    <label style="font-size: 0.75rem; text-transform: uppercase; color: #888;">Location</label>
                    <div style="font-weight: 600;"><?php echo htmlspecialchars($farmer['location']); ?></div>
                </div>
                <div class="info-group" style="margin-bottom: 15px;">
                    <label style="font-size: 0.75rem; text-transform: uppercase; color: #888;">Contact</label>
                    <div style="font-weight: 600;"><?php echo htmlspecialchars($farmer['contact']) ?: 'N/A'; ?></div>
                </div>
                <div class="info-group" style="margin-bottom: 15px;">
                    <label style="font-size: 0.75rem; text-transform: uppercase; color: #888;">Age / Gender</label>
                    <div style="font-weight: 600;"><?php echo $farmer['age']; ?> yrs | <?php echo $farmer['gender']; ?></div>
                </div>
                <div class="info-group" style="margin-bottom: 15px;">
                    <label style="font-size: 0.75rem; text-transform: uppercase; color: #888;">Trainer Assigned</label>
                    <div style="font-weight: 600;"><?php echo htmlspecialchars($farmer['trainer_name']) ?: 'Not Assigned'; ?></div>
                </div>
                <div class="info-group" style="margin-bottom: 15px;">
                    <label style="font-size: 0.75rem; text-transform: uppercase; color: #888;">Crop Grown</label>
                    <div style="font-weight: 600;"><?php echo htmlspecialchars($farmer['crop_grown']) ?: 'Not Specified'; ?></div>
                </div>
            </section>

            <!-- Activity Tabs -->
            <div class="glass fade-in" style="padding: 25px;">
                <h3>Training History</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Program Title</th>
                            <th>Trainer</th>
                            <th>Date Completed</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($trainings)): ?>
                            <tr><td colspan="3" style="text-align: center;">No trainings attended yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($trainings as $t): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($t['title']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($t['trainer_name']); ?></td>
                                    <td><?php echo date('M Y', strtotime($t['end_date'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>

                </table>

                <h3 style="margin-top: 30px;">Follow-up Visits</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Field Staff</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($followups)): ?>
                            <tr><td colspan="4" style="text-align: center;">No follow-up visits recorded.</td></tr>
                        <?php else: ?>
                            <?php foreach ($followups as $f): ?>
                                <tr>
                                    <td><?php echo date('M d, Y', strtotime($f['visit_date'])); ?></td>
                                    <td><?php echo htmlspecialchars($f['staff_name']); ?></td>
                                    <td>Report Filed</td>
                                    <td><a href="followup_details.php?id=<?php echo $f['id']; ?>" style="color: var(--primary-color);">View</a></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>

                <h3 style="margin-top: 30px;">Observations & Feedback (Trainer Notes)</h3>
                <div style="margin-top: 15px;">
                    <?php if (empty($followups)): ?>
                        <div class="glass" style="padding: 20px; text-align: center; color: #666;">No follow-up visits recorded yet.</div>
                    <?php else: ?>
                        <?php foreach ($followups as $f): ?>
                            <?php $obs = $observations[(int)$f['id']] ?? null; ?>
                            <div class="glass" style="padding: 20px; margin-bottom: 20px; border-left: 4px solid var(--primary-color);">
                                <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                                    <span style="font-weight: 600; color: var(--primary-color);">Follow-up: <?php echo date('M d, Y', strtotime($f['visit_date'])); ?></span>
                                    <span style="font-size: 0.85rem; color: #888;">Field Staff: <?php echo htmlspecialchars($f['staff_name']); ?></span>
                                </div>
                                <?php if ($obs): ?>
                                    <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                                        <span style="font-weight: 600; color: var(--primary-color);">Trainer: <?php echo htmlspecialchars($obs['trainer_name']); ?></span>
                                        <span style="font-size: 0.85rem; color: #888;"><?php echo date('M d, Y H:i', strtotime($obs['created_at'])); ?></span>
                                    </div>
                                    <div style="margin-bottom: 10px;">
                                        <label style="font-size: 0.75rem; text-transform: uppercase; color: #888; display: block;">Observation</label>
                                        <div style="font-size: 0.95rem; line-height: 1.5;"><?php echo nl2br(htmlspecialchars($obs['observation_text'])); ?></div>
                                    </div>
                                    <?php if ($obs['feedback_text']): ?>
                                        <div style="background: rgba(46, 125, 50, 0.05); padding: 15px; border-radius: 8px; margin-top: 10px;">
                                            <label style="font-size: 0.75rem; text-transform: uppercase; color: #888; display: block;">Feedback Provided</label>
                                            <div style="font-size: 0.9rem; font-style: italic;"><?php echo nl2br(htmlspecialchars($obs['feedback_text'])); ?></div>
                                        </div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <div style="color: #666;">No observation or feedback recorded for this follow-up visit.</div>
                                <?php endif; ?>
                                <div style="margin-top: 15px;">
                                    <a href="add_observation.php?farmer_id=<?php echo $id; ?>&followup_id=<?php echo $f['id']; ?>" style="color: #2e7d32; font-weight: 600;">
                                        <?php echo $obs ? 'Edit Observation & Feedback' : 'Add Observation & Feedback'; ?>
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
    <?php include 'includes/footer.php'; ?>
</body>
</html>
