<?php
// Konfiguracja połączenia z bazą danych
$host = 'localhost';
$user = 'honeypot_user';
$password = 'simplepassword';
$database = 'honeypot_db';

$conn = new mysqli($host, $user, $password, $database);

if ($conn->connect_error) {
    die("Błąd połączenia z bazą danych: " . $conn->connect_error);
}

$sql_top_ips = "SELECT ip_address, COUNT(*) AS attempts 
                FROM login_attempts 
                GROUP BY ip_address 
                ORDER BY attempts DESC 
                LIMIT 5";
$result_top_ips = $conn->query($sql_top_ips);

$ip_addresses = [];
$attempts = [];

while ($row = $result_top_ips->fetch_assoc()) {
    $ip_addresses[] = $row['ip_address'];
    $attempts[] = $row['attempts'];
}

$sql_time_spent = "SELECT ip_address, SUM(total_duration) AS total_time 
                   FROM attacker_sessions 
                   GROUP BY ip_address 
                   ORDER BY total_time DESC 
                   LIMIT 10";
$result_time_spent = $conn->query($sql_time_spent);

$time_ips = [];
$time_spent = [];

while ($row = $result_time_spent->fetch_assoc()) {
    $time_ips[] = $row['ip_address'];
    $time_spent[] = $row['total_time'];
}


// Pobierz ostatnie 50 prób logowania z wszystkimi danymi
$sql_last_attempts = "SELECT id, session_id, time, ip_address, request_method, 
                      user_agent, referrer, language, headers, post_data, 
                      suspicious, suspicion_reason 
                      FROM login_attempts 
                      ORDER BY time DESC 
                      LIMIT 50";
$result_last_attempts = $conn->query($sql_last_attempts);

// Pobierz unikalne session_id do dropdown menu
$sql_sessions = "SELECT session_id FROM attacker_sessions ORDER BY start_time DESC";
$result_sessions = $conn->query($sql_sessions);
$sessions = [];

while ($row = $result_sessions->fetch_assoc()) {
    $sessions[] = $row['session_id'];
}

// Pobierz dane do tabeli
$sql_attacker_sessions = "SELECT session_id, ip_address, start_time, last_activity_time, total_duration, status 
                          FROM attacker_sessions 
                          ORDER BY start_time DESC";
$result_attacker_sessions = $conn->query($sql_attacker_sessions);


// Pobierz dane do tabeli activity_log, uwzględniając filtr session_id
$selected_session_id_activity = isset($_GET['activity_session_id']) ? $_GET['activity_session_id'] : null;

if ($selected_session_id_activity) {
    $sql_activity_log = "SELECT activity_id, session_id, endpoint, action_type, details, timestamp 
                         FROM activity_log 
                         WHERE session_id = ?
                         ORDER BY timestamp DESC";
    $stmt_activity = $conn->prepare($sql_activity_log);
    $stmt_activity->bind_param("s", $selected_session_id_activity);
    $stmt_activity->execute();
    $result_activity_log = $stmt_activity->get_result();
} else {
    $sql_activity_log = "SELECT activity_id, session_id, endpoint, action_type, details, timestamp 
                         FROM activity_log 
                         ORDER BY timestamp DESC";
    $result_activity_log = $conn->query($sql_activity_log);
}

$sql_logins_per_day = "SELECT DATE(time) AS login_date, COUNT(*) AS login_count 
                       FROM login_attempts 
                       GROUP BY DATE(time) 
                       ORDER BY login_date";
$result_logins_per_day = $conn->query($sql_logins_per_day);

$login_dates = [];
$login_counts = [];

while ($row = $result_logins_per_day->fetch_assoc()) {
    $login_dates[] = $row['login_date'];
    $login_counts[] = $row['login_count'];
}

$sql_hourly_logins = "SELECT HOUR(time) AS login_hour, COUNT(*) AS login_count
                      FROM login_attempts
                      GROUP BY login_hour
                      ORDER BY login_hour";
$result_hourly_logins = $conn->query($sql_hourly_logins);

$login_hours = [];
$login_counts = [];

while ($row = $result_hourly_logins->fetch_assoc()) {
    $login_hours[] = $row['login_hour'];
    $login_counts[] = $row['login_count'];
}

