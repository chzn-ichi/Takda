<?php
require_once __DIR__ . '/../models/Timetable.php';
require_once __DIR__ . '/../models/Task.php';

class ScheduleController {
    private $pdo;  // ← ADD THIS LINE
    private $timetableModel;
    private $taskModel;
    
    public function __construct() {
        global $pdo;
        $this->pdo = $pdo;
        $this->timetableModel = new Timetable($pdo);
        $this->taskModel = new Task($pdo);
    }
    
    public function getSlots() {
        $data = json_decode(file_get_contents('php://input'), true);
        $taskId = $data['task_id'];
        $task = $this->taskModel->getById($taskId);
        
        $deadline = $task['deadline'];
        $deadlineTimestamp = strtotime($deadline);
        
        $slots = [];
        for ($i = 0; $i <= 7; $i++) {
            $date = date('Y-m-d', strtotime("+$i days"));
            $dateTimestamp = strtotime($date);
            
            // Skip dates after deadline
            if ($dateTimestamp > $deadlineTimestamp) {
                continue;
            }
            
            $dayName = date('l', strtotime($date));
            $freeSlots = $this->timetableModel->getFreeSlots($dayName, $date);
            
            foreach ($freeSlots as $slot) {
                $startDt = new DateTime($slot['start_time']);
                $endDt = new DateTime($slot['end_time']);
                $duration = ($endDt->getTimestamp() - $startDt->getTimestamp()) / 60;
                
                if ($duration >= $task['estimated_duration']) {
                    $slots[] = [
                        'date' => $date,
                        'day' => $dayName,
                        'start_time' => $slot['start_time'],
                        'end_time' => $slot['end_time'],
                        'duration_minutes' => round($duration)
                    ];
                    break;
                }
            }
        }
        
        // Sort by date (closest first)
        usort($slots, function($a, $b) {
            return strtotime($a['date']) - strtotime($b['date']);
        });
        
        echo json_encode([
            'success' => true,
            'slots' => $slots,
            'task' => [
                'id' => $task['id'],
                'title' => $task['title'],
                'duration' => $task['estimated_duration']
            ]
        ]);
    }
    
    public function save() {
        $data = json_decode(file_get_contents('php://input'), true);
        
        global $pdo;
        
        // Check for overlap with existing scheduled tasks
        $checkSql = "SELECT COUNT(*) FROM scheduled_slots 
                    WHERE scheduled_date = :date 
                    AND (
                        (start_time < :end AND end_time > :start)
                    )";
        $checkStmt = $pdo->prepare($checkSql);
        $checkStmt->execute([
            ':date' => $data['selected_date'],
            ':start' => $data['start_time'],
            ':end' => $data['end_time']
        ]);
        $overlap = $checkStmt->fetchColumn();
        
        if ($overlap > 0) {
            echo json_encode(['success' => false, 'error' => 'Time slot overlaps with existing scheduled task']);
            return;
        }
        
        $sql = "INSERT INTO scheduled_slots (task_id, scheduled_date, start_time, end_time, completed, user_id) 
                VALUES (?, ?, ?, ?, 0, ?)";
        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute([
            $data['task_id'],
            $data['selected_date'],
            $data['start_time'],
            $data['end_time'],
            $_SESSION['user_id'] ?? 0
        ]);
        
        echo json_encode(['success' => $result]);
    }

    public function delete() {
        $data = json_decode(file_get_contents('php://input'), true);
        $userId = $_SESSION['user_id'] ?? 0;
        
        $day = $data['day'];
        $taskName = $data['task_name'];
        $start_time = $data['start_time'];
        
        // First, get the task ID
        $taskSql = "SELECT id FROM tasks WHERE title = :title AND user_id = :user_id";
        $taskStmt = $this->pdo->prepare($taskSql);
        $taskStmt->execute([':title' => $taskName, ':user_id' => $userId]);
        $task = $taskStmt->fetch();
        
        if ($task) {
            // DIRECT SQL DELETE from scheduled_slots
            $sql = "DELETE FROM scheduled_slots 
                    WHERE DAYNAME(scheduled_date) = :day 
                    AND start_time = :start_time 
                    AND task_id = :task_id
                    AND user_id = :user_id";
            
            $stmt = $this->pdo->prepare($sql);
            $result = $stmt->execute([
                ':day' => $day,
                ':start_time' => $start_time,
                ':task_id' => $task['id'],
                ':user_id' => $userId
            ]);
            
            echo json_encode(['success' => $result]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Task not found']);
        }
    }
}
?>