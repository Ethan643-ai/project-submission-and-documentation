<?php
// enroll_farmer.php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$training_id = $_GET['training_id'] ?? 0;
$stmt = $pdo->prepare('SELECT title FROM trainings WHERE id = ?');
$stmt->execute([$training_id]);
$training = $stmt->fetch();

if (!$training) {
    die('Training program not found.');
}

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $farmer_id = $_POST['farmer_id'] ?? 0;
    
    // Check if already enrolled
    $check = $pdo->prepare('SELECT * FROM enrollment WHERE farmer_id = ? AND training_id = ?');
    $check->execute([$farmer_id, $training_id]);
    
    if ($check->fetch()) {
        $msg = 'Farmer is already enrolled in this program!';
    } else {
        $enroll = $pdo->prepare('INSERT INTO enrollment (farmer_id, training_id, enrollment_date) VALUES (?, ?, ?)');
        if ($enroll->execute([$farmer_id, $training_id, date('Y-m-d')])) {
            header('Location: training_details.php?id=' . $training_id);
            exit();
        } else {
            $msg = 'Failed to enroll farmer.';
        }
    }
}

// Get farmers NOT yet enrolled in this training
$farmers = $pdo->prepare('
    SELECT * FROM farmers 
    WHERE id NOT IN (SELECT farmer_id FROM enrollment WHERE training_id = ?) 
    ORDER BY name ASC
');
$farmers->execute([$training_id]);
$available_farmers = $farmers->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enroll Farmer | FTMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>

    <main class="main-content">
        <header class="fade-in">
            <h1>Enroll Farmer</h1>
            <p style="color: #666;">Adding participant to: <strong><?php echo htmlspecialchars($training['title']); ?></strong></p>
        </header>

        <section class="glass fade-in" style="max-width: 500px; padding: 30px; margin-top: 30px;">
            <?php if ($msg): ?>
                <div style="padding: 10px; background: #ffebee; color: #d32f2f; margin-bottom: 20px; border-radius: 8px;">
                    <?php echo $msg; ?>
                </div>
            <?php endif; ?>

            <form action="enroll_farmer.php?training_id=<?php echo $training_id; ?>" method="POST">
                <div class="form-group">
                    <label>Select Farmer</label>
                    <select name="farmer_id" required style="width: 100%; padding: 12px; border-radius: 8px; border: 1px solid #ddd;">
                        <option value="">-- Select Farmer --</option>
                        <?php foreach ($available_farmers as $f): ?>
                            <option value="<?php echo $f['id']; ?>"><?php echo htmlspecialchars($f['name']); ?> (<?php echo htmlspecialchars($f['location']); ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div style="margin-top: 20px; display: flex; gap: 10px;">
                    <button type="submit" class="btn btn-primary" style="flex: 1;">Confirm Enrollment</button>
                    <a href="training_details.php?id=<?php echo $training_id; ?>" class="btn glass" style="flex: 1; text-align: center; border: 1px solid #ddd;">Cancel</a>
                </div>
            </form>
        </section>
    </main>
    <?php include 'includes/footer.php'; ?>
</body>
</html>
