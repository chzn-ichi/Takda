<?php
class Timetable {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    public function getWeekly() {
        $userId = $_SESSION['user_id'] ?? 0;
        
        $sql = "SELECT day_of_week, start_time, end_time, subject, color, 'class' as type 
                FROM timetable 
                WHERE user_id = :user_id 
                AND day_of_week IS NOT NULL 
                AND day_of_week != ''
                AND start_time IS NOT NULL
                AND start_time != ''
                AND end_time IS NOT NULL
                AND end_time != ''
                AND subject IS NOT NULL
                AND subject != ''
                UNION ALL
                SELECT 
                    DAYNAME(ss.scheduled_date) as day_of_week,
                    ss.start_time,
                    ss.end_time,
                    t.title as subject,
                    '#6b7280' as color,
                    'task' as type
                FROM scheduled_slots ss
                JOIN tasks t ON ss.task_id = t.id
                WHERE ss.scheduled_date >= CURDATE() 
                AND ss.completed = 0 
                AND t.user_id = :user_id2
                ORDER BY 
                    FIELD(day_of_week, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'),
                    start_time ASC";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':user_id' => $userId, ':user_id2' => $userId]);
        $results = $stmt->fetchAll();
        

        
        $timetable = [];
        foreach ($results as $row) {
            $day = $row['day_of_week'];
            
            if (empty($day)) {
                continue;
            }
            
            if (!isset($timetable[$day])) {
                $timetable[$day] = [];
            }
            $timetable[$day][] = $row;
        }
        

        
        return $timetable;
    }

    public function getUniqueSubjects() {
        $userId = $_SESSION['user_id'] ?? 0;
        
        $sql = "SELECT DISTINCT subject 
                FROM timetable 
                WHERE subject NOT LIKE '📚 %'
                AND user_id = :user_id
                ORDER BY subject ASC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll();
    }

    
    public function getFreeSlots($day, $date = null) {
        $userId = $_SESSION['user_id'] ?? 0;
        
        // Get busy slots from timetable (regular classes) - ONLY current user
        $sql = "SELECT start_time, end_time FROM timetable WHERE day_of_week = :day AND user_id = :user_id ORDER BY start_time ASC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':day' => $day, ':user_id' => $userId]);
        $busySlots = $stmt->fetchAll();
        
        // Also get already scheduled tasks for this specific date - ONLY current user
        if ($date) {
            $sql2 = "SELECT ss.start_time, ss.end_time 
                    FROM scheduled_slots ss
                    JOIN tasks t ON ss.task_id = t.id
                    WHERE ss.scheduled_date = :date AND t.user_id = :user_id 
                    ORDER BY start_time ASC";
            $stmt2 = $this->pdo->prepare($sql2);
            $stmt2->execute([':date' => $date, ':user_id' => $userId]);
            $scheduledTasks = $stmt2->fetchAll();
            $busySlots = array_merge($busySlots, $scheduledTasks);
        }
        
        // Sort by start time
        usort($busySlots, function($a, $b) {
            return strcmp($a['start_time'], $b['start_time']);
        });
        
        // Calculate free slots - FULL 24 HOURS
        $dayStart = '00:00:00';
        $dayEnd = '23:59:59';
        $lastEnd = $dayStart;
        $freeSlots = [];
        
        foreach ($busySlots as $busy) {
            if ($lastEnd < $busy['start_time']) {
                $freeSlots[] = ['start_time' => $lastEnd, 'end_time' => $busy['start_time']];
            }
            $lastEnd = max($lastEnd, $busy['end_time']);
        }
        
        if ($lastEnd < $dayEnd) {
            $freeSlots[] = ['start_time' => $lastEnd, 'end_time' => $dayEnd];
        }
        
        return $freeSlots;
    }


    public function saveAll($timetable) {

        
        $userId = $_SESSION['user_id'] ?? 0;
        
        // Log what we're receiving

        
        // Validate input
        if (!is_array($timetable)) {
            return false;
        }
        
        // Clear existing for this user only
        $deleteStmt = $this->pdo->prepare("DELETE FROM timetable WHERE user_id = ?");
        $deleteStmt->execute([$userId]);

        
        // Insert all
        $sql = "INSERT INTO timetable (day_of_week, start_time, end_time, subject, color, user_id) 
                VALUES (:day, :start, :end, :subject, :color, :user_id)";
        $stmt = $this->pdo->prepare($sql);
        
        $insertCount = 0;
        foreach ($timetable as $day => $classes) {
            // Skip empty day keys
            if (empty($day)) {
                error_log('saveAll: skipping empty day key');
                continue;
            }
            

            
            foreach ($classes as $index => $class) {

                
                // Skip invalid entries
                if (empty($class['start_time']) || empty($class['end_time']) || empty($class['subject'])) {
                    continue;
                }
                
                // Make sure day_of_week is set
                $dayToInsert = $class['day_of_week'] ?? $day;
                $stmt->execute([
                    ':day' => $dayToInsert,
                    ':start' => $class['start_time'],
                    ':end' => $class['end_time'],
                    ':subject' => $class['subject'],
                    ':color' => $class['color'] ?? '#667eea',
                    ':user_id' => $userId
                ]);
                $insertCount++;
            }
        }
        

        
        return true;
    }
}
?>