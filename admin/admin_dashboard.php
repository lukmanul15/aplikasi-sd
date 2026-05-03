<?php
require_once '../config/database.php';
require_once '../config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$current_page = 'dashboard';

// Get user info
$stmt = $pdo->prepare("SELECT nama, jabatan FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user_info = $stmt->fetch();

// Get dashboard statistics
$stats = [];
try {
    // Total siswa aktif
    $stmt = $pdo->query("SELECT COUNT(*) FROM siswa WHERE status = 'aktif'");
    $stats['total_siswa'] = $stmt->fetchColumn();

    // Total kelas
    $stmt = $pdo->query("SELECT COUNT(DISTINCT kelas) FROM siswa WHERE status = 'aktif'");
    $stats['total_kelas'] = $stmt->fetchColumn();

    // Siswa hadir hari ini
    $stmt = $pdo->query("SELECT COUNT(*) FROM absensi WHERE tanggal = CURDATE() AND status = 'hadir'");
    $stats['hadir_hari_ini'] = $stmt->fetchColumn();

    // Total transaksi keuangan bulan ini
    $stmt = $pdo->query("
        SELECT COUNT(*) FROM keuangan_siswa
        WHERE MONTH(created_at) = MONTH(CURDATE())
        AND YEAR(created_at) = YEAR(CURDATE())
    ");
    $stats['transaksi_bulan_ini'] = $stmt->fetchColumn();

} catch (PDOException $e) {
    $stats = [
        'total_siswa' => 0,
        'total_kelas' => 0,
        'hadir_hari_ini' => 0,
        'transaksi_bulan_ini' => 0
    ];
}


?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Aplikasi Guru SD</title>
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

        /* Stats Cards */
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

        .stat-card.success { border-left-color: #27ae60; }
        .stat-card.warning { border-left-color: #f39c12; }
        .stat-card.danger { border-left-color: #e74c3c; }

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

        /* Welcome Section */
        .welcome-section {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }

        .welcome-section h2 {
            color: #2c3e50;
            margin-bottom: 10px;
        }

        .welcome-section p {
            color: #7f8c8d;
            font-size: 16px;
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
                <a href="admin_dashboard.php" class="menu-item active">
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
                <h1>Dashboard</h1>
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
                <!-- Stats Grid -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['total_siswa']; ?></div>
                        <div class="stat-label">Total Siswa</div>
                    </div>
                    <div class="stat-card success">
                        <div class="stat-number"><?php echo $stats['total_kelas']; ?></div>
                        <div class="stat-label">Total Kelas</div>
                    </div>
                    <div class="stat-card warning">
                        <div class="stat-number"><?php echo $stats['hadir_hari_ini']; ?></div>
                        <div class="stat-label">Hadir Hari Ini</div>
                    </div>
                    <div class="stat-card danger">
                        <div class="stat-number"><?php echo $stats['transaksi_bulan_ini']; ?></div>
                        <div class="stat-label">Transaksi Bulan Ini</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

        <div class="container">
            <!-- Ringkasan Data Utama -->
            <div class="stats-overview">
                <div class="stat-card students">
                    <div class="stat-header">
                        <div class="stat-icon students">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                    <div class="stat-value" id="total-siswa"><?php echo $stats['total_siswa']; ?></div>
                    <div class="stat-label">Siswa Aktif</div>
                    <div class="stat-trend positive">
                        <i class="fas fa-arrow-up"></i>
                        <span>Stabil</span>
                    </div>
                </div>

                <div class="stat-card grades">
                    <div class="stat-header">
                        <div class="stat-icon grades">
                            <i class="fas fa-chart-bar"></i>
                        </div>
                    </div>
                    <div class="stat-value" id="rata-nilai"><?php echo $stats['rata_nilai']; ?></div>
                    <div class="stat-label">Nilai Rata-rata</div>
                    <div class="stat-trend positive">
                        <i class="fas fa-arrow-up"></i>
                        <span>+2.3 poin</span>
                    </div>
                </div>

                <div class="stat-card wellness">
                    <div class="stat-header">
                        <div class="stat-icon wellness">
                            <i class="fas fa-heart"></i>
                        </div>
                    </div>
                    <div class="stat-value" id="wellness-rendah"><?php echo $stats['wellness_rendah']; ?></div>
                    <div class="stat-label">Wellness Rendah</div>
                    <div class="stat-trend <?php echo $stats['wellness_rendah'] > 0 ? 'negative' : 'positive'; ?>">
                        <i class="fas fa-<?php echo $stats['wellness_rendah'] > 0 ? 'exclamation-triangle' : 'check'; ?>"></i>
                        <span><?php echo $stats['wellness_rendah'] > 0 ? 'Perlu Perhatian' : 'Baik'; ?></span>
                    </div>
                </div>

                <div class="stat-card finance">
                    <div class="stat-header">
                        <div class="stat-icon finance">
                            <i class="fas fa-money-bill-wave"></i>
                        </div>
                    </div>
                    <div class="stat-value" id="belum-bayar"><?php echo $stats['belum_bayar']; ?></div>
                    <div class="stat-label">Belum Bayar</div>
                    <div class="stat-trend <?php echo $stats['belum_bayar'] > 0 ? 'negative' : 'positive'; ?>">
                        <i class="fas fa-<?php echo $stats['belum_bayar'] > 0 ? 'exclamation-triangle' : 'check'; ?>"></i>
                        <span><?php echo $stats['belum_bayar'] > 0 ? 'Tagihan Tertunda' : 'Lunas'; ?></span>
                    </div>
                </div>
            </div>

            <!-- Menu Shortcut -->
            <div class="menu-shortcuts">
                <div class="section-title">
                    <i class="fas fa-rocket"></i>
                    Menu Shortcut
                </div>
                <div class="shortcuts-grid">
                    <a href="../keuangan.php" class="shortcut-btn keuangan">
                        <i class="fas fa-wallet"></i>
                        <span>Keuangan</span>
                    </a>
                    <a href="../transkip.php" class="shortcut-btn transkrip">
                        <i class="fas fa-file-alt"></i>
                        <span>Transkrip Nilai</span>
                    </a>
                    <a href="../modules/ai/dashboard.php" class="shortcut-btn ai-wellness">
                        <i class="fas fa-brain"></i>
                        <span>AI Wellness</span>
                    </a>
                    <a href="../pilih_kelas_wellness.php" class="shortcut-btn wellness">
                        <i class="fas fa-heart"></i>
                        <span>Wellness Manual</span>
                    </a>
                    <a href="../datasiswa.php" class="shortcut-btn data-siswa">
                        <i class="fas fa-users"></i>
                        <span>Data Siswa</span>
                    </a>
                </div>
            </div>

            <!-- Perkembangan Siswa -->
            <div class="chart-container">
                <div class="chart-header">
                    <div class="chart-title">
                        <i class="fas fa-chart-line"></i>
                        Perkembangan Siswa
                    </div>
                    <div style="display: flex; align-items: center; gap: 20px;">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <div style="background: #4CAF50; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white;">
                                <i class="fas fa-user-plus"></i>
                            </div>
                            <div>
                                <div style="font-size: 20px; font-weight: bold; color: #333;" id="hadir-hari-ini"><?php echo $stats['hadir_hari_ini']; ?></div>
                                <div style="font-size: 12px; color: #666;">Masuk Hari Ini</div>
                            </div>
                        </div>
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <div style="background: #2196F3; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white;">
                                <i class="fas fa-star"></i>
                            </div>
                            <div>
                                <div style="font-size: 20px; font-weight: bold; color: #333;"><?php echo $stats['rata_nilai']; ?></div>
                                <div style="font-size: 12px; color: #666;">Rata-rata Terbaru</div>
                            </div>
                        </div>
                    </div>
                </div>
                <canvas id="developmentChart" width="400" height="200"></canvas>
            </div>

            <!-- Activity Feed -->
            <div class="activity-feed">
                <div class="activity-header">
                    <div class="section-title">
                        <i class="fas fa-clock"></i>
                        Aktivitas Terkini
                    </div>
                    <span class="live-indicator">
                        <i class="fas fa-circle"></i>
                        Live
                    </span>
                </div>
                <div id="activity-list">
                    <!-- Activities will be loaded here via AJAX -->
                </div>
            </div>

            <!-- Data Siswa per Kelas -->
            <div class="menu-shortcuts">
                <div class="section-title">
                    <i class="fas fa-chalkboard"></i>
                    Data Siswa per Kelas
                </div>
                <div class="class-grid">
                    <?php foreach ($kelas_list as $kelas): ?>
                        <div class="class-card">
                            <div class="class-name">Kelas <?php echo htmlspecialchars($kelas); ?></div>
                            <div class="class-count"><?php echo $kelas_count[$kelas]; ?></div>
                            <a href="../datasiswa.php?kelas=<?php echo urlencode($kelas); ?>" class="class-btn">Lihat Detail</a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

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
        // Initialize Chart
        const ctx = document.getElementById('developmentChart').getContext('2d');
        const developmentChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode(array_column($grafik_data, 'bulan')); ?>,
                datasets: [{
                    label: 'Jumlah Siswa',
                    data: <?php echo json_encode(array_column($grafik_data, 'jumlah_siswa')); ?>,
                    borderColor: '#4CAF50',
                    backgroundColor: 'rgba(76, 175, 80, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0,0,0,0.1)'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });

        // Real-time updates
        function updateStats() {
            fetch('?ajax=stats')
                .then(response => response.json())
                .then(data => {
                    document.getElementById('total-siswa').textContent = data.total_siswa;
                    document.getElementById('rata-nilai').textContent = data.rata_nilai;
                    document.getElementById('wellness-rendah').textContent = data.wellness_rendah;
                    document.getElementById('belum-bayar').textContent = data.belum_bayar;
                    document.getElementById('hadir-hari-ini').textContent = data.hadir_hari_ini;
                })
                .catch(error => console.error('Error updating stats:', error));
        }

        function updateActivities() {
            fetch('?ajax=recent_activities')
                .then(response => response.json())
                .then(activities => {
                    const activityList = document.getElementById('activity-list');
                    activityList.innerHTML = '';

                    activities.forEach(activity => {
                        const activityItem = document.createElement('div');
                        activityItem.className = 'activity-item';

                        let iconClass = 'fas fa-info';
                        let iconBg = '#666';

                        if (activity.type === 'attendance') {
                            iconClass = 'fas fa-user-check';
                            iconBg = '#4CAF50';
                        } else if (activity.type === 'grade') {
                            iconClass = 'fas fa-star';
                            iconBg = '#2196F3';
                        } else if (activity.type === 'wellness') {
                            iconClass = 'fas fa-heart';
                            iconBg = '#FF9800';
                        }

                        activityItem.innerHTML = `
                            <div class="activity-icon" style="background: ${iconBg}">
                                <i class="${iconClass}"></i>
                            </div>
                            <div class="activity-content">
                                <p>${activity.message}</p>
                                <span class="activity-time">${activity.time}</span>
                            </div>
                        `;

                        activityList.appendChild(activityItem);
                    });
                })
                .catch(error => console.error('Error updating activities:', error));
        }

        // Update every 30 seconds
        setInterval(updateStats, 30000);
        setInterval(updateActivities, 45000);

        // Initial load
        updateActivities();
    </script>
</body>
</html>
