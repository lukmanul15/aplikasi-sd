<?php
require_once 'config/database.php';
require_once 'config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Redirect ke halaman pilih kelas
header('Location: pilih_kelas_absensi.php');
exit();
?>