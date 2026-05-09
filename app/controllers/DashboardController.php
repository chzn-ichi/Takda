<?php
require_once __DIR__ . '/../helpers/ViewHelper.php';
require_once __DIR__ . '/../models/Task.php';
require_once __DIR__ . '/../models/Timetable.php';

class DashboardController {
    private $taskModel;
    private $timetableModel;
    
    public function __construct() {
        global $pdo;
        $this->taskModel = new Task($pdo);
        $this->timetableModel = new Timetable($pdo);
    }
    
    public function index() {
        $currentDay = date('l');
        
        // Get data from models
        $tasks = $this->taskModel->getAll();
        $timetable = $this->timetableModel->getWeekly();
        $freeSlots = $this->timetableModel->getFreeSlots($currentDay);
        $recommendations = $this->getRecommendations($tasks, $freeSlots);
        
        // Calculate stats (Pomodoro removed)
        $completedTasks = 0;
        foreach ($tasks as $task) {
            if ($task['progress'] >= 100) $completedTasks++;
        }
        
        ob_start();
        require_once __DIR__ . '/../views/dashboard/index.php';
        $content = ob_get_clean();
        
        require_once __DIR__ . '/../views/layouts/main.php';
    }

    public function getData() {
        $currentDay = date('l');
        $tasks = $this->taskModel->getAll();
        $freeSlots = $this->timetableModel->getFreeSlots($currentDay);
        $recommendations = $this->getRecommendations($tasks, $freeSlots);
        
        echo json_encode([
            'free_slots' => $freeSlots,
            'tasks' => $tasks,
            'recommendations' => $recommendations
        ]);
    }
    
    private function getRecommendations($tasks, $freeSlots) {
        $recommendations = [];
        $addedTaskIds = [];
        
        foreach ($freeSlots as $slot) {
            $startDt = new DateTime($slot['start_time']);
            $endDt = new DateTime($slot['end_time']);
            $slotDuration = ($endDt->getTimestamp() - $startDt->getTimestamp()) / 60;
            $slotTime = formatTime($slot['start_time']) . ' - ' . formatTime($slot['end_time']);
            
            foreach ($tasks as $task) {
                if ($task['status'] === 'completed') continue;
                if (in_array($task['id'], $addedTaskIds)) continue;
                
                $daysLeft = (strtotime($task['deadline']) - time()) / 86400;
                if ($daysLeft > 7) continue;
                
                $priority = $daysLeft < 2 ? 'high' : ($daysLeft < 5 ? 'medium' : 'low');
                $remaining = $task['remaining_duration'] ?? $task['estimated_duration'];
                
                if ($remaining <= $slotDuration) {
                    $recommendations[] = [
                        'task_id' => $task['id'],
                        'task_title' => $task['title'],
                        'subject' => $task['subject'],
                        'duration' => $remaining,
                        'priority' => $priority,
                        'days_left' => round($daysLeft, 1),
                        'time_slot' => $slotTime
                    ];
                    $addedTaskIds[] = $task['id'];
                    break;
                }
            }
        }
        
        usort($recommendations, function($a, $b) {
            $priorityOrder = ['high' => 1, 'medium' => 2, 'low' => 3];
            return $priorityOrder[$a['priority']] <=> $priorityOrder[$b['priority']];
        });
        
        return array_slice($recommendations, 0, 5);
    }

    public function timetablePage() {
        $currentDay = date('l');
        
        $timetable = $this->timetableModel->getWeekly();
        $freeSlots = $this->timetableModel->getFreeSlots($currentDay);
        
        ob_start();
        require_once __DIR__ . '/../views/dashboard/timetable.php';
        $content = ob_get_clean();
        
        require_once __DIR__ . '/../views/layouts/main.php';
    }

    public function tasksPage() {
        $tasks = $this->taskModel->getAll();
        $freeSlots = $this->timetableModel->getFreeSlots(date('l'));
        $recommendations = $this->getRecommendations($tasks, $freeSlots);
        
        // Calculate stats (Pomodoro removed)
        $completedTasks = 0;
        foreach ($tasks as $task) {
            if ($task['progress'] >= 100) $completedTasks++;
        }
        
        ob_start();
        require_once __DIR__ . '/../views/dashboard/tasks.php';
        $content = ob_get_clean();
        
        require_once __DIR__ . '/../views/layouts/main.php';
    }
}
?>