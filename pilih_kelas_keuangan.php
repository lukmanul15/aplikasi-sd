<?php
require_once 'config/database.php';
require_once 'config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$current_page = 'keuangan';

// Ambil daftar kelas yang tersedia
$stmt = $pdo->query("SELECT DISTINCT kelas FROM siswa ORDER BY kelas");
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
    <title>Pilih Kelas - Keuangan</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/dashboard.css" rel="stylesheet">
    <style>
        body {
            padding-bottom: 70px; /* Memberikan ruang untuk bottom nav */
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .kelas-cards {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }
        
        .kelas-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            overflow: hidden;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            text-decoration: none;
            color: inherit;
        }
        
        .kelas-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.15);
        }
        
        .kelas-card-header {
            background: #FFA500;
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
        
        .kelas-card-body .count {
            font-size: 24px;
            font-weight: bold;
            color: #333;
            margin-bottom: 10px;
        }
        
        .kelas-card-body .label {
            color: #666;
            margin-bottom: 15px;
        }
        
        .kelas-card-body .btn {
            display: inline-block;
            padding: 8px 15px;
            background: #FFA500;
            color: white;
            border-radius: 5px;
            text-decoration: none;
            transition: background 0.3s ease;
        }
        
        .kelas-card-body .btn:hover {
            background: #FF8C00;
        }
        
        .btn-primary {
            background: #FFA500;
            color: white;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 15px;
            border-radius: 5px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            background: #FF8C00;
        }
        
        .btn-primary i {
            font-size: 16px;
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            overflow-y: auto;
            padding: 20px 0;
        }
        
        .modal-content {
            background: white;
            margin: 5% auto;
            padding: 30px;
            border-radius: 15px;
            width: 400px;
            max-width: 90%;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            position: relative;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .modal-header h3 {
            margin: 0;
            color: #333;
        }
        
        .close {
            color: #aaa;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        
        .close:hover {
            color: #333;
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
        
        .form-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
        }
        
        .btn {
            padding: 10px 15px;
            border-radius: 5px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            transition: all 0.3s ease;
        }
    </style>
</head>
<body>
    <div class="main-content">
        <!-- Header Keuangan -->
        <div style="margin-bottom: 30px;">
            <!-- Header Background with Wave -->
            <div style="background: linear-gradient(135deg, #FFD700 0%, #FFA500 100%); height: 180px; border-radius: 0 0 30px 30px; position: relative; overflow: hidden;">
                <div style="position: absolute; bottom: 0; left: 0; width: 100%; height: 40px;">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320" style="position: absolute; bottom: 0;">
                        <path fill="#ffffff" fill-opacity="1" d="M0,224L48,213.3C96,203,192,181,288,181.3C384,181,480,203,576,202.7C672,203,768,181,864,181.3C960,181,1056,203,1152,202.7C1248,203,1344,181,1392,170.7L1440,160L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path>
                    </svg>
                </div>
                
                <!-- Finance Icons Background -->
                <div style="position: absolute; top: 10px; right: 20px; opacity: 0.2;">
                    <i class="fas fa-coins" style="font-size: 40px; color: white; margin-right: 15px;"></i>
                    <i class="fas fa-chart-line" style="font-size: 35px; color: white; margin-right: 15px;"></i>
                    <i class="fas fa-piggy-bank" style="font-size: 30px; color: white;"></i>
                </div>
                
                <!-- Content Overlay -->
                <div style="position: absolute; top: 0; left: 0; width: 100%; padding: 20px; display: flex; justify-content: space-between; align-items: flex-start;">
                    <div>
                        <h1 style="color: white; font-size: 28px; margin: 0; font-weight: bold; text-shadow: 1px 1px 3px rgba(0,0,0,0.2);">
                            <i class="fas fa-money-bill-wave" style="margin-right: 10px;"></i>Sistem Keuangan
                        </h1>
                        <p style="color: white; margin: 5px 0 0; font-size: 14px; font-weight: 500; opacity: 0.9;">
                            Pilih Kelas untuk Melihat Data Keuangan
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div class="container">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                <h2><i class="fas fa-chalkboard"></i> Daftar Kelas</h2>
            </div>
            <p>Pilih kelas untuk melihat dan mengelola data keuangan:</p>
            
            <div class="kelas-cards">
                <?php foreach ($kelas_list as $kelas): ?>
                    <a href="modules/keuangan/kelas.php?kelas=<?php echo urlencode($kelas); ?>" class="kelas-card">
                        <div class="kelas-card-header">
                            Kelas <?php echo htmlspecialchars($kelas); ?>
                        </div>
                        <div class="kelas-card-body">
                            <div class="count"><?php echo $kelas_count[$kelas]; ?></div>
                            <div class="label">Siswa</div>
                            <div class="btn">Lihat Keuangan</div>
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
        <a href="keuangan.php" class="nav-item active">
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