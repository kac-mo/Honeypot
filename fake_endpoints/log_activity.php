<?php
session_start();
header('Content-Type: application/json');

// Database connection details
$host = 'localhost';
$dbname = 'honeypot_db';
$username = 'honeypot_user';
$password = 'simplepassword';

// Connect to the database
$conn = new mysqli($host, $username, $password, $dbname);
if ($conn->connect_error) {
    error_log("Error: Database connection failed - " . $conn->connect_error);
    die(json_encode(['status' => 'error', 'message' => 'Database connection failed']));
}

// Retrieve JSON input
$data = json_decode(file_get_contents('php://input'), true);
$command = $data['command'] ?? '';
$endpoint = $data['endpoint'] ?? 'unknown';
$action_type = $data['action_type'] ?? '';
$details = $data['details'] ?? '';
$session_id = $_SESSION['session_id'] ?? null;

// Debug: Log received data
error_log("Debug: Received data - Command: $command, Endpoint: $endpoint, Action Type: $action_type, Details: $details, Session ID: $session_id");

// Check if session ID exists
if ($session_id) {
    // Verify if session_id exists in attacker_sessions
    $stmt = $conn->prepare("SELECT session_id, start_time FROM attacker_sessions WHERE session_id = ?");
    $stmt->bind_param("s", $session_id);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows === 0) {
        // Session ID does not exist, insert it into attacker_sessions
        $ip_address = $_SERVER['REMOTE_ADDR'];
        $stmt_insert = $conn->prepare("INSERT INTO attacker_sessions (session_id, ip_address) VALUES (?, ?)");
        $stmt_insert->bind_param("ss", $session_id, $ip_address);
        
        if ($stmt_insert->execute()) {
            error_log("Debug: New session added to attacker_sessions - Session ID: $session_id");
        } else {
            error_log("Error: Failed to add session to attacker_sessions - " . $stmt_insert->error);
        }

        $stmt_insert->close();
    } else {
        error_log("Debug: Session ID already exists in attacker_sessions - Session ID: $session_id");

        // Update last_activity_time and calculate total_duration
        $update_stmt = $conn->prepare("
            UPDATE attacker_sessions
            SET last_activity_time = CURRENT_TIMESTAMP,
                total_duration = TIMESTAMPDIFF(SECOND, start_time, CURRENT_TIMESTAMP)
            WHERE session_id = ?
        ");
        $update_stmt->bind_param("s", $session_id);

        if ($update_stmt->execute()) {
            error_log("Debug: Updated last_activity_time and total_duration for Session ID: $session_id");
        } else {
            error_log("Error: Failed to update last_activity_time and total_duration - " . $update_stmt->error);
        }

        $update_stmt->close();
    }
    $stmt->close();

    // Insert command/activity into activity_log
    $stmt_log = $conn->prepare("INSERT INTO activity_log (session_id, endpoint, action_type, details) VALUES (?, ?, ?, ?)");
    $stmt_log->bind_param("ssss", $session_id, $endpoint, $action_type, $details);

    if ($stmt_log->execute()) {
        error_log("Debug: Activity logged - Session ID: $session_id, Endpoint: $endpoint, Action Type: $action_type, Details: $details");
        echo json_encode(['status' => 'success']);
    } else {
        error_log("Error: Failed to log activity - " . $stmt_log->error);
        echo json_encode(['status' => 'error', 'message' => 'Failed to log activity']);
    }

    $stmt_log->close();
} else {
    error_log("Error: Session ID is missing. Cannot log activity.");
    echo json_encode(['status' => 'error', 'message' => 'Session ID is missing. Cannot log activity.']);
}

$conn->close();
?>
