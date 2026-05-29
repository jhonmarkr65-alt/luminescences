<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $appointment_id = intval($_POST['appointment_id']);
    $new_date = $_POST['new_date'];
    $new_time = $_POST['new_time'];

    // 1. I-insert ang request sa holding area (reschedule_requests table)
    $stmt = $conn->prepare("INSERT INTO reschedule_requests (appointment_id, requested_date, requested_time) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $appointment_id, $new_date, $new_time);
    
    if ($stmt->execute()) {
        // 2. Opsyonal: Palitan ang status sa 'reschedule_pending' para malaman ng customer na "waiting for approval" ito
        $update_status = $conn->prepare("UPDATE appointments SET status = 'reschedule_pending' WHERE id = ?");
        $update_status->bind_param("i", $appointment_id);
        $update_status->execute();

        header("Location: customer_dashboard.php?msg=request_sent");
        exit();
    } else {
        die("Error saving request: " . $conn->error);
    }
}
?>