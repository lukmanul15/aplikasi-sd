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

// Buat tabel face_photos jika belum ada
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `face_photos` (
          `id` int(11) NOT NULL AUTO_INCREMENT,
          `siswa_id` int(11) NOT NULL,
          `file_path` varchar(255) NOT NULL,
          `uploaded_by` int(11) NOT NULL,
          `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          KEY `siswa_id` (`siswa_id`),
          KEY `uploaded_by` (`uploaded_by`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
    $success_messages[] = "Tabel face_photos berhasil dibuat";
} catch (PDOException $e) {
    $error_messages[] = "Error membuat tabel face_photos: " . $e->getMessage();
}

// Buat tabel face_model_training jika belum ada
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `face_model_training` (
          `id` int(11) NOT NULL AUTO_INCREMENT,
          `kelas` varchar(10) NOT NULL,
          `status` enum('processing','completed','failed') NOT NULL DEFAULT 'processing',
          `created_by` int(11) NOT NULL,
          `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
          `updated_at` timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          UNIQUE KEY `kelas` (`kelas`),
          KEY `created_by` (`created_by`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
    $success_messages[] = "Tabel face_model_training berhasil dibuat";
} catch (PDOException $e) {
    $error_messages[] = "Error membuat tabel face_model_training: " . $e->getMessage();
}

// Buat tabel face_recognition_log jika belum ada
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `face_recognition_log` (
          `id` int(11) NOT NULL AUTO_INCREMENT,
          `siswa_id` int(11) NOT NULL,
          `confidence` float NOT NULL,
          `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
          `ip_address` varchar(45) DEFAULT NULL,
          `user_agent` varchar(255) DEFAULT NULL,
          PRIMARY KEY (`id`),
          KEY `siswa_id` (`siswa_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
    $success_messages[] = "Tabel face_recognition_log berhasil dibuat";
} catch (PDOException $e) {
    $error_messages[] = "Error membuat tabel face_recognition_log: " . $e->getMessage();
}

// Buat direktori uploads/faces jika belum ada
$upload_dir = "../../uploads/faces";
if (!file_exists($upload_dir)) {
    if (mkdir($upload_dir, 0777, true)) {
        $success_messages[] = "Direktori uploads/faces berhasil dibuat";
    } else {
        $error_messages[] = "Error membuat direktori uploads/faces";
    }
}

// Filter kelas
$filter_kelas = isset($_GET['kelas']) ? $_GET['kelas'] : '';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Tabel - SD AL-BIRU</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../../assets/css/dashboard.css" rel="stylesheet">
    <style>
        body {
            padding: 20px;
            font-family: Arial, sans-serif;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        
        h1 {
            color: #4CAF50;
            margin-bottom: 20px;
        }
        
        .alert {
            padding: 10px 15px;
            margin-bottom: 10px;
            border-radius: 5px;
        }
        
        .alert.success {
            background-color: #e8f5e9;
            color: #2e7d32;
            border: 1px solid #4caf50;
        }
        
        .alert.error {
            background-color: #ffebee;
            color: #c62828;
            border: 1px solid #f44336;
        }
        
        .btn {
            display: inline-block;
            padding: 10px 15px;
            background-color: #4CAF50;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1><i class="fas fa-database"></i> Pembuatan Tabel Database</h1>
        
        <?php if (!empty($success_messages)): ?>
            <?php foreach ($success_messages as $message): ?>
                <div class="alert success">
                    <i class="fas fa-check-circle"></i> <?php echo $message; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
        
        <?php if (!empty($error_messages)): ?>
            <?php foreach ($error_messages as $message): ?>
                <div class="alert error">
                    <i class="fas fa-exclamation-triangle"></i> <?php echo $message; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
        
        <p>Proses pembuatan tabel selesai. Silakan kembali ke halaman dataset wajah.</p>
        
        <a href="face_dataset.php?kelas=<?php echo urlencode($filter_kelas); ?>" class="btn">
            <i class="fas fa-arrow-right"></i> Lanjut ke Dataset Wajah
        </a>
    </div>
</body>
</html>