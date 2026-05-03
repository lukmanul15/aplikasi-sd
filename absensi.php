<?php
require_once 'config/database.php';
require_once 'config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$current_page = 'absensi';
$success_message = '';
$error_message = '';

// Filter tanggal
$filter_date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$filter_kelas = isset($_GET['kelas']) ? $_GET['kelas'] : '';

// Redirect jika tidak ada kelas yang dipilih
if (empty($filter_kelas)) {
    header('Location: pilih_kelas_absensi.php');
    exit();
}

// Ambil daftar siswa berdasarkan kelas
$siswa_list = [];
if (!empty($filter_kelas)) {
    $stmt = $pdo->prepare("SELECT id, nis, nama FROM siswa WHERE kelas = ? AND status = 'aktif' ORDER BY nama");
    $stmt->execute([$filter_kelas]);
    $siswa_list = $stmt->fetchAll();
}

// Cek apakah tabel absensi sudah ada
$table_exists = false;
try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'absensi'");
    $table_exists = $stmt->rowCount() > 0;
} catch (PDOException $e) {
    // Tabel tidak ada
}

// Jika tabel belum ada, buat tabel
if (!$table_exists) {
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS absensi (
                id INT(11) NOT NULL AUTO_INCREMENT,
                siswa_id INT(11) NOT NULL,
                tanggal DATE NOT NULL,
                status ENUM('hadir', 'sakit', 'izin', 'alpa') NOT NULL DEFAULT 'hadir',
                keterangan TEXT,
                created_by INT(11) NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY (siswa_id, tanggal)
            )
        ");
        $table_exists = true;
    } catch (PDOException $e) {
        $error_message = "Error membuat tabel: " . $e->getMessage();
    }
}

