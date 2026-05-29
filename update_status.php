<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include 'db_connect.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// =========================================================================
// FLOW 1: HANDLES THE NEW RESCHEDULE REQUESTS (From the holding table)
// =========================================================================
if (isset($_GET['action']) && isset($_GET['holding_id']) && isset($_GET['appointment_id'])) {
    $action = $_GET['action'];
    $holding_id = intval($_GET['holding_id']);
    $appointment_id = intval($_GET['appointment_id']);

    if ($action === 'approve') {
        // 1. Fetch the proposed schedule variables from the holding queue table
        $get_req = $conn->prepare("SELECT requested_date, requested_time FROM reschedule_requests WHERE id = ?");
        $get_req->bind_param("i", $holding_id);
        $get_req->execute();
        $req_data = $get_req->get_result()->fetch_assoc();

        if ($req_data) {
            $new_date = $req_data['requested_date'];
            $new_time = $req_data['requested_time'];

            // 2. Overwrite the calendar columns inside your main table now that admin approved it
            $update_stmt = $conn->prepare("UPDATE appointments SET appointment_date = ?, start_time = ?, status = 'confirmed' WHERE id = ?");
            $update_stmt->bind_param("ssi", $new_date, $new_time, $appointment_id);
            $update_stmt->execute();
        }
    } else {
        // If declined, revert the appointment status back to standard confirmed deployment
        $revert_stmt = $conn->prepare("UPDATE appointments SET status = 'confirmed' WHERE id = ?");
        $revert_stmt->bind_param("i", $appointment_id);
        $revert_stmt->execute();
    }

    // 3. Clear the request out of the holding container so it leaves the screen
    $delete_stmt = $conn->prepare("DELETE FROM reschedule_requests WHERE id = ?");
    $delete_stmt->bind_param("i", $holding_id);
    $delete_stmt->execute();

    header("Location: admin_dashboard.php?update=success");
    exit();
} 

// =========================================================================
// FLOW 2: HANDLES STANDARD FRESH BOOKING CONFIRMATIONS (From Table 1)
// =========================================================================
elseif (isset($_GET['id']) && isset($_GET['status'])) {
    $appointment_id = intval($_GET['id']);
    $status = $_GET['status'];
    $staff_id = isset($_GET['staff_id']) ? intval($_GET['staff_id']) : null;

    if ($status === 'confirmed') {
        // Assign the chosen staff member and switch status to confirmed
        $update_stmt = $conn->prepare("UPDATE appointments SET staff_id = ?, status = 'confirmed' WHERE id = ?");
        $update_stmt->bind_param("ii", $staff_id, $appointment_id);
        $update_stmt->execute();
    } elseif ($status === 'cancelled') {
        // Handle declining a brand new booking request outright
        $update_stmt = $conn->prepare("UPDATE appointments SET status = 'cancelled' WHERE id = ?");
        $update_stmt->bind_param("i", $appointment_id);
        $update_stmt->execute();
    }

    header("Location: admin_dashboard.php?update=success");
    exit();
} 

// Fallback if someone hits the file unexpectedly
else {
    header("Location: admin_dashboard.php");
    exit();
}
?>