<?php
// monitoring.php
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
        $stmt = $pdo->prepare('DELETE FROM followups WHERE id = ?');
        if ($stmt->execute([$delete_id])) {
            $msg = "Follow-up record deleted successfully.";
        } else {
            $msg = "Error deleting record.";
        }
    }
}

$followups = $pdo->query('
    SELECT f.*, fr.name as farmer_name, fr.location as farmer_location, u.full_name as staff_name 
    FROM followups f 
    JOIN farmers fr ON f.farmer_id = fr.id 
    JOIN users u ON f.staff_id = u.id 
    ORDER BY f.visit_date DESC
')->fetchAll();

$placeholderNotes = [
    'Auto-generated placeholder follow-up for this farmer.',
];

// Hide placeholder follow-ups and the specific "date 26" visitation record for Masa as requested.
$followups = array_values(array_filter($followups, function ($row) {
    if (in_array(trim((string)$row['notes']), [
        'Auto-generated placeholder follow-up for this farmer.',
    ], true)) {
        return false;
    }

    if (stripos((string)$row['farmer_name'], 'masa') === false) {
        return true;
    }

    return (int)date('d', strtotime($row['visit_date'])) !== 26;
}));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monitoring & Follow-Ups | FTMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="app-reflect-bg page-monitoring">
    <?php include 'includes/sidebar.php'; ?>

    <main class="main-content">
        <header class="fade-in" style="display: flex; justify-content: space-between; align-items: flex-end;">
            <div>
                <h1>Monitoring & Follow-Ups</h1>
                <p style="color: #666;">Track practice adoption and training impact</p>
            </div>
            <a href="add_followup.php" class="btn btn-primary">+ Record Follow-up Visit</a>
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
                        <th>Date</th>
                        <th>Farmer</th>
                        <th>Field Staff</th>
                        <th>Adoption Tracking</th>
                        <th>Notes</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($followups)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center;">No follow-up visits recorded yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($followups as $f): 
                            $adoption_count = $pdo->prepare('SELECT COUNT(*) FROM adoption_records WHERE followup_id = ? AND adoption_status = "Adopted"');
                            $adoption_count->execute([$f['id']]);
                            $adopted = $adoption_count->fetchColumn();

                            $total_tracked = $pdo->prepare('SELECT COUNT(*) FROM adoption_records WHERE followup_id = ?');
                            $total_tracked->execute([$f['id']]);
                            $total = $total_tracked->fetchColumn();
                            $displayNotes = in_array(trim((string)$f['notes']), $placeholderNotes, true) ? '' : (string)$f['notes'];
                        ?>
                            <tr>
                                <td><?php echo date('M d, Y', strtotime($f['visit_date'])); ?></td>
                                <td><strong><?php echo htmlspecialchars($f['farmer_name']); ?></strong> <br><small style="color: #666;"><?php echo htmlspecialchars($f['farmer_location']); ?></small></td>
                                <td><?php echo htmlspecialchars($f['staff_name']); ?></td>
                                <td>
                                    <?php if ($total > 0): ?>
                                        <?php
                                            $adoption_rate = ($adopted / $total) * 100;
                                            if ($adoption_rate >= 70) {
                                                $adoption_label = 'Adopted';
                                                $adoption_color = '#2e7d32';
                                            } elseif ($adoption_rate >= 40) {
                                                $adoption_label = 'Adapting';
                                                $adoption_color = '#1976d2';
                                            } else {
                                                $adoption_label = 'Less Adopted';
                                                $adoption_color = '#f57c00';
                                            }
                                        ?>
                                        <div style="font-size: 0.85rem; color: var(--primary-color); font-weight: 600;">
                                            <?php echo $adopted; ?> / <?php echo $total; ?> Practices Adopted
                                        </div>
                                        <div style="font-size: 0.75rem; color: <?php echo $adoption_color; ?>; font-weight: bold;">
                                            <?php echo $adoption_label; ?>
                                        </div>
                                    <?php else: ?>
                                        <div style="font-size: 0.75rem; color: #ff9800; font-weight: bold;">Adapting</div>
                                    <?php endif; ?>
                                </td>
                                <td style="max-width: 200px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; font-size: 0.9rem; color: #666;">
                                    <?php echo $displayNotes !== '' ? htmlspecialchars($displayNotes) : 'No notes'; ?>
                                </td>
                                <td>
                                    <a href="followup_details.php?id=<?php echo $f['id']; ?>" style="color: var(--primary-color); font-weight: 600;">View Report</a>
                                    <?php if ($_SESSION['role'] === 'admin'): ?>
                                        <span style="color: #ddd; margin: 0 5px;">|</span>
                                        <a href="?delete_id=<?php echo $f['id']; ?>" onclick="return confirm('Are you sure you want to delete this follow-up record?');" style="color: #d32f2f; font-weight: 600; text-decoration: none;">Delete</a>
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
