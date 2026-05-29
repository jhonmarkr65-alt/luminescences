<?php
include 'db_connect.php';

// Strict Role Guard
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff') {
    header("Location: login.php");
    exit();
}

$staff_id = $_SESSION['user_id'];
$today = date('Y-m-d');

// Read current staff member's personal daily workflow assignments
$schedule_query = "SELECT a.id as appointment_id, a.appointment_date, a.start_time, a.status, 
                          s.name as service_name, s.duration_minutes, u.name as client_name, u.phone as client_phone
                   FROM appointments a
                   JOIN services s ON a.service_id = s.id
                   JOIN users u ON a.customer_id = u.id
                   WHERE a.staff_id = ? AND a.appointment_date >= ? AND a.status = 'confirmed'
                   ORDER BY a.appointment_date ASC, a.start_time ASC";
                   
$stmt = $conn->prepare($schedule_query);
$stmt->bind_param("is", $staff_id, $today);
$stmt->execute();
$schedule_result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Luminescence - Staff Portal</title>
    <style>
        body { background-color: #121212; color: #f5f5f5; font-family: sans-serif; margin: 0; padding: 20px; }
        .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #d4af37; padding-bottom: 15px; margin-bottom: 30px; }
        .card { background-color: #1e1e1e; border: 1px solid #333; border-radius: 8px; padding: 20px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 12px; border-bottom: 1px solid #333; }
        th { color: #d4af37; }
        .complete-btn { background-color: #27ae60; color: white; padding: 6px 12px; border: none; border-radius: 4px; cursor: pointer; text-decoration: none; font-size: 13px; }
        .complete-btn:hover { background-color: #219150; }
    </style>
</head>
<body>

<div class="header">
    <h2>STAFF WORK SCHEDULE: <?php echo htmlspecialchars($_SESSION['user_name']); ?></h2>
    <a href="logout.php" style="color: #fff; background: #c0392b; padding: 8px 15px; text-decoration: none; border-radius: 4px;">Logout</a>
</div>

<div class="card">
    <h3>Your Scheduled Client Treatments</h3>
    <table>
        <thead>
            <tr>
                <th>Date / Time Slot</th>
                <th>Client Customer</th>
                <th>Contact Phone</th>
                <th>Requested Treatment Service</th>
                <th>Estimated Run Duration</th>
                <th>Action Workflows</th>
            </tr>
        </thead>
        <tbody>
            <?php if($schedule_result->num_rows === 0): ?>
                <tr><td colspan="6" style="text-align: center; color:#888;">No treatment appointments assigned to you today.</td></tr>
            <?php else: ?>
                <?php while($row = $schedule_result->fetch_assoc()): ?>
                <tr>
                    <td><strong><?php echo date('M d', strtotime($row['appointment_date'])); ?></strong> at <?php echo date('h:i A', strtotime($row['start_time'])); ?></td>
                    <td><?php echo htmlspecialchars($row['client_name']); ?></td>
                    <td><?php echo htmlspecialchars($row['client_phone']); ?></td>
                    <td style="color:#d4af37;"><?php echo htmlspecialchars($row['service_name']); ?></td>
                    <td><?php echo $row['duration_minutes']; ?> mins</td>
                    <td>
                        <a href="update_status.php?id=<?php echo $row['appointment_id']; ?>&status=completed" class="complete-btn">Mark Completed</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

</body>
</html>