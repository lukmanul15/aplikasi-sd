<?php
require_once '../../config/database.php';
require_once '../../config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$kelas = isset($_GET['kelas']) ? $_GET['kelas'] : '';
$siswa_id = isset($_GET['siswa_id']) ? $_GET['siswa_id'] : '';
$success_message = '';
$error_message = '';

// Ambil daftar siswa berdasarkan kelas
$siswa_list = [];
if (!empty($kelas)) {
    $stmt = $pdo->prepare("SELECT id, nis, nama FROM siswa WHERE kelas = ? AND status = 'aktif' ORDER BY nama");
    $stmt->execute([$kelas]);
    $siswa_list = $stmt->fetchAll();
}

// Ambil detail siswa jika ada siswa_id
$siswa_detail = null;
if (!empty($siswa_id)) {
    $stmt = $pdo->prepare("SELECT id, nis, nama FROM siswa WHERE id = ?");
    $stmt->execute([$siswa_id]);
    $siswa_detail = $stmt->fetch();
}

// Cek apakah tabel face_descriptors sudah ada
$table_exists = false;
try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'face_descriptors'");
    $table_exists = $stmt->rowCount() > 0;
} catch (PDOException $e) {
    // Tabel tidak ada
}

// Jika tabel belum ada, redirect ke setup_database.php
if (!$table_exists) {
    header('Location: setup_database.php?kelas=' . urlencode($kelas));
    exit();
}

// Proses penyimpanan deskriptor wajah
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_descriptor'])) {
    $siswa_id = $_POST['siswa_id'];
    $descriptor = $_POST['descriptor'];
    
    if (empty($siswa_id) || empty($descriptor)) {
        $error_message = "Data tidak lengkap";
    } else {
        try {
            // Simpan deskriptor wajah ke database
            $stmt = $pdo->prepare("
                INSERT INTO face_descriptors (siswa_id, descriptor, created_by, created_at)
                VALUES (?, ?, ?, NOW())
            ");
            $stmt->execute([$siswa_id, $descriptor, $user_id]);
            
            $success_message = "Deskriptor wajah berhasil disimpan!";
        } catch (PDOException $e) {
            $error_message = "Error: " . $e->getMessage();
        }
    }
}

