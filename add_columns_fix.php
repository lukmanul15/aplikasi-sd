<?php
require_once 'config/database.php';

try {
    // Cek struktur tabel siswa
    $stmt = $pdo->query("DESCRIBE siswa");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Tambahkan kolom nama_ortu jika belum ada
    if (!in_array('nama_ortu', $columns)) {
        $pdo->exec("ALTER TABLE siswa ADD COLUMN nama_ortu VARCHAR(100) NULL DEFAULT NULL AFTER tanggal_lahir");
        echo "Kolom nama_ortu berhasil ditambahkan.<br>";
    } else {
        echo "Kolom nama_ortu sudah ada.<br>";
    }
    
    // Tambahkan kolom no_hp_ortu jika belum ada
    if (!in_array('no_hp_ortu', $columns)) {
        $pdo->exec("ALTER TABLE siswa ADD COLUMN no_hp_ortu VARCHAR(20) NULL DEFAULT NULL AFTER nama_ortu");
        echo "Kolom no_hp_ortu berhasil ditambahkan.<br>";
    } else {
        echo "Kolom no_hp_ortu sudah ada.<br>";
    }
    
    // Pastikan kolom nama_ortu dan no_hp_ortu memiliki nilai default NULL
    $pdo->exec("ALTER TABLE siswa MODIFY COLUMN nama_ortu VARCHAR(100) NULL DEFAULT NULL");
    $pdo->exec("ALTER TABLE siswa MODIFY COLUMN no_hp_ortu VARCHAR(20) NULL DEFAULT NULL");
    echo "Kolom nama_ortu dan no_hp_ortu telah diatur dengan nilai default NULL.<br>";
    
    echo "<br>Proses selesai. <a href='datasiswa.php'>Kembali ke Data Siswa</a>";
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>