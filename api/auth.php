<?php
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (isset($input['action'])) {
        $action = $input['action'];
        
        if ($action === 'register') {
            $username = trim($input['username'] ?? '');
            $password = $input['password'] ?? '';
            
            if (empty($username) || empty($password)) {
                sendError('Missing username or password');
            }
            
            $users = readJSON(USERS_FILE);
            foreach ($users as $user) {
                if ($user['username'] === $username) {
                    sendError('Username already exists');
                }
            }
            
            $user = [
                'id' => (string)time() . rand(1000, 9999),
                'username' => $username,
                'password' => password_hash($password, PASSWORD_DEFAULT)
            ];
            
            $users[] = $user;
            writeJSON(USERS_FILE, $users);
            
            $_SESSION['user'] = [
                'id' => $user['id'],
                'username' => $user['username']
            ];
            
            sendJSON(['user' => $_SESSION['user']]);
        }
        
        elseif ($action === 'login') {
            $username = trim($input['username'] ?? '');
            $password = $input['password'] ?? '';
            
            if (empty($username) || empty($password)) {
                sendError('Missing username or password');
            }
            
            $users = readJSON(USERS_FILE);
            $foundUser = null;
            
            foreach ($users as $user) {
                if ($user['username'] === $username) {
                    $foundUser = $user;
                    break;
                }
            }
            
            if (!$foundUser || !password_verify($password, $foundUser['password'])) {
                sendError('Invalid username or password');
            }
            
            $_SESSION['user'] = [
                'id' => $foundUser['id'],
                'username' => $foundUser['username']
            ];
            
            sendJSON(['user' => $_SESSION['user']]);
        }
        
        elseif ($action === 'logout') {
            session_destroy();
            sendJSON(['ok' => true]);
        }
    }
}

if ($method === 'GET' && isset($_GET['action']) && $_GET['action'] === 'me') {
    sendJSON(['user' => $_SESSION['user'] ?? null]);
}

sendError('Invalid request');
?>

