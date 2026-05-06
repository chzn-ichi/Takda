<?php
class PomodoroController {
    public function updateProgress() {
        global $pdo;
        
        $data = json_decode(file_get_contents('php://input'), true);
        $taskId = $data['task_id'];
        $duration = $data['duration'];
        
        // Get current task
        $stmt = $pdo->prepare("SELECT * FROM tasks WHERE id = ?");
        $stmt->execute([$taskId]);
        $task = $stmt->fetch();
        
        $remaining = ($task['remaining_duration'] ?? $task['estimated_duration']) - $duration;
        $progress = min(100, max(0, (($task['estimated_duration'] - $remaining) / $task['estimated_duration']) * 100));
        
        // Update task
        $update = $pdo->prepare("UPDATE tasks 
                                 SET remaining_duration = ?, 
                                     progress = ?, 
                                     pomodoros_completed = pomodoros_completed + 1,
                                     status = CASE WHEN ? <= 0 THEN 'completed' ELSE status END
                                 WHERE id = ?");
        $update->execute([max(0, $remaining), $progress, $remaining, $taskId]);
        
        echo json_encode(['success' => true]);
    }
}