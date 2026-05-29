<?php
// Initialize the active session environment
session_start();

// Unset all session global variables
$_SESSION = array();

// Clear the session cookie from the browser entirely
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy the session container data on the server
session_destroy();

// Redirect back to the login screen cleanly
header("Location: login.php");
exit();
?>