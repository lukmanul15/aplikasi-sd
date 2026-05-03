<?php
require_once '../config/database.php';
require_once '../config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$current_page = 'ai_wellness';

// Get user info
$stmt = $pdo->prepare("SELECT nama, jabatan FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user_info = $stmt->fetch();

// Get AI wellness data
$wellness_data = [];
try {
    $stmt = $pdo->query("
        SELECT w.*, s.nama as nama_siswa, s.kelas, s.nis
        FROM wellness_tracking w
        JOIN siswa s ON w.siswa_id = s.id
        ORDER BY w.tanggal DESC, w.created_at DESC
        LIMIT 50
    ");
    $wellness_data = $stmt->fetchAll();
} catch (PDOException $e) {
    $wellness_data = [];
}

// Get wellness statistics
$wellness_stats = [];
try {
    // Total tracking records today
    $stmt = $pdo->query("
        SELECT COUNT(*) FROM wellness_tracking 
        WHERE DATE(tanggal) = CURDATE()
    ");
    $wellness_stats['today_records'] = $stmt->fetchColumn();
    
    // High risk students
    $stmt = $pdo->query("
        SELECT COUNT(DISTINCT siswa_id) FROM wellness_tracking 
        WHERE risk_level = 'tinggi' 
        AND tanggal >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    ");
    $wellness_stats['high_risk'] = $stmt->fetchColumn();
    
    // Medium risk students
    $stmt = $pdo->query("
        SELECT COUNT(DISTINCT siswa_id) FROM wellness_tracking 
        WHERE risk_level = 'sedang' 
        AND tanggal >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    ");
    $wellness_stats['medium_risk'] = $stmt->fetchColumn();
    
    // Low risk students
    $stmt = $pdo->query("
        SELECT COUNT(DISTINCT siswa_id) FROM wellness_tracking 
        WHERE risk_level = 'rendah' 
        AND tanggal >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    ");
    $wellness_stats['low_risk'] = $stmt->fetchColumn();
    
} catch (PDOException $e) {
    $wellness_stats = [
        'today_records' => 0,
        'high_risk' => 0,
        'medium_risk' => 0,
        'low_risk' => 0
    ];
}

// Get emotion distribution
$emotion_data = [];
try {
    $stmt = $pdo->query("
        SELECT emotion, COUNT(*) as count
        FROM wellness_tracking 
        WHERE tanggal >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
        GROUP BY emotion
        ORDER BY count DESC
    ");
    $emotion_data = $stmt->fetchAll();
} catch (PDOException $e) {
    $emotion_data = [];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Wellness - Admin Panel</title>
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

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-left: 4px solid #3498db;
        }

        .stat-card.danger { border-left-color: #e74c3c; }
        .stat-card.warning { border-left-color: #f39c12; }
        .stat-card.success { border-left-color: #27ae60; }

        .stat-number {
            font-size: 32px;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #7f8c8d;
            font-size: 14px;
            font-weight: 500;
        }

        /* Table Styles */
        .table-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
            margin-bottom: 30px;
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

        .badge-danger {
            background: #f8d7da;
            color: #721c24;
        }

        .badge-warning {
            background: #fff3cd;
            color: #856404;
        }

        .badge-success {
            background: #d4edda;
            color: #155724;
        }

        .emotion-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }

        .emotion-happy { background: #d4edda; color: #155724; }
        .emotion-sad { background: #f8d7da; color: #721c24; }
        .emotion-angry { background: #f5c6cb; color: #721c24; }
        .emotion-neutral { background: #e2e3e5; color: #383d41; }
        .emotion-surprised { background: #cce5ff; color: #004085; }
        .emotion-fear { background: #d1ecf1; color: #0c5460; }

        .ai-info-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 30px;
        }

        .ai-info-card h3 {
            margin-bottom: 10px;
            font-size: 20px;
        }

        .ai-info-card p {
            opacity: 0.9;
            line-height: 1.6;
        }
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
                <a href="transkrip.php" class="menu-item">
                    <i class="fas fa-file-alt"></i>
                    Transkrip Nilai
                </a>
                <a href="ai_wellness.php" class="menu-item active">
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
                <h1>AI Wellness Tracking</h1>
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
                <!-- AI Info Card -->
                <div class="ai-info-card">
                    <h3><i class="fas fa-brain"></i> AI Wellness Monitoring System</h3>
                    <p>Sistem AI ini menggunakan teknologi computer vision dan machine learning untuk mendeteksi emosi dan tingkat wellness siswa secara real-time melalui analisis ekspresi wajah dan perilaku.</p>
                </div>

                <!-- Stats Grid -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $wellness_stats['today_records']; ?></div>
                        <div class="stat-label">Tracking Hari Ini</div>
                    </div>
                    <div class="stat-card danger">
                        <div class="stat-number"><?php echo $wellness_stats['high_risk']; ?></div>
                        <div class="stat-label">Siswa Risiko Tinggi</div>
                    </div>
                    <div class="stat-card warning">
                        <div class="stat-number"><?php echo $wellness_stats['medium_risk']; ?></div>
                        <div class="stat-label">Siswa Risiko Sedang</div>
                    </div>
                    <div class="stat-card success">
                        <div class="stat-number"><?php echo $wellness_stats['low_risk']; ?></div>
                        <div class="stat-label">Siswa Risiko Rendah</div>
                    </div>
                </div>

                <!-- Emotion Distribution -->
                <?php if (!empty($emotion_data)): ?>
                <div class="table-container">
                    <div class="table-header">
                        <h3><i class="fas fa-chart-pie"></i> Distribusi Emosi (7 Hari Terakhir)</h3>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Emosi</th>
                                <th>Jumlah Deteksi</th>
                                <th>Persentase</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $total_emotions = array_sum(array_column($emotion_data, 'count'));
                            foreach ($emotion_data as $emotion):
                                $percentage = $total_emotions > 0 ? round(($emotion['count'] / $total_emotions) * 100, 1) : 0;
                                $emotion_class = 'emotion-' . strtolower($emotion['emotion']);
                            ?>
                                <tr>
                                    <td>
                                        <span class="emotion-badge <?php echo $emotion_class; ?>">
                                            <?php echo ucfirst($emotion['emotion']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo $emotion['count']; ?></td>
                                    <td><?php echo $percentage; ?>%</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>

                <!-- Wellness Tracking Data -->
                <div class="table-container">
                    <div class="table-header">
                        <h3><i class="fas fa-heartbeat"></i> Data Wellness Tracking</h3>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>NIS</th>
                                <th>Nama Siswa</th>
                                <th>Kelas</th>
                                <th>Emosi</th>
                                <th>Tingkat Risiko</th>
                                <th>Confidence</th>
                                <th>Rekomendasi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($wellness_data)): ?>
                                <tr>
                                    <td colspan="8" style="text-align: center; color: #666; padding: 30px;">
                                        <i class="fas fa-brain"></i><br>
                                        Belum ada data AI wellness tracking
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($wellness_data as $data): ?>
                                    <?php
                                    $risk_class = '';
                                    switch($data['risk_level']) {
                                        case 'tinggi':
                                            $risk_class = 'badge-danger';
                                            break;
                                        case 'sedang':
                                            $risk_class = 'badge-warning';
                                            break;
                                        case 'rendah':
                                            $risk_class = 'badge-success';
                                            break;
                                        default:
                                            $risk_class = 'badge-secondary';
                                    }

                                    $emotion_class = 'emotion-' . strtolower($data['emotion']);
                                    ?>
                                    <tr>
                                        <td><?php echo date('d/m/Y H:i', strtotime($data['tanggal'])); ?></td>
                                        <td><?php echo htmlspecialchars($data['nis']); ?></td>
                                        <td><?php echo htmlspecialchars($data['nama_siswa']); ?></td>
                                        <td><?php echo htmlspecialchars($data['kelas']); ?></td>
                                        <td>
                                            <span class="emotion-badge <?php echo $emotion_class; ?>">
                                                <?php echo ucfirst($data['emotion']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge <?php echo $risk_class; ?>">
                                                <?php echo strtoupper($data['risk_level']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo round($data['confidence'] * 100, 1); ?>%</td>
                                        <td style="font-size: 12px;"><?php echo htmlspecialchars($data['recommendations'] ?? '-'); ?></td>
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
