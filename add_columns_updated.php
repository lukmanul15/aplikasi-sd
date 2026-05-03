<?php
require_once 'config/database.php';

try {
    // Cek apakah kolom updated_by sudah ada
    $stmt = $pdo->query("SHOW COLUMNS FROM siswa LIKE 'updated_by'");
    $updated_by_exists = $stmt->rowCount() > 0;
    
    // Tambahkan kolom updated_by jika belum ada
    if (!$updated_by_exists) {
        $pdo->exec("ALTER TABLE siswa ADD COLUMN updated_by INT DEFAULT NULL");
        echo "Kolom updated_by berhasil ditambahkan.<br>";
    } else {
        echo "Kolom updated_by sudah ada.<br>";
    }
    
    // Cek apakah kolom updated_at sudah ada
    $stmt = $pdo->query("SHOW COLUMNS FROM siswa LIKE 'updated_at'");
    $updated_at_exists = $stmt->rowCount() > 0;
    
    // Tambahkan kolom updated_at jika belum ada
    if (!$updated_at_exists) {
        $pdo->exec("ALTER TABLE siswa ADD COLUMN updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
        echo "Kolom updated_at berhasil ditambahkan.<br>";
    } else {
        echo "Kolom updated_at sudah ada.<br>";
    }
    
    // Cek apakah kolom created_by sudah ada
    $stmt = $pdo->query("SHOW COLUMNS FROM siswa LIKE 'created_by'");
    $created_by_exists = $stmt->rowCount() > 0;
    
    // Tambahkan kolom created_by jika belum ada
    if (!$created_by_exists) {
        $pdo->exec("ALTER TABLE siswa ADD COLUMN created_by INT DEFAULT NULL");
        echo "Kolom created_by berhasil ditambahkan.<br>";
    } else {
        echo "Kolom created_by sudah ada.<br>";
    }
    
    echo "<br>Proses selesai. <a href='datasiswa.php'>Kembali ke Data Siswa</a>";
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>