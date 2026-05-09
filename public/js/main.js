// js/main.js - Takda Study Assistant

// ========== GLOBAL VARIABLES ==========
let currentTaskId = null;
let currentTimetableData = {};
let lastScheduleData = null;
let lastScheduleTaskId = null;

// ========== TIMETABLE CONFIGURATION ==========
const DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
const TIME_SLOTS = [];
for (let hour = 0; hour < 24; hour++) {
    TIME_SLOTS.push(`${hour.toString().padStart(2, '0')}:00`);
}

// ========== HELPER FUNCTIONS ==========
function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function formatTime(timeStr) {
    if (!timeStr) return '';
    const [hour, minute] = timeStr.split(':');
    const hourNum = parseInt(hour);
    const ampm = hourNum >= 12 ? 'PM' : 'AM';
    const displayHour = hourNum === 0 ? 12 : hourNum > 12 ? hourNum - 12 : hourNum;
    return `${displayHour}:${minute} ${ampm}`;
}

function formatDate(dateStr) {
    if (!dateStr) return '';
    const date = new Date(dateStr);
    return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
}

function darkenColor(hex) {
    hex = hex.replace('#', '');
    let r = parseInt(hex.substring(0, 2), 16);
    let g = parseInt(hex.substring(2, 4), 16);
    let b = parseInt(hex.substring(4, 6), 16);
    r = Math.floor(r * 0.8);
    g = Math.floor(g * 0.8);
    b = Math.floor(b * 0.8);
    return `#${r.toString(16).padStart(2, '0')}${g.toString(16).padStart(2, '0')}${b.toString(16).padStart(2, '0')}`;
}

function showNotification(message) {
    const existing = document.querySelector('.notification');
    if (existing) existing.remove();
    
    const notification = document.createElement('div');
    notification.className = 'notification';
    notification.textContent = message;
    notification.style.cssText = `
        position: fixed;
        bottom: 20px;
        right: 20px;
        background: #22c55e;
        color: white;
        padding: 12px 24px;
        border-radius: 10px;
        z-index: 10000;
        animation: slideIn 0.3s ease;
    `;
    document.body.appendChild(notification);
    setTimeout(() => notification.remove(), 3000);
}

function updateStats(tasks) {
    const completed = tasks.filter(t => t.progress >= 100).length;
    
    const completedEl = document.getElementById('tasks-completed');
    
    if (completedEl) completedEl.textContent = completed;
}


// Add progress in minutes (converts to percentage)
function addProgress(taskId, minutes) {
    // Get task duration first
    fetch('/Takda/public/index.php?url=api/task/get&id=' + taskId)
        .then(r => r.json())
        .then(task => {
            const duration = task.estimated_duration;
            const currentProgress = task.progress;
            const currentMinutes = (currentProgress / 100) * duration;
            const newMinutes = currentMinutes + minutes;
            const newPercentage = Math.min(100, Math.round((newMinutes / duration) * 100));
            
            updateProgress(taskId, newPercentage);
        });
}

// Preview progress via slider (UI only - does NOT save to DB)
// Preview progress via slider (UI only - does NOT save to DB)
function previewProgress(taskId, percentage) {
    const pct = Math.max(0, Math.min(100, parseInt(percentage)) || 0);

    // Update the slider-area percentage display (live preview)
    const progressSpan = document.getElementById(`progress-${taskId}`);
    if (progressSpan) progressSpan.textContent = pct + '%';

    // Update the visual progress bar fill (live preview)
    const progressFill = document.querySelector(`.task-card[data-task-id="${taskId}"] .progress-fill`);
    if (progressFill) progressFill.style.width = pct + '%';

    // DO NOT update the <small> element here - that only updates on save
}

// Mark task as complete (100%)
function markComplete(taskId) {
    updateProgress(taskId, 100);
}



// ========== DISPLAY FUNCTIONS ==========
function displayFreeTime(slots) {
    const container = document.getElementById('free-time-list');
    if (!container) return;
    
    if (!slots || slots.length === 0) {
        container.innerHTML = '<p>No free time today</p>';
        return;
    }
    
    container.innerHTML = slots.map(slot => `
        <div class="free-time-slot">
            ${formatTime(slot.start_time)} - ${formatTime(slot.end_time)}
            <br>
            <small>Available for study</small>
        </div>
    `).join('');
    
    window.currentFreeSlots = slots;
}

