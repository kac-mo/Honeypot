<?php
session_start();
$session_id = $_SESSION['session_id'] ?? null; // Use the session ID initialized in fake_dashboard
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Configuration</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        .section {
            margin-bottom: 15px;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            background-color: #f9f9f9;
            cursor: pointer;
        }
        .section h3 {
            margin: 0;
            font-size: 1.1em;
        }
        .section-content {
            display: none;
            margin-top: 10px;
        }
        .toggle-switch {
            display: flex;
            align-items: center;
        }
        .toggle-switch label {
            margin-right: 10px;
        }
        .toggle-switch input[type="checkbox"] {
            transform: scale(1.2);
        }
    </style>
</head>
<body>

<div class="container">
    <h2>Admin Configuration</h2>
    <p>Loading configuration settings...</p>

    <!-- Database Configuration Section -->
    <div class="section" onclick="toggleSection('db-config', 'Viewed database configuration')">
        <h3>Database Configuration</h3>
        <div id="db-config" class="section-content">
            <p><strong>Database Host:</strong> localhost</p>
            <p><strong>Admin Username:</strong> admin</p>
            <p><strong>Encryption Key:</strong> **********</p>
            <p><strong>Last Backup:</strong> Not Available</p>
        </div>
    </div>

    <!-- Security Settings Section -->
    <div class="section" onclick="toggleSection('security-settings', 'Viewed security settings')">
        <h3>Security Settings</h3>
        <div id="security-settings" class="section-content">
            <div class="toggle-switch">
                <label for="firewall-toggle">Firewall Enabled:</label>
                <input type="checkbox" id="firewall-toggle" checked onclick="toggleAlert('firewall')">
            </div>
            <div class="toggle-switch">
                <label for="encryption-toggle">Data Encryption:</label>
                <input type="checkbox" id="encryption-toggle" checked onclick="toggleAlert('encryption')">
            </div>
            <p><strong>Allowed IPs:</strong> 192.168.1.1, 192.168.1.2, 192.168.1.3</p>
        </div>
    </div>

    <!-- Backup Configuration Section -->
    <div class="section" onclick="toggleSection('backup-config', 'Viewed backup configuration')">
        <h3>Backup Configuration</h3>
        <div id="backup-config" class="section-content">
            <p><strong>Last Backup Date:</strong> 2023-11-01</p>
            <button onclick="triggerBackup()">Start Backup</button>
            <p id="backup-status" style="color: green; display: none;">Backup in progress...</p>
        </div>
    </div>

    <!-- User Access Control Section -->
    <div class="section" onclick="toggleSection('user-access', 'Viewed user access control')">
        <h3>User Access Control</h3>
        <div id="user-access" class="section-content">
            <p><strong>Admin Access:</strong> Full</p>
            <p><strong>Guest Access:</strong> Read-Only</p>
            <p><strong>Last Login IP:</strong> 203.0.113.45</p>
            <button onclick="revokeAccess()">Revoke Access</button>
            <p id="access-status" style="color: red; display: none;">Access has been revoked for guest users.</p>
        </div>
    </div>
</div>

<script>
    function logAction(actionType, details) {
        fetch('log_activity.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                endpoint: 'admin_config.php',
                action_type: actionType,
                details: details
            })
        });
    }

    function toggleSection(sectionId, logDetails) {
        const content = document.getElementById(sectionId);
        content.style.display = content.style.display === 'block' ? 'none' : 'block';
        logAction('view_section', logDetails);
    }

    function toggleAlert(setting) {
        setTimeout(() => {
            alert("Changing " + setting + " setting is restricted.");
            logAction('attempt_toggle', `Attempted to toggle ${setting} setting`);
        }, 500);
    }

    function triggerBackup() {
        document.getElementById('backup-status').style.display = 'block';
        logAction('backup_attempt', 'Initiated backup process');
        setTimeout(() => {
            alert("Backup failed: insufficient storage.");
            logAction('backup_failure', 'Backup failed due to insufficient storage');
            document.getElementById('backup-status').style.display = 'none';
        }, 3000);
    }

    function revokeAccess() {
        document.getElementById('access-status').style.display = 'block';
        logAction('revoke_access_attempt', 'Attempted to revoke guest access');
        setTimeout(() => {
            alert("Access revocation is a restricted action.");
            logAction('revoke_access_failure', 'Access revocation denied');
            document.getElementById('access-status').style.display = 'none';
        }, 2000);
    }
</script>

</body>
</html>
