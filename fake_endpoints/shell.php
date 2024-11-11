<?php
session_start();
$session_id = $_SESSION['session_id'] ?? null; // Use the session ID initialized in fake_dashboard
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Interactive Shell</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        .prompt { color: green; }
        .output { color: #333; }
        .error { color: red; }
    </style>
</head>
<body>

<div class="container">
    <h2>Interactive Shell</h2>
    <div id="shell-output" class="output">
        <div>Last login: Fri Nov 10 10:12:53 on tty1</div>
        <div>Welcome to FakeShell OS 1.0</div>
        <div class="prompt">fake_user@fakeserver:~$</div>
    </div>
    <form id="shell-form" onsubmit="return false;">
        <input type="text" id="command" placeholder="Enter command" autofocus autocomplete="off">
    </form>
</div>

<script>
    let commandHistory = [];
    let currentDirectory = "~";
    let historyIndex = -1;

    // Define a fake file system
    const fileSystem = {
        "~": ["fake_file1.txt", "fake_file2.txt", "fake_directory"],
        "/fake_directory": ["subfile1.log", "subfile2.log", "subdir"],
        "/fake_directory/subdir": ["nestedfile1.txt", "nestedfile2.txt"]
    };

    const commands = {
        "ls": () => (fileSystem[currentDirectory] || []).join("  "),
        "pwd": () => `/home/fake_user${currentDirectory === "~" ? "" : currentDirectory}`,
        "whoami": "fake_user",
        "exit": "Session ended.",
        "cd": (args) => {
            const targetDir = args[0] === ".." ? currentDirectory.substring(0, currentDirectory.lastIndexOf("/")) || "~" 
                                                : (currentDirectory === "~" ? "" : currentDirectory) + `/${args[0]}`;
            if (fileSystem[targetDir]) {
                currentDirectory = targetDir;
                return "";
            } else {
                return `bash: cd: ${args[0]}: No such file or directory`;
            }
        },
        "cat": (args) => fileSystem[currentDirectory]?.includes(args[0]) 
                         ? `This is the content of ${args[0]}` 
                         : `cat: ${args[0]}: No such file or directory`,
        "echo": (args) => args.join(" "),
        "mkdir": (args) => args[0] ? `${args[0]}: Permission denied` : "mkdir: missing operand",
        "rm": (args) => args[0] ? `rm: cannot remove '${args[0]}': Permission denied` : "rm: missing operand",
        "default": (cmd) => `bash: ${cmd}: command not found`
    };

    const shellOutput = document.getElementById("shell-output");

    document.getElementById("command").addEventListener("keydown", (e) => {
        const input = document.getElementById("command");

        if (e.key === "ArrowUp") {
            historyIndex = Math.max(historyIndex - 1, 0);
            input.value = commandHistory[historyIndex] || "";
        } else if (e.key === "ArrowDown") {
            historyIndex = Math.min(historyIndex + 1, commandHistory.length - 1);
            input.value = commandHistory[historyIndex] || "";
        } else if (e.key === "Enter") {
            const commandInput = input.value.trim();
            executeCommand(commandInput);
            logCommand(commandInput);  // Log the command to the server
            input.value = "";
            historyIndex = commandHistory.length;
        }
    });

    function executeCommand(input) {
        const outputDiv = document.createElement("div");
        const prompt = document.createElement("span");
        prompt.classList.add("prompt");
        prompt.innerText = `fake_user@fakeserver:${currentDirectory}$ `;
        outputDiv.appendChild(prompt);

        const commandText = document.createTextNode(input);
        outputDiv.appendChild(commandText);
        shellOutput.appendChild(outputDiv);

        commandHistory.push(input);

        const [command, ...args] = input.split(" ");
        const responseDiv = document.createElement("div");

        setTimeout(() => {
            if (commands[command]) {
                const response = typeof commands[command] === "function" ? commands[command](args) : commands[command];
                responseDiv.innerText = response;
                if (command === "exit") {
                    responseDiv.classList.add("error");
                }
            } else {
                responseDiv.classList.add("error");
                responseDiv.innerText = commands.default(command);
            }

            shellOutput.appendChild(responseDiv);

            const newPrompt = document.createElement("div");
            newPrompt.classList.add("prompt");
            newPrompt.innerText = `fake_user@fakeserver:${currentDirectory}$ `;
            shellOutput.appendChild(newPrompt);

            shellOutput.scrollTop = shellOutput.scrollHeight;
        }, 1000);
    }

    // Function to log each command to the database
    function logCommand(command) {
    fetch('log_activity.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            endpoint: 'shell.php',
            action_type: 'command',
            details: command
        })
    })
    .catch(error => console.error('Error logging command:', error));
   }   
	

</script>

</body>
</html>
