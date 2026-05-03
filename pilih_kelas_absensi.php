<?php
require_once 'config/database.php';
require_once 'config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$current_page = 'absensi';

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

// Jika form disubmit
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['kelas'])) {
    $kelas = $_POST['kelas'];
    $tanggal = date('Y-m-d'); // Default tanggal hari ini
    header("Location: absensi.php?kelas=" . urlencode($kelas) . "&date=" . urlencode($tanggal));
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pilih Kelas - Absensi SD AL-BIRU</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/dashboard.css" rel="stylesheet">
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
            color: #4CAF50;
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
            cursor: pointer;
        }
        
        .kelas-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.15);
        }
        
        .kelas-card-header {
            background: #4CAF50;
            color: white;
            padding: 15px;
            text-align: center;
            font-size: 20px;
            font-weight: bold;
            position: relative;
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
            background: #4CAF50;
            color: white;
            border-radius: 5px;
            text-decoration: none;
            transition: background 0.3s ease;
            cursor: pointer;
        }
        
        .kelas-card-body .btn:hover {
            background: #388E3C;
        }
        
        .kelas-card.selected .kelas-card-header {
            background: #388E3C;
        }
        
        .kelas-card.selected {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.15);
        }
    </style>
</head>
<body>
    <div class="main-content">
        <!-- Header Absensi -->
        <div style="position: relative; margin-bottom: 30px;">
            <!-- Header Background with Wave -->
            <div style="background: linear-gradient(135deg, #4CAF50 0%, #388E3C 100%); height: 180px; border-radius: 0 0 30px 30px; position: relative; overflow: hidden;">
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
                        <i class="fas fa-user-check" style="margin-right: 10px;"></i>Pilih Kelas
                    </h1>
                    <p style="color: white; margin: 5px 0 0; font-size: 14px; opacity: 0.9;">
                        Absensi SD AL-BIRU
                    </p>
                </div>
            </div>
        </div>

        <div class="container">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                <h2><i class="fas fa-chalkboard"></i> Daftar Kelas</h2>
            </div>
            <p>Pilih kelas untuk melakukan absensi siswa:</p>
            
            <form method="POST" id="kelasForm">
                <input type="hidden" name="kelas" id="selectedKelas" value="">
                
                <div class="kelas-cards">
                    <?php if (empty($kelas_list)): ?>
                        <p style="grid-column: 1 / -1; text-align: center;">Tidak ada data kelas</p>
                    <?php else: ?>
                        <?php foreach ($kelas_list as $kelas): ?>
                            <div class="kelas-card" data-kelas="<?php echo $kelas; ?>">
                                <div class="kelas-card-header">
                                    <span>Kelas <?php echo htmlspecialchars($kelas); ?></span>
                                </div>
                                <div class="kelas-card-body">
                                    <div class="count"><?php echo $kelas_count[$kelas]; ?></div>
                                    <div class="label">Siswa</div>
                                    <div class="btn" onclick="submitKelas('<?php echo $kelas; ?>')">
                                         Mulai Absen
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Bottom Navigation -->
    <nav class="bottom-nav">
        <a href="index.php" class="nav-item">
            <i class="fas fa-home"></i>
            <span>Home</span>
        </a>
        <a href="absen.php" class="nav-item active">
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
        function submitKelas(kelas) {
            document.getElementById('selectedKelas').value = kelas;
            document.getElementById('kelasForm').submit();
        }
        
        document.addEventListener('DOMContentLoaded', function() {
            const kelasCards = document.querySelectorAll('.kelas-card');
            
            kelasCards.forEach(card => {
                // Klik pada card (bukan tombol) hanya menandai sebagai selected
                card.addEventListener('click', function(e) {
                    // Jika yang diklik adalah tombol, jangan lakukan apa-apa di sini
                    // karena tombol punya handler sendiri
                    if (e.target.classList.contains('btn') || e.target.closest('.btn')) {
                        return;
                    }
                    
                    // Remove selected class from all cards
                    kelasCards.forEach(c => c.classList.remove('selected'));
                    
                    // Add selected class to clicked card
                    this.classList.add('selected');
                });
                
                // Double click pada card untuk submit
                card.addEventListener('dblclick', function() {
                    const kelas = this.getAttribute('data-kelas');
                    submitKelas(kelas);
                });
            });
        });
    </script>
</body>
</html>