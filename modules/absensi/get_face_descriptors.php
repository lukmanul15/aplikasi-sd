<?php
require_once '../../config/database.php';
require_once '../../config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

// Filter kelas
$filter_kelas = isset($_GET['kelas']) ? $_GET['kelas'] : '';

if (empty($filter_kelas)) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Kelas tidak ditemukan']);
    exit();
}

// Cek apakah model sudah dilatih
$stmt = $pdo->prepare("SELECT id FROM face_model_training WHERE kelas = ? AND status = 'completed'");
$stmt->execute([$filter_kelas]);
if ($stmt->rowCount() == 0) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Model belum dilatih']);
    exit();
}

// Ambil data siswa dan foto wajah
try {
    $stmt = $pdo->prepare("
        SELECT s.id, s.nis, s.nama, COUNT(fp.id) as photo_count
        FROM siswa s
        LEFT JOIN face_photos fp ON s.id = fp.siswa_id
        WHERE s.kelas = ? AND s.status = 'aktif'
        GROUP BY s.id
        HAVING photo_count > 0
        ORDER BY s.nama
    ");
    $stmt->execute([$filter_kelas]);
    $siswa_list = $stmt->fetchAll();
    
    $face_data = [];
    
    foreach ($siswa_list as $siswa) {
        // Ambil foto-foto siswa
        $stmt = $pdo->prepare("
            SELECT file_path
            FROM face_photos
            WHERE siswa_id = ?
            ORDER BY created_at
        ");
        $stmt->execute([$siswa['id']]);
        $photos = $stmt->fetchAll();
        
        // Simulasi deskriptor wajah (dalam implementasi nyata, ini akan dihasilkan oleh model ML)
        $descriptors = [];
        foreach ($photos as $index => $photo) {
            // Buat deskriptor acak untuk simulasi
            $descriptor = [];
            for ($i = 0; $i < 128; $i++) {
                $descriptor[] = (mt_rand(-100, 100) / 100);
            }
            $descriptors[] = $descriptor;
            
            // Batasi jumlah deskriptor untuk efisiensi
            if ($index >= 4) break;
        }
        
        $face_data[] = [
            'id' => $siswa['id'],
            'nis' => $siswa['nis'],
            'nama' => $siswa['nama'],
            'descriptors' => $descriptors
        ];
    }
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'data' => $face_data
    ]);
    
} catch (PDOException $e) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'error' => 'Database error: ' . $e->getMessage()
    ]);
}