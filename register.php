<?php
// register.php
session_start();
require_once 'config/database.php';

$error = '';
$success = '';
$form = [
    'role' => 'staff',
    'username' => '',
    'full_name' => '',
    'gender' => '',
    'age' => '',
    'location' => '',
    'contact' => '',
    'trainer_id' => '',
    'crop_grown' => '',
];

// Fetch available trainers for farmer assignment
try {
    $trainers_stmt = $pdo->query('SELECT id, full_name FROM users WHERE role = "trainer"');
    $trainers = $trainers_stmt->fetchAll();
} catch (Exception $e) {
    $trainers = [];
    $error = 'Could not load trainers: ' . $e->getMessage();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role = trim($_POST['role'] ?? 'staff');
    $username = trim($_POST['username'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $form['role'] = $role;
    $form['username'] = $username;
    $form['full_name'] = $full_name;
    $form['gender'] = trim($_POST['gender'] ?? '');
    $form['age'] = trim($_POST['age'] ?? '');
    $form['location'] = trim($_POST['location'] ?? '');
    $form['contact'] = trim($_POST['contact'] ?? '');
    $form['trainer_id'] = trim($_POST['trainer_id'] ?? '');
    $form['crop_grown'] = trim($_POST['crop_grown'] ?? '');

    if ($role && $username && $full_name && $password) {
        if ($password !== $confirm_password) {
            $error = 'Passwords do not match.';
        } else {
            // Check if username exists
            $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ?');
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                $error = 'Username already taken.';
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                try {
                    $pdo->beginTransaction();
                    
                    $insert = $pdo->prepare('INSERT INTO users (username, full_name, password, role) VALUES (?, ?, ?, ?)');
                    $insert->execute([$username, $full_name, $hashed_password, $role]);
                    $user_id = $pdo->lastInsertId();

                    // If role is farmer, also create a farmer profile
                    if ($role === 'farmer') {
                        $gender = $form['gender'];
                        $age = $form['age'];
                        $location = $form['location'];
                        $contact = $form['contact'];
                        $trainer_id = $form['trainer_id'] !== '' ? $form['trainer_id'] : null;
                        $crop_grown = $form['crop_grown'];

                        if ($gender && $age && $location) {
                            $stmt = $pdo->prepare('INSERT INTO farmers (user_id, name, gender, age, location, contact, trainer_id, crop_grown) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
                            $stmt->execute([$user_id, $full_name, $gender, $age, $location, $contact, $trainer_id, $crop_grown]);
                        } else {
                            throw new Exception('Missing required farmer details.');
                        }
                    }
                    
                    $pdo->commit();
                    header('Location: login.php?registered=1');
                    exit();
                } catch (Exception $e) {
                    $pdo->rollBack();
                    $error = 'Registration failed: ' . $e->getMessage();
                }
            }
        }
    } else {
        $error = 'Please fill in all fields.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | FTMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
</head>
<body class="login-bg">
    <div class="login-container">
        <div class="login-card glass fade-in" style="max-width: 450px;">
            <div class="logo-area" style="margin-bottom: 20px;">
                <h2 style="color: var(--primary-color);">Create Account</h2>
                <p style="font-size: 0.8rem; color: #666;">Join the Farmer Training Management System</p>
            </div>

            <?php if ($error): ?>
                <div style="color: #d32f2f; margin-bottom: 20px; font-size: 0.9rem; padding: 10px; background: #ffebee; border-radius: 8px;">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div style="color: #2e7d32; margin-bottom: 20px; font-size: 0.9rem; padding: 10px; background: #e8f5e9; border-radius: 8px;">
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <form action="register.php" method="POST">
                <div class="form-group">
                    <label for="role">Register As</label>
                    <select id="role" name="role" required onchange="toggleFarmerFields()" style="width: 100%; padding: 12px; border-radius: 8px; border: 1px solid #ddd; background: white;">
                        <option value="staff" <?php echo $form['role'] === 'staff' ? 'selected' : ''; ?>>Employee / Staff</option>
                        <option value="trainer" <?php echo $form['role'] === 'trainer' ? 'selected' : ''; ?>>Trainer</option>
                        <option value="farmer" <?php echo $form['role'] === 'farmer' ? 'selected' : ''; ?>>Farmer</option>
                    </select>
                </div>

                <!-- Farmer Specific Fields -->
                <div id="wrapper-farmer-fields" style="display: none;">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div class="form-group">
                            <label for="gender">Gender *</label>
                            <select id="gender" name="gender" style="width: 100%; padding: 12px; border-radius: 8px; border: 1px solid #ddd; background: white;">
                                <option value="">Select Gender</option>
                                <option value="Male" <?php echo $form['gender'] === 'Male' ? 'selected' : ''; ?>>Male</option>
                                <option value="Female" <?php echo $form['gender'] === 'Female' ? 'selected' : ''; ?>>Female</option>
                                <option value="Other" <?php echo $form['gender'] === 'Other' ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="age">Age *</label>
                            <input type="number" id="age" name="age" placeholder="Enter age" value="<?php echo htmlspecialchars($form['age']); ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="location">Location / Sub-county *</label>
                        <input type="text" id="location" name="location" placeholder="E.g. Busia Town" value="<?php echo htmlspecialchars($form['location']); ?>">
                    </div>

                    <div class="form-group">
                        <label for="contact">Contact Number</label>
                        <input type="text" id="contact" name="contact" placeholder="E.g. +256..." value="<?php echo htmlspecialchars($form['contact']); ?>">
                    </div>

                    <div class="form-group">
                        <label for="trainer_id">Assigned Trainer</label>
                        <select id="trainer_id" name="trainer_id" style="width: 100%; padding: 12px; border-radius: 8px; border: 1px solid #ddd; background: white;">
                            <option value="">Select Trainer (Optional)</option>
                            <?php foreach ($trainers as $trainer): ?>
                                <option value="<?php echo $trainer['id']; ?>" <?php echo (string)$form['trainer_id'] === (string)$trainer['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($trainer['full_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="crop_grown">Crop Grown</label>
                        <input type="text" id="crop_grown" name="crop_grown" placeholder="E.g. Maize, Coffee, etc." value="<?php echo htmlspecialchars($form['crop_grown']); ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label for="full_name">Full Name</label>
                    <input type="text" id="full_name" name="full_name" required placeholder="E.g. John Doe" value="<?php echo htmlspecialchars($form['full_name']); ?>">
                </div>
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required placeholder="Choose a username" value="<?php echo htmlspecialchars($form['username']); ?>">
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" required placeholder="••••••••">
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Confirm</label>
                        <input type="password" id="confirm_password" name="confirm_password" required placeholder="••••••••">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 20px; padding: 15px;">Create Account</button>
            </form>
            <div style="margin-top: 25px; font-size: 0.9rem; color: #666;">
                Already have an account? <a href="login.php" style="color: var(--primary-color); font-weight: 600;">Log In</a>
            </div>
        </div>
    </div>
    
    <script>
    function toggleFarmerFields() {
        const role = document.getElementById('role').value;
        const fields = document.getElementById('wrapper-farmer-fields');
        const farmerInputs = fields.querySelectorAll('input, select');
        
        if (role === 'farmer') {
            fields.style.display = 'block';
            farmerInputs.forEach(input => {
                if (input.id === 'gender' || input.id === 'age' || input.id === 'location') {
                    input.required = true;
                }
            });
        } else {
            fields.style.display = 'none';
            farmerInputs.forEach(input => {
                input.required = false;
            });
        }
    }
    // Initialize state
    document.addEventListener('DOMContentLoaded', toggleFarmerFields);
    </script>

    <?php include 'includes/footer.php'; ?>
</body>
</html>