function displayTasks(tasks) {
    const container = document.getElementById('tasks-container');
    if (!container) return;
    
    if (!tasks || tasks.length === 0) {
        container.innerHTML = '<p style="text-align: center; padding: 40px;">No tasks yet. Add your first task above.</p>';
        return;
    }
    
    container.innerHTML = tasks.map(task => `
        <div class="task-card" data-task-id="${task.id}">
            <div class="task-info">
                <h4>${escapeHtml(task.title)}</h4>
                <div class="task-meta">
                    <span>${task.subject}</span>
                    <span>Needed: ${task.estimated_duration} min</span>
                    <span>Due: ${formatDate(task.deadline)}</span>
                </div>
                
                <!-- Progress Slider -->
                <div class="progress-slider-container">
                    <div class="progress-labels">
                        <span>Progress:</span>
                        <span class="progress-value" id="progress-${task.id}">
                            ${Math.round(task.progress)}%
                        </span>
                    </div>
                    <input type="range" 
                           id="slider-${task.id}" 
                           class="progress-slider" 
                           min="0" 
                           max="100" 
                           step="5" 
                           value="${task.progress}">
                    <div class="progress-buttons">
                        <button onclick="saveProgress(${task.id})" class="btn-save-progress">Save Progress</button>
                        <button onclick="markComplete(${task.id})" class="btn-complete">Complete</button>
                    </div>
                </div>
                
                <div class="progress-bar-container">
                    <div class="progress-fill" style="width: ${task.progress}%"></div>
                </div>
                <small>${Math.round(task.progress)}% complete</small>
            </div>
            <div class="task-actions">
                <button class="btn-edit-task" onclick="openEditTaskModal(${task.id})">Edit</button>
                <button class="btn-delete-task" onclick="deleteTask(${task.id})">Delete</button>
            </div>
        </div>
    `).join('');
    
    updateStats(tasks);
}

// Save the progress when user clicks Save
function saveProgress(taskId) {
    const slider = document.getElementById(`slider-${taskId}`);
    if (!slider) {
        console.error('Slider not found for task:', taskId);
        return;
    }
    
    const percentage = parseInt(slider.value);
    
    fetch('/Takda/public/index.php?url=api/task/update-progress', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ 
            id: taskId, 
            progress: percentage 
        })
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            showNotification(`Progress updated to ${percentage}%`);
            
            // Update ALL progress indicators
            const taskCard = document.querySelector(`.task-card[data-task-id="${taskId}"]`);
            if (taskCard) {
                // Update the percentage text next to the slider
                const progressSpan = document.getElementById(`progress-${taskId}`);
                if (progressSpan) progressSpan.textContent = percentage + '%';
                
                // Update the progress bar fill
                const progressFill = taskCard.querySelector('.progress-fill');
                if (progressFill) progressFill.style.width = percentage + '%';
                
                // Update the small text at the bottom
                const smallElement = taskCard.querySelector('.task-info > small');
                if (smallElement) smallElement.textContent = percentage + '% complete';
            }
            
            if (percentage >= 100) {
                showNotification('Task completed! 🎉');
                setTimeout(() => location.reload(), 1500);
            }
        } else {
            showNotification('Error saving progress');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Network error');
    });
}

// Mark task as complete
function markComplete(taskId) {
    // Set slider to 100 first
    const slider = document.getElementById(`slider-${taskId}`);
    if (slider) {
        slider.value = 100;
        // Update the display immediately
        const progressSpan = document.getElementById(`progress-${taskId}`);
        if (progressSpan) progressSpan.textContent = '100%';
    }
    // Then save
    saveProgress(taskId);
}

function displayRecommendations(recommendations) {
    const container = document.getElementById('recommendations-container');
    if (!container) return;
    
    if (!recommendations || recommendations.length === 0) {
        container.innerHTML = `<div style="text-align: center; padding: 60px;"><p>No pending tasks. Enjoy your free time!</p></div>`;
        return;
    }
    
    container.innerHTML = recommendations.map(rec => `
        <div class="recommendation-card">
            <div class="recommendation-header">
                <h3>${escapeHtml(rec.task_title)}</h3>
                <span class="priority-${rec.priority}">${rec.priority.toUpperCase()}</span>
            </div>
            <p>${rec.subject} • ${rec.duration} min • Due in ${rec.days_left} days</p>
            <div class="recommendation-actions">
                <button class="btn-schedule" onclick="scheduleTask(${rec.task_id})">Schedule</button>
            </div>
        </div>
    `).join('');
}

