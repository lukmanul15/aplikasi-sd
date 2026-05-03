<?php
require_once '../../config/database.php';
require_once '../../config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

// Ambil parameter kelas
$kelas = isset($_GET['kelas']) ? $_GET['kelas'] : '';

if (empty($kelas)) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Kelas parameter is required']);
    exit();
}

try {
    // Ambil data siswa berdasarkan kelas
    $stmt = $pdo->prepare("
        SELECT s.id, s.nis, s.nama 
        FROM siswa s 
        WHERE s.kelas = ? AND s.status = 'aktif'
        ORDER BY s.nama
    ");
    $stmt->execute([$kelas]);
    $siswa_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Ambil data wajah untuk setiap siswa
    $face_data = [];
    
    foreach ($siswa_list as $siswa) {
        $stmt = $pdo->prepare("
            SELECT fd.file_path
            FROM face_dataset fd
            WHERE fd.siswa_id = ?
            ORDER BY fd.created_at DESC
            LIMIT 5
        ");
        $stmt->execute([$siswa['id']]);
        $faces = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        if (!empty($faces)) {
            // Konversi path file ke URL
            $face_urls = array_map(function($path) {
                return str_replace('../../', '/', $path);
            }, $faces);
            
            $face_data[] = [
                'id' => $siswa['id'],
                'nis' => $siswa['nis'],
                'nama' => $siswa['nama'],
                'images' => $face_urls
            ];
        }
    }
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'data' => $face_data
    ]);
    
} catch (PDOException $e) {
    header('Content-Type: application/json');
    echo json_encode([
        'error' => 'Database error: ' . $e->getMessage()
    ]);
}