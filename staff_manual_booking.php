<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'db_connect.php';

// Only allow Admin or Staff roles to access this internal script
if (!isset($_SESSION['role']) || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'staff')) {
    header("Location: login.php");
    exit();
}

$message = "";
$message_class = "";

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $client_name = trim($_POST['client_name']);
    $client_phone = trim($_POST['client_phone']);
    $service_id = intval($_POST['service_id']);
    $staff_id = intval($_POST['staff_id']);
    $booking_date = $_POST['booking_date'];
    $booking_time = $_POST['booking_time'];
    $booking_source = $_POST['booking_source']; // 'Call' or 'Direct Message'

    // Step 1: Handle User Profile Matching or Creation
    // We search if a customer with this phone number already exists to avoid duplicates
    $user_id = null;
    $check_user = $conn->prepare("SELECT id FROM users WHERE phone_number = ? AND role = 'customer' LIMIT 1");
    $check_user->bind_param("s", $client_phone);
    $check_user->execute();
    $user_result = $check_user->get_result()->fetch_assoc();

    if ($user_result) {
        $user_id = $user_result['id'];
    } else {
        // Create a quick guest profile if they don't exist yet
        // Default password can be their phone number, username is their name lowercase
        $username = strtolower(str_replace(' ', '', $client_name)) . rand(10, 99);
        $dummy_password = password_hash($client_phone, PASSWORD_BCRYPT);
        $role = 'customer';
        
        $create_user = $conn->prepare("INSERT INTO users (name, username, password, phone_number, role) VALUES (?, ?, ?, ?, ?)");
        $create_user->bind_param("sssss", $client_name, $username, $dummy_password, $client_phone, $role);
        if ($create_user->execute()) {
            $user_id = $conn->insert_id;
        } else {
            $message = "Failed to provision a customer account shell.";
            $message_class = "error-alert";
        }
    }

    // Step 2: Record the confirmed booking directly to appointments
    if ($user_id) {
        // Note: We save the booking source in notes or a custom column if you have it. 
        // Here we default status straight to 'confirmed' since staff took the call.
        $stmt = $conn->prepare("INSERT INTO appointments (customer_id, service_id, staff_id, appointment_date, start_time, status) VALUES (?, ?, ?, ?, ?, 'confirmed')");
        $stmt->bind_param("iiiss", $user_id, $service_id, $staff_id, $booking_date, $booking_time);
        
        if ($stmt->execute()) {
            $message = "Manual booking via " . htmlspecialchars($booking_source) . " logged and confirmed successfully!";
            $message_class = "success-alert";
        } else {
            $message = "Database execution breakdown: " . $conn->error;
            $message_class = "error-alert";
        }
    }
}