// Proses form absensi manual
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_absensi'])) {
    $siswa_ids = $_POST['siswa_id'];
    $statuses = $_POST['status'];
    $keterangan = $_POST['keterangan'];
    $tanggal = $_POST['tanggal'];
    
    // Validasi status tidak boleh kosong
    $error_found = false;
    foreach ($statuses as $status) {
        if (empty($status)) {
            $error_message = "Error: Status absensi tidak boleh kosong!";
            $error_found = true;
            break;
        }
    }
    
    if (!$error_found) {
        try {
            $pdo->beginTransaction();
            
            foreach ($siswa_ids as $index => $siswa_id) {
                $status = $statuses[$index];
                $ket = isset($keterangan[$index]) ? $keterangan[$index] : '';
                
                // Cek apakah sudah ada absensi untuk siswa pada tanggal tersebut
                $stmt = $pdo->prepare("SELECT id FROM absensi WHERE siswa_id = ? AND tanggal = ?");
                $stmt->execute([$siswa_id, $tanggal]);
                $existing = $stmt->fetch();
                
                if ($existing) {
                    // Update absensi yang sudah ada
                    $stmt = $pdo->prepare("
                        UPDATE absensi 
                        SET status = ?, keterangan = ?, created_by = ? 
                        WHERE id = ?
                    ");
                    $stmt->execute([$status, $ket, $user_id, $existing['id']]);
                } else {
                    // Insert absensi baru
                    $stmt = $pdo->prepare("
                        INSERT INTO absensi (siswa_id, tanggal, status, keterangan, created_by)
                        VALUES (?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([$siswa_id, $tanggal, $status, $ket, $user_id]);
                }
            }
            
            $pdo->commit();
            $success_message = "Absensi berhasil disimpan!";
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error_message = "Error: " . $e->getMessage();
        }
    }
}

// Ambil data absensi yang sudah ada
$absensi_data = [];
if (!empty($filter_kelas) && !empty($filter_date)) {
    try {
        $stmt = $pdo->prepare("
            SELECT a.*, s.nama, s.nis
            FROM absensi a
            JOIN siswa s ON a.siswa_id = s.id
            WHERE s.kelas = ? AND a.tanggal = ?
            ORDER BY s.nama
        ");
        $stmt->execute([$filter_kelas, $filter_date]);
        $absensi_list = $stmt->fetchAll();
        
        foreach ($absensi_list as $absensi) {
            $absensi_data[$absensi['siswa_id']] = $absensi;
        }
    } catch (PDOException $e) {
        $error_message = "Error mengambil data absensi: " . $e->getMessage();
    }
}

// Hitung statistik absensi
$stats = [
    'hadir' => 0,
    'sakit' => 0,
    'izin' => 0,
    'alpa' => 0,
    'total' => count($siswa_list)
];

foreach ($absensi_data as $absensi) {
    if (isset($stats[$absensi['status']])) {
        $stats[$absensi['status']]++;
    }
}

// Belum absen = total - (hadir + sakit + izin + alpa)
$stats['belum'] = $stats['total'] - ($stats['hadir'] + $stats['sakit'] + $stats['izin'] + $stats['alpa']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Absensi - SD AL-BIRU</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/dashboard.css" rel="stylesheet">
    <link href="assets/css/camera.css" rel="stylesheet">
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
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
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
        
        .form-group select, .form-group input, .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
        }
        
        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 20px;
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
        
        .table-responsive {
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #e0e0e0;
        }
        
        th {
            background: #f8f9fa;
            font-weight: 600;
            color: #333;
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
        
        /* Status Badges - Enhanced for table */
        .status-badge {
            padding: 8px 12px;
            border-radius: 20px;
            font-size: 16px;
            font-weight: 600;
            display: inline-block;
            text-align: center;
            min-width: 40px;
        }
        
        .status-hadir {
            background: #e8f5e8;
            color: #2e7d32;
        }
        
        .status-sakit {
            background: #fff8e1;
            color: #f57f17;
        }
        
        .status-izin {
            background: #e3f2fd;
            color: #1565c0;
        }
        
        .status-alpa {
            background: #ffebee;
            color: #c62828;
        }
        
        /* Tab Navigation */
        .tab-nav {
            display: flex;
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .tab-link {
            flex: 1;
            text-align: center;
            padding: 15px;
            text-decoration: none;
            color: #333;
            font-weight: 600;
            transition: all 0.3s ease;
            border-bottom: 3px solid transparent;
            cursor: pointer;
        }
        
        .tab-link.active {
            color: #4CAF50;
            border-bottom-color: #4CAF50;
            background: rgba(76, 175, 80, 0.05);
        }
        
        .tab-link:hover:not(.active) {
            background: #f9f9f9;
        }
        
        .tab-link i {
            margin-right: 8px;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block !important;
        }
        
        /* Camera Container */
        .text-center {
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="main-content">
        <!-- Header Absensi -->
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
                        <i class="fas fa-user-check" style="margin-right: 10px;"></i>Sistem Absensi
                    </h1>
                    <p style="color: white; margin: 5px 0 0; font-size: 14px; opacity: 0.9;">
                        Kelas <?php echo htmlspecialchars($filter_kelas); ?> - SD AL-BIRU
                    </p>
                </div>
                <div>
                    <a href="pilih_kelas_absensi.php" style="color: white; text-decoration: none; display: inline-flex; align-items: center; background: rgba(255,255,255,0.2); padding: 8px 15px; border-radius: 20px; font-size: 14px;">
                        <i class="fas fa-exchange-alt" style="margin-right: 5px;"></i> Ganti Kelas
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

            <!-- Filter Form -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-calendar-alt"></i> Tanggal Absensi</h3>
                </div>
                <form method="GET">
                    <input type="hidden" name="kelas" value="<?php echo htmlspecialchars($filter_kelas); ?>">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="date">Tanggal:</label>
                            <input type="date" name="date" id="date" value="<?php echo $filter_date; ?>" onchange="this.form.submit()">
                        </div>
                    </div>
                </form>
            </div>

            <!-- Statistik Absensi -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-chart-bar"></i> Statistik Absensi</h3>
                </div>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Hadir</th>
                                <th>Sakit</th>
                                <th>Izin</th>
                                <th>Alpa</th>
                                <th>Belum Absen</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><span class="status-badge status-hadir"><?php echo $stats['hadir']; ?></span></td>
                                <td><span class="status-badge status-sakit"><?php echo $stats['sakit']; ?></span></td>
                                <td><span class="status-badge status-izin"><?php echo $stats['izin']; ?></span></td>
                                <td><span class="status-badge status-alpa"><?php echo $stats['alpa']; ?></span></td>
                                <td><span class="status-badge" style="background: #f5f5f5; color: #757575;"><?php echo $stats['belum']; ?></span></td>
                                <td><strong><?php echo $stats['total']; ?></strong></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <script>
        // Define switchTab function globally
        function switchTab(tabId) {
            try {
                const tabLinks = document.querySelectorAll('.tab-link');
                const tabContents = document.querySelectorAll('.tab-content');
                
                // Remove active class from all tabs
                tabLinks.forEach(link => link.classList.remove('active'));
                tabContents.forEach(content => {
                    if (content) content.classList.remove('active');
                });
                
                // Add active class to current tab - with error checking
                const activeTabLink = document.querySelector(`.tab-link[data-tab="${tabId}"]`);
                const activeTabContent = document.getElementById(tabId);
                
                if (activeTabLink) activeTabLink.classList.add('active');
                if (activeTabContent) activeTabContent.classList.add('active');
                
                // Stop camera if switching away from camera tab
                if (tabId !== 'camera-tab' && window.stream) {
                    if (typeof stopCamera === 'function') stopCamera();
                    const cameraView = document.getElementById('camera-view');
                    if (cameraView) cameraView.style.display = 'none';
                }
                
                // Update URL hash
                window.location.hash = tabId;
            } catch (error) {
                console.error("Error switching tabs:", error);
            }
        }
    </script>
    
    <!-- Tab Navigation -->
            <div class="tab-nav">
                <a href="javascript:void(0);" class="tab-link active" data-tab="manual-tab" onclick="switchTab('manual-tab')">
                    <i class="fas fa-edit"></i> Absensi Manual
                </a>
                <a href="javascript:void(0);" class="tab-link" data-tab="camera-tab" onclick="switchTab('camera-tab')">
                    <i class="fas fa-camera"></i> Absensi Kamera
                </a>
                <a href="javascript:void(0);" class="tab-link" data-tab="history-tab" onclick="switchTab('history-tab')">
                    <i class="fas fa-history"></i> Riwayat Absensi
                </a>
                <a href="modules/absensi/face_dataset_check.php?kelas=<?php echo urlencode($filter_kelas); ?>" class="tab-link">
                    <i class="fas fa-database"></i> Dataset Wajah
                </a>
                <a href="modules/absensi/download_models.php?kelas=<?php echo urlencode($filter_kelas); ?>" class="tab-link">
                    <i class="fas fa-download"></i> Download Model
                </a>
            </div>

            <!-- Tab Content: Absensi Manual -->
            <div class="tab-content active" id="manual-tab">
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-clipboard-list"></i> Form Absensi Manual</h3>
                    </div>
                    
                    <?php if (empty($siswa_list)): ?>
                        <div style="text-align: center; padding: 20px;">
                            <i class="fas fa-info-circle" style="font-size: 48px; color: #ccc; margin-bottom: 10px;"></i>
                            <p>Tidak ada siswa di kelas ini</p>
                        </div>
                    <?php else: ?>
                        <form method="POST">
                            <input type="hidden" name="tanggal" value="<?php echo $filter_date; ?>">
                            
                            <div class="table-responsive">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>No</th>
                                            <th>NIS</th>
                                            <th>Nama Siswa</th>
                                            <th>Status</th>
                                            <th>Keterangan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $no = 1; ?>
                                        <?php foreach ($siswa_list as $siswa): ?>
                                            <?php
                                            $status = isset($absensi_data[$siswa['id']]) ? $absensi_data[$siswa['id']]['status'] : '';
                                            $keterangan = isset($absensi_data[$siswa['id']]) ? $absensi_data[$siswa['id']]['keterangan'] : '';
                                            ?>
                                            <tr>
                                                <td><?php echo $no++; ?></td>
                                                <td><?php echo htmlspecialchars($siswa['nis']); ?></td>
                                                <td><?php echo htmlspecialchars($siswa['nama']); ?></td>
                                                <td>
                                                    <input type="hidden" name="siswa_id[]" value="<?php echo $siswa['id']; ?>">
                                                    <select name="status[]" class="status-select">
                                                        <option value="">-- Pilih Status --</option>
                                                        <option value="hadir" <?php echo ($status == 'hadir') ? 'selected' : ''; ?>>Hadir</option>
                                                        <option value="sakit" <?php echo ($status == 'sakit') ? 'selected' : ''; ?>>Sakit</option>
                                                        <option value="izin" <?php echo ($status == 'izin') ? 'selected' : ''; ?>>Izin</option>
                                                        <option value="alpa" <?php echo ($status == 'alpa') ? 'selected' : ''; ?>>Alpa</option>
                                                    </select>
                                                </td>
                                                <td>
                                                    <input type="text" name="keterangan[]" placeholder="Keterangan (opsional)" value="<?php echo htmlspecialchars($keterangan); ?>">
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" name="submit_absensi" class="btn btn-primary" id="submitAbsensiBtn">
                                    <i class="fas fa-save"></i> Simpan Absensi
                                </button>
                            </div>
                            <div style="text-align: center; margin-top: 15px; font-size: 14px; color: #666;">
                                <i class="fas fa-info-circle"></i> Pilih status kehadiran untuk setiap siswa sebelum menyimpan
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>

            <?php include 'modules/absensi/camera_tab.php'; ?>

            <!-- Tab Content: Riwayat Absensi -->
            <div class="tab-content" id="history-tab">
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-history"></i> Riwayat Absensi</h3>
                    </div>
                    
                    <?php if (empty($absensi_data)): ?>
                        <div style="text-align: center; padding: 20px;">
                            <i class="fas fa-info-circle" style="font-size: 48px; color: #ccc; margin-bottom: 10px;"></i>
                            <p>Belum ada data absensi untuk tanggal ini</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>NIS</th>
                                        <th>Nama Siswa</th>
                                        <th>Status</th>
                                        <th>Metode</th>
                                        <th>Keterangan</th>
                                        <th>Waktu</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $no = 1; ?>
                                    <?php foreach ($absensi_data as $absensi): ?>
                                        <tr>
                                            <td><?php echo $no++; ?></td>
                                            <td><?php echo htmlspecialchars($absensi['nis']); ?></td>
                                            <td><?php echo htmlspecialchars($absensi['nama']); ?></td>
                                            <td>
                                                <span class="status-badge status-<?php echo $absensi['status']; ?>">
                                                    <?php echo ucfirst($absensi['status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo strpos($absensi['keterangan'], 'kamera') !== false ? 'Kamera' : 'Manual'; ?></td>
                                            <td><?php echo htmlspecialchars($absensi['keterangan']); ?></td>
                                            <td><?php echo date('H:i:s', strtotime($absensi['created_at'])); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Bottom Navigation -->
    <nav class="bottom-nav">
        <a href="index.php" class="nav-item">
            <i class="fas fa-home"></i>
            <span>Home</span>
        </a>
        <a href="absen.php" class="nav-item active">
            <i class="fas fa-user-check"></i>
            <span>Absensi</span>
        </a>
        <a href="keuangan.php" class="nav-item">
            <i class="fas fa-money-bill-wave"></i>
            <span>Keuangan</span>
        </a>
        <a href="nilai.php" class="nav-item">
            <i class="fas fa-chart-line"></i>
            <span>Nilai</span>
        </a>
        <a href="profile.php" class="nav-item">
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
    <script src="assets/js/face-recognition-integration.js"></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Ensure only one tab is shown at a time
            
            // Activate manual tab by default
            switchTab('manual-tab');
            
            // Check if URL has hash and switch to that tab
            if (window.location.hash) {
                const tabId = window.location.hash.substring(1);
                if (document.getElementById(tabId)) {
                    switchTab(tabId);
                }
            }
            
            // Status select styling
            const statusSelects = document.querySelectorAll('.status-select');
            statusSelects.forEach(select => {
                select.addEventListener('change', function() {
                    // Remove all classes
                    this.className = 'status-select';
                    // Add class based on selected value if not empty
                    if (this.value) {
                        this.classList.add('status-' + this.value);
                    }
                });
                
                // Set initial class only if value is not empty
                if (select.value) {
                    select.classList.add('status-' + select.value);
                }
            });
            
            // Validasi form sebelum submit
            const absensiForm = document.querySelector('#manual-tab form');
            if (absensiForm) {
                absensiForm.addEventListener('submit', function(e) {
                    const statusSelects = this.querySelectorAll('.status-select');
                    let emptyStatus = false;
                    
                    statusSelects.forEach(select => {
                        if (!select.value) {
                            emptyStatus = true;
                            select.style.borderColor = '#F44336';
                        } else {
                            select.style.borderColor = '#ddd';
                        }
                    });
                    
                    if (emptyStatus) {
                        e.preventDefault();
                        alert('Mohon pilih status kehadiran untuk semua siswa!');
                    }
                });
            }
        });
        
        // Function to handle camera operations
        let faceRecognition = null;
        let stream = null;
        
        function stopCamera() {
            if (faceRecognition) {
                faceRecognition.stopCamera();
                stream = null;
            } else if (stream) {
                stream.getTracks().forEach(track => track.stop());
                video.srcObject = null;
                stream = null;
            }
            
            if (document.getElementById('camera-overlay')) {
                document.getElementById('camera-overlay').classList.remove('active');
            }
            
            // Reset recognition result
            if (document.getElementById('recognition-result')) {
                document.getElementById('recognition-result').style.display = 'none';
            }
            document.body.style.overflow = ''; // Kembalikan scroll
        }
    </script>
</body>
</html>