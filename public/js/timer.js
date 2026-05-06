// js/timer.js - Pomodoro Timer

let timerInterval = null;
let currentDuration = 25 * 60; // 25 minutes in seconds
let isRunning = false;
let currentPreset = 25;
let currentBreak = 5;

function setPreset(focusMinutes, breakMinutes) {
    currentPreset = focusMinutes;
    currentBreak = breakMinutes;
    currentDuration = focusMinutes * 60;
    updateTimerDisplay();
    showNotification(`Set to ${focusMinutes} min focus / ${breakMinutes} min break`);
}

function setCustomPreset() {
    const focusInput = document.getElementById('custom-focus');
    const breakInput = document.getElementById('custom-break');
    
    if (focusInput && breakInput) {
        const focus = parseInt(focusInput.value);
        const breakVal = parseInt(breakInput.value);
        
        if (focus > 0 && breakVal > 0) {
            setPreset(focus, breakVal);
        }
    }
}

function startTimer() {
    if (isRunning) return;
    
    isRunning = true;
    timerInterval = setInterval(() => {
        if (currentDuration > 0) {
            currentDuration--;
            updateTimerDisplay();
        } else {
            // Timer finished
            pauseTimer();
            showNotification('Pomodoro complete! Time for a break!');
            
            // Mark progress
            if (window.currentTaskId) {
                updateProgress(window.currentTaskId, currentPreset);
            }
            
            // Ask about break
            if (confirm('Pomodoro complete! Take a break?')) {
                startBreak();
            }
        }
    }, 1000);
}

function pauseTimer() {
    if (timerInterval) {
        clearInterval(timerInterval);
        timerInterval = null;
    }
    isRunning = false;
}

function resetTimer() {
    pauseTimer();
    currentDuration = currentPreset * 60;
    updateTimerDisplay();
}

function startBreak() {
    pauseTimer();
    currentDuration = currentBreak * 60;
    updateTimerDisplay();
    showNotification('Break started! Relax for a bit 💆');
}

function stopTimer() {
    pauseTimer();
    resetTimer();
}

function updateTimerDisplay() {
    const minutes = Math.floor(currentDuration / 60);
    const seconds = currentDuration % 60;
    const display = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
    
    const timerDisplay = document.getElementById('timer-display');
    if (timerDisplay) timerDisplay.textContent = display;
}

// Add this function for progress updates
function updateProgress(taskId, duration) {
    fetch('/Kairo2/public/index.php?url=api/pomodoro/update', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ task_id: taskId, duration: duration })
    })
    .then(() => location.reload())
    .catch(error => {});
}

// Export for global use
window.startTimer = startTimer;
window.pauseTimer = pauseTimer;
window.resetTimer = resetTimer;
window.setPreset = setPreset;
window.setCustomPreset = setCustomPreset;
window.stopTimer = stopTimer;