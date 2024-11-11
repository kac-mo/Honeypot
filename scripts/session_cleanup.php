<?php
// Database connection details
$host = 'localhost';
$dbname = 'honeypot_db';
$username = 'honeypot_user';
$password = 'simplepassword';

// Connect to the database
$conn = new mysqli($host, $username, $password, $dbname);
if ($conn->connect_error) {
    error_log("Error: Database connection failed - " . $conn->connect_error);
    exit("Database connection failed");
}

// Define the inactivity threshold in seconds (e.g., 15 minutes = 900 seconds)
$inactivity_threshold = 900; // 15 minutes

// Current timestamp
$current_time = time();

// Query to find sessions that are still 'open' and have been inactive beyond the threshold
$query = "SELECT session_id, UNIX_TIMESTAMP(last_activity_time) AS last_activity_timestamp, UNIX_TIMESTAMP(start_time) AS start_timestamp FROM attacker_sessions WHERE status = 'open'";
$result = $conn->query($query);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $session_id = $row['session_id'];
        $last_activity_time = $row['last_activity_timestamp'];
        $start_time = $row['start_timestamp'];

        // Calculate inactivity duration
        $inactivity_duration = $current_time - $last_activity_time;

        // If inactivity duration exceeds the threshold, close the session
        if ($inactivity_duration > $inactivity_threshold) {
            // Calculate the total duration of the session
            $total_duration = $last_activity_time - $start_time;

            // Update the session's status to 'closed' and set the total_duration
            $stmt = $conn->prepare("UPDATE attacker_sessions SET status = 'closed', total_duration = ? WHERE session_id = ?");
            $stmt->bind_param("is", $total_duration, $session_id);
            if ($stmt->execute()) {
                error_log("Debug: Closed session - Session ID: $session_id, Total Duration: $total_duration seconds");
            } else {
                error_log("Error: Failed to close session - Session ID: $session_id, Error: " . $stmt->error);
            }
            $stmt->close();
        }
    }
} else {
    error_log("Error: Failed to retrieve sessions - " . $conn->error);
}

$conn->close();
