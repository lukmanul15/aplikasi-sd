<?php
require_once '../../config/database.php';
require_once '../../config/session.php';
require_once 'WellnessAI.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$filter_kelas = isset($_GET['kelas']) ? $_GET['kelas'] : '3B';
$filter_jenis = isset($_GET['jenis']) ? $_GET['jenis'] : '';
$filter_status = isset($_GET['status']) ? $_GET['status'] : '';

// Inisialisasi AI Wellness Tracker
$wellnessAI = new WellnessAI($pdo);

// Ambil daftar kelas
$stmt = $pdo->query("SELECT DISTINCT kelas FROM siswa WHERE status = 'aktif' ORDER BY kelas");
$kelas_list = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Ambil daftar intervensi
$query = "
    SELECT 
        i.id, i.siswa_id, i.tanggal, i.jenis, i.tingkat_risiko, 
        i.rekomendasi, i.status, i.created_at, i.created_by,
        s.nama as siswa_nama, s.nis, s.kelas,
        u.nama as created_by_name
    FROM siswa_intervensi i
    JOIN siswa s ON i.siswa_id = s.id
    JOIN users u ON i.created_by = u.id
    WHERE 1=1
";

$params = [];

if (!empty($filter_kelas)) {
    $query .= " AND s.kelas = ?";
    $params[] = $filter_kelas;
}

if (!empty($filter_jenis)) {
    $query .= " AND i.jenis = ?";
    $params[] = $filter_jenis;
}

if (!empty($filter_status)) {
    $query .= " AND i.status = ?";
    $params[] = $filter_status;
}

$query .= " ORDER BY i.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$interventions = $stmt->fetchAll();

