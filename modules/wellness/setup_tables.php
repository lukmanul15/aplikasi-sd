<?php
require_once '../../config/database.php';
require_once '../../config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

$success_messages = [];
$error_messages = [];

// Buat tabel siswa_emosi jika belum ada
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `siswa_emosi` (
          `id` int(11) NOT NULL AUTO_INCREMENT,
          `siswa_id` int(11) NOT NULL,
          `tanggal` date NOT NULL,
          `emosi` enum('senang','sedih','marah','takut','cemas','netral') NOT NULL DEFAULT 'netral',
          `catatan` text,
          `created_by` int(11) NOT NULL,
          `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          KEY `siswa_id` (`siswa_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
    $success_messages[] = "Tabel siswa_emosi berhasil dibuat";
} catch (PDOException $e) {
    $error_messages[] = "Error membuat tabel siswa_emosi: " . $e->getMessage();
}

// Buat tabel siswa_intervensi jika belum ada
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `siswa_intervensi` (
          `id` int(11) NOT NULL AUTO_INCREMENT,
          `siswa_id` int(11) NOT NULL,
          `tanggal` date NOT NULL,
          `jenis` enum('akademik','kehadiran','emosi','perilaku') NOT NULL,
          `tingkat_risiko` enum('rendah','sedang','tinggi') NOT NULL DEFAULT 'rendah',
          `rekomendasi` text NOT NULL,
          `status` enum('baru','diproses','selesai') NOT NULL DEFAULT 'baru',
          `created_by` int(11) NOT NULL,
          `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          KEY `siswa_id` (`siswa_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
    $success_messages[] = "Tabel siswa_intervensi berhasil dibuat";
} catch (PDOException $e) {
    $error_messages[] = "Error membuat tabel siswa_intervensi: " . $e->getMessage();
}

// Buat tabel siswa_perkembangan jika belum ada
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `siswa_perkembangan` (
          `id` int(11) NOT NULL AUTO_INCREMENT,
          `siswa_id` int(11) NOT NULL,
          `periode` varchar(20) NOT NULL,
          `akademik_skor` decimal(5,2) DEFAULT NULL,
          `kehadiran_skor` decimal(5,2) DEFAULT NULL,
          `emosi_skor` decimal(5,2) DEFAULT NULL,
          `perilaku_skor` decimal(5,2) DEFAULT NULL,
          `total_skor` decimal(5,2) DEFAULT NULL,
          `narasi` text,
          `created_by` int(11) NOT NULL,
          `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          UNIQUE KEY `siswa_periode` (`siswa_id`,`periode`),
          KEY `siswa_id` (`siswa_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
    $success_messages[] = "Tabel siswa_perkembangan berhasil dibuat";
} catch (PDOException $e) {
    $error_messages[] = "Error membuat tabel siswa_perkembangan: " . $e->getMessage();
}

// Redirect ke halaman wellness dengan kelas yang dipilih
$filter_kelas = isset($_GET['kelas']) ? $_GET['kelas'] : '';
if (!empty($filter_kelas)) {
    header('Location: index.php?kelas=' . urlencode($filter_kelas));
    exit();
} else {
    header('Location: ../../pilih_kelas_wellness.php');
    exit();
}
?>