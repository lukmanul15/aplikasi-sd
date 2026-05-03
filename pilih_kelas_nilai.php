<?php
require_once 'config/database.php';
require_once 'config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$current_page = 'nilai';

// Ambil daftar kelas
$stmt = $pdo->query("SELECT DISTINCT kelas FROM siswa WHERE status = 'aktif' ORDER BY kelas");
$kelas_list = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Hitung jumlah siswa per kelas
$kelas_count = [];
foreach ($kelas_list as $kelas) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM siswa WHERE kelas = ? AND status = 'aktif'");
    $stmt->execute([$kelas]);
    $kelas_count[$kelas] = $stmt->fetchColumn();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pilih Kelas - Nilai - Aplikasi Guru SD</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/dashboard.css" rel="stylesheet">
    <style>
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .kelas-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }
        
        .kelas-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            text-decoration: none;
            color: inherit;
            display: block;
        }
        
        .kelas-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.15);
        }
        
        .kelas-card-header {
            background: #9C27B0;
            color: white;
            padding: 15px;
            text-align: center;
            font-size: 20px;
            font-weight: bold;
        }
        
        .kelas-card-body {
            padding: 20px;
            text-align: center;
        }
        
        .count {
            font-size: 36px;
            font-weight: bold;
            color: #333;
            margin-bottom: 5px;
        }
        
        .label {
            color: #666;
            margin-bottom: 15px;
        }
        
        .btn {
            display: inline-block;
            padding: 8px 15px;
            background: #f0f0f0;
            border-radius: 5px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .kelas-card:hover .btn {
            background: #9C27B0;
            color: white;
        }
        
        .section-title {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
            color: #333;
        }
        
        .section-title i {
            margin-right: 10px;
            color: #9C27B0;
            font-size: 24px;
        }
        
        .section-title h2 {
            margin: 0;
            font-size: 24px;
        }
        
        .jenis-nilai-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin-top: 40px;
        }
        
        .jenis-nilai-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .jenis-nilai-card-header {
            padding: 20px;
            background: #f8f9fa;
            border-bottom: 1px solid #e0e0e0;
            text-align: center;
        }
        
        .jenis-nilai-card-header h3 {
            margin: 0;
            color: #333;
            font-size: 20px;
        }
        
        .jenis-nilai-card-body {
            padding: 30px;
            text-align: center;
        }
        
        .jenis-nilai-icon {
            font-size: 48px;
            margin-bottom: 20px;
        }
        
        .jenis-nilai-card.lisan .jenis-nilai-icon {
            color: #FF9800;
        }
        
        .jenis-nilai-card.tulisan .jenis-nilai-icon {
            color: #2196F3;
        }
    </style>
</head>
<body>
    <div class="main-content">
        <!-- Header Nilai -->
        <div style="position: relative; margin-bottom: 30px;">
            <!-- Header Background with Wave -->
            <div style="background: linear-gradient(135deg, #9C27B0 0%, #673AB7 100%); height: 180px; border-radius: 0 0 30px 30px; position: relative; overflow: hidden;">
                <div style="position: absolute; bottom: 0; left: 0; width: 100%; height: 40px;">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320" style="position: absolute; bottom: 0;">
                        <path fill="white" fill-opacity="1" d="M0,224L48,213.3C96,203,192,181,288,181.3C384,181,480,203,576,202.7C672,203,768,181,864,181.3C960,181,1056,203,1152,202.7C1248,203,1344,181,1392,170.7L1440,160L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path>
                    </svg>
                </div>
                
                <!-- Education Icons Background -->
                <div style="position: absolute; top: 10px; right: 20px; opacity: 0.2;">
                    <i class="fas fa-book" style="font-size: 40px; color: white; margin-right: 15px;"></i>
                    <i class="fas fa-graduation-cap" style="font-size: 35px; color: white; margin-right: 15px;"></i>
                    <i class="fas fa-pencil-alt" style="font-size: 30px; color: white;"></i>
                </div>
            </div>
            
            <!-- Content Overlay -->
            <div style="position: absolute; top: 0; left: 0; width: 100%; padding: 20px; display: flex; justify-content: space-between; align-items: flex-start;">
                <div>
                    <h1 style="color: white; font-size: 28px; margin: 0; text-shadow: 1px 1px 3px rgba(0,0,0,0.2);">
                        <i class="fas fa-chart-line" style="margin-right: 10px;"></i>Sistem Nilai
                    </h1>
                    <p style="color: white; margin: 5px 0 0; font-size: 14px; opacity: 0.9;">
                        Pilih Kelas untuk Input Nilai
                    </p>
                </div>
            </div>
        </div>

        <div class="container">
            <div class="section-title">
                <i class="fas fa-school"></i>
                <h2>Pilih Kelas</h2>
            </div>
            
            <div class="kelas-grid">
                <?php foreach ($kelas_list as $kelas): ?>
                    <a href="nilai.php?kelas=<?php echo urlencode($kelas); ?>" class="kelas-card">
                        <div class="kelas-card-header">
                            Kelas <?php echo htmlspecialchars($kelas); ?>
                        </div>
                        <div class="kelas-card-body">
                            <div class="count"><?php echo $kelas_count[$kelas]; ?></div>
                            <div class="label">Siswa</div>
                            <div class="btn">Pilih Kelas</div>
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
        <a href="nilai.php" class="nav-item active">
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
            color: #BA68C8;
        }
    </style>
</body>
</html>