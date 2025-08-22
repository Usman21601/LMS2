<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../config/database.php';

// Function to create or update an admin user
function createOrUpdateAdmin($username, $password) {
    $conn = getDBConnection();
    
    // Hash the password
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    
    // Check if the admin already exists
    $stmt = $conn->prepare("SELECT AdminID FROM admins WHERE Username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        // Admin exists, update password
        $admin = $result->fetch_assoc();
        $adminID = $admin['AdminID'];
        $stmt_update = $conn->prepare("UPDATE admins SET Password = ? WHERE AdminID = ?");
        $stmt_update->bind_param("si", $hashedPassword, $adminID);
        if ($stmt_update->execute()) {
            echo "Admin password for '{$username}' updated successfully.<br>";
        } else {
            echo "Error updating password: " . $stmt_update->error . "<br>";
        }
        $stmt_update->close();
    } else {
        // Admin does not exist, create new admin
        $stmt_insert = $conn->prepare("INSERT INTO admins (Username, Password) VALUES (?, ?)");
        $stmt_insert->bind_param("ss", $username, $hashedPassword);
        if ($stmt_insert->execute()) {
            echo "Admin user '{$username}' created successfully with the new password.<br>";
        } else {
            echo "Error creating admin: " . $stmt_insert->error . "<br>";
        }
        $stmt_insert->close();
    }
    
    $stmt->close();
    $conn->close();
}

// --- Usage Example ---
// You can call this script directly via browser or CLI.
// For security, it's better to run this once and then remove or protect this file.

// **IMPORTANT**: Replace 'new_admin_username' and 'new_admin_password' with your desired credentials.
$adminUsername = 'admin'; // Or any username you want
$adminPassword = 'password123'; // Choose a strong password

if (isset($_GET['username']) && isset($_GET['password'])) {
    $adminUsername = $_GET['username'];
    $adminPassword = $_GET['password'];
    echo "Processing with provided credentials...<br>";
    createOrUpdateAdmin($adminUsername, $adminPassword);
} elseif (php_sapi_name() == 'cli') {
    // If run from command line
    if ($argc < 3) {
        echo "Usage: php create_admin.php <username> <password>\n";
        exit(1);
    }
    $adminUsername = $argv[1];
    $adminPassword = $argv[2];
    echo "Processing with CLI provided credentials...\n";
    createOrUpdateAdmin($adminUsername, $adminPassword);
} else {
    echo "<p>To use this script, you can either:</p>";
    echo "<ol>";
    echo "    <li>Set the <code>\$adminUsername</code> and <code>\$adminPassword</code> variables directly in this script and then run it.</li>";
    echo "    <li>Access it via your browser with query parameters: <code>create_admin.php?username=YOUR_USERNAME&password=YOUR_PASSWORD</code></li>";
    echo "    <li>Run it from the command line: <code>php auth/create_admin.php YOUR_USERNAME YOUR_PASSWORD</code></li>";
    echo "</ol>";
    echo "<p><strong>Example of updating/creating 'admin' with password 'password123':</strong></p>";
    echo "<p><a href='create_admin.php?username=admin&password=password123'>Click here to set 'admin' with password 'password123'</a></p>";
    echo "<p style='color:red;'><strong>IMPORTANT: For security reasons, remove or restrict access to this file after use!</strong></p>";

    // Example of how to set it directly in the script (uncomment and modify to use)
    /*
    echo "Processing with hardcoded credentials (admin/password123)...<br>";
    createOrUpdateAdmin('admin', 'password123');
    */
}

?> 