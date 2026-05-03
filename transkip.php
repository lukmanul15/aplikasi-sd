<?php
require_once 'config/database.php';
require_once 'config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$current_page = 'transkrip';
$success_message = '';
$error_message = '';

// Filter kelas dan siswa
$filter_kelas = isset($_GET['kelas']) ? $_GET['kelas'] : '';
$filter_siswa = isset($_GET['siswa_id']) ? $_GET['siswa_id'] : '';
$filter_semester = isset($_GET['semester']) ? $_GET['semester'] : 'Ganjil';
$filter_tahun = isset($_GET['tahun_ajaran']) ? $_GET['tahun_ajaran'] : date('Y') . '/' . (date('Y') + 1);

// Ambil daftar kelas
$stmt = $pdo->query("SELECT DISTINCT kelas FROM siswa WHERE status = 'aktif' ORDER BY kelas");
$kelas_list = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Ambil daftar siswa berdasarkan kelas
$siswa_list = [];
if (!empty($filter_kelas)) {
    $stmt = $pdo->prepare("SELECT id, nis, nama FROM siswa WHERE kelas = ? AND status = 'aktif' ORDER BY nama");
    $stmt->execute([$filter_kelas]);
    $siswa_list = $stmt->fetchAll();
}

// Daftar semester dan tahun ajaran
$semester_list = ['Ganjil', 'Genap'];
$current_year = date('Y');
$tahun_ajaran_list = [];
for ($i = -2; $i <= 0; $i++) {
    $year = $current_year + $i;
    $tahun_ajaran_list[] = $year . '/' . ($year + 1);
}

// Daftar mata pelajaran
$mata_pelajaran_list = [
    'Pendidikan Agama',
    'Pendidikan Kewarganegaraan',
    'Bahasa Indonesia',
    'Matematika',
    'Ilmu Pengetahuan Alam',
    'Ilmu Pengetahuan Sosial',
    'Seni Budaya dan Prakarya',
    'Pendidikan Jasmani',
    'Bahasa Inggris',
    'Muatan Lokal'
];

// Bobot nilai
$bobot = [
    'harian_lisan' => 10,  // 10%
    'harian_tulisan' => 15, // 15%
    'uts' => 30,           // 30%
    'uas' => 35,           // 35%
    'kehadiran' => 10      // 10%
];

// Data siswa dan nilai
$siswa_data = null;
$nilai_data = [];

