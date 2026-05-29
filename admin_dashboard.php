<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include 'db_connect.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// 1. FETCH STAFF (For dropdown selections)
$staff_list = [];
$staff_result = $conn->query("SELECT id, name FROM users WHERE role = 'staff' ORDER BY name ASC");
if ($staff_result) {
    while ($row = $staff_result->fetch_assoc()) {
        $staff_list[] = $row;
    }
    $staff_result->free();
}

// 2. QUERY FOR FRESH BOOKINGS ONLY
$pending_query = "SELECT a.id, a.appointment_date, a.start_time, a.status, 
                         s.name as service_name, u.name as customer_name
                  FROM appointments a
                  JOIN services s ON a.service_id = s.id
                  JOIN users u ON a.customer_id = u.id
                  WHERE a.status = 'pending'
                  ORDER BY a.appointment_date ASC";
$pending_result = $conn->query($pending_query);
$num_pending = $pending_result ? $pending_result->num_rows : 0;

// 3. QUERY FOR RESCHEDULE REQUESTS (Holding Area)
$reschedule_query = "SELECT rr.id as holding_id, rr.appointment_id, rr.requested_date, rr.requested_time,
                            a.appointment_date as old_date, a.start_time as old_time,
                            s.name as service_name, u.name as customer_name
                     FROM reschedule_requests rr
                     JOIN appointments a ON rr.appointment_id = a.id
                     JOIN services s ON a.service_id = s.id
                     JOIN users u ON a.customer_id = u.id
                     ORDER BY rr.created_at ASC";
$reschedule_result = $conn->query($reschedule_query);
$num_resched = $reschedule_result ? $reschedule_result->num_rows : 0;

// 4. MASTER SCHEDULE LOG OVERVIEW
$master_query = "SELECT a.appointment_date, a.start_time, a.status, s.name as service_name, c.name as client_name, staff.name as staff_name
                 FROM appointments a
                 JOIN services s ON a.service_id = s.id
                 JOIN users c ON a.customer_id = c.id
                 LEFT JOIN users staff ON a.staff_id = staff.id
                 ORDER BY a.appointment_date DESC, a.start_time DESC LIMIT 20";
