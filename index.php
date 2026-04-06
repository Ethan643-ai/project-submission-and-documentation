<?php
// index.php - Premium Landing Page
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FTMS | Sustainable Farmer Training Follow-Up</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Outfit', sans-serif; }
        .hero {
            height: 90vh;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            padding: 20px;
            background: url('https://images.unsplash.com/photo-1500382017468-9049fed747ef?auto=format&fit=crop&q=80&w=1920') no-repeat center center/cover;
            position: relative;
        }
        .hero::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: linear-gradient(rgba(0,0,0,0.4), rgba(46, 125, 50, 0.7));
        }
        .hero-content {
            position: relative;
            z-index: 1;
            color: white;
            max-width: 800px;
        }
        .hero h1 {
            font-size: 4rem;
            font-weight: 800;
            margin-bottom: 20px;
            color: white;
            text-shadow: 0 4px 10px rgba(0,0,0,0.3);
        }
        .hero p {
            font-size: 1.2rem;
            margin-bottom: 30px;
            opacity: 0.9;
        }
        .nav-landing {
            position: absolute;
            top: 0; width: 100%;
            padding: 30px 50px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            z-index: 10;
        }
        .features {
            padding: 80px 50px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            max-width: 1200px;
            margin: 0 auto;
        }
        .feature-card {
            padding: 40px;
            text-align: center;
            transition: transform 0.3s ease;
        }
        .feature-card:hover { border-color: var(--primary-color); transform: translateY(-10px); }
        .feature-icon { font-size: 2.5rem; margin-bottom: 20px; }
    </style>
</head>
<body>
    <nav class="nav-landing">
        <h2 style="color: white;">FTMS</h2>
        <div>
            <a href="login.php" class="btn glass" style="color: white; border: 1px solid rgba(255,255,255,0.3); margin-right: 15px;">Sign In</a>
            <a href="register.php" class="btn btn-primary">Get Started</a>
        </div>
    </nav>

    <header class="hero">
        <div class="hero-content fade-in">
            <h1>Sustainably Tracking Agricultural Prosperity</h1>
            <p>Empower your training programs with technology-driven monitoring. Measure adoption rates, track practice evolution, and witness long-term economic impact.</p>
            <div style="display: flex; gap: 20px; justify-content: center;">
                <a href="register.php" class="btn btn-primary" style="padding: 15px 40px; font-size: 1.1rem;">Register for an Account</a>
                <a href="#features" class="btn glass" style="padding: 15px 40px; color: white;">Learn More</a>
            </div>
        </div>
    </header>

    <section id="features" class="features">
        <div class="feature-card glass fade-in">
            <div class="feature-icon">📊</div>
            <h3>IITA Adoption Tracking</h3>
            <p style="color: #666; margin-top: 15px;">Monitor the transition from training to practice with our adapted IITA monitoring framework.</p>
        </div>
        <div class="feature-card glass fade-in">
            <div class="feature-icon">🌱</div>
            <h3>Impact Measurement</h3>
            <p style="color: #666; margin-top: 15px;">Capture longitudinal data on yield increases and food security improvements per household.</p>
        </div>
        <div class="feature-card glass fade-in">
            <div class="feature-icon">📱</div>
            <h3>Field-Ready Mobile Access</h3>
            <p style="color: #666; margin-top: 15px;">Designed for staff on the go. Record follow-ups and upload data directly from the farm.</p>
        </div>
    </section>

    <section style="max-width: 1200px; margin: 0 auto 80px; padding: 0 50px;">
        <div class="glass objective-panel" style="padding: 35px;">
            <h2 style="margin-bottom: 12px;">Research Objective Fit</h2>
            <p style="color: #666; margin-bottom: 20px;">FTMS is designed to support sustainable monitoring and follow-up while translating adapted IITA monitoring ideas into a technology-based tracking system.</p>
            <div class="objective-grid">
                <div class="objective-card">
                    <div class="objective-kicker">General Objective</div>
                    <h3>Develop a sustainable monitoring and follow-up system</h3>
                    <p>FTMS captures follow-up visits, adoption records, trainer observations, notifications, and long-term impact indicators in one workflow.</p>
                </div>
                <div class="objective-card">
                    <div class="objective-kicker">Specific Objective I</div>
                    <h3>Develop and implement FTMS</h3>
                    <p>The platform supports registration, training management, follow-up tracking, field reporting, and analytics for real operational use.</p>
                </div>
                <div class="objective-card">
                    <div class="objective-kicker">Specific Objective II</div>
                    <h3>Integrate adapted IITA monitoring concepts</h3>
                    <p>The system follows a clear chain from training reach, to practice adoption, to outcomes such as yield, income, and food security change.</p>
                </div>
            </div>
        </div>
    </section>

    <?php include 'includes/footer.php'; ?>
</body>
</html>
