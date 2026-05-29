<?php
// Define database configuration constants
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');      // Default for XAMPP/WAMP is usually 'root'
define('DB_PASSWORD', '');          // Default for XAMPP/WAMP is empty ''
define('DB_NAME', 'luminescence_db'); // Make sure this matches your MySQL database name

// Create the connection object
$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// Check if the connection was successful
if ($conn->connect_error) {
    // If it fails, stop execution and show the error
    die("Database connection failed: " . $conn->connect_error);
}

// Set the character set to UTF-8 to prevent accent/special character issues
$conn->set_charset("utf8mb4");

// Start the session globally so you don't have to call session_start() on every single page
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>