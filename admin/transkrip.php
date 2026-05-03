<?php
require_once '../config/database.php';
require_once '../config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$current_page = 'transkrip';

// Get user info
$stmt = $pdo->prepare("SELECT nama, jabatan FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user_info = $stmt->fetch();

// Get grades data
$nilai_data = [];
try {
    // Try to get from nilai_siswa table first
    $stmt = $pdo->query("
        SELECT n.*, s.nama as nama_siswa, s.kelas, s.nis
        FROM nilai_siswa n
        JOIN siswa s ON n.siswa_id = s.id
        ORDER BY n.created_at DESC
        LIMIT 50
    ");
    $nilai_data = $stmt->fetchAll();
    
    // If no data, try nilai table
    if (empty($nilai_data)) {
        $stmt = $pdo->query("
            SELECT n.*, s.nama as nama_siswa, s.kelas, s.nis
            FROM nilai n
            JOIN siswa s ON n.siswa_id = s.id
            ORDER BY n.created_at DESC
            LIMIT 50
        ");
        $nilai_data = $stmt->fetchAll();
    }
} catch (PDOException $e) {
    $nilai_data = [];
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['tambah_nilai'])) {
        $siswa_id = $_POST['siswa_id'];
        $mata_pelajaran = $_POST['mata_pelajaran'];
        $nilai = $_POST['nilai'];
        $jenis_penilaian = $_POST['jenis_penilaian'];
        $keterangan = $_POST['keterangan'];
        
        try {
            // Try to insert into nilai_siswa table first
            $stmt = $pdo->prepare("
                INSERT INTO nilai_siswa (siswa_id, materi, nilai, jenis_penilaian, keterangan, created_at)
                VALUES (?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$siswa_id, $mata_pelajaran, $nilai, $jenis_penilaian, $keterangan]);
            
            $success_message = "Nilai berhasil ditambahkan!";
            
            // Refresh data
            $stmt = $pdo->query("
                SELECT n.*, s.nama as nama_siswa, s.kelas, s.nis
                FROM nilai_siswa n
                JOIN siswa s ON n.siswa_id = s.id
                ORDER BY n.created_at DESC
                LIMIT 50
            ");
            $nilai_data = $stmt->fetchAll();
            
        } catch (PDOException $e) {
            // If nilai_siswa doesn't exist, try nilai table
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO nilai (siswa_id, mata_pelajaran, nilai, jenis_penilaian, keterangan, created_at)
                    VALUES (?, ?, ?, ?, ?, NOW())
                ");
                $stmt->execute([$siswa_id, $mata_pelajaran, $nilai, $jenis_penilaian, $keterangan]);
                
                $success_message = "Nilai berhasil ditambahkan!";
                
                // Refresh data
                $stmt = $pdo->query("
                    SELECT n.*, s.nama as nama_siswa, s.kelas, s.nis
                    FROM nilai n
                    JOIN siswa s ON n.siswa_id = s.id
                    ORDER BY n.created_at DESC
                    LIMIT 50
                ");
                $nilai_data = $stmt->fetchAll();
                
            } catch (PDOException $e2) {
                $error_message = "Error: " . $e2->getMessage();
            }
        }
    }
}

// Get list of students for dropdown
$siswa_list = [];
try {
    $stmt = $pdo->query("SELECT id, nama, kelas, nis FROM siswa WHERE status = 'aktif' ORDER BY kelas, nama");
    $siswa_list = $stmt->fetchAll();
} catch (PDOException $e) {
    $siswa_list = [];
}

// Mata pelajaran list
$mata_pelajaran_list = [
    'Matematika',
    'Bahasa Indonesia',
    'IPA',
    'IPS',
    'Bahasa Inggris',
    'Pendidikan Agama',
    'PKn',
    'Seni Budaya',
    'Penjaskes',
    'Muatan Lokal'
];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transkrip Nilai - Admin Panel</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #f8f9fa;
            color: #333;
        }

        .admin-container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: 250px;
            background: #2c3e50;
            color: white;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            z-index: 1000;
        }

        .sidebar-header {
            padding: 20px;
            background: #34495e;
            border-bottom: 1px solid #3d566e;
        }

        .sidebar-header h2 {
            font-size: 18px;
            font-weight: 600;
            color: white;
        }

        .sidebar-menu {
            padding: 20px 0;
        }

        .menu-item {
            display: block;
            padding: 12px 20px;
            color: #bdc3c7;
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }

        .menu-item:hover,
        .menu-item.active {
            background: #007A0E;
            color: white;
            border-left-color: #007A0E;
        }

        .menu-item i {
            width: 20px;
            margin-right: 10px;
            text-align: center;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 250px;
            padding: 0;
        }

        /* Header */
        .header {
            background: white;
            padding: 15px 30px;
            border-bottom: 1px solid #e9ecef;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header h1 {
            font-size: 24px;
            font-weight: 600;
            color: #2c3e50;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .user-avatar {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background: #3498db;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
        }

        .user-details span {
            font-size: 14px;
            color: #666;
        }

        /* Content Area */
        .content {
            padding: 30px;
        }

        /* Form Styles */
        .form-container {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }

        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            margin-bottom: 5px;
            font-weight: 500;
            color: #2c3e50;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: #3498db;
            color: white;
        }

        .btn-primary:hover {
            background: #2980b9;
        }

        /* Table Styles */
        .table-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .table-header {
            padding: 20px;
            border-bottom: 1px solid #e9ecef;
        }

        .table-header h3 {
            color: #2c3e50;
            font-size: 18px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e9ecef;
        }

        th {
            background: #f8f9fa;
            font-weight: 600;
            color: #2c3e50;
        }

        .badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 500;
        }

        .badge-success {
            background: #d4edda;
            color: #155724;
        }

        .badge-warning {
            background: #fff3cd;
            color: #856404;
        }

        .badge-danger {
            background: #f8d7da;
            color: #721c24;
        }

        .alert {
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .grade-badge {
            font-weight: bold;
            padding: 6px 12px;
            border-radius: 20px;
        }

        .grade-a { background: #d4edda; color: #155724; }
        .grade-b { background: #cce5ff; color: #004085; }
        .grade-c { background: #fff3cd; color: #856404; }
        .grade-d { background: #f8d7da; color: #721c24; }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>Admin Panel</h2>
            </div>
            <nav class="sidebar-menu">
                <a href="admin_dashboard.php" class="menu-item">
                    <i class="fas fa-tachometer-alt"></i>
                    Dashboard
                </a>
                <a href="keuangan.php" class="menu-item">
                    <i class="fas fa-wallet"></i>
                    Keuangan
                </a>
                <a href="transkrip.php" class="menu-item active">
                    <i class="fas fa-file-alt"></i>
                    Transkrip Nilai
                </a>
                <a href="ai_wellness.php" class="menu-item">
                    <i class="fas fa-brain"></i>
                    AI Wellness
                </a>
                <a href="wellness.php" class="menu-item">
                    <i class="fas fa-heart"></i>
                    Wellness Manual
                </a>
                <a href="data_siswa.php" class="menu-item">
                    <i class="fas fa-users"></i>
                    Data Siswa
                </a>
                <a href="data_guru.php" class="menu-item">
                    <i class="fas fa-chalkboard-teacher"></i>
                    Data Guru
                </a>
                <a href="kelola_absensi_guru.php" class="menu-item">
                    <i class="fas fa-clipboard-check"></i>
                    Kelola Absensi Guru
                </a>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <div class="header">
                <h1>Transkrip Nilai</h1>
                <div class="user-info">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($user_info['nama'] ?? 'A', 0, 1)); ?>
                    </div>
                    <div class="user-details">
                        <div style="font-weight: 600;"><?php echo htmlspecialchars($user_info['nama'] ?? 'Admin'); ?></div>
                        <span><?php echo htmlspecialchars($user_info['jabatan'] ?? 'Administrator'); ?></span>
                    </div>
                </div>
            </div>

            <!-- Content -->
            <div class="content">
                <?php if (isset($success_message)): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($error_message)): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
                    </div>
                <?php endif; ?>

                <!-- Add Grade Form -->
                <div class="form-container">
                    <h3 style="margin-bottom: 20px; color: #2c3e50;">
                        <i class="fas fa-plus-circle"></i> Tambah Nilai
                    </h3>
                    <form method="POST">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="siswa_id">Siswa</label>
                                <select name="siswa_id" id="siswa_id" required>
                                    <option value="">Pilih Siswa</option>
                                    <?php foreach ($siswa_list as $siswa): ?>
                                        <option value="<?php echo $siswa['id']; ?>">
                                            <?php echo htmlspecialchars($siswa['nis'] . ' - ' . $siswa['nama'] . ' (Kelas ' . $siswa['kelas'] . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="mata_pelajaran">Mata Pelajaran</label>
                                <select name="mata_pelajaran" id="mata_pelajaran" required>
                                    <option value="">Pilih Mata Pelajaran</option>
                                    <?php foreach ($mata_pelajaran_list as $mapel): ?>
                                        <option value="<?php echo $mapel; ?>"><?php echo $mapel; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="jenis_penilaian">Jenis Penilaian</label>
                                <select name="jenis_penilaian" id="jenis_penilaian" required>
                                    <option value="">Pilih Jenis Penilaian</option>
                                    <option value="Harian">Ulangan Harian</option>
                                    <option value="UTS">Ujian Tengah Semester</option>
                                    <option value="UAS">Ujian Akhir Semester</option>
                                    <option value="Tugas">Tugas</option>
                                    <option value="Praktik">Praktik</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="nilai">Nilai (0-100)</label>
                                <input type="number" name="nilai" id="nilai" min="0" max="100" required>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="keterangan">Keterangan</label>
                                <textarea name="keterangan" id="keterangan" rows="3" placeholder="Keterangan tambahan..."></textarea>
                            </div>
                        </div>
                        <button type="submit" name="tambah_nilai" class="btn btn-primary">
                            <i class="fas fa-save"></i> Simpan Nilai
                        </button>
                    </form>
                </div>

                <!-- Grades History -->
                <div class="table-container">
                    <div class="table-header">
                        <h3><i class="fas fa-chart-bar"></i> Data Nilai Siswa</h3>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>NIS</th>
                                <th>Nama Siswa</th>
                                <th>Kelas</th>
                                <th>Mata Pelajaran</th>
                                <th>Jenis</th>
                                <th>Nilai</th>
                                <th>Grade</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($nilai_data)): ?>
                                <tr>
                                    <td colspan="9" style="text-align: center; color: #666; padding: 30px;">
                                        <i class="fas fa-inbox"></i><br>
                                        Belum ada data nilai
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($nilai_data as $data): ?>
                                    <?php
                                    $nilai = $data['nilai'];
                                    $grade = '';
                                    $grade_class = '';

                                    if ($nilai >= 85) {
                                        $grade = 'A';
                                        $grade_class = 'grade-a';
                                    } elseif ($nilai >= 75) {
                                        $grade = 'B';
                                        $grade_class = 'grade-b';
                                    } elseif ($nilai >= 65) {
                                        $grade = 'C';
                                        $grade_class = 'grade-c';
                                    } else {
                                        $grade = 'D';
                                        $grade_class = 'grade-d';
                                    }
                                    ?>
                                    <tr>
                                        <td><?php echo date('d/m/Y', strtotime($data['created_at'])); ?></td>
                                        <td><?php echo htmlspecialchars($data['nis']); ?></td>
                                        <td><?php echo htmlspecialchars($data['nama_siswa']); ?></td>
                                        <td><?php echo htmlspecialchars($data['kelas']); ?></td>
                                        <td><?php echo htmlspecialchars($data['materi'] ?? $data['mata_pelajaran'] ?? '-'); ?></td>
                                        <td>
                                            <span class="badge badge-info">
                                                <?php echo htmlspecialchars($data['jenis_penilaian'] ?? 'Harian'); ?>
                                            </span>
                                        </td>
                                        <td style="font-weight: bold; font-size: 16px;"><?php echo $nilai; ?></td>
                                        <td>
                                            <span class="grade-badge <?php echo $grade_class; ?>">
                                                <?php echo $grade; ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($data['keterangan'] ?? '-'); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
