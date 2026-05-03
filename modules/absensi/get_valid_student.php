<?php
require_once '../../config/database.php';
require_once '../../config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

$kelas = isset($_GET['kelas']) ? $_GET['kelas'] : '';
$response = ['success' => false];

if (empty($kelas)) {
    $response['error'] = 'Parameter kelas diperlukan';
    header('Content-Type: application/json');
    echo json_encode($response);
    exit();
}

try {
    // Ambil siswa pertama dari kelas yang dipilih
    $stmt = $pdo->prepare("SELECT id, nis, nama FROM siswa WHERE kelas = ? AND status = 'aktif' ORDER BY nama LIMIT 1");
    $stmt->execute([$kelas]);
    $siswa = $stmt->fetch();
    
    if ($siswa) {
        $response = [
            'success' => true,
            'siswa' => [
                'id' => $siswa['id'],
                'nis' => $siswa['nis'],
                'nama' => $siswa['nama']
            ]
        ];
    } else {
        $response['error'] = 'Tidak ada siswa di kelas ini';
    }
    
} catch (PDOException $e) {
    $response['error'] = 'Database error: ' . $e->getMessage();
}

header('Content-Type: application/json');
echo json_encode($response);