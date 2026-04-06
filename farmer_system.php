<?php
// farmer_system.php
// ======================
require_once __DIR__ . '/config/database.php';

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
$conn->set_charset($charset);

// Handle AJAX requests
if (isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'register') {
        $fullname = $_POST['fullname'];
        $phone = $_POST['phone'];
        $county = $_POST['county'];
        $village = $_POST['village'];
        $main_crop = $_POST['main_crop'];

        $stmt = $conn->prepare("INSERT INTO farmers (fullname, phone, county, village, main_crop) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $fullname, $phone, $county, $village, $main_crop);
        $success = $stmt->execute();
        $stmt->close();
        echo json_encode(["success" => $success]);
        exit;
    }

    if ($action === 'practice') {
        $farmer_id = $_POST['farmer_id'];
        $practice = $_POST['practice'];
        $status = $_POST['status'];

        $stmt = $conn->prepare("INSERT INTO practice_adoption (farmer_id, practice, status) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $farmer_id, $practice, $status);
        $success = $stmt->execute();
        $stmt->close();
        echo json_encode(["success" => $success]);
        exit;
    }

    if ($action === 'followup') {
        $farmer_id = $_POST['farmer_id'];
        $notes = $_POST['notes'];

        $stmt = $conn->prepare("INSERT INTO followups (farmer_id, notes) VALUES (?, ?)");
        $stmt->bind_param("is", $farmer_id, $notes);
        $success = $stmt->execute();
        $stmt->close();
        echo json_encode(["success" => $success]);
        exit;
    }
}

// Fetch counts for dashboard
$totalFarmers = 0;
$totalPractices = 0;
$adopted = 0;
$adoptionRate = '0%';
$pendingFollowUps = 0;

$result = $conn->query("SELECT COUNT(*) AS cnt FROM farmers");
if ($result) $totalFarmers = $result->fetch_assoc()['cnt'];

$result = $conn->query("SELECT COUNT(*) AS cnt FROM practice_adoption");
if ($result) $totalPractices = $result->fetch_assoc()['cnt'];

$result = $conn->query("SELECT COUNT(*) AS cnt FROM practice_adoption WHERE status='Adopted'");
if ($result) $adopted = $result->fetch_assoc()['cnt'];

$adoptionRate = 'No practice data yet';
if ($totalPractices > 0) {
    $adoptionRate = round(($adopted/$totalPractices)*100) . '%';
}

$result = $conn->query("SELECT COUNT(*) AS cnt FROM followups WHERE notes IS NULL OR notes=''");
if ($result) $pendingFollowUps = $result->fetch_assoc()['cnt'];

$adoptionComment = 'No practice adoption data yet.';
if ($totalPractices > 0) {
    $pct = round(($adopted / $totalPractices) * 100);
    if ($pct >= 80) {
        $adoptionComment = 'Great progress: strong adoption across practices.';
    } elseif ($pct >= 50) {
        $adoptionComment = 'Moderate adoption: focus on training and follow-up for improvement.';
    } else {
        $adoptionComment = 'Low adoption: additional training and support needed.';
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Farmer Training Follow-Up System</title>
<style>
body { font-family: Arial, Helvetica, sans-serif; margin: 0; background: #f4f6f9; }
header { background: linear-gradient(180deg, #2e7d32, #1b5e20); color: white; padding: 30px; position: relative; }
header .auth-links { position: absolute; left: 20px; top: 18px; display: flex; gap: 12px; }
header .auth-links a { color: white; font-weight: bold; text-decoration: none; padding: 8px 12px; border: 1px solid rgba(255,255,255,0.5); border-radius: 5px; }
header .auth-links a:hover { background: rgba(255,255,255,0.2); }
nav { background: #800080; padding: 12px; text-align: center; }
nav a { color: white; margin: 0 15px; font-weight: bold; cursor: pointer; text-decoration: none; }
nav a:hover { text-decoration: underline; }
.container { width: 85%; margin: 20px auto; background: white; padding: 25px; border-radius: 8px; }
.home-hero img { width: 100%; max-height: 350px; object-fit: cover; border-radius: 10px; margin-bottom: 20px; }
.home-hero h2 { color: #2e7d32; text-align: center; }
.objective { margin-bottom: 30px; }
.objective img { width: 100%; max-height: 250px; object-fit: cover; border-radius: 8px; }
.objective h3 { color: #2e7d32; }
.cards { display: flex; gap: 20px; flex-wrap: wrap; }
.card { flex: 1; min-width: 200px; padding: 20px; border-radius: 10px; color: white; text-align: center; }
.green { background: #2e7d32; }
.blue { background: #1565c0; }
.orange { background: #ef6c00; }
.pink { background: #ad1457; }
.training-item { margin-bottom: 20px; text-align: center; }
.training-item img { width: 100%; max-height: 200px; object-fit: cover; border-radius: 8px; margin-bottom: 10px; }
input, select, textarea { width: 100%; padding: 8px; margin-top: 5px; margin-bottom: 10px; }
button { padding: 10px 20px; background: #2e7d32; color: white; border: none; cursor: pointer; }
button:hover { background: #1b5e20; }
section { display: none; }
section.active { display: block; }
footer { background: #2e7d32; color: white; text-align: center; padding: 10px; }
</style>
</head>
<body>

<header>
    <div class="auth-links">
        <a href="login.php">Login</a>
        <a href="register.php">Sign Up</a>
    </div>
    <h1 style="margin:0; text-align:center;">Farmer Training Follow-Up System</h1>
    <p style="margin:6px 0 0 0; text-align:center;">Monitoring Practice Adoption & Post-Training Impact</p>
</header>

<nav>
    <a onclick="showSection('home')">Home</a>
    <a onclick="showSection('register')">Register</a>
    <a onclick="showSection('training')">Trainings</a>
    <a onclick="showSection('practice')">Practice Adoption</a>
    <a onclick="showSection('followup')">Follow-Up</a>
    <a onclick="showSection('dashboard')">Dashboard</a>
</nav>

<div class="container">

<!-- HOME -->
<section id="home" class="active">
    <div class="home-hero">
        <img src="https://images.unsplash.com/photo-1500937386664-56d1dfef3854?auto=format&fit=crop&w=800&q=80" alt="Farming Overview">
        <h2>Improving Farmer Training Impact</h2>
        <p>
            This system supports agricultural organizations in monitoring
            farmers after training workshops and evaluating long-term adoption
            of improved farming practices.
        </p>
    </div>
</section>

<!-- REGISTER -->
<section id="register">
    <h2>Farmer Registration</h2>
    <input type="text" id="fullname" placeholder="Full Name">
    <input type="text" id="phone" placeholder="Phone Number">
    <input type="text" id="county" placeholder="County">
    <input type="text" id="village" placeholder="Village">
    <input type="text" id="main_crop" placeholder="Main Crop">
    <button onclick="registerUser()">Register</button>
</section>

<!-- TRAININGS -->
<section id="training">
    <h2>Training Workshops and Capacity Building Programs</h2>
    <div class="training-item">
        <img src="https://images.unsplash.com/photo-1604079627446-c0a434a8f418?auto=format&fit=crop&w=400&q=80" alt="Soil Fertility">
        <p>Soil Fertility Management</p>
    </div>
    <div class="training-item">
        <img src="https://images.unsplash.com/photo-1581091870627-3f089c3d1b2c?auto=format&fit=crop&w=400&q=80" alt="Pest Control">
        <p>Integrated Pest and Disease Control</p>
    </div>
    <div class="training-item">
        <img src="https://images.unsplash.com/photo-1591119703655-2c2f41a9efa3?auto=format&fit=crop&w=400&q=80" alt="Water Management">
        <p>Water Conservation and Irrigation</p>
    </div>
    <div class="training-item">
        <img src="https://images.unsplash.com/photo-1524593051-1d2a939f7db7?auto=format&fit=crop&w=400&q=80" alt="Market Access">
        <p>Market Access and Value Chains</p>
    </div>
    <div class="training-item">
        <img src="https://images.unsplash.com/photo-1532339142467-39dd3fd42fce?auto=format&fit=crop&w=400&q=80" alt="Climate Smart">
        <p>Climate-Smart Agriculture</p>
    </div>
    <div class="training-item">
        <img src="https://images.unsplash.com/photo-1499573908489-8f5fda9fd124?auto=format&fit=crop&w=400&q=80" alt="Nutrition">
        <p>Nutrition-Sensitive Farming</p>
    </div>
</section>

<!-- PRACTICE -->
<section id="practice">
    <h2>Practice Adoption Tracking</h2>
    <input type="number" id="practice_farmer_id" placeholder="Farmer ID">
    <input type="text" id="practice_name" placeholder="Practice">
    <select id="practice_status">
        <option>Adopted</option>
        <option>Partially Adopted</option>
        <option>Not Adopted</option>
    </select>
    <button onclick="savePractice()">Save Record</button>
</section>

<!-- FOLLOW-UP -->
<section id="followup">
    <h2>Follow-Up Records</h2>
    <input type="number" id="followup_farmer_id" placeholder="Farmer ID">
    <textarea id="followup_notes" placeholder="Enter follow-up notes"></textarea>
    <button onclick="saveFollowup()">Submit</button>
</section>

<!-- DASHBOARD -->
<section id="dashboard">
    <h2>System Dashboard</h2>
    <div class="cards">
        <div class="card green">
            <h3><?= $totalFarmers ?></h3>
            <p>Total Farmers</p>
        </div>
        <div class="card blue">
            <h3>6</h3>
            <p>Trainings</p>
        </div>
        <div class="card orange">
            <h3><?= $adoptionRate ?></h3>
            <p>Adoption Rate</p>
            <p style="font-size: 0.85rem; margin-top: 6px; color: #fff; opacity: 0.9;"><?= htmlspecialchars($adoptionComment) ?></p>
        </div>
        <div class="card pink">
            <h3><?= $pendingFollowUps ?></h3>
            <p>Pending Follow-Ups</p>
        </div>
    </div>
</section>

</div>

<footer>
© 2026 | Brian Muli | Farmer Training Follow-Up Project
</footer>

<script>
function showSection(id) {
    document.querySelectorAll("section").forEach(s => s.classList.remove("active"));
    document.getElementById(id).classList.add("active");
}

// Register Farmer
function registerUser() {
    const fullname = document.getElementById("fullname").value;
    const phone = document.getElementById("phone").value;
    const county = document.getElementById("county").value;
    const village = document.getElementById("village").value;
    const main_crop = document.getElementById("main_crop").value;

    if (!fullname) { alert("Enter name"); return; }

    fetch('farmer_system.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=register&fullname=${fullname}&phone=${phone}&county=${county}&village=${village}&main_crop=${main_crop}`
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) alert("Farmer registered!");
        else alert("Error saving farmer.");
    });
}

// Save Practice
function savePractice() {
    const farmer_id = document.getElementById("practice_farmer_id").value;
    const practice = document.getElementById("practice_name").value;
    const status = document.getElementById("practice_status").value;

    if (!farmer_id || !practice) { alert("Enter Farmer ID and Practice"); return; }

    fetch('farmer_system.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=practice&farmer_id=${farmer_id}&practice=${practice}&status=${status}`
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) alert("Practice saved!");
        else alert("Error saving practice.");
    });
}

// Save Followup
function saveFollowup() {
    const farmer_id = document.getElementById("followup_farmer_id").value;
    const notes = document.getElementById("followup_notes").value;

    if (!farmer_id || !notes) { alert("Enter Farmer ID and notes"); return; }

    fetch('farmer_system.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=followup&farmer_id=${farmer_id}&notes=${encodeURIComponent(notes)}`
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) alert("Follow-up saved!");
        else alert("Error saving follow-up.");
    });
}
</script>

</body>
</html>