if (!empty($filter_siswa)) {
    // Ambil data siswa
    $stmt = $pdo->prepare("SELECT * FROM siswa WHERE id = ?");
    $stmt->execute([$filter_siswa]);
    $siswa_data = $stmt->fetch();
    
    if ($siswa_data) {
        // 1. Ambil nilai harian lisan
        $stmt = $pdo->prepare("
            SELECT AVG(nilai) as rata_nilai
            FROM nilai_siswa
            WHERE siswa_id = ? AND jenis_nilai = 'lisan'
        ");
        $stmt->execute([$filter_siswa]);
        $nilai_lisan = $stmt->fetch();
        $nilai_data['harian_lisan'] = $nilai_lisan['rata_nilai'] ? round($nilai_lisan['rata_nilai'], 2) : 0;
        
        // 2. Ambil nilai harian tulisan
        $stmt = $pdo->prepare("
            SELECT AVG(nilai) as rata_nilai
            FROM nilai_siswa
            WHERE siswa_id = ? AND jenis_nilai = 'tulisan'
        ");
        $stmt->execute([$filter_siswa]);
        $nilai_tulisan = $stmt->fetch();
        $nilai_data['harian_tulisan'] = $nilai_tulisan['rata_nilai'] ? round($nilai_tulisan['rata_nilai'], 2) : 0;
        
        // 3. Ambil nilai UTS
        $stmt = $pdo->prepare("
            SELECT AVG(nilai) as rata_nilai
            FROM nilai_ujian
            WHERE siswa_id = ? AND jenis_ujian = 'UTS' AND semester = ? AND tahun_ajaran = ?
        ");
        $stmt->execute([$filter_siswa, $filter_semester, $filter_tahun]);
        $nilai_uts = $stmt->fetch();
        $nilai_data['uts'] = $nilai_uts['rata_nilai'] ? round($nilai_uts['rata_nilai'], 2) : 0;
        
        // 4. Ambil nilai UAS
        $stmt = $pdo->prepare("
            SELECT AVG(nilai) as rata_nilai
            FROM nilai_ujian
            WHERE siswa_id = ? AND jenis_ujian = 'UAS' AND semester = ? AND tahun_ajaran = ?
        ");
        $stmt->execute([$filter_siswa, $filter_semester, $filter_tahun]);
        $nilai_uas = $stmt->fetch();
        $nilai_data['uas'] = $nilai_uas['rata_nilai'] ? round($nilai_uas['rata_nilai'], 2) : 0;
        
        // 5. Ambil nilai kehadiran (asumsi: 100% jika tidak ada data)
        $nilai_data['kehadiran'] = 100; // Default 100%
        
        // Hitung nilai per mata pelajaran
        $nilai_mapel = [];
        foreach ($mata_pelajaran_list as $mapel) {
            // Ambil nilai UTS per mapel
            $stmt = $pdo->prepare("
                SELECT nilai
                FROM nilai_ujian
                WHERE siswa_id = ? AND jenis_ujian = 'UTS' AND mata_pelajaran = ? AND semester = ? AND tahun_ajaran = ?
            ");
            $stmt->execute([$filter_siswa, $mapel, $filter_semester, $filter_tahun]);
            $uts_mapel = $stmt->fetch();
            
            // Ambil nilai UAS per mapel
            $stmt = $pdo->prepare("
                SELECT nilai
                FROM nilai_ujian
                WHERE siswa_id = ? AND jenis_ujian = 'UAS' AND mata_pelajaran = ? AND semester = ? AND tahun_ajaran = ?
            ");
            $stmt->execute([$filter_siswa, $mapel, $filter_semester, $filter_tahun]);
            $uas_mapel = $stmt->fetch();
            
            $nilai_mapel[$mapel] = [
                'uts' => $uts_mapel ? $uts_mapel['nilai'] : 0,
                'uas' => $uas_mapel ? $uas_mapel['nilai'] : 0,
                'total' => 0
            ];
            
            // Hitung nilai total per mapel (UTS 40% + UAS 60%)
            if ($uts_mapel || $uas_mapel) {
                $nilai_mapel[$mapel]['total'] = ($nilai_mapel[$mapel]['uts'] * 0.4) + ($nilai_mapel[$mapel]['uas'] * 0.6);
            }
        }
        
        // Hitung nilai akhir
        $nilai_akhir = 0;
        $nilai_akhir += ($nilai_data['harian_lisan'] * $bobot['harian_lisan'] / 100);
        $nilai_akhir += ($nilai_data['harian_tulisan'] * $bobot['harian_tulisan'] / 100);
        $nilai_akhir += ($nilai_data['uts'] * $bobot['uts'] / 100);
        $nilai_akhir += ($nilai_data['uas'] * $bobot['uas'] / 100);
        $nilai_akhir += ($nilai_data['kehadiran'] * $bobot['kehadiran'] / 100);
        
        $nilai_data['nilai_akhir'] = round($nilai_akhir, 2);
        $nilai_data['nilai_mapel'] = $nilai_mapel;
        
        // Tentukan predikat
        if ($nilai_akhir >= 90) {
            $nilai_data['predikat'] = 'A (Sangat Baik)';
        } elseif ($nilai_akhir >= 80) {
            $nilai_data['predikat'] = 'B (Baik)';
        } elseif ($nilai_akhir >= 70) {
            $nilai_data['predikat'] = 'C (Cukup)';
        } elseif ($nilai_akhir >= 60) {
            $nilai_data['predikat'] = 'D (Kurang)';
        } else {
            $nilai_data['predikat'] = 'E (Sangat Kurang)';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transkrip Nilai - SD AL-BIRU</title>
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
            color: #9C27B0;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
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
        
        .form-group select, .form-group input {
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
            background: #9C27B0;
            color: white;
        }
        
        .btn-primary:hover {
            background: #7B1FA2;
        }
        
        .btn-secondary {
            background: #f0f0f0;
            color: #333;
        }
        
        .btn-secondary:hover {
            background: #e0e0e0;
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
        
        /* School Logo */
        .school-logo {
            text-align: center;
            margin-bottom: 20px;
        }
        
        .school-logo img {
            max-height: 80px;
        }
        
        .school-name {
            font-size: 24px;
            font-weight: bold;
            color: #333;
            margin: 10px 0 5px;
        }
        
        .school-address {
            font-size: 14px;
            color: #666;
        }
        
        /* Transkrip Styles */
        .transkrip-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .transkrip-title {
            font-size: 24px;
            font-weight: bold;
            margin: 0 0 10px;
        }
        
        .transkrip-subtitle {
            font-size: 16px;
            margin: 0;
        }
        
        .siswa-info {
            margin-bottom: 30px;
        }
        
        .siswa-info table {
            width: auto;
        }
        
        .siswa-info td {
            padding: 5px 15px 5px 0;
            border: none;
        }
        
        .nilai-section {
            margin-bottom: 30px;
        }
        
        .nilai-section h4 {
            margin: 0 0 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #e0e0e0;
            color: #333;
        }
        
        .nilai-komponen td:nth-child(2) {
            text-align: center;
        }
        
        .nilai-komponen td:nth-child(3) {
            text-align: center;
        }
        
        .nilai-komponen tr.total {
            font-weight: bold;
            background-color: #f9f9f9;
        }
        
        .nilai-mapel th, .nilai-mapel td {
            text-align: center;
        }
        
        .nilai-mapel th:first-child, .nilai-mapel td:first-child {
            text-align: left;
        }
        
        .nilai-akhir {
            font-size: 18px;
            font-weight: bold;
            text-align: center;
            margin: 30px 0;
            padding: 15px;
            background-color: #f5f5f5;
            border-radius: 10px;
        }
        
        .print-btn {
            margin-top: 20px;
            text-align: center;
        }
        
        @media print {
            .no-print {
                display: none;
            }
            
            body {
                padding: 0;
                margin: 0;
            }
            
            .card {
                box-shadow: none;
                padding: 0;
            }
        }
    </style>
</head>
<body>
    <div class="main-content">
        <!-- Header Transkrip -->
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
                        <i class="fas fa-file-alt" style="margin-right: 10px;"></i>Transkrip Nilai
                    </h1>
                    <p style="color: white; margin: 5px 0 0; font-size: 14px; opacity: 0.9;">
                        SD AL-BIRU
                    </p>
                </div>
                <div>
                    <a href="nilai.php" style="color: white; text-decoration: none; display: inline-flex; align-items: center; background: rgba(255,255,255,0.2); padding: 8px 15px; border-radius: 20px; font-size: 14px;">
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

            <!-- Filter Siswa -->
            <div class="card no-print">
                <div class="card-header">
                    <h3><i class="fas fa-filter"></i> Filter Transkrip</h3>
                </div>
                <form method="GET">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="kelas">Kelas:</label>
                            <select name="kelas" id="kelas" onchange="this.form.submit()">
                                <option value="">-- Pilih Kelas --</option>
                                <?php foreach ($kelas_list as $kelas): ?>
                                    <option value="<?php echo $kelas; ?>" <?php echo ($filter_kelas == $kelas) ? 'selected' : ''; ?>>
                                        Kelas <?php echo $kelas; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="siswa_id">Siswa:</label>
                            <select name="siswa_id" id="siswa_id" <?php echo empty($filter_kelas) ? 'disabled' : ''; ?>>
                                <option value="">-- Pilih Siswa --</option>
                                <?php foreach ($siswa_list as $siswa): ?>
                                    <option value="<?php echo $siswa['id']; ?>" <?php echo ($filter_siswa == $siswa['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($siswa['nama']) . ' (' . htmlspecialchars($siswa['nis']) . ')'; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="semester">Semester:</label>
                            <select name="semester" id="semester">
                                <?php foreach ($semester_list as $semester): ?>
                                    <option value="<?php echo $semester; ?>" <?php echo ($filter_semester == $semester) ? 'selected' : ''; ?>>
                                        <?php echo $semester; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="tahun_ajaran">Tahun Ajaran:</label>
                            <select name="tahun_ajaran" id="tahun_ajaran">
                                <?php foreach ($tahun_ajaran_list as $tahun): ?>
                                    <option value="<?php echo $tahun; ?>" <?php echo ($filter_tahun == $tahun) ? 'selected' : ''; ?>>
                                        <?php echo $tahun; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Tampilkan Transkrip
                        </button>
                    </div>
                </form>
            </div>

            <?php if ($siswa_data && !empty($nilai_data)): ?>
                <!-- Transkrip Nilai -->
                <div class="card" id="transkrip">
                    <!-- School Info -->
                    <div class="school-logo">
                        <h2 class="school-name">SD AL-BIRU</h2>
                        <p class="school-address">Jl. Pendidikan No. 123, Kota Indah</p>
                    </div>
                    
                    <div class="transkrip-header">
                        <h2 class="transkrip-title">TRANSKRIP NILAI SISWA</h2>
                        <p class="transkrip-subtitle">Semester <?php echo $filter_semester; ?> - Tahun Ajaran <?php echo $filter_tahun; ?></p>
                    </div>
                    
                    <div class="siswa-info">
                        <table>
                            <tr>
                                <td>Nama Siswa</td>
                                <td>: <?php echo htmlspecialchars($siswa_data['nama']); ?></td>
                            </tr>
                            <tr>
                                <td>NIS</td>
                                <td>: <?php echo htmlspecialchars($siswa_data['nis']); ?></td>
                            </tr>
                            <tr>
                                <td>Kelas</td>
                                <td>: <?php echo htmlspecialchars($siswa_data['kelas']); ?></td>
                            </tr>
                        </table>
                    </div>
                    
                    <div class="nilai-section">
                        <h4>A. Komponen Penilaian</h4>
                        <div class="table-responsive">
                            <table class="nilai-komponen">
                                <thead>
                                    <tr>
                                        <th>Komponen</th>
                                        <th>Nilai</th>
                                        <th>Bobot</th>
                                        <th>Nilai Tertimbang</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>1. Nilai Harian Lisan</td>
                                        <td><?php echo $nilai_data['harian_lisan']; ?></td>
                                        <td><?php echo $bobot['harian_lisan']; ?>%</td>
                                        <td><?php echo number_format($nilai_data['harian_lisan'] * $bobot['harian_lisan'] / 100, 2); ?></td>
                                    </tr>
                                    <tr>
                                        <td>2. Nilai Harian Tulisan</td>
                                        <td><?php echo $nilai_data['harian_tulisan']; ?></td>
                                        <td><?php echo $bobot['harian_tulisan']; ?>%</td>
                                        <td><?php echo number_format($nilai_data['harian_tulisan'] * $bobot['harian_tulisan'] / 100, 2); ?></td>
                                    </tr>
                                    <tr>
                                        <td>3. Nilai UTS</td>
                                        <td><?php echo $nilai_data['uts']; ?></td>
                                        <td><?php echo $bobot['uts']; ?>%</td>
                                        <td><?php echo number_format($nilai_data['uts'] * $bobot['uts'] / 100, 2); ?></td>
                                    </tr>
                                    <tr>
                                        <td>4. Nilai UAS</td>
                                        <td><?php echo $nilai_data['uas']; ?></td>
                                        <td><?php echo $bobot['uas']; ?>%</td>
                                        <td><?php echo number_format($nilai_data['uas'] * $bobot['uas'] / 100, 2); ?></td>
                                    </tr>
                                    <tr>
                                        <td>5. Kehadiran</td>
                                        <td><?php echo $nilai_data['kehadiran']; ?></td>
                                        <td><?php echo $bobot['kehadiran']; ?>%</td>
                                        <td><?php echo number_format($nilai_data['kehadiran'] * $bobot['kehadiran'] / 100, 2); ?></td>
                                    </tr>
                                    <tr class="total">
                                        <td>Total</td>
                                        <td></td>
                                        <td>100%</td>
                                        <td><?php echo $nilai_data['nilai_akhir']; ?></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <div class="nilai-section">
                        <h4>B. Nilai Per Mata Pelajaran</h4>
                        <div class="table-responsive">
                            <table class="nilai-mapel">
                                <thead>
                                    <tr>
                                        <th>Mata Pelajaran</th>
                                        <th>Nilai UTS</th>
                                        <th>Nilai UAS</th>
                                        <th>Nilai Akhir</th>
                                        <th>Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($nilai_data['nilai_mapel'] as $mapel => $nilai): ?>
                                        <tr>
                                            <td><?php echo $mapel; ?></td>
                                            <td><?php echo $nilai['uts']; ?></td>
                                            <td><?php echo $nilai['uas']; ?></td>
                                            <td><?php echo round($nilai['total'], 2); ?></td>
                                            <td>
                                                <?php
                                                $total = $nilai['total'];
                                                if ($total >= 90) echo 'Sangat Baik';
                                                elseif ($total >= 80) echo 'Baik';
                                                elseif ($total >= 70) echo 'Cukup';
                                                elseif ($total >= 60) echo 'Kurang';
                                                else echo 'Perlu Bimbingan';
                                                ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <div class="nilai-akhir">
                        <p>Nilai Akhir: <?php echo $nilai_data['nilai_akhir']; ?></p>
                        <p>Predikat: <?php echo $nilai_data['predikat']; ?></p>
                    </div>
                    
                    <div style="display: flex; justify-content: space-between; margin-top: 50px;">
                        <div style="text-align: center;">
                            <p>Orang Tua/Wali</p>
                            <div style="height: 60px;"></div>
                            <p>_________________</p>
                        </div>
                        
                        <div style="text-align: center;">
                            <p>Kota Indah, <?php echo date('d F Y'); ?></p>
                            <p>Wali Kelas</p>
                            <div style="height: 60px;"></div>
                            <p>_________________</p>
                        </div>
                    </div>
                    
                    <div style="text-align: center; margin-top: 30px;">
                        <p>Mengetahui,</p>
                        <p>Kepala Sekolah</p>
                        <div style="height: 60px;"></div>
                        <p>_________________</p>
                        <p>NIP. ____________</p>
                    </div>
                    
                    <div class="print-btn no-print">
                        <button onclick="window.print()" class="btn btn-primary">
                            <i class="fas fa-print"></i> Cetak Transkrip
                        </button>
                    </div>
                </div>
            <?php elseif (!empty($filter_siswa)): ?>
                <div class="card">
                    <div style="text-align: center; padding: 30px;">
                        <i class="fas fa-exclamation-circle" style="font-size: 48px; color: #ccc; margin-bottom: 20px;"></i>
                        <p>Data nilai tidak ditemukan untuk siswa ini.</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Bottom Navigation -->
    <nav class="bottom-nav no-print">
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
            color: #BA68C8;
        }
    </style>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-submit form when siswa is selected
            const siswaSelect = document.getElementById('siswa_id');
            if (siswaSelect) {
                siswaSelect.addEventListener('change', function() {
                    if (this.value) {
                        this.form.submit();
                    }
                });
            }
        });
    </script>
</body>
</html>