from flask import Flask, render_template, request
import pandas as pd
import plotly.express as px
import re

app = Flask(__name__)

# Manually load and parse log data
def load_log_data():
    print("Started loading data...")

    log_entries = []
    # Open the log file and process each line manually
    with open('login_attempts.txt', 'r') as file:
        for line in file:
            # Extract the time using a regular expression
            time_match = re.search(r'Time: ([\d-]+\s[\d:]+)', line)
            ip_match = re.search(r'IP: ([\d.]+)', line)
            username_match = re.search(r'"username":"([^"]+)"', line)  # Extract username from POST Data

            # Append valid entries to the log list
            if time_match and ip_match:
                log_entries.append({
                    'Time': time_match.group(1),      # Extract time from log
                    'IP': ip_match.group(1),          # Extract IP from log
                    'Username': username_match.group(1) if username_match else None  # Extract username if available
                })

    # Convert to DataFrame
    logs = pd.DataFrame(log_entries)
    print("Data loaded successfully")
    print(logs.head())  # Debugging: show a few rows to verify data
    return logs

# Generate plot based on selected type
def generate_plot(plot_type):
    logs = load_log_data()

    if plot_type == "top_ips":
        top_ips = logs['IP'].value_counts().head(5)
        fig = px.bar(top_ips, x=top_ips.index, y=top_ips.values, labels={'x': 'IP Address', 'y': 'Number of Attempts'}, title="Top 5 Attacker IPs")
    
    elif plot_type == "usernames":
        top_usernames = logs['Username'].value_counts().head(5)
        fig = px.bar(top_usernames, x=top_usernames.index, y=top_usernames.values, labels={'x': 'Username', 'y': 'Attempts'}, title="Top 5 Usernames Tried")

    elif plot_type == "time_series":
        try:
            # Parse the 'Time' column into a datetime object
            logs['Time'] = pd.to_datetime(logs['Time'], errors='coerce')
            logs = logs.dropna(subset=['Time'])  # Drop rows where time parsing failed

            # Group by the second to show attacks per second
            logs.set_index('Time', inplace=True)
            time_series = logs.resample('S').size()  # Resample by second

            # Create a line plot for attacks per second
            fig = px.line(x=time_series.index, y=time_series.values, labels={'x': 'Time', 'y': 'Number of Attacks'}, title="Attack Attempts Per Second")
            fig.update_traces(line=dict(width=4))  # Make the line thicker

            # Customize the layout to resemble the image you provided
            fig.update_layout(
                plot_bgcolor='white',
                font=dict(family="Arial", size=18),
                xaxis_title=None,
                yaxis_title=None,
                xaxis=dict(showgrid=False, zeroline=False),
                yaxis=dict(showgrid=False, zeroline=False),
                margin=dict(l=40, r=40, t=40, b=40),
                title=dict(text='Attacks Per Second', x=0.5, y=0.95, xanchor='center', yanchor='top')
            )

        except Exception as e:
            print(f"Error parsing time data: {e}")
            return None

    else:
        fig = px.scatter()

    # Return HTML for the plot
    fig_html = fig.to_html(full_html=False)
    return fig_html


@app.route('/', methods=["GET", "POST"])
def dashboard():
    print("Dashboard route accessed")
    try:
        plot_type = request.form.get("plot_type", "top_ips")  # Default is top_ips
        plot_html = generate_plot(plot_type)
        print("Plot HTML generated")
        return render_template('dashboard.html', plot_html=plot_html, plot_type=plot_type)
    except Exception as e:
        print(f"Error in dashboard route: {e}")
        return "Error loading dashboard"

if __name__ == '__main__':
    app.run(debug=True)
