<div class="page-header">
    <a href="/Takda/tasks" class="nav-btn">My Tasks →</a>
</div>

<div class="timetable-section">
    <div class="section-header">
        <h2>Weekly Schedule</h2>
        <button class="edit-timetable-btn" onclick="openAddClassModal()">+ Add Class</button>
    </div>
    <div id="timetable-grid-container" class="timetable-grid-container">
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