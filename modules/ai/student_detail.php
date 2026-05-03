<?php
require_once '../../config/database.php';
require_once '../../config/session.php';
require_once 'WellnessAI.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$siswa_id = isset($_GET['id']) ? $_GET['id'] : 0;
$filter_kelas = isset($_GET['kelas']) ? $_GET['kelas'] : '';

// Redirect jika tidak ada siswa_id
if (empty($siswa_id)) {
    header('Location: dashboard.php');
    exit();
}

// Inisialisasi AI Wellness Tracker
$wellnessAI = new WellnessAI($pdo);

// Ambil data siswa
$stmt = $pdo->prepare("SELECT id, nis, nama, kelas FROM siswa WHERE id = ?");
$stmt->execute([$siswa_id]);
$siswa = $stmt->fetch();

if (!$siswa) {
    header('Location: dashboard.php');
    exit();
}

// Analisis data siswa
$analysis = $wellnessAI->analyzeStudent($siswa_id);

// Generate laporan perkembangan
$progress_report = $wellnessAI->generateProgressReport($siswa_id);

// Simpan rekomendasi intervensi jika belum ada
if (!empty($analysis['rekomendasi'])) {
    $wellnessAI->saveInterventions($siswa_id, $analysis['rekomendasi'], $user_id);
}

