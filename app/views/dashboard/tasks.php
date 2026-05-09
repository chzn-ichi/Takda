<div class="page-header">
    <a href="/Takda/timetable" class="nav-btn">← Weekly Schedule</a>
</div>

<div class="tasks-section">
    <div class="tasks-header">
        <h2>My Tasks</h2>
        <button class="add-task-btn" onclick="showAddTaskModal()">+ Add New Task</button>
    </div>
    <div id="tasks-container">
        <?php if (empty($tasks)): ?>
            <p class="empty-state">No tasks yet. Add your first task above.</p>
        <?php else: ?>
            <?php foreach ($tasks as $task): ?>
            <div class="task-card" data-task-id="<?php echo $task['id']; ?>">
                <div class="task-info">
                    <h4><?php echo escape($task['title']); ?></h4>
                    <div class="task-meta">
                        <span><?php echo $task['subject']; ?></span>
                        <span>Needed: <?php echo $task['estimated_duration']; ?> min</span>
                        <span>Due: <?php echo formatDate($task['deadline']); ?></span>
                    </div>
                    
                    
                    <!-- Progress Slider -->
                    <div class="progress-slider-container">
                        <div class="progress-labels">
                            <span>Progress:</span>
                            <span class="progress-value" id="progress-<?php echo $task['id']; ?>">
                                <?php echo $task['progress']; ?>%
                            </span>
                        </div>
                        <input type="range" 
                            id="slider-<?php echo $task['id']; ?>" 
                            class="progress-slider" 
                            min="0" 
                            max="100" 
                            step="5" 
                            value="<?php echo $task['progress']; ?>"
                            oninput="previewProgress(<?php echo $task['id']; ?>, this.value)">


                        <div class="progress-buttons">
                            <button onclick="addProgress(<?php echo $task['id']; ?>, 25)">+25 min</button>
                            <button onclick="addProgress(<?php echo $task['id']; ?>, 50)">+50 min</button>
                            <button onclick="addProgress(<?php echo $task['id']; ?>, 100)">+100 min</button>
                            <button onclick="markComplete(<?php echo $task['id']; ?>)" class="btn-complete">Complete</button>
                        </div>
                    </div>
                    
                    <div class="progress-bar-container">
                        <div class="progress-fill" style="width: <?php echo $task['progress']; ?>%"></div>
                    </div>
                    <small><?php echo $task['progress']; ?>% complete</small>
                </div>
                <div class="task-actions">
                    <button class="btn-edit-task" onclick="openEditTaskModal(<?php echo $task['id']; ?>)">Edit</button>
                    <button class="btn-delete-task" onclick="deleteTask(<?php echo $task['id']; ?>)">Delete</button>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<div class="recommendations-section">
    <h2>What to Do Now</h2>
    <div id="recommendations-container">
        <?php if (empty($recommendations)): ?>
            <p>No pending tasks. Enjoy your free time!</p>
        <?php else: ?>
            <?php foreach ($recommendations as $rec): ?>
            <div class="recommendation-card">
                <div class="recommendation-header">
                    <h3><?php echo escape($rec['task_title']); ?></h3>
                    <span class="priority-<?php echo $rec['priority']; ?>"><?php echo strtoupper($rec['priority']); ?></span>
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

<div class="stats-card">
    <h3>Today's Progress</h3>
    <div class="stat">
        <span class="stat-label">Tasks Completed</span>
<?php echo isset($completedTasks) ? $completedTasks : 0; ?>
    </div>
</div>