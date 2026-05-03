<?php
require_once '../../config/database.php';
require_once '../../config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Get filter parameters
$filter_kelas = $_GET['kelas'] ?? '';
$filter_bulan = $_GET['bulan'] ?? date('Y-m');
$filter_jenis = $_GET['jenis'] ?? '';

// Build query conditions
$conditions = [];
$params = [];

if ($filter_kelas) {
    $conditions[] = "s.kelas = ?";
    $params[] = $filter_kelas;
}

if ($filter_bulan) {
    $conditions[] = "DATE_FORMAT(k.tanggal, '%Y-%m') = ?";
    $params[] = $filter_bulan;
}

if ($filter_jenis) {
    $conditions[] = "k.jenis = ?";
    $params[] = $filter_jenis;
}

$where_clause = $conditions ? "WHERE " . implode(" AND ", $conditions) : "";

// Get detailed transactions
$stmt = $pdo->prepare("
    SELECT 
        k.*,
        s.nama,
        s.nis,
        s.kelas,
        u.nama as created_by_name
    FROM keuangan_siswa k
    JOIN siswa s ON k.siswa_id = s.id
    JOIN users u ON k.created_by = u.id
    $where_clause
    ORDER BY k.tanggal DESC, k.created_at DESC
");
$stmt->execute($params);
$transactions = $stmt->fetchAll();

// Get summary by student
$stmt = $pdo->prepare("
    SELECT 
        s.nama,
        s.nis,
        s.kelas,
        k.jenis,
        SUM(CASE WHEN k.jenis_transaksi = 'masuk' THEN k.jumlah ELSE 0 END) as total_masuk,
        SUM(CASE WHEN k.jenis_transaksi = 'keluar' THEN k.jumlah ELSE 0 END) as total_keluar,
        SUM(CASE WHEN k.jenis_transaksi = 'masuk' THEN k.jumlah ELSE -k.jumlah END) as saldo
    FROM keuangan_siswa k
    JOIN siswa s ON k.siswa_id = s.id
    $where_clause
    GROUP BY s.id, k.jenis
    ORDER BY s.kelas, s.nama, k.jenis
");
$stmt->execute($params);
$student_summary = $stmt->fetchAll();

// Get overall summary
$stmt = $pdo->prepare("
    SELECT 
        k.jenis,
        k.jenis_transaksi,
        SUM(k.jumlah) as total
    FROM keuangan_siswa k
    JOIN siswa s ON k.siswa_id = s.id
    $where_clause
    GROUP BY k.jenis, k.jenis_transaksi
");
$stmt->execute($params);
$overall_summary = $stmt->fetchAll();

// Process summary data
$summary_data = [
    'kas' => ['masuk' => 0, 'keluar' => 0],
    'tabungan' => ['masuk' => 0, 'keluar' => 0]
];

foreach ($overall_summary as $data) {
    $summary_data[$data['jenis']][$data['jenis_transaksi']] = $data['total'];
}

// Export to Excel if requested
if (isset($_GET['export']) && $_GET['export'] == 'excel') {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="laporan_keuangan_' . $filter_bulan . '.xls"');
    header('Cache-Control: max-age=0');
    
    echo '<table border="1">';
    echo '<tr><th colspan="8">LAPORAN KEUANGAN SISWA</th></tr>';
    echo '<tr><th colspan="8">Periode: ' . date('F Y', strtotime($filter_bulan . '-01')) . '</th></tr>';
    echo '<tr><th>Tanggal</th><th>NIS</th><th>Nama</th><th>Kelas</th><th>Jenis</th><th>Transaksi</th><th>Jumlah</th><th>Keterangan</th></tr>';
    
    foreach ($transactions as $transaction) {
        echo '<tr>';
        echo '<td>' . date('d/m/Y', strtotime($transaction['tanggal'])) . '</td>';
        echo '<td>' . $transaction['nis'] . '</td>';
        echo '<td>' . $transaction['nama'] . '</td>';
        echo '<td>' . $transaction['kelas'] . '</td>';
        echo '<td>' . ucfirst($transaction['jenis']) . '</td>';
        echo '<td>' . ucfirst($transaction['jenis_transaksi']) . '</td>';
        echo '<td>' . $transaction['jumlah'] . '</td>';
        echo '<td>' . $transaction['keterangan'] . '</td>';
        echo '</tr>';
    }
    echo '</table>';
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Keuangan - Aplikasi Guru SD</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../../assets/css/dashboard.css" rel="stylesheet">
    <style>
        .report-container { max-width: 1400px; margin: 0 auto; padding: 20px; }
        .report-header { background: white; padding: 30px; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); margin-bottom: 30px; text-align: center; }
        .report-filters { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); margin-bottom: 30px; }
        .filter-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 20px; }
        .summary-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .summary-card { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        .summary-card.kas { border-left: 5px solid #4CAF50; }
        .summary-card.tabungan { border-left: 5px solid #2196F3; }
        .summary-row { display: flex; justify-content: space-between; margin-bottom: 10px; padding: 8px 0; border-bottom: 1px solid #f0f0f0; }
        .summary-row:last-child { border-bottom: none; font-weight: bold; color: #2E7D32; }
        .report-table { background: white; border-radius: 15px; overflow: hidden; box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        .table-header { padding: 20px 30px; background: #f8f9fa; border-bottom: 1px solid #e0e0e0; display: flex; justify-content: space-between; align-items: center; }
        .export-buttons { display: flex; gap: 10px; }
        .btn-export { padding: 8px 15px; border: none; border-radius: 5px; font-size: 14px; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 5px; }
        .btn-excel { background: #217346; color: white; }
        .btn-print { background: #555; color: white; }
        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #e0e0e0; }
        th { background: #f8f9fa; font-weight: 600; color: #333; }
        .amount { font-weight: bold; text-align: right; }
        .amount.positive { color: #2E7D32; }
        .amount.negative { color: #C62828; }
        .badge { padding: 4px 8px; border-radius: 12px; font-size: 11px; font-weight: 600; }
        .badge.kas { background: #e8f5e8; color: #2e7d32; }
        .badge.tabungan { background: #e3f2fd; color: #1565c0; }
        .badge.masuk { background: #e8f5e8; color: #2e7d32; }
        .badge.keluar { background: #ffebee; color: #c62828; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 600; }
        .form-group select, .form-group input { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; }
        .btn-submit { background: #4CAF50; color: white; padding: 10px 15px; border: none; border-radius: 5px; cursor: pointer; }
        
        @media print {
            .report-filters, .export-buttons, .sidebar, .header { display: none !important; }
            .main-content { margin-left: 0 !important; }
        }
    </style>
</head>
<body>

    <div class="main-content">
        <!-- Header Laporan -->
        <div style="position: relative; margin-bottom: 30px;">
            <!-- Header Background with Wave -->
            <div style="background: linear-gradient(135deg, #FF9800 0%, #F57C00 100%); height: 150px; border-radius: 0 0 30px 30px; position: relative; overflow: hidden;">
                <div style="position: absolute; bottom: 0; left: 0; width: 100%; height: 40px;">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320" style="position: absolute; bottom: 0;">
                        <path fill="#ffffff" fill-opacity="1" d="M0,224L48,213.3C96,203,192,181,288,181.3C384,181,480,203,576,202.7C672,203,768,181,864,181.3C960,181,1056,203,1152,202.7C1248,203,1344,181,1392,170.7L1440,160L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path>
                    </svg>
                </div>
                
                <!-- Laporan Icons Background -->
                <div style="position: absolute; top: 10px; right: 20px; opacity: 0.2;">
                    <i class="fas fa-chart-bar" style="font-size: 40px; color: white; margin-right: 15px;"></i>
                    <i class="fas fa-file-invoice" style="font-size: 35px; color: white; margin-right: 15px;"></i>
                    <i class="fas fa-print" style="font-size: 30px; color: white;"></i>
                </div>
            </div>
            
            <!-- Content Overlay -->
            <div style="position: absolute; top: 0; left: 0; width: 100%; padding: 20px; display: flex; justify-content: space-between; align-items: flex-start;">
                <div>
                    <h1 style="color: black; font-size: 28px; margin: 0; font-weight: bold;">
                        <i class="fas fa-chart-bar" style="margin-right: 10px;"></i>Laporan Keuangan
                    </h1>
                    <p style="color: black; margin: 5px 0 0; font-size: 14px; font-weight: 500;">
                        Ringkasan & Detail Transaksi Keuangan
                    </p>
                </div>
            </div>
        </div>

        <div class="report-container">
            <div class="report-header">
                <h1><i class="fas fa-chart-line"></i> Laporan Keuangan Siswa</h1>
                <p>Periode: <?php echo date('F Y', strtotime($filter_bulan . '-01')); ?></p>
            </div>

            <div class="report-filters">
                <form method="GET">
                    <div class="filter-grid">
                        <div class="form-group">
                            <label for="kelas">Kelas:</label>
                            <select name="kelas" id="kelas">
                                <option value="">Semua Kelas</option>
                                <option value="5A" <?php echo $filter_kelas == '5A' ? 'selected' : ''; ?>>5A</option>
                                <option value="5B" <?php echo $filter_kelas == '5B' ? 'selected' : ''; ?>>5B</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="bulan">Bulan:</label>
                            <input type="month" name="bulan" id="bulan" value="<?php echo $filter_bulan; ?>">
                        </div>
                        <div class="form-group">
                            <label for="jenis">Jenis:</label>
                            <select name="jenis" id="jenis">
                                <option value="">Semua Jenis</option>
                                <option value="kas" <?php echo $filter_jenis == 'kas' ? 'selected' : ''; ?>>Kas</option>
                                <option value="tabungan" <?php echo $filter_jenis == 'tabungan' ? 'selected' : ''; ?>>Tabungan</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>&nbsp;</label>
                            <button type="submit" class="btn-submit">
                                <i class="fas fa-filter"></i> Filter
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <div class="summary-grid">
                <div class="summary-card kas">
                    <h3><i class="fas fa-wallet"></i> Ringkasan Kas</h3>
                    <div class="summary-row">
                        <span>Pemasukan:</span>
                        <span class="amount positive">Rp <?php echo number_format($summary_data['kas']['masuk'] ?? 0, 0, ',', '.'); ?></span>
                    </div>
                    <div class="summary-row">
                        <span>Pengeluaran:</span>
                        <span class="amount negative">Rp <?php echo number_format($summary_data['kas']['keluar'] ?? 0, 0, ',', '.'); ?></span>
                    </div>
                    <div class="summary-row">
                        <span>Saldo:</span>
                        <span class="amount">Rp <?php echo number_format(($summary_data['kas']['masuk'] ?? 0) - ($summary_data['kas']['keluar'] ?? 0), 0, ',', '.'); ?></span>
                    </div>
                </div>

                <div class="summary-card tabungan">
                    <h3><i class="fas fa-piggy-bank"></i> Ringkasan Tabungan</h3>
                    <div class="summary-row">
                        <span>Setoran:</span>
                        <span class="amount positive">Rp <?php echo number_format($summary_data['tabungan']['masuk'] ?? 0, 0, ',', '.'); ?></span>
                    </div>
                    <div class="summary-row">
                        <span>Penarikan:</span>
                        <span class="amount negative">Rp <?php echo number_format($summary_data['tabungan']['keluar'] ?? 0, 0, ',', '.'); ?></span>
                    </div>
                    <div class="summary-row">
                        <span>Total Tabungan:</span>
                        <span class="amount">Rp <?php echo number_format(($summary_data['tabungan']['masuk'] ?? 0) - ($summary_data['tabungan']['keluar'] ?? 0), 0, ',', '.'); ?></span>
                    </div>
                </div>
            </div>

            <div class="report-table">
                <div class="table-header">
                    <h3><i class="fas fa-list"></i> Detail Transaksi (<?php echo count($transactions); ?> transaksi)</h3>
                    <div class="export-buttons">
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['export' => 'excel'])); ?>" class="btn-export btn-excel">
                            <i class="fas fa-file-excel"></i> Excel
                        </a>
                        <button onclick="window.print()" class="btn-export btn-print">
                            <i class="fas fa-print"></i> Print
                        </button>
                    </div>
                </div>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>NIS</th>
                                <th>Nama Siswa</th>
                                <th>Kelas</th>
                                <th>Jenis</th>
                                <th>Transaksi</th>
                                <th>Jumlah</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($transactions)): ?>
                                <tr>
                                    <td colspan="8" style="text-align: center; padding: 40px;">
                                        <i class="fas fa-inbox" style="font-size: 48px; color: #ccc; margin-bottom: 10px;"></i><br>
                                        Tidak ada transaksi ditemukan
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($transactions as $transaction): ?>
                                    <tr>
                                        <td><?php echo date('d/m/Y', strtotime($transaction['tanggal'])); ?></td>
                                        <td><?php echo $transaction['nis']; ?></td>
                                        <td><?php echo htmlspecialchars($transaction['nama']); ?></td>
                                        <td><?php echo $transaction['kelas']; ?></td>
                                        <td>
                                            <span class="badge <?php echo $transaction['jenis']; ?>">
                                                <?php echo ucfirst($transaction['jenis']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge <?php echo $transaction['jenis_transaksi']; ?>">
                                                <?php echo ucfirst($transaction['jenis_transaksi']); ?>
                                            </span>
                                        </td>
                                        <td class="amount <?php echo $transaction['jenis_transaksi'] == 'masuk' ? 'positive' : 'negative'; ?>">
                                            Rp <?php echo number_format($transaction['jumlah'], 0, ',', '.'); ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($transaction['keterangan'] ?: '-'); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Bottom Navigation untuk Modul Keuangan -->
    <nav class="bottom-nav">
        <a href="../../keuangan.php" class="nav-item">
            <i class="fas fa-money-bill-wave"></i>
            <span>Keuangan</span>
        </a>
        <a href="kas.php" class="nav-item">
            <i class="fas fa-wallet"></i>
            <span>Kas</span>
        </a>
        <a href="tabungan.php" class="nav-item">
            <i class="fas fa-piggy-bank"></i>
            <span>Tabungan</span>
        </a>
        <a href="laporan.php" class="nav-item active">
            <i class="fas fa-chart-bar"></i>
            <span>Laporan</span>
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
            color: #FF9800;
            background: rgba(255, 152, 0, 0.1);
            border-radius: 12px;
            transform: scale(1.05);
        }
        
        .nav-item.active i {
            color: #FF9800;
            filter: drop-shadow(0 2px 4px rgba(255, 152, 0, 0.3));
        }
        
        .nav-item i {
            font-size: 20px;
            margin-bottom: 4px;
        }
        
        .nav-item:hover:not(.active) {
            color: #FFB74D;
        }

        /* Tambahkan padding-bottom pada container untuk menghindari konten tertutup navbar */
        .report-container {
            padding-bottom: 70px;
        }
    </style>

    <script>
        document.querySelector('.sidebar-toggle').addEventListener('click', function() {
            document.querySelector('.sidebar').classList.toggle('collapsed');
        });
    </script>
</body>
</html>