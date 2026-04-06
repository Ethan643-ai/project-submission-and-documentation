<?php
// practices.php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_practice'])) {
    $name = $_POST['name'] ?? '';
    $description = $_POST['description'] ?? '';
    $category = $_POST['category'] ?? '';

    if ($name) {
        $stmt = $pdo->prepare('INSERT INTO practices (name, description, category) VALUES (?, ?, ?)');
        $stmt->execute([$name, $description, $category]);
        $msg = 'Practice added successfully!';
    }
}

$practices = $pdo->query('SELECT * FROM practices ORDER BY category, name ASC')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agricultural Practices | FTMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>

    <main class="main-content">
        <header class="fade-in">
            <h1>Agricultural Practices</h1>
            <p style="color: #666;">Define practices to track for adoption and impact</p>
        </header>

        <section style="display: grid; grid-template-columns: 1fr 2fr; gap: 30px; margin-top: 30px;">
            <div class="glass fade-in" style="padding: 25px; height: fit-content;">
                <h3>Add New Practice</h3>
                <?php if ($msg): ?>
                    <div style="color: green; margin-bottom: 15px; font-weight: 600;"><?php echo $msg; ?></div>
                <?php endif; ?>
                <form action="practices.php" method="POST">
                    <div class="form-group">
                        <label>Practice Name</label>
                        <input type="text" name="name" required placeholder="E.g. Row Planting">
                    </div>
                    <div class="form-group">
                        <label>Category</label>
                        <select name="category" style="width: 100%; padding: 12px; border-radius: 8px; border: 1px solid #ddd;">
                            <option value="Agronomy">Agronomy</option>
                            <option value="Pest Management">Pest Management</option>
                            <option value="Post-Harvest">Post-Harvest</option>
                            <option value="Business/Marketing">Business/Marketing</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" rows="3" style="width: 100%; padding: 12px; border-radius: 8px; border: 1px solid #ddd;"></textarea>
                    </div>
                    <button type="submit" name="add_practice" class="btn btn-primary" style="width: 100%;">Add Practice</button>
                </form>
            </div>

            <div class="glass fade-in" style="padding: 25px;">
                <h3>Practice List</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Practice</th>
                            <th>Category</th>
                            <th>Description</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($practices)): ?>
                            <tr>
                                <td colspan="3" style="text-align: center;">No practices defined yet.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($practices as $p): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($p['name']); ?></strong></td>
                                    <td><span style="background: #e8f5e9; padding: 2px 8px; border-radius: 4px; font-size: 0.85rem;"><?php echo htmlspecialchars($p['category']); ?></span></td>
                                    <td style="font-size: 0.9rem; color: #555;"><?php echo htmlspecialchars($p['description']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
    <?php include 'includes/footer.php'; ?>
</body>
</html>
