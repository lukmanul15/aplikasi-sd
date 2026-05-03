<?php
require_once '../config/database.php';
require_once '../config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$current_page = 'kelola_absensi_guru';

// Get user info
$stmt = $pdo->prepare("SELECT nama, jabatan FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user_info = $stmt->fetch();

// Get attendance data with filters
$absensi_data = [];
$tanggal_filter = isset($_GET['tanggal']) ? $_GET['tanggal'] : date('Y-m-d');
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$guru_filter = isset($_GET['guru']) ? $_GET['guru'] : '';

try {
    $query = "
        SELECT a.*, g.nama as nama_guru, g.nip, g.status as status_guru, g.kelas, g.mata_pelajaran
        FROM absensi_guru a
        JOIN guru g ON a.guru_id = g.id
        WHERE 1=1
    ";
    $params = [];
    
    if (!empty($tanggal_filter)) {
        $query .= " AND DATE(a.tanggal) = ?";
        $params[] = $tanggal_filter;
    }
    
    if (!empty($status_filter)) {
        $query .= " AND a.status = ?";
        $params[] = $status_filter;
    }
    
    if (!empty($guru_filter)) {
        $query .= " AND a.guru_id = ?";
        $params[] = $guru_filter;
    }
    
    $query .= " ORDER BY a.tanggal DESC, a.waktu_masuk DESC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $absensi_data = $stmt->fetchAll();
} catch (PDOException $e) {
    $absensi_data = [];
}

// Get list of teachers for filter
$guru_list = [];
try {
    $stmt = $pdo->query("SELECT id, nama, nip FROM guru WHERE status_aktif = 'aktif' ORDER BY nama");
    $guru_list = $stmt->fetchAll();
} catch (PDOException $e) {
    $guru_list = [];
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_status'])) {
        $absensi_id = $_POST['absensi_id'];
        $new_status = $_POST['new_status'];
        $keterangan_admin = $_POST['keterangan_admin'];
        
        try {
            $stmt = $pdo->prepare("
                UPDATE absensi_guru 
                SET status = ?, keterangan_admin = ?, updated_by = ?, updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$new_status, $keterangan_admin, $user_id, $absensi_id]);
            
            $success_message = "Status absensi berhasil diupdate!";
            
            // Refresh data
            $stmt = $pdo->prepare($query);
            $stmt->execute($params);
            $absensi_data = $stmt->fetchAll();
            
        } catch (PDOException $e) {
            $error_message = "Error: " . $e->getMessage();
        }
    }
    
    if (isset($_POST['delete_absensi'])) {
        $absensi_id = $_POST['absensi_id'];
        
        try {
            // Get photo path before deleting
            $stmt = $pdo->prepare("SELECT foto_path FROM absensi_guru WHERE id = ?");
            $stmt->execute([$absensi_id]);
            $foto_data = $stmt->fetch();
            
            // Delete from database
            $stmt = $pdo->prepare("DELETE FROM absensi_guru WHERE id = ?");
            $stmt->execute([$absensi_id]);
            
            // Delete photo file if exists
            if ($foto_data && $foto_data['foto_path'] && file_exists('../' . $foto_data['foto_path'])) {
                unlink('../' . $foto_data['foto_path']);
            }
            
            $success_message = "Data absensi berhasil dihapus!";
            
            // Refresh data
            $stmt = $pdo->prepare($query);
            $stmt->execute($params);
            $absensi_data = $stmt->fetchAll();
            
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
    <title>Kelola Absensi Guru - Admin Panel</title>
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

        /* Filter Section */
        .filter-section {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }

        .filter-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
        }

        .filter-group label {
            margin-bottom: 5px;
            font-weight: 500;
            color: #2c3e50;
        }

        .filter-group input,
        .filter-group select {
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
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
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

        .btn-warning {
            background: #f39c12;
            color: white;
        }

        .btn-warning:hover {
            background: #e67e22;
        }

        .btn-danger {
            background: #e74c3c;
            color: white;
        }

        .btn-danger:hover {
            background: #c0392b;
        }

        .btn-sm {
            padding: 6px 12px;
            font-size: 12px;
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

        .badge-primary {
            background: #cce5ff;
            color: #004085;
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

        .photo-preview {
            width: 50px;
            height: 50px;
            border-radius: 5px;
            object-fit: cover;
            cursor: pointer;
        }

        .photo-modal {
            display: none;
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.8);
        }

        .photo-modal-content {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            max-width: 90%;
            max-height: 90%;
        }

        .photo-modal img {
            width: 100%;
            height: auto;
            border-radius: 10px;
        }

        .close-modal {
            position: absolute;
            top: 15px;
            right: 35px;
            color: #f1f1f1;
            font-size: 40px;
            font-weight: bold;
            cursor: pointer;
        }

        .close-modal:hover {
            color: #bbb;
        }

        .action-buttons {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }

        .edit-form {
            display: none;
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-top: 10px;
        }

        .edit-form.active {
            display: block;
        }

        .edit-form select,
        .edit-form textarea {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            margin-bottom: 10px;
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
                <a href="kelola_absensi_guru.php" class="menu-item active">
                    <i class="fas fa-clipboard-check"></i>
                    Kelola Absensi Guru
                </a>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <div class="header">
                <h1>Kelola Absensi Guru</h1>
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

                <!-- Filter Section -->
                <div class="filter-section">
                    <h3 style="margin-bottom: 20px; color: #2c3e50;">
                        <i class="fas fa-filter"></i> Filter Data Absensi
                    </h3>
                    <form method="GET">
                        <div class="filter-row">
                            <div class="filter-group">
                                <label for="tanggal">Tanggal</label>
                                <input type="date" name="tanggal" id="tanggal" value="<?php echo $tanggal_filter; ?>">
                            </div>
                            <div class="filter-group">
                                <label for="guru">Guru</label>
                                <select name="guru" id="guru">
                                    <option value="">Semua Guru</option>
                                    <?php foreach ($guru_list as $guru): ?>
                                        <option value="<?php echo $guru['id']; ?>" <?php echo $guru_filter == $guru['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($guru['nama'] . ' - ' . $guru['nip']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="filter-group">
                                <label for="status">Status</label>
                                <select name="status" id="status">
                                    <option value="">Semua Status</option>
                                    <option value="hadir" <?php echo $status_filter == 'hadir' ? 'selected' : ''; ?>>Hadir</option>
                                    <option value="izin" <?php echo $status_filter == 'izin' ? 'selected' : ''; ?>>Izin</option>
                                    <option value="sakit" <?php echo $status_filter == 'sakit' ? 'selected' : ''; ?>>Sakit</option>
                                    <option value="alpha" <?php echo $status_filter == 'alpha' ? 'selected' : ''; ?>>Alpha</option>
                                </select>
                            </div>
                            <div class="filter-group" style="justify-content: end; display: flex; align-items: end;">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search"></i> Filter
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Attendance Data Table -->
                <div class="table-container">
                    <div class="table-header">
                        <h3><i class="fas fa-list"></i> Data Absensi Guru</h3>
                        <div style="color: #666; font-size: 14px;">
                            Total: <?php echo count($absensi_data); ?> data
                        </div>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>NIP</th>
                                <th>Nama Guru</th>
                                <th>Status Guru</th>
                                <th>Waktu Masuk</th>
                                <th>Waktu Keluar</th>
                                <th>Status</th>
                                <th>Foto</th>
                                <th>Keterangan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($absensi_data)): ?>
                                <tr>
                                    <td colspan="10" style="text-align: center; color: #666; padding: 30px;">
                                        <i class="fas fa-clipboard-check"></i><br>
                                        Tidak ada data absensi untuk filter yang dipilih
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($absensi_data as $absensi): ?>
                                    <tr>
                                        <td><?php echo date('d/m/Y', strtotime($absensi['tanggal'])); ?></td>
                                        <td><?php echo htmlspecialchars($absensi['nip']); ?></td>
                                        <td><?php echo htmlspecialchars($absensi['nama_guru']); ?></td>
                                        <td>
                                            <span class="badge <?php echo $absensi['status_guru'] == 'walikelas' ? 'badge-primary' : 'badge-info'; ?>">
                                                <?php echo $absensi['status_guru'] == 'walikelas' ? 'Wali Kelas' : 'Guru Mapel'; ?>
                                            </span>
                                            <?php if ($absensi['kelas']): ?>
                                                <br><small><?php echo htmlspecialchars($absensi['kelas']); ?></small>
                                            <?php endif; ?>
                                            <?php if ($absensi['mata_pelajaran']): ?>
                                                <br><small><?php echo htmlspecialchars($absensi['mata_pelajaran']); ?></small>
                                            <?php endif; ?>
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
                                                <img src="../<?php echo $absensi['foto_path']; ?>" alt="Foto Absensi" class="photo-preview" onclick="openPhotoModal('../<?php echo $absensi['foto_path']; ?>')">
                                            <?php else: ?>
                                                -
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div><?php echo htmlspecialchars($absensi['keterangan'] ?? '-'); ?></div>
                                            <?php if ($absensi['keterangan_admin']): ?>
                                                <small style="color: #007A0E; font-weight: 500;">
                                                    Admin: <?php echo htmlspecialchars($absensi['keterangan_admin']); ?>
                                                </small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <button type="button" class="btn btn-warning btn-sm" onclick="toggleEditForm(<?php echo $absensi['id']; ?>)">
                                                    <i class="fas fa-edit"></i> Edit
                                                </button>
                                                <form method="POST" style="display: inline;" onsubmit="return confirm('Yakin ingin menghapus data absensi ini?')">
                                                    <input type="hidden" name="absensi_id" value="<?php echo $absensi['id']; ?>">
                                                    <button type="submit" name="delete_absensi" class="btn btn-danger btn-sm">
                                                        <i class="fas fa-trash"></i> Hapus
                                                    </button>
                                                </form>
                                            </div>

                                            <!-- Edit Form -->
                                            <div id="edit-form-<?php echo $absensi['id']; ?>" class="edit-form">
                                                <form method="POST">
                                                    <input type="hidden" name="absensi_id" value="<?php echo $absensi['id']; ?>">
                                                    <select name="new_status" required>
                                                        <option value="hadir" <?php echo $absensi['status'] == 'hadir' ? 'selected' : ''; ?>>Hadir</option>
                                                        <option value="izin" <?php echo $absensi['status'] == 'izin' ? 'selected' : ''; ?>>Izin</option>
                                                        <option value="sakit" <?php echo $absensi['status'] == 'sakit' ? 'selected' : ''; ?>>Sakit</option>
                                                        <option value="alpha" <?php echo $absensi['status'] == 'alpha' ? 'selected' : ''; ?>>Alpha</option>
                                                    </select>
                                                    <textarea name="keterangan_admin" placeholder="Keterangan admin..." rows="2"><?php echo htmlspecialchars($absensi['keterangan_admin'] ?? ''); ?></textarea>
                                                    <div style="display: flex; gap: 10px;">
                                                        <button type="submit" name="update_status" class="btn btn-success btn-sm">
                                                            <i class="fas fa-save"></i> Simpan
                                                        </button>
                                                        <button type="button" class="btn btn-secondary btn-sm" onclick="toggleEditForm(<?php echo $absensi['id']; ?>)">
                                                            <i class="fas fa-times"></i> Batal
                                                        </button>
                                                    </div>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Photo Modal -->
    <div id="photoModal" class="photo-modal">
        <span class="close-modal" onclick="closePhotoModal()">&times;</span>
        <div class="photo-modal-content">
            <img id="modalPhoto" src="" alt="Foto Absensi">
        </div>
    </div>

    <script>
        // Photo modal functions
        function openPhotoModal(photoSrc) {
            document.getElementById('modalPhoto').src = photoSrc;
            document.getElementById('photoModal').style.display = 'block';
        }

        function closePhotoModal() {
            document.getElementById('photoModal').style.display = 'none';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('photoModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }

        // Edit form toggle
        function toggleEditForm(absensiId) {
            const editForm = document.getElementById('edit-form-' + absensiId);
            if (editForm.classList.contains('active')) {
                editForm.classList.remove('active');
            } else {
                // Close all other edit forms
                const allEditForms = document.querySelectorAll('.edit-form');
                allEditForms.forEach(form => form.classList.remove('active'));

                // Open this edit form
                editForm.classList.add('active');
            }
        }

        // Auto-refresh every 30 seconds
        setInterval(function() {
            // Only refresh if no edit forms are open
            const activeEditForms = document.querySelectorAll('.edit-form.active');
            if (activeEditForms.length === 0) {
                location.reload();
            }
        }, 30000);
    </script>
</body>
</html>
