<?php
include 'db_connect.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Luminescence - Sign In</title>
    <style>
body {
    background-color: #0d0d0d; /* Ultra deep charcoal black background */
    color: #f2f2f2; /* Pure crisp white text for reading comfort */
    font-family: 'Cinzel', 'Playfair Display', 'Segoe UI', serif;
    margin: 0;
    padding: 30px;
    letter-spacing: 0.5px;
}

/* Luxury Accent Top Header Navigation Bar */
.navbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 1px solid #c5a059; /* Soft satin gold dividing line */
    padding-bottom: 20px;
    margin-bottom: 40px;
}

.navbar h2 {
    color: #c5a059; /* Luxury Brand Metallic Gold Accent */
    font-weight: 300;
    text-transform: uppercase;
    letter-spacing: 2px;
    margin: 0;
}

/* Layout Grid Panels */
.grid-container {
    display: grid;
    grid-template-columns: 1fr 1.8fr;
    gap: 35px;
}

/* Premium Salon Menu Treatment Cards */
.card {
    background-color: #141414; /* Sleek contrast card surface color */
    border: 1px solid #26231c; /* Faint warm gold/bronze structural borders */
    border-radius: 4px; /* Minimalist sharp luxury edges */
    padding: 25px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
    transition: transform 0.2s ease;
}

.card:hover {
    border-color: #c5a059; /* Highlight card subtly on mouse hover */
}

.card h3 {
    color: #c5a059;
    font-weight: 400;
    text-transform: uppercase;
    font-size: 18px;
    border-bottom: 1px solid #26231c;
    padding-bottom: 10px;
    margin-top: 0;
    margin-bottom: 20px;
}

/* Dropdowns, Inputs and Data Selectors */
.form-group {
    margin-bottom: 20px;
}

label {
    display: block;
    margin-bottom: 8px;
    font-size: 12px;
    text-transform: uppercase;
    color: #a6a6a6;
    letter-spacing: 1px;
}

select, input {
    width: 100%;
    padding: 12px 15px;
    background-color: #1a1a1a;
    border: 1px solid #333333;
    color: #ffffff;
    border-radius: 4px;
    font-size: 14px;
    box-sizing: border-box;
    transition: all 0.3s ease;
}

select:focus, input:focus {
    outline: none;
    border-color: #c5a059;
    background-color: #1f1f1f;
}

/* Premium Action Call Buttons */
button {
    background-color: #c5a059; /* Metallic gold filling */
    color: #0d0d0d; /* Dark high contrast text */
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 1.5px;
    padding: 14px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    width: 100%;
    font-size: 14px;
    transition: all 0.3s ease;
}

button:hover {
    background-color: #e1b96c; /* Glimmer reflection effect on hover */
    box-shadow: 0 0 15px rgba(197, 160, 89, 0.4);
}

/* Tables displaying services and booked sessions */
table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 10px;
}

th, td {
    text-align: left;
    padding: 14px 10px;
    border-bottom: 1px solid #1f1f1f;
    font-size: 14px;
}

th {
    color: #c5a059;
    text-transform: uppercase;
    font-size: 12px;
    letter-spacing: 1px;
    font-weight: 500;
}

td {
    color: #d9d9d9;
}

/* Security Outbound Exit Control buttons */
.logout-btn {
    color: #a6a6a6;
    text-decoration: none;
    font-size: 13px;
    text-transform: uppercase;
    letter-spacing: 1px;
    border: 1px solid #333;
    padding: 8px 16px;
    border-radius: 4px;
    transition: all 0.3s ease;
}

.logout-btn:hover {
    color: #ffffff;
    border-color: #c0392b;
    background-color: #c0392b;
}

/* Clean status identifier labels */
.status-badge {
    padding: 4px 10px;
    border-radius: 2px;
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    font-weight: 600;
}

.status-confirmed {
    background-color: rgba(39, 174, 96, 0.15);
    color: #2ecc71;
    border: 1px solid #27ae60;
}

.status-pending {
    background-color: rgba(241, 196, 15, 0.11);
    color: #f1c40f;
    border: 1px solid #f39c12;
}
    </style>
</head>
<body>
<div style="text-align: center; margin-top: 20px;">
    <a href="index.php" style="color: #c5a059; text-decoration: none; font-size: 13px; letter-spacing: 0.5px;">
        Return to Homepage
    </a>
</div>
<div class="form-box">
    <h2>Luminescence Login</h2>

    <?php if (isset($_GET['error']) && $_GET['error'] == 'invalid_credentials'): ?>
        <div class="alert alert-error">Incorrect email or password.</div>
    <?php endif; ?>

    <?php if (isset($_GET['signup']) && $_GET['signup'] == 'success'): ?>
        <div class="alert alert-success">Account created! Please log in.</div>
    <?php endif; ?>

    <form action="auth_process.php" method="POST">
        <div class="input-group">
            <label>Email Address</label>
            <input type="email" name="email" required placeholder="name@example.com">
        </div>
        <div class="input-group">
            <label>Password</label>
            <input type="password" name="password" required placeholder="••••••••">
        </div>
        <button type="submit" name="login_action">Sign In</button>
        <p>New client? <a href="register.php">Create an account</a></p>
    </form>
</div>

</body>
</html>