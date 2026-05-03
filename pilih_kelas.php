<?php
require_once 'config/database.php';
require_once 'config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Redirect to new admin dashboard
header('Location: admin/admin_dashboard.php');
exit();
?>

try {
    // Total siswa aktif
    $stmt = $pdo->query("SELECT COUNT(*) FROM siswa WHERE status = 'aktif'");
    $stats['total_siswa'] = $stmt->fetchColumn();

    // Rata-rata nilai
    $stmt = $pdo->query("SELECT AVG(nilai) FROM nilai_siswa WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
    $rata_nilai = $stmt->fetchColumn();
    $stats['rata_nilai'] = $rata_nilai ? round($rata_nilai, 1) : 0;

    // Siswa dengan wellness rendah
    $stmt = $pdo->query("
        SELECT COUNT(DISTINCT siswa_id)
        FROM wellness_tracking
        WHERE risk_level = 'tinggi'
        AND tanggal >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    ");
    $stats['wellness_rendah'] = $stmt->fetchColumn();

    // Siswa belum bayar (saldo kas negatif)
    $stmt = $pdo->query("
        SELECT COUNT(DISTINCT s.id)
        FROM siswa s
        LEFT JOIN (
            SELECT siswa_id,
                   SUM(CASE WHEN jenis_transaksi = 'masuk' THEN jumlah ELSE -jumlah END) as saldo
            FROM keuangan_siswa
            WHERE jenis = 'kas'
            GROUP BY siswa_id
        ) k ON s.id = k.siswa_id
        WHERE s.status = 'aktif' AND (k.saldo < 0 OR k.saldo IS NULL)
    ");
    $stats['belum_bayar'] = $stmt->fetchColumn();

    // Siswa masuk hari ini
    $stmt = $pdo->query("
        SELECT COUNT(*)
        FROM absensi
        WHERE tanggal = CURDATE() AND status = 'hadir'
    ");
    $stats['hadir_hari_ini'] = $stmt->fetchColumn();

    // Data untuk grafik perkembangan (6 bulan terakhir)
    $stmt = $pdo->query("
        SELECT
            DATE_FORMAT(created_at, '%Y-%m') as bulan,
            COUNT(*) as jumlah_siswa
        FROM siswa
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
        GROUP BY DATE_FORMAT(created_at, '%Y-%m')
        ORDER BY bulan
    ");
    $grafik_data = $stmt->fetchAll();

    // Ambil daftar kelas
    $stmt = $pdo->query("SELECT DISTINCT kelas FROM siswa WHERE status = 'aktif' ORDER BY kelas");
    $kelas_list = $stmt->fetchAll(PDO::FETCH_COLUMN);

    // Hitung siswa per kelas
    $kelas_count = [];
    foreach ($kelas_list as $kelas) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM siswa WHERE kelas = ? AND status = 'aktif'");
        $stmt->execute([$kelas]);
        $kelas_count[$kelas] = $stmt->fetchColumn();
    }

} catch (PDOException $e) {
    // Set default values on error
    $stats = [
        'total_siswa' => 0,
        'rata_nilai' => 0,
        'wellness_rendah' => 0,
        'belum_bayar' => 0,
        'hadir_hari_ini' => 0
    ];
    $grafik_data = [];
    $kelas_list = [];
    $kelas_count = [];
}

// Handle AJAX requests for real-time updates
if (isset($_GET['ajax'])) {
    header('Content-Type: application/json');

    if ($_GET['ajax'] == 'stats') {
        echo json_encode($stats);
        exit();
    }

    if ($_GET['ajax'] == 'recent_activities') {
        // Get recent activities
        $activities = [];

        // Recent attendance
        $stmt = $pdo->query("
            SELECT s.nama, a.created_at, 'attendance' as type
            FROM absensi a
            JOIN siswa s ON a.siswa_id = s.id
            WHERE a.tanggal = CURDATE() AND a.status = 'hadir'
            ORDER BY a.created_at DESC
            LIMIT 3
        ");
        $recent_attendance = $stmt->fetchAll();

        foreach ($recent_attendance as $item) {
            $activities[] = [
                'type' => 'attendance',
                'message' => $item['nama'] . ' hadir di kelas',
                'time' => time_elapsed_string($item['created_at'])
            ];
        }

        // Recent grades
        $stmt = $pdo->query("
            SELECT s.nama, n.nilai, n.mata_pelajaran, n.created_at
            FROM nilai_siswa n
            JOIN siswa s ON n.siswa_id = s.id
            WHERE n.created_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)
            ORDER BY n.created_at DESC
            LIMIT 2
        ");
        $recent_grades = $stmt->fetchAll();

        foreach ($recent_grades as $item) {
            $activities[] = [
                'type' => 'grade',
                'message' => $item['nama'] . ' mendapat nilai ' . $item['nilai'] . ' pada ' . $item['mata_pelajaran'],
                'time' => time_elapsed_string($item['created_at'])
            ];
        }

        echo json_encode($activities);
        exit();
    }
}

// Helper function for time elapsed
function time_elapsed_string($datetime, $full = false) {
    $now = new DateTime;
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    $diff->w = floor($diff->d / 7);
    $diff->d -= $diff->w * 7;

    $string = array(
        'y' => 'tahun',
        'm' => 'bulan',
        'w' => 'minggu',
        'd' => 'hari',
        'h' => 'jam',
        'i' => 'menit',
        's' => 'detik',
    );
    foreach ($string as $k => &$v) {
        if ($diff->$k) {
            $v = $diff->$k . ' ' . $v . ($diff->$k > 1 ? '' : '');
        } else {
            unset($string[$k]);
        }
    }

    if (!$full) $string = array_slice($string, 0, 1);
    return $string ? implode(', ', $string) . ' yang lalu' : 'baru saja';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Aplikasi Guru SD</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/dashboard.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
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
            background: #009688;
            color: white;
            padding: 15px;
            text-align: center;
            font-size: 20px;
            font-weight: bold;
            position: relative;
        }
        
        .btn-delete {
            background: rgba(255, 255, 255, 0.2);
            border: none;
            color: white;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
        }
        
        .btn-delete:hover {
            background: rgba(255, 0, 0, 0.5);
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
            background: #009688;
            color: white;
            border-radius: 5px;
            text-decoration: none;
            transition: background 0.3s ease;
        }
        
        .kelas-card-body .btn:hover {
            background: #00796b;
        }
        

        
        body {
            padding-bottom: 70px; /* Memberikan ruang untuk bottom nav */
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
        
        .btn-primary {
            background: #009688;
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
            background: #00796b;
        }
        
        .btn-secondary {
            background: #f0f0f0;
            color: #333;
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
        
        .btn-secondary:hover {
            background: #e0e0e0;
        }
        
        .btn-danger {
            background: #F44336;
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
        
        .btn-danger:hover {
            background: #D32F2F;
        }
        
        .btn i {
            font-size: 16px;
        }
        
        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 20px;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 600;
        }
        
        .alert.success {
            background: #e8f5e8;
            color: #2e7d32;
            border: 1px solid #4caf50;
        }
        
        .alert.error {
            background: #ffebee;
            color: #c62828;
            border: 1px solid #f44336;
        }
        
        /* Animasi untuk notifikasi */
        .alert {
            animation: fadeInOut 5s forwards;
            position: relative;
        }
        
        @keyframes fadeInOut {
            0% { opacity: 0; }
            10% { opacity: 1; }
            80% { opacity: 1; }
            100% { opacity: 0; display: none; }
        }
    </style>
</head>
<body>
    <div class="main-content">
        <!-- Header Data Siswa -->
        <div style="margin-bottom: 30px;">
            <!-- Header Background with Wave -->
            <div style="background: linear-gradient(135deg, #009688 0%, #004D40 100%); height: 180px; border-radius: 0 0 30px 30px; position: relative; overflow: hidden;">
                <div style="position: absolute; bottom: 0; left: 0; width: 100%; height: 40px;">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320" style="position: absolute; bottom: 0;">
                        <path fill="#ffffff" fill-opacity="1" d="M0,224L48,213.3C96,203,192,181,288,181.3C384,181,480,203,576,202.7C672,203,768,181,864,181.3C960,181,1056,203,1152,202.7C1248,203,1344,181,1392,170.7L1440,160L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path>
                    </svg>
                </div>
                
                <!-- Student Icons Background -->
                <div style="position: absolute; top: 10px; right: 20px; opacity: 0.2;">
                    <i class="fas fa-users" style="font-size: 40px; color: white; margin-right: 15px;"></i>
                    <i class="fas fa-user-graduate" style="font-size: 35px; color: white; margin-right: 15px;"></i>
                    <i class="fas fa-book-reader" style="font-size: 30px; color: white;"></i>
                </div>
                
                <!-- Content Overlay -->
                <div style="position: absolute; top: 0; left: 0; width: 100%; padding: 20px; display: flex; justify-content: space-between; align-items: flex-start;">
                    <div>
                        <h1 style="color: white; font-size: 28px; margin: 0; font-weight: bold; text-shadow: 1px 1px 3px rgba(0,0,0,0.2);">
                            <i class="fas fa-users" style="margin-right: 10px;"></i>Data Siswa
                        </h1>
                        <p style="color: white; margin: 5px 0 0; font-size: 14px; font-weight: 500; opacity: 0.9;">
                            Pilih Kelas untuk Melihat Data Siswa
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div class="container">
            <?php if (!empty($success_message)): ?>
                <div class="alert success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $success_message; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($error_message)): ?>
                <div class="alert error">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php echo $error_message; ?>
                </div>
            <?php endif; ?>

            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                <h2><i class="fas fa-chalkboard"></i> Daftar Kelas</h2>
                <button onclick="document.getElementById('tambahKelasModal').style.display='block'" class="btn btn-primary" style="display: flex; align-items: center; gap: 5px;">
                    <i class="fas fa-plus-circle"></i> Tambah Kelas
                </button>
            </div>
            <p>Pilih kelas untuk melihat dan mengelola data siswa:</p>
            
            <div class="kelas-cards">
                <?php foreach ($kelas_list as $kelas): ?>
                    <div class="kelas-card">
                        <div class="kelas-card-header">
                            <span>Kelas <?php echo htmlspecialchars($kelas); ?></span>
                            <?php if ($kelas_count[$kelas] == 0): ?>
                                <button type="button" class="btn-delete" onclick="confirmDeleteKelas('<?php echo htmlspecialchars($kelas); ?>')">
                                    <i class="fas fa-trash"></i>
                                </button>
                            <?php endif; ?>
                        </div>
                        <div class="kelas-card-body">
                            <div class="count"><?php echo $kelas_count[$kelas]; ?></div>
                            <div class="label">Siswa</div>
                            <a href="datasiswa.php?kelas=<?php echo urlencode($kelas); ?>" class="btn">Lihat Data</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Modal Tambah Kelas -->
            <div id="tambahKelasModal" class="modal">
                <div class="modal-content">
                    <div class="modal-header">
                        <h3><i class="fas fa-plus-circle"></i> Tambah Kelas Baru</h3>
                        <span class="close" onclick="document.getElementById('tambahKelasModal').style.display='none'">&times;</span>
                    </div>
                    <form method="POST">
                        <div class="form-group">
                            <label for="kelas_baru">Nama Kelas:</label>
                            <input type="text" id="kelas_baru" name="kelas_baru" placeholder="Contoh: 1A, 2B, dst." required>
                        </div>
                        <button type="submit" name="tambah_kelas" class="btn btn-primary">
                            <i class="fas fa-save"></i> Simpan Kelas
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Modal Hapus Kelas -->
            <div id="hapusKelasModal" class="modal">
                <div class="modal-content">
                    <div class="modal-header">
                        <h3><i class="fas fa-trash"></i> Hapus Kelas</h3>
                        <span class="close" onclick="document.getElementById('hapusKelasModal').style.display='none'">&times;</span>
                    </div>
                    <form method="POST">
                        <input type="hidden" id="kelas_hapus" name="kelas_hapus">
                        <p style="margin-bottom: 20px;">Apakah Anda yakin ingin menghapus kelas <strong id="nama_kelas_hapus"></strong>?</p>
                        <p style="color: #F44336; margin-bottom: 20px;">Perhatian: Tindakan ini tidak dapat dibatalkan!</p>
                        <div class="form-actions">
                            <button type="button" class="btn btn-secondary" onclick="document.getElementById('hapusKelasModal').style.display='none'">
                                <i class="fas fa-times"></i> Batal
                            </button>
                            <button type="submit" name="hapus_kelas" class="btn btn-danger">
                                <i class="fas fa-trash"></i> Hapus Kelas
                            </button>
                        </div>
                    </form>
                </div>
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
            color: #009688;
            background: rgba(0, 150, 136, 0.1);
            border-radius: 12px;
            transform: scale(1.05);
        }
        
        .nav-item.active i {
            color: #009688;
            filter: drop-shadow(0 2px 4px rgba(0, 150, 136, 0.3));
        }
        
        .nav-item i {
            font-size: 20px;
            margin-bottom: 4px;
        }
        
        .nav-item:hover:not(.active) {
            color: #4DB6AC;
        }
    </style>

    <script>
        // Script untuk menghilangkan notifikasi secara otomatis
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert');
            if (alerts.length > 0) {
                setTimeout(function() {
                    alerts.forEach(function(alert) {
                        alert.style.display = 'none';
                    });
                }, 5000); // Hilang setelah 5 detik
            }
            
            // Tutup modal saat form berhasil disubmit
            <?php if ($success_message): ?>
            document.getElementById('tambahKelasModal').style.display = 'none';
            document.getElementById('hapusKelasModal').style.display = 'none';
            <?php endif; ?>
        });
        
        // Fungsi untuk konfirmasi hapus kelas
        function confirmDeleteKelas(kelas) {
            document.getElementById('kelas_hapus').value = kelas;
            document.getElementById('nama_kelas_hapus').textContent = kelas;
            document.getElementById('hapusKelasModal').style.display = 'block';
        }
    </script>
</body>
</html>