// ========== TIMETABLE RENDERING ==========
function renderTimetableGrid(timetableData) {
    const container = document.getElementById('timetable-grid-container');
    if (!container) return;
    
    container.innerHTML = '';
    
    // DAY HEADER ROW
    const headerRow = document.createElement('div');
    headerRow.style.display = 'grid';
    headerRow.style.gridTemplateColumns = '80px repeat(7, 1fr)';
    headerRow.style.position = 'sticky';
    headerRow.style.top = '0';
    headerRow.style.zIndex = '20';
    headerRow.style.backgroundColor = '#202f66';
    
    // Empty corner
    const cornerCell = document.createElement('div');
    cornerCell.style.backgroundColor = '#202f66';
    cornerCell.style.borderBottom = '1px solid rgba(255,255,255,0.1)';
    headerRow.appendChild(cornerCell);
    
    // Day headers
    DAYS.forEach(day => {
        const header = document.createElement('div');
        header.textContent = day;
        header.style.textAlign = 'center';
        header.style.padding = '12px';
        header.style.backgroundColor = '#202f66';
        header.style.color = '#ffc342';
        header.style.fontWeight = 'bold';
        header.style.position = 'sticky';
        header.style.top = '0';
        header.style.borderBottom = '1px solid rgba(255,255,255,0.1)';
        headerRow.appendChild(header);
    });
    container.appendChild(headerRow);
    
    // MAIN GRID
    const mainGrid = document.createElement('div');
    mainGrid.style.display = 'grid';
    mainGrid.style.gridTemplateColumns = '80px repeat(7, 1fr)';
    mainGrid.style.position = 'relative';
    mainGrid.style.backgroundColor = 'rgba(0,0,0,0.2)';
    
    // Get reference to cells for positioning blocks
    const cells = [];
    
    // Add time labels and cells
    for (let hour = 0; hour < 24; hour++) {
        // Time label
        const timeLabel = document.createElement('div');
        timeLabel.textContent = formatTime(`${hour.toString().padStart(2, '0')}:00`);
        timeLabel.style.padding = '20px 8px';
        timeLabel.style.borderBottom = '1px solid rgba(255,255,255,0.1)';
        timeLabel.style.backgroundColor = 'rgba(0,0,0,0.3)';
        timeLabel.style.position = 'sticky';
        timeLabel.style.left = '0';
        mainGrid.appendChild(timeLabel);
        
        // Cells for each day
        for (let dayIndex = 0; dayIndex < 7; dayIndex++) {
            const cell = document.createElement('div');
            cell.style.position = 'relative';
            cell.style.height = '60px';
            cell.style.borderBottom = '1px solid rgba(255,255,255,0.1)';
            cell.style.borderRight = '1px solid rgba(255,255,255,0.05)';
            cell.setAttribute('data-hour', hour);
            cell.setAttribute('data-day', dayIndex);
            mainGrid.appendChild(cell);
            cells.push(cell);
        }
    }
    container.appendChild(mainGrid);
    
    // Add subject blocks
    DAYS.forEach((day, dayIndex) => {
        const classes = timetableData[day] || [];
        
        classes.forEach(classItem => {
            const { subject, start_time, end_time, color, type } = classItem;
            
            const [startHour, startMinute] = start_time.split(':').map(Number);
            const [endHour, endMinute] = end_time.split(':').map(Number);
            
            const startMinutes = startHour * 60 + startMinute;
            const endMinutes = endHour * 60 + endMinute;
            const durationMinutes = endMinutes - startMinutes;
            
            // Find the starting cell index
            const startRow = startHour;
            const cellIndex = (startRow * 7) + dayIndex;
            
            if (cellIndex >= 0 && cellIndex < cells.length) {
                const startCell = cells[cellIndex];
                
                const block = document.createElement('div');
                block.className = 'subject-block';
                if (type === 'task') {
                    block.setAttribute('data-type', 'task');
                }
                
                const subjectColor = color || '#667eea';
                block.style.background = `linear-gradient(135deg, ${subjectColor}, ${darkenColor(subjectColor)})`;
                block.style.position = 'absolute';
                block.style.top = '0';
                block.style.left = '2px';
                block.style.right = '2px';
                block.style.height = `${durationMinutes}px`;
                block.style.borderRadius = '8px';
                block.style.padding = '8px';
                block.style.cursor = 'pointer';
                block.style.overflow = 'hidden';
                block.style.zIndex = '10';
                
                block.onclick = () => {
                    openClassModal(day, subject, start_time, end_time, subjectColor, classItem.type || 'class');
                };
                
                block.innerHTML = `
                    <div style="font-weight: bold; font-size: 0.8rem;">${escapeHtml(subject)}</div>
                    <div style="font-size: 0.65rem; opacity: 0.8;">${formatTime(start_time)}-${formatTime(end_time)}</div>
                `;
                
                startCell.appendChild(block);
            }
        });
    });
}

