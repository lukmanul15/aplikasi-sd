<?php
require_once '../../config/database.php';
require_once '../../config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

// Redirect ke halaman pilih kelas jika tidak ada kelas yang dipilih
if (!isset($_GET['kelas']) || empty($_GET['kelas'])) {
    header('Location: ../../pilih_kelas_keuangan.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$current_page = 'keuangan';
$filter_kelas = $_GET['kelas'];
$success_message = '';
$error_message = '';

// Proses tambah transaksi kas
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah_transaksi'])) {
    $siswa_id = $_POST['siswa_id'];
    $jenis_transaksi = $_POST['jenis_transaksi'];
    $jumlah = str_replace('.', '', $_POST['jumlah']); // Hapus titik dari format angka
    $keterangan = $_POST['keterangan'];
    
    // Validasi data
    if (empty($siswa_id) || empty($jenis_transaksi) || empty($jumlah)) {
        $error_message = "Siswa, jenis transaksi, dan jumlah wajib diisi!";
    } else {
        try {
            // Tambah transaksi kas
            $stmt = $pdo->prepare("
                INSERT INTO keuangan_siswa (siswa_id, jenis, jenis_transaksi, jumlah, keterangan, created_by)
                VALUES (?, 'kas', ?, ?, ?, ?)
            ");
            $stmt->execute([$siswa_id, $jenis_transaksi, $jumlah, $keterangan, $user_id]);
            $success_message = "Transaksi kas berhasil ditambahkan!";
        } catch (PDOException $e) {
            $error_message = "Error: " . $e->getMessage();
        }
    }
}

// Ambil daftar siswa berdasarkan kelas
$stmt = $pdo->prepare("
    SELECT id, nis, nama
    FROM siswa
    WHERE kelas = ? AND status = 'aktif'
    ORDER BY nama
");
$stmt->execute([$filter_kelas]);
$siswa_list = $stmt->fetchAll();

// Ambil riwayat transaksi kas untuk kelas ini
$stmt = $pdo->prepare("
    SELECT k.*, s.nama, s.nis, u.nama as created_by_name
    FROM keuangan_siswa k
    JOIN siswa s ON k.siswa_id = s.id
    JOIN users u ON k.created_by = u.id
    WHERE k.jenis = 'kas' AND s.kelas = ?
    ORDER BY k.created_at DESC
    LIMIT 50
");
$stmt->execute([$filter_kelas]);
$transaksi_list = $stmt->fetchAll();

// Hitung total kas kelas
$stmt = $pdo->prepare("
    SELECT 
        COALESCE(SUM(CASE WHEN k.jenis_transaksi = 'masuk' THEN k.jumlah ELSE 0 END), 0) as total_masuk,
        COALESCE(SUM(CASE WHEN k.jenis_transaksi = 'keluar' THEN k.jumlah ELSE 0 END), 0) as total_keluar
    FROM keuangan_siswa k
    JOIN siswa s ON k.siswa_id = s.id
    WHERE k.jenis = 'kas' AND s.kelas = ?
");
$stmt->execute([$filter_kelas]);
$kas_summary = $stmt->fetch();
$kas_saldo = $kas_summary['total_masuk'] - $kas_summary['total_keluar'];

// Hitung kontribusi kas per siswa
$stmt = $pdo->prepare("
    SELECT 
        s.id,
        s.nama,
        s.nis,
        COALESCE(SUM(CASE WHEN k.jenis_transaksi = 'masuk' THEN k.jumlah ELSE 0 END), 0) as total_setoran
    FROM siswa s
    LEFT JOIN keuangan_siswa k ON s.id = k.siswa_id AND k.jenis = 'kas' AND k.jenis_transaksi = 'masuk'
    WHERE s.kelas = ? AND s.status = 'aktif'
    GROUP BY s.id, s.nama, s.nis
    ORDER BY s.nama
");
$stmt->execute([$filter_kelas]);
$kontribusi_list = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kas Kelas <?php echo htmlspecialchars($filter_kelas); ?> - Aplikasi Guru SD</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../../assets/css/dashboard.css" rel="stylesheet">
    <style>
        body {
            padding-bottom: 70px; /* Memberikan ruang untuk bottom nav */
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
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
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
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #e0e0e0;
        }
        
        th {
            background: #f8f9fa;
            font-weight: 600;
            color: #333;
        }
        
        .badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .badge.masuk {
            background: #e8f5e8;
            color: #2e7d32;
        }
        
        .badge.keluar {
            background: #ffebee;
            color: #c62828;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 600;
            animation: fadeInOut 5s forwards;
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
        
        @keyframes fadeInOut {
            0% { opacity: 0; }
            10% { opacity: 1; }
            80% { opacity: 1; }
            100% { opacity: 0; display: none; }
        }
        
        .summary-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            padding: 20px;
            margin-bottom: 30px;
        }
        
        .summary-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .summary-header h3 {
            margin: 0;
            color: #333;
            font-size: 18px;
        }
        
        .summary-header .icon {
            width: 40px;
            height: 40px;
            background: rgba(76, 175, 80, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .summary-header .icon i {
            color: #4CAF50;
            font-size: 20px;
        }
        
        .summary-body {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }
        
        .summary-item {
            text-align: center;
        }
        
        .summary-item .label {
            color: #666;
            margin-bottom: 5px;
            font-size: 14px;
        }
        
        .summary-item .value {
            font-size: 24px;
            font-weight: 700;
        }
        
        .summary-item .value.masuk {
            color: #4CAF50;
        }
        
        .summary-item .value.keluar {
            color: #F44336;
        }
        
        .summary-item .value.saldo {
            color: #2E7D32;
        }
        
        .kontribusi-cards {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .kontribusi-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            padding: 20px;
            transition: transform 0.3s ease;
        }
        
        .kontribusi-card:hover {
            transform: translateY(-5px);
        }
        
        .kontribusi-card .siswa-info {
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .kontribusi-card .siswa-info h4 {
            margin: 0 0 5px 0;
            color: #333;
        }
        
        .kontribusi-card .siswa-info .nis {
            color: #666;
            font-size: 14px;
        }
        
        .kontribusi-card .kontribusi-info {
            display: flex;
            justify-content: space-between;
        }
        
        .kontribusi-card .kontribusi-info .label {
            color: #333;
            font-weight: 600;
        }
        
        .kontribusi-card .kontribusi-info .amount {
            color: #4CAF50;
            font-weight: 700;
            font-size: 18px;
        }
        
        .tabs {
            display: flex;
            margin-bottom: 20px;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .tab {
            padding: 10px 20px;
            cursor: pointer;
            border-bottom: 3px solid transparent;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .tab.active {
            border-bottom-color: #4CAF50;
            color: #4CAF50;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
    </style>
</head>
<body>
    <div class="main-content">
        <!-- Header Kas -->
        <div style="position: relative; margin-bottom: 30px;">
            <!-- Header Background with Wave -->
            <div style="background: linear-gradient(135deg, #4CAF50 0%, #1B5E20 100%); height: 180px; border-radius: 0 0 30px 30px; position: relative; overflow: hidden;">
                <div style="position: absolute; bottom: 0; left: 0; width: 100%; height: 40px;">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320" style="position: absolute; bottom: 0;">
                        <path fill="white" fill-opacity="1" d="M0,224L48,213.3C96,203,192,181,288,181.3C384,181,480,203,576,202.7C672,203,768,181,864,181.3C960,181,1056,203,1152,202.7C1248,203,1344,181,1392,170.7L1440,160L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path>
                    </svg>
                </div>
                
                <!-- Finance Icons Background -->
                <div style="position: absolute; top: 10px; right: 20px; opacity: 0.2;">
                    <i class="fas fa-wallet" style="font-size: 40px; color: white; margin-right: 15px;"></i>
                    <i class="fas fa-coins" style="font-size: 35px; color: white; margin-right: 15px;"></i>
                    <i class="fas fa-money-bill-wave" style="font-size: 30px; color: white;"></i>
                </div>
            </div>
            
            <!-- Content Overlay -->
            <div style="position: absolute; top: 0; left: 0; width: 100%; padding: 20px; display: flex; justify-content: space-between; align-items: flex-start;">
                <div>
                    <h1 style="color: white; font-size: 28px; margin: 0; text-shadow: 1px 1px 3px rgba(0,0,0,0.2);">
                        <i class="fas fa-wallet" style="margin-right: 10px;"></i>Uang Kas
                    </h1>
                    <p style="color: white; margin: 5px 0 0; font-size: 14px; opacity: 0.9;">
                        Kelas <?php echo htmlspecialchars($filter_kelas); ?>
                    </p>
                </div>
                <div>
                    <a href="kelas.php?kelas=<?php echo urlencode($filter_kelas); ?>" style="color: white; text-decoration: none; display: inline-flex; align-items: center; background: rgba(255,255,255,0.2); padding: 8px 15px; border-radius: 20px; font-size: 14px;">
                        <i class="fas fa-arrow-left" style="margin-right: 5px;"></i> Kembali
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

            <!-- Ringkasan Kas -->
            <div class="summary-card">
                <div class="summary-header">
                    <h3>Ringkasan Kas Kelas <?php echo htmlspecialchars($filter_kelas); ?></h3>
                    <div class="icon">
                        <i class="fas fa-wallet"></i>
                    </div>
                </div>
                <div class="summary-body">
                    <div class="summary-item">
                        <div class="label">Total Pemasukan</div>
                        <div class="value masuk">Rp <?php echo number_format($kas_summary['total_masuk'], 0, ',', '.'); ?></div>
                    </div>
                    <div class="summary-item">
                        <div class="label">Total Pengeluaran</div>
                        <div class="value keluar">Rp <?php echo number_format($kas_summary['total_keluar'], 0, ',', '.'); ?></div>
                    </div>
                    <div class="summary-item">
                        <div class="label">Saldo Kas</div>
                        <div class="value saldo">Rp <?php echo number_format($kas_saldo, 0, ',', '.'); ?></div>
                    </div>
                </div>
            </div>

            <div class="tabs">
                <div class="tab active" data-tab="tambah">Tambah Transaksi</div>
                <div class="tab" data-tab="kontribusi">Kontribusi Siswa</div>
                <div class="tab" data-tab="riwayat">Riwayat Transaksi</div>
            </div>

            <!-- Tab Tambah Transaksi -->
            <div class="tab-content active" id="tambah">
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-plus-circle"></i> Tambah Transaksi Kas</h3>
                    </div>
                    
                    <form method="POST">
                        <input type="hidden" name="tambah_transaksi" value="1">
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="siswa_id">Pilih Siswa:</label>
                                <select name="siswa_id" id="siswa_id" required>
                                    <option value="">-- Pilih Siswa --</option>
                                    <?php foreach ($siswa_list as $siswa): ?>
                                        <option value="<?php echo $siswa['id']; ?>">
                                            <?php echo htmlspecialchars($siswa['nama']) . ' (' . htmlspecialchars($siswa['nis']) . ')'; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="jenis_transaksi">Jenis Transaksi:</label>
                                <select name="jenis_transaksi" id="jenis_transaksi" required>
                                    <option value="">-- Pilih Jenis Transaksi --</option>
                                    <option value="masuk">Pemasukan</option>
                                    <option value="keluar">Pengeluaran</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="jumlah">Jumlah (Rp):</label>
                                <input type="text" name="jumlah" id="jumlah" required class="currency">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="keterangan">Keterangan:</label>
                            <textarea name="keterangan" id="keterangan" rows="3"></textarea>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Simpan Transaksi
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Tab Kontribusi Siswa -->
            <div class="tab-content" id="kontribusi">
                <div class="kontribusi-cards">
                    <?php foreach ($kontribusi_list as $kontribusi): ?>
                        <div class="kontribusi-card">
                            <div class="siswa-info">
                                <h4><?php echo htmlspecialchars($kontribusi['nama']); ?></h4>
                                <div class="nis">NIS: <?php echo htmlspecialchars($kontribusi['nis']); ?></div>
                            </div>
                            <div class="kontribusi-info">
                                <span class="label">Total Setoran Kas:</span>
                                <span class="amount">Rp <?php echo number_format($kontribusi['total_setoran'], 0, ',', '.'); ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Tab Riwayat Transaksi -->
            <div class="tab-content" id="riwayat">
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-history"></i> Riwayat Transaksi Kas</h3>
                    </div>
                    
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Siswa</th>
                                    <th>Transaksi</th>
                                    <th>Jumlah</th>
                                    <th>Keterangan</th>
                                    <th>Diinput Oleh</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($transaksi_list)): ?>
                                    <tr>
                                        <td colspan="6" style="text-align: center; padding: 40px;">
                                            <i class="fas fa-inbox" style="font-size: 48px; color: #ccc; margin-bottom: 10px;"></i><br>
                                            Belum ada transaksi kas
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($transaksi_list as $transaksi): ?>
                                        <tr>
                                            <td><?php echo date('d/m/Y H:i', strtotime($transaksi['created_at'])); ?></td>
                                            <td><?php echo htmlspecialchars($transaksi['nama']) . ' (' . htmlspecialchars($transaksi['nis']) . ')'; ?></td>
                                            <td>
                                                <span class="badge <?php echo $transaksi['jenis_transaksi']; ?>">
                                                    <?php echo $transaksi['jenis_transaksi'] == 'masuk' ? 'Pemasukan' : 'Pengeluaran'; ?>
                                                </span>
                                            </td>
                                            <td>Rp <?php echo number_format($transaksi['jumlah'], 0, ',', '.'); ?></td>
                                            <td><?php echo htmlspecialchars($transaksi['keterangan']); ?></td>
                                            <td><?php echo htmlspecialchars($transaksi['created_by_name']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bottom Navigation -->
    <nav class="bottom-nav">
        <a href="../../index.php" class="nav-item">
            <i class="fas fa-home"></i>
            <span>Home</span>
        </a>
        <a href="../../absen.php" class="nav-item">
            <i class="fas fa-user-check"></i>
            <span>Absensi</span>
        </a>
        <a href="../../keuangan.php" class="nav-item active">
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

    <script>
        // Format currency input
        document.addEventListener('DOMContentLoaded', function() {
            // Tab functionality
            const tabs = document.querySelectorAll('.tab');
            const tabContents = document.querySelectorAll('.tab-content');
            
            tabs.forEach(tab => {
                tab.addEventListener('click', function() {
                    const tabId = this.getAttribute('data-tab');
                    
                    // Remove active class from all tabs and contents
                    tabs.forEach(t => t.classList.remove('active'));
                    tabContents.forEach(c => c.classList.remove('active'));
                    
                    // Add active class to current tab and content
                    this.classList.add('active');
                    document.getElementById(tabId).classList.add('active');
                });
            });
            
            // Format currency input
            const currencyInput = document.querySelector('.currency');
            if (currencyInput) {
                currencyInput.addEventListener('input', function(e) {
                    let value = this.value.replace(/\D/g, '');
                    if (value === '') return;
                    
                    value = parseInt(value, 10);
                    this.value = value.toLocaleString('id-ID');
                });
            }
            
            // Script untuk menghilangkan notifikasi secara otomatis
            const alerts = document.querySelectorAll('.alert');
            if (alerts.length > 0) {
                setTimeout(function() {
                    alerts.forEach(function(alert) {
                        alert.style.display = 'none';
                    });
                }, 5000); // Hilang setelah 5 detik
            }
        });
    </script>
</body>
</html>