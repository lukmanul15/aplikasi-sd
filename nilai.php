<?php
require_once 'config/database.php';
require_once 'config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Redirect ke halaman pilih kelas jika tidak ada kelas yang dipilih
if (!isset($_GET['kelas']) || empty($_GET['kelas'])) {
    header('Location: pilih_kelas_nilai.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$current_page = 'nilai';
$filter_kelas = $_GET['kelas'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nilai - Aplikasi Guru SD</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/dashboard.css" rel="stylesheet">
    <style>
        .nilai-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .menu-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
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
        
        .menu-card.lisan .menu-icon {
            color: #FF9800;
        }
        
        .menu-card.tulisan .menu-icon {
            color: #2196F3;
        }
        
        .menu-card.uts .menu-icon {
            color: #9C27B0;
        }
        
        .menu-card.uas .menu-icon {
            color: #4CAF50;
        }
        
        .menu-card.soal .menu-icon {
            color: #E91E63;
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
        
        .menu-card.lisan:hover .menu-btn {
            background: #FF9800;
            color: white;
        }
        
        .menu-card.tulisan:hover .menu-btn {
            background: #2196F3;
            color: white;
        }
        
        .menu-card.uts:hover .menu-btn {
            background: #9C27B0;
            color: white;
        }
        
        .menu-card.uas:hover .menu-btn {
            background: #4CAF50;
            color: white;
        }
        
        .menu-card.soal:hover .menu-btn {
            background: #E91E63;
            color: white;
        }
        
        .section-title {
            margin-top: 40px;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid #e0e0e0;
            color: #333;
            font-size: 20px;
            font-weight: 600;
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
                        Pengelolaan Nilai Siswa Kelas <?php echo htmlspecialchars($filter_kelas); ?> - SD AL-BIRU
                    </p>
                </div>
                <div>
                    <a href="pilih_kelas_nilai.php" style="color: white; text-decoration: none; display: inline-flex; align-items: center; background: rgba(255,255,255,0.2); padding: 8px 15px; border-radius: 20px; font-size: 14px;">
                        <i class="fas fa-exchange-alt" style="margin-right: 5px;"></i> Ganti Kelas
                    </a>
                </div>
            </div>
        </div>

        <div class="nilai-container">
            <!-- Nilai Harian -->
            <h2 class="section-title"><i class="fas fa-calendar-day" style="margin-right: 10px;"></i> Nilai Harian</h2>
            <div class="menu-cards">
                <a href="modules/nilai/nilai_lisan.php?kelas=<?php echo urlencode($filter_kelas); ?>" class="menu-card lisan">
                    <div class="menu-card-header">
                        <h3>Ujian Harian Lisan</h3>
                    </div>
                    <div class="menu-card-body">
                        <div class="menu-icon">
                            <i class="fas fa-microphone"></i>
                        </div>
                        <p>Input nilai ujian harian lisan atau hafalan siswa</p>
                        <div class="menu-btn">Input Nilai Lisan</div>
                    </div>
                </a>
                
                <a href="modules/nilai/nilai_tulisan.php?kelas=<?php echo urlencode($filter_kelas); ?>" class="menu-card tulisan">
                    <div class="menu-card-header">
                        <h3>Ujian Harian Tulisan</h3>
                    </div>
                    <div class="menu-card-body">
                        <div class="menu-icon">
                            <i class="fas fa-pen-alt"></i>
                        </div>
                        <p>Input nilai ujian harian tulisan atau tertulis siswa</p>
                        <div class="menu-btn">Input Nilai Tulisan</div>
                    </div>
                </a>
            </div>
            
            <!-- Nilai Ujian -->
            <h2 class="section-title"><i class="fas fa-file-alt" style="margin-right: 10px;"></i> Nilai Ujian</h2>
            <div class="menu-cards">
                <a href="modules/nilai/nilai_uts.php?kelas=<?php echo urlencode($filter_kelas); ?>" class="menu-card uts">
                    <div class="menu-card-header">
                        <h3>Ujian Tengah Semester</h3>
                    </div>
                    <div class="menu-card-body">
                        <div class="menu-icon">
                            <i class="fas fa-clipboard-check"></i>
                        </div>
                        <p>Input nilai ujian tengah semester (UTS)</p>
                        <div class="menu-btn">Input Nilai UTS</div>
                    </div>
                </a>
                
                <a href="modules/nilai/nilai_uas.php?kelas=<?php echo urlencode($filter_kelas); ?>" class="menu-card uas">
                    <div class="menu-card-header">
                        <h3>Ujian Akhir Semester</h3>
                    </div>
                    <div class="menu-card-body">
                        <div class="menu-icon">
                            <i class="fas fa-graduation-cap"></i>
                        </div>
                        <p>Input nilai ujian akhir semester (UAS)</p>
                        <div class="menu-btn">Input Nilai UAS</div>
                    </div>
                </a>
            </div>
            
            <!-- Bank Soal -->
            <h2 class="section-title"><i class="fas fa-book" style="margin-right: 10px;"></i> Bank Soal</h2>
            <div class="menu-cards">
                <a href="modules/nilai/bank_soal.php?kelas=<?php echo urlencode($filter_kelas); ?>" class="menu-card soal">
                    <div class="menu-card-header">
                        <h3>Bank Soal Ujian</h3>
                    </div>
                    <div class="menu-card-body">
                        <div class="menu-icon">
                            <i class="fas fa-file-upload"></i>
                        </div>
                        <p>Upload dan kelola soal ujian untuk dicetak</p>
                        <div class="menu-btn">Kelola Soal</div>
                    </div>
                </a>
            </div>
            
            <!-- Transkrip Nilai -->
            <h2 class="section-title"><i class="fas fa-file-alt" style="margin-right: 10px;"></i> Transkrip Nilai</h2>
            <div class="menu-cards">
                <a href="modules/nilai/transkrip.php?kelas=<?php echo urlencode($filter_kelas); ?>" class="menu-card">
                    <div class="menu-card-header">
                        <h3>Transkrip Nilai Siswa</h3>
                    </div>
                    <div class="menu-card-body">
                        <div class="menu-icon" style="color: #9C27B0;">
                            <i class="fas fa-file-alt"></i>
                        </div>
                        <p>Lihat dan cetak transkrip nilai lengkap siswa</p>
                        <div class="menu-btn" style="background: #9C27B0; color: white;">Lihat Transkrip</div>
                    </div>
                </a>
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