<?php
session_start(); // Start the session to track login attempts

// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Include the configuration file
require_once 'config.php';

// Function to get geolocation using IP
function get_geolocation($ip) {
    $api_url = "http://ip-api.com/json/$ip";
    $response = file_get_contents($api_url);
    $data = json_decode($response, true);

    return ($data['status'] === 'success') ? $data['country'] : 'Unknown';
}

// Initialize or clean up session data for rate limiting
if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = [];
}

// Get the user's IP address
$ip_address = $_SERVER['REMOTE_ADDR'];

// Clean up old attempts from the session that are outside the time window
$_SESSION['login_attempts'] = array_filter($_SESSION['login_attempts'], function ($attempt) {
    return $attempt['time'] > time() - TIME_WINDOW;
});

// Count the number of attempts from this IP
$attempts_from_ip = array_filter($_SESSION['login_attempts'], function ($attempt) use ($ip_address) {
    return $attempt['ip'] === $ip_address;
});

// Prepare suspicion flag and reason
$suspicious = false;
$reason = '';

// Check if the IP has exceeded the maximum allowed attempts
if (count($attempts_from_ip) >= MAX_ATTEMPTS) {
    $suspicious = true;
    $reason = "Too many login attempts from IP: $ip_address.";
}

// If the request is a POST, proceed with the login and additional checks
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Generate a unique session ID for each login attempt, if not already set
    if (!isset($_SESSION['session_id'])) {
        $_SESSION['session_id'] = uniqid('session_', true);
    }
    $session_id = $_SESSION['session_id'];

    // Capture user input
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    // Capture additional details
    $user_agent = $_SERVER['HTTP_USER_AGENT'];
    $time = date('Y-m-d H:i:s');
    $request_method = $_SERVER['REQUEST_METHOD'];
    $referrer = $_SERVER['HTTP_REFERER'] ?? 'Direct Access';
    $accept_language = $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? 'Unknown';
    $post_data = json_encode($_POST);
    $headers_json = json_encode(getallheaders());

    // Geolocation analysis
    if (ENABLE_GEOLOCATION_CHECK) {
        $country = get_geolocation($ip_address);
        if (!in_array($country, $allowed_countries)) {
            $suspicious = true;
            $reason .= " Suspicious country: $country.";
        }
    }

    // User-agent filtering
    if (ENABLE_USER_AGENT_CHECK) {
        $is_legitimate = false;
        foreach ($legitimate_agents as $agent) {
            if (strpos($user_agent, $agent) !== false) {
                $is_legitimate = true;
                break;
            }
        }

        if (!$is_legitimate) {
            $suspicious = true;
            $reason .= " Suspicious user-agent detected: $user_agent.";
        }
    }

    // Behavioral analysis: check time difference between form load and submission
    if (ENABLE_TIME_DIFFERENCE_CHECK) {
        $start_time = $_POST['start_time'];
        $submission_time = time();
        $time_diff = $submission_time - $start_time;

        if ($time_diff < MIN_SUBMISSION_TIME) {
            $suspicious = true;
            $reason .= " Rapid submission detected (time diff: $time_diff seconds).";
        }
    }

    // Log data into the database
    $suspicion_status = $suspicious ? 1 : 0;

    // Database connection
    $conn = new mysqli("localhost", "honeypot_user", "simplepassword", "honeypot_db");

    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    // Insert log entry into the login_attempts table with session_id
    $stmt = $conn->prepare("INSERT INTO login_attempts (session_id, time, ip_address, request_method, user_agent, referrer, language, headers, post_data, suspicious, suspicion_reason) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssssssis", $session_id, $time, $ip_address, $request_method, $user_agent, $referrer, $accept_language, $headers_json, $post_data, $suspicion_status, $reason);
    $stmt->execute();
    $stmt->close();

    // If the user is suspicious, apply time-wasting and redirect to a fake environment
    if ($suspicious) {
        // Add session to attacker_sessions only if suspicious
        $stmt = $conn->prepare("INSERT IGNORE INTO attacker_sessions (session_id, ip_address) VALUES (?, ?)");
        $stmt->bind_param("ss", $session_id, $ip_address);
        $stmt->execute();
        $stmt->close();

        sleep(rand(5, 15)); // Introduce a random delay between 5 and 15 seconds
        header("Location: fake_dashboard.php");
        exit();
    }

    // Simple authentication simulation
    $sql = "SELECT * FROM users WHERE username=? AND password=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $username, $password);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        // Redirect legitimate users to the real dashboard
        header("Location: real_dashboard.php");
        exit();
    } else {
        echo "<p class='error'>Login failed! Invalid username or password.</p>";
    }

    $stmt->close();
    $conn->close();

    // Log the current attempt (for rate limiting)
    $_SESSION['login_attempts'][] = ['ip' => $ip_address, 'time' => time()];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Honeypot Login</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">
    <h2>Login Form</h2>

    <form action="index.php" method="POST">
        <label for="username">Username</label>
        <input type="text" id="username" name="username" placeholder="Enter your username" required>

        <label for="password">Password</label>
        <input type="password" id="password" name="password" placeholder="Enter your password" required>

        <!-- Hidden field for behavioral analysis -->
        <input type="hidden" name="start_time" value="<?php echo time(); ?>">

        <input type="submit" value="Login">
    </form>
</div>

</body>
</html>
