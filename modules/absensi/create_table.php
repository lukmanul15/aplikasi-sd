<?php
require_once '../../config/database.php';
require_once '../../config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

// Buat tabel face_descriptors jika belum ada
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS face_descriptors (
            id INT(11) NOT NULL AUTO_INCREMENT,
            siswa_id INT(11) NOT NULL,
            descriptor TEXT NOT NULL,
            created_by INT(11) NOT NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY siswa_id (siswa_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
    
    $_SESSION['success_message'] = "Tabel face_descriptors berhasil dibuat.";
} catch (PDOException $e) {
    $_SESSION['error_message'] = "Gagal membuat tabel: " . $e->getMessage();
}

// Redirect kembali ke halaman setup
$kelas = isset($_GET['kelas']) ? $_GET['kelas'] : '';
header("Location: setup_python.php?kelas=" . urlencode($kelas));
exit();
?>