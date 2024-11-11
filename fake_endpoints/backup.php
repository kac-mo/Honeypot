<?php
session_start();
$session_id = $_SESSION['session_id'] ?? null; // Use the session ID initialized in fake_dashboard
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Backup</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        .progress-bar {
            width: 100%;
            background-color: #f3f3f3;
            border-radius: 5px;
            margin-top: 15px;
        }
        .progress {
            width: 0;
            height: 20px;
            background-color: #4CAF50;
            border-radius: 5px;
        }
        .status-message {
            margin-top: 10px;
            color: #333;
        }
    </style>
</head>
<body>

<div class="container">
    <h2>Database Backup</h2>
    <p>Preparing to create a backup of your database...</p>

    <!-- Progress Bar -->
    <div class="progress-bar">
        <div id="progress" class="progress"></div>
    </div>
    
    <!-- Status Messages -->
    <div id="backup-status" class="status-message">Initializing backup process...</div>
    <button id="retry-btn" style="display: none;" onclick="retryBackup()">Retry Backup</button>
</div>

<script>
    let progress = 0;
    const progressBar = document.getElementById('progress');
    const statusMessage = document.getElementById('backup-status');
    const retryButton = document.getElementById('retry-btn');

    // Steps for backup process with simulated errors
    const backupSteps = [
        { message: "Connecting to database...", delay: 2000 },
        { message: "Verifying database integrity...", delay: 3000 },
        { message: "Compressing data files...", delay: 4000 },
        { message: "Transferring data to backup location...", delay: 5000, error: true },
        { message: "Finalizing backup...", delay: 2000 }
    ];

    function logAction(actionType, details) {
        fetch('log_activity.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                endpoint: 'backup.php',
                action_type: actionType,
                details: details
            })
        })
        .then(response => response.json())
        .then(data => console.log('Log response:', data))
        .catch(error => console.error('Error logging action:', error));
    }

    function runBackup() {
        // Reset progress and status for retry
        progress = 0;
        progressBar.style.width = '0%';
        statusMessage.textContent = "Initializing backup process...";
        retryButton.style.display = 'none';

        // Execute backup steps with simulated delay and errors
        backupSteps.forEach((step, index) => {
            setTimeout(() => {
                if (step.error) {
                    statusMessage.textContent = `${step.message} Failed. Retrying...`;
                    retryButton.style.display = 'block';
                    alert("Error: Unable to transfer data. Check connection and try again.");
                    logAction('backup_error', `${step.message} failed due to connection issue.`);
                } else {
                    statusMessage.textContent = step.message;
                    progress += 25;
                    progressBar.style.width = progress + '%';
                    logAction('backup_progress', `Progress: ${step.message}`);
                }
            }, backupSteps.slice(0, index + 1).reduce((acc, curr) => acc + curr.delay, 0));
        });
    }

    // Retry button triggers backup process again
    function retryBackup() {
        statusMessage.textContent = "Retrying backup process...";
        progress = 0;
        progressBar.style.width = '0%';
        retryButton.style.display = 'none';
        logAction('backup_retry', 'User retried backup process.');

        setTimeout(() => {
            statusMessage.textContent = "Backup completed successfully!";
            progressBar.style.width = '100%';
            logAction('backup_success', 'Backup completed successfully.');
        }, 3000);
    }

    // Start backup on page load
    window.onload = runBackup;
</script>

</body>
</html>
