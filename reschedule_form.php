<?php
include 'db_connect.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    header("Location: login.php");
    exit();
}

// Fetch the targeted appointment details based on the URL parameter
if (!isset($_GET['id'])) {
    header("Location: customer_dashboard.php");
    exit();
}

$appointment_id = intval($_GET['id']);
$stmt = $conn->prepare("SELECT a.id, a.appointment_date, a.start_time, s.name as service_name 
                        FROM appointments a 
                        JOIN services s ON a.service_id = s.id 
                        WHERE a.id = ? AND a.customer_id = ?");
$stmt->bind_param("ii", $appointment_id, $_SESSION['user_id']);
$stmt->execute();
$appointment = $stmt->get_result()->fetch_assoc();

if (!$appointment) {
    die("Error: Appointment record not found or unauthorized access.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reschedule Treatment - Luminescence</title>
    <style>
        body { background-color: #0d0d0d; color: #f2f2f2; font-family: 'Segoe UI', sans-serif; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .form-card { background-color: #141414; border: 1px solid #26231c; padding: 30px; border-radius: 4px; width: 100%; max-width: 400px; box-shadow: 0 10px 30px rgba(0,0,0,0.5); }
        h3 { color: #c5a059; margin-top: 0; text-transform: uppercase; letter-spacing: 1px; font-weight: 400; border-bottom: 1px solid #26231c; padding-bottom: 10px; }
        .info-txt { font-size: 14px; margin-bottom: 20px; color: #aaa; }
        .info-txt strong { color: #c5a059; }
        label { display: block; margin-bottom: 8px; font-size: 12px; text-transform: uppercase; color: #a6a6a6; }
        input { width: 100%; padding: 10px; background-color: #1a1a1a; border: 1px solid #333; color: #fff; border-radius: 4px; box-sizing: border-box; margin-bottom: 20px; }
        input:focus { border-color: #c5a059; outline: none; }
        .submit-btn { width: 100%; background-color: #c5a059; color: #0d0d0d; border: none; padding: 12px; font-weight: 600; text-transform: uppercase; border-radius: 4px; cursor: pointer; }
        .submit-btn:hover { background-color: #e1b96c; }
        .cancel-link { display: block; text-align: center; margin-top: 15px; color: #888; text-decoration: none; font-size: 13px; }
    </style>
</head>
<body>

<div class="form-card">
    <h3>Reschedule Request</h3>
    <p class="info-txt">Modifying your scheduled booking for: <br><strong><?php echo htmlspecialchars($appointment['service_name']); ?></strong></p>
    
    <form action="reschedule_process.php" method="POST">
        <input type="hidden" name="appointment_id" value="<?php echo $appointment['id']; ?>">
        
        <label>Select New Date</label>
        <input type="date" name="new_date" value="<?php echo $appointment['appointment_date']; ?>" required>
        
        <label>Select New Time</label>
        <input type="time" name="new_time" value="<?php echo date('H:i', strtotime($appointment['start_time'])); ?>" required>
        
        <button type="submit" class="submit-btn">Submit Request for Approval</button>
    </form>
    
    <a href="customer_dashboard.php" class="cancel-link">Nevermind, keep original</a>
</div>

</body>
</html>