function loadTimetable() {
    fetch('/Takda/public/index.php?url=api/timetable/get')
        .then(response => response.json())
        .then(data => renderTimetableGrid(data))
        .catch(error => console.error('Error loading timetable:', error));
}

function loadDashboard() {
    fetch('/Takda/public/index.php?url=api/dashboard/data')
        .then(response => response.json())
        .then(data => {
            displayFreeTime(data.free_slots);
            displayTasks(data.tasks);
            displayRecommendations(data.recommendations);
            updateStats(data.tasks);
        })
        .catch(error => console.error('Error loading dashboard:', error));
}

// ========== TASK MODALS ==========
function showAddTaskModal() {
    fetch('/Takda/public/index.php?url=api/subjects/list')
        .then(response => response.json())
        .then(subjects => {
            const select = document.getElementById('task-subject');
            if (select) {
                select.innerHTML = '<option value="">Select Subject</option>';
                subjects.forEach(s => {
                    select.innerHTML += `<option value="${escapeHtml(s.subject)}">${escapeHtml(s.subject)}</option>`;
                });
            }
            document.getElementById('task-modal').style.display = 'block';
        });
}

function closeTaskModal() {
    document.getElementById('task-modal').style.display = 'none';
    document.getElementById('task-form')?.reset();
}

function saveTask() {
    const title = document.getElementById('task-title')?.value;
    const subject = document.getElementById('task-subject')?.value;
    const deadline = document.getElementById('task-deadline')?.value;
    const duration = document.getElementById('task-duration')?.value;
    
    if (!title || !subject || !deadline || !duration) {
        showNotification('Please fill all fields');
        return;
    }
    
    fetch('/Takda/public/index.php?url=api/task/save', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ title, subject, deadline, duration: parseInt(duration) })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            closeTaskModal();
            location.reload();
        } else {
            showNotification('Error saving task');
        }
    })
    .catch(error => console.error('Error:', error));
}

function deleteTask(taskId) {
    if (!confirm('Are you sure you want to delete this task?')) return;
    
    fetch('/Takda/public/index.php?url=api/task/delete', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: taskId })
    })
    .then(() => location.reload())
    .catch(error => console.error('Error:', error));
}

function openEditTaskModal(taskId) {
    fetch('/Takda/public/index.php?url=api/task/get&id=' + taskId)
        .then(response => response.json())
        .then(task => {
            if (!task) {
                showNotification('Task not found');
                return;
            }
            
            fetch('/Takda/public/index.php?url=api/subjects/list')
                .then(response => response.json())
                .then(subjects => {
                    const modal = document.createElement('div');
                    modal.className = 'modal';
                    modal.style.display = 'block';
                    modal.innerHTML = `
                        <div class="modal-content">
                            <span class="close" onclick="this.closest('.modal').remove()">&times;</span>
                            <h2>Edit Task</h2>
                            <form id="edit-task-form">
                                <input type="text" id="edit-task-title" value="${escapeHtml(task.title)}" placeholder="Task title" required>
                                <select id="edit-task-subject" required>
                                    <option value="">Select Subject</option>
                                    ${subjects.map(s => `<option value="${escapeHtml(s.subject)}" ${task.subject === s.subject ? 'selected' : ''}>${escapeHtml(s.subject)}</option>`).join('')}
                                </select>
                                <input type="date" id="edit-task-deadline" value="${task.deadline}" required>
                                <input type="number" id="edit-task-duration" value="${task.estimated_duration}" placeholder="Duration (minutes)" required>
                                <div class="modal-buttons">
                                    <button type="submit" class="btn-save">Save Changes</button>
                                    <button type="button" class="btn-cancel" onclick="this.closest('.modal').remove()">Cancel</button>
                                </div>
                            </form>
                        </div>
                    `;
                    document.body.appendChild(modal);
                    
                    const form = modal.querySelector('#edit-task-form');
                    form.addEventListener('submit', function(e) {
                        e.preventDefault();
                        updateExistingTask(task.id, modal);
                    });
                });
        });
}

function updateExistingTask(taskId, modal) {
    const title = document.getElementById('edit-task-title').value;
    const subject = document.getElementById('edit-task-subject').value;
    const deadline = document.getElementById('edit-task-deadline').value;
    const duration = document.getElementById('edit-task-duration').value;
    
    if (!title || !subject || !deadline || !duration) {
        showNotification('Please fill all fields');
        return;
    }
    
    fetch('/Takda/public/index.php?url=api/task/update', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            id: taskId,
            title: title,
            subject: subject,
            deadline: deadline,
            estimated_duration: parseInt(duration)
        })
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            modal.remove();
            location.reload();
        } else {
            showNotification('Error updating task');
        }
    });
}