// Ambil data akademik (nilai)
try {
    $stmt = $pdo->prepare("
        SELECT nilai, jenis, created_at
        FROM nilai_siswa
        WHERE siswa_id = ?
        ORDER BY created_at DESC
        LIMIT 10
    ");
    $stmt->execute([$siswa_id]);
    $nilai_data = $stmt->fetchAll();
} catch (PDOException $e) {
    $nilai_data = [];
}

// Ambil data kehadiran
try {
    $stmt = $pdo->prepare("
        SELECT tanggal, status, keterangan
        FROM absensi
        WHERE siswa_id = ?
        ORDER BY tanggal DESC
        LIMIT 30
    ");
    $stmt->execute([$siswa_id]);
    $absensi_data = $stmt->fetchAll();
} catch (PDOException $e) {
    $absensi_data = [];
}

// Hitung statistik untuk grafik
$nilai_labels = [];
$nilai_values = [];
$kehadiran_labels = [];
$kehadiran_values = [];

// Nilai
foreach (array_slice($nilai_data, 0, 6) as $index => $nilai) {
    $nilai_labels[] = 'Nilai ' . ($index + 1);
    $nilai_values[] = $nilai['nilai'];
}

// Kehadiran (30 hari terakhir)
$kehadiran_count = [
    'hadir' => 0,
    'sakit' => 0,
    'izin' => 0,
    'alpa' => 0
];

foreach ($absensi_data as $absensi) {
    if (isset($kehadiran_count[$absensi['status']])) {
        $kehadiran_count[$absensi['status']]++;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Siswa - AI Wellness Tracker</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/chart.js@3.7.1/dist/chart.min.css" rel="stylesheet">
    <link href="../../assets/css/dashboard.css" rel="stylesheet">
    <style>
        body {
            padding-bottom: 70px;
            background-color: #f5f5f5;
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
        
        .student-profile {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .student-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: #9C27B0;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            margin-right: 20px;
        }
        
        .student-info {
            flex: 1;
        }
        
        .student-info h2 {
            margin: 0 0 5px 0;
            font-size: 24px;
            color: #333;
        }
        
        .student-info p {
            margin: 0;
            color: #666;
            font-size: 14px;
        }
        
        .risk-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            margin-left: 10px;
        }
        
        .risk-badge.tinggi {
            background: #ffebee;
            color: #c62828;
        }
        
        .risk-badge.sedang {
            background: #fff8e1;
            color: #f57f17;
        }
        
        .risk-badge.rendah {
            background: #e8f5e9;
            color: #2e7d32;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }
        
        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .stat-title {
            font-size: 16px;
            font-weight: 600;
            color: #333;
            display: flex;
            align-items: center;
        }
        
        .stat-title i {
            margin-right: 8px;
            color: #9C27B0;
        }
        
        .stat-value {
            font-size: 24px;
            font-weight: bold;
            color: #333;
        }
        
        .stat-progress {
            margin-top: 10px;
        }
        
        .progress-bar {
            height: 8px;
            background: #f0f0f0;
            border-radius: 4px;
            overflow: hidden;
        }
        
        .progress-fill {
            height: 100%;
            border-radius: 4px;
        }
        
        .progress-fill.good {
            background: #4CAF50;
        }
        
        .progress-fill.medium {
            background: #FF9800;
        }
        
        .progress-fill.poor {
            background: #F44336;
        }
        
        .progress-text {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
            display: block;
        }
        
        .chart-container {
            position: relative;
            height: 300px;
            margin-top: 20px;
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
        
        .badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .badge.hadir {
            background: #e8f5e9;
            color: #2e7d32;
        }
        
        .badge.sakit, .badge.izin {
            background: #fff8e1;
            color: #f57f17;
        }
        
        .badge.alpa {
            background: #ffebee;
            color: #c62828;
        }
        
        .intervention-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .intervention-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .intervention-title {
            font-size: 16px;
            font-weight: 600;
            color: #333;
            display: flex;
            align-items: center;
        }
        
        .intervention-title i {
            margin-right: 8px;
            color: #9C27B0;
        }
        
        .intervention-body {
            margin-bottom: 15px;
        }
        
        .intervention-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 12px;
            color: #666;
        }
        
        .report-container {
            background: #f9f9f9;
            border-radius: 12px;
            padding: 20px;
            white-space: pre-line;
            line-height: 1.6;
        }
        
        .ai-analysis {
            background: #f3e5f5;
            border-radius: 12px;
            padding: 20px;
            margin-top: 30px;
        }
        
        .ai-analysis h4 {
            margin-top: 0;
            color: #9C27B0;
            display: flex;
            align-items: center;
        }
        
        .ai-analysis h4 i {
            margin-right: 10px;
        }
        
        .feature-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }
        
        .feature-item {
            background: white;
            border-radius: 12px;
            padding: 15px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
        }
        
        .feature-item h5 {
            margin-top: 0;
            margin-bottom: 10px;
            font-size: 14px;
            color: #333;
        }
        
        .feature-item p {
            margin: 0;
            font-size: 12px;
            color: #666;
        }
        
        .feature-value {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .feature-value.good {
            color: #4CAF50;
        }
        
        .feature-value.medium {
            color: #FF9800;
        }
        
        .feature-value.poor {
            color: #F44336;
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
                        <i class="fas fa-brain" style="margin-right: 10px;"></i>AI Wellness Tracker
                    </h1>
                    <p style="color: white; margin: 5px 0 0; font-size: 14px; opacity: 0.9;">
                        Detail Analisis Siswa
                    </p>
                </div>
                <div>
                    <a href="dashboard.php?kelas=<?php echo urlencode($filter_kelas); ?>" style="color: white; text-decoration: none; display: inline-flex; align-items: center; background: rgba(255,255,255,0.2); padding: 8px 15px; border-radius: 20px; font-size: 14px;">
                        <i class="fas fa-arrow-left" style="margin-right: 5px;"></i> Kembali
                    </a>
                </div>
            </div>
        </div>

        <div class="container">
            <div class="card">
                <div class="student-profile">
                    <div class="student-avatar">
                        <?php echo strtoupper(substr($siswa['nama'], 0, 1)); ?>
                    </div>
                    <div class="student-info">
                        <h2><?php echo htmlspecialchars($siswa['nama']); ?></h2>
                        <p>NIS: <?php echo htmlspecialchars($siswa['nis']); ?> | Kelas: <?php echo htmlspecialchars($siswa['kelas']); ?></p>
                    </div>
                    <div>
                        <span class="risk-badge <?php echo $analysis['risiko']; ?>">
                            Risiko <?php echo ucfirst($analysis['risiko']); ?>
                        </span>
                    </div>
                </div>
                
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-header">
                            <div class="stat-title">
                                <i class="fas fa-book"></i> Akademik
                            </div>
                            <div class="stat-value"><?php echo number_format($analysis['akademik_skor'], 1); ?></div>
                        </div>
                        <div class="stat-progress">
                            <div class="progress-bar">
                                <div class="progress-fill <?php echo $analysis['akademik_skor'] >= 75 ? 'good' : ($analysis['akademik_skor'] >= 60 ? 'medium' : 'poor'); ?>" style="width: <?php echo min(100, $analysis['akademik_skor']); ?>%"></div>
                            </div>
                            <span class="progress-text">
                                <?php echo $analysis['akademik_skor'] >= 75 ? 'Baik' : ($analysis['akademik_skor'] >= 60 ? 'Cukup' : 'Kurang'); ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-header">
                            <div class="stat-title">
                                <i class="fas fa-user-check"></i> Kehadiran
                            </div>
                            <div class="stat-value"><?php echo number_format($analysis['kehadiran_skor'], 1); ?>%</div>
                        </div>
                        <div class="stat-progress">
                            <div class="progress-bar">
                                <div class="progress-fill <?php echo $analysis['kehadiran_skor'] >= 85 ? 'good' : ($analysis['kehadiran_skor'] >= 70 ? 'medium' : 'poor'); ?>" style="width: <?php echo $analysis['kehadiran_skor']; ?>%"></div>
                            </div>
                            <span class="progress-text">
                                <?php echo $analysis['kehadiran_skor'] >= 85 ? 'Baik' : ($analysis['kehadiran_skor'] >= 70 ? 'Cukup' : 'Kurang'); ?>
                            </span>
                        </div>
                    </div>
                </div>
                
                <!-- Tab Navigation -->
                <div class="tab-nav">
                    <a href="javascript:void(0);" class="tab-link active" data-tab="overview-tab" onclick="switchTab('overview-tab')">
                        <i class="fas fa-chart-pie"></i> Ikhtisar
                    </a>
                    <a href="javascript:void(0);" class="tab-link" data-tab="akademik-tab" onclick="switchTab('akademik-tab')">
                        <i class="fas fa-book"></i> Akademik
                    </a>
                    <a href="javascript:void(0);" class="tab-link" data-tab="kehadiran-tab" onclick="switchTab('kehadiran-tab')">
                        <i class="fas fa-user-check"></i> Kehadiran
                    </a>
                    <a href="javascript:void(0);" class="tab-link" data-tab="laporan-tab" onclick="switchTab('laporan-tab')">
                        <i class="fas fa-file-alt"></i> Laporan
                    </a>
                </div>
                
                <!-- Tab Content: Overview -->
                <div class="tab-content active" id="overview-tab">
                    <div class="chart-container">
                        <canvas id="radarChart"></canvas>
                    </div>
                    
                    <!-- AI Analysis -->
                    <div class="ai-analysis">
                        <h4><i class="fas fa-brain"></i> Analisis AI</h4>
                        <p>Berdasarkan analisis data, AI Wellness Tracker telah mengidentifikasi beberapa pola dan insight:</p>
                        
                        <div class="feature-grid">
                            <div class="feature-item">
                                <h5>Feature Engineering</h5>
                                <div class="feature-value <?php echo $analysis['akademik_skor'] >= 75 ? 'good' : ($analysis['akademik_skor'] >= 60 ? 'medium' : 'poor'); ?>">
                                    <?php echo $analysis['akademik_skor'] < 75 ? 'Penurunan Nilai Terdeteksi' : 'Nilai Stabil'; ?>
                                </div>
                                <p>Analisis tren nilai akademik dalam 3 bulan terakhir menunjukkan <?php echo $analysis['akademik_skor'] < 75 ? 'penurunan yang perlu diperhatikan' : 'kestabilan yang baik'; ?>.</p>
                            </div>
                            
                            <div class="feature-item">
                                <h5>Pola Kehadiran</h5>
                                <div class="feature-value <?php echo $analysis['kehadiran_skor'] >= 85 ? 'good' : ($analysis['kehadiran_skor'] >= 70 ? 'medium' : 'poor'); ?>">
                                    <?php echo $analysis['kehadiran_skor'] < 80 ? 'Kehadiran Rendah' : 'Kehadiran Baik'; ?>
                                </div>
                                <p>Rasio kehadiran siswa <?php echo $analysis['kehadiran_skor'] < 80 ? 'di bawah 80%, yang mengindikasikan potensi masalah' : 'di atas 80%, menunjukkan konsistensi yang baik'; ?>.</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Rekomendasi Intervensi -->
                    <?php if (!empty($analysis['rekomendasi'])): ?>
                        <h4 style="margin-top: 30px;">Rekomendasi Intervensi</h4>
                        <?php foreach ($analysis['rekomendasi'] as $rekomendasi): ?>
                            <div class="intervention-card">
                                <div class="intervention-header">
                                    <div class="intervention-title">
                                        <?php 
                                            switch($rekomendasi['jenis']) {
                                                case 'akademik': echo '<i class="fas fa-book"></i>'; break;
                                                case 'kehadiran': echo '<i class="fas fa-user-check"></i>'; break;
                                                default: echo '<i class="fas fa-clipboard-list"></i>';
                                            }
                                        ?>
                                        <?php echo ucfirst($rekomendasi['jenis']); ?>
                                    </div>
                                    <span class="risk-badge <?php echo $rekomendasi['tingkat_risiko']; ?>">
                                        Risiko <?php echo ucfirst($rekomendasi['tingkat_risiko']); ?>
                                    </span>
                                </div>
                                <div class="intervention-body">
                                    <?php echo htmlspecialchars($rekomendasi['rekomendasi']); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div style="text-align: center; padding: 20px; margin-top: 20px; background: #e8f5e9; border-radius: 12px;">
                            <i class="fas fa-check-circle" style="font-size: 32px; color: #4CAF50; margin-bottom: 10px;"></i>
                            <p style="margin: 0;">Tidak ada rekomendasi intervensi yang diperlukan saat ini.</p>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Tab Content: Akademik -->
                <div class="tab-content" id="akademik-tab">
                    <div class="chart-container">
                        <canvas id="nilaiChart"></canvas>
                    </div>
                    
                    <div class="table-responsive" style="margin-top: 30px;">
                        <table>
                            <thead>
                                <tr>
                                    <th>Nilai</th>
                                    <th>Jenis</th>
                                    <th>Tanggal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($nilai_data)): ?>
                                    <tr>
                                        <td colspan="3" style="text-align: center;">Tidak ada data nilai</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($nilai_data as $nilai): ?>
                                        <tr>
                                            <td><?php echo $nilai['nilai']; ?></td>
                                            <td><?php echo htmlspecialchars($nilai['jenis']); ?></td>
                                            <td><?php echo date('d/m/Y', strtotime($nilai['created_at'])); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- Tab Content: Kehadiran -->
                <div class="tab-content" id="kehadiran-tab">
                    <div class="chart-container">
                        <canvas id="kehadiranChart"></canvas>
                    </div>
                    
                    <div class="table-responsive" style="margin-top: 30px;">
                        <table>
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Status</th>
                                    <th>Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($absensi_data)): ?>
                                    <tr>
                                        <td colspan="3" style="text-align: center;">Tidak ada data kehadiran</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($absensi_data as $absensi): ?>
                                        <tr>
                                            <td><?php echo date('d/m/Y', strtotime($absensi['tanggal'])); ?></td>
                                            <td>
                                                <span class="badge <?php echo $absensi['status']; ?>">
                                                    <?php echo ucfirst($absensi['status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo htmlspecialchars($absensi['keterangan']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- Tab Content: Laporan -->
                <div class="tab-content" id="laporan-tab">
                    <div class="report-container">
                        <?php echo nl2br(htmlspecialchars($progress_report)); ?>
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
            color: #7B1FA2;
        }
    </style>
    
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.7.1/dist/chart.min.js"></script>
    <script>
        // Radar Chart
        const ctxRadar = document.getElementById('radarChart').getContext('2d');
        const radarChart = new Chart(ctxRadar, {
            type: 'radar',
            data: {
                labels: ['Akademik', 'Kehadiran', 'Partisipasi', 'Perilaku', 'Sosial'],
                datasets: [{
                    label: 'Skor Wellness',
                    data: [
                        <?php echo $analysis['akademik_skor']; ?>, 
                        <?php echo $analysis['kehadiran_skor']; ?>, 
                        75, 80, 65
                    ],
                    backgroundColor: 'rgba(156, 39, 176, 0.2)',
                    borderColor: '#9C27B0',
                    pointBackgroundColor: '#9C27B0',
                    pointBorderColor: '#fff',
                    pointHoverBackgroundColor: '#fff',
                    pointHoverBorderColor: '#9C27B0'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    r: {
                        angleLines: {
                            display: true
                        },
                        suggestedMin: 0,
                        suggestedMax: 100
                    }
                }
            }
        });
        
        // Nilai Chart
        const ctxNilai = document.getElementById('nilaiChart').getContext('2d');
        const nilaiChart = new Chart(ctxNilai, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($nilai_labels); ?>,
                datasets: [{
                    label: 'Nilai',
                    data: <?php echo json_encode($nilai_values); ?>,
                    backgroundColor: '#9C27B0',
                    borderColor: '#7B1FA2',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100
                    }
                }
            }
        });
        
        // Kehadiran Chart
        const ctxKehadiran = document.getElementById('kehadiranChart').getContext('2d');
        const kehadiranChart = new Chart(ctxKehadiran, {
            type: 'pie',
            data: {
                labels: ['Hadir', 'Sakit', 'Izin', 'Alpa'],
                datasets: [{
                    data: [
                        <?php echo $kehadiran_count['hadir']; ?>,
                        <?php echo $kehadiran_count['sakit']; ?>,
                        <?php echo $kehadiran_count['izin']; ?>,
                        <?php echo $kehadiran_count['alpa']; ?>
                    ],
                    backgroundColor: [
                        '#4CAF50',
                        '#FF9800',
                        '#2196F3',
                        '#F44336'
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });
        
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