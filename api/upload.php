<?php
require_once 'config.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendError('Only POST method allowed', 405);
}

if (!isset($_FILES['image'])) {
    sendError('No image file provided');
}

$file = $_FILES['image'];

// Validate file
if ($file['error'] !== UPLOAD_ERR_OK) {
    sendError('Upload error: ' . $file['error']);
}

// Validate file type
$allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
$fileType = mime_content_type($file['tmp_name']);
if (!in_array($fileType, $allowedTypes)) {
    sendError('Invalid file type. Only JPEG, PNG, GIF, and WebP are allowed');
}

// Validate file size (5MB max)
if ($file['size'] > 5 * 1024 * 1024) {
    sendError('File too large. Maximum size is 5MB');
}

// Create uploads directory if it doesn't exist
$uploadDir = __DIR__ . '/../public/uploads/';
if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// Generate unique filename
$extension = pathinfo($file['name'], PATHINFO_EXTENSION);
$filename = uniqid('img_', true) . '.' . $extension;
$filepath = $uploadDir . $filename;

// Move uploaded file
if (!move_uploaded_file($file['tmp_name'], $filepath)) {
    sendError('Failed to save file');
}

// Return URL - determine based on how the app is accessed
// If accessed via /public/, use relative path; otherwise use absolute path
$requestUri = $_SERVER['REQUEST_URI'] ?? '';
$scriptName = $_SERVER['SCRIPT_NAME'] ?? '';

// Default to relative path (works when index.html is in public/)
$url = 'uploads/' . $filename;

// If we detect we're not in /public/, use absolute path
if (strpos($requestUri, '/public/') === false && strpos($scriptName, '/public/') === false) {
    $url = '/public/uploads/' . $filename;
}

sendJSON(['url' => $url, 'filename' => $filename]);
?>