$master_result = $conn->query($master_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Luminescence - Admin Operations Hub</title>
    <style>
        :root {
            --bg-color: #0d0d0d;
            --card-bg: #141414;
            --accent: #c5a059;
            --accent-hover: #e1b96c;
            --text: #f2f2f2;
            --border: #26231c;
            --danger: #e74c3c;
            --success: #2ecc71;
        }

        body { 
            background-color: var(--bg-color); 
            color: var(--text); 
            font-family: 'Segoe UI', -apple-system, sans-serif; 
            margin: 0; 
            padding: 0; 
        }

        /* Top Menu Bar Navigation System */
        .top-navbar {
            background-color: var(--card-bg);
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 30px;
            height: 70px;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 4px 20px rgba(0,0,0,0.3);
        }

        .nav-brand h2 {
            color: var(--accent);
            font-weight: 300;
            letter-spacing: 2px;
            margin: 0;
            text-transform: uppercase;
            font-size: 18px;
        }

        .nav-menu {
            display: flex;
            gap: 15px;
            height: 100%;
            align-items: center;
        }

        .nav-item {
            color: #a6a6a6;
            text-decoration: none;
            text-transform: uppercase;
            font-size: 13px;
            letter-spacing: 1px;
            font-weight: 500;
            padding: 10px 16px;
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            background: transparent;
            border: none;
        }

        .nav-item:hover, .nav-item.active {
            color: var(--text);
            background-color: rgba(197, 160, 89, 0.1);
        }

        .nav-item.active {
            border-bottom: 2px solid var(--accent);
            border-radius: 4px 4px 0 0;
        }

        /* Notification Dot Indicator */
        .dot-indicator {
            position: absolute;
            top: 4px;
            right: 4px;
            width: 8px;
            height: 8px;
            background-color: var(--danger);
            border-radius: 50%;
            box-shadow: 0 0 8px var(--danger);
        }

        .logout-btn {
            color: #a6a6a6;
            text-decoration: none;
            border: 1px solid #333;
            padding: 8px 16px;
            border-radius: 4px;
            font-size: 12px;
            text-transform: uppercase;
            transition: all 0.3s ease;
        }

        .logout-btn:hover {
            border-color: var(--accent);
            color: var(--text);
        }

        /* Main Viewport Container layout */
        .container {
            max-width: 1400px;
            margin: 40px auto;
            padding: 0 30px;
        }

        .card { 
            background-color: var(--card-bg); 
            border: 1px solid var(--border); 
            border-radius: 6px; 
            padding: 30px; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.5); 
            display: none; /* Controlled dynamically by JS switching */
        }

        .card.active-panel {
            display: block;
            animation: fadeIn 0.4s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        h3 { 
            color: var(--accent); 
            font-weight: 400; 
            text-transform: uppercase; 
            margin-top: 0; 
            border-bottom: 1px solid var(--border); 
            padding-bottom: 15px;
            letter-spacing: 1px;
        }

        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 16px 12px; border-bottom: 1px solid #1f1f1f; font-size: 14px; }
        th { color: var(--accent); text-transform: uppercase; font-size: 12px; letter-spacing: 1px; }
        
        .assign-form { display: flex; gap: 10px; align-items: center; }
        .inline-select { padding: 8px 12px; background-color: #1a1a1a; border: 1px solid #333; color: #fff; border-radius: 4px; font-size: 13px; outline: none; }
        .inline-select:focus { border-color: var(--accent); }
        
        .approve-btn { background-color: var(--accent); color: #0d0d0d; padding: 8px 16px; border-radius: 4px; font-weight: 600; border: none; cursor: pointer; font-size: 12px; text-transform: uppercase; }
        .approve-btn:hover { background-color: var(--accent-hover); }
        
        .reschedule-approve-btn { background-color: var(--success); color: #0d0d0d; padding: 8px 16px; border-radius: 4px; font-weight: 600; text-decoration: none; font-size: 12px; text-transform: uppercase; display: inline-block; }
        .reschedule-approve-btn:hover { background-color: #27ae60; }
        
        .reschedule-decline-btn { background-color: var(--danger); color: #fff; padding: 8px 16px; border-radius: 4px; font-weight: 600; text-decoration: none; font-size: 12px; text-transform: uppercase; display: inline-block; margin-left: 5px; }
        .reschedule-decline-btn:hover { background-color: #c0392b; }

        .reject-btn { background-color: rgba(192, 57, 43, 0.1); color: var(--danger); border: 1px solid rgba(192, 57, 43, 0.4); padding: 8px 16px; border-radius: 4px; text-decoration: none; font-size: 12px; text-transform: uppercase; display: inline-block; }
        .reject-btn:hover { background-color: var(--danger); color: #fff; }
    </style>
</head>
<body>

<div class="top-navbar">
    <div class="nav-brand">
        <h2>Luminescence Ops Hub</h2>
    </div>
    <div class="nav-menu">
        <button class="nav-item active" onclick="switchTab('fresh-bookings')">
            Fresh Bookings
            <?php if($num_pending > 0): ?><span class="dot-indicator"></span><?php endif; ?>
        </button>
        <button class="nav-item" onclick="switchTab('reschedule-requests')">
            Reschedule Requests
            <?php if($num_resched > 0): ?><span class="dot-indicator"></span><?php endif; ?>
        </button>
        <button class="nav-item" onclick="switchTab('master-log')">
            Master Log
        </button>
    </div>
    <div>
        <a href="logout.php" class="logout-btn">Logout</a>
    </div>
</div>

<div class="container">

    <?php if (isset($_GET['update']) && $_GET['update'] === 'success'): ?>
        <div id="success-alert" style="background-color: rgba(46, 204, 113, 0.15); color: var(--success); border: 1px solid var(--success); padding: 15px; margin-bottom: 30px; border-radius: 4px; text-align: center; font-weight: 600; font-size: 14px;">
            Action Processed & Logged Successfully!
        </div>
    <?php endif; ?>

    <div id="panel-fresh-bookings" class="card active-panel">
        <h3>Incoming Client Booking Requests</h3>
        <table>
            <thead>
                <tr>
                    <th>Customer</th>
                    <th>Treatment</th>
                    <th>Target Schedule</th>
                    <th>Management Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($num_pending === 0): ?>
                    <tr><td colspan="4" style="color: #888; text-align: center;">No outstanding bookings queued for approval.</td></tr>
                <?php else: ?>
                    <?php while ($p = $pending_result->fetch_assoc()): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($p['customer_name']); ?></strong></td>
                        <td style="color: var(--accent);"><?php echo htmlspecialchars($p['service_name']); ?></td>
                        <td><span><?php echo date('M d, Y', strtotime($p['appointment_date'])) . ' at ' . date('h:i A', strtotime($p['start_time'])); ?></span></td>
                        <td>
                            <form action="update_status.php" method="GET" class="assign-form">
                                <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
                                <input type="hidden" name="status" value="confirmed">
                                
                                <select name="staff_id" class="inline-select" required>
                                    <option value="">-- Choose Specialist --</option>
                                    <?php foreach ($staff_list as $staff): ?>
                                        <option value="<?php echo $staff['id']; ?>"><?php echo htmlspecialchars($staff['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                
                                <button type="submit" class="approve-btn">Confirm</button>
                                <a href="update_status.php?id=<?php echo $p['id']; ?>&status=cancelled" class="reject-btn" style="margin-left:5px;">Decline</a>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div id="panel-reschedule-requests" class="card">
        <h3>Incoming Reschedule Requests (Holding Area)</h3>
        <table>
            <thead>
                <tr>
                    <th>Customer</th>
                    <th>Treatment</th>
                    <th>Original Schedule</th>
                    <th>Proposed Schedule</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($num_resched === 0): ?>
                    <tr><td colspan="5" style="color: #888; text-align: center;">No pending reschedule requests at the moment.</td></tr>
                <?php else: ?>
                    <?php while ($r = $reschedule_result->fetch_assoc()): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($r['customer_name']); ?></strong></td>
                        <td style="color: var(--accent);"><?php echo htmlspecialchars($r['service_name']); ?></td>
                        <td style="color: #777; text-decoration: line-through;">
                            <?php echo date('M d, Y', strtotime($r['old_date'])) . ' @ ' . date('h:i A', strtotime($r['old_time'])); ?>
                        </td>
                        <td style="color: #f1c40f; font-weight: bold;">
                            <?php echo date('M d, Y', strtotime($r['requested_date'])) . ' @ ' . date('h:i A', strtotime($r['requested_time'])); ?>
                        </td>
                        <td>
                            <a href="update_status.php?action=approve&holding_id=<?php echo $r['holding_id']; ?>&appointment_id=<?php echo $r['appointment_id']; ?>" class="reschedule-approve-btn">
                               Accept & Record
                            </a>
                            <a href="update_status.php?action=decline&holding_id=<?php echo $r['holding_id']; ?>&appointment_id=<?php echo $r['appointment_id']; ?>" class="reschedule-decline-btn">
                               Decline
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div id="panel-master-log" class="card">
        <h3>Master Schedule Log (All Bookings Overview)</h3>
        <table>
            <thead>
                <tr>
                    <th>Schedule Date</th>
                    <th>Customer Profile</th>
                    <th>Selected Service</th>
                    <th>Assigned Artist / Staff</th>
                    <th>Status Context</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($master_result && $master_result->num_rows > 0): ?>
                    <?php while ($m = $master_result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo date('M d, Y @ h:i A', strtotime($m['appointment_date'] . ' ' . $m['start_time'])); ?></td>
                        <td><?php echo htmlspecialchars($m['client_name']); ?></td>
                        <td><?php echo htmlspecialchars($m['service_name']); ?></td>
                        <td><?php echo $m['staff_name'] ? '<strong style="color:var(--accent);">' . htmlspecialchars($m['staff_name']) . '</strong>' : '<em>Unassigned</em>'; ?></td>
                        <td>
                            <span style="color: <?php echo ($m['status'] === 'confirmed') ? 'var(--success)' : (($m['status'] === 'cancelled') ? 'var(--danger)' : '#f1c40f'); ?>">
                                <?php echo strtoupper($m['status']); ?>
                            </span>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="5" style="color: #888; text-align: center;">No history logs located.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</div>

<script>
function switchTab(tabId) {
    // Remove active state from all button elements inside navbar
    document.querySelectorAll('.nav-item').forEach(button => {
        button.classList.remove('active');
    });

    // Hide all view panels inside container
    document.querySelectorAll('.container .card').forEach(panel => {
        panel.classList.remove('active-panel');
    });

    // Toggle active markers to show target view panel exclusively
    const targetButton = Array.from(document.querySelectorAll('.nav-item')).find(btn => btn.getAttribute('onclick').includes(tabId));
    if (targetButton) targetButton.classList.add('active');
    
    const targetPanel = document.getElementById('panel-' + tabId);
    if (targetPanel) targetPanel.classList.add('active-panel');
}

// Automatically close confirmation alert banners after 4 seconds
setTimeout(() => {
    const alert = document.getElementById('success-alert');
    if(alert) alert.style.display = 'none';
}, 4000);
</script>

</body>
</html>