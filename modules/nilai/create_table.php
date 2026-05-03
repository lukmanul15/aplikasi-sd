<?php
require_once '../../config/database.php';
require_once '../../config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

try {
    // Buat tabel nilai_siswa jika belum ada
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS nilai_siswa (
            id INT(11) NOT NULL AUTO_INCREMENT,
            siswa_id INT(11) NOT NULL,
            tanggal DATE NOT NULL,
            jenis_nilai VARCHAR(20) NOT NULL,
            nilai FLOAT NOT NULL,
            materi VARCHAR(255) NOT NULL,
            keterangan TEXT,
            created_by INT(11) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        )
    ");
    
    echo "Tabel nilai_siswa berhasil dibuat!";
    echo "<br><a href='../../nilai.php'>Kembali ke halaman nilai</a>";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>