// ========== CLASS MODALS ==========
function openAddClassModal() {
    const modal = document.createElement('div');
    modal.className = 'modal';
    modal.style.display = 'block';
    modal.innerHTML = `
        <div class="modal-content">
            <span class="close" onclick="this.closest('.modal').remove()">&times;</span>
            <h2>Add a Class</h2>
            <form id="add-class-form">
                <select id="class-day" required>
                    <option value="">Select Day</option>
                    <option value="Monday">Monday</option>
                    <option value="Tuesday">Tuesday</option>
                    <option value="Wednesday">Wednesday</option>
                    <option value="Thursday">Thursday</option>
                    <option value="Friday">Friday</option>
                    <option value="Saturday">Saturday</option>
                    <option value="Sunday">Sunday</option>
                </select>
                <input type="text" id="class-subject" placeholder="Subject Name" required>
                <label>Choose Color:</label>
                <div class="color-options">
                    <div class="color-opt" data-color="#d85845" style="background: #d85845;"></div>
                    <div class="color-opt" data-color="#e9a733" style="background: #e9a733;"></div>
                    <div class="color-opt" data-color="#45a17c" style="background: #45a17c;"></div>
                    <div class="color-opt" data-color="#4b8ae8" style="background: #4b8ae8;"></div>
                    <div class="color-opt" data-color="#7f61c7" style="background: #7f61c7;"></div>
                    <div class="color-opt" data-color="#c26192" style="background: #c26192;"></div>
                    <div class="color-opt" data-color="#52b0b2" style="background: #52b0b2;"></div>
                    <div class="color-opt" data-color="#90d063" style="background: #90d063;"></div>
                    <div class="color-opt" data-color="#dc9d56" style="background: #dc9d56;"></div>
                    <div class="color-opt" data-color="#b380e6" style="background: #b380e6;"></div>
                </div>
                <input type="hidden" id="selected-color" value="#ef4444">
                <input type="time" id="class-start" value="09:00" required>
                <input type="time" id="class-end" value="10:00" required>
                <button type="submit">Add Class</button>
            </form>
        </div>
    `;
    document.body.appendChild(modal);
    
    let selectedColor = '#ef4444';
    const colorOptions = modal.querySelectorAll('.color-opt');
    colorOptions.forEach(opt => {
        opt.addEventListener('click', function() {
            colorOptions.forEach(o => o.classList.remove('selected'));
            this.classList.add('selected');
            selectedColor = this.getAttribute('data-color');
            modal.querySelector('#selected-color').value = selectedColor;
        });
    });
    colorOptions[0].classList.add('selected');
    
    modal.querySelector('form').addEventListener('submit', function(e) {
        e.preventDefault();
        const day = modal.querySelector('#class-day').value;
        const subject = modal.querySelector('#class-subject').value;
        const start_time = modal.querySelector('#class-start').value;
        const end_time = modal.querySelector('#class-end').value;
        const color = modal.querySelector('#selected-color').value;
        
        fetch('/Takda/public/index.php?url=api/timetable/save', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ day, subject, start_time, end_time, color })
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                modal.remove();
                location.reload();
            } else if (result.error === 'overlap') {
                showOverlapError(result.message, modal);
            } else {
                showNotification('Error adding class');
            }
        });
    });
}

function showOverlapError(message, currentModal) {
    currentModal.remove();
    
    const errorModal = document.createElement('div');
    errorModal.className = 'modal';
    errorModal.style.display = 'block';
    errorModal.innerHTML = `
        <div class="modal-content error-modal">
            <span class="close" onclick="this.closest('.modal').remove()">&times;</span>
            <div class="error-icon">!</div>
            <h2 style="color: #ef4444;">Cannot Add Class</h2>
            <p>${escapeHtml(message)}</p>
            <div class="error-buttons">
                <button onclick="this.closest('.modal').remove(); openAddClassModal();">Try Again</button>
                <button onclick="this.closest('.modal').remove()">Cancel</button>
            </div>
        </div>
    `;
    document.body.appendChild(errorModal);
}

