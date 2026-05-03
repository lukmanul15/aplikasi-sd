<?php
require_once '../../config/database.php';
require_once '../../config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$current_page = 'nilai';
$success_message = '';
$error_message = '';
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'input';

// Cek apakah tabel nilai_siswa sudah ada
$table_exists = false;
try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'nilai_siswa'");
    $table_exists = $stmt->rowCount() > 0;
} catch (PDOException $e) {
    // Tabel tidak ada
}

// Jika tabel belum ada, buat tabel
if (!$table_exists) {
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS nilai_siswa (
                id INT(11) NOT NULL AUTO_INCREMENT,
                siswa_id INT(11) NOT NULL,
                tanggal DATE NOT NULL,
                jenis_nilai VARCHAR(20) NOT NULL,
                nilai FLOAT NOT NULL,
                materi VARCHAR(255) NOT NULL,
                keterangan TEXT,
                created_by INT(11) NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id)
            )
        ");
        $table_exists = true;
    } catch (PDOException $e) {
        $error_message = "Error membuat tabel: " . $e->getMessage();
    }
}

// Proses form input nilai tulisan
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_nilai'])) {
    $siswa_id = $_POST['siswa_id'];
    $tanggal = $_POST['tanggal'];
    $nilai = $_POST['nilai'];
    $keterangan = $_POST['keterangan'];
    $materi = $_POST['materi'];
    
    // Validasi input
    if (empty($siswa_id) || empty($tanggal) || empty($nilai) || empty($materi)) {
        $error_message = "Siswa, tanggal, nilai, dan materi wajib diisi!";
    } else {
        try {
            // Simpan nilai tulisan ke database
            $stmt = $pdo->prepare("
                INSERT INTO nilai_siswa (siswa_id, tanggal, jenis_nilai, nilai, materi, keterangan, created_by)
                VALUES (?, ?, 'tulisan', ?, ?, ?, ?)
            ");
            $stmt->execute([$siswa_id, $tanggal, $nilai, $materi, $keterangan, $user_id]);
            $success_message = "Nilai ujian tulisan berhasil disimpan!";
            $active_tab = 'riwayat'; // Pindah ke tab riwayat setelah simpan
        } catch (PDOException $e) {
            $error_message = "Error: " . $e->getMessage();
        }
    }
}

// Ambil daftar kelas untuk filter
$stmt = $pdo->query("SELECT DISTINCT kelas FROM siswa WHERE status = 'aktif' ORDER BY kelas");
$kelas_list = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Filter kelas dari parameter URL
$filter_kelas = isset($_GET['kelas']) ? $_GET['kelas'] : '';

// Ambil daftar siswa berdasarkan kelas
$siswa_list = [];
if (!empty($filter_kelas)) {
    $stmt = $pdo->prepare("SELECT id, nis, nama FROM siswa WHERE kelas = ? AND status = 'aktif' ORDER BY nama");
    $stmt->execute([$filter_kelas]);
    $siswa_list = $stmt->fetchAll();
}

