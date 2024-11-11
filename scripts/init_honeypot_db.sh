#!/bin/bash

# Check if MariaDB is installed
if ! command -v mariadb &> /dev/null
then
    echo "MariaDB could not be found. Please install MariaDB and try again."
    exit
fi

echo "Initializing honeypot_db and setting up honeypot_user..."

# Prompt for the MariaDB root password
echo "Please enter your MariaDB root password:"
read -s MYSQL_ROOT_PASSWORD

# Execute MariaDB commands to initialize the database and user
sudo mariadb -u root -p$MYSQL_ROOT_PASSWORD <<EOF

-- Create the database if it doesn't already exist
CREATE DATABASE IF NOT EXISTS honeypot_db;

-- Create the honeypot_user and grant privileges if it doesn't exist
CREATE USER IF NOT EXISTS 'honeypot_user'@'localhost' IDENTIFIED BY 'simplepassword';
GRANT ALL PRIVILEGES ON honeypot_db.* TO 'honeypot_user'@'localhost';
FLUSH PRIVILEGES;

-- Use the honeypot_db database
USE honeypot_db;

-- Create the users table to store sample users
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(255) NOT NULL,
    password VARCHAR(255) NOT NULL
);

-- Create the attacker_sessions table to log each session
CREATE TABLE IF NOT EXISTS attacker_sessions (
    session_id VARCHAR(50) PRIMARY KEY,
    ip_address VARCHAR(45),
    start_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_activity_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    total_duration INT COMMENT 'Total duration of session in seconds',
    status ENUM('open', 'closed') DEFAULT 'open' COMMENT 'Status of the session'
);

-- Create the login_attempts table to hold all logged details
CREATE TABLE IF NOT EXISTS login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_id VARCHAR(50),  -- session_id is now independent, no foreign key constraint
    time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ip_address VARCHAR(45) NOT NULL,
    request_method VARCHAR(10),
    user_agent TEXT,
    referrer VARCHAR(255),
    language VARCHAR(50),
    headers JSON,
    post_data JSON,
    suspicious BOOLEAN DEFAULT FALSE,
    suspicion_reason TEXT
);

-- Create the activity_log table to log actions in the fake environment
CREATE TABLE IF NOT EXISTS activity_log (
    activity_id INT AUTO_INCREMENT PRIMARY KEY,
    session_id VARCHAR(50),  -- Links to the attacker_sessions table
    endpoint VARCHAR(100) COMMENT 'Fake endpoint accessed, e.g., interactive_shell.php',
    action_type VARCHAR(50) COMMENT 'Type of action, e.g., command, file access, error page',
    details TEXT COMMENT 'Command or file accessed or specific interaction',
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (session_id) REFERENCES attacker_sessions(session_id) ON DELETE CASCADE
);

-- Insert sample users for testing
INSERT INTO users (username, password) VALUES ('admin', 'password123') 
ON DUPLICATE KEY UPDATE username='admin';
INSERT INTO users (username, password) VALUES ('user1', 'letmein') 
ON DUPLICATE KEY UPDATE username='user1';
INSERT INTO users (username, password) VALUES ('testuser', 'testpass') 
ON DUPLICATE KEY UPDATE username='testuser';

EOF

# Message to confirm completion
if [ $? -eq 0 ]; then
    echo "honeypot_db and honeypot_user successfully initialized!"
else
    echo "Error occurred while initializing the honeypot_db."
fi
