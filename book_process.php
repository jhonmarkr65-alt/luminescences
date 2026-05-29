<?php
include 'db_connect.php';

// Ensure the user is authorized to book
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    header("Location: login.php");
    exit();
}

// Check if the form was actually submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_id = intval($_POST['customer_id']);
    $service_id  = intval($_POST['service_id']);
    $app_date    = $_POST['date'];
    $start_time  = $_POST['time'];
    
    // SAFE CHECK: Since staff selection is optional/removed from the frontend, 
    // we default it to NULL if it wasn't sent in the $_POST submission.
    $staff_id = isset($_POST['staff_id']) && !empty($_POST['staff_id']) ? intval($_POST['staff_id']) : NULL;

    // Check if the service exists and fetch its default duration
    $service_stmt = $conn->prepare("SELECT duration_minutes FROM services WHERE id = ?");
    $service_stmt->bind_param("i", $service_id);
    $service_stmt->execute();
    $service_result = $service_stmt->get_result();

    // FIXED TYPO HERE: Changed from num_num_rows to num_rows
    if ($service_result->num_rows === 0) {
        die("Error: Selected service does not exist.");
    }

    $service = $service_result->fetch_assoc();
    $duration = $service['duration_minutes'];

// Calculate the estimated end time based on treatment duration
    $start_timestamp = strtotime("$app_date $start_time");
    $end_timestamp   = $start_timestamp + ($duration * 60);
    $end_time        = date('H:i:s', $end_timestamp);

    // Insert the pending appointment into the database
    $booking_stmt = $conn->prepare("INSERT INTO appointments (customer_id, staff_id, service_id, appointment_date, start_time, end_time, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')");
    
    // FIXED: Added missing $service_id variable here
    $booking_stmt->bind_param("iiisss", $customer_id, $staff_id, $service_id, $app_date, $start_time, $end_time);

    if ($booking_stmt->execute()) {
        // Smoothly send the user back to their dashboard with a success flag
        header("Location: customer_dashboard.php?booking=success");
        exit();
    } else {
        die("Booking Error: " . $conn->error);
    }
} else {
    // If someone tries to access this file directly without submitting the form, kick them back
    header("Location: customer_dashboard.php");
    exit();
}
?>