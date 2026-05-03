<?php
require_once '../config/database.php';
require_once '../config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$current_page = 'data_siswa';

// Get user info
$stmt = $pdo->prepare("SELECT nama, jabatan FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user_info = $stmt->fetch();

// Get students data
$siswa_data = [];
$search = isset($_GET['search']) ? $_GET['search'] : '';
$kelas_filter = isset($_GET['kelas']) ? $_GET['kelas'] : '';

try {
    $query = "SELECT * FROM siswa WHERE 1=1";
    $params = [];
    
    if (!empty($search)) {
        $query .= " AND (nama LIKE ? OR nis LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    
    if (!empty($kelas_filter)) {
        $query .= " AND kelas = ?";
        $params[] = $kelas_filter;
    }
    
    $query .= " ORDER BY kelas, nama";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $siswa_data = $stmt->fetchAll();
} catch (PDOException $e) {
    $siswa_data = [];
}

// Get list of classes for filter
$kelas_list = [];
try {
    $stmt = $pdo->query("SELECT DISTINCT kelas FROM siswa ORDER BY kelas");
    $kelas_list = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    $kelas_list = [];
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['tambah_siswa'])) {
        $nis = $_POST['nis'];
        $nama = $_POST['nama'];
        $kelas = $_POST['kelas'];
        $jenis_kelamin = $_POST['jenis_kelamin'];
        $tanggal_lahir = $_POST['tanggal_lahir'];
        $alamat = $_POST['alamat'];
        $nama_ortu = $_POST['nama_ortu'];
        $no_hp_ortu = $_POST['no_hp_ortu'];
        
        try {
            $stmt = $pdo->prepare("
                INSERT INTO siswa (nis, nama, kelas, jenis_kelamin, tanggal_lahir, alamat, nama_ortu, no_hp_ortu, status, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'aktif', NOW())
            ");
            $stmt->execute([$nis, $nama, $kelas, $jenis_kelamin, $tanggal_lahir, $alamat, $nama_ortu, $no_hp_ortu]);
            
            $success_message = "Data siswa berhasil ditambahkan!";
            
            // Refresh data
            $stmt = $pdo->prepare($query);
            $stmt->execute($params);
            $siswa_data = $stmt->fetchAll();
            
        } catch (PDOException $e) {
            $error_message = "Error: " . $e->getMessage();
        }
    }
    
    if (isset($_POST['update_status'])) {
        $siswa_id = $_POST['siswa_id'];
        $status = $_POST['status'];
        
        try {
            $stmt = $pdo->prepare("UPDATE siswa SET status = ? WHERE id = ?");
            $stmt->execute([$status, $siswa_id]);
            
            $success_message = "Status siswa berhasil diupdate!";
            
            // Refresh data
            $stmt = $pdo->prepare($query);
            $stmt->execute($params);
            $siswa_data = $stmt->fetchAll();
            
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
    <title>Data Siswa - Admin Panel</title>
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

        /* Search and Filter */
        .search-filter {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            display: flex;
            gap: 15px;
            align-items: end;
        }

        .search-group {
            flex: 1;
        }

        .search-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #2c3e50;
        }

        .search-group input,
        .search-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }

        /* Form Styles */
        .form-container {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }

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
            text-decoration: none;
            display: inline-block;
            text-align: center;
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
                <a href="data_siswa.php" class="menu-item active">
                    <i class="fas fa-users"></i>
                    Data Siswa
                </a>
                <a href="data_guru.php" class="menu-item">
                    <i class="fas fa-chalkboard-teacher"></i>
                    Data Guru
                </a>
                <a href="kelola_absensi_guru.php" class="menu-item">
                    <i class="fas fa-clipboard-check"></i>
                    Kelola Absensi Guru
                </a>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <div class="header">
                <h1>Data Siswa</h1>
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

                <!-- Search and Filter -->
                <form method="GET" class="search-filter">
                    <div class="search-group">
                        <label for="search">Cari Siswa</label>
                        <input type="text" name="search" id="search" placeholder="Nama atau NIS..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="search-group">
                        <label for="kelas">Filter Kelas</label>
                        <select name="kelas" id="kelas">
                            <option value="">Semua Kelas</option>
                            <?php foreach ($kelas_list as $kelas): ?>
                                <option value="<?php echo $kelas; ?>" <?php echo $kelas_filter == $kelas ? 'selected' : ''; ?>>
                                    Kelas <?php echo $kelas; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Cari
                    </button>
                </form>

                <!-- Add Student Form -->
                <div class="form-container">
                    <h3 style="margin-bottom: 20px; color: #2c3e50;">
                        <i class="fas fa-user-plus"></i> Tambah Siswa Baru
                    </h3>
                    <form method="POST">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="nis">NIS</label>
                                <input type="text" name="nis" id="nis" required>
                            </div>
                            <div class="form-group">
                                <label for="nama">Nama Lengkap</label>
                                <input type="text" name="nama" id="nama" required>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="kelas">Kelas</label>
                                <select name="kelas" id="kelas" required>
                                    <option value="">Pilih Kelas</option>
                                    <option value="1A">1A</option>
                                    <option value="1B">1B</option>
                                    <option value="2A">2A</option>
                                    <option value="2B">2B</option>
                                    <option value="3A">3A</option>
                                    <option value="3B">3B</option>
                                    <option value="4A">4A</option>
                                    <option value="4B">4B</option>
                                    <option value="5A">5A</option>
                                    <option value="5B">5B</option>
                                    <option value="6A">6A</option>
                                    <option value="6B">6B</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="jenis_kelamin">Jenis Kelamin</label>
                                <select name="jenis_kelamin" id="jenis_kelamin" required>
                                    <option value="">Pilih Jenis Kelamin</option>
                                    <option value="L">Laki-laki</option>
                                    <option value="P">Perempuan</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="tanggal_lahir">Tanggal Lahir</label>
                                <input type="date" name="tanggal_lahir" id="tanggal_lahir" required>
                            </div>
                            <div class="form-group">
                                <label for="nama_ortu">Nama Orang Tua</label>
                                <input type="text" name="nama_ortu" id="nama_ortu" required>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="no_hp_ortu">No. HP Orang Tua</label>
                                <input type="text" name="no_hp_ortu" id="no_hp_ortu">
                            </div>
                            <div class="form-group">
                                <label for="alamat">Alamat</label>
                                <textarea name="alamat" id="alamat" rows="2" placeholder="Alamat lengkap..."></textarea>
                            </div>
                        </div>
                        <button type="submit" name="tambah_siswa" class="btn btn-primary">
                            <i class="fas fa-save"></i> Simpan Data Siswa
                        </button>
                    </form>
                </div>

                <!-- Students Data -->
                <div class="table-container">
                    <div class="table-header">
                        <h3><i class="fas fa-users"></i> Daftar Siswa</h3>
                        <div style="color: #666; font-size: 14px;">
                            Total: <?php echo count($siswa_data); ?> siswa
                        </div>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>NIS</th>
                                <th>Nama</th>
                                <th>Kelas</th>
                                <th>JK</th>
                                <th>Tanggal Lahir</th>
                                <th>Orang Tua</th>
                                <th>No. HP</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($siswa_data)): ?>
                                <tr>
                                    <td colspan="9" style="text-align: center; color: #666; padding: 30px;">
                                        <i class="fas fa-users"></i><br>
                                        <?php echo !empty($search) || !empty($kelas_filter) ? 'Tidak ada siswa yang sesuai dengan pencarian' : 'Belum ada data siswa'; ?>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($siswa_data as $siswa): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($siswa['nis']); ?></td>
                                        <td><?php echo htmlspecialchars($siswa['nama']); ?></td>
                                        <td><?php echo htmlspecialchars($siswa['kelas']); ?></td>
                                        <td><?php echo $siswa['jenis_kelamin']; ?></td>
                                        <td><?php echo date('d/m/Y', strtotime($siswa['tanggal_lahir'])); ?></td>
                                        <td><?php echo htmlspecialchars($siswa['nama_ortu']); ?></td>
                                        <td><?php echo htmlspecialchars($siswa['no_hp_ortu'] ?? '-'); ?></td>
                                        <td>
                                            <span class="badge <?php echo $siswa['status'] == 'aktif' ? 'badge-success' : 'badge-warning'; ?>">
                                                <?php echo strtoupper($siswa['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="siswa_id" value="<?php echo $siswa['id']; ?>">
                                                <select name="status" onchange="this.form.submit()" class="btn btn-sm">
                                                    <option value="aktif" <?php echo $siswa['status'] == 'aktif' ? 'selected' : ''; ?>>Aktif</option>
                                                    <option value="nonaktif" <?php echo $siswa['status'] == 'nonaktif' ? 'selected' : ''; ?>>Non-Aktif</option>
                                                    <option value="lulus" <?php echo $siswa['status'] == 'lulus' ? 'selected' : ''; ?>>Lulus</option>
                                                </select>
                                                <input type="hidden" name="update_status" value="1">
                                            </form>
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
</body>
</html>
