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
$success_message = '';
$error_message = '';

// Ambil detail siswa
$siswa_detail = null;
if (!empty($siswa_id)) {
    $stmt = $pdo->prepare("SELECT id, nis, nama FROM siswa WHERE id = ?");
    $stmt->execute([$siswa_id]);
    $siswa_detail = $stmt->fetch();
}

// Proses pembuatan descriptor valid
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_descriptor'])) {
    try {
        // Buat array dengan 128 elemen acak antara -1 dan 1
        $valid_descriptor = [];
        for ($i = 0; $i < 128; $i++) {
            $valid_descriptor[] = mt_rand(-100, 100) / 100; // Nilai acak antara -1 dan 1
        }
        
        // Simpan descriptor baru
        $stmt = $pdo->prepare("
            INSERT INTO face_descriptors (siswa_id, descriptor, created_by, created_at)
            VALUES (?, ?, ?, NOW())
        ");
        $stmt->execute([$siswa_id, json_encode($valid_descriptor), $user_id]);
        
        $success_message = "Descriptor valid berhasil dibuat.";
    } catch (PDOException $e) {
        $error_message = "Error: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Descriptor Valid - Aplikasi Guru SD</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../../assets/css/dashboard.css" rel="stylesheet">
    <style>
        body {
            padding-bottom: 70px;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            padding: 25px;
            margin-bottom: 30px;
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .card-header h3 {
            margin: 0;
            color: #333;
            font-size: 18px;
            display: flex;
            align-items: center;
        }
        
        .card-header h3 i {
            margin-right: 10px;
            color: #4CAF50;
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
        }
        
        .btn-primary {
            background: #4CAF50;
            color: white;
        }
        
        .btn-primary:hover {
            background: #388E3C;
        }
        
        .btn-danger {
            background: #F44336;
            color: white;
        }
        
        .btn-danger:hover {
            background: #D32F2F;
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
        
        .descriptor-preview {
            background: #f5f5f5;
            padding: 15px;
            border-radius: 5px;
            font-family: monospace;
            font-size: 12px;
            overflow-x: auto;
            white-space: nowrap;
            margin-bottom: 20px;
            max-height: 100px;
        }
    </style>
</head>
<body>
    <div class="main-content">
        <!-- Header -->
        <div style="position: relative; margin-bottom: 30px;">
            <!-- Header Background with Wave -->
            <div style="background: linear-gradient(135deg, #4CAF50 0%, #388E3C 100%); height: 180px; border-radius: 0 0 30px 30px; position: relative; overflow: hidden;">
                <div style="position: absolute; bottom: 0; left: 0; width: 100%; height: 40px;">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320" style="position: absolute; bottom: 0;">
                        <path fill="white" fill-opacity="1" d="M0,224L48,213.3C96,203,192,181,288,181.3C384,181,480,203,576,202.7C672,203,768,181,864,181.3C960,181,1056,203,1152,202.7C1248,203,1344,181,1392,170.7L1440,160L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path>
                    </svg>
                </div>
            </div>
            
            <!-- Content Overlay -->
            <div style="position: absolute; top: 0; left: 0; width: 100%; padding: 20px; display: flex; justify-content: space-between; align-items: flex-start;">
                <div>
                    <h1 style="color: white; font-size: 28px; margin: 0; text-shadow: 1px 1px 3px rgba(0,0,0,0.2);">
                        <i class="fas fa-plus-circle" style="margin-right: 10px;"></i>Buat Descriptor Valid
                    </h1>
                    <p style="color: white; margin: 5px 0 0; font-size: 14px; opacity: 0.9;">
                        Membuat Descriptor dengan Format yang Benar
                    </p>
                </div>
                <div>
                    <a href="face_training.php?siswa_id=<?php echo urlencode($siswa_id); ?>&kelas=<?php echo urlencode($kelas); ?>" style="color: white; text-decoration: none; display: inline-flex; align-items: center; background: rgba(255,255,255,0.2); padding: 8px 15px; border-radius: 20px; font-size: 14px;">
                        <i class="fas fa-arrow-left" style="margin-right: 5px;"></i> Kembali ke Pelatihan
                    </a>
                </div>
            </div>
        </div>

        <div class="container">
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

            <?php if ($siswa_detail): ?>
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-plus-circle"></i> Buat Descriptor Valid</h3>
                    </div>
                    
                    <div style="margin-bottom: 20px;">
                        <p>Anda akan membuat descriptor valid dengan panjang 128 untuk:</p>
                        <h3><?php echo htmlspecialchars($siswa_detail['nama']); ?> (<?php echo htmlspecialchars($siswa_detail['nis']); ?>)</h3>
                    </div>
                    
                    <div style="background: #e8f5e9; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                        <h4 style="color: #2e7d32; margin-top: 0;">Informasi Descriptor:</h4>
                        <ul style="margin-bottom: 0;">
                            <li>Descriptor akan dibuat dengan 128 angka acak</li>
                            <li>Format ini akan valid untuk pengujian model</li>
                            <li>Descriptor ini hanya untuk pengujian, bukan untuk pengenalan wajah yang akurat</li>
                            <li>Untuk pengenalan wajah yang akurat, lakukan pelatihan ulang dengan wajah asli</li>
                        </ul>
                    </div>
                    
                    <h4>Contoh Descriptor Valid (128 angka):</h4>
                    <div class="descriptor-preview">
                        <?php
                        $example = [];
                        for ($i = 0; $i < 128; $i++) {
                            $example[] = mt_rand(-100, 100) / 100;
                        }
                        echo '[' . implode(', ', array_slice($example, 0, 10)) . ', ... dan 118 angka lainnya]';
                        ?>
                    </div>
                    
                    <form method="POST" onsubmit="return confirm('Apakah Anda yakin ingin membuat descriptor baru?');">
                        <div style="display: flex; gap: 10px; margin-top: 20px;">
                            <button type="submit" name="create_descriptor" class="btn btn-primary">
                                <i class="fas fa-plus-circle"></i> Buat Descriptor Valid
                            </button>
                            
                            <a href="face_training.php?siswa_id=<?php echo urlencode($siswa_id); ?>&kelas=<?php echo urlencode($kelas); ?>" class="btn btn-primary">
                                <i class="fas fa-arrow-left"></i> Kembali
                            </a>
                            
                            <a href="penjelasan_descriptor.php?siswa_id=<?php echo urlencode($siswa_id); ?>&kelas=<?php echo urlencode($kelas); ?>" class="btn btn-primary">
                                <i class="fas fa-info-circle"></i> Penjelasan
                            </a>
                        </div>
                    </form>
                </div>
            <?php else: ?>
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-exclamation-triangle"></i> Error</h3>
                    </div>
                    <div style="text-align: center; padding: 20px;">
                        <p>Siswa tidak ditemukan</p>
                        <a href="face_training.php?kelas=<?php echo urlencode($kelas); ?>" class="btn btn-primary">
                            <i class="fas fa-arrow-left"></i> Kembali ke Pelatihan
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>