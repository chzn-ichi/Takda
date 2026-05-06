<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Takda - Smart Study Assistant</title>
    <link rel="stylesheet" href="/Kairo/public/css/style.css">
</head>
<body>
    <div class="app-container">
        <header>
            <h1>Takda</h1>
            <p class="tagline">elite airball</p>
            <div class="user-info">
                <span>Hi, <?php echo $_SESSION['username']; ?></span>
                <a href="/Kairo/logout" class="logout-btn">Logout</a>
            </div>
        </header>
        
        <?php echo $content; ?>
        
        <!-- Add Task Modal -->
        <div id="task-modal" class="modal">
            <div class="modal-content">
                <span class="close" onclick="closeTaskModal()">&times;</span>
                <h2>Add New Task</h2>
                <form id="task-form">
                    <input type="text" id="task-title" placeholder="Task title" required>
                    <select id="task-subject">
                        <option value="">Select Subject</option>
                    </select>
                    <input type="date" id="task-deadline" required>
                    <input type="number" id="task-duration" placeholder="Duration (minutes)" required>
                    <button type="submit">Save Task</button>
                </form>
            </div>
        </div>
        
        <div id="pomodoro-modal" class="modal">
            <div class="modal-content modal-pomodoro">
                <span class="close" onclick="closePomodoroModal()">&times;</span>
                <h3 id="pomodoro-title">Focus Session</h3>
                <div class="timer-display" id="timer-display">25:00</div>
                <div class="timer-controls">
                    <button onclick="startTimer()" class="btn-start">Start</button>
                    <button onclick="pauseTimer()" class="btn-pause">Pause</button>
                    <button onclick="resetTimer()" class="btn-reset">Reset</button>
                </div>
                <div class="timer-presets">
                    <button onclick="setPreset(25,5)">Classic (25/5)</button>
                    <button onclick="setPreset(40,10)">Deep (40/10)</button>
                    <button onclick="setPreset(15,5)">Light (15/5)</button>
                </div>
                <div class="custom-preset">
                    <input type="number" id="custom-focus" placeholder="Focus (min)" value="25">
                    <input type="number" id="custom-break" placeholder="Break (min)" value="5">
                    <button onclick="setCustomPreset()">Apply Custom</button>
                </div>
            </div>
        </div>
    </div>
    
    <script src="/Kairo/public/js/main.js"></script>
    <script src="/Kairo/public/js/timer.js"></script>
</body>
</html>