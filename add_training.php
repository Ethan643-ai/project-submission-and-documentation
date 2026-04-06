<?php
// add_training.php
session_start();
require_once 'config/database.php';
require_once 'includes/notifications.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$msg = '';
$status = '';

// Fetch available trainers
$trainers_stmt = $pdo->query('SELECT id, full_name FROM users WHERE role = "trainer"');
$trainers = $trainers_stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $start_date = $_POST['start_date'] ?? '';
    $end_date = $_POST['end_date'] ?? '';
    $trainer_id = $_POST['trainer_id'] ?: null;
    $location = $_POST['location'] ?? '';

    // Get trainer name for legacy support if needed, or just use the linked ID
    $trainer_name = '';
    if ($trainer_id) {
        foreach ($trainers as $t) {
            if ($t['id'] == $trainer_id) {
                $trainer_name = $t['full_name'];
                break;
            }
        }
    }

    if ($title && $start_date && $end_date && $trainer_id && $location) {
        $stmt = $pdo->prepare('INSERT INTO trainings (title, description, start_date, end_date, trainer_id, location, trainer_name) VALUES (?, ?, ?, ?, ?, ?, ?)');
        if ($stmt->execute([$title, $description, $start_date, $end_date, $trainer_id, $location, $trainer_name])) {
            $training_id = $pdo->lastInsertId();
            notify_new_training($training_id);
            $msg = 'Training program created successfully!';
            $status = 'success';
        } else {
            $msg = 'Something went wrong. Please try again.';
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
    <title>Add Training | FTMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>

    <main class="main-content">
        <header class="fade-in">
            <h1>Create New Training Program</h1>
            <p style="color: #666;">Define a new curriculum and schedule for training sessions</p>
        </header>

        <section class="glass fade-in" style="max-width: 700px; padding: 35px; margin-top: 30px;">
            <?php if ($msg): ?>
                <div style="padding: 15px; margin-bottom: 20px; border-radius: 8px; background-color: <?php echo $status === 'success' ? '#c8e6c9' : '#ffcdd2'; ?>; color: <?php echo $status === 'success' ? '#2e7d32' : '#c62828'; ?>;">
                    <?php echo $msg; ?>
                </div>
            <?php endif; ?>

            <form action="add_training.php" method="POST">
                <div class="form-group">
                    <label for="title">Program Title *</label>
                    <input type="text" id="title" name="title" required placeholder="E.g. Sustainable Cassava Farming">
                </div>
                
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="4" style="width: 100%; padding: 12px; border-radius: 8px; border: 1px solid #ddd; background: white;" placeholder="Describe the objectives and content..."></textarea>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div class="form-group">
                        <label for="start_date">Start Date *</label>
                        <input type="date" id="start_date" name="start_date" required>
                    </div>
                    <div class="form-group">
                        <label for="end_date">End Date *</label>
                        <input type="date" id="end_date" name="end_date" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="location">Training Location *</label>
                    <input type="text" id="location" name="location" required placeholder="E.g. Community Center, Sector B">
                </div>

                <div class="form-group">
                    <label for="trainer_id">Lead Trainer *</label>
                    <select id="trainer_id" name="trainer_id" required style="width: 100%; padding: 12px; border-radius: 8px; border: 1px solid #ddd; background: white;">
                        <option value="">Select Trainer</option>
                        <?php foreach ($trainers as $trainer): ?>
                            <option value="<?php echo $trainer['id']; ?>"><?php echo htmlspecialchars($trainer['full_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div style="margin-top: 20px; display: flex; gap: 10px;">
                    <button type="submit" class="btn btn-primary" style="flex: 1;">Create Program</button>
                    <a href="trainings.php" class="btn glass" style="flex: 1; text-align: center; border: 1px solid #ddd;">Cancel</a>
                </div>
            </form>
        </section>
    </main>
    <?php include 'includes/footer.php'; ?>
</body>
</html>
