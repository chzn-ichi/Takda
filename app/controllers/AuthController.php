<?php
require_once __DIR__ . '/../models/User.php';

class AuthController {
    private $userModel;
    
    public function __construct() {
        global $pdo;
        $this->userModel = new User($pdo);
    }
    
    public function loginPage() {
        require_once __DIR__ . '/../views/auth/login.php';
    }
    
    public function registerPage() {
        require_once __DIR__ . '/../views/auth/register.php';
    }
    
    public function login() {
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';
        
        if (empty($username) || empty($password)) {
            $_SESSION['error'] = 'Please fill all fields';
            header('Location: /Kairo/public/index.php?url=dashboard');
            exit;
        }
        
        $user = $this->userModel->findByUsername($username);
        
        if (!$user || !$this->userModel->verifyPassword($user, $password)) {
            $_SESSION['error'] = 'Invalid username or password';
            header('Location: /Kairo/login');
            exit;
        }
        
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        
        header('Location: /Kairo/dashboard');
        exit;
    }
    
    public function register() {
        $username = $_POST['fullname'] ?? '';
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        // Validation
        if (empty($username) || empty($email) || empty($password)) {
            $_SESSION['error'] = 'Please fill all fields';
            header('Location: /Kairo/register');
            exit;
        }
        
        if ($password !== $confirmPassword) {
            $_SESSION['error'] = 'Passwords do not match';
            header('Location: /Kairo/register');
            exit;
        }
        
        if (strlen($password) < 6) {
            $_SESSION['error'] = 'Password must be at least 6 characters';
            header('Location: /Kairo/register');
            exit;
        }
        
        // Check if username exists
        if ($this->userModel->findByUsername($username)) {
            $_SESSION['error'] = 'Username already taken';
            header('Location: /Kairo/register');
            exit;
        }
        
        // Check if email exists
        if ($this->userModel->findByEmail($email)) {
            $_SESSION['error'] = 'Email already registered';
            header('Location: /Kairo/register');
            exit;
        }
        
        // Create user (no role column needed)
        $result = $this->userModel->create($username, $email, $password);
        
        if ($result) {
            $_SESSION['success'] = 'Account created! Please login.';
            header('Location: /Kairo/login');
        } else {
            $_SESSION['error'] = 'Error creating account';
            header('Location: /Kairo/register');
        }
        exit;
    }
    
    public function logout() {
        session_destroy();
        header('Location: /Kairo/login');
        exit;
    }
}
?>