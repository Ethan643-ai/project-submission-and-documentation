<?php
// add_observation.php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'trainer' && $_SESSION['role'] !== 'admin')) {
    header('Location: login.php');
    exit();
}

$farmer_id = $_GET['farmer_id'] ?? null;
$followup_id = $_GET['followup_id'] ?? null;
if (!$farmer_id) {
    header('Location: farmers.php');
    exit();
}

// Fetch farmer details
$stmt = $pdo->prepare('SELECT * FROM farmers WHERE id = ?');
$stmt->execute([$farmer_id]);
$farmer = $stmt->fetch();

if (!$farmer) {
    header('Location: farmers.php');
    exit();
}

// Verify trainer is assigned to this farmer (or is admin)
if ($_SESSION['role'] !== 'admin' && $farmer['trainer_id'] != $_SESSION['user_id']) {
    header('Location: farmers.php');
    exit();
}

$followup_stmt = $pdo->prepare('
    SELECT f.*, COALESCE(u.full_name, "Field Staff") AS staff_name
    FROM followups f
    LEFT JOIN users u ON u.id = f.staff_id
    WHERE f.id = ? AND f.farmer_id = ?
');

if ($followup_id) {
    $followup_stmt->execute([$followup_id, $farmer_id]);
    $followup = $followup_stmt->fetch();
} else {
    $latest_followup_stmt = $pdo->prepare('
        SELECT id
        FROM followups
        WHERE farmer_id = ? AND (notes IS NULL OR notes <> ?)
        ORDER BY visit_date DESC, id DESC
        LIMIT 1
    ');
    $latest_followup_stmt->execute([$farmer_id, 'Auto-generated placeholder follow-up for this farmer.']);
    $followup_id = $latest_followup_stmt->fetchColumn();
    $followup = null;

    if ($followup_id) {
        $followup_stmt->execute([$followup_id, $farmer_id]);
        $followup = $followup_stmt->fetch();
    }
}

if (!$followup) {
    header('Location: farmer_details.php?id=' . urlencode((string)$farmer_id));
    exit();
}

$existing_observation_stmt = $pdo->prepare('SELECT * FROM farmer_observations WHERE followup_id = ? LIMIT 1');
$existing_observation_stmt->execute([$followup['id']]);
$existing_observation = $existing_observation_stmt->fetch();

$msg = '';
$status = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $observation_text = trim($_POST['observation_text'] ?? '');
    $feedback_text = trim($_POST['feedback_text'] ?? '');

    if ($observation_text) {
        $existingObservationId = $existing_observation['id'] ?? null;

        if ($existingObservationId) {
            $save = $pdo->prepare('UPDATE farmer_observations SET farmer_id = ?, followup_id = ?, trainer_id = ?, observation_text = ?, feedback_text = ?, created_at = CURRENT_TIMESTAMP WHERE id = ?');
            $saved = $save->execute([$farmer_id, $followup['id'], $_SESSION['user_id'], $observation_text, $feedback_text ?: null, $existingObservationId]);
            $existing_observation = $saved ? [
                'id' => $existingObservationId,
                'farmer_id' => $farmer_id,
                'followup_id' => $followup['id'],
                'trainer_id' => $_SESSION['user_id'],
                'observation_text' => $observation_text,
                'feedback_text' => $feedback_text ?: null,
                'created_at' => date('Y-m-d H:i:s'),
            ] : $existing_observation;
            $msg = $saved ? 'Observation and feedback updated successfully!' : 'Something went wrong. Please try again.';
        } else {
            $save = $pdo->prepare('INSERT INTO farmer_observations (farmer_id, followup_id, trainer_id, observation_text, feedback_text) VALUES (?, ?, ?, ?, ?)');
            $saved = $save->execute([$farmer_id, $followup['id'], $_SESSION['user_id'], $observation_text, $feedback_text ?: null]);
            if ($saved) {
                $existing_observation = [
                    'id' => $pdo->lastInsertId(),
                    'farmer_id' => $farmer_id,
                    'followup_id' => $followup['id'],
                    'trainer_id' => $_SESSION['user_id'],
                    'observation_text' => $observation_text,
                    'feedback_text' => $feedback_text ?: null,
                    'created_at' => date('Y-m-d H:i:s'),
                ];
            }
            $msg = $saved ? 'Feedback and observations recorded successfully!' : 'Something went wrong. Please try again.';
        }

        if ($saved) {
            $status = 'success';
        } else {
            $status = 'error';
        }
    } else {
        $msg = 'Please provide the observation notes.';
        $status = 'error';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Farmer Feedback | FTMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>

    <main class="main-content">
        <header class="fade-in">
            <h1>Farmer Feedback & Observations</h1>
            <p style="color: #666;">Record progress and feedback for <strong><?php echo htmlspecialchars($farmer['name']); ?> (<?php echo htmlspecialchars($farmer['location']); ?>)</strong></p>
            <p style="color: #666; margin-top: 6px;">Follow-up visit: <strong><?php echo date('M d, Y', strtotime($followup['visit_date'])); ?></strong> by <?php echo htmlspecialchars($followup['staff_name']); ?></p>
        </header>

        <section class="glass fade-in" style="max-width: 700px; padding: 35px; margin-top: 30px;">
            <?php if ($msg): ?>
                <div style="padding: 15px; margin-bottom: 20px; border-radius: 8px; background-color: <?php echo $status === 'success' ? '#c8e6c9' : '#ffcdd2'; ?>; color: <?php echo $status === 'success' ? '#2e7d32' : '#c62828'; ?>;">
                    <?php echo $msg; ?>
                    <?php if ($status === 'success'): ?>
                        <br><a href="farmer_details.php?id=<?php echo $farmer_id; ?>" style="color: inherit; text-decoration: underline; font-weight: 600; margin-top: 5px; display: inline-block;">View <?php echo htmlspecialchars($farmer['name']); ?>'s Profile</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <form action="add_observation.php?farmer_id=<?php echo $farmer_id; ?>&followup_id=<?php echo $followup['id']; ?>" method="POST">
                <div class="form-group">
                    <label for="observation_text">Observation Notes *</label>
                    <textarea id="observation_text" name="observation_text" rows="5" required placeholder="What have you observed about the farmer's progress, challenges, or practices?"><?php echo htmlspecialchars($existing_observation['observation_text'] ?? ''); ?></textarea>
                </div>

                <div class="form-group">
                    <label for="feedback_text">Feedback to Farmer (Optional)</label>
                    <textarea id="feedback_text" name="feedback_text" rows="4" placeholder="What advice or feedback was given to the farmer during this session?"><?php echo htmlspecialchars($existing_observation['feedback_text'] ?? ''); ?></textarea>
                </div>

                <div style="margin-top: 30px; display: flex; gap: 15px;">
                    <button type="submit" class="btn btn-primary" style="flex: 2; padding: 15px;">Save Observations</button>
                    <a href="trainer_dashboard.php" class="btn glass" style="flex: 1; text-align: center; border: 1px solid #ddd; padding: 15px;">Cancel</a>
                </div>
            </form>
        </section>
    </main>
    <?php include 'includes/footer.php'; ?>
</body>
</html>