// Ambil deskriptor wajah yang sudah ada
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
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pelatihan Model Wajah - Aplikasi Guru SD</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../../assets/css/dashboard.css" rel="stylesheet">
    <link href="../../assets/css/camera.css" rel="stylesheet">
    <style>
        body {
            padding-bottom: 70px;
        }
        
        .container {
            max-width: 1200px;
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
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #333;
        }
        
        .form-group select, .form-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
        }
        
        #canvas {
            display: none;
        }
        
        .descriptor-list {
            margin-top: 20px;
        }
        
        .descriptor-item {
            background: #f9f9f9;
            border-radius: 8px;
            padding: 10px;
            margin-bottom: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .descriptor-item .date {
            font-size: 14px;
            color: #666;
        }
        
        .descriptor-item .delete-btn {
            background: #ff5252;
            color: white;
            border: none;
            border-radius: 4px;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }
        
        .progress-container {
            width: 100%;
            background-color: #f1f1f1;
            border-radius: 5px;
            margin: 10px 0;
        }
        
        .progress-bar {
            height: 20px;
            background-color: #4CAF50;
            border-radius: 5px;
            width: 0%;
            transition: width 0.3s;
            text-align: center;
            line-height: 20px;
            color: white;
        }
        
        .face-preview {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 15px;
        }
        
        .face-preview-item {
            width: 100px;
            height: 100px;
            border-radius: 8px;
            overflow: hidden;
            border: 2px solid #4CAF50;
            position: relative;
        }
        
        .face-preview-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .face-preview-item .remove-btn {
            position: absolute;
            top: 2px;
            right: 2px;
            background: rgba(244, 67, 54, 0.8);
            color: white;
            border: none;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 12px;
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
                        <i class="fas fa-brain" style="margin-right: 10px;"></i>Pelatihan Model Wajah
                    </h1>
                    <p style="color: white; margin: 5px 0 0; font-size: 14px; opacity: 0.9;">
                        Kelas <?php echo htmlspecialchars($kelas); ?> - SD AL-BIRU
                    </p>
                </div>
                <div>
                    <a href="debug_descriptors.php?siswa_id=<?php echo urlencode($siswa_id); ?>&kelas=<?php echo urlencode($kelas); ?>" style="color: white; text-decoration: none; display: inline-flex; align-items: center; background: rgba(255,255,255,0.2); padding: 8px 15px; border-radius: 20px; font-size: 14px; margin-right: 10px;">
                        <i class="fas fa-bug" style="margin-right: 5px;"></i> Debug Descriptor
                    </a>
                    <a href="fix_descriptors.php" style="color: white; text-decoration: none; display: inline-flex; align-items: center; background: rgba(255,255,255,0.2); padding: 8px 15px; border-radius: 20px; font-size: 14px; margin-right: 10px;">
                        <i class="fas fa-tools" style="margin-right: 5px;"></i> Perbaiki Model
                    </a>
                    <a href="../../absensi.php?kelas=<?php echo urlencode($kelas); ?>" style="color: white; text-decoration: none; display: inline-flex; align-items: center; background: rgba(255,255,255,0.2); padding: 8px 15px; border-radius: 20px; font-size: 14px;">
                        <i class="fas fa-arrow-left" style="margin-right: 5px;"></i> Kembali ke Absensi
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

            <!-- Pilih Siswa -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-user"></i> Pilih Siswa</h3>
                </div>
                <form method="GET">
                    <input type="hidden" name="kelas" value="<?php echo htmlspecialchars($kelas); ?>">
                    <div class="form-group">
                        <label for="siswa_id">Siswa:</label>
                        <select name="siswa_id" id="siswa_id" onchange="this.form.submit()">
                            <option value="">-- Pilih Siswa --</option>
                            <?php foreach ($siswa_list as $siswa): ?>
                                <option value="<?php echo $siswa['id']; ?>" <?php echo ($siswa_id == $siswa['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($siswa['nama']); ?> (<?php echo htmlspecialchars($siswa['nis']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </form>
            </div>

            <?php if ($siswa_detail): ?>
                <!-- Pelatihan Model Wajah -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-camera"></i> Pelatihan Model Wajah: <?php echo htmlspecialchars($siswa_detail['nama']); ?></h3>
                    </div>
                    
                    <div class="camera-container">
                        <video id="video" autoplay playsinline></video>
                        <canvas id="canvas" width="640" height="480"></canvas>
                    </div>
                    
                    <div class="progress-container">
                        <div id="progressBar" class="progress-bar">0%</div>
                    </div>
                    
                    <div id="statusText" style="text-align: center; margin: 10px 0; font-weight: bold;">
                        Siap untuk memulai pelatihan
                    </div>
                    
                    <div class="camera-controls">
                        <button id="startTraining" class="btn btn-primary">
                            <i class="fas fa-play"></i> Mulai Pelatihan
                        </button>
                        <button id="stopTraining" class="btn btn-danger" disabled>
                            <i class="fas fa-stop"></i> Hentikan
                        </button>
                        <button id="saveModel" class="btn btn-primary" disabled>
                            <i class="fas fa-save"></i> Simpan Model
                        </button>
                    </div>
                    
                    <div class="face-preview" id="facePreview">
                        <!-- Face previews will be added here -->
                    </div>
                    
                    <form id="descriptorForm" method="POST">
                        <input type="hidden" name="siswa_id" value="<?php echo $siswa_detail['id']; ?>">
                        <input type="hidden" name="descriptor" id="descriptorData">
                        <input type="hidden" name="save_descriptor" value="1">
                    </form>
                </div>

                <!-- Deskriptor Wajah yang Tersimpan -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-list"></i> Deskriptor Wajah Tersimpan: <?php echo htmlspecialchars($siswa_detail['nama']); ?></h3>
                        <a href="reset_face_model.php?siswa_id=<?php echo urlencode($siswa_id); ?>&kelas=<?php echo urlencode($kelas); ?>" class="btn btn-danger" style="font-size: 12px; padding: 5px 10px;">
                            <i class="fas fa-trash-alt"></i> Reset Model
                        </a>
                    </div>
                    
                    <?php if (empty($face_descriptors)): ?>
                        <div style="text-align: center; padding: 20px;">
                            <i class="fas fa-info-circle" style="font-size: 48px; color: #ccc; margin-bottom: 10px;"></i>
                            <p>Belum ada deskriptor wajah untuk siswa ini</p>
                        </div>
                    <?php else: ?>
                        <?php
                        // Hitung jumlah descriptor valid dan tidak valid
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
                        $total_count = count($face_descriptors);
                        $status_color = ($invalid_count > 0) ? '#ff9800' : '#4caf50';
                        $status_text = ($invalid_count > 0) ? 'Perlu Perhatian' : 'Baik';
                        ?>
                        <div style="margin-bottom: 15px; padding: 10px; background: <?php echo ($invalid_count > 0) ? '#fff8e1' : '#e8f5e9'; ?>; border-radius: 5px; border-left: 4px solid <?php echo $status_color; ?>;">
                            <div style="display: flex; align-items: center;">
                                <i class="fas <?php echo ($invalid_count > 0) ? 'fa-exclamation-triangle' : 'fa-info-circle'; ?>" style="color: <?php echo $status_color; ?>; margin-right: 10px; font-size: 20px;"></i>
                                <div>
                                    <div style="font-weight: bold; color: <?php echo ($invalid_count > 0) ? '#f57c00' : '#2e7d32'; ?>;">Informasi Model</div>
                                    <div>Total deskriptor: <?php echo $total_count; ?></div>
                                    <div>Deskriptor valid: <?php echo $valid_count; ?></div>
                                    <?php if ($invalid_count > 0): ?>
                                        <div style="color: #f57c00;">Deskriptor tidak valid: <?php echo $invalid_count; ?> 
                                            <a href="#" onclick="highlightInvalidDescriptors()" style="color: #f57c00; text-decoration: underline;">Lihat</a>
                                            <a href="penjelasan_descriptor.php?siswa_id=<?php echo $siswa_id; ?>&kelas=<?php echo $kelas; ?>" style="color: #2196F3; text-decoration: underline; margin-left: 10px;">Penjelasan</a>
                                            <a href="create_valid_descriptor.php?siswa_id=<?php echo $siswa_id; ?>&kelas=<?php echo $kelas; ?>" style="color: #4CAF50; text-decoration: underline; margin-left: 10px;">Buat Valid</a>
                                            <a href="check_descriptor_length.php?siswa_id=<?php echo $siswa_id; ?>&kelas=<?php echo $kelas; ?>" style="color: #9C27B0; text-decoration: underline; margin-left: 10px;">Cek Panjang</a>
                                        </div>
                                    <?php endif; ?>
                                    <div style="margin-top: 5px;">Status: <span style="font-weight: bold; color: <?php echo $status_color; ?>"><?php echo $status_text; ?></span></div>
                                </div>
                            </div>
                        </div>
                        
                        <script>
                            function highlightInvalidDescriptors() {
                                const invalidItems = document.querySelectorAll('.descriptor-item[style*="border-left: 4px solid #F44336"]');
                                invalidItems.forEach(item => {
                                    item.style.backgroundColor = '#ffebee';
                                    setTimeout(() => {
                                        item.style.backgroundColor = '';
                                    }, 2000);
                                });
                                return false;
                            }
                        </script>
                        <div class="descriptor-list">
                            <?php foreach ($face_descriptors as $index => $descriptor): ?>
                                <?php 
                                $descriptor_str = $descriptor['descriptor'];
                                $descriptor_array = json_decode($descriptor_str, true);
                                $is_valid = is_array($descriptor_array) && count($descriptor_array) === 128;
                                ?>
                                <div class="descriptor-item" style="border-left: 4px solid <?php echo $is_valid ? '#4CAF50' : '#F44336'; ?>;">
                                    <div>
                                        <strong>Deskriptor #<?php echo $index + 1; ?></strong>
                                        <div class="date"><?php echo date('d/m/Y H:i', strtotime($descriptor['created_at'])); ?></div>
                                        <?php if (!$is_valid): ?>
                                            <div style="color: #F44336; font-size: 12px; margin-top: 5px;">
                                                <i class="fas fa-exclamation-triangle"></i> 
                                                Tidak valid (<?php echo is_array($descriptor_array) ? count($descriptor_array) : 'format error'; ?> elemen)
                                                <a href="fix_invalid_descriptor.php?id=<?php echo $descriptor['id']; ?>&siswa_id=<?php echo $siswa_id; ?>&kelas=<?php echo $kelas; ?>" style="color: #F44336; text-decoration: underline;">Perbaiki</a>
                                                <a href="penjelasan_descriptor.php?siswa_id=<?php echo $siswa_id; ?>&kelas=<?php echo $kelas; ?>" style="color: #2196F3; text-decoration: underline; margin-left: 10px;">Penjelasan</a>
                                                <a href="create_valid_descriptor.php?siswa_id=<?php echo $siswa_id; ?>&kelas=<?php echo $kelas; ?>" style="color: #4CAF50; text-decoration: underline; margin-left: 10px;">Buat Valid</a>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <button class="delete-btn" data-id="<?php echo $descriptor['id']; ?>">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Pengujian Model -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-vial"></i> Pengujian Model</h3>
                    </div>
                    
                    <div class="camera-container">
                        <video id="testVideo" autoplay playsinline></video>
                    </div>
                    
                    <div id="testResult" style="text-align: center; margin: 15px 0; font-weight: bold;">
                        Hasil pengenalan akan ditampilkan di sini
                    </div>
                    
                    <div class="camera-controls">
                        <button id="startTest" class="btn btn-primary">
                            <i class="fas fa-play"></i> Mulai Pengujian
                        </button>
                        <button id="stopTest" class="btn btn-danger" disabled>
                            <i class="fas fa-stop"></i> Hentikan
                        </button>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Bottom Navigation -->
    <nav class="bottom-nav">
        <a href="../../index.php" class="nav-item">
            <i class="fas fa-home"></i>
            <span>Home</span>
        </a>
        <a href="../../absen.php" class="nav-item active">
            <i class="fas fa-user-check"></i>
            <span>Absensi</span>
        </a>
        <a href="../../keuangan.php" class="nav-item">
            <i class="fas fa-money-bill-wave"></i>
            <span>Keuangan</span>
        </a>
        <a href="../../nilai.php" class="nav-item">
            <i class="fas fa-chart-line"></i>
            <span>Nilai</span>
        </a>
        <a href="../../profile.php" class="nav-item">
            <i class="fas fa-user"></i>
            <span>Profile</span>
        </a>
    </nav>
    
    <style>
        .bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            width: 100%;
            background: white;
            display: flex;
            justify-content: space-around;
            padding: 10px 0;
            border-top: 1px solid #E0E0E0;
            box-shadow: 0 -2px 10px rgba(0,0,0,0.1);
            z-index: 1000;
        }
        
        .nav-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-decoration: none;
            color: #999;
            font-size: 12px;
            padding: 8px;
            transition: all 0.3s ease;
        }
        
        .nav-item.active {
            color: #4CAF50;
            background: rgba(76, 175, 80, 0.1);
            border-radius: 12px;
            transform: scale(1.05);
        }
        
        .nav-item.active i {
            color: #4CAF50;
            filter: drop-shadow(0 2px 4px rgba(76, 175, 80, 0.3));
        }
        
        .nav-item i {
            font-size: 20px;
            margin-bottom: 4px;
        }
        
        .nav-item:hover:not(.active) {
            color: #81C784;
        }
    </style>
    
    <!-- Face API JS -->
    <script src="https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/dist/face-api.min.js"></script>
    <script src="../../assets/js/face-descriptor-validator.js"></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Elements
            const video = document.getElementById('video');
            const canvas = document.getElementById('canvas');
            const testVideo = document.getElementById('testVideo');
            const startTrainingBtn = document.getElementById('startTraining');
            const stopTrainingBtn = document.getElementById('stopTraining');
            const saveModelBtn = document.getElementById('saveModel');
            const startTestBtn = document.getElementById('startTest');
            const stopTestBtn = document.getElementById('stopTest');
            const progressBar = document.getElementById('progressBar');
            const statusText = document.getElementById('statusText');
            const facePreview = document.getElementById('facePreview');
            const testResult = document.getElementById('testResult');
            const descriptorForm = document.getElementById('descriptorForm');
            const descriptorData = document.getElementById('descriptorData');
            
            // Variables
            let trainingStream = null;
            let testStream = null;
            let faceDetector = null;
            let faceMatcher = null;
            let trainingInterval = null;
            let testInterval = null;
            let capturedFaces = [];
            let isModelLoaded = false;
            let isTraining = false;
            let isTestRunning = false;
            const TOTAL_SAMPLES = 128; // Number of face samples to collect - setiap sampel menghasilkan descriptor dengan 128 angka
            const MODEL_PATH = '../../assets/models';
            
            // Initialize face-api.js
            async function initFaceAPI() {
                try {
                    statusText.textContent = "Memuat model pengenalan wajah...";
                    
                    await Promise.all([
                        faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_PATH),
                        faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_PATH),
                        faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_PATH),
                        faceapi.nets.faceExpressionNet.loadFromUri(MODEL_PATH)
                    ]);
                    
                    faceDetector = new faceapi.TinyFaceDetectorOptions({ 
                        inputSize: 512, 
                        scoreThreshold: 0.5 
                    });
                    
                    isModelLoaded = true;
                    statusText.textContent = "Model berhasil dimuat. Siap untuk pelatihan.";
                    
                    // Load existing descriptors if available
                    await loadExistingDescriptors();
                    
                    return true;
                } catch (error) {
                    console.error('Error initializing face-api:', error);
                    statusText.innerHTML = "Error: Gagal memuat model pengenalan wajah.<br>Silakan buka <a href='../../download_face_models.php' style='color: #4CAF50; font-weight: bold;'>download_face_models.php</a> terlebih dahulu.";
                    return false;
                }
            }
            
            // Load existing descriptors from database
            async function loadExistingDescriptors() {
                const siswaId = <?php echo json_encode($siswa_id); ?>;
                if (!siswaId) return;
                
                try {
                    const descriptors = <?php echo json_encode(array_column($face_descriptors, 'descriptor')); ?>;
                    const descriptorIds = <?php echo json_encode(array_column($face_descriptors, 'id')); ?>;
                    
                    if (descriptors && descriptors.length > 0) {
                        const labeledDescriptors = [];
                        const validDescriptors = [];
                        const invalidDescriptorIds = [];
                        
                        for (let i = 0; i < descriptors.length; i++) {
                            const descriptorStr = descriptors[i];
                            const descriptorId = descriptorIds[i];
                            
                            try {
                                const descriptorArray = JSON.parse(descriptorStr);
                                
                                // Validasi panjang descriptor
                                if (!Array.isArray(descriptorArray) || descriptorArray.length !== 128) {
                                    console.warn(`Descriptor ${descriptorId} length mismatch:`, Array.isArray(descriptorArray) ? descriptorArray.length : 'not an array');
                                    invalidDescriptorIds.push(descriptorId);
                                    continue;
                                }
                                
                                // Validasi nilai dalam descriptor
                                let hasInvalidValues = false;
                                for (const val of descriptorArray) {
                                    if (typeof val !== 'number' || isNaN(val)) {
                                        hasInvalidValues = true;
                                        break;
                                    }
                                }
                                
                                if (hasInvalidValues) {
                                    console.warn(`Descriptor ${descriptorId} has invalid values`);
                                    invalidDescriptorIds.push(descriptorId);
                                    continue;
                                }
                                
                                const descriptor = Float32Array.from(descriptorArray);
                                
                                // Validasi descriptor dengan utility
                                if (FaceDescriptorValidator.isValid(descriptor)) {
                                    validDescriptors.push(descriptor);
                                } else {
                                    console.warn(`Descriptor ${descriptorId} is invalid according to validator`);
                                    invalidDescriptorIds.push(descriptorId);
                                }
                            } catch (e) {
                                console.error(`Error parsing descriptor ${descriptorId}:`, e);
                                invalidDescriptorIds.push(descriptorId);
                            }
                        }
                        
                        // Log hasil validasi
                        console.log(`Total descriptors: ${descriptors.length}`);
                        console.log(`Valid descriptors: ${validDescriptors.length}`);
                        console.log(`Invalid descriptors: ${invalidDescriptorIds.length}`);
                        
                        if (validDescriptors.length > 0) {
                            labeledDescriptors.push(
                                new faceapi.LabeledFaceDescriptors(siswaId.toString(), validDescriptors)
                            );
                            
                            try {
                                // Gunakan safe matcher untuk menghindari error
                                faceMatcher = FaceDescriptorValidator.createSafeMatcher(labeledDescriptors, 0.6);
                                console.log('Face matcher created successfully with', validDescriptors.length, 'descriptors');
                                
                                // Lakukan test sederhana untuk memastikan faceMatcher berfungsi
                                if (validDescriptors.length > 0) {
                                    const testResult = faceMatcher.findBestMatch(validDescriptors[0]);
                                    console.log('Test match result:', testResult);
                                }
                                
                                // Tampilkan pesan jika ada descriptor tidak valid
                                if (invalidDescriptorIds.length > 0) {
                                    console.warn('Some descriptors were skipped due to validation errors');
                                    
                                    // Tambahkan pesan ke UI jika ada descriptor tidak valid
                                    const statusText = document.getElementById('statusText');
                                    if (statusText) {
                                        statusText.innerHTML += `<div style="color: #ff9800; margin-top: 10px;">
                                            <i class="fas fa-exclamation-triangle"></i> 
                                            ${invalidDescriptorIds.length} descriptor tidak valid ditemukan dan dilewati.
                                        </div>`;
                                    }
                                }
                            } catch (matcherError) {
                                console.error('Error creating face matcher:', matcherError);
                                // Reset faceMatcher jika terjadi error
                                faceMatcher = null;
                            }
                        } else {
                            console.warn('No valid descriptors found');
                            faceMatcher = null;
                            
                            // Tampilkan pesan jika tidak ada descriptor valid
                            const statusText = document.getElementById('statusText');
                            if (statusText) {
                                statusText.innerHTML += `<div style="color: #F44336; margin-top: 10px;">
                                    <i class="fas fa-exclamation-circle"></i> 
                                    Tidak ada descriptor valid yang dapat digunakan. Silakan latih ulang model.
                                </div>`;
                            }
                        }
                    } else {
                        console.warn('No descriptors available');
                        faceMatcher = null;
                    }
                } catch (error) {
                    console.error('Error loading existing descriptors:', error);
                    faceMatcher = null;
                }
            }
            
            // Start camera for training
            async function startTrainingCamera() {
                try {
                    trainingStream = await navigator.mediaDevices.getUserMedia({ 
                        video: { 
                            width: { ideal: 640 },
                            height: { ideal: 480 },
                            facingMode: "user"
                        } 
                    });
                    
                    video.srcObject = trainingStream;
                    return true;
                } catch (error) {
                    console.error('Error accessing camera:', error);
                    statusText.textContent = "Error: Tidak dapat mengakses kamera.";
                    return false;
                }
            }
            
            // Start camera for testing
            async function startTestCamera() {
                try {
                    testStream = await navigator.mediaDevices.getUserMedia({ 
                        video: { 
                            width: { ideal: 640 },
                            height: { ideal: 480 },
                            facingMode: "user"
                        } 
                    });
                    
                    testVideo.srcObject = testStream;
                    return true;
                } catch (error) {
                    console.error('Error accessing camera:', error);
                    testResult.textContent = "Error: Tidak dapat mengakses kamera.";
                    return false;
                }
            }
            
            // Stop training camera
            function stopTrainingCamera() {
                if (trainingStream) {
                    trainingStream.getTracks().forEach(track => track.stop());
                    video.srcObject = null;
                    trainingStream = null;
                }
                
                if (trainingInterval) {
                    clearInterval(trainingInterval);
                    trainingInterval = null;
                }
                
                isTraining = false;
            }
            
            // Stop test camera
            function stopTestCamera() {
                if (testStream) {
                    testStream.getTracks().forEach(track => track.stop());
                    testVideo.srcObject = null;
                    testStream = null;
                }
                
                if (testInterval) {
                    clearInterval(testInterval);
                    testInterval = null;
                }
                
                isTestRunning = false;
            }
            
            // Start face training
            async function startTraining() {
                if (!isModelLoaded) {
                    await initFaceAPI();
                }
                
                if (!isModelLoaded) {
                    return;
                }
                
                const cameraStarted = await startTrainingCamera();
                if (!cameraStarted) {
                    return;
                }
                
                capturedFaces = [];
                updateProgress(0);
                statusText.textContent = "Mencari wajah...";
                facePreview.innerHTML = '';
                
                startTrainingBtn.disabled = true;
                stopTrainingBtn.disabled = false;
                saveModelBtn.disabled = true;
                
                isTraining = true;
                
                // Wait for video to be ready
                await new Promise(resolve => {
                    video.onloadedmetadata = resolve;
                });
                
                // Start capturing faces
                trainingInterval = setInterval(async () => {
                    if (!isTraining || capturedFaces.length >= TOTAL_SAMPLES) {
                        clearInterval(trainingInterval);
                        
                        if (capturedFaces.length >= TOTAL_SAMPLES) {
                            // Verifikasi bahwa setiap descriptor memiliki panjang 128
                            const validDescriptors = capturedFaces.filter(face => 
                                face.descriptor && face.descriptor.length === 128
                            );
                            
                            if (validDescriptors.length === TOTAL_SAMPLES) {
                                statusText.textContent = "Pelatihan selesai! Klik 'Simpan Model' untuk menyimpan.";
                                saveModelBtn.disabled = false;
                            } else {
                                statusText.innerHTML = `<div style="color: #F44336;">
                                    <i class="fas fa-exclamation-triangle"></i> 
                                    Beberapa descriptor tidak valid. Silakan coba lagi.
                                </div>`;
                                startTrainingBtn.disabled = false;
                                stopTrainingBtn.disabled = true;
                                capturedFaces = [];
                            }
                        }
                        
                        return;
                    }
                    
                    try {
                        // Detect face
                        const detection = await faceapi.detectSingleFace(
                            video, 
                            faceDetector
                        ).withFaceLandmarks().withFaceDescriptor();
                        
                        if (detection) {
                            // Draw face on canvas
                            const context = canvas.getContext('2d');
                            context.clearRect(0, 0, canvas.width, canvas.height);
                            context.drawImage(video, 0, 0, canvas.width, canvas.height);
                            
                            // Get face image
                            const box = detection.detection.box;
                            const faceImage = context.getImageData(
                                box.x, 
                                box.y, 
                                box.width, 
                                box.height
                            );
                            
                            // Create a temporary canvas to store the face
                            const tempCanvas = document.createElement('canvas');
                            tempCanvas.width = box.width;
                            tempCanvas.height = box.height;
                            const tempContext = tempCanvas.getContext('2d');
                            tempContext.putImageData(faceImage, 0, 0);
                            
                            // Validasi descriptor sebelum menambahkan ke captured faces
                            if (detection.descriptor && detection.descriptor.length === 128) {
                                capturedFaces.push({
                                    descriptor: detection.descriptor,
                                    imageUrl: tempCanvas.toDataURL()
                                });
                            } else {
                                console.warn('Descriptor tidak valid (panjang:', detection.descriptor ? detection.descriptor.length : 'undefined', ')');
                                // Tidak menambahkan ke captured faces jika tidak valid
                            }
                            
                            // Add face preview
                            addFacePreview(tempCanvas.toDataURL(), capturedFaces.length - 1);
                            
                            // Update progress
                            updateProgress((capturedFaces.length / TOTAL_SAMPLES) * 100);
                            statusText.textContent = `Mengambil sampel wajah: ${capturedFaces.length}/${TOTAL_SAMPLES}`;
                            
                            // Add delay to avoid capturing too quickly
                            await new Promise(resolve => setTimeout(resolve, 500));
                        }
                    } catch (error) {
                        console.error('Error capturing face:', error);
                    }
                }, 1000);
            }
            
            // Start face testing
            async function startTesting() {
                if (!isModelLoaded) {
                    await initFaceAPI();
                }
                
                if (!isModelLoaded) {
                    testResult.textContent = "Error: Model belum dimuat.";
                    return;
                }
                
                // Cek apakah ada descriptor yang tersimpan
                const descriptors = <?php echo json_encode(array_column($face_descriptors, 'descriptor')); ?>;
                if (!faceMatcher && (!descriptors || descriptors.length === 0)) {
                    testResult.textContent = "Error: Model belum dilatih.";
                    return;
                }
                
                // Jika faceMatcher belum diinisialisasi tapi ada descriptor, coba muat ulang
                if (!faceMatcher && descriptors && descriptors.length > 0) {
                    await loadExistingDescriptors();
                    if (!faceMatcher) {
                        testResult.innerHTML = `
                            <div style="color: #F44336;">Error: Gagal memuat model dari descriptor yang tersimpan.</div>
                            <div style="margin-top: 10px;">
                                <a href="debug_descriptors.php?siswa_id=<?php echo urlencode($siswa_id); ?>&kelas=<?php echo urlencode($kelas); ?>" 
                                   class="btn btn-primary" style="text-decoration: none; display: inline-block;">
                                    <i class="fas fa-bug"></i> Debug Descriptor
                                </a>
                            </div>
                        `;
                        return;
                    }
                }
                
                const cameraStarted = await startTestCamera();
                if (!cameraStarted) {
                    return;
                }
                
                startTestBtn.disabled = true;
                stopTestBtn.disabled = false;
                
                isTestRunning = true;
                
                // Wait for video to be ready
                await new Promise(resolve => {
                    testVideo.onloadedmetadata = resolve;
                });
                
                // Start face recognition
                testInterval = setInterval(async () => {
                    if (!isTestRunning) {
                        clearInterval(testInterval);
                        return;
                    }
                    
                    try {
                        // Detect face
                        const detection = await faceapi.detectSingleFace(
                            testVideo, 
                            faceDetector
                        ).withFaceLandmarks().withFaceDescriptor();
                        
                        if (detection) {
                            // Match with trained faces
                            try {
                                // Validasi descriptor sebelum matching
                                if (!FaceDescriptorValidator.isValid(detection.descriptor)) {
                                    throw new Error('Descriptor tidak valid');
                                }
                                
                                const match = faceMatcher.findBestMatch(detection.descriptor);
                                
                                if (match.label !== 'unknown') {
                                    testResult.innerHTML = `
                                        <div style="color: #4CAF50; font-size: 18px;">
                                            <i class="fas fa-check-circle"></i> Wajah dikenali!
                                        </div>
                                        <div>Siswa: <?php echo htmlspecialchars($siswa_detail ? $siswa_detail['nama'] : ''); ?></div>
                                        <div>Confidence: ${(1 - match.distance).toFixed(2) * 100}%</div>
                                    `;
                                } else {
                                    testResult.innerHTML = `
                                        <div style="color: #F44336; font-size: 18px;">
                                            <i class="fas fa-times-circle"></i> Wajah tidak dikenali
                                        </div>
                                        <div>Confidence: ${(1 - match.distance).toFixed(2) * 100}%</div>
                                    `;
                                }
                            } catch (error) {
                                console.error('Error in face recognition:', error);
                                testResult.innerHTML = `
                                    <div style="color: #F44336; font-size: 18px;">
                                        <i class="fas fa-exclamation-triangle"></i> Error pengenalan wajah
                                    </div>
                                    <div>${error.message || 'Terjadi kesalahan saat pengenalan wajah'}</div>
                                    <div style="margin-top: 10px;">
                                        <button class="btn btn-primary" onclick="location.reload()">
                                            <i class="fas fa-sync"></i> Coba Lagi
                                        </button>
                                        <a href="penjelasan_descriptor.php?siswa_id=<?php echo $siswa_id; ?>&kelas=<?php echo $kelas; ?>" class="btn btn-primary" style="margin-left: 10px;">
                                            <i class="fas fa-info-circle"></i> Penjelasan
                                        </a>
                                        <a href="create_valid_descriptor.php?siswa_id=<?php echo $siswa_id; ?>&kelas=<?php echo $kelas; ?>" class="btn btn-primary" style="margin-left: 10px;">
                                            <i class="fas fa-plus-circle"></i> Buat Valid
                                        </a>
                                    </div>
                                `;
                            }
                        } else {
                            testResult.textContent = "Tidak ada wajah terdeteksi";
                        }
                    } catch (error) {
                        console.error('Error in face recognition:', error);
                        testResult.innerHTML = `
                            <div style="color: #F44336; font-size: 18px;">
                                <i class="fas fa-exclamation-triangle"></i> Error pengenalan wajah
                            </div>
                            <div>${error.message || 'Terjadi kesalahan saat pengenalan wajah'}</div>
                            <div style="margin-top: 10px;">
                                <button class="btn btn-primary" onclick="location.reload()">
                                    <i class="fas fa-sync"></i> Coba Lagi
                                </button>
                            </div>
                        `;
                    }
                }, 500);
            }
            
            // Update progress bar
            function updateProgress(percent) {
                progressBar.style.width = percent + '%';
                progressBar.textContent = Math.round(percent) + '%';
            }
            
            // Add face preview
            function addFacePreview(imageUrl, index) {
                const previewItem = document.createElement('div');
                previewItem.className = 'face-preview-item';
                previewItem.innerHTML = `
                    <img src="${imageUrl}" alt="Face ${index + 1}">
                    <button class="remove-btn" data-index="${index}">
                        <i class="fas fa-times"></i>
                    </button>
                `;
                
                // Add remove button event
                const removeBtn = previewItem.querySelector('.remove-btn');
                removeBtn.addEventListener('click', function() {
                    const index = parseInt(this.getAttribute('data-index'));
                    capturedFaces.splice(index, 1);
                    facePreview.innerHTML = '';
                    
                    // Rebuild face preview
                    capturedFaces.forEach((face, i) => {
                        addFacePreview(face.imageUrl, i);
                    });
                    
                    // Update progress
                    updateProgress((capturedFaces.length / TOTAL_SAMPLES) * 100);
                    statusText.textContent = `Sampel wajah: ${capturedFaces.length}/${TOTAL_SAMPLES}`;
                    
                    if (capturedFaces.length < TOTAL_SAMPLES) {
                        saveModelBtn.disabled = true;
                    }
                });
                
                facePreview.appendChild(previewItem);
            }
            
            // Save model
            function saveModel() {
                if (capturedFaces.length === 0) {
                    statusText.textContent = "Error: Tidak ada wajah yang diambil.";
                    return;
                }
                
                // Validasi descriptor sebelum menyimpan
                const validDescriptors = capturedFaces.filter(face => 
                    face.descriptor && face.descriptor.length === 128
                );
                
                if (validDescriptors.length === 0) {
                    statusText.innerHTML = `<div style="color: #F44336;">
                        <i class="fas fa-exclamation-triangle"></i> 
                        Error: Tidak ada descriptor valid yang dapat disimpan.
                    </div>`;
                    return;
                }
                
                if (validDescriptors.length < capturedFaces.length) {
                    statusText.innerHTML = `<div style="color: #FF9800;">
                        <i class="fas fa-exclamation-triangle"></i> 
                        Peringatan: Hanya ${validDescriptors.length} dari ${capturedFaces.length} descriptor yang valid dan akan disimpan.
                    </div>`;
                }
                
                // Extract descriptors
                const descriptors = validDescriptors.map(face => Array.from(face.descriptor));
                
                // Pastikan setiap descriptor memiliki panjang 128
                const allValid = descriptors.every(desc => desc.length === 128);
                if (!allValid) {
                    statusText.innerHTML = `<div style="color: #F44336;">
                        <i class="fas fa-exclamation-triangle"></i> 
                        Error: Beberapa descriptor tidak memiliki panjang 128. Silakan coba lagi.
                    </div>`;
                    return;
                }
                
                // Save to form and submit
                descriptorData.value = JSON.stringify(descriptors);
                descriptorForm.submit();
            }
            
            // Event listeners
            startTrainingBtn.addEventListener('click', startTraining);
            
            stopTrainingBtn.addEventListener('click', function() {
                stopTrainingCamera();
                startTrainingBtn.disabled = false;
                stopTrainingBtn.disabled = true;
                
                if (capturedFaces.length >= TOTAL_SAMPLES) {
                    saveModelBtn.disabled = false;
                }
            });
            
            saveModelBtn.addEventListener('click', saveModel);
            
            startTestBtn.addEventListener('click', startTesting);
            
            stopTestBtn.addEventListener('click', function() {
                stopTestCamera();
                startTestBtn.disabled = false;
                stopTestBtn.disabled = true;
            });
            
            // Delete descriptor buttons
            const deleteButtons = document.querySelectorAll('.delete-btn');
            deleteButtons.forEach(button => {
                button.addEventListener('click', function() {
                    if (confirm('Apakah Anda yakin ingin menghapus deskriptor ini?')) {
                        const descriptorId = this.getAttribute('data-id');
                        window.location.href = `?kelas=${encodeURIComponent('<?php echo $kelas; ?>')}&siswa_id=${encodeURIComponent('<?php echo $siswa_id; ?>')}&delete_descriptor=${descriptorId}`;
                    }
                });
            });
            
            // Initialize
            initFaceAPI();
        });
    </script>
</body>
</html>