$sql_suspicion_reasons = "
    SELECT 
        CASE
            WHEN suspicion_reason LIKE ' Suspicious country:%' THEN 'Suspicious Country'
            WHEN suspicion_reason LIKE 'Too many login attempts from IP:%' THEN 'Too Many Login Attempts'
            WHEN suspicion_reason LIKE ' Suspicious user-agent detected:%' THEN 'Suspicious user-agent detected'
            WHEN suspicion_reason LIKE ' Rapid submission detected (time diff:%' THEN 'Rapid submission detected'
            ELSE 'Other'
        END AS grouped_reason,
        COUNT(*) AS reason_count
    FROM login_attempts
    WHERE suspicion_reason IS NOT NULL AND suspicion_reason != ''
    GROUP BY grouped_reason
    ORDER BY reason_count DESC
";
$result_suspicion_reasons = $conn->query($sql_suspicion_reasons);

$suspicion_reasons = [];
$reason_counts = [];

while ($row = $result_suspicion_reasons->fetch_assoc()) {
    $suspicion_reasons[] = $row['grouped_reason'];
    $reason_counts[] = $row['reason_count'];
}

$sql_action_counts = "
    SELECT 
        action_type, 
        COUNT(*) AS action_count
    FROM activity_log
    GROUP BY action_type
    ORDER BY action_count DESC
";
$result_action_counts = $conn->query($sql_action_counts);

$action_types = [];
$action_counts = [];

while ($row = $result_action_counts->fetch_assoc()) {
    $action_types[] = $row['action_type'];
    $action_counts[] = $row['action_count'];
}




$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Honeypot Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f8f9fa;
        }
        .container {
            margin-top: 50px;
            margin: 20px auto;
        }
        .hidden {
            display: none;
        }
        .visible {
            display: block;
        }
        .table {
            margin-left: 0px;
            width: 100%;
        }
    </style>