// Ambil riwayat nilai tulisan
$nilai_list = [];
if (!empty($filter_kelas) && $table_exists) {
    try {
        $stmt = $pdo->prepare("
            SELECT n.*, s.nama, s.nis
            FROM nilai_siswa n
            JOIN siswa s ON n.siswa_id = s.id
            WHERE s.kelas = ? AND n.jenis_nilai = 'tulisan'
            ORDER BY n.tanggal DESC, s.nama
            LIMIT 50
        ");
        $stmt->execute([$filter_kelas]);
        $nilai_list = $stmt->fetchAll();
    } catch (PDOException $e) {
        // Jika error, set nilai_list sebagai array kosong
        $nilai_list = [];
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Input Nilai Tulisan - Aplikasi Guru SD</title>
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
            color: #2196F3;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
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
        
        .form-group select, .form-group input, .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
        }
        
        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 20px;
        }
        
        .btn {
            padding: 10px 15px;
            border-radius: 5px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .btn-primary {
            background: #2196F3;
            color: white;
        }
        
        .btn-primary:hover {
            background: #1976D2;
        }
        
        .btn-secondary {
            background: #f0f0f0;
            color: #333;
        }
        
        .btn-secondary:hover {
            background: #e0e0e0;
        }
        
        .filter-form {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            align-items: center;
        }
        
        .table-responsive {
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #e0e0e0;
        }
        
        th {
            background: #f8f9fa;
            font-weight: 600;
            color: #333;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 600;
            animation: fadeInOut 5s forwards;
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
        
        @keyframes fadeInOut {
            0% { opacity: 0; }
            10% { opacity: 1; }
            80% { opacity: 1; }
            100% { opacity: 0; display: none; }
        }
        
        /* Tab Navigation */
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
        }
        
        .tab-link.active {
            color: #2196F3;
            border-bottom-color: #2196F3;
            background: rgba(33, 150, 243, 0.05);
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
        <!-- Header Nilai Tulisan -->
        <div style="position: relative; margin-bottom: 30px;">
            <!-- Header Background with Wave -->
            <div style="background: linear-gradient(135deg, #2196F3 0%, #1976D2 100%); height: 180px; border-radius: 0 0 30px 30px; position: relative; overflow: hidden;">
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
                        <i class="fas fa-pen-alt" style="margin-right: 10px;"></i>Nilai Ujian Tulisan
                    </h1>
                    <p style="color: white; margin: 5px 0 0; font-size: 14px; opacity: 0.9;">
                        Kelas <?php echo htmlspecialchars($filter_kelas); ?>
                    </p>
                </div>
                <div>
                    <a href="../../nilai.php?kelas=<?php echo urlencode($filter_kelas); ?>" style="color: white; text-decoration: none; display: inline-flex; align-items: center; background: rgba(255,255,255,0.2); padding: 8px 15px; border-radius: 20px; font-size: 14px;">
                        <i class="fas fa-arrow-left" style="margin-right: 5px;"></i> Kembali
                    </a>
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

            <!-- Tab Navigation -->
            <div class="tab-nav">
                <a href="?kelas=<?php echo urlencode($filter_kelas); ?>&tab=input" class="tab-link <?php echo $active_tab == 'input' ? 'active' : ''; ?>">
                    <i class="fas fa-edit"></i> Input Nilai
                </a>
                <a href="?kelas=<?php echo urlencode($filter_kelas); ?>&tab=riwayat" class="tab-link <?php echo $active_tab == 'riwayat' ? 'active' : ''; ?>">
                    <i class="fas fa-history"></i> Riwayat Nilai
                </a>
            </div>

            <!-- Tab Content: Input Nilai -->
            <div class="tab-content <?php echo $active_tab == 'input' ? 'active' : ''; ?>" id="input-tab">
                <!-- Form Input Nilai -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-edit"></i> Input Nilai Ujian Tulisan</h3>
                    </div>
                    
                    <?php if (empty($filter_kelas)): ?>
                        <div style="text-align: center; padding: 20px;">
                            <i class="fas fa-info-circle" style="font-size: 48px; color: #ccc; margin-bottom: 10px;"></i>
                            <p>Silakan pilih kelas terlebih dahulu</p>
                        </div>
                    <?php else: ?>
                        <form method="POST">
                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="siswa_id">Pilih Siswa:</label>
                                    <select name="siswa_id" id="siswa_id" required>
                                        <option value="">-- Pilih Siswa --</option>
                                        <?php foreach ($siswa_list as $siswa): ?>
                                            <option value="<?php echo $siswa['id']; ?>">
                                                <?php echo htmlspecialchars($siswa['nama']) . ' (' . htmlspecialchars($siswa['nis']) . ')'; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label for="tanggal">Tanggal Ujian:</label>
                                    <input type="date" name="tanggal" id="tanggal" value="<?php echo date('Y-m-d'); ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="nilai">Nilai (0-100):</label>
                                    <input type="number" name="nilai" id="nilai" min="0" max="100" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="materi">Materi Ujian:</label>
                                    <input type="text" name="materi" id="materi" placeholder="Contoh: Matematika Bab 3" required>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="keterangan">Keterangan:</label>
                                <textarea name="keterangan" id="keterangan" rows="3" placeholder="Catatan tambahan tentang ujian tulisan"></textarea>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" name="submit_nilai" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Simpan Nilai
                                </button>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Tab Content: Riwayat Nilai -->
            <div class="tab-content <?php echo $active_tab == 'riwayat' ? 'active' : ''; ?>" id="riwayat-tab">
                <!-- Tabel Riwayat Nilai -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-history"></i> Riwayat Nilai Ujian Tulisan</h3>
                    </div>
                    
                    <?php if (empty($nilai_list)): ?>
                        <div style="text-align: center; padding: 20px;">
                            <i class="fas fa-info-circle" style="font-size: 48px; color: #ccc; margin-bottom: 10px;"></i>
                            <p>Belum ada data nilai ujian tulisan untuk kelas ini</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Nama Siswa</th>
                                        <th>Materi</th>
                                        <th>Nilai</th>
                                        <th>Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($nilai_list as $nilai): ?>
                                        <tr>
                                            <td><?php echo date('d/m/Y', strtotime($nilai['tanggal'])); ?></td>
                                            <td><?php echo htmlspecialchars($nilai['nama']) . ' (' . htmlspecialchars($nilai['nis']) . ')'; ?></td>
                                            <td><?php echo htmlspecialchars($nilai['materi']); ?></td>
                                            <td><?php echo $nilai['nilai']; ?></td>
                                            <td><?php echo htmlspecialchars($nilai['keterangan']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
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
        <a href="../../nilai.php" class="nav-item active">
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
        });
    </script>
</body>
</html>