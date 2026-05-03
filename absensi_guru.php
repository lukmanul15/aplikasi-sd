<?php
require_once 'config/database.php';
require_once 'config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$current_page = 'absensi_guru';

// Get user info
$stmt = $pdo->prepare("SELECT nama, jabatan FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user_info = $stmt->fetch();

// Get list of classes
$kelas_list = [];
try {
    $stmt = $pdo->query("SELECT DISTINCT kelas FROM guru WHERE status_aktif = 'aktif' AND kelas IS NOT NULL ORDER BY kelas");
    $kelas_list = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    $kelas_list = [];
}

// Get selected class
$selected_kelas = isset($_GET['kelas']) ? $_GET['kelas'] : '';

// Get list of teachers for selected class
$guru_list = [];
if (!empty($selected_kelas)) {
    try {
        $stmt = $pdo->prepare("
            SELECT id, nama, nip, status, kelas, mata_pelajaran
            FROM guru
            WHERE status_aktif = 'aktif'
            AND (kelas = ? OR status = 'mapel')
            ORDER BY status DESC, nama
        ");
        $stmt->execute([$selected_kelas]);
        $guru_list = $stmt->fetchAll();
    } catch (PDOException $e) {
        $guru_list = [];
    }
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['absen_manual'])) {
        $guru_id = $_POST['guru_id'];
        $tanggal = $_POST['tanggal'];
        $waktu_masuk = $_POST['waktu_masuk'];
        $waktu_keluar = $_POST['waktu_keluar'] ?? null;
        $status = $_POST['status'];
        $keterangan = $_POST['keterangan'];
        
        try {
            // Check if already exists
            $stmt = $pdo->prepare("
                SELECT id FROM absensi_guru 
                WHERE guru_id = ? AND DATE(tanggal) = ?
            ");
            $stmt->execute([$guru_id, $tanggal]);
            
            if ($stmt->fetch()) {
                $error_message = "Guru sudah melakukan absensi pada tanggal tersebut!";
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO absensi_guru (guru_id, tanggal, waktu_masuk, waktu_keluar, status, keterangan, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, NOW())
                ");
                $stmt->execute([$guru_id, $tanggal, $waktu_masuk, $waktu_keluar, $status, $keterangan]);
                
                $success_message = "Absensi guru berhasil dicatat!";
            }
            
        } catch (PDOException $e) {
            $error_message = "Error: " . $e->getMessage();
        }
    }
    
    if (isset($_POST['absen_kamera'])) {
        $guru_id = $_POST['guru_id_kamera'];
        $tanggal = date('Y-m-d');
        $waktu_masuk = date('H:i:s');
        $foto_path = '';
        
        // Handle photo upload
        if (isset($_POST['photo_data']) && !empty($_POST['photo_data'])) {
            $photo_data = $_POST['photo_data'];
            $photo_data = str_replace('data:image/png;base64,', '', $photo_data);
            $photo_data = str_replace(' ', '+', $photo_data);
            $photo_binary = base64_decode($photo_data);
            
            $upload_dir = 'uploads/absensi_guru/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $filename = 'absensi_' . $guru_id . '_' . date('Y-m-d_H-i-s') . '.png';
            $foto_path = $upload_dir . $filename;
            
            if (file_put_contents($foto_path, $photo_binary)) {
                $foto_path = 'uploads/absensi_guru/' . $filename;
            } else {
                $foto_path = '';
            }
        }
        
        try {
            // Check if already exists
            $stmt = $pdo->prepare("
                SELECT id FROM absensi_guru 
                WHERE guru_id = ? AND DATE(tanggal) = ?
            ");
            $stmt->execute([$guru_id, $tanggal]);
            
            if ($stmt->fetch()) {
                $error_message = "Anda sudah melakukan absensi hari ini!";
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO absensi_guru (guru_id, tanggal, waktu_masuk, status, foto_path, created_at)
                    VALUES (?, ?, ?, 'hadir', ?, NOW())
                ");
                $stmt->execute([$guru_id, $tanggal, $waktu_masuk, $foto_path]);
                
                $success_message = "Absensi dengan kamera berhasil dicatat!";
            }
            
        } catch (PDOException $e) {
            $error_message = "Error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Absensi Guru - Aplikasi Guru SD</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #007A0E 0%, #005a0a 100%);
            min-height: 100vh;
            color: #333;
            padding: 20px;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
            color: #2c3e50;
        }

        .header h1 {
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.1);
        }

        .header p {
            font-size: 16px;
            opacity: 0.8;
        }

        .main-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            overflow: hidden;
            margin-bottom: 30px;
        }

        /* Tabs */
        .tabs {
            display: flex;
            background: #f8f9fa;
        }

        .tab-button {
            flex: 1;
            padding: 20px;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            color: #666;
            transition: all 0.3s ease;
            position: relative;
        }

        .tab-button.active {
            background: #007A0E;
            color: white;
        }

        .tab-button i {
            margin-right: 8px;
        }

        .tab-content {
            display: none;
            padding: 30px;
        }

        .tab-content.active {
            display: block;
        }

        /* Form Styles */
        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2c3e50;
            font-size: 14px;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s ease;
            background: #f8f9fa;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #007A0E;
            background: white;
            box-shadow: 0 0 0 3px rgba(0, 122, 14, 0.1);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }

        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: #007A0E;
            color: white;
        }

        .btn-primary:hover {
            background: #005a0a;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 122, 14, 0.3);
        }

        .btn-success {
            background: #27ae60;
            color: white;
        }

        .btn-success:hover {
            background: #229954;
        }

        .btn-danger {
            background: #e74c3c;
            color: white;
        }

        .btn-danger:hover {
            background: #c0392b;
        }

        /* Camera Styles */
        .camera-container {
            text-align: center;
            margin: 20px 0;
        }

        #video {
            width: 100%;
            max-width: 400px;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
            background: #000;
        }

        #canvas {
            display: none;
        }

        .camera-controls {
            margin-top: 20px;
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .back-btn {
            position: fixed;
            top: 20px;
            left: 20px;
            background: rgba(255,255,255,0.9);
            color: #2c3e50;
            padding: 10px 15px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }

        .back-btn:hover {
            background: white;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.15);
        }

        .photo-preview {
            margin-top: 20px;
            text-align: center;
        }

        .photo-preview img {
            max-width: 300px;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        /* Class Selection */
        .class-selection {
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            padding: 30px;
            margin-bottom: 30px;
            text-align: center;
        }

        .class-selection h3 {
            color: #2c3e50;
            margin-bottom: 20px;
            font-size: 20px;
        }

        .class-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }

        .class-btn {
            padding: 15px 20px;
            background: linear-gradient(135deg, #007A0E 0%, #005a0a 100%);
            color: white;
            text-decoration: none;
            border-radius: 15px;
            font-weight: 600;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .class-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0, 122, 14, 0.3);
        }

        .class-btn.active {
            background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
        }

        .selected-class-info {
            background: linear-gradient(135deg, #007A0E 0%, #005a0a 100%);
            color: white;
            padding: 15px 25px;
            border-radius: 15px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .selected-class-info h4 {
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .change-class-btn {
            background: rgba(255,255,255,0.2);
            color: white;
            padding: 8px 15px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-size: 12px;
            transition: all 0.3s ease;
        }

        .change-class-btn:hover {
            background: rgba(255,255,255,0.3);
        }

        .guru-info {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }

        .disabled-content {
            opacity: 0.5;
            pointer-events: none;
        }
    </style>
</head>
<body>
    <a href="index.php" class="back-btn">
        <i class="fas fa-arrow-left"></i> Kembali
    </a>

    <div class="container">
        <div class="header">
            <h1><i class="fas fa-user-check"></i> Absensi Guru</h1>
            <p>Sistem Absensi Guru - Manual & Kamera</p>
        </div>

        <?php if (isset($success_message)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo $success_message; ?>
            </div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $error_message; ?>
            </div>
        <?php endif; ?>

        <!-- Class Selection -->
        <?php if (empty($selected_kelas)): ?>
            <div class="class-selection">
                <h3><i class="fas fa-school"></i> Pilih Kelas Terlebih Dahulu</h3>
                <p style="color: #666; margin-bottom: 25px;">Silakan pilih kelas untuk melakukan absensi guru</p>

                <div class="class-grid">
                    <?php foreach ($kelas_list as $kelas): ?>
                        <a href="?kelas=<?php echo urlencode($kelas); ?>" class="class-btn">
                            <i class="fas fa-chalkboard"></i>
                            Kelas <?php echo htmlspecialchars($kelas); ?>
                        </a>
                    <?php endforeach; ?>
                </div>

                <?php if (empty($kelas_list)): ?>
                    <div style="color: #666; font-style: italic;">
                        <i class="fas fa-info-circle"></i>
                        Belum ada data kelas guru. Silakan tambahkan data guru terlebih dahulu.
                    </div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <!-- Selected Class Info -->
            <div class="selected-class-info">
                <h4>
                    <i class="fas fa-chalkboard"></i>
                    Kelas <?php echo htmlspecialchars($selected_kelas); ?>
                </h4>
                <button type="button" class="change-class-btn" onclick="window.location.href='absensi_guru.php'">
                    <i class="fas fa-exchange-alt"></i> Ganti Kelas
                </button>
            </div>
        <?php endif; ?>

        <?php if (!empty($selected_kelas)): ?>
        <div class="main-card">
            <!-- Tabs -->
            <div class="tabs">
                <button class="tab-button active" onclick="openTab(event, 'manual-tab')">
                    <i class="fas fa-edit"></i> Absensi Manual
                </button>
                <button class="tab-button" onclick="openTab(event, 'camera-tab')">
                    <i class="fas fa-camera"></i> Absensi Kamera
                </button>
            </div>

            <!-- Manual Attendance Tab -->
            <div id="manual-tab" class="tab-content active">
                <h3 style="margin-bottom: 25px; color: #2c3e50; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-edit"></i> Input Absensi Manual
                </h3>

                <form method="POST">
                    <input type="hidden" name="selected_kelas" value="<?php echo htmlspecialchars($selected_kelas); ?>">
                    <div class="form-group">
                        <label for="guru_id">Pilih Guru</label>
                        <select name="guru_id" id="guru_id" required <?php echo empty($selected_kelas) ? 'disabled' : ''; ?>>
                            <option value="">
                                <?php echo empty($selected_kelas) ? 'Pilih kelas terlebih dahulu' : 'Pilih Guru'; ?>
                            </option>
                            <?php foreach ($guru_list as $guru): ?>
                                <option value="<?php echo $guru['id']; ?>">
                                    <?php
                                    echo htmlspecialchars($guru['nama'] . ' - ' . $guru['nip']);
                                    if ($guru['status'] == 'walikelas') {
                                        echo ' (Wali Kelas ' . $guru['kelas'] . ')';
                                    } else {
                                        echo ' (Guru ' . $guru['mata_pelajaran'] . ')';
                                    }
                                    ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (!empty($selected_kelas) && !empty($guru_list)): ?>
                            <div class="guru-info">
                                <i class="fas fa-info-circle"></i>
                                Menampilkan wali kelas <?php echo htmlspecialchars($selected_kelas); ?> dan semua guru mata pelajaran
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="tanggal">Tanggal</label>
                            <input type="date" name="tanggal" id="tanggal" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="status">Status</label>
                            <select name="status" id="status" required>
                                <option value="">Pilih Status</option>
                                <option value="hadir">Hadir</option>
                                <option value="izin">Izin</option>
                                <option value="sakit">Sakit</option>
                                <option value="alpha">Alpha</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="waktu_masuk">Waktu Masuk</label>
                            <input type="time" name="waktu_masuk" id="waktu_masuk" value="<?php echo date('H:i'); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="waktu_keluar">Waktu Keluar (Opsional)</label>
                            <input type="time" name="waktu_keluar" id="waktu_keluar">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="keterangan">Keterangan</label>
                        <textarea name="keterangan" id="keterangan" rows="3" placeholder="Keterangan tambahan..."></textarea>
                    </div>

                    <button type="submit" name="absen_manual" class="btn btn-primary">
                        <i class="fas fa-save"></i> Simpan Absensi
                    </button>
                </form>
            </div>

            <!-- Camera Attendance Tab -->
            <div id="camera-tab" class="tab-content">
                <h3 style="margin-bottom: 25px; color: #2c3e50; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-camera"></i> Absensi dengan Kamera
                </h3>

                <form method="POST" id="camera-form">
                    <input type="hidden" name="selected_kelas" value="<?php echo htmlspecialchars($selected_kelas); ?>">
                    <div class="form-group">
                        <label for="guru_id_kamera">Pilih Guru</label>
                        <select name="guru_id_kamera" id="guru_id_kamera" required <?php echo empty($selected_kelas) ? 'disabled' : ''; ?>>
                            <option value="">
                                <?php echo empty($selected_kelas) ? 'Pilih kelas terlebih dahulu' : 'Pilih Guru'; ?>
                            </option>
                            <?php foreach ($guru_list as $guru): ?>
                                <option value="<?php echo $guru['id']; ?>">
                                    <?php
                                    echo htmlspecialchars($guru['nama'] . ' - ' . $guru['nip']);
                                    if ($guru['status'] == 'walikelas') {
                                        echo ' (Wali Kelas ' . $guru['kelas'] . ')';
                                    } else {
                                        echo ' (Guru ' . $guru['mata_pelajaran'] . ')';
                                    }
                                    ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (!empty($selected_kelas) && !empty($guru_list)): ?>
                            <div class="guru-info">
                                <i class="fas fa-info-circle"></i>
                                Menampilkan wali kelas <?php echo htmlspecialchars($selected_kelas); ?> dan semua guru mata pelajaran
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="camera-container">
                        <video id="video" autoplay style="display: none;"></video>
                        <canvas id="canvas"></canvas>

                        <div class="camera-controls">
                            <button type="button" id="start-camera" class="btn btn-primary">
                                <i class="fas fa-video"></i> Mulai Kamera
                            </button>
                            <button type="button" id="capture" class="btn btn-success" style="display: none;">
                                <i class="fas fa-camera"></i> Ambil Foto
                            </button>
                            <button type="button" id="stop-camera" class="btn btn-danger" style="display: none;">
                                <i class="fas fa-stop"></i> Stop Kamera
                            </button>
                        </div>

                        <div id="photo-preview-container" class="photo-preview" style="display: none;">
                            <h4 style="margin-bottom: 15px; color: #2c3e50;">Preview Foto:</h4>
                            <img id="photo-preview" src="" alt="Preview">
                        </div>
                    </div>

                    <input type="hidden" name="photo_data" id="photo_data">
                    <button type="submit" name="absen_kamera" id="submit-camera" class="btn btn-success" style="display: none;">
                        <i class="fas fa-check"></i> Konfirmasi Absensi
                    </button>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script>
        // Check if elements exist before accessing them
        let video = document.getElementById('video');
        let canvas = document.getElementById('canvas');
        let context = canvas ? canvas.getContext('2d') : null;
        let stream = null;

        // Tab functionality
        function openTab(evt, tabName) {
            var i, tabcontent, tablinks;
            tabcontent = document.getElementsByClassName("tab-content");
            for (i = 0; i < tabcontent.length; i++) {
                tabcontent[i].classList.remove("active");
            }
            tablinks = document.getElementsByClassName("tab-button");
            for (i = 0; i < tablinks.length; i++) {
                tablinks[i].classList.remove("active");
            }
            if (document.getElementById(tabName)) {
                document.getElementById(tabName).classList.add("active");
                evt.currentTarget.classList.add("active");
            }
        }

        // Camera functionality - only if elements exist
        if (document.getElementById('start-camera')) {
            document.getElementById('start-camera').addEventListener('click', function() {
                // Check if class is selected
                const selectedKelas = document.querySelector('input[name="selected_kelas"]').value;
                if (!selectedKelas) {
                    alert('Pilih kelas terlebih dahulu!');
                    return;
                }

                navigator.mediaDevices.getUserMedia({
                    video: {
                        width: { ideal: 640 },
                        height: { ideal: 480 }
                    }
                })
                .then(function(mediaStream) {
                    stream = mediaStream;
                    video.srcObject = stream;
                    video.style.display = 'block';
                    document.getElementById('start-camera').style.display = 'none';
                    document.getElementById('capture').style.display = 'inline-flex';
                    document.getElementById('stop-camera').style.display = 'inline-flex';
                })
                .catch(function(err) {
                    alert('Error accessing camera: ' + err.message);
                });
            });
        }

        if (document.getElementById('capture')) {
            document.getElementById('capture').addEventListener('click', function() {
                if (!document.getElementById('guru_id_kamera').value) {
                    alert('Pilih guru terlebih dahulu!');
                    return;
                }

                canvas.width = video.videoWidth;
                canvas.height = video.videoHeight;
                context.drawImage(video, 0, 0);

                let dataURL = canvas.toDataURL('image/png');
                document.getElementById('photo_data').value = dataURL;

                // Show preview
                document.getElementById('photo-preview').src = dataURL;
                document.getElementById('photo-preview-container').style.display = 'block';
                document.getElementById('submit-camera').style.display = 'inline-flex';

                // Stop camera after capture
                if (stream) {
                    stream.getTracks().forEach(track => track.stop());
                }
                video.style.display = 'none';
                document.getElementById('capture').style.display = 'none';
                document.getElementById('stop-camera').style.display = 'none';
                document.getElementById('start-camera').style.display = 'inline-flex';
            });
        }

        if (document.getElementById('stop-camera')) {
            document.getElementById('stop-camera').addEventListener('click', function() {
                if (stream) {
                    stream.getTracks().forEach(track => track.stop());
                }
                video.style.display = 'none';
                document.getElementById('start-camera').style.display = 'inline-flex';
                document.getElementById('capture').style.display = 'none';
                document.getElementById('stop-camera').style.display = 'none';
            });
        }

        // Form validation - only if forms exist
        if (document.getElementById('camera-form')) {
            document.getElementById('camera-form').addEventListener('submit', function(e) {
                const selectedKelas = document.querySelector('input[name="selected_kelas"]').value;
                if (!selectedKelas) {
                    e.preventDefault();
                    alert('Pilih kelas terlebih dahulu!');
                    return false;
                }

                if (!document.getElementById('photo_data').value) {
                    e.preventDefault();
                    alert('Ambil foto terlebih dahulu!');
                    return false;
                }
            });
        }

        // Manual form validation
        if (document.querySelector('#manual-tab form')) {
            document.querySelector('#manual-tab form').addEventListener('submit', function(e) {
                const selectedKelas = document.querySelector('input[name="selected_kelas"]').value;
                if (!selectedKelas) {
                    e.preventDefault();
                    alert('Pilih kelas terlebih dahulu!');
                    return false;
                }
            });
        }
    </script>
</body>
</html>
