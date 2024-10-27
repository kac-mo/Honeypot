#!/bin/bash

echo "Setting up the Honeypot Attack Dashboard..."

# Install necessary system packages
sudo apt update
sudo apt install -y apache2 php libapache2-mod-php python3-venv mysql-server hydra

# Create and activate Python virtual environment for Flask
python3 -m venv venv
source venv/bin/activate

# Install Python dependencies
pip install flask pandas plotly

# Copy PHP script to Apache web directory
sudo cp index.php /var/www/html/index.php
sudo cp real_dashboard.php /var/www/html/real_dashboard.php
sudo cp fake_dashboard.php /var/www/html/fake_dashboard.php
sudo cp style.css /var/www/html/style.css

# Ensure the log file exists and is writable
touch /var/www/html/login_attempts.txt
sudo chmod 666 /var/www/html/login_attempts.txt

# Restart Apache to make sure everything is loaded
sudo systemctl restart apache2

# Start the Flask app
export FLASK_APP=app.py
flask run --port=5002 &

echo "Honeypot setup complete. Visit the dashboard at http://localhost:5002"

