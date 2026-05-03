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

// Get financial summary untuk kelas tertentu
$stmt = $pdo->prepare("
    SELECT 
        k.jenis,
        k.jenis_transaksi,
        SUM(k.jumlah) as total
    FROM keuangan_siswa k
    JOIN siswa s ON k.siswa_id = s.id
    WHERE s.kelas = ?
    GROUP BY k.jenis, k.jenis_transaksi
");
$stmt->execute([$filter_kelas]);
$summary_data = $stmt->fetchAll();

$financial_summary = [
    'kas_masuk' => 0,
    'kas_keluar' => 0,
    'tabungan_masuk' => 0,
    'tabungan_keluar' => 0
];

foreach ($summary_data as $data) {
    $key = $data['jenis'] . '_' . $data['jenis_transaksi'];
    $financial_summary[$key] = $data['total'];
}

$kas_saldo = $financial_summary['kas_masuk'] - $financial_summary['kas_keluar'];
$tabungan_saldo = $financial_summary['tabungan_masuk'] - $financial_summary['tabungan_keluar'];

// Get recent transactions untuk kelas tertentu
$stmt = $pdo->prepare("
    SELECT k.*, s.nama, s.nis, s.kelas, u.nama as created_by_name
    FROM keuangan_siswa k
    JOIN siswa s ON k.siswa_id = s.id
    JOIN users u ON k.created_by = u.id
    WHERE s.kelas = ?
    ORDER BY k.created_at DESC
    LIMIT 10
");
$stmt->execute([$filter_kelas]);
$recent_transactions = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keuangan Kelas <?php echo htmlspecialchars($filter_kelas); ?> - Aplikasi Guru SD</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../../assets/css/dashboard.css" rel="stylesheet">
    <style>
        .finance-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .summary-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .summary-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .summary-card.kas {
            border-left: 5px solid #4CAF50;
        }
        
        .summary-card.tabungan {
            border-left: 5px solid #2196F3;
        }
        
        .summary-card h3 {
            margin: 0 0 10px 0;
            color: #333;
            font-size: 18px;
        }
        
        .summary-card .amount {
            font-size: 24px;
            font-weight: bold;
            color: #2E7D32;
        }
        
        .menu-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin: 40px 0;
        }
        
        .menu-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            text-decoration: none;
            color: inherit;
        }
        
        .menu-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.15);
        }
        
        .menu-card-header {
            padding: 20px;
            background: #f8f9fa;
            border-bottom: 1px solid #e0e0e0;
            text-align: center;
        }
        
        .menu-card-header h3 {
            margin: 0;
            color: #333;
            font-size: 20px;
        }
        
        .menu-card-body {
            padding: 30px;
            text-align: center;
        }
        
        .menu-icon {
            font-size: 48px;
            margin-bottom: 20px;
        }
        
        .menu-card.kas .menu-icon {
            color: #4CAF50;
        }
        
        .menu-card.tabungan .menu-icon {
            color: #2196F3;
        }
        
        .menu-card.laporan .menu-icon {
            color: #FF9800;
        }
        
        .menu-card p {
            color: #666;
            margin-bottom: 20px;
        }
        
        .menu-btn {
            display: inline-block;
            padding: 10px 20px;
            background: #f0f0f0;
            border-radius: 5px;
            font-weight: 600;
            transition: background 0.3s ease;
        }
        
        .menu-card.kas:hover .menu-btn {
            background: #4CAF50;
            color: white;
        }
        
        .menu-card.tabungan:hover .menu-btn {
            background: #2196F3;
            color: white;
        }
        
        .menu-card.laporan:hover .menu-btn {
            background: #FF9800;
            color: white;
        }
        
        .transactions-table {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-top: 30px;
        }
        
        .transactions-table h3 {
            padding: 20px 30px;
            margin: 0;
            background: #f8f9fa;
            border-bottom: 1px solid #e0e0e0;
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
        
        .badge.kas {
            background: #e8f5e8;
            color: #2e7d32;
        }
        
        .badge.tabungan {
            background: #e3f2fd;
            color: #1565c0;
        }
    </style>
</head>
<body>

    <div class="main-content">
        <!-- Header Keuangan -->
        <div style="position: relative; margin-bottom: 30px;">
            <!-- Header Background with Wave -->
            <div style="background: linear-gradient(135deg, #FFD700 0%, #FFA500 100%); height: 180px; border-radius: 0 0 30px 30px; position: relative; overflow: hidden;">
                <div style="position: absolute; bottom: 0; left: 0; width: 100%; height: 40px;">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320" style="position: absolute; bottom: 0;">
                        <path fill="white" fill-opacity="1" d="M0,224L48,213.3C96,203,192,181,288,181.3C384,181,480,203,576,202.7C672,203,768,181,864,181.3C960,181,1056,203,1152,202.7C1248,203,1344,181,1392,170.7L1440,160L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path>
                    </svg>
                </div>
                
                <!-- Finance Icons Background -->
                <div style="position: absolute; top: 10px; right: 20px; opacity: 0.2;">
                    <i class="fas fa-coins" style="font-size: 40px; color: white; margin-right: 15px;"></i>
                    <i class="fas fa-chart-line" style="font-size: 35px; color: white; margin-right: 15px;"></i>
                    <i class="fas fa-piggy-bank" style="font-size: 30px; color: white;"></i>
                </div>
            </div>
            
            <!-- Content Overlay -->
            <div style="position: absolute; top: 0; left: 0; width: 100%; padding: 20px; display: flex; justify-content: space-between; align-items: flex-start;">
                <div>
                    <h1 style="color: white; font-size: 28px; margin: 0; text-shadow: 1px 1px 3px rgba(0,0,0,0.2);">
                        <i class="fas fa-money-bill-wave" style="margin-right: 10px;"></i>Keuangan Kelas <?php echo htmlspecialchars($filter_kelas); ?>
                    </h1>
                    <p style="color: white; margin: 5px 0 0; font-size: 14px; opacity: 0.9;">
                        Pengelolaan Kas & Tabungan Siswa Kelas <?php echo htmlspecialchars($filter_kelas); ?>
                    </p>
                </div>
                <div>
                    <a href="../../pilih_kelas_keuangan.php" style="color: white; text-decoration: none; display: inline-flex; align-items: center; background: rgba(255,255,255,0.2); padding: 8px 15px; border-radius: 20px; font-size: 14px;">
                        <i class="fas fa-arrow-left" style="margin-right: 5px;"></i> Kembali ke Daftar Kelas
                    </a>
                </div>
            </div>
        </div>

        <div class="finance-container">
            <!-- Detail Summary Cards -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px;">
                <div style="background: white; border-radius: 15px; padding: 20px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                        <h3 style="margin: 0; font-size: 16px; color: #333;">Detail Kas</h3>
                        <div style="width: 35px; height: 35px; background: rgba(76, 175, 80, 0.1); border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-wallet" style="color: #4CAF50; font-size: 16px;"></i>
                        </div>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                        <span style="color: #666; font-size: 14px;">Pemasukan:</span>
                        <span style="color: #4CAF50; font-weight: 600;">Rp <?php echo number_format($financial_summary['kas_masuk'], 0, ',', '.'); ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                        <span style="color: #666; font-size: 14px;">Pengeluaran:</span>
                        <span style="color: #F44336; font-weight: 600;">Rp <?php echo number_format($financial_summary['kas_keluar'], 0, ',', '.'); ?></span>
                    </div>
                    <div style="height: 1px; background: #f0f0f0; margin: 10px 0;"></div>
                    <div style="display: flex; justify-content: space-between; margin-top: 10px;">
                        <span style="color: #333; font-weight: 600;">Saldo:</span>
                        <span style="color: #2E7D32; font-weight: 700;">Rp <?php echo number_format($kas_saldo, 0, ',', '.'); ?></span>
                    </div>
                </div>
                
                <div style="background: white; border-radius: 15px; padding: 20px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                        <h3 style="margin: 0; font-size: 16px; color: #333;">Detail Tabungan</h3>
                        <div style="width: 35px; height: 35px; background: rgba(33, 150, 243, 0.1); border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-piggy-bank" style="color: #2196F3; font-size: 16px;"></i>
                        </div>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                        <span style="color: #666; font-size: 14px;">Setoran:</span>
                        <span style="color: #4CAF50; font-weight: 600;">Rp <?php echo number_format($financial_summary['tabungan_masuk'], 0, ',', '.'); ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                        <span style="color: #666; font-size: 14px;">Penarikan:</span>
                        <span style="color: #F44336; font-weight: 600;">Rp <?php echo number_format($financial_summary['tabungan_keluar'], 0, ',', '.'); ?></span>
                    </div>
                    <div style="height: 1px; background: #f0f0f0; margin: 10px 0;"></div>
                    <div style="display: flex; justify-content: space-between; margin-top: 10px;">
                        <span style="color: #333; font-weight: 600;">Saldo:</span>
                        <span style="color: #1565C0; font-weight: 700;">Rp <?php echo number_format($tabungan_saldo, 0, ',', '.'); ?></span>
                    </div>
                </div>
            </div>

            <!-- Menu Cards -->
            <div class="menu-cards">
                <a href="kas.php?kelas=<?php echo urlencode($filter_kelas); ?>" class="menu-card kas">
                    <div class="menu-card-header">
                        <h3>Uang Kas</h3>
                    </div>
                    <div class="menu-card-body">
                        <div class="menu-icon">
                            <i class="fas fa-wallet"></i>
                        </div>
                        <p>Kelola pemasukan dan pengeluaran uang kas kelas</p>
                        <div class="menu-btn">Kelola Kas</div>
                    </div>
                </a>
                
                <a href="tabungan.php?kelas=<?php echo urlencode($filter_kelas); ?>" class="menu-card tabungan">
                    <div class="menu-card-header">
                        <h3>Tabungan Siswa</h3>
                    </div>
                    <div class="menu-card-body">
                        <div class="menu-icon">
                            <i class="fas fa-piggy-bank"></i>
                        </div>
                        <p>Kelola setoran dan penarikan tabungan siswa</p>
                        <div class="menu-btn">Kelola Tabungan</div>
                    </div>
                </a>
                
                <a href="laporan.php?kelas=<?php echo urlencode($filter_kelas); ?>" class="menu-card laporan">
                    <div class="menu-card-header">
                        <h3>Laporan Keuangan</h3>
                    </div>
                    <div class="menu-card-body">
                        <div class="menu-icon">
                            <i class="fas fa-chart-bar"></i>
                        </div>
                        <p>Lihat dan cetak laporan keuangan</p>
                        <div class="menu-btn">Lihat Laporan</div>
                    </div>
                </a>
            </div>
            
            <!-- Transaksi Terbaru -->
            <div class="transactions-table">
                <h3><i class="fas fa-history"></i> Transaksi Terbaru</h3>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Siswa</th>
                                <th>Jenis</th>
                                <th>Transaksi</th>
                                <th>Jumlah</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recent_transactions)): ?>
                                <tr>
                                    <td colspan="6" style="text-align: center; padding: 40px;">
                                        <i class="fas fa-inbox" style="font-size: 48px; color: #ccc; margin-bottom: 10px;"></i><br>
                                        Belum ada transaksi
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($recent_transactions as $transaction): ?>
                                    <tr>
                                        <td><?php echo date('d/m/Y', strtotime($transaction['created_at'])); ?></td>
                                        <td><?php echo htmlspecialchars($transaction['nama']); ?> (<?php echo htmlspecialchars($transaction['nis']); ?>)</td>
                                        <td>
                                            <span class="badge <?php echo $transaction['jenis']; ?>">
                                                <?php echo $transaction['jenis'] == 'kas' ? 'Kas' : 'Tabungan'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge <?php echo $transaction['jenis_transaksi']; ?>">
                                                <?php echo $transaction['jenis_transaksi'] == 'masuk' ? 'Masuk' : 'Keluar'; ?>
                                            </span>
                                        </td>
                                        <td>Rp <?php echo number_format($transaction['jumlah'], 0, ',', '.'); ?></td>
                                        <td><?php echo htmlspecialchars($transaction['keterangan']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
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
        body {
            padding-bottom: 70px; /* Memberikan ruang untuk bottom nav */
        }
        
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
            color: #FFA500;
            background: rgba(255, 165, 0, 0.1);
            border-radius: 12px;
            transform: scale(1.05);
        }
        
        .nav-item.active i {
            color: #FFA500;
            filter: drop-shadow(0 2px 4px rgba(255, 165, 0, 0.3));
        }
        
        .nav-item i {
            font-size: 20px;
            margin-bottom: 4px;
        }
        
        .nav-item:hover:not(.active) {
            color: #FFD700;
        }
    </style>
</body>
</html>