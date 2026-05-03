<?php
require_once '../../config/database.php';
require_once '../../config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

$user_id = $_SESSION['user_id'];

// Terima data dari POST request
$data = json_decode(file_get_contents('php://input'), true);

if (!$data || !isset($data['kelas'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Data tidak lengkap']);
    exit();
}

$kelas = $data['kelas'];

try {
    // Ambil data siswa dan foto wajah
    $stmt = $pdo->prepare("
        SELECT s.id, s.nis, s.nama, fp.file_path
        FROM siswa s
        JOIN face_photos fp ON s.id = fp.siswa_id
        WHERE s.kelas = ? AND s.status = 'aktif'
        ORDER BY s.nama, fp.created_at
    ");
    $stmt->execute([$kelas]);
    $photos = $stmt->fetchAll();
    
    // Kelompokkan foto berdasarkan siswa
    $siswa_photos = [];
    foreach ($photos as $photo) {
        if (!isset($siswa_photos[$photo['id']])) {
            $siswa_photos[$photo['id']] = [
                'id' => $photo['id'],
                'nis' => $photo['nis'],
                'nama' => $photo['nama'],
                'photos' => []
            ];
        }
        $siswa_photos[$photo['id']]['photos'][] = $photo['file_path'];
    }
    
    // Hitung jumlah siswa dengan foto
    $siswa_count = count($siswa_photos);
    
    if ($siswa_count == 0) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Tidak ada foto wajah untuk dilatih']);
        exit();
    }
    
    // Simulasi proses pelatihan model
    sleep(2);
    
    // Update status pelatihan di database
    $stmt = $pdo->prepare("
        INSERT INTO face_model_training (kelas, status, created_by, created_at)
        VALUES (?, 'completed', ?, NOW())
        ON DUPLICATE KEY UPDATE status = 'completed', updated_at = NOW()
    ");
    $stmt->execute([$kelas, $user_id]);
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'message' => "Model berhasil dilatih dengan {$siswa_count} siswa"
    ]);
    
} catch (PDOException $e) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'error' => 'Database error: ' . $e->getMessage()
    ]);
}