// Fetch Services and Specialists dynamically for form select components
$services = $conn->query("SELECT id, name, price FROM services ORDER BY name ASC");
$staff_members = $conn->query("SELECT id, name FROM users WHERE role = 'staff' ORDER BY name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Luminescence - Manual Desk Logging</title>
    <style>
        :root {
            --bg: #0d0d0d;
            --card: #141414;
            --accent: #c5a059;
            --accent-hover: #e1b96c;
            --border: #26231c;
            --text: #f2f2f2;
            --muted: #a6a6a6;
        }

        body {
            background-color: var(--bg);
            color: var(--text);
            font-family: 'Segoe UI', system-ui, sans-serif;
            margin: 0;
            padding: 40px 20px;
        }

        .booking-container {
            max-width: 650px;
            margin: 0 auto;
            background-color: var(--card);
            border: 1px solid var(--border);
            border-radius: 6px;
            padding: 40px;
            box-shadow: 0 15px 40px rgba(0,0,0,0.6);
        }

        h2 {
            color: var(--accent);
            text-transform: uppercase;
            font-weight: 300;
            letter-spacing: 2px;
            margin-top: 0;
            margin-bottom: 5px;
            font-size: 22px;
        }

        .subtitle {
            color: var(--muted);
            font-size: 13px;
            margin-bottom: 30px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-group {
            margin-bottom: 22px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        label {
            display: block;
            font-size: 12px;
            text-transform: uppercase;
            color: var(--accent);
            margin-bottom: 8px;
            letter-spacing: 0.5px;
        }

        input[type="text"], input[type="date"], input[type="time"], select {
            width: 100%;
            padding: 12px;
            background-color: #0b0b0b;
            border: 1px solid var(--border);
            color: #fff;
            border-radius: 4px;
            font-size: 14px;
            box-sizing: border-box;
            outline: none;
            transition: border-color 0.3s;
        }

        input:focus, select:focus {
            border-color: var(--accent);
        }

        .source-selector {
            display: flex;
            gap: 15px;
        }

        .source-option {
            flex: 1;
            text-align: center;
            border: 1px solid var(--border);
            padding: 12px;
            border-radius: 4px;
            cursor: pointer;
            background-color: #0b0b0b;
            transition: all 0.3s;
        }

        .source-option input {
            display: none;
        }

        .source-option:hover {
            border-color: var(--accent);
        }

        .source-option.selected {
            background-color: rgba(197, 160, 89, 0.1);
            border-color: var(--accent);
            color: var(--accent);
            font-weight: 600;
        }

        .submit-btn {
            background-color: var(--accent);
            color: #0d0d0d;
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 4px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            cursor: pointer;
            margin-top: 15px;
            transition: background-color 0.3s;
        }

        .submit-btn:hover {
            background-color: var(--accent-hover);
        }

        .back-link {
            display: block;
            text-align: center;
            margin-top: 25px;
            color: var(--muted);
            text-decoration: none;
            font-size: 13px;
        }

        .back-link:hover {
            color: var(--accent);
        }

        /* Status Banners */
        .success-alert { background: rgba(46, 204, 113, 0.1); color: #2ecc71; border: 1px solid #2ecc71; padding: 15px; border-radius: 4px; margin-bottom: 25px; text-align: center; font-size: 14px; }
        .error-alert { background: rgba(192, 57, 43, 0.1); color: #e74c3c; border: 1px solid #e74c3c; padding: 15px; border-radius: 4px; margin-bottom: 25px; text-align: center; font-size: 14px; }
    </style>
</head>
<body>

<div class="booking-container">
    <h2>Log Offline Reservation</h2>
    <div class="subtitle">For Incoming Client Calls & Direct Messages</div>

    <?php if (!empty($message)): ?>
        <div class="<?php echo $message_class; ?>"><?php echo $message; ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <!-- Booking Channel Selection -->
        <div class="form-group">
            <label>Inbound Channel Source</label>
            <div class="source-selector">
                <label class="source-option selected" id="src-call">
                    <input type="radio" name="booking_source" value="Call" checked onclick="toggleSource('call')">
                    📞 Phone Call
                </label>
                <label class="source-option" id="src-dm">
                    <input type="radio" name="booking_source" value="Direct Message" onclick="toggleSource('dm')">
                    💬 Direct Message
                </label>
            </div>
        </div>

        <!-- Client Identification Meta -->
        <div class="form-group">
            <label>Client Full Name</label>
            <input type="text" name="client_name" placeholder="e.g. Maria Santos" required>
        </div>

        <div class="form-group">
            <label>Contact Phone Number</label>
            <input type="text" name="client_phone" placeholder="e.g. 0917XXXXXXX" required>
        </div>

        <!-- System Select Options -->
        <div class="form-group">
            <label>Selected Treatment Procedure</label>
            <select name="service_id" required>
                <option value="">-- Choose Treatment --</option>
                <?php while($srv = $services->fetch_assoc()): ?>
                    <option value="<?php echo $srv['id']; ?>"><?php echo htmlspecialchars($srv['name']); ?> (₱<?php echo number_format($srv['price']); ?>)</option>
                <?php endwhile; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Assign Attending Specialist</label>
            <select name="staff_id" required>
                <option value="">-- Choose Specialist --</option>
                <?php while($stf = $staff_members->fetch_assoc()): ?>
                    <option value="<?php echo $stf['id']; ?>"><?php echo htmlspecialchars($stf['name']); ?></option>
                <?php endwhile; ?>
            </select>
        </div>

        <!-- Schedule Select Grid Row -->
        <div class="form-row">
            <div class="form-group">
                <label>Target Date</label>
                <input type="date" name="booking_date" required>
            </div>
            <div class="form-group">
                <label>Start Time Slot</label>
                <input type="time" name="booking_time" required>
            </div>
        </div>

        <button type="submit" class="submit-btn">Confirm & Log Booking</button>
        <a href="<?php echo $_SESSION['role']; ?>_dashboard.php" class="back-link">Return to Operations Dashboard</a>
    </form>
</div>

<script>
// Visual selection modifier for custom radio layout buttons
function toggleSource(type) {
    const callBtn = document.getElementById('src-call');
    const dmBtn = document.getElementById('src-dm');
    
    if(type === 'call') {
        callBtn.classList.add('selected');
        dmBtn.classList.remove('selected');
    } else {
        dmBtn.classList.add('selected');
        callBtn.classList.remove('selected');
    }
}
</script>

</body>
</html>