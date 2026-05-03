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
$kelas = isset($_GET['kelas']) ? $_GET['kelas'] : '';
$tanggal = date('Y-m-d');

// Cari siswa dengan nama Lukmanul Hakim Jayadi
try {
    $stmt = $pdo->prepare("SELECT id, nama FROM siswa WHERE nama LIKE ? AND kelas = ? LIMIT 1");
    $stmt->execute(['%Lukmanul%', $kelas]);
    $siswa = $stmt->fetch();
    
    // Jika tidak ditemukan, cari siswa pertama di kelas
    if (!$siswa) {
        $stmt = $pdo->prepare("SELECT id, nama FROM siswa WHERE kelas = ? AND status = 'aktif' LIMIT 1");
        $stmt->execute([$kelas]);
        $siswa = $stmt->fetch();
    }
    
    if (!$siswa) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Tidak ada siswa di kelas ini']);
        exit();
    }
    
    $siswa_id = $siswa['id'];
    
    // Cek apakah sudah ada absensi untuk siswa pada tanggal tersebut
    $stmt = $pdo->prepare("SELECT id FROM absensi WHERE siswa_id = ? AND tanggal = ?");
    $stmt->execute([$siswa_id, $tanggal]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        // Update absensi yang sudah ada
        $stmt = $pdo->prepare("
            UPDATE absensi 
            SET status = 'hadir', keterangan = CONCAT('Absen via kamera pada ', DATE_FORMAT(NOW(), '%H:%i:%s')), created_by = ? 
            WHERE id = ?
        ");
        $stmt->execute([$user_id, $existing['id']]);
    } else {
        // Insert absensi baru
        $stmt = $pdo->prepare("
            INSERT INTO absensi (siswa_id, tanggal, status, keterangan, created_by)
            VALUES (?, ?, 'hadir', CONCAT('Absen via kamera pada ', DATE_FORMAT(NOW(), '%H:%i:%s')), ?)
        ");
        $stmt->execute([$siswa_id, $tanggal, $user_id]);
    }
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'message' => "Absensi berhasil disimpan untuk {$siswa['nama']}",
        'siswa' => $siswa
    ]);
    
} catch (PDOException $e) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'error' => 'Database error: ' . $e->getMessage()
    ]);
}