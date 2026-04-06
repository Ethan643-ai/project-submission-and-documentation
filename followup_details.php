<?php
// followup_details.php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$id = $_GET['id'] ?? 0;
$stmt = $pdo->prepare('
    SELECT f.*, fr.name as farmer_name, fr.location, u.full_name as staff_name 
    FROM followups f 
    JOIN farmers fr ON f.farmer_id = fr.id 
    JOIN users u ON f.staff_id = u.id 
    WHERE f.id = ?
');
$stmt->execute([$id]);
$followup = $stmt->fetch();

if (!$followup) {
    die('Follow-up record not found.');
}

// Fetch adoption records
$adoption_stmt = $pdo->prepare('
    SELECT ar.*, p.name as practice_name 
    FROM adoption_records ar 
    JOIN practices p ON ar.practice_id = p.id 
    WHERE ar.followup_id = ?
');
$adoption_stmt->execute([$id]);
$adoptions = $adoption_stmt->fetchAll();

// Fetch impact metrics
$impact_stmt = $pdo->prepare('SELECT * FROM impact_metrics WHERE followup_id = ?');
$impact_stmt->execute([$id]);
$impact = $impact_stmt->fetch();

$autoPracticeComment = 'Auto note: no practice adoption entries were captured for this follow-up visit, so field verification may still be pending.';

$observation_stmt = $pdo->prepare('
    SELECT o.*, u.full_name AS trainer_name
    FROM farmer_observations o
    JOIN users u ON u.id = o.trainer_id
    WHERE o.followup_id = ?
    LIMIT 1
');
$observation_stmt->execute([$id]);
$observation = $observation_stmt->fetch();

$placeholderNotes = [
    'Auto-generated placeholder follow-up for this farmer.',
];
$isPlaceholderNote = in_array(trim((string)$followup['notes']), $placeholderNotes, true);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Follow-up Report | FTMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>

    <main class="main-content">
        <header class="fade-in" style="display: flex; justify-content: space-between; align-items: flex-end;">
            <div>
                <h1>Follow-up Monitoring Report</h1>
                <p style="color: #666;">Visit on <?php echo date('M d, Y', strtotime($followup['visit_date'])); ?> for <?php echo htmlspecialchars($followup['farmer_name']); ?></p>
            </div>
            <a href="monitoring.php" class="btn glass" style="border: 1px solid #ddd;">&larr; Back to Monitoring</a>
        </header>

        <section class="glass fade-in" style="padding: 30px; margin-top: 30px;">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 40px;">
                <div>
                    <h3 style="border-bottom: 2px solid var(--primary-color); padding-bottom: 5px;">Visit Information</h3>
                    <p style="margin: 15px 0;"><strong>Farmer:</strong> <?php echo htmlspecialchars($followup['farmer_name']); ?> (<?php echo htmlspecialchars($followup['location']); ?>)</p>
                    <p style="margin: 15px 0;"><strong>Field Staff:</strong> <?php echo htmlspecialchars($followup['staff_name']); ?></p>
                    <?php if (!$isPlaceholderNote && trim((string)$followup['notes']) !== ''): ?>
                        <p style="margin: 15px 0;"><strong>Notes:</strong><br><span style="color: #666; font-style: italic;"><?php echo nl2br(htmlspecialchars($followup['notes'])); ?></span></p>
                    <?php endif; ?>
                </div>
                <div>
                    <h3 style="border-bottom: 2px solid var(--primary-color); padding-bottom: 5px;">Impact Metrics</h3>
                    <?php if ($impact): ?>
                        <div style="display: flex; gap: 20px; margin-top: 15px;">
                            <div style="flex: 1; padding: 15px; background: #f1f8e9; border-radius: 8px; text-align: center;">
                                <div style="font-size: 0.8rem; color: #666;">Yield Increase</div>
                                <div style="font-size: 1.4rem; font-weight: bold; color: var(--primary-color);">+<?php echo $impact['yield_estimate']; ?> kg</div>
                            </div>
                            <div style="flex: 1; padding: 15px; background: #fff3e0; border-radius: 8px; text-align: center;">
                                <div style="font-size: 0.8rem; color: #666;">Income Change</div>
                                <div style="font-size: 1.4rem; font-weight: bold; color: #ef6c00;">+$<?php echo $impact['income_increase']; ?></div>
                            </div>
                        </div>
                        <p style="margin-top: 15px;"><strong>Food Security:</strong> <?php echo $impact['food_security_status']; ?></p>
                    <?php else: ?>
                        <p style="color: #999; font-style: italic; margin-top: 15px;">No impact metrics recorded for this visit.</p>
                    <?php endif; ?>
                </div>
            </div>

            <h3 style="margin-top: 40px; border-bottom: 2px solid var(--primary-color); padding-bottom: 5px;">Practice Adoption Tracking</h3>
            <table style="margin-top: 15px;">
                <thead>
                    <tr>
                        <th>Practice Name</th>
                        <th>Adoption Status</th>
                        <th>Comment</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($adoptions)): ?>
                        <tr>
                            <td style="font-weight: 600; color: #666;">No tracked practice</td>
                            <td><span style="padding: 4px 12px; border-radius: 20px; font-size: 0.85rem; font-weight: 600; background: #fff3e0; color: #ef6c00;">Pending Review</span></td>
                            <td style="color: #666; font-size: 0.9rem;"><?php echo htmlspecialchars($autoPracticeComment); ?></td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($adoptions as $a): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($a['practice_name']); ?></strong></td>
                                <td>
                                    <span style="padding: 4px 12px; border-radius: 20px; font-size: 0.85rem; font-weight: 600; <?php 
                                        echo $a['adoption_status'] == 'Adopted' ? 'background: #e8f5e9; color: #2e7d32;' : ($a['adoption_status'] == 'Partial' ? 'background: #fff3e0; color: #ef6c00;' : 'background: #ffebee; color: #d32f2f;'); 
                                    ?>">
                                        <?php echo $a['adoption_status']; ?>
                                    </span>
                                </td>
                                <td style="color: #666; font-size: 0.9rem;"><?php echo htmlspecialchars($a['comment']) ?: 'No comment'; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>

            <h3 style="margin-top: 40px; border-bottom: 2px solid var(--primary-color); padding-bottom: 5px;">Observation & Feedback</h3>
            <?php if ($observation): ?>
                <div class="glass" style="padding: 20px; margin-top: 15px; border-left: 4px solid var(--primary-color);">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                        <span style="font-weight: 600; color: var(--primary-color);">Trainer: <?php echo htmlspecialchars($observation['trainer_name']); ?></span>
                        <span style="font-size: 0.85rem; color: #888;"><?php echo date('M d, Y H:i', strtotime($observation['created_at'])); ?></span>
                    </div>
                    <div style="margin-bottom: 10px;">
                        <label style="font-size: 0.75rem; text-transform: uppercase; color: #888; display: block;">Observation</label>
                        <div style="font-size: 0.95rem; line-height: 1.5;"><?php echo nl2br(htmlspecialchars($observation['observation_text'])); ?></div>
                    </div>
                    <?php if (!empty($observation['feedback_text'])): ?>
                        <div style="background: rgba(46, 125, 50, 0.05); padding: 15px; border-radius: 8px; margin-top: 10px;">
                            <label style="font-size: 0.75rem; text-transform: uppercase; color: #888; display: block;">Feedback Provided</label>
                            <div style="font-size: 0.9rem; font-style: italic;"><?php echo nl2br(htmlspecialchars($observation['feedback_text'])); ?></div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <p style="color: #999; font-style: italic; margin-top: 15px;">No observation or feedback recorded for this visit.</p>
            <?php endif; ?>
        </section>
    </main>
    <?php include 'includes/footer.php'; ?>
</body>
</html>
