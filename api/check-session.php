<?php
require_once '../config/session.php';
session_start();
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'valid' => false,
        'message' => 'Session not found'
    ]);
    exit();
}

// No session timeout - session remains valid until manual logout
// Update last activity time
$_SESSION['last_activity'] = time();

// Session is valid
echo json_encode([
    'valid' => true,
    'user_id' => $_SESSION['user_id'],
    'username' => $_SESSION['username'] ?? '',
    'nama' => $_SESSION['nama'] ?? '',
    'last_activity' => $_SESSION['last_activity']
]);
?>