function openClassModal(day, subject, start_time, end_time, color, type = 'class') {
    const modal = document.createElement('div');
    modal.className = 'modal';
    modal.style.display = 'block';
    modal.innerHTML = `
        <div class="modal-content">
            <span class="close" onclick="this.closest('.modal').remove()">&times;</span>
            <h2>Edit Class</h2>
            <form id="edit-class-form">
                <select id="edit-class-day" required>
                    <option value="Monday" ${day === 'Monday' ? 'selected' : ''}>Monday</option>
                    <option value="Tuesday" ${day === 'Tuesday' ? 'selected' : ''}>Tuesday</option>
                    <option value="Wednesday" ${day === 'Wednesday' ? 'selected' : ''}>Wednesday</option>
                    <option value="Thursday" ${day === 'Thursday' ? 'selected' : ''}>Thursday</option>
                    <option value="Friday" ${day === 'Friday' ? 'selected' : ''}>Friday</option>
                    <option value="Saturday" ${day === 'Saturday' ? 'selected' : ''}>Saturday</option>
                    <option value="Sunday" ${day === 'Sunday' ? 'selected' : ''}>Sunday</option>
                </select>
                <input type="text" id="edit-class-subject" value="${escapeHtml(subject)}" placeholder="Subject Name" required>
                <label>Choose Color:</label>
                <div class="color-options">
                    <div class="color-opt" data-color="#ef4444" style="background: #ef4444; ${color === '#ef4444' ? 'border: 2px solid white;' : ''}"></div>
                    <div class="color-opt" data-color="#f59e0b" style="background: #f59e0b; ${color === '#f59e0b' ? 'border: 2px solid white;' : ''}"></div>
                    <div class="color-opt" data-color="#10b981" style="background: #10b981; ${color === '#10b981' ? 'border: 2px solid white;' : ''}"></div>
                    <div class="color-opt" data-color="#3b82f6" style="background: #3b82f6; ${color === '#3b82f6' ? 'border: 2px solid white;' : ''}"></div>
                    <div class="color-opt" data-color="#8b5cf6" style="background: #8b5cf6; ${color === '#8b5cf6' ? 'border: 2px solid white;' : ''}"></div>
                    <div class="color-opt" data-color="#ec4899" style="background: #ec4899; ${color === '#ec4899' ? 'border: 2px solid white;' : ''}"></div>
                    <div class="color-opt" data-color="#06b6d4" style="background: #06b6d4; ${color === '#06b6d4' ? 'border: 2px solid white;' : ''}"></div>
                    <div class="color-opt" data-color="#84cc16" style="background: #84cc16; ${color === '#84cc16' ? 'border: 2px solid white;' : ''}"></div>
                    <div class="color-opt" data-color="#f97316" style="background: #f97316; ${color === '#f97316' ? 'border: 2px solid white;' : ''}"></div>
                    <div class="color-opt" data-color="#a855f7" style="background: #a855f7; ${color === '#a855f7' ? 'border: 2px solid white;' : ''}"></div>
                </div>
                <input type="hidden" id="edit-selected-color" value="${color || '#667eea'}">
                <input type="time" id="edit-class-start" value="${start_time}" required>
                <input type="time" id="edit-class-end" value="${end_time}" required>
                <div class="modal-buttons">
                    <button type="submit" class="btn-save">Save Changes</button>
                    <button type="button" class="btn-delete" onclick="deleteClassFromModal('${day}', '${subject}', '${start_time}', '${type}')">Delete</button>
                    <button type="button" class="btn-cancel" onclick="this.closest('.modal').remove()">Cancel</button>
                </div>
            </form>
        </div>
    `;
    document.body.appendChild(modal);
    
    let selectedColor = modal.querySelector('#edit-selected-color').value;
    const colorOptions = modal.querySelectorAll('.color-opt');
    colorOptions.forEach(opt => {
        if (opt.getAttribute('data-color') === selectedColor) {
            opt.classList.add('selected');
        }
        opt.addEventListener('click', function() {
            colorOptions.forEach(o => o.classList.remove('selected'));
            this.classList.add('selected');
            selectedColor = this.getAttribute('data-color');
            modal.querySelector('#edit-selected-color').value = selectedColor;
        });
    });
    
    const form = modal.querySelector('#edit-class-form');
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        updateClassFromModal(modal, day, subject, start_time);
    });
}

