<?php
require_once '../config/database.php';
require_once '../config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$current_page = 'keuangan';

// Get user info
$stmt = $pdo->prepare("SELECT nama, jabatan FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user_info = $stmt->fetch();

// Get financial data
$keuangan_data = [];
try {
    $stmt = $pdo->query("
        SELECT k.*, s.nama as nama_siswa, s.kelas 
        FROM keuangan_siswa k
        JOIN siswa s ON k.siswa_id = s.id
        ORDER BY k.created_at DESC
        LIMIT 50
    ");
    $keuangan_data = $stmt->fetchAll();
} catch (PDOException $e) {
    $keuangan_data = [];
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['tambah_transaksi'])) {
        $siswa_id = $_POST['siswa_id'];
        $jenis = $_POST['jenis']; // kas atau tabungan
        $jenis_transaksi = $_POST['jenis_transaksi']; // masuk atau keluar
        $jumlah = $_POST['jumlah'];
        $keterangan = $_POST['keterangan'];
        
        try {
            $stmt = $pdo->prepare("
                INSERT INTO keuangan_siswa (siswa_id, jenis, jenis_transaksi, jumlah, keterangan, created_at)
                VALUES (?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$siswa_id, $jenis, $jenis_transaksi, $jumlah, $keterangan]);
            
            $success_message = "Transaksi berhasil ditambahkan!";
            
            // Refresh data
            $stmt = $pdo->query("
                SELECT k.*, s.nama as nama_siswa, s.kelas 
                FROM keuangan_siswa k
                JOIN siswa s ON k.siswa_id = s.id
                ORDER BY k.created_at DESC
                LIMIT 50
            ");
            $keuangan_data = $stmt->fetchAll();
            
        } catch (PDOException $e) {
            $error_message = "Error: " . $e->getMessage();
        }
    }
}

// Get list of students for dropdown
$siswa_list = [];
try {
    $stmt = $pdo->query("SELECT id, nama, kelas FROM siswa WHERE status = 'aktif' ORDER BY kelas, nama");
    $siswa_list = $stmt->fetchAll();
} catch (PDOException $e) {
    $siswa_list = [];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keuangan - Admin Panel</title>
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
        }

        .btn-primary {
            background: #3498db;
            color: white;
        }

        .btn-primary:hover {
            background: #2980b9;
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

        .badge-danger {
            background: #f8d7da;
            color: #721c24;
        }

        .badge-info {
            background: #d1ecf1;
            color: #0c5460;
        }

        .badge-warning {
            background: #fff3cd;
            color: #856404;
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
                <a href="keuangan.php" class="menu-item active">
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
                <h1>Keuangan</h1>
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

                <!-- Add Transaction Form -->
                <div class="form-container">
                    <h3 style="margin-bottom: 20px; color: #2c3e50;">
                        <i class="fas fa-plus-circle"></i> Tambah Transaksi
                    </h3>
                    <form method="POST">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="siswa_id">Siswa</label>
                                <select name="siswa_id" id="siswa_id" required>
                                    <option value="">Pilih Siswa</option>
                                    <?php foreach ($siswa_list as $siswa): ?>
                                        <option value="<?php echo $siswa['id']; ?>">
                                            <?php echo htmlspecialchars($siswa['nama'] . ' - Kelas ' . $siswa['kelas']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="jenis">Jenis</label>
                                <select name="jenis" id="jenis" required>
                                    <option value="">Pilih Jenis</option>
                                    <option value="kas">KAS</option>
                                    <option value="tabungan">Tabungan</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="jenis_transaksi">Jenis Transaksi</label>
                                <select name="jenis_transaksi" id="jenis_transaksi" required>
                                    <option value="">Pilih Jenis Transaksi</option>
                                    <option value="masuk">Masuk</option>
                                    <option value="keluar">Keluar</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="jumlah">Jumlah (Rp)</label>
                                <input type="number" name="jumlah" id="jumlah" min="0" step="1000" required>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="keterangan">Keterangan</label>
                                <textarea name="keterangan" id="keterangan" rows="3" placeholder="Keterangan transaksi..."></textarea>
                            </div>
                        </div>
                        <button type="submit" name="tambah_transaksi" class="btn btn-primary">
                            <i class="fas fa-save"></i> Simpan Transaksi
                        </button>
                    </form>
                </div>

                <!-- Transaction History -->
                <div class="table-container">
                    <div class="table-header">
                        <h3><i class="fas fa-history"></i> Riwayat Transaksi</h3>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Siswa</th>
                                <th>Kelas</th>
                                <th>Jenis</th>
                                <th>Transaksi</th>
                                <th>Jumlah</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($keuangan_data)): ?>
                                <tr>
                                    <td colspan="7" style="text-align: center; color: #666; padding: 30px;">
                                        <i class="fas fa-inbox"></i><br>
                                        Belum ada data transaksi
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($keuangan_data as $data): ?>
                                    <tr>
                                        <td><?php echo date('d/m/Y H:i', strtotime($data['created_at'])); ?></td>
                                        <td><?php echo htmlspecialchars($data['nama_siswa']); ?></td>
                                        <td><?php echo htmlspecialchars($data['kelas']); ?></td>
                                        <td>
                                            <span class="badge <?php echo $data['jenis'] == 'kas' ? 'badge-info' : 'badge-warning'; ?>">
                                                <?php echo strtoupper($data['jenis']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge <?php echo $data['jenis_transaksi'] == 'masuk' ? 'badge-success' : 'badge-danger'; ?>">
                                                <?php echo strtoupper($data['jenis_transaksi']); ?>
                                            </span>
                                        </td>
                                        <td>Rp <?php echo number_format($data['jumlah'], 0, ',', '.'); ?></td>
                                        <td><?php echo htmlspecialchars($data['keterangan'] ?? '-'); ?></td>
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
