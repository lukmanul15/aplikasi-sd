<?php
require_once '../../config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

// URL sumber model
$model_source = 'https://github.com/justadudewhohacks/face-api.js/tree/master/weights';
$models_path = '../../assets/models';

// Buat direktori jika belum ada
if (!file_exists($models_path)) {
    mkdir($models_path, 0777, true);
}

// Redirect ke halaman download
header('Location: ' . $model_source);
exit();