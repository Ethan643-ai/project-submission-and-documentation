<?php
// login.php
session_start();
require_once 'config/database.php';

$error = '';
$success = '';

if (isset($_GET['registered']) && $_GET['registered'] === '1') {
    $success = 'Registration successful. You can now log in.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username && $password) {
        try {
            $stmt = $pdo->prepare('SELECT id, password, full_name, role FROM users WHERE username = ?');
            $stmt->execute([$username]);
            $user = $stmt->fetch();
        } catch (Exception $e) {
            $error = 'Login error: ' . $e->getMessage();
            $user = false;
        }

        if ($user && password_verify($password, $user['password'])) {
            // Record success
            try {
                $attempt_stmt = $pdo->prepare('INSERT INTO login_attempts (username, ip_address, status) VALUES (?, ?, "Success")');
                $attempt_stmt->execute([$username, $_SERVER['REMOTE_ADDR']]);
            } catch (Exception $e) {
                // ignore logging failure
            }

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            
            if ($user['role'] === 'trainer') {
                header('Location: trainer_dashboard.php');
            } elseif ($user['role'] === 'farmer') {
                header('Location: farmer_dashboard.php');
            } else {
                header('Location: dashboard.php');
            }
            exit();
        } else {
            // Record failure
            try {
                $attempt_stmt = $pdo->prepare('INSERT INTO login_attempts (username, ip_address, status) VALUES (?, ?, "Failure")');
                $attempt_stmt->execute([$username, $_SERVER['REMOTE_ADDR']]);
            } catch (Exception $e) {
                // ignore logging failure
            }
            
            $error = 'Invalid username or password.';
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
    <title>Login | Farmer Training Follow-Up System</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
</head>
<body class="login-bg">
    <div class="login-container">
        <div class="login-card glass fade-in">
            <div class="logo-area" style="margin-bottom: 20px;">
                <h2 style="color: var(--primary-color); margin-bottom: 5px;">FTMS</h2>
                <p style="font-size: 0.8rem; color: #666;">Farmer Training Management System</p>
            </div>
            <h1>Welcome Back</h1>
            <?php if ($success): ?>
                <div style="color: #2e7d32; margin-bottom: 20px; font-size: 0.9rem; padding: 10px; background: #e8f5e9; border-radius: 8px;">
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="error-msg" style="color: #d32f2f; margin-bottom: 20px; font-size: 0.9rem;">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            <form action="login.php" method="POST">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" placeholder="Enter username" required>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="Enter password" required>
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 10px;">Login</button>
            </form>
            <div style="margin-top: 30px; font-size: 0.8rem; color: #777;">
                Sustainable Follow-Up & Monitoring System
            </div>
        </div>
    </div>
    <?php include 'includes/footer.php'; ?>
</body>
</html>
