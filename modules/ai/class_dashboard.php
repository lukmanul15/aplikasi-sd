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
$kelas = isset($_GET['kelas']) ? $_GET['kelas'] : '3B';
$sekolah = "SD AL-BIRU";

// Inisialisasi AI Wellness Tracker
$wellnessAI = new WellnessAI($pdo);

// Ambil data tren kelas
$class_trends = $wellnessAI->analyzeClassTrends($kelas);

// Ambil daftar siswa berisiko
$at_risk_students = $wellnessAI->detectAtRiskStudents($kelas);

// Ambil daftar siswa dalam kelas
$stmt = $pdo->prepare("SELECT id, nis, nama FROM siswa WHERE kelas = ? AND status = 'aktif' ORDER BY nama");
$stmt->execute([$kelas]);
$students = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Wellness Tracker - <?php echo $kelas; ?> - <?php echo $sekolah; ?></title>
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
            transition: transform 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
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
        
        .students-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .student-card {
            background: white;
            border-radius: 12px;
            padding: 15px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
            display: flex;
            flex-direction: column;
        }
        
        .student-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.15);
        }
        
        .student-header {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .student-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #9C27B0;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            margin-right: 15px;
        }
        
        .student-name {
            flex: 1;
        }
        
        .student-name h4 {
            margin: 0 0 5px 0;
            font-size: 16px;
            color: #333;
        }
        
        .student-name p {
            margin: 0;
            font-size: 12px;
            color: #666;
        }
        
        .student-stats {
            display: flex;
            justify-content: space-between;
            margin-top: 10px;
        }
        
        .student-stat {
            text-align: center;
            flex: 1;
        }
        
        .student-stat-value {
            font-size: 18px;
            font-weight: bold;
            color: #333;
        }
        
        .student-stat-label {
            font-size: 12px;
            color: #666;
        }
        
        .risk-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            margin-left: 10px;
            align-self: flex-start;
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
        
        .school-info {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .school-logo {
            width: 80px;
            height: 80px;
            margin: 0 auto 15px;
            background: #9C27B0;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 32px;
        }
        
        .school-name {
            font-size: 24px;
            font-weight: bold;
            color: #333;
            margin: 0 0 5px;
        }
        
        .school-address {
            font-size: 14px;
            color: #666;
            margin: 0;
        }
        
        .class-info {
            background: #f3e5f5;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 30px;
            text-align: center;
        }
        
        .class-name {
            font-size: 24px;
            font-weight: bold;
            color: #9C27B0;
            margin: 0 0 10px;
        }
        
        .class-stats {
            display: flex;
            justify-content: center;
            gap: 30px;
            margin-top: 15px;
        }
        
        .class-stat {
            text-align: center;
        }
        
        .class-stat-value {
            font-size: 24px;
            font-weight: bold;
            color: #333;
        }
        
        .class-stat-label {
            font-size: 14px;
            color: #666;
        }
        
        .action-buttons {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .action-button {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 12px 20px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
            text-decoration: none;
            color: #333;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .action-button i {
            margin-right: 10px;
            font-size: 18px;
        }
        
        .action-button.primary {
            background: #9C27B0;
            color: white;
        }
        
        .action-button.primary:hover {
            background: #7B1FA2;
            transform: translateY(-3px);
        }
        
        .action-button:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.15);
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
                        Analisis Kesejahteraan Siswa dengan Kecerdasan Buatan
                    </p>
                </div>
                <div>
                    <a href="../../index.php" style="color: white; text-decoration: none; display: inline-flex; align-items: center; background: rgba(255,255,255,0.2); padding: 8px 15px; border-radius: 20px; font-size: 14px;">
                        <i class="fas fa-home" style="margin-right: 5px;"></i> Dashboard
                    </a>
                </div>
            </div>
        </div>

        <div class="container">
            
            <div class="class-info">
                <h2 class="class-name">Kelas <?php echo $kelas; ?></h2>
                <div class="class-stats">
                    <div class="class-stat">
                        <div class="class-stat-value"><?php echo count($students); ?></div>
                        <div class="class-stat-label">Total Siswa</div>
                    </div>
                    <div class="class-stat">
                        <div class="class-stat-value"><?php echo $class_trends['risiko_tinggi']; ?></div>
                        <div class="class-stat-label">Siswa Berisiko</div>
                    </div>
                </div>
            </div>
            
            <!-- Action Buttons -->
            <div class="action-buttons">
                <a href="interventions.php?kelas=<?php echo urlencode($kelas); ?>" class="action-button primary">
                    <i class="fas fa-clipboard-list"></i> Rekomendasi Intervensi
                </a>
                <a href="dashboard.php" class="action-button">
                    <i class="fas fa-chart-line"></i> Dashboard Utama
                </a>
            </div>
            
            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">
                            <i class="fas fa-book"></i> Akademik
                        </div>
                        <div class="stat-value"><?php echo number_format($class_trends['akademik']['skor'], 1); ?></div>
                    </div>
                    <div class="stat-progress">
                        <div class="progress-bar">
                            <div class="progress-fill <?php echo $class_trends['akademik']['skor'] >= 75 ? 'good' : ($class_trends['akademik']['skor'] >= 60 ? 'medium' : 'poor'); ?>" style="width: <?php echo min(100, $class_trends['akademik']['skor']); ?>%"></div>
                        </div>
                        <span class="progress-text">
                            <?php if ($class_trends['akademik']['trend'] == 'naik'): ?>
                                <i class="fas fa-arrow-up" style="color: #4CAF50;"></i> Naik <?php echo $class_trends['akademik']['trend_value']; ?>%
                            <?php elseif ($class_trends['akademik']['trend'] == 'turun'): ?>
                                <i class="fas fa-arrow-down" style="color: #F44336;"></i> Turun <?php echo $class_trends['akademik']['trend_value']; ?>%
                            <?php else: ?>
                                <i class="fas fa-equals" style="color: #2196F3;"></i> Stabil
                            <?php endif; ?>
                        </span>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">
                            <i class="fas fa-user-check"></i> Kehadiran
                        </div>
                        <div class="stat-value"><?php echo number_format($class_trends['kehadiran']['skor'], 1); ?>%</div>
                    </div>
                    <div class="stat-progress">
                        <div class="progress-bar">
                            <div class="progress-fill <?php echo $class_trends['kehadiran']['skor'] >= 85 ? 'good' : ($class_trends['kehadiran']['skor'] >= 70 ? 'medium' : 'poor'); ?>" style="width: <?php echo $class_trends['kehadiran']['skor']; ?>%"></div>
                        </div>
                        <span class="progress-text">
                            <?php if ($class_trends['kehadiran']['trend'] == 'naik'): ?>
                                <i class="fas fa-arrow-up" style="color: #4CAF50;"></i> Naik <?php echo $class_trends['kehadiran']['trend_value']; ?>%
                            <?php elseif ($class_trends['kehadiran']['trend'] == 'turun'): ?>
                                <i class="fas fa-arrow-down" style="color: #F44336;"></i> Turun <?php echo $class_trends['kehadiran']['trend_value']; ?>%
                            <?php else: ?>
                                <i class="fas fa-equals" style="color: #2196F3;"></i> Stabil
                            <?php endif; ?>
                        </span>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">
                            <i class="fas fa-exclamation-triangle"></i> Risiko
                        </div>
                        <div class="stat-value"><?php echo count($at_risk_students); ?></div>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-top: 10px;">
                        <div style="text-align: center;">
                            <div style="font-size: 18px; font-weight: bold; color: #F44336;"><?php echo $class_trends['risiko_tinggi']; ?></div>
                            <div style="font-size: 12px; color: #666;">Tinggi</div>
                        </div>
                        <div style="text-align: center;">
                            <div style="font-size: 18px; font-weight: bold; color: #FF9800;"><?php echo $class_trends['risiko_sedang']; ?></div>
                            <div style="font-size: 12px; color: #666;">Sedang</div>
                        </div>
                        <div style="text-align: center;">
                            <div style="font-size: 18px; font-weight: bold; color: #4CAF50;"><?php echo $class_trends['risiko_rendah']; ?></div>
                            <div style="font-size: 12px; color: #666;">Rendah</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-chart-line"></i> Analisis Kelas <?php echo htmlspecialchars($kelas); ?></h3>
                </div>
                
                <div class="chart-container">
                    <canvas id="wellnessChart"></canvas>
                </div>
                
                <!-- AI Model Info -->
                <div style="background: #f3e5f5; border-radius: 12px; padding: 20px; margin-top: 30px;">
                    <h4 style="margin-top: 0; color: #9C27B0; display: flex; align-items: center;">
                        <i class="fas fa-brain" style="margin-right: 10px;"></i> Model AI Wellness Tracker
                    </h4>
                    <p>Sistem menggunakan model machine learning untuk menganalisis data siswa dan mendeteksi risiko secara dini:</p>
                    <ul>
                        <li><strong>Deteksi Risiko Dini:</strong> Klasifikasi siswa dalam kategori risiko (Rendah, Sedang, Tinggi)</li>
                        <li><strong>Rekomendasi Intervensi:</strong> Sistem berbasis aturan untuk memberikan rekomendasi yang tepat</li>
                    </ul>
                    
                    <h5>Feature Importance:</h5>
                    <div style="display: flex; margin-top: 15px; flex-wrap: wrap;">
                        <div style="background: white; border-radius: 20px; padding: 5px 12px; margin-right: 10px; margin-bottom: 10px; font-size: 12px; display: flex; align-items: center;">
                            <span style="display: inline-block; width: 8px; height: 8px; border-radius: 50%; margin-right: 5px; background: #9C27B0;"></span> Nilai Akademik (60%)
                        </div>
                        <div style="background: white; border-radius: 20px; padding: 5px 12px; margin-right: 10px; margin-bottom: 10px; font-size: 12px; display: flex; align-items: center;">
                            <span style="display: inline-block; width: 8px; height: 8px; border-radius: 50%; margin-right: 5px; background: #2196F3;"></span> Kehadiran (40%)
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Students at Risk -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-exclamation-triangle"></i> Siswa Berisiko</h3>
                </div>
                
                <?php if (empty($at_risk_students)): ?>
                    <p style="text-align: center; padding: 20px;">Tidak ada siswa yang terdeteksi berisiko saat ini.</p>
                <?php else: ?>
                    <div style="margin-top: 20px;">
                        <?php foreach ($at_risk_students as $student): ?>
                            <div style="background: white; border-radius: 12px; padding: 15px; margin-bottom: 15px; box-shadow: 0 3px 10px rgba(0,0,0,0.1); display: flex; align-items: center; transition: transform 0.3s ease;">
                                <div style="width: 50px; height: 50px; border-radius: 50%; background: #9C27B0; color: white; display: flex; align-items: center; justify-content: center; font-size: 20px; margin-right: 15px;">
                                    <?php echo strtoupper(substr($student['siswa']['nama'], 0, 1)); ?>
                                </div>
                                <div style="flex: 1;">
                                    <h4 style="margin: 0 0 5px 0; font-size: 16px;"><?php echo htmlspecialchars($student['siswa']['nama']); ?></h4>
                                    <p style="margin: 0; font-size: 12px; color: #666;">NIS: <?php echo htmlspecialchars($student['siswa']['nis']); ?></p>
                                </div>
                                <div>
                                    <span class="risk-badge <?php echo $student['analysis']['risiko']; ?>">
                                        Risiko <?php echo ucfirst($student['analysis']['risiko']); ?>
                                    </span>
                                </div>
                                <div style="margin-left: 15px;">
                                    <a href="student_detail.php?id=<?php echo $student['siswa']['id']; ?>&kelas=<?php echo urlencode($kelas); ?>" style="color: #9C27B0;">
                                        <i class="fas fa-chevron-right"></i>
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- All Students -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-users"></i> Semua Siswa Kelas <?php echo htmlspecialchars($kelas); ?></h3>
                </div>
                
                <div class="students-grid">
                    <?php foreach ($students as $student): ?>
                        <?php 
                            // Analisis data siswa
                            $analysis = $wellnessAI->analyzeStudent($student['id']);
                        ?>
                        <div class="student-card">
                            <div class="student-header">
                                <div class="student-avatar">
                                    <?php echo strtoupper(substr($student['nama'], 0, 1)); ?>
                                </div>
                                <div class="student-name">
                                    <h4><?php echo htmlspecialchars($student['nama']); ?></h4>
                                    <p>NIS: <?php echo htmlspecialchars($student['nis']); ?></p>
                                </div>
                            </div>
                            
                            <span class="risk-badge <?php echo $analysis['risiko']; ?>">
                                Risiko <?php echo ucfirst($analysis['risiko']); ?>
                            </span>
                            
                            <div class="student-stats">
                                <div class="student-stat">
                                    <div class="student-stat-value"><?php echo number_format($analysis['akademik_skor'], 1); ?></div>
                                    <div class="student-stat-label">Akademik</div>
                                </div>
                                <div class="student-stat">
                                    <div class="student-stat-value"><?php echo number_format($analysis['kehadiran_skor'], 1); ?>%</div>
                                    <div class="student-stat-label">Kehadiran</div>
                                </div>
                            </div>
                            
                            <a href="student_detail.php?id=<?php echo $student['id']; ?>&kelas=<?php echo urlencode($kelas); ?>" style="color: #9C27B0; text-align: center; margin-top: 15px; display: block; text-decoration: none;">
                                <i class="fas fa-info-circle"></i> Detail
                            </a>
                        </div>
                    <?php endforeach; ?>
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
        // Chart data
        const ctx = document.getElementById('wellnessChart').getContext('2d');
        const wellnessChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun'],
                datasets: [
                    {
                        label: 'Akademik',
                        data: [75, 72, 78, 76, 80, <?php echo $class_trends['akademik']['skor']; ?>],
                        borderColor: '#9C27B0',
                        backgroundColor: 'rgba(156, 39, 176, 0.1)',
                        tension: 0.4,
                        fill: true
                    },
                    {
                        label: 'Kehadiran',
                        data: [90, 88, 85, 82, 86, <?php echo $class_trends['kehadiran']['skor']; ?>],
                        borderColor: '#2196F3',
                        backgroundColor: 'rgba(33, 150, 243, 0.1)',
                        tension: 0.4,
                        fill: true
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    title: {
                        display: true,
                        text: 'Tren Wellness Kelas <?php echo htmlspecialchars($kelas); ?>'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100
                    }
                }
            }
        });
    </script>
</body>
</html>