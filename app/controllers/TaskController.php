<?php
require_once __DIR__ . '/../models/Task.php';

class TaskController {
    private $pdo; 
    private $taskModel;
    
    public function __construct() {
        global $pdo;
        $this->pdo = $pdo;
        $this->taskModel = new Task($pdo);
    }
    
    public function save() {
        $data = json_decode(file_get_contents('php://input'), true);
        $result = $this->taskModel->create($data);
        echo json_encode(['success' => $result]);
    }
    
    public function getAll() {
        $tasks = $this->taskModel->getAll();
        echo json_encode($tasks);
    }
    
    public function getOne() {
        $id = $_GET['id'] ?? 0;
        $task = $this->taskModel->getById($id);
        echo json_encode($task);
    }
    
    public function update() {
        $data = json_decode(file_get_contents('php://input'), true);
        $result = $this->taskModel->update($data);
        echo json_encode(['success' => $result]);
    }
    
    public function delete() {
        $data = json_decode(file_get_contents('php://input'), true);
        $result = $this->taskModel->delete($data['id']);
        echo json_encode(['success' => $result]);
    }
    
    public function updateProgress() {
        $data = json_decode(file_get_contents('php://input'), true);
        
        $sql = "UPDATE tasks SET progress = :progress 
                WHERE id = :id AND user_id = :user_id";
        $stmt = $this->pdo->prepare($sql);
        $result = $stmt->execute([
            ':progress' => $data['progress'],
            ':id' => $data['id'],
            ':user_id' => $_SESSION['user_id'] ?? 0
        ]);
        
        echo json_encode(['success' => $result]);
    }

    public function index() {
        // For tasks page if needed
        $tasks = $this->taskModel->getAll();
        require_once __DIR__ . '/../views/tasks/index.php';
    }
}