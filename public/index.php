<?php
session_start();

// Autoloader
spl_autoload_register(function($class) {
    $paths = [
        __DIR__ . '/../app/controllers/',
        __DIR__ . '/../app/models/',
        __DIR__ . '/../app/helpers/'
    ];
    
    foreach ($paths as $path) {
        $file = $path . $class . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

require_once __DIR__ . '/../app/config/database.php';

// Simple routing
$url = $_GET['url'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

// ========== AUTH ROUTES (always accessible) ==========
if ($url === 'login') {
    if ($method === 'POST') {
        $controller = new AuthController();
        $controller->login();
    } else {
        $controller = new AuthController();
        $controller->loginPage();
    }
    exit;
}

if ($url === 'register') {
    if ($method === 'POST') {
        $controller = new AuthController();
        $controller->register();
    } else {
        $controller = new AuthController();
        $controller->registerPage();
    }
    exit;
}

if ($url === 'logout') {
    $controller = new AuthController();
    $controller->logout();
    exit;
}

if ($url === 'login') {
    if ($method === 'POST') {
        $controller = new AuthController();
        $controller->login();
    } else {
        $controller = new AuthController();
        $controller->loginPage();
    }
    exit;
}

// ========== PROTECTED ROUTES (require login) ==========
$protectedRoutes = ['', 'dashboard', 'tasks', 'timetable'];

if (in_array($url, $protectedRoutes) && !isset($_SESSION['user_id'])) {
    header('Location: /Kairo/login');
    exit;
}

// ========== API ROUTES (return JSON) ==========
if (strpos($url, 'api/') === 0) {
    header('Content-Type: application/json');
    $apiRoute = substr($url, 4);
    
    switch($apiRoute) {
        case 'task/save':
            $controller = new TaskController();
            $controller->save();
            break;
        case 'task/list':
            $controller = new TaskController();
            $controller->getAll();
            break;
        case 'task/get':
            $controller = new TaskController();
            $controller->getOne();
            break;
        case 'task/update':
            $controller = new TaskController();
            $controller->update();
            break;
        case 'task/delete':
            $controller = new TaskController();
            $controller->delete();
            break;
        case 'timetable/get':
            $controller = new TimetableController();
            $controller->get();
            break;
        case 'timetable/save':
            $controller = new TimetableController();
            $controller->save();
            break;
        case 'timetable/delete':
            $controller = new TimetableController();
            $controller->delete();
            break;
        case 'schedule/slots':
            $controller = new ScheduleController();
            $controller->getSlots();
            break;
        case 'schedule/save':
            $controller = new ScheduleController();
            $controller->save();
            break;
        case 'schedule/delete':
            $controller = new ScheduleController();
            $controller->delete();
            break;
        case 'pomodoro/update':
            $controller = new PomodoroController();
            $controller->updateProgress();
            break;
        case 'subjects/list':
            $controller = new TimetableController();
            $controller->getSubjects();
            break;
        case 'dashboard/data':
            $controller = new DashboardController();
            $controller->getData();
            break;
        default:
            echo json_encode(['error' => 'API route not found']);
    }
    exit;
}

// ========== PAGE ROUTES ==========
switch($url) {
    case '':
    case 'dashboard':
        $controller = new DashboardController();
        $controller->index();
        break;
    case 'tasks':
        $controller = new TaskController();
        $controller->index();
        break;
    case 'timetable':
        $controller = new TimetableController();
        $controller->index();
        break;
    default:
        http_response_code(404);
        echo "404 - Page not found";
}
?>