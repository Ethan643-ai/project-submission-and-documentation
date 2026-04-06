<?php
// add_farmer.php
session_start();
require_once 'config/database.php';
require_once 'includes/notifications.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

if ($_SESSION['role'] === 'staff') {
    header('Location: farmers.php');
    exit();
}

$msg = '';
$status = '';

// Fetch available trainers
$trainers_stmt = $pdo->query('SELECT id, full_name FROM users WHERE role = "trainer"');
$trainers = $trainers_stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $gender = $_POST['gender'] ?? '';
    $age = $_POST['age'] ?? '';
    $location = $_POST['location'] ?? '';
    $contact = $_POST['contact'] ?? '';
    $trainer_id = $_POST['trainer_id'] ?: null;
    $crop_grown = $_POST['crop_grown'] ?? '';

    if ($name && $gender && $age && $location) {
        $stmt = $pdo->prepare('INSERT INTO farmers (name, gender, age, location, contact, trainer_id, crop_grown) VALUES (?, ?, ?, ?, ?, ?, ?)');
        if ($stmt->execute([$name, $gender, $age, $location, $contact, $trainer_id, $crop_grown])) {
            $farmer_id = $pdo->lastInsertId();
            notify_new_farmer_registration($farmer_id);
            $msg = 'Farmer registered successfully!';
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
    <title>Add Farmer | FTMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>

    <main class="main-content">
        <header class="fade-in">
            <h1>Register New Farmer</h1>
            <p style="color: #666;">Onboard a new farmer into the tracking system</p>
        </header>

        <section class="glass fade-in" style="max-width: 600px; padding: 35px; margin-top: 30px;">
            <?php if ($msg): ?>
                <div style="padding: 15px; margin-bottom: 20px; border-radius: 8px; background-color: <?php echo $status === 'success' ? '#c8e6c9' : '#ffcdd2'; ?>; color: <?php echo $status === 'success' ? '#2e7d32' : '#c62828'; ?>;">
                    <?php echo $msg; ?>
                </div>
            <?php endif; ?>

            <form action="add_farmer.php" method="POST">
                <div class="form-group">
                    <label for="name">Full Name *</label>
                    <input type="text" id="name" name="name" required placeholder="Enter farmer's full name">
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div class="form-group">
                        <label for="gender">Gender *</label>
                        <select id="gender" name="gender" required style="width: 100%; padding: 12px; border-radius: 8px; border: 1px solid #ddd; background: white;">
                            <option value="">Select Gender</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="age">Age *</label>
                        <input type="number" id="age" name="age" required placeholder="Enter age">
                    </div>
                </div>

                <div class="form-group">
                    <label for="location">Location / Sub-county *</label>
                    <input type="text" id="location" name="location" required placeholder="E.g. Busia Town">
                </div>

                <div class="form-group">
                    <label for="contact">Contact Number</label>
                    <input type="text" id="contact" name="contact" placeholder="E.g. +256...">
                </div>

                <div class="form-group">
                    <label for="trainer_id">Assigned Trainer</label>
                    <select id="trainer_id" name="trainer_id" style="width: 100%; padding: 12px; border-radius: 8px; border: 1px solid #ddd; background: white;">
                        <option value="">Select Trainer (Optional)</option>
                        <?php foreach ($trainers as $trainer): ?>
                            <option value="<?php echo $trainer['id']; ?>"><?php echo htmlspecialchars($trainer['full_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="crop_grown">Crop Grown</label>
                    <input type="text" id="crop_grown" name="crop_grown" placeholder="E.g. Maize, Coffee, etc.">
                </div>

                <div style="margin-top: 20px; display: flex; gap: 10px;">
                    <button type="submit" class="btn btn-primary" style="flex: 1;">Register Farmer</button>
                    <a href="farmers.php" class="btn glass" style="flex: 1; text-align: center; border: 1px solid #ddd;">Cancel</a>
                </div>
            </form>
        </section>
    </main>
    <?php include 'includes/footer.php'; ?>
</body>
</html>
