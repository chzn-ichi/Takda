<?php
require_once __DIR__ . '/../models/Timetable.php';

class TimetableController {
    private $pdo;
    private $timetableModel;

    public function __construct() {
        global $pdo;
        $this->pdo = $pdo;
        $this->timetableModel = new Timetable($pdo);
    }

    public function index() {
        // For timetable page if needed
        $timetable = $this->timetableModel->getWeekly();
        require_once __DIR__ . '/../views/timetable/index.php';
    }
    
    public function get() {
        $timetable = $this->timetableModel->getWeekly();
        echo json_encode($timetable);
    }

    public function getSubjects() {
        $subjects = $this->timetableModel->getUniqueSubjects();
        echo json_encode($subjects);
    }
    
    public function save() {
        $data = json_decode(file_get_contents('php://input'), true);
        $userId = $_SESSION['user_id'] ?? 0;
        $day = $data['day'];
        $newStart = $data['start_time'];
        $newEnd = $data['end_time'];
        $newSubject = $data['subject'];
        
        // Check for overlapping classes
        $checkSql = "SELECT subject, start_time, end_time FROM timetable 
                    WHERE day_of_week = :day 
                    AND user_id = :user_id
                    AND (
                        (start_time < :end AND end_time > :start)
                    )";
        $checkStmt = $this->pdo->prepare($checkSql);
        $checkStmt->execute([
            ':day' => $day,
            ':user_id' => $userId,
            ':start' => $newStart,
            ':end' => $newEnd
        ]);
        $overlappingClass = $checkStmt->fetch();
        
        if ($overlappingClass) {
            echo json_encode([
                'success' => false, 
                'error' => 'overlap',
                'message' => 'Time slot overlaps with existing class: ' . 
                            $overlappingClass['subject'] . ' (' . 
                            date('g:i A', strtotime($overlappingClass['start_time'])) . ' - ' . 
                            date('g:i A', strtotime($overlappingClass['end_time'])) . ')'
            ]);
            return;
        }
        
        // Get current timetable
        $timetable = $this->timetableModel->getWeekly();
        
        if (!isset($timetable[$day])) {
            $timetable[$day] = [];
        }
        
        $timetable[$day][] = [
            'subject' => $data['subject'],
            'start_time' => $data['start_time'],
            'end_time' => $data['end_time'],
            'color' => $data['color'] ?? '#667eea'
        ];
        
        $result = $this->timetableModel->saveAll($timetable);
        echo json_encode(['success' => $result]);
    }
    
    public function delete() {
        // Get the raw input first
        $rawInput = file_get_contents('php://input');
        
        $data = json_decode($rawInput, true);
        
        $userId = $_SESSION['user_id'] ?? 0;
        
        $day = $data['day'];
        $subject = $data['subject'];
        $start_time = $data['start_time'];
        

        
        $sql = "DELETE FROM timetable 
                WHERE day_of_week = :day 
                AND subject = :subject 
                AND start_time = :start_time 
                AND user_id = :user_id";
        
        $stmt = $this->pdo->prepare($sql);
        $result = $stmt->execute([
            ':day' => $day,
            ':subject' => $subject,
            ':start_time' => $start_time,
            ':user_id' => $userId
        ]);
        

        
        echo json_encode(['success' => $result, 'rows_deleted' => $stmt->rowCount()]);
    }
}