</head>
<body>
<div class="container">
    <h1 class="text-center">Honeypot Attack Dashboard</h1>
    
    <!-- Dropdown menu -->
    <div class="text-center mb-4">
        <label for="viewSelector" class="form-label">Select View:</label>
        <select class="form-select" id="viewSelector" onchange="toggleView(this.value)">
            <option value="activityLog">Activity Log (Table)</option>
            <option value="attackerSessions">Attacker Sessions (Table)</option>
            <option value="table">Last 50 Login Attempts (Table)</option>
            <option value="chart">Top 5 Attacker IPs (Chart)</option>
            <option value="timeSpent">Time Spent by IP (Chart)</option>
            <option value="loginsPerDay">Logins Per Day (Chart)</option>
            <option value="hourlyLogins">Hourly Logins (Chart)</option>
            <option value="suspicionReasons">Suspicious Reasons (Chart)</option>
            <option value="actions">Actions (Chart)</option>
        </select>
    </div>

    <div id="activityLogSection" class="visible">
        <h3 class="text-left">Activity Log</h3>
        
        <!-- Dropdown menu do filtrowania -->
        <form method="GET" class="mb-4">
            <label for="activitySessionFilter" class="form-label">Filter by Session ID:</label>
            <select class="form-select w-50" id="activitySessionFilter" name="activity_session_id" onchange="this.form.submit()">
                <option value="">Show All</option>
                <?php foreach ($sessions as $session): ?>
                    <option value="<?= htmlspecialchars($session) ?>" <?= $session === $selected_session_id_activity ? 'selected' : '' ?>>
                        <?= htmlspecialchars($session) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>

        <!-- Tabela danych -->
        <table class="table table-striped table-bordered w-100">
            <thead>
                <tr>
                    <th>Activity ID</th>
                    <th>Session ID</th>
                    <th>Endpoint</th>
                    <th>Action Type</th>
                    <th>Details</th>
                    <th>Timestamp</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result_activity_log->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['activity_id']) ?></td>
                        <td><?= htmlspecialchars($row['session_id']) ?></td>
                        <td><?= htmlspecialchars($row['endpoint']) ?></td>
                        <td><?= htmlspecialchars($row['action_type']) ?></td>
                        <td><?= htmlspecialchars($row['details']) ?></td>
                        <td><?= htmlspecialchars($row['timestamp']) ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>


    <div id="attackerSessionsSection" class="hidden">
        <h3 class="text-left">Attacker Sessions</h3>

        <!-- Tabela danych -->
        <table class="table table-striped table-bordered w-100">
            <thead>
                <tr>
                    <th>Session ID</th>
                    <th>IP Address</th>
                    <th>Start Time</th>
                    <th>Last Activity Time</th>
                    <th>Total Duration (s)</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result_attacker_sessions->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['session_id']) ?></td>
                        <td><?= htmlspecialchars($row['ip_address']) ?></td>
                        <td><?= htmlspecialchars($row['start_time']) ?></td>
                        <td><?= htmlspecialchars($row['last_activity_time']) ?></td>
                        <td><?= htmlspecialchars($row['total_duration']) ?></td>
                        <td><?= htmlspecialchars($row['status']) ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>


    <!-- Chart Section -->
    <div id="chartSection" class="hidden">
        <h3 class="text-center">Top 5 Attacker IPs</h3>
        <canvas id="topIpsChart" width="400" height="200"></canvas>
    </div>

    <!-- Chart Section for Time Spent by IP -->
    <div id="timeSpentSection" class="hidden">
        <h3 class="text-center">Time Spent by IP</h3>
        <canvas id="timeSpentChart" width="400" height="200"></canvas>
    </div>

    <!-- Chart Section for Logins Per Day -->
    <div id="loginsPerDaySection" class="hidden">
        <h3 class="text-center">Logins Per Day</h3>
        <canvas id="loginsPerDayChart" width="400" height="200"></canvas>
    </div>

    <!-- Chart Section for Hourly Logins -->
    <div id="hourlyLoginsSection" class="hidden">
        <h3 class="text-center">Hourly Login Counts (Summed Across All Days)</h3>
        <canvas id="hourlyLoginsChart" width="400" height="200"></canvas>
    </div>

    <!-- Chart Section for Suspicious Reasons -->
    <div id="suspicionReasonsSection" class="hidden">
        <h3 class="text-center">Most Common Suspicious Reasons</h3>
        <canvas id="suspicionReasonsChart" width="400" height="200"></canvas>
    </div>

    <div id="actionsSection" class="hidden">
        <h3 class="text-center">Number of Actions by Type</h3>
        <canvas id="actionsChart" width="400" height="200"></canvas>
    </div>




    <!-- Table Section -->
    <div id="tableSection" class="hidden">
        <h3 class="text-left">Last 50 Login Attempts (Detailed)</h3>
        <table class="table table-striped table-bordered w-100">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Session ID</th>
                    <th>Time</th>
                    <th>IP Address</th>
                    <th>Request Method</th>
                    <th>User Agent</th>
                    <th>Referrer</th>
                    <th>Language</th>
                    <th>Suspicious</th>
                    <th>Suspicion Reason</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result_last_attempts->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['id']) ?></td>
                        <td><?= htmlspecialchars($row['session_id']) ?></td>
                        <td><?= htmlspecialchars($row['time']) ?></td>
                        <td><?= htmlspecialchars($row['ip_address']) ?></td>
                        <td><?= htmlspecialchars($row['request_method']) ?></td>
                        <td><?= htmlspecialchars($row['user_agent']) ?></td>
                        <td><?= htmlspecialchars($row['referrer']) ?></td>
                        <td><?= htmlspecialchars($row['language']) ?></td>
                        <td><?= $row['suspicious'] ? 'Yes' : 'No' ?></td>
                        <td><?= htmlspecialchars($row['suspicion_reason']) ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    


