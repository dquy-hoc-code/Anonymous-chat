<?php
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $room = $_GET['room'] ?? null;
    $lastId = isset($_GET['lastId']) ? (int)$_GET['lastId'] : 0;
    
    $allMessages = readJSON(MESSAGES_FILE);
    
    // Filter by room if specified
    if ($room !== null && $room !== '') {
        $allMessages = array_values(array_filter($allMessages, function($m) use ($room) {
            return isset($m['room']) && $m['room'] === $room;
        }));
    } else {
        $allMessages = array_values($allMessages);
    }
    
    // Get only new messages (after lastId) or all messages if lastId is 0
    if ($lastId > 0) {
        $newMessages = [];
        foreach ($allMessages as $msg) {
            $msgId = (int)($msg['id'] ?? 0);
            if ($msgId > $lastId) {
                $newMessages[] = $msg;
            }
        }
        // Sort by id (timestamp)
        usort($newMessages, function($a, $b) {
            return ((int)($a['id'] ?? 0)) <=> ((int)($b['id'] ?? 0));
        });
        sendJSON($newMessages);
    } else {
        // Return last 200 messages
        $sorted = $allMessages;
        usort($sorted, function($a, $b) {
            return ((int)($a['id'] ?? 0)) <=> ((int)($b['id'] ?? 0));
        });
        sendJSON(array_slice($sorted, -200));
    }
}

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $room = $input['room'] ?? null;
    $displayName = trim($input['name'] ?? '');
    $text = trim($input['text'] ?? '');
    $image = $input['image'] ?? null;
    
    // Message must have either text or image
    if (empty($text) && empty($image)) {
        sendError('Message must have text or image');
    }
    
    // Validate base64 image if provided
    if (!empty($image)) {
        // Check if it's a base64 data URI
        if (strpos($image, 'data:image/') === 0) {
            // Validate base64 size (max 3MB after compression)
            $base64Size = strlen($image);
            if ($base64Size > 3 * 1024 * 1024) {
                sendError('Image quá lớn sau khi nén (tối đa 3MB)');
            }
            
            // Validate base64 format
            $base64Data = explode(',', $image);
            if (count($base64Data) !== 2) {
                sendError('Invalid base64 image format');
            }
        }
        // If it's a URL (for backward compatibility), allow it
    }
    
    if (empty($displayName)) {
        $displayName = 'Anon' . rand(1000, 9999);
    }
    
    $user = $_SESSION['user'] ?? null;
    
    $message = [
        'id' => (string)(time() * 1000 + rand(0, 999)),
        'room' => $room,
        'ownerId' => $user ? $user['id'] : null,
        'ownerUsername' => $user ? $user['username'] : null,
        'displayName' => $displayName,
        'text' => $text ?: null,
        'image' => $image ?: null,
        'time' => date('c')
    ];
    
    $allMessages = readJSON(MESSAGES_FILE);
    $allMessages[] = $message;
    writeJSON(MESSAGES_FILE, $allMessages);
    
    sendJSON($message);
}

sendError('Invalid request');
?>

