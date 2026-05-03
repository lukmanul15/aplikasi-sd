<?php
require_once '../../config/database.php';
require_once '../../config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

// Filter kelas
$filter_kelas = isset($_GET['kelas']) ? $_GET['kelas'] : '';

// Redirect jika tidak ada kelas yang dipilih
if (empty($filter_kelas)) {
    header('Location: ../../pilih_kelas_absensi.php');
    exit();
}

// Cek apakah tabel face_photos sudah ada
$table_exists = false;
try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'face_photos'");
    $table_exists = $stmt->rowCount() > 0;
} catch (PDOException $e) {
    // Tabel tidak ada
}

// Jika tabel belum ada, redirect ke create_tables.php
if (!$table_exists) {
    header('Location: create_tables.php?kelas=' . urlencode($filter_kelas));
    exit();
}

// Jika tabel sudah ada, redirect ke face_dataset.php
header('Location: face_dataset.php?kelas=' . urlencode($filter_kelas));
exit();