<script>
    // Funkcja przełączająca widoczność sekcji
    // Dodaj do funkcji toggleView obsługę loginsPerDaySection
    function toggleView(view) {
        // Resetujemy widoczność wszystkich sekcji
        document.getElementById('chartSection').className = 'hidden';
        document.getElementById('timeSpentSection').className = 'hidden';
        document.getElementById('tableSection').className = 'hidden';
        document.getElementById('attackerSessionsSection').className = 'hidden';
        document.getElementById('activityLogSection').className = 'hidden';
        document.getElementById('loginsPerDaySection').className = 'hidden';
        document.getElementById('hourlyLoginsSection').className = 'hidden';
        document.getElementById('suspicionReasonsSection').className = 'hidden';
        document.getElementById('actionsSection').className = 'hidden';

        // Ustawiamy widoczność wybranej sekcji
        if (view === 'chart') {
            document.getElementById('chartSection').className = 'visible';
        } else if (view === 'timeSpent') {
            document.getElementById('timeSpentSection').className = 'visible';
        } else if (view === 'table') {
            document.getElementById('tableSection').className = 'visible';
        } else if (view === 'attackerSessions') {
            document.getElementById('attackerSessionsSection').className = 'visible';
        } else if (view === 'activityLog') {
            document.getElementById('activityLogSection').className = 'visible';
        } else if (view === 'loginsPerDay') {
            document.getElementById('loginsPerDaySection').className = 'visible';
        } else if (view === 'hourlyLogins') {
            document.getElementById('hourlyLoginsSection').className = 'visible';
        } else if (view === 'suspicionReasons') {
            document.getElementById('suspicionReasonsSection').className = 'visible';
        } else if (view === 'actions') {
            document.getElementById('actionsSection').className = 'visible';
        }



    }

    // Ustawienie wykresu "Top 5 Attacker IPs"
    const ctx = document.getElementById('topIpsChart').getContext('2d');
    const chart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($ip_addresses) ?>,
            datasets: [{
                label: 'Number of Attempts',
                data: <?= json_encode($attempts) ?>,
                backgroundColor: 'rgba(75, 192, 192, 0.2)',
                borderColor: 'rgba(75, 192, 192, 1)',
                borderWidth: 1
            }]
        },
        options: {
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });

    // Ustawienie wykresu "Logins Per Day"
    const loginsCtx = document.getElementById('loginsPerDayChart').getContext('2d');
    const loginsChart = new Chart(loginsCtx, {
        type: 'line',
        data: {
            labels: <?= json_encode($login_dates) ?>,
            datasets: [{
                label: 'Number of Logins',
                data: <?= json_encode($login_counts) ?>,
                backgroundColor: 'rgba(54, 162, 235, 0.2)',
                borderColor: 'rgba(54, 162, 235, 1)',
                borderWidth: 1,
                tension: 0.4 // Łagodniejsze linie
            }]
        },
        options: {
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });

    // Ustawienie wykresu "Hourly Logins"
    const hourlyCtx = document.getElementById('hourlyLoginsChart').getContext('2d');
    const hourlyChart = new Chart(hourlyCtx, {
        type: 'line',
        data: {
            labels: <?= json_encode($login_hours) ?>.map(hour => hour + ':00'),
            datasets: [{
                label: 'Number of Logins',
                data: <?= json_encode($login_counts) ?>,
                backgroundColor: 'rgba(54, 162, 235, 0.2)',
                borderColor: 'rgba(54, 162, 235, 1)',
                borderWidth: 2
            }]
        },
        options: {
            scales: {
                x: {
                    title: {
                        display: true,
                        text: 'Hour of Day'
                    }
                },
                y: {
                    title: {
                        display: true,
                        text: 'Login Count'
                    },
                    beginAtZero: true
                }
            }
        }
    });

    // Ustawienie wykresu "Suspicious Reasons"
    const suspicionCtx = document.getElementById('suspicionReasonsChart').getContext('2d');
    const suspicionChart = new Chart(suspicionCtx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($suspicion_reasons) ?>,
            datasets: [{
                label: 'Number of Occurrences',
                data: <?= json_encode($reason_counts) ?>,
                backgroundColor: 'rgba(153, 102, 255, 0.2)',
                borderColor: 'rgba(153, 102, 255, 1)',
                borderWidth: 1
            }]
        },
        options: {
            indexAxis: 'y', // Horizontal bar chart
            scales: {
                x: {
                    title: {
                        display: true,
                        text: 'Number of Occurrences'
                    },
                    beginAtZero: true
                },
                y: {
                    title: {
                        display: true,
                        text: 'Suspicion Reasons'
                    }
                }
            }
        }
    });

    // Ustawienie wykresu dla Action Types
    const actionsCtx = document.getElementById('actionsChart').getContext('2d');
    const actionsChart = new Chart(actionsCtx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($action_types) ?>,
            datasets: [{
                label: 'Number of Actions',
                data: <?= json_encode($action_counts) ?>,
                backgroundColor: 'rgba(75, 192, 192, 0.2)',
                borderColor: 'rgba(75, 192, 192, 1)',
                borderWidth: 1
            }]
        },
        options: {
            scales: {
                x: {
                    title: {
                        display: true,
                        text: 'Action Types'
                    }
                },
                y: {
                    title: {
                        display: true,
                        text: 'Number of Actions'
                    },
                    beginAtZero: true
                }
            }
        }
    });




    // Ustawienie wykresu "Time Spent by IP"
    const timeCtx = document.getElementById('timeSpentChart').getContext('2d');
    const timeChart = new Chart(timeCtx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($time_ips) ?>,
            datasets: [{
                label: 'Time Spent (seconds)',
                data: <?= json_encode($time_spent) ?>,
                backgroundColor: 'rgba(255, 99, 132, 0.2)',
                borderColor: 'rgba(255, 99, 132, 1)',
                borderWidth: 1
            }]
        },
        options: {
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
