#!/bin/bash

echo "Setting up the Honeypot Attack Dashboard..."

# Install necessary system packages
sudo apt update
sudo apt install -y apache2 php libapache2-mod-php python3-venv mariadb-server hydra

# Create and activate Python virtual environment for Flask
python3 -m venv venv
source venv/bin/activate

# Install Python dependencies
pip install flask pandas plotly

# Set up MariaDB (assumes init_honeypot_db.sh handles database initialization)
bash scripts/init_honeypot_db.sh
sudo systemctl restart mariadb

# Copy PHP scripts to Apache web directory
sudo cp public/index.php /var/www/html/index.php
sudo cp public/config.php /var/www/html/config.php
sudo cp public/real_dashboard.php /var/www/html/real_dashboard.php
sudo cp public/fake_dashboard.php /var/www/html/fake_dashboard.php
sudo cp public/style.css /var/www/html/style.css
sudo cp public/dashboard.php /var/www/html/dashboard.php

# Copy fake endpoint files to Apache web directory
sudo mkdir -p /var/www/html/fake_endpoints
sudo cp fake_endpoints/admin_config.php /var/www/html/fake_endpoints/admin_config.php
sudo cp fake_endpoints/backup.php /var/www/html/fake_endpoints/backup.php
sudo cp fake_endpoints/shell.php /var/www/html/fake_endpoints/shell.php
sudo cp fake_endpoints/error_simulation.php /var/www/html/fake_endpoints/error_simulation.php
sudo cp fake_endpoints/log_activity.php /var/www/html/fake_endpoints/log_activity.php

# Clean up
sudo mkdir -p /var/www/html/scripts
sudo cp scripts/session_cleanup.php /var/www/html/scripts/session_cleanup.php

fuser -k 5002/tcp

# Set up cron job for session_cleanup.php to run every 10 minutes
(crontab -l ; echo "*/10 * * * * php /var/www/html/scripts/session_cleanup.php") | crontab -

# Restart Apache to load the new files
sudo systemctl restart apache2

# Start the Flask app
export FLASK_APP=app/app.py
flask run --host=0.0.0.0 --port=5002 &

echo "Honeypot setup complete. Visit the dashboard at http://localhost:5002"