function updateClassFromModal(modal, oldDay, oldSubject, oldStartTime) {
    const newDay = modal.querySelector('#edit-class-day').value;
    const newSubject = modal.querySelector('#edit-class-subject').value;
    const newStartTime = modal.querySelector('#edit-class-start').value;
    const newEndTime = modal.querySelector('#edit-class-end').value;
    const newColor = modal.querySelector('#edit-selected-color').value;
    
    if (!newSubject || !newStartTime || !newEndTime) {
        showNotification('Please fill all fields');
        return;
    }
    
    fetch('/Takda/public/index.php?url=api/timetable/get')
        .then(response => response.json())
        .then(data => {
            if (data[oldDay]) {
                data[oldDay] = data[oldDay].filter(cls => 
                    !(cls.subject === oldSubject && cls.start_time === oldStartTime)
                );
                if (data[oldDay].length === 0) delete data[oldDay];
            }
            
            if (!data[newDay]) data[newDay] = [];
            data[newDay].push({
                subject: newSubject,
                start_time: newStartTime,
                end_time: newEndTime,
                color: newColor
            });
            
            return fetch('/Takda/public/index.php?url=api/timetable/save', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            });
        })
        .then(() => {
            modal.remove();
            location.reload();
        })
        .catch(error => console.error('Error:', error));
}

function deleteClassFromModal(day, subject, start_time, type = 'class') {
    if (!confirm(`Delete "${subject}" on ${day}?`)) return;
    
    const isScheduledTask = subject.startsWith('Book ') || type === 'task';
    
    if (isScheduledTask) {
        const taskName = subject.replace('Book ', '').trim();
        
        fetch('/Takda/public/index.php?url=api/schedule/delete', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ 
                day: day, 
                task_name: taskName, 
                start_time: start_time 
            })
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                showNotification('Scheduled task deleted');
                const modal = document.getElementById('edit-class-modal');
                if (modal) modal.remove();
                setTimeout(() => window.location.reload(), 300);
            } else {
                showNotification('Error deleting scheduled task');
            }
        })
        .catch(error => {
            console.error('Fetch error:', error);
            showNotification('Network error');
        });
    } else {
        fetch('/Takda/public/index.php?url=api/timetable/delete', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ 
                day: day, 
                subject: subject, 
                start_time: start_time 
            })
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                showNotification(`${subject} deleted`);
                const modal = document.getElementById('edit-class-modal');
                if (modal) modal.remove();
                setTimeout(() => window.location.reload(), 300);
            } else {
                showNotification('Delete failed');
            }
        })
        .catch(error => {
            console.error('Fetch error:', error);
            showNotification('Network error');
        });
    }
}

// ========== SCHEDULE FUNCTIONS ==========
function scheduleTask(taskId) {
    fetch('/Takda/public/index.php?url=api/schedule/slots', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ task_id: taskId })
    })
    .then(response => response.json())
    .then(data => {
        if (!data.slots || data.slots.length === 0) {
            showNotification('No available slots in the next 7 days');
            return;
        }
        
        lastScheduleData = data;
        lastScheduleTaskId = taskId;
        showScheduleModal(data, taskId);
    })
    .catch(error => console.error('Error:', error));
}

function showScheduleModal(data, taskId) {
    const existingModal = document.getElementById('schedule-modal');
    if (existingModal) existingModal.remove();
    
    const task = data.task;
    const slots = data.slots;
    
    const modal = document.createElement('div');
    modal.id = 'schedule-modal';
    modal.className = 'modal';
    modal.style.display = 'block';
    modal.innerHTML = `
        <div class="modal-content">
            <span class="close" onclick="closeScheduleModal()">&times;</span>
            <h2>Schedule: ${escapeHtml(task.title)}</h2>
            <p>Task Duration: ${task.duration} minutes</p>
            <div class="slots-list">
                ${slots.map((slot, index) => `
                    <div class="schedule-slot" onclick="openScheduleDurationModal(${taskId}, '${slot.date}', '${slot.start_time}', '${slot.end_time}', ${slot.duration_minutes}, ${task.duration})">
                        <strong>${slot.day}, ${formatDateShort(slot.date)}</strong>
                        <span>${formatTime(slot.start_time)} - ${formatTime(slot.end_time)}</span>
                        <small>${slot.duration_minutes} minutes available</small>
                    </div>
                `).join('')}
            </div>
            <button onclick="closeScheduleModal()" class="btn-cancel">Cancel</button>
        </div>
    `;
    document.body.appendChild(modal);
}

