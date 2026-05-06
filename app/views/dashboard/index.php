<?php require_once __DIR__ . '/../../helpers/ViewHelper.php'; ?>

<div class="timetable-section">
    <div class="section-header">
        <h2>Weekly Schedule</h2>
        <button class="edit-timetable-btn" onclick="openAddClassModal()">+ Add Class</button>
    </div>
    <div id="timetable-grid-container" class="timetable-grid-container">
    </div>
</div>

<div class="two-columns">
    <div class="left-column">
        <div class="stats-card">
            <h3>Today's Progress</h3>
            <div class="stat">
                <span class="stat-label">Tasks Completed</span>
                <span class="stat-value"><?php echo $completedTasks; ?></span>
            </div>
            <div class="stat">
                <span class="stat-label">Focus Time</span>
                <span class="stat-value"><?php echo $focusTime; ?> min</span>
            </div>
            <div class="stat">
                <span class="stat-label">Pomodoros</span>
                <span class="stat-value"><?php echo $totalPomodoros; ?></span>
            </div>
        </div>
        
        <div class="free-time-card">
            <h3>Free Time Today</h3>
            <div id="free-time-list">
                <?php if (empty($freeSlots)): ?>
                    <p>No free time today!</p>
                <?php else: ?>
                    <?php foreach ($freeSlots as $slot): ?>
                    <div class="free-time-slot">
                        <?php echo formatTime($slot['start_time']); ?> - <?php echo formatTime($slot['end_time']); ?>
                        <br><small>Available for study</small>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="right-column">
        <div class="recommendations-section">
            <h2>What to Do Now</h2>
            <div id="recommendations-container">
                <?php if (empty($recommendations)): ?>
                    <div style="text-align: center; padding: 60px;">
                        <p>No pending tasks! Enjoy your free time!</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($recommendations as $rec): ?>
                    <div class="recommendation-card">
                        <div class="recommendation-header">
                            <h3><?php echo escape($rec['task_title']); ?></h3>
                            <span class="priority-<?php echo $rec['priority']; ?>">
                                <?php echo strtoupper($rec['priority']); ?>
                            </span>
                        </div>
                        <p><?php echo $rec['subject']; ?> • <?php echo $rec['duration']; ?> min • Due in <?php echo $rec['days_left']; ?> days</p>
                        <div class="recommendation-actions">
                            <button class="btn-pomodoro" onclick="openPomodoro(<?php echo $rec['task_id']; ?>, '<?php echo escape($rec['task_title']); ?>')">Start Pomodoro</button>
                            <button class="btn-schedule" onclick="scheduleTask(<?php echo $rec['task_id']; ?>)">Schedule</button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="tasks-section">
    <div class="tasks-header">
        <h2>My Tasks</h2>
        <button class="add-task-btn" onclick="showAddTaskModal()">+ Add New Task</button>
    </div>
    <div id="tasks-container">
        <?php if (empty($tasks)): ?>
            <p style="text-align: center; padding: 40px;">No tasks yet! Add your first task above.</p>
        <?php else: ?>
            <?php foreach ($tasks as $task): ?>
            <div class="task-card" data-task-id="<?php echo $task['id']; ?>">
                <div class="task-info">
                    <h4><?php echo escape($task['title']); ?></h4>
                    <div class="task-meta">
                        <span><?php echo $task['subject']; ?></span>
                        <span><?php echo $task['estimated_duration']; ?> min</span>
                        <span>Due: <?php echo formatDate($task['deadline']); ?></span>
                    </div>
                    <div class="progress-bar-container">
                        <div class="progress-fill" style="width: <?php echo $task['progress']; ?>%"></div>
                    </div>
                    <small><?php echo $task['progress']; ?>% complete • <?php echo $task['pomodoros_completed']; ?> pomodoros</small>
                </div>
                <div class="task-actions">
                    <button class="btn-edit-task" onclick="openEditTaskModal(<?php echo $task['id']; ?>)">Edit</button>
                    <button class="btn-delete-task" onclick="deleteTask(<?php echo $task['id']; ?>)">Delete</button>
                    <button class="btn-pomodoro" onclick="openPomodoro(<?php echo $task['id']; ?>, '<?php echo escape($task['title']); ?>')">Focus</button>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>