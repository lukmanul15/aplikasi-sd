<?php
require_once '../../config/database.php';
require_once '../../config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$filter_kelas = isset($_GET['kelas']) ? $_GET['kelas'] : '';

// Redirect jika tidak ada kelas yang dipilih
if (empty($filter_kelas)) {
    header('Location: ../../pilih_kelas_wellness.php');
    exit();
}

// Cek apakah tabel wellness sudah ada
$wellness_tables_exist = false;
try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'siswa_emosi'");
    $wellness_tables_exist = $stmt->rowCount() > 0;
} catch(PDOException $e) {
    // Tabel belum ada
}

// Redirect ke setup_tables.php jika tabel belum ada
if (!$wellness_tables_exist) {
    header('Location: setup_tables.php?kelas=' . urlencode($filter_kelas));
    exit();
}

// Ambil daftar siswa berdasarkan kelas
$siswa_list = [];
if (!empty($filter_kelas)) {
    $stmt = $pdo->prepare("SELECT id, nis, nama FROM siswa WHERE kelas = ? AND status = 'aktif' ORDER BY nama");
    $stmt->execute([$filter_kelas]);
    $siswa_list = $stmt->fetchAll();
}

// Ambil data wellness terbaru untuk setiap siswa
$wellness_data = [];
foreach ($siswa_list as $siswa) {
    // Data akademik (nilai rata-rata)
    $stmt = $pdo->prepare("
        SELECT AVG(nilai) as rata_nilai 
        FROM nilai_siswa 
        WHERE siswa_id = ? 
        GROUP BY siswa_id
    ");
    $stmt->execute([$siswa['id']]);
    $akademik = $stmt->fetch();
    
    // Data kehadiran (persentase kehadiran)
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(CASE WHEN status = 'hadir' THEN 1 END) as jumlah_hadir,
            COUNT(*) as total_absensi
        FROM absensi 
        WHERE siswa_id = ? 
        GROUP BY siswa_id
    ");
    $stmt->execute([$siswa['id']]);
    $kehadiran = $stmt->fetch();
    
    // Data emosi
    $stmt = $pdo->prepare("
        SELECT emosi, catatan, tanggal
        FROM siswa_emosi
        WHERE siswa_id = ?
        ORDER BY tanggal DESC
        LIMIT 1
    ");
    $stmt->execute([$siswa['id']]);
    $emosi = $stmt->fetch();
    
    // Data intervensi
    $stmt = $pdo->prepare("
        SELECT jenis, tingkat_risiko, rekomendasi, status
        FROM siswa_intervensi
        WHERE siswa_id = ?
        ORDER BY created_at DESC
        LIMIT 1
    ");
    $stmt->execute([$siswa['id']]);
    $intervensi = $stmt->fetch();
    
    // Hitung skor wellness
    $akademik_skor = isset($akademik['rata_nilai']) ? $akademik['rata_nilai'] : 0;
    $kehadiran_skor = isset($kehadiran['total_absensi']) && $kehadiran['total_absensi'] > 0 
        ? ($kehadiran['jumlah_hadir'] / $kehadiran['total_absensi']) * 100 
        : 0;
    $emosi_skor = isset($emosi['emosi']) ? ($emosi['emosi'] == 'senang' ? 100 : ($emosi['emosi'] == 'netral' ? 70 : 40)) : 0;
    
    // Tentukan tingkat risiko
    $risiko = 'rendah';
    if ($akademik_skor < 60 || $kehadiran_skor < 70 || $emosi_skor < 50) {
        $risiko = 'tinggi';
    } else if ($akademik_skor < 75 || $kehadiran_skor < 85 || $emosi_skor < 70) {
        $risiko = 'sedang';
    }
    
    // Simpan data wellness
    $wellness_data[$siswa['id']] = [
        'siswa' => $siswa,
        'akademik' => [
            'nilai' => $akademik_skor,
            'status' => $akademik_skor >= 75 ? 'baik' : ($akademik_skor >= 60 ? 'cukup' : 'kurang')
        ],
        'kehadiran' => [
            'persentase' => $kehadiran_skor,
            'status' => $kehadiran_skor >= 85 ? 'baik' : ($kehadiran_skor >= 70 ? 'cukup' : 'kurang')
        ],
        'emosi' => [
            'status' => isset($emosi['emosi']) ? $emosi['emosi'] : 'netral',
            'catatan' => isset($emosi['catatan']) ? $emosi['catatan'] : '',
            'tanggal' => isset($emosi['tanggal']) ? $emosi['tanggal'] : date('Y-m-d')
        ],
        'intervensi' => $intervensi ?: null,
        'risiko' => $risiko
    ];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Wellness Tracker - SD AL-BIRU</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../../assets/css/dashboard.css" rel="stylesheet">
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
            color: #9C27B0;
        }
        
        .wellness-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }
        
        .wellness-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }
        
        .wellness-card:hover {
            transform: translateY(-5px);
        }
        
        .wellness-header {
            padding: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .wellness-header h4 {
            margin: 0;
            font-size: 16px;
            color: #333;
        }
        
        .wellness-body {
            padding: 15px;
        }
        
        .wellness-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-bottom: 15px;
        }
        
        .stat-item {
            text-align: center;
            padding: 10px;
            border-radius: 8px;
        }
        
        .stat-item.akademik {
            background: rgba(156, 39, 176, 0.1);
        }
        
        .stat-item.kehadiran {
            background: rgba(33, 150, 243, 0.1);
        }
        
        .stat-item.emosi {
            background: rgba(255, 152, 0, 0.1);
        }
        
        .stat-value {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .stat-label {
            font-size: 12px;
            color: #666;
        }
        
        .wellness-footer {
            padding: 15px;
            border-top: 1px solid #f0f0f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .risk-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .risk-badge.rendah {
            background: #e8f5e9;
            color: #2e7d32;
        }
        
        .risk-badge.sedang {
            background: #fff8e1;
            color: #f57f17;
        }
        
        .risk-badge.tinggi {
            background: #ffebee;
            color: #c62828;
        }
        
        .action-btn {
            padding: 8px 12px;
            border-radius: 5px;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            background: #9C27B0;
            color: white;
            transition: background 0.3s ease;
        }
        
        .action-btn:hover {
            background: #7B1FA2;
        }
        
        .emosi-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
            margin-top: 10px;
        }
        
        .emosi-badge.senang {
            background: #e8f5e9;
            color: #2e7d32;
        }
        
        .emosi-badge.netral {
            background: #e3f2fd;
            color: #1565c0;
        }
        
        .emosi-badge.sedih, .emosi-badge.takut, .emosi-badge.cemas {
            background: #fff8e1;
            color: #f57f17;
        }
        
        .emosi-badge.marah {
            background: #ffebee;
            color: #c62828;
        }
        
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
            color: #9C27B0;
            border-bottom-color: #9C27B0;
            background: rgba(156, 39, 176, 0.05);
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
            display: block;
        }
    </style>
