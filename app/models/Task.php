<?php
class Task {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    public function getAll() {
        $userId = $_SESSION['user_id'] ?? 0;
        $sql = "SELECT * FROM tasks WHERE user_id = :user_id AND status != 'completed' ORDER BY deadline ASC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public function create($data) {
        $userId = $_SESSION['user_id'] ?? 0;
        $sql = "INSERT INTO tasks (title, subject, deadline, estimated_duration, remaining_duration, user_id) 
                VALUES (:title, :subject, :deadline, :duration, :duration, :user_id)";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':title' => $data['title'],
            ':subject' => $data['subject'],
            ':deadline' => $data['deadline'],
            ':duration' => $data['duration'],
            ':user_id' => $userId
        ]);
    }
    
    public function getById($id) {
        $userId = $_SESSION['user_id'] ?? 0;
        $sql = "SELECT * FROM tasks WHERE id = :id AND user_id = :user_id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id, ':user_id' => $userId]);
        return $stmt->fetch();
    }
    
    public function update($data) {
        $userId = $_SESSION['user_id'] ?? 0;
        $sql = "UPDATE tasks SET title = :title, subject = :subject, deadline = :deadline, 
                estimated_duration = :duration, remaining_duration = :duration 
                WHERE id = :id AND user_id = :user_id";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':id' => $data['id'],
            ':title' => $data['title'],
            ':subject' => $data['subject'],
            ':deadline' => $data['deadline'],
            ':duration' => $data['estimated_duration'],
            ':user_id' => $userId
        ]);
    }
    
    public function delete($id) {
        $userId = $_SESSION['user_id'] ?? 0;
        $sql = "DELETE FROM tasks WHERE id = :id AND user_id = :user_id";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([':id' => $id, ':user_id' => $userId]);
    }
}
?>