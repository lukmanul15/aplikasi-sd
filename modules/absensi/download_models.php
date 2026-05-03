<?php
require_once '../../config/database.php';
require_once '../../config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

// Buat direktori models jika belum ada
$models_dir = "../../assets/models";
if (!file_exists($models_dir)) {
    mkdir($models_dir, 0777, true);
}

// URL model face-api.js
$model_urls = [
    'https://github.com/justadudewhohacks/face-api.js/raw/master/weights/ssd_mobilenetv1_model-weights_manifest.json',
    'https://github.com/justadudewhohacks/face-api.js/raw/master/weights/ssd_mobilenetv1_model-shard1',
    'https://github.com/justadudewhohacks/face-api.js/raw/master/weights/ssd_mobilenetv1_model-shard2',
    'https://github.com/justadudewhohacks/face-api.js/raw/master/weights/face_landmark_68_model-weights_manifest.json',
    'https://github.com/justadudewhohacks/face-api.js/raw/master/weights/face_landmark_68_model-shard1',
    'https://github.com/justadudewhohacks/face-api.js/raw/master/weights/face_recognition_model-weights_manifest.json',
    'https://github.com/justadudewhohacks/face-api.js/raw/master/weights/face_recognition_model-shard1',
    'https://github.com/justadudewhohacks/face-api.js/raw/master/weights/face_recognition_model-shard2',
];

$success_messages = [];
$error_messages = [];

// Download model
foreach ($model_urls as $url) {
    $filename = basename($url);
    $target_file = $models_dir . '/' . $filename;
    
    // Skip jika file sudah ada
    if (file_exists($target_file)) {
        $success_messages[] = "File $filename sudah ada";
        continue;
    }
    
    // Download file
    $file_content = @file_get_contents($url);
    if ($file_content === false) {
        $error_messages[] = "Gagal mengunduh $filename";
        continue;
    }
    
    // Simpan file
    if (file_put_contents($target_file, $file_content) === false) {
        $error_messages[] = "Gagal menyimpan $filename";
        continue;
    }
    
    $success_messages[] = "Berhasil mengunduh $filename";
}

// Filter kelas
$filter_kelas = isset($_GET['kelas']) ? $_GET['kelas'] : '';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Download Model - SD AL-BIRU</title>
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
        <h1><i class="fas fa-download"></i> Download Model</h1>
        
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
        
        <p>Proses download model selesai. Silakan kembali ke halaman absensi.</p>
        
        <a href="../../absensi.php?kelas=<?php echo urlencode($filter_kelas); ?>" class="btn">
            <i class="fas fa-arrow-left"></i> Kembali ke Absensi
        </a>
    </div>
</body>
</html>