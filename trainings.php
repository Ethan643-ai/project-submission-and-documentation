<?php
// trainings.php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$msg = '';
if (isset($_GET['delete_id']) && $_SESSION['role'] === 'admin') {
    $delete_id = filter_input(INPUT_GET, 'delete_id', FILTER_VALIDATE_INT);
    if ($delete_id) {
        $stmt = $pdo->prepare('DELETE FROM trainings WHERE id = ?');
        if ($stmt->execute([$delete_id])) {
            $msg = "Training deleted successfully.";
        } else {
            $msg = "Error deleting training.";
        }
    }
}

$trainings = $pdo->query('
    SELECT t.*, u.full_name as linked_trainer_name 
    FROM trainings t 
    LEFT JOIN users u ON t.trainer_id = u.id 
    ORDER BY t.start_date DESC
')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Training Programs | FTMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
</head>
<body class="app-reflect-bg page-trainings">
    <?php include 'includes/sidebar.php'; ?>

    <main class="main-content">
        <header class="fade-in" style="display: flex; justify-content: space-between; align-items: flex-end;">
            <div>
                <h1>Training Programs</h1>
                <p style="color: #666;">Manage curriculum and training schedules</p>
            </div>
            <a href="add_training.php" class="btn btn-primary">+ New Training Program</a>
        </header>

        <?php if ($msg): ?>
            <div class="fade-in" style="margin-top: 20px; padding: 15px; background: #e8f5e9; border: 1px solid var(--primary-color); color: var(--primary-color); border-radius: 8px;">
                <?php echo htmlspecialchars($msg); ?>
            </div>
        <?php endif; ?>

        <section class="glass fade-in" style="padding: 25px; margin-top: 30px;">
            <table>
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Trainer</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Location</th>
                        <th>Participants</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($trainings)): ?>
                        <tr>
                            <td colspan="7" style="text-align: center;">No training programs available.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($trainings as $training): 
                            $participant_count = $pdo->prepare('SELECT COUNT(*) FROM enrollment WHERE training_id = ?');
                            $participant_count->execute([$training['id']]);
                            $count = $participant_count->fetchColumn();
                            
                            $today = date('Y-m-d');
                            $status = 'Upcoming';
                            if ($today >= $training['start_date'] && $today <= $training['end_date']) $status = 'Ongoing';
                            elseif ($today > $training['end_date']) $status = 'Completed';
                        ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($training['title']); ?></strong></td>
                                <td><?php echo htmlspecialchars($training['linked_trainer_name'] ?: $training['trainer_name']); ?></td>
                                <td><?php echo date('M d, Y', strtotime($training['start_date'])); ?></td>
                                <td><?php echo date('M d, Y', strtotime($training['end_date'])); ?></td>
                                <td><?php echo htmlspecialchars($training['location']) ?: 'Not Set'; ?></td>
                                <td><?php echo $count; ?> Onboarded</td>
                                <td>
                                    <span style="padding: 4px 10px; border-radius: 20px; font-size: 0.8rem; font-weight: 600; background: <?php 
                                        echo $status == 'Ongoing' ? '#e1f5fe; color: #0288d1;' : ($status == 'Completed' ? '#e8f5e9; color: #2e7d32;' : '#fff3e0; color: #ef6c00;'); 
                                    ?>"><?php echo $status; ?></span>
                                </td>
                                <td>
                                    <a href="training_details.php?id=<?php echo $training['id']; ?>" style="color: var(--primary-color); font-weight: 600;">Details</a>
                                    <?php if ($_SESSION['role'] === 'admin'): ?>
                                        <span style="color: #ddd; margin: 0 5px;">|</span>
                                        <a href="?delete_id=<?php echo $training['id']; ?>" onclick="return confirm('Are you sure you want to delete this training program? All related data may be lost.');" style="color: #d32f2f; font-weight: 600; text-decoration: none;">Delete</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>
    </main>
    <?php include 'includes/footer.php'; ?>
</body>
</html>
