<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Starting database check...\n";

try {
    echo "Connecting to MySQL server...\n";
    $conn = new mysqli('localhost', 'root', '');
    
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    
    echo "Creating database if not exists...\n";
    $conn->query("CREATE DATABASE IF NOT EXISTS lms");
    $conn->select_db('lms');
    
    echo "Creating admin table if not exists...\n";
    $conn->query("
        CREATE TABLE IF NOT EXISTS admins (
            AdminID INT PRIMARY KEY AUTO_INCREMENT,
            Username VARCHAR(50) NOT NULL UNIQUE,
            Password VARCHAR(255) NOT NULL
        )
    ");
    
    echo "Setting up admin user...\n";
    // Delete existing admin user if exists
    $conn->query("DELETE FROM admins WHERE Username = 'admin'");
    
    // Create fresh admin user
    $username = 'admin';
    $password = 'admin123';
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO admins (Username, Password) VALUES (?, ?)");
    $stmt->bind_param("ss", $username, $hash);
    
    if ($stmt->execute()) {
        echo "Successfully created admin user with fresh credentials:\n";
        echo "Username: admin\n";
        echo "Password: admin123\n";
        
        // Verify the hash
        $result = $conn->query("SELECT Password FROM admins WHERE Username = 'admin'");
        $admin = $result->fetch_assoc();
        echo "\nVerifying password hash...\n";
        if (password_verify('admin123', $admin['Password'])) {
            echo "Password hash verification successful!\n";
        } else {
            echo "WARNING: Password hash verification failed!\n";
        }
    }
    
    $conn->close();
    echo "\nDatabase setup completed successfully.\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
} catch (Error $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?> 