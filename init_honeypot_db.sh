#!/bin/bash

# Check if MySQL is installed
if ! command -v mysql &> /dev/null
then
    echo "MySQL could not be found. Please install MySQL and try again."
    exit
fi

echo "Initializing honeypot_db and setting up honeypot_user..."

# Prompt for the MySQL root password
echo "Please enter your MySQL root password:"
read -s MYSQL_ROOT_PASSWORD

# Execute MySQL commands to initialize the database and user
sudo mysql -u root -p$MYSQL_ROOT_PASSWORD <<EOF

-- Create the database if it doesn't already exist
CREATE DATABASE IF NOT EXISTS honeypot_db;

-- Create the honeypot_user and grant privileges if it doesn't exist
CREATE USER IF NOT EXISTS 'honeypot_user'@'localhost' IDENTIFIED BY 'simplepassword';
GRANT ALL PRIVILEGES ON honeypot_db.* TO 'honeypot_user'@'localhost';
FLUSH PRIVILEGES;

-- Use the honeypot_db database
USE honeypot_db;

-- Create the users table if it doesn't already exist
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(255) NOT NULL,
    password VARCHAR(255) NOT NULL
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
