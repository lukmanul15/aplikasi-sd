<?php
require_once '../../config/database.php';
require_once '../../config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$siswa_id = isset($_GET['id']) ? $_GET['id'] : 0;
$filter_kelas = isset($_GET['kelas']) ? $_GET['kelas'] : '';

// Redirect jika tidak ada siswa_id
if (empty($siswa_id)) {
    header('Location: index.php?kelas=' . urlencode($filter_kelas));
    exit();
}

// Ambil data siswa
$stmt = $pdo->prepare("SELECT id, nis, nama, kelas FROM siswa WHERE id = ?");
$stmt->execute([$siswa_id]);
$siswa = $stmt->fetch();

if (!$siswa) {
    header('Location: index.php?kelas=' . urlencode($filter_kelas));
    exit();
}

// Data akademik (nilai)
try {
    $stmt = $pdo->prepare("
        SELECT nilai, jenis, created_at
        FROM nilai_siswa
        WHERE siswa_id = ?
        ORDER BY created_at DESC
    ");
    $stmt->execute([$siswa_id]);
    $nilai_data = $stmt->fetchAll();
} catch (PDOException $e) {
    // Jika tabel nilai_siswa tidak ada atau error lainnya
    $nilai_data = [];
}

// Data kehadiran
try {
    $stmt = $pdo->prepare("
        SELECT tanggal, status, keterangan
        FROM absensi
        WHERE siswa_id = ?
        ORDER BY tanggal DESC
        LIMIT 30
    ");
    $stmt->execute([$siswa_id]);
    $absensi_data = $stmt->fetchAll();
} catch (PDOException $e) {
    $absensi_data = [];
}

// Data emosi
try {
    $stmt = $pdo->prepare("
        SELECT tanggal, emosi, catatan
        FROM siswa_emosi
        WHERE siswa_id = ?
        ORDER BY tanggal DESC
        LIMIT 30
    ");
    $stmt->execute([$siswa_id]);
    $emosi_data = $stmt->fetchAll();
} catch (PDOException $e) {
    $emosi_data = [];
}

// Data intervensi
try {
    $stmt = $pdo->prepare("
        SELECT jenis, tingkat_risiko, rekomendasi, status, created_at
        FROM siswa_intervensi
        WHERE siswa_id = ?
        ORDER BY created_at DESC
    ");
    $stmt->execute([$siswa_id]);
    $intervensi_data = $stmt->fetchAll();
} catch (PDOException $e) {
    $intervensi_data = [];
}

// Hitung statistik
$nilai_avg = 0;
$nilai_count = count($nilai_data);
if ($nilai_count > 0) {
    $nilai_sum = 0;
    foreach ($nilai_data as $nilai) {
        $nilai_sum += $nilai['nilai'];
    }
    $nilai_avg = $nilai_sum / $nilai_count;
}

$kehadiran_count = count($absensi_data);
$hadir_count = 0;
if ($kehadiran_count > 0) {
    foreach ($absensi_data as $absensi) {
        if ($absensi['status'] == 'hadir') {
            $hadir_count++;
        }
    }
}
$kehadiran_pct = $kehadiran_count > 0 ? ($hadir_count / $kehadiran_count) * 100 : 0;

// Generate rekomendasi intervensi
$rekomendasi = [];

// Rekomendasi akademik
if ($nilai_avg < 60) {
    $rekomendasi[] = [
        'jenis' => 'akademik',
        'tingkat_risiko' => 'tinggi',
        'rekomendasi' => 'Siswa memerlukan program remedial intensif dan pendampingan khusus untuk meningkatkan nilai akademik yang sangat rendah.'
    ];
} else if ($nilai_avg < 75) {
    $rekomendasi[] = [
        'jenis' => 'akademik',
        'tingkat_risiko' => 'sedang',
        'rekomendasi' => 'Siswa memerlukan bimbingan tambahan untuk mata pelajaran tertentu dan pemantauan kemajuan secara berkala.'
    ];
}

// Rekomendasi kehadiran
if ($kehadiran_pct < 70) {
    $rekomendasi[] = [
        'jenis' => 'kehadiran',
        'tingkat_risiko' => 'tinggi',
        'rekomendasi' => 'Perlu komunikasi intensif dengan orang tua dan kunjungan rumah untuk mengatasi masalah kehadiran yang sangat rendah.'
    ];
} else if ($kehadiran_pct < 85) {
    $rekomendasi[] = [
        'jenis' => 'kehadiran',
        'tingkat_risiko' => 'sedang',
        'rekomendasi' => 'Perlu pemantauan kehadiran harian dan komunikasi rutin dengan orang tua untuk meningkatkan kehadiran.'
    ];
}

// Rekomendasi emosi
$emosi_negatif = 0;
foreach ($emosi_data as $emosi) {
    if (in_array($emosi['emosi'], ['sedih', 'marah', 'takut', 'cemas'])) {
        $emosi_negatif++;
    }
}
$emosi_negatif_pct = count($emosi_data) > 0 ? ($emosi_negatif / count($emosi_data)) * 100 : 0;

if ($emosi_negatif_pct > 50) {
    $rekomendasi[] = [
        'jenis' => 'emosi',
        'tingkat_risiko' => 'tinggi',
        'rekomendasi' => 'Siswa menunjukkan pola emosi negatif yang konsisten. Direkomendasikan untuk konseling dengan psikolog sekolah dan pemantauan kesejahteraan emosional secara intensif.'
    ];
} else if ($emosi_negatif_pct > 30) {
    $rekomendasi[] = [
        'jenis' => 'emosi',
        'tingkat_risiko' => 'sedang',
        'rekomendasi' => 'Siswa menunjukkan beberapa emosi negatif. Direkomendasikan untuk sesi diskusi kelompok dan aktivitas pengembangan keterampilan sosial-emosional.'
    ];
}

// Simpan rekomendasi intervensi jika belum ada
if (!empty($rekomendasi) && empty($intervensi_data)) {
    try {
        foreach ($rekomendasi as $rek) {
            $stmt = $pdo->prepare("
                INSERT INTO siswa_intervensi (siswa_id, tanggal, jenis, tingkat_risiko, rekomendasi, status, created_by)
                VALUES (?, CURDATE(), ?, ?, ?, 'baru', ?)
            ");
            $stmt->execute([$siswa_id, $rek['jenis'], $rek['tingkat_risiko'], $rek['rekomendasi'], $user_id]);
        }
        
        // Reload intervensi data
        $stmt = $pdo->prepare("
            SELECT jenis, tingkat_risiko, rekomendasi, status, created_at
            FROM siswa_intervensi
            WHERE siswa_id = ?
            ORDER BY created_at DESC
        ");
        $stmt->execute([$siswa_id]);
        $intervensi_data = $stmt->fetchAll();
    } catch (PDOException $e) {
        // Gagal menyimpan intervensi
    }
}

// Generate laporan perkembangan
$laporan = "Laporan Perkembangan Siswa: " . $siswa['nama'] . " (" . $siswa['nis'] . ")\n\n";
$laporan .= "Akademik: ";
if ($nilai_avg >= 85) {
    $laporan .= "Sangat Baik. Siswa menunjukkan prestasi akademik yang konsisten di atas rata-rata kelas.";
} else if ($nilai_avg >= 75) {
    $laporan .= "Baik. Siswa menunjukkan kemampuan akademik yang memadai sesuai dengan standar kelas.";
} else if ($nilai_avg >= 60) {
    $laporan .= "Cukup. Siswa memerlukan perhatian tambahan untuk meningkatkan prestasi akademik.";
} else {
    $laporan .= "Kurang. Siswa memerlukan program remedial dan pendampingan intensif untuk mengejar ketertinggalan akademik.";
}

$laporan .= "\n\nKehadiran: ";
if ($kehadiran_pct >= 90) {
    $laporan .= "Sangat Baik. Siswa memiliki tingkat kehadiran yang sangat tinggi dan konsisten.";
} else if ($kehadiran_pct >= 85) {
    $laporan .= "Baik. Siswa memiliki tingkat kehadiran yang baik sesuai dengan standar sekolah.";
} else if ($kehadiran_pct >= 70) {
    $laporan .= "Cukup. Siswa memiliki beberapa ketidakhadiran yang perlu diperhatikan.";
} else {
    $laporan .= "Kurang. Siswa memiliki tingkat ketidakhadiran yang tinggi yang dapat mempengaruhi proses pembelajaran.";
}

$laporan .= "\n\nEmosi dan Perilaku: ";
if ($emosi_negatif_pct <= 20) {
    $laporan .= "Sangat Baik. Siswa menunjukkan kestabilan emosi dan perilaku positif yang konsisten.";
} else if ($emosi_negatif_pct <= 30) {
    $laporan .= "Baik. Siswa umumnya menunjukkan emosi dan perilaku yang sesuai dengan perkembangan usianya.";
} else if ($emosi_negatif_pct <= 50) {
    $laporan .= "Cukup. Siswa menunjukkan beberapa tantangan emosional yang memerlukan perhatian.";
} else {
    $laporan .= "Kurang. Siswa menunjukkan pola emosi negatif yang konsisten yang memerlukan intervensi khusus.";
}

$laporan .= "\n\nRekomendasi: ";
if (!empty($rekomendasi)) {
    foreach ($rekomendasi as $index => $rek) {
        $laporan .= "\n" . ($index + 1) . ". " . $rek['rekomendasi'];
    }
} else {
    $laporan .= "Siswa menunjukkan perkembangan yang baik dan tidak memerlukan intervensi khusus saat ini.";
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Siswa - AI Wellness Tracker</title>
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
            color: #9C27B0;
        }
        
        .student-profile {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .student-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: #9C27B0;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            margin-right: 20px;
        }
        
        .student-info h2 {
            margin: 0 0 5px 0;
            font-size: 24px;
            color: #333;
        }
        
        .student-info p {
            margin: 0;
            color: #666;
            font-size: 14px;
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
            cursor: pointer;
        }
        
        .tab-link.active {
            color: #9C27B0;
            border-bottom-color: #9C27B0;
            background: rgba(156, 39, 176, 0.05);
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
        
        .badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .badge.hadir {
            background: #e8f5e9;
            color: #2e7d32;
        }
        
        .badge.sakit, .badge.izin {
            background: #fff8e1;
            color: #f57f17;
        }
        
        .badge.alpa {
            background: #ffebee;
            color: #c62828;
        }
        
        .badge.senang {
            background: #e8f5e9;
            color: #2e7d32;
        }
        
        .badge.netral {
            background: #e3f2fd;
            color: #1565c0;
        }
        
        .badge.sedih, .badge.takut, .badge.cemas {
            background: #fff8e1;
            color: #f57f17;
        }
        
        .badge.marah {
            background: #ffebee;
            color: #c62828;
        }
        
        .badge.tinggi {
            background: #ffebee;
            color: #c62828;
        }
        
        .badge.sedang {
            background: #fff8e1;
            color: #f57f17;
        }
        
        .badge.rendah {
            background: #e8f5e9;
            color: #2e7d32;
        }
        
        .badge.baru {
            background: #e3f2fd;
            color: #1565c0;
        }
        
        .badge.diproses {
            background: #fff8e1;
            color: #f57f17;
        }
        
        .badge.selesai {
            background: #e8f5e9;
            color: #2e7d32;
        }
        
        .intervention-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .intervention-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .intervention-title {
            font-size: 16px;
            font-weight: 600;
            color: #333;
            display: flex;
            align-items: center;
        }
        
        .intervention-title i {
            margin-right: 8px;
            color: #9C27B0;
        }
        
        .intervention-body {
            margin-bottom: 15px;
        }
        
        .intervention-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 12px;
            color: #666;
        }
        
        .report-container {
            background: #f9f9f9;
            border-radius: 12px;
            padding: 20px;
            white-space: pre-line;
            line-height: 1.6;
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
                        <i class="fas fa-heart" style="margin-right: 10px;"></i>AI Wellness Tracker
                    </h1>
                    <p style="color: white; margin: 5px 0 0; font-size: 14px; opacity: 0.9;">
                        Detail Siswa
                    </p>
                </div>
                <div>
                    <a href="index.php?kelas=<?php echo urlencode($filter_kelas); ?>" style="color: white; text-decoration: none; display: inline-flex; align-items: center; background: rgba(255,255,255,0.2); padding: 8px 15px; border-radius: 20px; font-size: 14px;">
                        <i class="fas fa-arrow-left" style="margin-right: 5px;"></i> Kembali
                    </a>
                </div>
            </div>
        </div>

        <div class="container">
            <div class="card">
                <div class="student-profile">
                    <div class="student-avatar">
                        <?php echo strtoupper(substr($siswa['nama'], 0, 1)); ?>
                    </div>
                    <div class="student-info">
                        <h2><?php echo htmlspecialchars($siswa['nama']); ?></h2>
                        <p>NIS: <?php echo htmlspecialchars($siswa['nis']); ?> | Kelas: <?php echo htmlspecialchars($siswa['kelas']); ?></p>
                    </div>
                </div>
                
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-header">
                            <div class="stat-title">
                                <i class="fas fa-book"></i> Akademik
                            </div>
                            <div class="stat-value"><?php echo number_format($nilai_avg, 1); ?></div>
                        </div>
                        <div class="stat-progress">
                            <div class="progress-bar">
                                <div class="progress-fill <?php echo $nilai_avg >= 75 ? 'good' : ($nilai_avg >= 60 ? 'medium' : 'poor'); ?>" style="width: <?php echo min(100, $nilai_avg); ?>%"></div>
                            </div>
                            <span class="progress-text">
                                <?php echo $nilai_avg >= 75 ? 'Baik' : ($nilai_avg >= 60 ? 'Cukup' : 'Kurang'); ?>
                                (<?php echo $nilai_count; ?> nilai)
                            </span>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-header">
                            <div class="stat-title">
                                <i class="fas fa-user-check"></i> Kehadiran
                            </div>
                            <div class="stat-value"><?php echo number_format($kehadiran_pct, 1); ?>%</div>
                        </div>
                        <div class="stat-progress">
                            <div class="progress-bar">
                                <div class="progress-fill <?php echo $kehadiran_pct >= 85 ? 'good' : ($kehadiran_pct >= 70 ? 'medium' : 'poor'); ?>" style="width: <?php echo $kehadiran_pct; ?>%"></div>
                            </div>
                            <span class="progress-text">
                                <?php echo $kehadiran_pct >= 85 ? 'Baik' : ($kehadiran_pct >= 70 ? 'Cukup' : 'Kurang'); ?>
                                (<?php echo $hadir_count; ?>/<?php echo $kehadiran_count; ?> hari)
                            </span>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-header">
                            <div class="stat-title">
                                <i class="fas fa-smile"></i> Emosi
                            </div>
                            <div class="stat-value">
                                <?php 
                                    if (count($emosi_data) > 0) {
                                        switch($emosi_data[0]['emosi']) {
                                            case 'senang': echo '<i class="fas fa-smile" style="color: #4CAF50;"></i>'; break;
                                            case 'netral': echo '<i class="fas fa-meh" style="color: #2196F3;"></i>'; break;
                                            case 'sedih': echo '<i class="fas fa-frown" style="color: #FF9800;"></i>'; break;
                                            case 'marah': echo '<i class="fas fa-angry" style="color: #F44336;"></i>'; break;
                                            case 'takut': echo '<i class="fas fa-grimace" style="color: #FF9800;"></i>'; break;
                                            case 'cemas': echo '<i class="fas fa-tired" style="color: #FF9800;"></i>'; break;
                                            default: echo '<i class="fas fa-meh" style="color: #2196F3;"></i>';
                                        }
                                    } else {
                                        echo '<i class="fas fa-meh" style="color: #2196F3;"></i>';
                                    }
                                ?>
                            </div>
                        </div>
                        <div class="stat-progress">
                            <div class="progress-bar">
                                <div class="progress-fill <?php echo $emosi_negatif_pct <= 30 ? 'good' : ($emosi_negatif_pct <= 50 ? 'medium' : 'poor'); ?>" style="width: <?php echo 100 - $emosi_negatif_pct; ?>%"></div>
                            </div>
                            <span class="progress-text">
                                <?php echo $emosi_negatif_pct <= 30 ? 'Baik' : ($emosi_negatif_pct <= 50 ? 'Cukup' : 'Kurang'); ?>
                                (<?php echo count($emosi_data) > 0 ? number_format(100 - $emosi_negatif_pct, 1) . '% positif' : 'Tidak ada data'; ?>)
                            </span>
                        </div>
                    </div>
                </div>
                
                <!-- Tab Navigation -->
                <div class="tab-nav">
                    <a href="javascript:void(0);" class="tab-link active" data-tab="akademik-tab" onclick="switchTab('akademik-tab')">
                        <i class="fas fa-book"></i> Akademik
                    </a>
                    <a href="javascript:void(0);" class="tab-link" data-tab="kehadiran-tab" onclick="switchTab('kehadiran-tab')">
                        <i class="fas fa-user-check"></i> Kehadiran
                    </a>
                    <a href="javascript:void(0);" class="tab-link" data-tab="emosi-tab" onclick="switchTab('emosi-tab')">
                        <i class="fas fa-smile"></i> Emosi
                    </a>
                    <a href="javascript:void(0);" class="tab-link" data-tab="intervensi-tab" onclick="switchTab('intervensi-tab')">
                        <i class="fas fa-clipboard-list"></i> Intervensi
                    </a>
                    <a href="javascript:void(0);" class="tab-link" data-tab="laporan-tab" onclick="switchTab('laporan-tab')">
                        <i class="fas fa-file-alt"></i> Laporan
                    </a>
                </div>
                
                <!-- Tab Content: Akademik -->
                <div class="tab-content active" id="akademik-tab">
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Nilai</th>
                                    <th>Jenis</th>
                                    <th>Tanggal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($nilai_data)): ?>
                                    <tr>
                                        <td colspan="3" style="text-align: center;">Tidak ada data nilai</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($nilai_data as $nilai): ?>
                                        <tr>
                                            <td><?php echo $nilai['nilai']; ?></td>
                                            <td><?php echo htmlspecialchars($nilai['jenis']); ?></td>
                                            <td><?php echo date('d/m/Y', strtotime($nilai['created_at'])); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- Tab Content: Kehadiran -->
                <div class="tab-content" id="kehadiran-tab">
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Status</th>
                                    <th>Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($absensi_data)): ?>
                                    <tr>
                                        <td colspan="3" style="text-align: center;">Tidak ada data kehadiran</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($absensi_data as $absensi): ?>
                                        <tr>
                                            <td><?php echo date('d/m/Y', strtotime($absensi['tanggal'])); ?></td>
                                            <td>
                                                <span class="badge <?php echo $absensi['status']; ?>">
                                                    <?php echo ucfirst($absensi['status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo htmlspecialchars($absensi['keterangan']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- Tab Content: Emosi -->
                <div class="tab-content" id="emosi-tab">
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Emosi</th>
                                    <th>Catatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($emosi_data)): ?>
                                    <tr>
                                        <td colspan="3" style="text-align: center;">Tidak ada data emosi</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($emosi_data as $emosi): ?>
                                        <tr>
                                            <td><?php echo date('d/m/Y', strtotime($emosi['tanggal'])); ?></td>
                                            <td>
                                                <span class="badge <?php echo $emosi['emosi']; ?>">
                                                    <?php echo ucfirst($emosi['emosi']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo htmlspecialchars($emosi['catatan']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- Tab Content: Intervensi -->
                <div class="tab-content" id="intervensi-tab">
                    <?php if (empty($intervensi_data)): ?>
                        <p style="text-align: center;">Tidak ada rekomendasi intervensi</p>
                    <?php else: ?>
                        <?php foreach ($intervensi_data as $intervensi): ?>
                            <div class="intervention-card">
                                <div class="intervention-header">
                                    <div class="intervention-title">
                                        <?php 
                                            switch($intervensi['jenis']) {
                                                case 'akademik': echo '<i class="fas fa-book"></i>'; break;
                                                case 'kehadiran': echo '<i class="fas fa-user-check"></i>'; break;
                                                case 'emosi': echo '<i class="fas fa-smile"></i>'; break;
                                                case 'perilaku': echo '<i class="fas fa-child"></i>'; break;
                                                default: echo '<i class="fas fa-clipboard-list"></i>';
                                            }
                                        ?>
                                        <?php echo ucfirst($intervensi['jenis']); ?>
                                    </div>
                                    <span class="badge <?php echo $intervensi['tingkat_risiko']; ?>">
                                        Risiko: <?php echo ucfirst($intervensi['tingkat_risiko']); ?>
                                    </span>
                                </div>
                                <div class="intervention-body">
                                    <?php echo htmlspecialchars($intervensi['rekomendasi']); ?>
                                </div>
                                <div class="intervention-footer">
                                    <span class="badge <?php echo $intervensi['status']; ?>">
                                        <?php echo ucfirst($intervensi['status']); ?>
                                    </span>
                                    <span><?php echo date('d/m/Y H:i', strtotime($intervensi['created_at'])); ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <!-- Tab Content: Laporan -->
                <div class="tab-content" id="laporan-tab">
                    <div class="report-container">
                        <?php echo nl2br(htmlspecialchars($laporan)); ?>
                    </div>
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
            color: #BA68C8;
        }
    </style>
    
    <script>
        function switchTab(tabId) {
            // Remove active class from all tabs
            document.querySelectorAll('.tab-link').forEach(tab => {
                tab.classList.remove('active');
            });
            
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });
            
            // Add active class to selected tab
            document.querySelector(`.tab-link[data-tab="${tabId}"]`).classList.add('active');
            document.getElementById(tabId).classList.add('active');
        }
    </script>
</body>
</html>