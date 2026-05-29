<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'db_connect.php';

// Fetch available services dynamically for the treatment menu section
$services_query = "SELECT * FROM services ORDER BY id ASC";
$services_result = $conn->query($services_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Luminescence - Premium Aesthetics & Wellness</title>
    <style>
        :root {
            --bg-color: #0d0d0d;
            --card-bg: #141414;
            --accent: #c5a059;
            --accent-hover: #e1b96c;
            --text-main: #f2f2f2;
            --text-muted: #a6a6a6;
            --border: #26231c;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            background-color: var(--bg-color);
            color: var(--text-main);
            font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, sans-serif;
            line-height: 1.6;
        }

        /* Luxury Header & Navigation */
        header {
            background-color: rgba(20, 20, 20, 0.95);
            border-bottom: 1px solid var(--border);
            position: sticky;
            top: 0;
            z-index: 1000;
            backdrop-filter: blur(10px);
        }

        .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px;
        }

        .logo h1 {
            color: var(--accent);
            font-weight: 300;
            letter-spacing: 4px;
            font-size: 24px;
            text-transform: uppercase;
        }

        .nav-links {
            display: flex;
            gap: 30px;
            list-style: none;
            align-items: center;
        }

        .nav-links a {
            color: var(--text-muted);
            text-decoration: none;
            text-transform: uppercase;
            font-size: 13px;
            letter-spacing: 1px;
            transition: color 0.3s;
        }

        .nav-links a:hover {
            color: var(--accent);
        }

        .cta-btn {
            background-color: var(--accent);
            color: #0d0d0d;
            padding: 10px 22px;
            border-radius: 4px;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 12px;
            letter-spacing: 1px;
            text-decoration: none;
            transition: background-color 0.3s;
        }

        .cta-btn:hover {
            background-color: var(--accent-hover);
        }

        /* Hero Showcase Section */
        .hero {
            padding: 100px 20px;
            text-align: center;
            background: linear-gradient(rgba(13,13,13,0.8), rgba(13,13,13,0.95)), url('hero-bg.jpg') center/cover no-repeat;
            border-bottom: 1px solid var(--border);
        }

        .hero h2 {
            font-size: 48px;
            font-weight: 300;
            letter-spacing: 6px;
            color: var(--text-main);
            text-transform: uppercase;
            margin-bottom: 15px;
        }

        .hero p {
            color: var(--accent);
            font-size: 18px;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin-bottom: 40px;
            font-weight: 400;
        }

        /* Quick Info Bar Grid System */
        .info-grid {
            max-width: 1100px;
            margin: -50px auto 60px auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            padding: 0 20px;
        }

        .info-card {
            background-color: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 6px;
            padding: 25px;
            text-align: center;
            box-shadow: 0 15px 30px rgba(0,0,0,0.5);
            transition: transform 0.3s;
        }

        .info-card:hover {
            transform: translateY(-5px);
            border-color: var(--accent);
        }

        .info-card h4 {
            color: var(--accent);
            text-transform: uppercase;
            font-size: 12px;
            letter-spacing: 2px;
            margin-bottom: 10px;
        }

        .info-card p {
            color: var(--text-main);
            font-size: 14px;
            font-weight: 400;
        }

        /* Dynamic Treatment Grid */
        .services-section {
            max-width: 1200px;
            margin: 60px auto;
            padding: 0 20px;
        }

        .section-title {
            text-align: center;
            margin-bottom: 50px;
        }

        .section-title h3 {
            color: var(--accent);
            font-size: 28px;
            font-weight: 300;
            letter-spacing: 3px;
            text-transform: uppercase;
        }

        .section-title::after {
            content: '';
            display: block;
            width: 50px;
            height: 1px;
            background-color: var(--accent);
            margin: 15px auto 0 auto;
        }

        .services-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 30px;
        }

        .service-item {
            background-color: var(--card-bg);
            border: 1px solid var(--border);
            padding: 30px;
            border-radius: 4px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .service-header {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            margin-bottom: 15px;
            border-bottom: 1px dashed #333;
            padding-bottom: 10px;
        }

        .service-name {
            font-size: 18px;
            color: var(--text-main);
            font-weight: 400;
            letter-spacing: 1px;
        }

        .service-price {
            color: var(--accent);
            font-weight: 600;
            font-size: 16px;
        }

        .service-desc {
            color: var(--text-muted);
            font-size: 13px;
            margin-bottom: 20px;
        }

        /* Structured Footer Context */
        footer {
            background-color: #080808;
            border-top: 1px solid var(--border);
            padding: 40px 20px;
            text-align: center;
            margin-top: 100px;
        }

        footer p {
            color: var(--text-muted);
            font-size: 12px;
            letter-spacing: 1px;
            text-transform: uppercase;
        }
    </style>
</head>
<body>

    <header>
        <div class="nav-container">
            <div class="logo">
                <h1>Luminescence</h1>
            </div>
            <nav>
                <ul class="nav-links">
                    <li><a href="#about">About</a></li>
                    <li><a href="#services">Treatments</a></li>
                    <li><a href="#contact">Find Us</a></li>
                    <?php if (isset($_SESSION['role'])): ?>
                        <li><a href="<?php echo $_SESSION['role']; ?>_dashboard.php" class="cta-btn" style="color: #0d0d0d;">Dashboard</a></li>
                    <?php else: ?>
                        <li><a href="login.php" class="cta-btn" style="color: #0d0d0d;">Book Appointment</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </header>

    <section class="hero" id="about">
        <h2>Reveal Your Radiance</h2>
        <p>Expert Aesthetic & Wellness Solutions</p>
    </section>

    <section class="info-grid">
        <div class="info-card">
            <h4>Operating Hours</h4>
            <p>10:00 AM – 8:00 PM</p>
            <p style="color: var(--text-muted); font-size: 12px; margin-top: 4px;">Monday to Sunday</p>
        </div>

        <div class="info-card">
            <h4>Clinic Location</h4>
            <p>Unit 1, Acacia Plaza, G/F,</p>
            <p style="color: var(--text-muted); font-size: 13px;">Antero Soriano Hwy, Daang Amaya II, Tanza, Cavite</p>
        </div>

        <div class="info-card">
            <h4>Contact Details</h4>
            <p style="color: var(--accent); font-weight: 600; font-size: 16px;">0915 989 1525</p>
            <p style="color: var(--text-muted); font-size: 12px; margin-top: 4px;">Call or Text for inquiries</p>
        </div>
    </section>

    <section class="services-section" id="services">
        <div class="section-title">
            <h3>Our Signature Procedures</h3>
        </div>

        <div class="services-grid">
            <?php if ($services_result && $services_result->num_rows > 0): ?>
                <?php while ($service = $services_result->fetch_assoc()): ?>
                    <div class="service-item">
                        <div>
                            <div class="service-header">
                                <span class="service-name"><?php echo htmlspecialchars($service['name']); ?></span>
                                <span class="service-price">₱<?php echo number_format($service['price'], 2); ?></span>
                            </div>
                            <p class="service-desc"><?php echo htmlspecialchars($service['description'] ?? 'Experience absolute rejuvenation tailored completely to your profile requirements.'); ?></p>
                        </div>
                        <div style="font-size: 11px; color: var(--accent); text-transform: uppercase; letter-spacing: 1px;">
                            Duration: <?php echo $service['duration_minutes']; ?> Mins
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="service-item">
                    <div>
                        <div class="service-header">
                            <span class="service-name">Signature Facial & Laser Treatment</span>
                            <span class="service-price">₱2,500.00</span>
                        </div>
                        <p class="service-desc">Deep cleansing skin hydration treatment combined with precise pore-refining light therapy cycles.</p>
                    </div>
                </div>
                <div class="service-item">
                    <div>
                        <div class="service-header">
                            <span class="service-name">Glutathione Premium Drip</span>
                            <span class="service-price">₱3,500.00</span>
                        </div>
                        <p class="service-desc">Advanced antioxidant therapy providing systemic cellular repair, wellness, and radiant skin lightening.</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <footer id="contact">
        <p>&copy; <?php echo date('Y'); ?> Luminescence Aesthetics. All Rights Reserved.</p>
    </footer>

</body>
</html>