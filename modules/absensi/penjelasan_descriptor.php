<?php
require_once '../../config/database.php';
require_once '../../config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

$siswa_id = isset($_GET['siswa_id']) ? $_GET['siswa_id'] : '';
$kelas = isset($_GET['kelas']) ? $_GET['kelas'] : '';

// Ambil detail siswa
$siswa_detail = null;
if (!empty($siswa_id)) {
    $stmt = $pdo->prepare("SELECT id, nis, nama FROM siswa WHERE id = ?");
    $stmt->execute([$siswa_id]);
    $siswa_detail = $stmt->fetch();
}

// Ambil descriptor wajah yang sudah ada
$face_descriptors = [];
if (!empty($siswa_id)) {
    $stmt = $pdo->prepare("
        SELECT id, descriptor, created_at 
        FROM face_descriptors 
        WHERE siswa_id = ? 
        ORDER BY created_at DESC
    ");
    $stmt->execute([$siswa_id]);
    $face_descriptors = $stmt->fetchAll();
}

// Proses reset descriptor jika diminta
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['reset_descriptor'])) {
    try {
        // Hapus semua descriptor untuk siswa ini
        $stmt = $pdo->prepare("DELETE FROM face_descriptors WHERE siswa_id = ?");
        $stmt->execute([$siswa_id]);
        
        $success_message = "Semua descriptor berhasil dihapus. Silakan latih ulang model.";
        
        // Refresh data
        $stmt = $pdo->prepare("
            SELECT id, descriptor, created_at 
            FROM face_descriptors 
            WHERE siswa_id = ? 
            ORDER BY created_at DESC
        ");
        $stmt->execute([$siswa_id]);
        $face_descriptors = $stmt->fetchAll();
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
    <title>Penjelasan Descriptor - Aplikasi Guru SD</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../../assets/css/dashboard.css" rel="stylesheet">
    <style>
        body {
            padding-bottom: 70px;
        }
        
        .container {
            max-width: 1000px;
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
        
        .info-box {
            background: #e3f2fd;
            border-left: 4px solid #2196F3;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
        }
        
        .info-box h4 {
            color: #0d47a1;
            margin-top: 0;
            margin-bottom: 10px;
        }
        
        .info-box p {
            margin: 0 0 10px 0;
        }
        
        .descriptor-example {
            background: #f5f5f5;
            padding: 15px;
            border-radius: 5px;
            font-family: monospace;
            font-size: 12px;
            overflow-x: auto;
            white-space: nowrap;
            margin-bottom: 20px;
        }
        
        .comparison-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        
        .comparison-table th, .comparison-table td {
            padding: 10px;
            border: 1px solid #ddd;
            text-align: left;
        }
        
        .comparison-table th {
            background: #f5f5f5;
            font-weight: bold;
        }
        
        .comparison-table .valid {
            color: #4CAF50;
        }
        
        .comparison-table .invalid {
            color: #F44336;
        }
        
        .steps {
            margin-bottom: 20px;
        }
        
        .steps ol {
            padding-left: 20px;
        }
        
        .steps li {
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
    <div class="main-content">
        <!-- Header -->
        <div style="position: relative; margin-bottom: 30px;">
            <!-- Header Background with Wave -->
            <div style="background: linear-gradient(135deg, #2196F3 0%, #0d47a1 100%); height: 180px; border-radius: 0 0 30px 30px; position: relative; overflow: hidden;">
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
                        <i class="fas fa-info-circle" style="margin-right: 10px;"></i>Penjelasan Descriptor Wajah
                    </h1>
                    <p style="color: white; margin: 5px 0 0; font-size: 14px; opacity: 0.9;">
                        Memahami Model Pengenalan Wajah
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
            <?php if (isset($success_message)): ?>
                <div class="alert success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $success_message; ?>
                </div>
            <?php endif; ?>

            <?php if (isset($error_message)): ?>
                <div class="alert error">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php echo $error_message; ?>
                </div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-question-circle"></i> Apa itu Descriptor Wajah?</h3>
                </div>
                
                <div class="info-box">
                    <h4>Descriptor Wajah</h4>
                    <p>Descriptor wajah adalah representasi numerik dari fitur wajah seseorang. Ini adalah array dengan 128 angka yang mewakili karakteristik unik dari wajah.</p>
                </div>
                
                <h4>Contoh Descriptor Wajah yang Valid (128 angka):</h4>
                <div class="descriptor-example">
                    [0.12, -0.34, 0.56, -0.78, 0.90, -0.12, 0.34, -0.56, 0.78, -0.90, ... dan seterusnya hingga 128 angka]
                </div>
                
                <h4>Perbandingan Descriptor Valid vs Tidak Valid:</h4>
                <table class="comparison-table">
                    <tr>
                        <th>Kriteria</th>
                        <th>Descriptor Valid</th>
                        <th>Descriptor Tidak Valid</th>
                    </tr>
                    <tr>
                        <td>Panjang</td>
                        <td class="valid">128 angka</td>
                        <td class="invalid">10 angka (terlalu pendek)</td>
                    </tr>
                    <tr>
                        <td>Format</td>
                        <td class="valid">Array numerik</td>
                        <td class="invalid">Bukan array atau berisi nilai non-numerik</td>
                    </tr>
                    <tr>
                        <td>Hasil</td>
                        <td class="valid">Pengenalan wajah berfungsi</td>
                        <td class="invalid">Error saat pengenalan wajah</td>
                    </tr>
                </table>
                
                <h4>Mengapa Harus 128 Angka?</h4>
                <p>Model pengenalan wajah yang digunakan (FaceAPI.js) menghasilkan descriptor dengan panjang tetap 128 angka. Ini adalah standar yang digunakan oleh model deep learning untuk pengenalan wajah. Setiap angka mewakili fitur tertentu dari wajah.</p>
                
                <h4>Masalah dengan Descriptor Panjang 10:</h4>
                <p>Descriptor dengan panjang 10 tidak memiliki informasi yang cukup untuk pengenalan wajah yang akurat. Model membutuhkan semua 128 angka untuk membandingkan wajah dengan benar.</p>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-tools"></i> Cara Memperbaiki Descriptor Tidak Valid</h3>
                </div>
                
                <div class="steps">
                    <ol>
                        <li><strong>Hapus descriptor yang tidak valid</strong> - Descriptor dengan panjang 10 tidak dapat diperbaiki dan harus dihapus.</li>
                        <li><strong>Latih ulang model</strong> - Setelah menghapus descriptor yang tidak valid, lakukan pelatihan ulang untuk membuat descriptor baru yang valid.</li>
                        <li><strong>Verifikasi dengan pengujian</strong> - Setelah pelatihan ulang, lakukan pengujian untuk memastikan model berfungsi dengan baik.</li>
                    </ol>
                </div>
                
                <?php if ($siswa_detail): ?>
                    <h4>Status Descriptor untuk <?php echo htmlspecialchars($siswa_detail['nama']); ?>:</h4>
                    
                    <?php if (empty($face_descriptors)): ?>
                        <div style="background: #fff8e1; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                            <i class="fas fa-info-circle" style="color: #ff9800;"></i>
                            Belum ada descriptor wajah untuk siswa ini. Silakan lakukan pelatihan model.
                        </div>
                    <?php else: ?>
                        <?php
                        $valid_count = 0;
                        $invalid_count = 0;
                        foreach ($face_descriptors as $desc) {
                            $desc_array = json_decode($desc['descriptor'], true);
                            if (is_array($desc_array) && count($desc_array) === 128) {
                                $valid_count++;
                            } else {
                                $invalid_count++;
                            }
                        }
                        ?>
                        
                        <div style="background: <?php echo $invalid_count > 0 ? '#fff8e1' : '#e8f5e9'; ?>; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                            <i class="fas <?php echo $invalid_count > 0 ? 'fa-exclamation-triangle' : 'fa-check-circle'; ?>" style="color: <?php echo $invalid_count > 0 ? '#ff9800' : '#4caf50'; ?>;"></i>
                            <strong>Total descriptor:</strong> <?php echo count($face_descriptors); ?><br>
                            <strong>Descriptor valid:</strong> <?php echo $valid_count; ?><br>
                            <strong>Descriptor tidak valid:</strong> <?php echo $invalid_count; ?>
                        </div>
                        
                        <?php if ($invalid_count > 0): ?>
                            <form method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus semua descriptor? Anda perlu melakukan pelatihan ulang setelah ini.');">
                                <button type="submit" name="reset_descriptor" class="btn btn-danger">
                                    <i class="fas fa-trash"></i> Hapus Semua Descriptor & Mulai Ulang
                                </button>
                            </form>
                        <?php endif; ?>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-lightbulb"></i> Rekomendasi</h3>
                </div>
                
                <div style="background: #e8f5e9; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                    <h4 style="color: #2e7d32; margin-top: 0;">Untuk hasil terbaik:</h4>
                    <ol style="margin-bottom: 0;">
                        <li>Hapus semua descriptor yang tidak valid</li>
                        <li>Lakukan pelatihan ulang dengan pencahayaan yang baik</li>
                        <li>Ambil beberapa sampel wajah dari sudut berbeda</li>
                        <li>Pastikan wajah terlihat jelas saat pelatihan</li>
                    </ol>
                </div>
                
                <div style="display: flex; gap: 10px; margin-top: 20px;">
                    <a href="face_training.php?siswa_id=<?php echo urlencode($siswa_id); ?>&kelas=<?php echo urlencode($kelas); ?>" class="btn btn-primary">
                        <i class="fas fa-arrow-left"></i> Kembali ke Pelatihan
                    </a>
                    
                    <a href="reset_face_model.php?siswa_id=<?php echo urlencode($siswa_id); ?>&kelas=<?php echo urlencode($kelas); ?>" class="btn btn-danger">
                        <i class="fas fa-trash"></i> Reset Model
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>