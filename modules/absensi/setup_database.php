<?php
require_once '../../config/database.php';
require_once '../../config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

$success_message = '';
$error_message = '';

try {
    // Buat tabel face_descriptors jika belum ada
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS face_descriptors (
            id INT(11) NOT NULL AUTO_INCREMENT,
            siswa_id INT(11) NOT NULL,
            descriptor TEXT NOT NULL,
            created_by INT(11) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY (siswa_id)
        )
    ");
    
    $success_message = "Tabel face_descriptors berhasil dibuat!";
} catch (PDOException $e) {
    $error_message = "Error membuat tabel: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup Database - Aplikasi Guru SD</title>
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
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        h1 {
            color: #4CAF50;
            margin-bottom: 20px;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 600;
        }
        
        .alert.success {
            background: #e8f5e8;
            color: #2e7d32;
            border: 1px solid #4caf50;
        }
        
        .alert.error {
            background: #ffebee;
            color: #c62828;
            border: 1px solid #f44336;
        }
        
        .btn {
            padding: 10px 15px;
            border-radius: 5px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            text-decoration: none;
        }
        
        .btn-primary {
            background: #4CAF50;
            color: white;
        }
        
        .btn-primary:hover {
            background: #388E3C;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1><i class="fas fa-database"></i> Setup Database</h1>
        
        <?php if (!empty($success_message)): ?>
            <div class="alert success">
                <i class="fas fa-check-circle"></i>
                <?php echo $success_message; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($error_message)): ?>
            <div class="alert error">
                <i class="fas fa-exclamation-triangle"></i>
                <?php echo $error_message; ?>
            </div>
        <?php endif; ?>
        
        <p>Tabel yang diperlukan untuk sistem pengenalan wajah telah dibuat.</p>
        
        <div style="margin-top: 20px;">
            <a href="face_training.php?kelas=<?php echo isset($_GET['kelas']) ? urlencode($_GET['kelas']) : ''; ?>" class="btn btn-primary">
                <i class="fas fa-brain"></i> Lanjut ke Pelatihan Model
            </a>
            <a href="../../absensi.php?kelas=<?php echo isset($_GET['kelas']) ? urlencode($_GET['kelas']) : ''; ?>" class="btn btn-primary" style="margin-left: 10px;">
                <i class="fas fa-arrow-left"></i> Kembali ke Absensi
            </a>
        </div>
    </div>
</body>
</html>