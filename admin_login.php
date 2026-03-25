<?php
session_start();
include 'db_connect.php';

// ensure mysqli variable exists
if (!isset($mysqli)) {
    if (isset($conn)) $mysqli = $conn;
    else die('Database connection not found. Ensure db_connect.php sets $mysqli.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$username = isset($_POST['username']) ? trim($_POST['username']) : '';
$password = isset($_POST['password']) ? trim($_POST['password']) : '';

// Validate inputs are not empty
if (empty($username) || empty($password)) {
    header('Location: index.php?error=invalid&type=admin');
    exit;
}

// Query admin by username
$stmt = $mysqli->prepare("SELECT id, username, password FROM admins WHERE username = ? LIMIT 1");
if ($stmt === false) {
    die('Prepare failed: ' . $mysqli->error);
}

$stmt->bind_param('s', $username);
$stmt->execute();
$result = $stmt->get_result();
$admin = $result->fetch_assoc();
$stmt->close();

// Validate: admin exists AND password matches
if ($admin && $password === $admin['password']) {
    // Login success
    $_SESSION['admin_logged_in'] = true;
    $_SESSION['admin_id'] = $admin['id'];
    $_SESSION['admin_username'] = $admin['username'];
    header('Location: admin_dashboard.php');
    exit;
} else {
    // Login failed: either admin not found or password wrong
    // Show generic "Invalid Admin Credentials" for security
    // Pass type=admin so index.php shows the correct error message
    header('Location: index.php?error=invalid&type=admin');
    exit;
}
?>