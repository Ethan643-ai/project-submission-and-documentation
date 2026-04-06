<?php
// add_followup.php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$farmers = $pdo->query('SELECT id, name, location FROM farmers ORDER BY name ASC')->fetchAll();
$practices = $pdo->query('SELECT id, name FROM practices ORDER BY category, name ASC')->fetchAll();

$msg = '';
$status = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $farmer_id = $_POST['farmer_id'] ?? '';
    $visit_date = $_POST['visit_date'] ?? '';
    $notes = $_POST['notes'] ?? '';
    $practice_adoptions = $_POST['practices'] ?? []; // Array of practice_id => status

    try {
        $pdo->beginTransaction();

        // 1. Insert Follow-up
        $stmt = $pdo->prepare('INSERT INTO followups (farmer_id, staff_id, visit_date, notes) VALUES (?, ?, ?, ?)');
        $stmt->execute([$farmer_id, $_SESSION['user_id'], $visit_date, $notes]);
        $followup_id = $pdo->lastInsertId();

        // 2. Insert Adoption Records
        $adopt_stmt = $pdo->prepare('INSERT INTO adoption_records (followup_id, practice_id, adoption_status) VALUES (?, ?, ?)');
        foreach ($practice_adoptions as $practice_id => $adoption_status) {
            if ($adoption_status) {
                $adopt_stmt->execute([$followup_id, $practice_id, $adoption_status]);
            }
        }

        // 3. Optional Impact Metrics (Yield/Income)
        if (!empty($_POST['yield_estimate']) || !empty($_POST['income_increase'])) {
            $impact_stmt = $pdo->prepare('INSERT INTO impact_metrics (followup_id, yield_estimate, income_increase, food_security_status) VALUES (?, ?, ?, ?)');
            $impact_stmt->execute([
                $followup_id,
                $_POST['yield_estimate'] ?: 0,
                $_POST['income_increase'] ?: 0,
                $_POST['food_security_status'] ?: 'Unknown'
            ]);
        }

        $pdo->commit();
        $msg = 'Follow-up visit and adoption tracking recorded successfully!';
        $status = 'success';
    } catch (Exception $e) {
        $pdo->rollBack();
        $msg = 'Error recording follow-up: ' . $e->getMessage();
        $status = 'error';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Record Follow-up | FTMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>

    <main class="main-content">
        <header class="fade-in">
            <h1>Record Follow-up Visit</h1>
            <p style="color: #666;">Monitor adoption of practices and record impact metrics</p>
        </header>

        <section class="glass fade-in" style="padding: 35px; margin-top: 30px; max-width: 900px;">
            <?php if ($msg): ?>
                <div style="padding: 15px; margin-bottom: 20px; border-radius: 8px; background-color: <?php echo $status === 'success' ? '#c8e6c9' : '#ffcdd2'; ?>; color: <?php echo $status === 'success' ? '#2e7d32' : '#c62828'; ?>;">
                    <?php echo $msg; ?>
                </div>
            <?php endif; ?>

            <form action="add_followup.php" method="POST">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 30px;">
                    <div>
                        <h3>General Information</h3>
                        <div class="form-group" style="margin-top: 15px;">
                            <label>Farmer *</label>
                            <select name="farmer_id" required style="width: 100%; padding: 12px; border-radius: 8px; border: 1px solid #ddd;">
                                <option value="">Select Farmer</option>
                                <?php foreach ($farmers as $farmer): ?>
                                    <option value="<?php echo $farmer['id']; ?>"><?php echo htmlspecialchars($farmer['name']); ?> (<?php echo htmlspecialchars($farmer['location']); ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Visit Date *</label>
                            <input type="date" name="visit_date" required value="<?php echo date('Y-m-d'); ?>">
                        </div>
                        <div class="form-group">
                            <label>Overall Notes</label>
                            <textarea name="notes" rows="4" style="width: 100%; padding: 12px; border-radius: 8px; border: 1px solid #ddd;"></textarea>
                        </div>
                    </div>

                    <div>
                        <h3>Impact Metrics (Impact Monitoring)</h3>
                        <div class="form-group" style="margin-top: 15px;">
                            <label>Estimated Yield Increase (kg/tons)</label>
                            <input type="number" step="0.01" name="yield_estimate" placeholder="0.00">
                        </div>
                        <div class="form-group">
                            <label>Estimated Monthly Income Increase ($)</label>
                            <input type="number" step="0.01" name="income_increase" placeholder="0.00">
                        </div>
                        <div class="form-group">
                            <label>Current Food Security Status</label>
                            <select name="food_security_status" style="width: 100%; padding: 12px; border-radius: 8px; border: 1px solid #ddd;">
                                <option value="Secure">Secure</option>
                                <option value="Moderately Secure">Moderately Secure</option>
                                <option value="Insecure">Insecure</option>
                            </select>
                        </div>
                    </div>
                </div>

                <h3>Practice Adoption Tracking (Adoption Measurement)</h3>
                <p style="font-size: 0.85rem; color: #666; margin-bottom: 15px;">Check the adoption status for each practice below:</p>
                <div style="background: rgba(46, 125, 50, 0.05); padding: 20px; border-radius: 12px; margin-bottom: 30px;">
                    <table style="background: transparent;">
                        <thead>
                            <tr>
                                <th>Practice</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($practices as $p): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($p['name']); ?></td>
                                    <td>
                                        <select name="practices[<?php echo $p['id']; ?>]" style="padding: 8px; border-radius: 6px; border: 1px solid #ddd;">
                                            <option value="">Not Applicable</option>
                                            <option value="Adopted">Adopted ✅</option>
                                            <option value="Partial">Partial ⚠️</option>
                                            <option value="Not Adopted">Not Adopted ❌</option>
                                        </select>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div style="text-align: right;">
                    <a href="monitoring.php" class="btn glass" style="margin-right: 10px; border: 1px solid #ddd;">Back to List</a>
                    <button type="submit" class="btn btn-primary" style="padding: 12px 40px;">Save Follow-up Data</button>
                </div>
            </form>
        </section>
    </main>
    <?php include 'includes/footer.php'; ?>
</body>
</html>
