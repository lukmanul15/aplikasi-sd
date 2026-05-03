<?php
require_once '../../config/database.php';
require_once '../../config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

$kelas = isset($_GET['kelas']) ? $_GET['kelas'] : '';
$success_message = '';
$error_message = '';
$detection_result = null;

// Cek apakah Python tersedia
$python_available = false;
exec('python --version 2>&1', $output, $return_code);
if ($return_code === 0) {
    $python_available = true;
}

// Proses upload gambar untuk pengujian
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['test_detection'])) {
    if (!$python_available) {
        $error_message = "Python tidak tersedia. Silakan instal Python terlebih dahulu.";
    } else if (!isset($_FILES['test_image']) || $_FILES['test_image']['error'] !== UPLOAD_ERR_OK) {
        $error_message = "Terjadi kesalahan saat upload gambar.";
    } else {
        // Buat direktori untuk menyimpan gambar pengujian jika belum ada
        $upload_dir = "../../uploads/temp/";
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        // Simpan gambar pengujian
        $file_name = uniqid() . '_' . basename($_FILES['test_image']['name']);
        $upload_path = $upload_dir . $file_name;
        
        if (move_uploaded_file($_FILES['test_image']['tmp_name'], $upload_path)) {
            // Jalankan script Python untuk deteksi wajah
            $output = [];
            $return_var = 0;
            $python_script = __DIR__ . '/python/simple_face_detector.py';
            $command = "python \"{$python_script}\" \"{$upload_path}\"";
            
            exec($command, $output, $return_var);
            
            if ($return_var === 0 && !empty($output)) {
                // Berhasil mendeteksi wajah
                $detection_result = json_decode($output[0], true);
                
                if ($detection_result && isset($detection_result['success']) && $detection_result['success']) {
                    $success_message = $detection_result['message'];
                    
                    // Tambahkan path gambar hasil deteksi
                    if (isset($detection_result['output_file'])) {
                        $detection_result['output_path'] = "../../uploads/temp/" . $detection_result['output_file'];
                    }
                } else {
                    $error_message = isset($detection_result['message']) ? $detection_result['message'] : "Gagal mendeteksi wajah.";
                }
            } else {
                // Gagal mendeteksi wajah
                $error_message = "Gagal menjalankan script deteksi wajah: " . implode("\n", $output);
            }
        } else {
            $error_message = "Gagal menyimpan gambar pengujian.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Deteksi Wajah - Aplikasi Guru SD</title>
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
        
        .btn-secondary {
            background: #f0f0f0;
            color: #333;
        }
        
        .btn-secondary:hover {
            background: #e0e0e0;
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
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #333;
        }
        
        .form-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
        }
        
        .result-container {
            margin-top: 30px;
        }
        
        .result-card {
            background: #f9f9f9;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .result-card h4 {
            margin-top: 0;
            margin-bottom: 15px;
            color: #333;
        }
        
        .result-card .result-item {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }
        
        .result-card .result-item:last-child {
            border-bottom: none;
        }
        
        .result-card .result-label {
            font-weight: 600;
            color: #555;
        }
        
        .result-card .result-value {
            color: #333;
        }
        
        .result-card .result-value.success {
            color: #4CAF50;
            font-weight: 600;
        }
        
        .result-card .result-value.error {
            color: #F44336;
            font-weight: 600;
        }
        
        .image-preview {
            margin-top: 20px;
            text-align: center;
        }
        
        .image-preview img {
            max-width: 100%;
            max-height: 400px;
            border-radius: 8px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <div class="main-content">
        <!-- Header -->
        <div style="position: relative; margin-bottom: 30px;">
            <!-- Header Background with Wave -->
            <div style="background: linear-gradient(135deg, #673AB7 0%, #512DA8 100%); height: 180px; border-radius: 0 0 30px 30px; position: relative; overflow: hidden;">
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
                        <i class="fas fa-camera" style="margin-right: 10px;"></i>Test Deteksi Wajah
                    </h1>
                    <p style="color: white; margin: 5px 0 0; font-size: 14px; opacity: 0.9;">
                        Pengujian Library face_recognition
                    </p>
                </div>
                <div>
                    <a href="setup_python.php?kelas=<?php echo urlencode($kelas); ?>" style="color: white; text-decoration: none; display: inline-flex; align-items: center; background: rgba(255,255,255,0.2); padding: 8px 15px; border-radius: 20px; font-size: 14px;">
                        <i class="fas fa-arrow-left" style="margin-right: 5px;"></i> Kembali ke Setup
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

            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-vial"></i> Test Deteksi Wajah</h3>
                </div>
                
                <?php if (!$python_available): ?>
                    <div style="background: #ffebee; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                        <p style="color: #c62828; font-weight: bold; margin-top: 0;">
                            <i class="fas fa-exclamation-triangle"></i> Python tidak tersedia
                        </p>
                        <p style="margin-bottom: 0;">
                            Silakan instal Python terlebih dahulu untuk menggunakan fitur ini.
                        </p>
                    </div>
                    
                    <a href="setup_python.php?kelas=<?php echo urlencode($kelas); ?>" class="btn btn-primary">
                        <i class="fas fa-cogs"></i> Ke Halaman Setup
                    </a>
                <?php else: ?>
                    <p>Upload gambar untuk menguji deteksi wajah menggunakan library face_recognition.</p>
                    
                    <form method="POST" enctype="multipart/form-data">
                        <div class="form-group">
                            <label for="test_image">Upload Gambar:</label>
                            <input type="file" name="test_image" id="test_image" accept="image/*" required>
                        </div>
                        
                        <button type="submit" name="test_detection" class="btn btn-primary">
                            <i class="fas fa-camera"></i> Deteksi Wajah
                        </button>
                    </form>
                    
                    <?php if ($detection_result): ?>
                        <div class="result-container">
                            <div class="result-card">
                                <h4>Hasil Deteksi</h4>
                                
                                <div class="result-item">
                                    <div class="result-label">Status:</div>
                                    <div class="result-value <?php echo $detection_result['success'] ? 'success' : 'error'; ?>">
                                        <?php echo $detection_result['success'] ? 'Berhasil' : 'Gagal'; ?>
                                    </div>
                                </div>
                                
                                <div class="result-item">
                                    <div class="result-label">Jumlah Wajah:</div>
                                    <div class="result-value">
                                        <?php echo $detection_result['face_count']; ?>
                                    </div>
                                </div>
                                
                                <?php if (isset($detection_result['descriptor_length'])): ?>
                                    <div class="result-item">
                                        <div class="result-label">Panjang Descriptor:</div>
                                        <div class="result-value <?php echo $detection_result['descriptor_length'] === 128 ? 'success' : 'error'; ?>">
                                            <?php echo $detection_result['descriptor_length']; ?>
                                            <?php if ($detection_result['descriptor_length'] === 128): ?>
                                                <i class="fas fa-check-circle" style="color: #4CAF50; margin-left: 5px;"></i>
                                            <?php else: ?>
                                                <i class="fas fa-exclamation-triangle" style="color: #F44336; margin-left: 5px;"></i>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <?php if (isset($detection_result['output_path']) && file_exists($detection_result['output_path'])): ?>
                                <div class="image-preview">
                                    <h4>Gambar Hasil Deteksi</h4>
                                    <img src="<?php echo str_replace('../../', '', $detection_result['output_path']); ?>" alt="Detected Face">
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>