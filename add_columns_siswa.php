<?php
require_once 'config/database.php';

try {
    // Cek apakah kolom nama_ortu sudah ada
    $stmt = $pdo->query("SHOW COLUMNS FROM siswa LIKE 'nama_ortu'");
    $nama_ortu_exists = $stmt->rowCount() > 0;
    
    // Cek apakah kolom no_hp_ortu sudah ada
    $stmt = $pdo->query("SHOW COLUMNS FROM siswa LIKE 'no_hp_ortu'");
    $no_hp_ortu_exists = $stmt->rowCount() > 0;
    
    // Tambahkan kolom nama_ortu jika belum ada
    if (!$nama_ortu_exists) {
        $pdo->exec("ALTER TABLE siswa ADD COLUMN nama_ortu VARCHAR(100) DEFAULT NULL AFTER tanggal_lahir");
        echo "Kolom nama_ortu berhasil ditambahkan.<br>";
    } else {
        echo "Kolom nama_ortu sudah ada.<br>";
    }
    
    // Tambahkan kolom no_hp_ortu jika belum ada
    if (!$no_hp_ortu_exists) {
        $pdo->exec("ALTER TABLE siswa ADD COLUMN no_hp_ortu VARCHAR(20) DEFAULT NULL AFTER nama_ortu");
        echo "Kolom no_hp_ortu berhasil ditambahkan.<br>";
    } else {
        echo "Kolom no_hp_ortu sudah ada.<br>";
    }
    
    echo "<br>Proses selesai. <a href='datasiswa.php'>Kembali ke Data Siswa</a>";
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>