</head>
<body>
    <div class="main-content">
        <!-- Header -->
        <div style="position: relative; margin-bottom: 30px;">
            <!-- Header Background with Wave -->
            <div style="background: linear-gradient(135deg, #9C27B0 0%, #673AB7 100%); height: 180px; border-radius: 0 0 30px 30px; position: relative; overflow: hidden;">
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
                        <i class="fas fa-heart" style="margin-right: 10px;"></i>AI Wellness Tracker
                    </h1>
                    <p style="color: white; margin: 5px 0 0; font-size: 14px; opacity: 0.9;">
                        Kelas <?php echo htmlspecialchars($filter_kelas); ?> - SD AL-BIRU
                    </p>
                </div>
                <div>
                    <a href="../../pilih_kelas_wellness.php" style="color: white; text-decoration: none; display: inline-flex; align-items: center; background: rgba(255,255,255,0.2); padding: 8px 15px; border-radius: 20px; font-size: 14px;">
                        <i class="fas fa-exchange-alt" style="margin-right: 5px;"></i> Ganti Kelas
                    </a>
                </div>
            </div>
        </div>

        <div class="container">
            <!-- Tab Navigation -->
            <div class="tab-nav">
                <a href="javascript:void(0);" class="tab-link active" data-tab="dashboard-tab" onclick="switchTab('dashboard-tab')">
                    <i class="fas fa-chart-pie"></i> Dashboard
                </a>
                <a href="javascript:void(0);" class="tab-link" data-tab="intervensi-tab" onclick="switchTab('intervensi-tab')">
                    <i class="fas fa-clipboard-list"></i> Intervensi
                </a>
                <a href="javascript:void(0);" class="tab-link" data-tab="laporan-tab" onclick="switchTab('laporan-tab')">
                    <i class="fas fa-file-alt"></i> Laporan
                </a>
                <a href="emosi.php?kelas=<?php echo urlencode($filter_kelas); ?>" class="tab-link">
                    <i class="fas fa-smile"></i> Catat Emosi
                </a>
            </div>
            
            <!-- Tab Content: Dashboard -->
            <div class="tab-content active" id="dashboard-tab">
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-chart-pie"></i> Dashboard Wellness</h3>
                    </div>
                    
                    <div class="wellness-grid">
                        <?php foreach ($wellness_data as $siswa_id => $data): ?>
                            <div class="wellness-card">
                                <div class="wellness-header">
                                    <h4><?php echo htmlspecialchars($data['siswa']['nama']); ?></h4>
                                    <span><?php echo htmlspecialchars($data['siswa']['nis']); ?></span>
                                </div>
                                <div class="wellness-body">
                                    <div class="wellness-stats">
                                        <div class="stat-item akademik">
                                            <div class="stat-value"><?php echo number_format($data['akademik']['nilai'], 1); ?></div>
                                            <div class="stat-label">Akademik</div>
                                        </div>
                                        <div class="stat-item kehadiran">
                                            <div class="stat-value"><?php echo number_format($data['kehadiran']['persentase'], 1); ?>%</div>
                                            <div class="stat-label">Kehadiran</div>
                                        </div>
                                        <div class="stat-item emosi">
                                            <div class="stat-value">
                                                <?php 
                                                    switch($data['emosi']['status']) {
                                                        case 'senang': echo '<i class="fas fa-smile" style="color: #4CAF50;"></i>'; break;
                                                        case 'netral': echo '<i class="fas fa-meh" style="color: #2196F3;"></i>'; break;
                                                        case 'sedih': echo '<i class="fas fa-frown" style="color: #FF9800;"></i>'; break;
                                                        case 'marah': echo '<i class="fas fa-angry" style="color: #F44336;"></i>'; break;
                                                        case 'takut': echo '<i class="fas fa-grimace" style="color: #FF9800;"></i>'; break;
                                                        case 'cemas': echo '<i class="fas fa-tired" style="color: #FF9800;"></i>'; break;
                                                        default: echo '<i class="fas fa-meh" style="color: #2196F3;"></i>';
                                                    }
                                                ?>
                                            </div>
                                            <div class="stat-label">Emosi</div>
                                        </div>
                                    </div>
                                    
                                    <div class="emosi-badge <?php echo $data['emosi']['status']; ?>">
                                        <?php echo ucfirst($data['emosi']['status']); ?>
                                        <span style="font-size: 10px; opacity: 0.8; margin-left: 5px;">
                                            <?php echo date('d/m/Y', strtotime($data['emosi']['tanggal'])); ?>
                                        </span>
                                    </div>
                                    
                                    <?php if (!empty($data['emosi']['catatan'])): ?>
                                        <p style="font-size: 12px; color: #666; margin-top: 10px;">
                                            <i class="fas fa-quote-left" style="opacity: 0.5; margin-right: 5px;"></i>
                                            <?php echo htmlspecialchars($data['emosi']['catatan']); ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                                <div class="wellness-footer">
                                    <span class="risk-badge <?php echo $data['risiko']; ?>">
                                        Risiko: <?php echo ucfirst($data['risiko']); ?>
                                    </span>
                                    <a href="detail.php?id=<?php echo $data['siswa']['id']; ?>&kelas=<?php echo urlencode($filter_kelas); ?>" class="action-btn">
                                        <i class="fas fa-eye"></i> Detail
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            
            <!-- Tab Content: Intervensi -->
            <div class="tab-content" id="intervensi-tab">
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-clipboard-list"></i> Rekomendasi Intervensi</h3>
                    </div>
                    
                    <p>Halaman ini akan menampilkan rekomendasi intervensi untuk siswa yang berisiko.</p>
                    <p>Fitur ini sedang dalam pengembangan.</p>
                </div>
            </div>
            
            <!-- Tab Content: Laporan -->
            <div class="tab-content" id="laporan-tab">
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-file-alt"></i> Laporan Perkembangan</h3>
                    </div>
                    
                    <p>Halaman ini akan menampilkan laporan perkembangan siswa.</p>
                    <p>Fitur ini sedang dalam pengembangan.</p>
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
        <a href="../../keuangan.php" class="nav-item">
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
            color: #9C27B0;
            background: rgba(156, 39, 176, 0.1);
            border-radius: 12px;
            transform: scale(1.05);
        }
        
        .nav-item.active i {
            color: #9C27B0;
            filter: drop-shadow(0 2px 4px rgba(156, 39, 176, 0.3));
        }
        
        .nav-item i {
            font-size: 20px;
            margin-bottom: 4px;
        }
        
        .nav-item:hover:not(.active) {
            color: #BA68C8;
        }
    </style>
    
    <script>
        function switchTab(tabId) {
            // Remove active class from all tabs
            document.querySelectorAll('.tab-link').forEach(tab => {
                tab.classList.remove('active');
            });
            
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });
            
            // Add active class to selected tab
            document.querySelector(`.tab-link[data-tab="${tabId}"]`).classList.add('active');
            document.getElementById(tabId).classList.add('active');
        }
    </script>
</body>
</html>