<?php
session_start();

// Database connection
$host = 'localhost';
$dbname = 'honeypot_db';
$username = 'honeypot_user';
$password = 'simplepassword';
$conn = new mysqli($host, $username, $password, $dbname);

if ($conn->connect_error) {
    error_log("Error: Database connection failed - " . $conn->connect_error);
    die("Connection failed: " . $conn->connect_error);
}

if (isset($_SESSION['session_id'])) {
    // Check if this session ID exists in the database
    $stmt = $conn->prepare("SELECT session_id FROM attacker_sessions WHERE session_id = ?");
    $stmt->bind_param("s", $_SESSION['session_id']);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        // If session_id does not exist in the database, treat it as a new session
        error_log("Debug: Session ID does not exist in the database - regenerating.");
        generateNewSession($conn);
    } else {
        error_log("Debug: Session ID already exists in the database - Session ID: " . $_SESSION['session_id']);
    }

    $stmt->close();
} else {
    // Generate a new session ID if none exists
    error_log("Debug: No session ID found in session - generating new session ID.");
    generateNewSession($conn);
}

// Close the database connection
$conn->close();

function generateNewSession($conn) {
    // Generate a unique session ID and store it in the session
    $_SESSION['session_id'] = uniqid('session_', true);

    // Insert the new session into `attacker_sessions`
    $ip_address = $_SERVER['REMOTE_ADDR'];
    $stmt = $conn->prepare("INSERT INTO attacker_sessions (session_id, ip_address) VALUES (?, ?)");
    $stmt->bind_param("ss", $_SESSION['session_id'], $ip_address);

    if ($stmt->execute()) {
        error_log("Debug: New session added to attacker_sessions - Session ID: " . $_SESSION['session_id']);
    } else {
        error_log("Error: Failed to add session to attacker_sessions - " . $stmt->error);
    }

    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fake Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">
    <h2>Welcome to Admin Dashboard</h2>
    <p>Welcome to the system admin dashboard. You can access system data and configuration using endpoints listed below.</p>

    <h3>Navigation</h3>
    <ul>
        <li><a href="fake_endpoints/admin_config.php">Admin Configuration</a></li>
        <li><a href="fake_endpoints/backup.php">Database Backup</a></li>
        <li><a href="fake_endpoints/shell.php">Interactive Shell</a></li>
        <li><a href="fake_endpoints/error_simulation.php">User Data</a></li>
    </ul>
</div>

</body>
</html>
