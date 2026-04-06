<?php
// trainer_dashboard.php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'trainer') {
    header('Location: login.php');
    exit();
}

$trainer_id = $_SESSION['user_id'];

// Fetch stats specific to this trainer
$farmer_count = $pdo->prepare('SELECT COUNT(*) FROM farmers WHERE trainer_id = ?');
$farmer_count->execute([$trainer_id]);
$my_farmers = $farmer_count->fetchColumn();

$training_count = $pdo->prepare('SELECT COUNT(*) FROM trainings WHERE trainer_id = ?');
$training_count->execute([$trainer_id]);
$my_trainings = $training_count->fetchColumn();

// Fetch upcoming trainings for this trainer
$upcoming_trainings = $pdo->prepare('
    SELECT * FROM trainings 
    WHERE trainer_id = ? AND start_date >= CURDATE() 
    ORDER BY start_date ASC 
    LIMIT 3
');
$upcoming_trainings->execute([$trainer_id]);
$trainings = $upcoming_trainings->fetchAll();

// Fetch all farmers assigned to this trainer
$assigned_farmers_stmt = $pdo->prepare('
    SELECT f.*,
           (
               SELECT fu.id
               FROM followups fu
               WHERE fu.farmer_id = f.id
                 AND (fu.notes IS NULL OR fu.notes <> "Auto-generated placeholder follow-up for this farmer.")
               ORDER BY fu.visit_date DESC, fu.id DESC
               LIMIT 1
           ) AS latest_followup_id
    FROM farmers f 
    WHERE trainer_id = ? 
    ORDER BY name ASC
');
$assigned_farmers_stmt->execute([$trainer_id]);
$farmers = $assigned_farmers_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trainer Dashboard | FTMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>

    <main class="main-content">
        <header class="fade-in" style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 30px;">
            <div>
                <h1>Trainer Dashboard</h1>
                <p style="color: #666;">Welcome back, <?php echo htmlspecialchars($_SESSION['full_name']); ?>. Here is your overview.</p>
            </div>
            <div style="display: flex; gap: 10px;">
                <a href="download_farmers.php" class="btn glass" style="border: 1px solid var(--primary-color); color: var(--primary-color);" target="_blank">📥 Download My Farmers (PDF)</a>
                <a href="add_training.php" class="btn btn-primary">+ Schedule Training</a>
            </div>
        </header>

        <section class="card-grid fade-in">
            <div class="stat-card glass">
                <div class="value"><?php echo $my_farmers; ?></div>
                <div class="label">My Assigned Farmers</div>
            </div>
            <div class="stat-card glass">
                <div class="value"><?php echo $my_trainings; ?></div>
                <div class="label">Total Sessions Led</div>
            </div>
            <div class="stat-card glass">
                <div class="value"><?php echo count($trainings); ?></div>
                <div class="label">Upcoming Sessions</div>
            </div>
        </section>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-top: 30px;">
            <!-- Upcoming Trainings -->
            <section class="glass fade-in" style="padding: 25px;">
                <h2>My Upcoming Trainings</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Date</th>
                            <th>Location</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($trainings)): ?>
                            <tr><td colspan="4" style="text-align: center;">No upcoming sessions.</td></tr>
                        <?php else: ?>
                            <?php foreach ($trainings as $t): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($t['title']); ?></strong></td>
                                    <td><?php echo date('M d, Y', strtotime($t['start_date'])); ?></td>
                                    <td><?php echo htmlspecialchars($t['location']); ?></td>
                                    <td><a href="training_details.php?id=<?php echo $t['id']; ?>" style="color: var(--primary-color);">Details</a></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </section>

            <!-- My Farmers -->
            <section class="glass fade-in" style="padding: 25px;">
                <h2>Recently Assigned Farmers</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Location</th>
                            <th>Crop Grown</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($farmers)): ?>
                            <tr><td colspan="4" style="text-align: center;">No farmers assigned yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($farmers as $f): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($f['name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($f['location']); ?></td>
                                    <td><?php echo htmlspecialchars($f['crop_grown']); ?></td>
                                    <td>
                                        <a href="farmer_details.php?id=<?php echo $f['id']; ?>" style="color: var(--primary-color);">Profile</a>
                                        <span style="color: #ddd; margin: 0 5px;">|</span>
                                        <?php if (!empty($f['latest_followup_id'])): ?>
                                            <a href="add_observation.php?farmer_id=<?php echo $f['id']; ?>&followup_id=<?php echo $f['latest_followup_id']; ?>" style="color: #2e7d32; font-weight: 600;">Add Feedback</a>
                                        <?php else: ?>
                                            <span style="color: #999;">No follow-up yet</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
                <div style="margin-top: 20px; text-align: right;">
                    <a href="farmers.php" class="btn btn-primary">View All My Farmers</a>
                </div>
            </section>
        </div>
    </main>
    <?php include 'includes/footer.php'; ?>
</body>
</html>
