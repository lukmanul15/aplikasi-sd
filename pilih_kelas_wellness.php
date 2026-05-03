<?php
require_once 'config/database.php';
require_once 'config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Ambil daftar kelas
$stmt = $pdo->query("SELECT DISTINCT kelas FROM siswa WHERE status = 'aktif' ORDER BY kelas");
$kelas_list = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Jika hanya ada satu kelas, redirect langsung ke halaman wellness untuk kelas tersebut
if (count($kelas_list) == 1) {
    header('Location: modules/ai/class_dashboard.php?kelas=' . urlencode($kelas_list[0]));
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pilih Kelas - AI Wellness Tracker</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/dashboard.css" rel="stylesheet">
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
        
        .class-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }
        
        .class-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            text-decoration: none;
            color: inherit;
        }
        
        .class-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.15);
        }
        
        .class-header {
            padding: 20px;
            background: linear-gradient(135deg, #9C27B0 0%, #673AB7 100%);
            color: white;
            text-align: center;
        }
        
        .class-header h3 {
            margin: 0;
            font-size: 24px;
            text-shadow: 1px 1px 3px rgba(0,0,0,0.2);
        }
        
        .class-body {
            padding: 20px;
            text-align: center;
        }
        
        .class-icon {
            font-size: 48px;
            margin-bottom: 20px;
            color: #9C27B0;
        }
        
        .class-btn {
            display: inline-block;
            padding: 10px 20px;
            background: #9C27B0;
            color: white;
            border-radius: 5px;
            font-weight: 600;
            margin-top: 15px;
            transition: background 0.3s ease;
        }
        
        .class-btn:hover {
            background: #7B1FA2;
        }
        
        .page-title {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .page-title h1 {
            font-size: 28px;
            color: #333;
            margin: 0 0 10px;
        }
        
        .page-title p {
            font-size: 16px;
            color: #666;
            margin: 0;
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
                    <a href="index.php" style="color: white; text-decoration: none; display: inline-flex; align-items: center; background: rgba(255,255,255,0.2); padding: 8px 15px; border-radius: 20px; font-size: 14px;">
                        <i class="fas fa-home" style="margin-right: 5px;"></i> Dashboard
                    </a>
                </div>
            </div>
        </div>

        <div class="container">
            <div class="school-info">
                <div class="school-logo">
                    <i class="fas fa-school"></i>
                </div>
                <h2 class="school-name">SD AL-BIRU</h2>
                <p class="school-address">Jl. Pendidikan No. 123, Kota Pendidikan</p>
            </div>
            
            <div class="page-title">
                <h1>Pilih Kelas</h1>
                <p>Silakan pilih kelas untuk melihat analisis AI Wellness Tracker</p>
            </div>
            
            <div class="class-grid">
                <?php foreach ($kelas_list as $kelas): ?>
                    <a href="modules/ai/class_dashboard.php?kelas=<?php echo urlencode($kelas); ?>" class="class-card">
                        <div class="class-header">
                            <h3>Kelas <?php echo htmlspecialchars($kelas); ?></h3>
                        </div>
                        <div class="class-body">
                            <div class="class-icon">
                                <i class="fas fa-users"></i>
                            </div>
                            <p>Lihat analisis kesejahteraan siswa untuk Kelas <?php echo htmlspecialchars($kelas); ?></p>
                            <div class="class-btn">Pilih Kelas</div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Bottom Navigation -->
    <nav class="bottom-nav">
        <a href="index.php" class="nav-item">
            <i class="fas fa-home"></i>
            <span>Home</span>
        </a>
        <a href="absen.php" class="nav-item">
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
</body>
</html>