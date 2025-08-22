<?php
session_start();
require_once '../config/database.php';

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    // Log login attempt
    error_log("Login attempt - Username: " . $username);
    
    if (empty($username) || empty($password)) {
        header('Location: ../index.php?error=Please fill in all fields');
        exit();
    }
    
    $conn = getDBConnection();
    
    $stmt = $conn->prepare("SELECT AdminID, Username, Password FROM admins WHERE Username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    // Log query results
    error_log("Query results - Rows found: " . $result->num_rows);
    
    if ($result->num_rows === 1) {
        $admin = $result->fetch_assoc();
        error_log("Password verification attempt for user: " . $admin['Username']);
        if (password_verify($password, $admin['Password'])) {
            error_log("Password verification successful");
            $_SESSION['admin_id'] = $admin['AdminID'];
            $_SESSION['username'] = $admin['Username'];
            header('Location: ../admin/dashboard.php');
            exit();
        } else {
            error_log("Password verification failed");
        }
    }
    
    header('Location: ../index.php?error=Invalid username or password');
    exit();
}

header('Location: ../index.php');
exit(); 