// Proses update status intervensi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $intervention_id = isset($_POST['intervention_id']) ? $_POST['intervention_id'] : 0;
    $new_status = isset($_POST['status']) ? $_POST['status'] : '';
    
    if ($intervention_id && in_array($new_status, ['baru', 'diproses', 'selesai'])) {
        $stmt = $pdo->prepare("UPDATE siswa_intervensi SET status = ? WHERE id = ?");
        $stmt->execute([$new_status, $intervention_id]);
        
        // Redirect untuk refresh halaman
        header("Location: interventions.php?kelas=$filter_kelas&jenis=$filter_jenis&status=$filter_status");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekomendasi Intervensi - AI Wellness Tracker</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../../assets/css/dashboard.css" rel="stylesheet">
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
        
        .filter-bar {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 20px;
            background: white;
            padding: 15px;
            border-radius: 12px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
        }
        
        .filter-group {
            display: flex;
            align-items: center;
        }
        
        .filter-group label {
            margin-right: 10px;
            font-weight: 600;
            font-size: 14px;
            color: #333;
        }
        
        .filter-select {
            padding: 8px 12px;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            background: #f9f9f9;
            font-size: 14px;
            color: #333;
        }
        
        .filter-button {
            padding: 8px 15px;
            background: #9C27B0;
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s ease;
        }
        
        .filter-button:hover {
            background: #7B1FA2;
        }
        
        .intervention-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            overflow: hidden;
        }
        
        .intervention-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 20px;
            background: #f9f9f9;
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
            margin-right: 10px;
            color: #9C27B0;
        }
        
        .intervention-body {
            padding: 20px;
        }
        
        .intervention-content {
            margin-bottom: 20px;
        }
        
        .intervention-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 12px;
            color: #666;
            margin-bottom: 15px;
        }
        
        .intervention-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 15px;
            border-top: 1px solid #f0f0f0;
        }
        
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .status-badge.baru {
            background: #e3f2fd;
            color: #1565c0;
        }
        
        .status-badge.diproses {
            background: #fff8e1;
            color: #f57f17;
        }
        
        .status-badge.selesai {
            background: #e8f5e9;
            color: #2e7d32;
        }
        
        .risk-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .risk-badge.tinggi {
            background: #ffebee;
            color: #c62828;
        }
        
        .risk-badge.sedang {
            background: #fff8e1;
            color: #f57f17;
        }
        
        .risk-badge.rendah {
            background: #e8f5e9;
            color: #2e7d32;
        }
        
        .student-info {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .student-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #9C27B0;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            margin-right: 15px;
        }
        
        .student-details h4 {
            margin: 0 0 5px 0;
            font-size: 16px;
        }
        
        .student-details p {
            margin: 0;
            font-size: 12px;
            color: #666;
        }
        
        .status-select {
            padding: 8px 12px;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            background: #f9f9f9;
            font-size: 14px;
            color: #333;
        }
        
        .update-button {
            padding: 8px 15px;
            background: #9C27B0;
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s ease;
        }
        
        .update-button:hover {
            background: #7B1FA2;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px 20px;
        }
        
        .empty-state i {
            font-size: 48px;
            color: #9C27B0;
            opacity: 0.5;
            margin-bottom: 20px;
        }
        
        .empty-state h4 {
            margin: 0 0 10px 0;
            color: #333;
        }
        
        .empty-state p {
            margin: 0;
            color: #666;
        }
        
        .kelas-selector {
            display: flex;
            overflow-x: auto;
            padding: 10px 0;
            margin-bottom: 20px;
        }
        
        .kelas-item {
            padding: 8px 15px;
            background: white;
            border-radius: 20px;
            margin-right: 10px;
            font-size: 14px;
            font-weight: 600;
            color: #333;
            text-decoration: none;
            white-space: nowrap;
            transition: all 0.3s ease;
        }
        
        .kelas-item.active {
            background: #9C27B0;
            color: white;
        }
        
        .kelas-item:hover:not(.active) {
            background: #f3e5f5;
        }
        
        .jenis-badges {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 20px;
        }
        
        .jenis-badge {
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
            color: #333;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        .jenis-badge.akademik {
            background: rgba(156, 39, 176, 0.1);
            color: #9C27B0;
        }
        
        .jenis-badge.akademik.active {
            background: #9C27B0;
            color: white;
        }
        
        .jenis-badge.kehadiran {
            background: rgba(33, 150, 243, 0.1);
            color: #2196F3;
        }
        
        .jenis-badge.kehadiran.active {
            background: #2196F3;
            color: white;
        }
        
        .jenis-badge.emosi {
            background: rgba(255, 152, 0, 0.1);
            color: #FF9800;
        }
        
        .jenis-badge.emosi.active {
            background: #FF9800;
            color: white;
        }
        
        .jenis-badge.perilaku {
            background: rgba(76, 175, 80, 0.1);
            color: #4CAF50;
        }
        
        .jenis-badge.perilaku.active {
            background: #4CAF50;
            color: white;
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
                        <i class="fas fa-clipboard-list" style="margin-right: 10px;"></i>Rekomendasi Intervensi
                    </h1>
                    <p style="color: white; margin: 5px 0 0; font-size: 14px; opacity: 0.9;">
                        AI Wellness Tracker
                    </p>
                </div>
                <div>
                    <a href="dashboard.php" style="color: white; text-decoration: none; display: inline-flex; align-items: center; background: rgba(255,255,255,0.2); padding: 8px 15px; border-radius: 20px; font-size: 14px;">
                        <i class="fas fa-arrow-left" style="margin-right: 5px;"></i> Dashboard
                    </a>
                </div>
            </div>
        </div>

        <div class="container">
            <!-- Kelas Selector -->
            <div class="kelas-selector">
                <?php foreach ($kelas_list as $kelas): ?>
                    <a href="?kelas=<?php echo urlencode($kelas); ?>&jenis=<?php echo urlencode($filter_jenis); ?>&status=<?php echo urlencode($filter_status); ?>" class="kelas-item <?php echo $kelas == $filter_kelas ? 'active' : ''; ?>">
                        Kelas <?php echo htmlspecialchars($kelas); ?>
                    </a>
                <?php endforeach; ?>
            </div>
            
            <!-- Filter Bar -->
            <div class="filter-bar">
                <div class="jenis-badges">
                    <a href="?kelas=<?php echo urlencode($filter_kelas); ?>&jenis=&status=<?php echo urlencode($filter_status); ?>" class="jenis-badge <?php echo empty($filter_jenis) ? 'active' : ''; ?>">
                        Semua
                    </a>
                    <a href="?kelas=<?php echo urlencode($filter_kelas); ?>&jenis=akademik&status=<?php echo urlencode($filter_status); ?>" class="jenis-badge akademik <?php echo $filter_jenis == 'akademik' ? 'active' : ''; ?>">
                        Akademik
                    </a>
                    <a href="?kelas=<?php echo urlencode($filter_kelas); ?>&jenis=kehadiran&status=<?php echo urlencode($filter_status); ?>" class="jenis-badge kehadiran <?php echo $filter_jenis == 'kehadiran' ? 'active' : ''; ?>">
                        Kehadiran
                    </a>

                    <a href="?kelas=<?php echo urlencode($filter_kelas); ?>&jenis=perilaku&status=<?php echo urlencode($filter_status); ?>" class="jenis-badge perilaku <?php echo $filter_jenis == 'perilaku' ? 'active' : ''; ?>">
                        Perilaku
                    </a>
                </div>
                
                <form action="" method="get" style="display: flex; gap: 15px;">
                    <input type="hidden" name="kelas" value="<?php echo htmlspecialchars($filter_kelas); ?>">
                    <input type="hidden" name="jenis" value="<?php echo htmlspecialchars($filter_jenis); ?>">
                    
                    <div class="filter-group">
                        <label for="status">Status:</label>
                        <select name="status" id="status" class="filter-select" onchange="this.form.submit()">
                            <option value="" <?php echo empty($filter_status) ? 'selected' : ''; ?>>Semua</option>
                            <option value="baru" <?php echo $filter_status == 'baru' ? 'selected' : ''; ?>>Baru</option>
                            <option value="diproses" <?php echo $filter_status == 'diproses' ? 'selected' : ''; ?>>Diproses</option>
                            <option value="selesai" <?php echo $filter_status == 'selesai' ? 'selected' : ''; ?>>Selesai</option>
                        </select>
                    </div>
                </form>
            </div>
            
            <!-- Interventions List -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-clipboard-list"></i> Daftar Rekomendasi Intervensi</h3>
                </div>
                
                <?php if (empty($interventions)): ?>
                    <div class="empty-state">
                        <i class="fas fa-clipboard-check"></i>
                        <h4>Tidak ada rekomendasi intervensi</h4>
                        <p>Tidak ada rekomendasi intervensi yang sesuai dengan filter yang dipilih.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($interventions as $intervention): ?>
                        <div class="intervention-card">
                            <div class="intervention-header">
                                <div class="intervention-title">
                                    <?php 
                                        switch($intervention['jenis']) {
                                            case 'akademik': echo '<i class="fas fa-book"></i>'; break;
                                            case 'kehadiran': echo '<i class="fas fa-user-check"></i>'; break;
                                            case 'emosi': echo '<i class="fas fa-smile"></i>'; break;
                                            case 'perilaku': echo '<i class="fas fa-child"></i>'; break;
                                            default: echo '<i class="fas fa-clipboard-list"></i>';
                                        }
                                    ?>
                                    Intervensi <?php echo ucfirst($intervention['jenis']); ?>
                                </div>
                                <span class="risk-badge <?php echo $intervention['tingkat_risiko']; ?>">
                                    Risiko <?php echo ucfirst($intervention['tingkat_risiko']); ?>
                                </span>
                            </div>
                            
                            <div class="intervention-body">
                                <div class="student-info">
                                    <div class="student-avatar">
                                        <?php echo strtoupper(substr($intervention['siswa_nama'], 0, 1)); ?>
                                    </div>
                                    <div class="student-details">
                                        <h4><?php echo htmlspecialchars($intervention['siswa_nama']); ?></h4>
                                        <p>NIS: <?php echo htmlspecialchars($intervention['nis']); ?> | Kelas: <?php echo htmlspecialchars($intervention['kelas']); ?></p>
                                    </div>
                                </div>
                                
                                <div class="intervention-content">
                                    <?php echo htmlspecialchars($intervention['rekomendasi']); ?>
                                </div>
                                
                                <div class="intervention-meta">
                                    <span>Dibuat oleh: <?php echo htmlspecialchars($intervention['created_by_name']); ?></span>
                                    <span>Tanggal: <?php echo date('d/m/Y', strtotime($intervention['tanggal'])); ?></span>
                                </div>
                                
                                <div class="intervention-actions">
                                    <span class="status-badge <?php echo $intervention['status']; ?>">
                                        <?php echo ucfirst($intervention['status']); ?>
                                    </span>
                                    
                                    <form action="" method="post" style="display: flex; gap: 10px;">
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="intervention_id" value="<?php echo $intervention['id']; ?>">
                                        
                                        <select name="status" class="status-select">
                                            <option value="baru" <?php echo $intervention['status'] == 'baru' ? 'selected' : ''; ?>>Baru</option>
                                            <option value="diproses" <?php echo $intervention['status'] == 'diproses' ? 'selected' : ''; ?>>Diproses</option>
                                            <option value="selesai" <?php echo $intervention['status'] == 'selesai' ? 'selected' : ''; ?>>Selesai</option>
                                        </select>
                                        
                                        <button type="submit" class="update-button">Update Status</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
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
            color: #7B1FA2;
        }
    </style>
</body>
</html>