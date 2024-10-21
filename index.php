`<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Honeypot Login</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f9;
            margin: 0;
            padding: 0;
        }

        .container {
            width: 100%;
            max-width: 400px;
            margin: 50px auto;
            padding: 20px;
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }

        h2 {
            text-align: center;
            color: #333;
        }

        form {
            display: flex;
            flex-direction: column;
        }

        label {
            margin-bottom: 10px;
            color: #333;
        }

        input[type="text"], input[type="password"] {
            padding: 10px;
            margin-bottom: 20px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 16px;
        }

        input[type="submit"] {
            background-color: #28a745;
            color: #fff;
            padding: 10px;
            border: none;
            border-radius: 4px;
            font-size: 16px;
            cursor: pointer;
        }

        input[type="submit"]:hover {
            background-color: #218838;
        }

        .error {
            color: red;
            text-align: center;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>

<div class="container">
    <h2>Login Form</h2>

    <?php

    session_start();

    // Enable error reporting for debugging
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);

    // Error logging for the honeypot
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Capture user input
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';

        // Capture additional details
        $ip_address = $_SERVER['REMOTE_ADDR'];
        $user_agent = $_SERVER['HTTP_USER_AGENT'];
        $time = date('Y-m-d H:i:s');
        $request_method = $_SERVER['REQUEST_METHOD'];
        $referrer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'Direct Access';
        $accept_language = isset($_SERVER['HTTP_ACCEPT_LANGUAGE']) ? $_SERVER['HTTP_ACCEPT_LANGUAGE'] : 'Unknown'; // Fixed this line
        $post_data = json_encode($_POST);
        $headers_json = json_encode(getallheaders());

        // Log data into login_attempts.txt
        $log_data = "Time: $time, IP: $ip_address, Method: $request_method, User-Agent: $user_agent, Referrer: $referrer, Language: $accept_language, Headers: $headers_json, POST Data: $post_data\n";
        file_put_contents('login_attempts.txt', $log_data, FILE_APPEND);

        // Simple authentication simulation
        // Database connection (replace with your actual credentials)
        $conn = new mysqli("localhost", "honeypot_user", "simplepassword", "honeypot_db");

        if ($conn->connect_error) {
            die("Connection failed: " . $conn->connect_error);
        }

        // Simulate login verification
        $sql = "SELECT * FROM users WHERE username='$username' AND password='$password'";
        $result = $conn->query($sql);

        if ($result->num_rows > 0) {
            echo "<p class='success'>Login successful!</p>";
        } else {
            echo "<p class='error'>Login failed! Invalid username or password.</p>";
        }

        $conn->close();
    }
    ?>

    <form action="index.php" method="POST">
        <label for="username">Username</label>
        <input type="text" id="username" name="username" placeholder="Enter your username" required>

        <label for="password">Password</label>
        <input type="password" id="password" name="password" placeholder="Enter your password" required>

        <input type="submit" value="Login">
    </form>
</div>

</body>
</html>

