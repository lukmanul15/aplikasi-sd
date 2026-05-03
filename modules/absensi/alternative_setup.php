<?php
require_once '../../config/database.php';
require_once '../../config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

$kelas = isset($_GET['kelas']) ? $_GET['kelas'] : '';
$success_messages = [];
$error_messages = [];

// Buat direktori uploads jika belum ada
$uploads_dir = "../../uploads";
if (!file_exists($uploads_dir)) {
    if (mkdir($uploads_dir, 0777, true)) {
        $success_messages[] = "Direktori uploads berhasil dibuat.";
    } else {
        $error_messages[] = "Gagal membuat direktori uploads.";
    }
}

// Buat direktori faces jika belum ada
$faces_dir = "{$uploads_dir}/faces";
if (!file_exists($faces_dir)) {
    if (mkdir($faces_dir, 0777, true)) {
        $success_messages[] = "Direktori faces berhasil dibuat.";
    } else {
        $error_messages[] = "Gagal membuat direktori faces.";
    }
}

// Buat direktori temp jika belum ada
$temp_dir = "{$uploads_dir}/temp";
if (!file_exists($temp_dir)) {
    if (mkdir($temp_dir, 0777, true)) {
        $success_messages[] = "Direktori temp berhasil dibuat.";
    } else {
        $error_messages[] = "Gagal membuat direktori temp.";
    }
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
    
    $success_messages[] = "Tabel face_descriptors berhasil dibuat.";
} catch (PDOException $e) {
    $error_messages[] = "Gagal membuat tabel: " . $e->getMessage();
}

// Simpan pesan ke session
if (!empty($success_messages)) {
    $_SESSION['success_message'] = implode("<br>", $success_messages);
}

if (!empty($error_messages)) {
    $_SESSION['error_message'] = implode("<br>", $error_messages);
}

// Redirect kembali ke halaman setup
header("Location: setup_python.php?kelas=" . urlencode($kelas));
exit();
?>