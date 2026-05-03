<?php
require_once '../../config/database.php';
require_once '../../config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

// Cek apakah request adalah POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Method not allowed']);
    exit();
}

// Ambil ID deskriptor
$descriptor_id = isset($_POST['descriptor_id']) ? $_POST['descriptor_id'] : null;

if (!$descriptor_id) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Descriptor ID is required']);
    exit();
}

try {
    // Hapus deskriptor
    $stmt = $pdo->prepare("DELETE FROM face_descriptors WHERE id = ?");
    $result = $stmt->execute([$descriptor_id]);
    
    if ($result) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => 'Descriptor deleted successfully'
        ]);
    } else {
        header('Content-Type: application/json');
        echo json_encode([
            'error' => 'Failed to delete descriptor'
        ]);
    }
} catch (PDOException $e) {
    header('Content-Type: application/json');
    echo json_encode([
        'error' => 'Database error: ' . $e->getMessage()
    ]);
}