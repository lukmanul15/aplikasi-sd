<?php
require_once '../../config/session.php';
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

$user = getUserById($_SESSION['user_id']);
$kelas_list = ['1A', '1B', '2A', '2B', '3A', '3B', '4A', '4B', '5A', '5B', '6A', '6B'];
$selected_kelas = $_GET['kelas'] ?? '5A';
$tanggal = $_GET['tanggal'] ?? date('Y-m-d');

$siswa_list = getSiswaByKelas($selected_kelas);
$attendance_data = getAttendanceByDate($tanggal, $selected_kelas);

// Create attendance lookup array
$attendance_lookup = [];
foreach ($attendance_data as $att) {
    $attendance_lookup[$att['siswa_id']] = $att;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Absensi - Aplikasi Guru SD</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
    <style>
        .absensi-header {
            background: linear-gradient(135deg, #007A0E 0%, #005A0A 100%);
            color: white;
            padding: 20px;
            border-bottom: 1px solid #e0e0e0;
            margin-bottom: 20px;
        }
        
        .header-controls {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }
        
        .control-group {
            flex: 1;
        }
        
        .control-group label {
            display: block;
            color: white;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .control-group select,
        .control-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
        }
        
        .face-recognition-section {
            background: white;
            margin: 20px;
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .camera-container {
            position: relative;
            background: #f5f5f5;
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 15px;
        }
        
        #camera-feed {
            width: 100%;
            height: 250px;
            object-fit: cover;
        }
        
        .camera-overlay {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            border: 3px solid #2196F3;
            border-radius: 50%;
            width: 150px;
            height: 150px;
            border-style: dashed;
        }
        
        .camera-controls {
            display: flex;
            gap: 10px;
            justify-content: center;
        }
        
        .btn-camera {
            padding: 12px 20px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .btn-start {
            background: #4CAF50;
            color: white;
        }
        
        .btn-capture {
            background: #2196F3;
            color: white;
        }
        
        .btn-stop {
            background: #f44336;
            color: white;
        }
        
        .recognition-result {
            background: #e8f5e8;
            border: 1px solid #4CAF50;
            border-radius: 8px;
            padding: 15px;
            margin-top: 15px;
            display: none;
        }
        
        .student-list {
            background: white;
            margin: 20px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .list-header {
            background: #f8f9fa;
            padding: 15px 20px;
            color: #333;
            font-weight: 600;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .student-item {
            display: flex;
            align-items: center;
            padding: 15px 20px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .student-item:last-child {
            border-bottom: none;
        }
        
        .student-photo {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
            margin-right: 15px;
        }
        
        .student-info {
            flex: 1;
        }
        
        .student-name {
            font-weight: 600;
            color: #333;
            margin-bottom: 2px;
        }
        
        .student-nis {
            font-size: 12px;
            color: #666;
        }
        
        .attendance-status {
            display: flex;
            gap: 5px;
        }
        
        .status-btn {
            padding: 8px 12px;
            border: none;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .status-btn.active {
            transform: scale(1.1);
        }
        
        .status-hadir { background: #4CAF50; color: white; }
        .status-sakit { background: #FF9800; color: white; }
        .status-izin { background: #2196F3; color: white; }
        .status-alpha { background: #f44336; color: white; }
        
        .emotion-indicator {
            display: flex;
            align-items: center;
            gap: 5px;
            margin-top: 5px;
            font-size: 12px;
        }
        
        .emotion-icon {
            width: 16px;
            height: 16px;
        }
        
        .stats-summary {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            margin: 20px;
        }
        
        .stat-item {
            background: white;
            padding: 15px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .stat-number {
            font-size: 24px;
            font-weight: 700;
            color: #333;
        }
        
        .stat-label {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <div class="mobile-container">
        <!-- Header -->
        <div class="absensi-header">
            <div style="display: flex; align-items: center; gap: 15px;">
                <a href="../../index.php" style="color: white; font-size: 20px;">
                    <i class="fas fa-arrow-left"></i>
                </a>
                <div>
                    <h1 style="color: white; font-size: 20px; margin: 0;">Absensi Siswa</h1>
                    <p style="color: rgba(255,255,255,0.8); font-size: 14px; margin: 5px 0 0 0;">Face Recognition & Emotion Detection</p>
                </div>
            </div>
            
            <div class="header-controls">
                <div class="control-group">
                    <label>Kelas</label>
                    <select id="kelas-select" onchange="filterByKelas()">
                        <?php foreach ($kelas_list as $kelas): ?>
                            <option value="<?php echo $kelas; ?>" <?php echo $kelas == $selected_kelas ? 'selected' : ''; ?>>
                                <?php echo $kelas; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="control-group">
                    <label>Tanggal</label>
                    <input type="date" id="tanggal-select" value="<?php echo $tanggal; ?>" onchange="filterByDate()">
                </div>
            </div>
        </div>

        <!-- Face Recognition Section -->
        <div class="face-recognition-section">
            <h3><i class="fas fa-camera"></i> Absensi Wajah Real-time</h3>
            <div class="camera-container">
                <video id="camera-feed" autoplay muted></video>
                <div class="camera-overlay"></div>
                <canvas id="capture-canvas" style="display: none;"></canvas>
            </div>
            
            <div class="camera-controls">
                <button class="btn-camera btn-start" onclick="startCamera()">
                    <i class="fas fa-play"></i> Mulai Kamera
                </button>
                <button class="btn-camera btn-capture" onclick="captureAndRecognize()" disabled>
                    <i class="fas fa-camera"></i> Ambil Foto
                </button>
                <button class="btn-camera btn-stop" onclick="stopCamera()" disabled>
                    <i class="fas fa-stop"></i> Stop
                </button>
            </div>
            
            <div id="recognition-result" class="recognition-result">
                <h4><i class="fas fa-check-circle"></i> Hasil Pengenalan</h4>
                <div id="result-content"></div>
            </div>
        </div>

        <!-- Statistics Summary -->
        <div class="stats-summary">
            <div class="stat-item">
                <div class="stat-number" style="color: #4CAF50;"><?php echo count(array_filter($attendance_data, fn($a) => $a['status'] == 'hadir')); ?></div>
                <div class="stat-label">Hadir</div>
            </div>
            <div class="stat-item">
                <div class="stat-number" style="color: #FF9800;"><?php echo count(array_filter($attendance_data, fn($a) => $a['status'] == 'sakit')); ?></div>
                <div class="stat-label">Sakit</div>
            </div>
            <div class="stat-item">
                <div class="stat-number" style="color: #2196F3;"><?php echo count(array_filter($attendance_data, fn($a) => $a['status'] == 'izin')); ?></div>
                <div class="stat-label">Izin</div>
            </div>
            <div class="stat-item">
                <div class="stat-number" style="color: #f44336;"><?php echo count(array_filter($attendance_data, fn($a) => $a['status'] == 'alpha')); ?></div>
                <div class="stat-label">Alpha</div>
            </div>
        </div>

        <!-- Student List -->
        <div class="student-list">
            <div class="list-header">
                <i class="fas fa-users"></i> Daftar Siswa Kelas <?php echo $selected_kelas; ?>
            </div>
            
            <?php foreach ($siswa_list as $siswa): ?>
                <?php 
                $attendance = $attendance_lookup[$siswa['id']] ?? null;
                $current_status = $attendance['status'] ?? '';
                $emotion = $attendance['emotion_detected'] ?? '';
                ?>
                <div class="student-item">
                    <img src="../../assets/images/students/<?php echo $siswa['foto']; ?>" alt="<?php echo $siswa['nama']; ?>" class="student-photo">
                    
                    <div class="student-info">
                        <div class="student-name"><?php echo htmlspecialchars($siswa['nama']); ?></div>
                        <div class="student-nis">NIS: <?php echo $siswa['nis']; ?></div>
                        
                        <?php if ($emotion): ?>
                            <div class="emotion-indicator">
                                <span class="emotion-icon"><?php echo getEmotionIcon($emotion); ?></span>
                                <span>Emosi: <?php echo ucfirst($emotion); ?></span>
                                <?php if ($attendance['confidence_score']): ?>
                                    <span>(<?php echo round($attendance['confidence_score'] * 100); ?>%)</span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="attendance-status">
                        <button class="status-btn status-hadir <?php echo $current_status == 'hadir' ? 'active' : ''; ?>" 
                                onclick="updateAttendance(<?php echo $siswa['id']; ?>, 'hadir')">
                            <i class="fas fa-check"></i>
                        </button>
                        <button class="status-btn status-sakit <?php echo $current_status == 'sakit' ? 'active' : ''; ?>" 
                                onclick="updateAttendance(<?php echo $siswa['id']; ?>, 'sakit')">
                            <i class="fas fa-thermometer-half"></i>
                        </button>
                        <button class="status-btn status-izin <?php echo $current_status == 'izin' ? 'active' : ''; ?>" 
                                onclick="updateAttendance(<?php echo $siswa['id']; ?>, 'izin')">
                            <i class="fas fa-hand-paper"></i>
                        </button>
                        <button class="status-btn status-alpha <?php echo $current_status == 'alpha' ? 'active' : ''; ?>" 
                                onclick="updateAttendance(<?php echo $siswa['id']; ?>, 'alpha')">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Bottom Navigation -->
        <nav class="bottom-nav">
            <a href="../../index.php" class="nav-item">
                <i class="fas fa-home"></i>
                <span>Home</span>
            </a>
            <a href="index.php" class="nav-item active">
                <i class="fas fa-user-check"></i>
                <span>Absensi</span>
            </a>
            <a href="../nilai/index.php" class="nav-item">
                <i class="fas fa-chart-line"></i>
                <span>Nilai</span>
            </a>
            <a href="../profile/index.php" class="nav-item">
                <i class="fas fa-user"></i>
                <span>Profile</span>
            </a>
        </nav>
    </div>

    <script src="../../assets/js/main.js"></script>
    <script src="face-recognition.js"></script>
    <script>
        function filterByKelas() {
            const kelas = document.getElementById('kelas-select').value;
            const tanggal = document.getElementById('tanggal-select').value;
            window.location.href = `index.php?kelas=${kelas}&tanggal=${tanggal}`;
        }
        
        function filterByDate() {
            const kelas = document.getElementById('kelas-select').value;
            const tanggal = document.getElementById('tanggal-select').value;
            window.location.href = `index.php?kelas=${kelas}&tanggal=${tanggal}`;
        }
        
        function updateAttendance(siswaId, status) {
            fetch('update_attendance.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    siswa_id: siswaId,
                    status: status,
                    tanggal: '<?php echo $tanggal; ?>'
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Terjadi kesalahan saat menyimpan data');
            });
        }
    </script>
</body>
</html>

<?php
function getEmotionIcon($emotion) {
    $icons = [
        'happy' => '😊',
        'sad' => '😢',
        'angry' => '😠',
        'neutral' => '😐',
        'surprised' => '😲',
        'fear' => '😨'
    ];
    return $icons[$emotion] ?? '😐';
}
?>
