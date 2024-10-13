# Honeypot Attack Dashboard

This project is a honeypot system that captures login attempts using PHP, simulates brute-force attacks with Hydra, and visualizes the attack data in a Flask-based web dashboard using Plotly.

## Features:
- **Attacks Per Second** visualization.
- **Top Attacker IPs** visualization.
- **Top Usernames** visualization.
- Responsive web dashboard using Flask and Plotly.

## Prerequisites
- **Python 3.7+**
- **Apache2** with PHP
- **Hydra** (for simulating brute-force attacks)

## Installation

### 1. Clone the repository:
```bash
git clone https://github.com/MichalMarkowskii/Honeypot.git
cd honeypot
```

### 2. Run the setup script:

- For **Linux/macOS**:
```bash
chmod +x setup.sh
./setup.sh
```

- For **Windows**:
```bash
setup.bat
```

### 3. Start the PHP Server
Ensure that Apache is running with PHP support.

```bash
sudo service apache2 start
```

Make sure that **`index.php`** is accessible via `http://localhost/index.php`.

### 4. Simulate Login Attempts with Hydra:
Run the Hydra attack script to simulate brute-force login attempts on the PHP login page.

```bash
./hydra_attack.sh
```

This will simulate attacks against `index.php` and log the attempts in `login_attempts.txt`.

### 5. Run the Flask App:
Once Hydra logs login attempts, run the Flask app to visualize the attacks:

```bash
source venv/bin/activate
flask run
```

Visit `http://127.0.0.1:5000` to see the dashboard visualizing the login attempts.

## File Structure
```
honeypot-dashboard/
│
├── app.py               # Main Flask app for the dashboard
├── index.php            # PHP script to capture login attempts
├── hydra_attack.sh      # Script to run Hydra and simulate login attacks
├── requirements.txt     # Python dependencies
├── setup.sh             # Setup script for Linux/macOS
├── setup.bat            # Setup script for Windows
├── login_attempts.txt    # Log file to store login attempts
├── templates/           # Flask templates (for HTML files)
│   └── dashboard.html   # Dashboard template
└── README.md            # Project documentation
```

## Manual Setup (Windows)

1. **Create and activate a virtual environment**:
    ```bash
    python -m venv venv
    venv\Scripts\activate
    ```

2. **Install dependencies**:
    ```bash
    pip install -r requirements.txt
    ```

3. **Run the Flask app**:
    ```bash
    set FLASK_APP=app.py
    set FLASK_ENV=development
    flask run
    ```

4. **Visit the dashboard**:
    Open `http://127.0.0.1:5000` in your browser to view the dashboard.

