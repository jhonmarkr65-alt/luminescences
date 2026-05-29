<?php
include 'db_connect.php';

// Strict Role Guard
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    header("Location: login.php");
    exit();
}

$customer_id = $_SESSION['user_id'];

// Pull available salon services for the dropdown selection
$services_query = "SELECT id, name, category, price FROM services ORDER BY category, name";
$services_result = $conn->query($services_query);

// Fetch this specific customer's active multi-session bundles
$packages_query = "SELECT cp.*, s.name AS package_name FROM customer_packages cp 
                   JOIN services s ON cp.service_id = s.id 
                   WHERE cp.customer_id = ? AND cp.sessions_left > 0";
$pkg_stmt = $conn->prepare($packages_query);
$pkg_stmt->bind_param("i", $customer_id);
$pkg_stmt->execute();
$packages_result = $pkg_stmt->get_result();

// Fetch upcoming appointments (FIXED: Added a.id here so rescheduling knows which row to target)
$app_query = "SELECT a.id, a.appointment_date, a.start_time, a.status, s.name AS service_name, staff.name AS staff_name 
              FROM appointments a
              JOIN services s ON a.service_id = s.id
              LEFT JOIN users staff ON a.staff_id = staff.id
              WHERE a.customer_id = ? ORDER BY a.appointment_date ASC, a.start_time ASC";
$app_stmt = $conn->prepare($app_query);
$app_stmt->bind_param("i", $customer_id);
$app_stmt->execute();
$appointments_result = $app_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Luminescence - Client Dashboard</title>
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
            display: inline-block;
            margin-right: 10px;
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

        .reschedule-link {
            background-color: #c5a059; 
            color: #0d0d0d; 
            padding: 5px 10px; 
            text-decoration: none; 
            font-size: 12px; 
            font-weight: 600; 
            border-radius: 3px; 
            text-transform: uppercase;
            transition: all 0.2s ease;
        }
        .reschedule-link:hover {
            background-color: #e1b96c;
        }
    </style>
</head>
<body>

<div class="navbar">
    <h2>LUMINESCENCE CLIENT WEB PORTAL</h2>
    <div>
        <span>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>! </span>
        <a href="logout.php" class="logout-btn">Sign Out</a>
    </div>
</div>

<div class="grid-container">
    <div class="card">
        <h3>Book an Appointment</h3>
        <form action="book_process.php" method="POST">
            <input type="hidden" name="customer_id" value="<?php echo $customer_id; ?>">
            
            <div class="form-group">
                <label for="service_id">Select Treatment / Service Menu</label>
                <select name="service_id" id="service_id" required>
                    <option value="">-- Choose from our Premium Menu --</option>
                    <?php while($service = $services_result->fetch_assoc()): ?>
                        <option value="<?php echo $service['id']; ?>">
                            [<?php echo htmlspecialchars($service['category']); ?>] <?php echo htmlspecialchars($service['name']); ?> - ₱<?php echo number_format($service['price'], 2); ?>
                        </option>
                    <?php endwhile; ?> 
                </select>
            </div>

            <div class="form-group">
                <label for="date">Appointment Date</label>
                <input type="date" name="date" id="date" min="<?php echo date('Y-m-d'); ?>" required>
            </div>

            <div class="form-group">
                <label for="time">Preferred Time Slot</label>
                <input type="time" name="time" id="time" required>
            </div>

            <button type="submit">Submit Appointment Request</button>
        </form>
    </div>

    <div>
        <?php if($packages_result->num_rows > 0): ?>
        <div class="card" style="margin-bottom: 25px; border-color: #d4af37;">
            <h3 style="margin-bottom: 10px;">My Active Multi-Session Packages</h3>
            <table>
                <thead>
                    <tr>
                        <th>Package Treatment Bundle</th>
                        <th>Sessions Left</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($pkg = $packages_result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($pkg['package_name']); ?></td>
                        <td><strong><?php echo $pkg['sessions_left']; ?> Remaining</strong> sessions</td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <div class="card">
            <h3>My Scheduled Sessions</h3>
            <table>
                <thead>
                    <tr>
                        <th>Treatment Service</th>
                        <th>Assigned Specialist</th>
                        <th>Date & Schedule</th>
                        <th>Status & Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($appointments_result->num_rows === 0): ?>
                        <tr><td colspan="4" style="color: #888; text-align: center;">You have no active appointments scheduled.</td></tr>
                    <?php else: ?>
                        <?php while($app = $appointments_result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($app['service_name']); ?></td>
                            <td><?php echo $app['staff_name'] ? htmlspecialchars($app['staff_name']) : '<em>Unassigned</em>'; ?></td>
                            <td><?php echo date('M d, Y', strtotime($app['appointment_date'])) . ' at ' . date('h:i A', strtotime($app['start_time'])); ?></td>
                            <td>
                                <?php if($app['status'] === 'confirmed'): ?>
                                    <span class="status-badge status-confirmed">Confirmed</span>
                                <?php elseif($app['status'] === 'reschedule_pending'): ?>
                                    <span class="status-badge status-pending" style="color: #f1c40f;">Reschedule Pending</span>
                                <?php elseif($app['status'] === 'pending'): ?>
                                    <span class="status-badge status-pending">Pending</span>
                                <?php else: ?>
                                    <span class="status-badge" style="background: #222; color: #777; border: 1px solid #333;"><?php echo strtoupper($app['status']); ?></span>
                                <?php endif; ?>

                                <?php if ($app['status'] === 'pending' || $app['status'] === 'confirmed'): ?>
                                    <a href="reschedule_form.php?id=<?php echo $app['id']; ?>" class="reschedule-link">
                                        Reschedule
                                    </a>
                                <?php elseif ($app['status'] === 'reschedule_pending'): ?>
                                    <span style="color: #f1c40f; font-size: 12px; font-style: italic;">Awaiting Admin</span>
                                <?php else: ?>
                                    <span style="color: #555; font-size: 12px;">Closed</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>