<?php
require_once '../config/database.php';
require_once '../config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$current_page = 'absensi_guru';

// Get user info
$stmt = $pdo->prepare("SELECT nama, jabatan FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user_info = $stmt->fetch();

// Get attendance data
$absensi_data = [];
$tanggal_filter = isset($_GET['tanggal']) ? $_GET['tanggal'] : date('Y-m-d');

try {
    $stmt = $pdo->prepare("
        SELECT a.*, g.nama as nama_guru, g.nip, g.status as status_guru
        FROM absensi_guru a
        JOIN guru g ON a.guru_id = g.id
        WHERE DATE(a.tanggal) = ?
        ORDER BY a.waktu_masuk DESC
    ");
    $stmt->execute([$tanggal_filter]);
    $absensi_data = $stmt->fetchAll();
} catch (PDOException $e) {
    $absensi_data = [];
}

// Get list of teachers
$guru_list = [];
try {
    $stmt = $pdo->query("SELECT id, nama, nip, status FROM guru WHERE status_aktif = 'aktif' ORDER BY nama");
    $guru_list = $stmt->fetchAll();
} catch (PDOException $e) {
    $guru_list = [];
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
                
                // Refresh data
                $stmt = $pdo->prepare("
                    SELECT a.*, g.nama as nama_guru, g.nip, g.status as status_guru
                    FROM absensi_guru a
                    JOIN guru g ON a.guru_id = g.id
                    WHERE DATE(a.tanggal) = ?
                    ORDER BY a.waktu_masuk DESC
                ");
                $stmt->execute([$tanggal_filter]);
                $absensi_data = $stmt->fetchAll();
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
            
            $upload_dir = '../uploads/absensi_guru/';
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
                
                // Refresh data
                $stmt = $pdo->prepare("
                    SELECT a.*, g.nama as nama_guru, g.nip, g.status as status_guru
                    FROM absensi_guru a
                    JOIN guru g ON a.guru_id = g.id
                    WHERE DATE(a.tanggal) = ?
                    ORDER BY a.waktu_masuk DESC
                ");
                $stmt->execute([$tanggal_filter]);
                $absensi_data = $stmt->fetchAll();
            }
            
        } catch (PDOException $e) {
            $error_message = "Error: " . $e->getMessage();
        }
    }
}

// Get attendance statistics
$stats = [];
try {
    // Total hadir hari ini
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM absensi_guru 
        WHERE DATE(tanggal) = ? AND status = 'hadir'
    ");
    $stmt->execute([$tanggal_filter]);
    $stats['hadir'] = $stmt->fetchColumn();
    
    // Total izin hari ini
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM absensi_guru 
        WHERE DATE(tanggal) = ? AND status = 'izin'
    ");
    $stmt->execute([$tanggal_filter]);
    $stats['izin'] = $stmt->fetchColumn();
    
    // Total sakit hari ini
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM absensi_guru 
        WHERE DATE(tanggal) = ? AND status = 'sakit'
    ");
    $stmt->execute([$tanggal_filter]);
    $stats['sakit'] = $stmt->fetchColumn();
    
    // Total guru aktif
    $stmt = $pdo->query("SELECT COUNT(*) FROM guru WHERE status_aktif = 'aktif'");
    $stats['total_guru'] = $stmt->fetchColumn();
    
    $stats['alpha'] = $stats['total_guru'] - ($stats['hadir'] + $stats['izin'] + $stats['sakit']);
    
} catch (PDOException $e) {
    $stats = [
        'hadir' => 0,
        'izin' => 0,
        'sakit' => 0,
        'alpha' => 0,
        'total_guru' => 0
    ];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Absensi Guru - Admin Panel</title>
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
            background: #f8f9fa;
            color: #333;
        }

        .admin-container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: 250px;
            background: #2c3e50;
            color: white;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            z-index: 1000;
        }

        .sidebar-header {
            padding: 20px;
            background: #34495e;
            border-bottom: 1px solid #3d566e;
        }

        .sidebar-header h2 {
            font-size: 18px;
            font-weight: 600;
            color: white;
        }

        .sidebar-menu {
            padding: 20px 0;
        }

        .menu-item {
            display: block;
            padding: 12px 20px;
            color: #bdc3c7;
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }

        .menu-item:hover,
        .menu-item.active {
            background: #007A0E;
            color: white;
            border-left-color: #007A0E;
        }

        .menu-item i {
            width: 20px;
            margin-right: 10px;
            text-align: center;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 250px;
            padding: 0;
        }

        /* Header */
        .header {
            background: white;
            padding: 15px 30px;
            border-bottom: 1px solid #e9ecef;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header h1 {
            font-size: 24px;
            font-weight: 600;
            color: #2c3e50;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .user-avatar {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background: #3498db;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
        }

        .user-details span {
            font-size: 14px;
            color: #666;
        }

        /* Content Area */
        .content {
            padding: 30px;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-left: 4px solid #3498db;
        }

        .stat-card.success { border-left-color: #27ae60; }
        .stat-card.warning { border-left-color: #f39c12; }
        .stat-card.danger { border-left-color: #e74c3c; }
        .stat-card.info { border-left-color: #3498db; }

        .stat-number {
            font-size: 32px;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #7f8c8d;
            font-size: 14px;
            font-weight: 500;
        }

        /* Tabs */
        .tabs {
            display: flex;
            background: white;
            border-radius: 10px 10px 0 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 0;
        }

        .tab-button {
            flex: 1;
            padding: 15px 20px;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 16px;
            font-weight: 500;
            color: #666;
            transition: all 0.3s ease;
        }

        .tab-button.active {
            background: #007A0E;
            color: white;
        }

        .tab-button:first-child {
            border-radius: 10px 0 0 0;
        }

        .tab-button:last-child {
            border-radius: 0 10px 0 0;
        }

        .tab-content {
            display: none;
            background: white;
            padding: 25px;
            border-radius: 0 0 10px 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }

        .tab-content.active {
            display: block;
        }

        /* Form Styles */
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            margin-bottom: 5px;
            font-weight: 500;
            color: #2c3e50;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: #3498db;
            color: white;
        }

        .btn-primary:hover {
            background: #2980b9;
        }

        .btn-success {
            background: #27ae60;
            color: white;
        }

        .btn-success:hover {
            background: #229954;
        }

        /* Camera Styles */
        .camera-container {
            text-align: center;
            margin: 20px 0;
        }

        #video {
            width: 100%;
            max-width: 400px;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }

        #canvas {
            display: none;
        }

        .camera-controls {
            margin-top: 15px;
            display: flex;
            gap: 10px;
            justify-content: center;
        }

        /* Table Styles */
        .table-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .table-header {
            padding: 20px;
            border-bottom: 1px solid #e9ecef;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .table-header h3 {
            color: #2c3e50;
            font-size: 18px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e9ecef;
        }

        th {
            background: #f8f9fa;
            font-weight: 600;
            color: #2c3e50;
        }

        .badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 500;
        }

        .badge-success {
            background: #d4edda;
            color: #155724;
        }

        .badge-warning {
            background: #fff3cd;
            color: #856404;
        }

        .badge-danger {
            background: #f8d7da;
            color: #721c24;
        }

        .badge-info {
            background: #d1ecf1;
            color: #0c5460;
        }

        .alert {
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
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

        .date-filter {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            display: flex;
            gap: 15px;
            align-items: end;
        }

        .photo-preview {
            width: 50px;
            height: 50px;
            border-radius: 5px;
            object-fit: cover;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>Admin Panel</h2>
            </div>
            <nav class="sidebar-menu">
                <a href="admin_dashboard.php" class="menu-item">
                    <i class="fas fa-tachometer-alt"></i>
                    Dashboard
                </a>
                <a href="keuangan.php" class="menu-item">
                    <i class="fas fa-wallet"></i>
                    Keuangan
                </a>
                <a href="transkrip.php" class="menu-item">
                    <i class="fas fa-file-alt"></i>
                    Transkrip Nilai
                </a>
                <a href="ai_wellness.php" class="menu-item">
                    <i class="fas fa-brain"></i>
                    AI Wellness
                </a>
                <a href="wellness.php" class="menu-item">
                    <i class="fas fa-heart"></i>
                    Wellness Manual
                </a>
                <a href="data_siswa.php" class="menu-item">
                    <i class="fas fa-users"></i>
                    Data Siswa
                </a>
                <a href="data_guru.php" class="menu-item">
                    <i class="fas fa-chalkboard-teacher"></i>
                    Data Guru
                </a>
                <a href="absensi_guru.php" class="menu-item active">
                    <i class="fas fa-user-check"></i>
                    Absensi Guru
                </a>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <div class="header">
                <h1>Absensi Guru</h1>
                <div class="user-info">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($user_info['nama'] ?? 'A', 0, 1)); ?>
                    </div>
                    <div class="user-details">
                        <div style="font-weight: 600;"><?php echo htmlspecialchars($user_info['nama'] ?? 'Admin'); ?></div>
                        <span><?php echo htmlspecialchars($user_info['jabatan'] ?? 'Administrator'); ?></span>
                    </div>
                </div>
            </div>

            <!-- Content -->
            <div class="content">
                <?php if (isset($success_message)): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($error_message)): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
                    </div>
                <?php endif; ?>

                <!-- Date Filter -->
                <form method="GET" class="date-filter">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="tanggal">Filter Tanggal</label>
                        <input type="date" name="tanggal" id="tanggal" value="<?php echo $tanggal_filter; ?>">
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter"></i> Filter
                    </button>
                </form>

                <!-- Stats Grid -->
                <div class="stats-grid">
                    <div class="stat-card success">
                        <div class="stat-number"><?php echo $stats['hadir']; ?></div>
                        <div class="stat-label">Hadir</div>
                    </div>
                    <div class="stat-card warning">
                        <div class="stat-number"><?php echo $stats['izin']; ?></div>
                        <div class="stat-label">Izin</div>
                    </div>
                    <div class="stat-card info">
                        <div class="stat-number"><?php echo $stats['sakit']; ?></div>
                        <div class="stat-label">Sakit</div>
                    </div>
                    <div class="stat-card danger">
                        <div class="stat-number"><?php echo $stats['alpha']; ?></div>
                        <div class="stat-label">Alpha</div>
                    </div>
                </div>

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
                    <h3 style="margin-bottom: 20px; color: #2c3e50;">
                        <i class="fas fa-edit"></i> Input Absensi Manual
                    </h3>
                    <form method="POST">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="guru_id">Pilih Guru</label>
                                <select name="guru_id" id="guru_id" required>
                                    <option value="">Pilih Guru</option>
                                    <?php foreach ($guru_list as $guru): ?>
                                        <option value="<?php echo $guru['id']; ?>">
                                            <?php echo htmlspecialchars($guru['nip'] . ' - ' . $guru['nama']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="tanggal">Tanggal</label>
                                <input type="date" name="tanggal" id="tanggal" value="<?php echo date('Y-m-d'); ?>" required>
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
                        <div class="form-row">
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
                            <div class="form-group">
                                <label for="keterangan">Keterangan</label>
                                <textarea name="keterangan" id="keterangan" rows="2" placeholder="Keterangan tambahan..."></textarea>
                            </div>
                        </div>
                        <button type="submit" name="absen_manual" class="btn btn-primary">
                            <i class="fas fa-save"></i> Simpan Absensi
                        </button>
                    </form>
                </div>

                <!-- Camera Attendance Tab -->
                <div id="camera-tab" class="tab-content">
                    <h3 style="margin-bottom: 20px; color: #2c3e50;">
                        <i class="fas fa-camera"></i> Absensi dengan Kamera
                    </h3>
                    <form method="POST" id="camera-form">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="guru_id_kamera">Pilih Guru</label>
                                <select name="guru_id_kamera" id="guru_id_kamera" required>
                                    <option value="">Pilih Guru</option>
                                    <?php foreach ($guru_list as $guru): ?>
                                        <option value="<?php echo $guru['id']; ?>">
                                            <?php echo htmlspecialchars($guru['nip'] . ' - ' . $guru['nama']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="camera-container">
                            <video id="video" autoplay></video>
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
                        </div>

                        <input type="hidden" name="photo_data" id="photo_data">
                        <button type="submit" name="absen_kamera" id="submit-camera" class="btn btn-success" style="display: none;">
                            <i class="fas fa-check"></i> Konfirmasi Absensi
                        </button>
                    </form>
                </div>

                <!-- Attendance Data -->
                <div class="table-container">
                    <div class="table-header">
                        <h3><i class="fas fa-list"></i> Data Absensi - <?php echo date('d/m/Y', strtotime($tanggal_filter)); ?></h3>
                        <div style="color: #666; font-size: 14px;">
                            Total: <?php echo count($absensi_data); ?> absensi
                        </div>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>NIP</th>
                                <th>Nama Guru</th>
                                <th>Status Guru</th>
                                <th>Waktu Masuk</th>
                                <th>Waktu Keluar</th>
                                <th>Status</th>
                                <th>Foto</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($absensi_data)): ?>
                                <tr>
                                    <td colspan="8" style="text-align: center; color: #666; padding: 30px;">
                                        <i class="fas fa-user-check"></i><br>
                                        Belum ada data absensi untuk tanggal ini
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($absensi_data as $absensi): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($absensi['nip']); ?></td>
                                        <td><?php echo htmlspecialchars($absensi['nama_guru']); ?></td>
                                        <td>
                                            <span class="badge <?php echo $absensi['status_guru'] == 'walikelas' ? 'badge-info' : 'badge-warning'; ?>">
                                                <?php echo $absensi['status_guru'] == 'walikelas' ? 'Wali Kelas' : 'Guru Mapel'; ?>
                                            </span>
                                        </td>
                                        <td><?php echo $absensi['waktu_masuk'] ? date('H:i', strtotime($absensi['waktu_masuk'])) : '-'; ?></td>
                                        <td><?php echo $absensi['waktu_keluar'] ? date('H:i', strtotime($absensi['waktu_keluar'])) : '-'; ?></td>
                                        <td>
                                            <span class="badge <?php
                                                switch($absensi['status']) {
                                                    case 'hadir': echo 'badge-success'; break;
                                                    case 'izin': echo 'badge-warning'; break;
                                                    case 'sakit': echo 'badge-info'; break;
                                                    case 'alpha': echo 'badge-danger'; break;
                                                    default: echo 'badge-secondary';
                                                }
                                            ?>">
                                                <?php echo strtoupper($absensi['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($absensi['foto_path']): ?>
                                                <img src="../<?php echo $absensi['foto_path']; ?>" alt="Foto Absensi" class="photo-preview">
                                            <?php else: ?>
                                                -
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($absensi['keterangan'] ?? '-'); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        let video = document.getElementById('video');
        let canvas = document.getElementById('canvas');
        let context = canvas.getContext('2d');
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
            document.getElementById(tabName).classList.add("active");
            evt.currentTarget.classList.add("active");
        }

        // Camera functionality
        document.getElementById('start-camera').addEventListener('click', function() {
            navigator.mediaDevices.getUserMedia({ video: true })
                .then(function(mediaStream) {
                    stream = mediaStream;
                    video.srcObject = stream;
                    video.style.display = 'block';
                    document.getElementById('start-camera').style.display = 'none';
                    document.getElementById('capture').style.display = 'inline-block';
                    document.getElementById('stop-camera').style.display = 'inline-block';
                })
                .catch(function(err) {
                    alert('Error accessing camera: ' + err.message);
                });
        });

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
            let img = document.createElement('img');
            img.src = dataURL;
            img.style.width = '200px';
            img.style.height = '150px';
            img.style.objectFit = 'cover';
            img.style.border = '2px solid #007A0E';
            img.style.borderRadius = '10px';
            img.style.marginTop = '10px';

            // Remove existing preview
            let existingPreview = document.getElementById('photo-preview');
            if (existingPreview) {
                existingPreview.remove();
            }

            img.id = 'photo-preview';
            document.querySelector('.camera-container').appendChild(img);

            document.getElementById('submit-camera').style.display = 'inline-block';

            // Stop camera after capture
            if (stream) {
                stream.getTracks().forEach(track => track.stop());
            }
            video.style.display = 'none';
            document.getElementById('capture').style.display = 'none';
            document.getElementById('stop-camera').style.display = 'none';
            document.getElementById('start-camera').style.display = 'inline-block';
        });

        document.getElementById('stop-camera').addEventListener('click', function() {
            if (stream) {
                stream.getTracks().forEach(track => track.stop());
            }
            video.style.display = 'none';
            document.getElementById('start-camera').style.display = 'inline-block';
            document.getElementById('capture').style.display = 'none';
            document.getElementById('stop-camera').style.display = 'none';
        });

        // Form validation
        document.getElementById('camera-form').addEventListener('submit', function(e) {
            if (!document.getElementById('photo_data').value) {
                e.preventDefault();
                alert('Ambil foto terlebih dahulu!');
                return false;
            }
        });
    </script>
</body>
</html>
