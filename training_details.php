<?php
// training_details.php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$id = $_GET['id'] ?? 0;
$stmt = $pdo->prepare('
    SELECT t.*, u.full_name as linked_trainer_name 
    FROM trainings t 
    LEFT JOIN users u ON t.trainer_id = u.id 
    WHERE t.id = ?
');
$stmt->execute([$id]);
$training = $stmt->fetch();

if (!$training) {
    die('Training program not found.');
}

// Fetch enrolled farmers
$enrolled_stmt = $pdo->prepare('
    SELECT f.* FROM farmers f 
    JOIN enrollment e ON f.id = e.farmer_id 
    WHERE e.training_id = ?
');
$enrolled_stmt->execute([$id]);
$participants = $enrolled_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($training['title']); ?> | FTMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>

    <main class="main-content">
        <header class="fade-in" style="display: flex; justify-content: space-between; align-items: flex-end;">
            <div>
                <h1>Training Program Details</h1>
                <p style="color: #666;"><?php echo htmlspecialchars($training['title']); ?></p>
            </div>
            <a href="trainings.php" class="btn glass" style="border: 1px solid #ddd;">&larr; Back to List</a>
        </header>

        <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 30px; margin-top: 30px;">
            <section class="glass fade-in" style="padding: 25px;">
                <h3>Program Info</h3>
                <div style="margin-top: 20px;">
                    <p style="margin-bottom: 10px;"><strong>Trainer:</strong> <?php echo htmlspecialchars($training['linked_trainer_name'] ?: $training['trainer_name']); ?></p>
                    <p style="margin-bottom: 10px;"><strong>Location:</strong> <?php echo htmlspecialchars($training['location']) ?: 'Not Specified'; ?></p>
                    <p style="margin-bottom: 10px;"><strong>Schedule:</strong> <?php echo date('M d', strtotime($training['start_date'])); ?> - <?php echo date('M d, Y', strtotime($training['end_date'])); ?></p>
                    <p style="margin-bottom: 15px;"><strong>Description:</strong><br><span style="color: #666; font-size: 0.9rem;"><?php echo nl2br(htmlspecialchars($training['description'])); ?></span></p>
                </div>
                <a href="enroll_farmer.php?training_id=<?php echo $training['id']; ?>" class="btn btn-primary" style="width: 100%; text-align: center;">+ Enroll Farmer</a>
            </section>

            <section class="glass fade-in" style="padding: 25px;">
                <h3>Registered Participants (<?php echo count($participants); ?>)</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Farmer Name</th>
                            <th>Location</th>
                            <th>Contact</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($participants)): ?>
                            <tr><td colspan="4" style="text-align: center;">No farmers enrolled in this program yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($participants as $p): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($p['name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($p['location']); ?></td>
                                    <td><?php echo htmlspecialchars($p['contact']); ?></td>
                                    <td><a href="farmer_details.php?id=<?php echo $p['id']; ?>" style="color: var(--primary-color);">Profile</a></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </section>
        </div>
    </main>
    <?php include 'includes/footer.php'; ?>
</body>
</html>
