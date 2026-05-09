<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Takda - Smart Study Assistant</title>
    <link rel="stylesheet" href="/Takda/public/css/style.css">
</head>
<body>
    <div class="app-container">
        <header>
            <h1>Takda</h1>
            <p class="tagline">elite airball</p>
            <div class="user-info">
                <span>Hi, <?php echo $_SESSION['username']; ?></span>
                <a href="/Takda/logout" class="logout-btn">Logout</a>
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
    </div>
    <script src="/Takda/public/js/main.js"></script>
</body>
</html>