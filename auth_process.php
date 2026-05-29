<?php
// Include database connection and global session initialization
include 'db_connect.php';

// ==========================================
// 1. REGISTRATION PROCESSING LOGIC (Updated for Team Codes)
// ==========================================
if (isset($_POST['register_action'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = $_POST['password'];
    
    // Catch the submitted secret authorization key string entry
    $secret_key = isset($_POST['secret_key']) ? trim($_POST['secret_key']) : '';

    // DYNAMIC ROLE EVALUATION MATRIX
    // You can change these passwords to whatever secret keys you want!
    if ($secret_key === 'LumiAdmin2026') {
        $role = 'admin';
    } elseif ($secret_key === 'LumiStaff2026') {
        $role = 'staff';
    } else {
        $role = 'customer'; // Default fallback security setting if empty or wrong
    }

    $check_email = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $check_email->bind_param("s", $email);
    $check_email->execute();
    $result = $check_email->get_result();

    if ($result->num_rows > 0) {
        die("Error: An account with this email address already exists. <a href='login.php'>Login here</a>");
    }

    $hashed_password = password_hash($password, PASSWORD_BCRYPT);

    $insert_user = $conn->prepare("INSERT INTO users (name, email, password, phone, role) VALUES (?, ?, ?, ?, ?)");
    $insert_user->bind_param("sssss", $name, $email, $hashed_password, $phone, $role);

    if ($insert_user->execute()) {
        header("Location: login.php?signup=success");
        exit();
    } else {
        die("Something went wrong during registration: " . $conn->error);
    }
}

// ==========================================
// 2. LOGIN PROCESSING LOGIC
// ==========================================
if (isset($_POST['login_action'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $find_user = $conn->prepare("SELECT id, name, password, role FROM users WHERE email = ?");
    $find_user->bind_param("s", $email);
    $find_user->execute();
    $result = $find_user->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();

        if (password_verify($password, $user['password'])) {
            // Set session variables accurately
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['role']      = trim($user['role']); // trim avoids unexpected database spacing issues

            // Explicitly route and call exit() immediately
            if ($_SESSION['role'] === 'admin') {
                header("Location: admin_dashboard.php");
                exit();
            } elseif ($_SESSION['role'] === 'staff') {
                header("Location: staff_dashboard.php");
                exit();
            } else {
                header("Location: customer_dashboard.php");
                exit();
            }
            
        } else {
            header("Location: login.php?error=invalid_credentials");
            exit();
        }
    } else {
        header("Location: login.php?error=invalid_credentials");
        exit();
    }
}
?>