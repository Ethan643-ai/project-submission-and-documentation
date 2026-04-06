<?php
// farmers.php
session_start();
require_once 'config/database.php';
require_once 'includes/crud.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$farmerCrud = new FarmerCRUD($pdo);

$msg = '';
if (isset($_GET['delete_id']) && $_SESSION['role'] === 'admin') {
    $delete_id = filter_input(INPUT_GET, 'delete_id', FILTER_VALIDATE_INT);
    if ($delete_id) {
        if ($farmerCrud->delete($delete_id)) {
            $msg = "Farmer deleted successfully.";
        } else {
            $msg = "Error deleting farmer.";
        }
    }
}

$search = $_GET['search'] ?? '';

if ($search) {
    $farmers = $farmerCrud->search(['name', 'location'], $search, [], 'name', 'ASC');
} else {
    $farmers = $farmerCrud->read([], 'name', 'ASC');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Farmers | FTMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
</head>
<body class="app-reflect-bg page-farmers">
    <?php include 'includes/sidebar.php'; ?>

    <main class="main-content">
        <header class="fade-in" style="display: flex; justify-content: space-between; align-items: flex-end;">
            <div>
                <h1>Farmer Directory</h1>
                <p style="color: #666;">View and manage all registered farmers</p>
            </div>
            <div style="display: flex; gap: 10px;">
                <?php if ($_SESSION['role'] === 'trainer' || $_SESSION['role'] === 'admin'): ?>
                    <a href="download_farmers.php" class="btn glass" style="border: 1px solid var(--primary-color); color: var(--primary-color);" target="_blank">📥 Download Farmer Data (PDF)</a>
                    <a href="add_farmer.php" class="btn btn-primary">+ Register New Farmer</a>
                <?php endif; ?>
            </div>
        </header>

        <?php if ($msg): ?>
            <div class="fade-in" style="margin-top: 20px; padding: 15px; background: #e8f5e9; border: 1px solid var(--primary-color); color: var(--primary-color); border-radius: 8px;">
                <?php echo htmlspecialchars($msg); ?>
            </div>
        <?php endif; ?>

        <section class="glass fade-in" style="padding: 25px; margin-top: 30px;">
            <form action="farmers.php" method="GET" style="display: flex; gap: 10px; margin-bottom: 20px;">
                <input type="text" name="search" placeholder="Search by name or location..." value="<?php echo htmlspecialchars($search); ?>" style="flex: 1; padding: 10px; border-radius: 8px; border: 1px solid #ddd;">
                <button type="submit" class="btn btn-primary" style="padding: 10px 30px;">Search</button>
            </form>

            <table>
                <thead>
                    <tr>
                        <th>Farmer ID</th>
                        <th>Full Name</th>
                        <th>Gender</th>
                        <th>Age</th>
                        <th>Location</th>
                        <th>Contact</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($farmers)): ?>
                        <tr>
                            <td colspan="7" style="text-align: center;">No farmers found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($farmers as $farmer): ?>
                            <tr>
                                <td>#<?php echo str_pad($farmer['id'], 4, '0', STR_PAD_LEFT); ?></td>
                                <td><a href="farmer_details.php?id=<?php echo $farmer['id']; ?>" style="text-decoration: none; color: inherit;"><strong><?php echo htmlspecialchars($farmer['name']); ?></strong></a></td>
                                <td><?php echo $farmer['gender']; ?></td>
                                <td><?php echo $farmer['age']; ?></td>
                                <td><?php echo htmlspecialchars($farmer['location']); ?></td>
                                <td><?php echo htmlspecialchars($farmer['contact']); ?></td>
                                <td>
                                    <a href="farmer_details.php?id=<?php echo $farmer['id']; ?>" style="color: var(--primary-color); font-weight: 600;">Details</a>
                                    <?php if ($_SESSION['role'] === 'admin'): ?>
                                        <span style="color: #ddd; margin: 0 5px;">|</span>
                                        <a href="?delete_id=<?php echo $farmer['id']; ?>" onclick="return confirm('Are you sure you want to delete this farmer? All related data may be lost.');" style="color: #d32f2f; font-weight: 600; text-decoration: none;">Delete</a>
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
