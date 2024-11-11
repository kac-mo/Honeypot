<?php
session_start();
$session_id = $_SESSION['session_id'] ?? null; // Use the session ID initialized in fake_dashboard
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Error Simulation</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        .error-log {
            background-color: #f9f9f9;
            border: 1px solid #ddd;
            padding: 10px;
            border-radius: 5px;
            max-width: 400px;
            margin: 20px auto;
        }
    </style>
</head>
<body>

<div class="container">
    <h2>Error Simulation</h2>
    <p>Attempting to access restricted files...</p>

    <div id="error-message" class="error-log" style="display: none;">
        <p><strong>Error:</strong> <span id="error-code"></span></p>
        <p><span id="error-description"></span></p>
        <button id="retry-btn" onclick="simulateError()">Retry</button>
    </div>
</div>

<script>
    const errorMessages = [
        { code: 403, description: "Forbidden. You do not have permission to access this resource." },
        { code: 404, description: "Not Found. The requested file or directory does not exist." },
        { code: 500, description: "Internal Server Error. Please try again later." },
        { code: 503, description: "Service Unavailable. The server is currently unable to handle the request." },
        { code: 401, description: "Unauthorized. Authentication is required to access this resource." }
    ];

    function logAction(actionType, details) {
        fetch('log_activity.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                endpoint: 'error_simulation.php',
                action_type: actionType,
                details: details
            })
        });
    }

    function simulateError() {
        const randomError = errorMessages[Math.floor(Math.random() * errorMessages.length)];
        document.getElementById('error-code').textContent = `Error ${randomError.code}`;
        document.getElementById('error-description').textContent = randomError.description;
        document.getElementById('error-message').style.display = 'block';

        // Log the error event
        logAction('error_simulation', `Simulated error: ${randomError.code} - ${randomError.description}`);
    }

    // Initial error simulation with delay
    setTimeout(simulateError, 4000);
</script>

</body>
</html>
