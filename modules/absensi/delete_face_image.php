<?php
require_once '../../config/database.php';
require_once '../../config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$siswa_id = isset($_GET['siswa_id']) ? $_GET['siswa_id'] : '';
$kelas = isset($_GET['kelas']) ? $_GET['kelas'] : '';
$image_name = isset($_GET['image']) ? $_GET['image'] : '';

// Validasi parameter
if (empty($siswa_id) || empty($image_name)) {
    $_SESSION['error_message'] = "Parameter tidak lengkap.";
    header("Location: python_face_recognition.php?kelas=" . urlencode($kelas) . "&siswa_id=" . urlencode($siswa_id));
    exit();
}

// Validasi nama file untuk keamanan
if (!preg_match('/^[a-zA-Z0-9_]+\.[a-zA-Z0-9]+$/', $image_name)) {
    $_SESSION['error_message'] = "Nama file tidak valid.";
    header("Location: python_face_recognition.php?kelas=" . urlencode($kelas) . "&siswa_id=" . urlencode($siswa_id));
    exit();
}

// Path gambar
$image_path = "../../uploads/faces/{$siswa_id}/{$image_name}";

// Cek apakah file ada
if (!file_exists($image_path)) {
    $_SESSION['error_message'] = "File tidak ditemukan.";
    header("Location: python_face_recognition.php?kelas=" . urlencode($kelas) . "&siswa_id=" . urlencode($siswa_id));
    exit();
}

// Hapus file
if (unlink($image_path)) {
    // Hapus juga descriptor dari database berdasarkan nama file
    // Ini opsional, tergantung apakah Anda menyimpan nama file di database
    
    $_SESSION['success_message'] = "Gambar wajah berhasil dihapus.";
} else {
    $_SESSION['error_message'] = "Gagal menghapus gambar wajah.";
}

// Redirect kembali
header("Location: python_face_recognition.php?kelas=" . urlencode($kelas) . "&siswa_id=" . urlencode($siswa_id));
exit();
?>