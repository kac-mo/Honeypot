<?php
session_start(); // Start the session to track login attempts

// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Function to get geolocation using IP
function get_geolocation($ip) {
    $api_url = "http://ip-api.com/json/$ip";
    $response = file_get_contents($api_url);
    $data = json_decode($response, true);

    if ($data['status'] === 'success') {
        return $data['country'];
    } else {
        return 'Unknown';
    }
}

// Initialize or clean up session data for rate limiting
if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = [];
}

// Define the time window (in seconds) and the maximum number of allowed attempts
$time_window = 300; // 5 minutes
$max_attempts = 5;

// Get the user's IP address
$ip_address = $_SERVER['REMOTE_ADDR'];

// Clean up old attempts from the session that are outside the time window
$_SESSION['login_attempts'] = array_filter($_SESSION['login_attempts'], function ($attempt) use ($time_window) {
    return $attempt['time'] > time() - $time_window;
});

// Count the number of attempts from this IP
$attempts_from_ip = array_filter($_SESSION['login_attempts'], function ($attempt) use ($ip_address) {
    return $attempt['ip'] === $ip_address;
});

// Prepare suspicion flag and reason
$suspicious = false;
$reason = '';

// Check if the IP has exceeded the maximum allowed attempts
if (count($attempts_from_ip) >= $max_attempts) {
    $suspicious = true;
    $reason = "Too many login attempts from IP: $ip_address.";
}

// If the request is a POST, proceed with the login and additional checks
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Capture user input
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    // Capture additional details
    $user_agent = $_SERVER['HTTP_USER_AGENT'];
    $time = date('Y-m-d H:i:s');
    $request_method = $_SERVER['REQUEST_METHOD'];
    $referrer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'Direct Access';
    $accept_language = isset($_SERVER['HTTP_ACCEPT_LANGUAGE']) ? $_SERVER['HTTP_ACCEPT_LANGUAGE'] : 'Unknown';
    $post_data = json_encode($_POST);
    $headers_json = json_encode(getallheaders());

    // Geolocation analysis
    $country = get_geolocation($ip_address);
    $allowed_countries = ['Poland', 'Germany', 'USA'];
    if (!in_array($country, $allowed_countries)) {
        $suspicious = true;
        $reason .= " Suspicious country: $country.";
    }

    // User-agent filtering
    $legitimate_agents = ['Mozilla', 'Chrome', 'Firefox', 'Safari'];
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

    // Behavioral analysis: check time difference between form load and submission
    $start_time = $_POST['start_time'];
    $submission_time = time();
    $time_diff = $submission_time - $start_time;

    if ($time_diff < 1) {
        $suspicious = true;
        $reason .= " Rapid submission detected (time diff: $time_diff seconds).";
    }

    // Log data into logs/login_attempts.txt with suspicion status and reason
    $suspicion_status = $suspicious ? 'true' : 'false';
    $log_data = "Time: $time, IP: $ip_address, Suspicious: $suspicion_status, Reason: $reason, Method: $request_method, User-Agent: $user_agent, Referrer: $referrer, Language: $accept_language, Headers: $headers_json, POST Data: $post_data\n";
    file_put_contents('login_attempts.txt', $log_data, FILE_APPEND);

    // If the user is suspicious, apply time-wasting and redirect to a fake environment
    if ($suspicious) {
        sleep(rand(5, 15)); // Introduce a random delay between 5 and 15 seconds

        // Redirect to the fake dashboard
        header("Location: fake_dashboard.php");
        exit();
    }

    // Simple authentication simulation
    $conn = new mysqli("localhost", "honeypot_user", "simplepassword", "honeypot_db");

    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    // Simulate login verification
    $sql = "SELECT * FROM users WHERE username='$username' AND password='$password'";
    $result = $conn->query($sql);

    if ($result->num_rows > 0) {
        // Redirect legitimate users to the real dashboard
        header("Location: real_dashboard.php");
        exit();
    } else {
        echo "<p class='error'>Login failed! Invalid username or password.</p>";
    }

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