function openScheduleDurationModal(taskId, date, startTime, endTime, availableMinutes, taskDuration) {
    const slotStartHour = parseInt(startTime.split(':')[0]);
    const slotEndHour = parseInt(endTime.split(':')[0]);
    
    const suggestions = [];
    const suggestedHours = [8, 10, 13, 15, 17];
    
    for (let hour of suggestedHours) {
        if (hour >= slotStartHour && hour + Math.ceil(taskDuration / 60) <= slotEndHour) {
            const startTimeStr = `${hour.toString().padStart(2, '0')}:00:00`;
            suggestions.push(startTimeStr);
        }
    }
    
    if (suggestions.length === 0) {
        suggestions.push(startTime);
    }
    
    const modal = document.createElement('div');
    modal.className = 'modal';
    modal.style.display = 'block';
    modal.innerHTML = `
        <div class="modal-content">
            <span class="close" onclick="this.closest('.modal').remove()">&times;</span>
            <h2>Choose Start Time</h2>
            <p><strong>${formatDateShort(date)}</strong></p>
            <p>Free slot: ${formatTime(startTime)} - ${formatTime(endTime)} (${availableMinutes} minutes)</p>
            <p>Task needs: ${taskDuration} minutes</p>
            
            <label>Choose when to start:</label>
            <div class="suggestions">
                ${suggestions.map(suggestedTime => `
                    <button onclick="scheduleWithStartTime(${taskId}, '${date}', '${suggestedTime}', ${taskDuration}, '${endTime}')">
                        ${formatTime(suggestedTime)}
                    </button>
                `).join('')}
            </div>
            
            <div class="custom-time">
                <label>Or enter custom time:</label>
                <div>
                    <input type="time" id="custom-start-time" step="60">
                    <button onclick="scheduleWithCustomTime(${taskId}, '${date}', '${endTime}', ${taskDuration})">Schedule</button>
                </div>
            </div>
            
            <button onclick="this.closest('.modal').remove()" class="btn-cancel">Cancel</button>
        </div>
    `;
    document.body.appendChild(modal);
}

function scheduleWithStartTime(taskId, date, startTime, duration, originalEndTime) {
    const startDateTime = new Date(`2000-01-01T${startTime}`);
    const endDateTime = new Date(startDateTime.getTime() + duration * 60000);
    const endTimeFormatted = endDateTime.toTimeString().slice(0, 5);
    
    const originalEndDateTime = new Date(`2000-01-01T${originalEndTime}`);
    if (endDateTime > originalEndDateTime) {
        showNotification(`Task would end at ${formatTime(endTimeFormatted)}, which exceeds the free slot.`);
        return;
    }
    
    fetch('/Takda/public/index.php?url=api/schedule/save', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            task_id: taskId,
            selected_date: date,
            start_time: startTime,
            end_time: endTimeFormatted
        })
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            showNotification(`Scheduled ${duration} minutes on ${formatDateShort(date)} at ${formatTime(startTime)}`);
            document.querySelectorAll('.modal').forEach(modal => modal.remove());
            location.reload();
        } else {
            showNotification('Error scheduling task');
        }
    })
    .catch(error => console.error('Error:', error));
}

function scheduleWithCustomTime(taskId, date, originalEndTime, duration) {
    const customStart = document.getElementById('custom-start-time').value;
    if (!customStart) {
        showNotification('Please select a start time');
        return;
    }
    scheduleWithStartTime(taskId, date, customStart + ':00', duration, originalEndTime);
}

function goBackToSlots() {
    document.querySelectorAll('.modal').forEach(modal => modal.remove());
    if (lastScheduleData && lastScheduleTaskId) {
        showScheduleModal(lastScheduleData, lastScheduleTaskId);
    }
}

function closeScheduleModal() {
    const modal = document.getElementById('schedule-modal');
    if (modal) modal.remove();
}

function formatDateShort(dateStr) {
    const date = new Date(dateStr);
    return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
}

function selectSlot(taskId, date, startTime, endTime) {
    if (!confirm(`Schedule this task for ${formatDateShort(date)} at ${formatTime(startTime)}?`)) return;
    
    fetch('/Takda/public/index.php?url=api/schedule/save', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            task_id: taskId,
            selected_date: date,
            start_time: startTime,
            end_time: endTime
        })
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            showNotification('Task scheduled');
            closeScheduleModal();
            location.reload();
        } else {
            showNotification('Error scheduling task');
        }
    })
    .catch(error => console.error('Error:', error));
}



// ========== CLICK OUTSIDE MODAL ==========
window.onclick = function(event) {
    const taskModal = document.getElementById('task-modal');
    if (event.target === taskModal) closeTaskModal();
}

// ========== INITIALIZATION ==========
document.addEventListener('DOMContentLoaded', function() {
    loadDashboard();
    loadTimetable();
    
    setInterval(function() {
        loadDashboard();
        loadTimetable();
    }, 300000);
    
    const taskForm = document.getElementById('task-form');
    if (taskForm) {
        taskForm.addEventListener('submit', function(e) {
            e.preventDefault();
            saveTask();
        });
    }
});