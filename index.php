<?php
require_once 'config/session.php';
require_once 'config/database.php';

// Check if database is initialized
try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
    if ($stmt->rowCount() == 0) {
        header('Location: install.php');
        exit();
    }
} catch(PDOException $e) {
    header('Location: install.php');
    exit();
}

require_once 'includes/functions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user = getUserById($_SESSION['user_id']);

// Cek apakah tabel wellness sudah ada
$wellness_tables_exist = false;
try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'siswa_emosi'");
    $wellness_tables_exist = $stmt->rowCount() > 0;
} catch(PDOException $e) {
    // Tabel belum ada
}

// Buat tabel wellness jika belum ada
if (!$wellness_tables_exist) {
    try {
        $sql = file_get_contents('database/wellness_tracker.sql');
        $pdo->exec($sql);
    } catch(PDOException $e) {
        // Error saat membuat tabel
    }
}

// Ambil data statistik untuk dashboard
$total_siswa = 0;
$hadir_hari_ini = 0;
$rata_nilai = 0;
$wellness_score = 0;

try {
    // Total siswa
    $stmt = $pdo->query("SELECT COUNT(*) FROM siswa WHERE status = 'aktif'");
    $total_siswa = $stmt->fetchColumn();
    
    // Siswa hadir hari ini
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM absensi WHERE tanggal = CURDATE() AND status = 'hadir'");
    $stmt->execute();
    $hadir_hari_ini = $stmt->fetchColumn();
    
    // Rata-rata nilai
    $stmt = $pdo->query("SELECT AVG(nilai) FROM nilai_siswa");
    $rata_nilai = $stmt->fetchColumn();
    if (!$rata_nilai) $rata_nilai = 0;
    
    // Wellness score
    if ($wellness_tables_exist) {
        $stmt = $pdo->query("
            SELECT 
                COUNT(CASE WHEN emosi = 'senang' THEN 1 END) as senang_count,
                COUNT(*) as total_count
            FROM siswa_emosi
            WHERE tanggal >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        ");
        $emosi_data = $stmt->fetch();
        if ($emosi_data && $emosi_data['total_count'] > 0) {
            $wellness_score = ($emosi_data['senang_count'] / $emosi_data['total_count']) * 100;
        } else {
            $wellness_score = 92; // Default value
        }
    } else {
        $wellness_score = 92; // Default value
    }
} catch(PDOException $e) {
    // Error handling
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aplikasi Guru SD - Dashboard</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <link href="assets/css/dashboard.css" rel="stylesheet">
</head>
<body>
    <div class="mobile-container">
        <!-- Header -->
        <header class="header">
            <div class="header-content">
                <div class="left-section">
                    <h1 class="welcome-title">Selamat Datang</h1>
                    <div class="user-info">
                        <?php
                        // Get user profile picture (with fallback for missing columns)
                        try {
                            $stmt = $pdo->prepare("SELECT profile_picture, name FROM users WHERE id = ?");
                            $stmt->execute([$_SESSION['user_id']]);
                            $userProfile = $stmt->fetch(PDO::FETCH_ASSOC);
                        } catch(PDOException $e) {
                            // Fallback if columns don't exist yet
                            $userProfile = ['profile_picture' => null, 'name' => null];
                        }

                        $profilePicture = 'assets/images/avatar/default.png';
                        if (!empty($userProfile['profile_picture']) && file_exists($userProfile['profile_picture'])) {
                            $profilePicture = $userProfile['profile_picture'];
                        }
                        ?>
                        <a href="profile.php" class="profile-link">
                            <img src="<?php echo $profilePicture; ?>" alt="Profile Picture" class="user-avatar">
                        </a>
                        <div class="user-details">
                            <h2 class="user-name"><?php echo htmlspecialchars($userProfile['name'] ?? $user['nama'] ?? 'Guru'); ?></h2>
                            <p class="user-role"><?php echo htmlspecialchars($user['jabatan'] ?? 'Guru Kelas'); ?></p>
                        </div>
                    </div>
                </div>
                <div class="header-actions">
                    <div class="notification-icon">
                        <i class="fas fa-bell"></i>
                    </div>
                </div>
            </div>
        </header>

        <!-- Menu Grid -->
        <section class="menu-section">
            <div class="menu-card">
                <div class="menu-grid">
                    <a href="keuangan.php" class="menu-item purple">
                        <i class="fas fa-wallet"></i>
                        <span>Keuangan</span>
                    </a>
                    <a href="transkip.php" class="menu-item blue">
                        <i class="fas fa-file-alt"></i>
                        <span>Transkrip Nilai</span>
                    </a>
                    <a href="modules/ai/dashboard.php" class="menu-item red">
                        <i class="fas fa-brain"></i>
                        <span>AI Wellness</span>
                    </a>
                    <a href="pilih_kelas_wellness.php" class="menu-item pink">
                        <i class="fas fa-heart"></i>
                        <span>Wellness</span>
                    </a>
                    <a href="absensi_guru.php" class="menu-item green">
                        <i class="fas fa-chalkboard-teacher"></i>
                        <span>Absensi Guru</span>
                    </a>
                </div>
            </div>
        </section>
          <!-- Quick Stats & Development Tracking -->
        <section class="stats-section">
            <div class="section-header">
                <div class="section-title">
                    <i class="fas fa-chart-line"></i>
                    <h3>Perkembangan Siswa</h3>
                </div>
            </div>

            <div class="stats-grid">
                <div class="stat-card attendance">
                   <div class="stat-icon">
                        <img src="./assets/images/sd.jpeg" alt="User Check Icon" class="w-6 h-6">
                    </div>
                    <div class="stat-info">
                        <h4 id="attendance-count"><?php echo $hadir_hari_ini; ?></h4>
                        <p>Hadir Hari Ini</p>
                        <div class="stat-trend positive">
                             <i class="fas fa-arrow-up"></i>
                            <span>+5% dari kemarin</span>
                        </div>
                    </div>
                    <div class="stat-progress">
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?php echo $total_siswa > 0 ? ($hadir_hari_ini / $total_siswa) * 100 : 0; ?>%"></div>
                        </div>
                        <span class="progress-text"><?php echo $total_siswa > 0 ? round(($hadir_hari_ini / $total_siswa) * 100) : 0; ?>% tingkat kehadiran</span>
                    </div>
                </div>

                <div class="stat-card performance">
                    <div class="stat-icon">
                        <img src="./assets/images/pen.jpeg" alt="Chart Bar Icon" class="w-6 h-6">
                    </div>
                    <div class="stat-info">
                        <h4 id="avg-score"><?php echo number_format($rata_nilai, 1); ?></h4>
                        <p>Rata-rata Nilai</p>
                        <div class="stat-trend positive">
                            <i class="fas fa-arrow-up"></i>
                            <span>+2.3 poin minggu ini</span>
                        </div>
                    </div>
                    <div class="stat-progress">
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?php echo min(100, $rata_nilai); ?>%"></div>
                        </div>
                        <span class="progress-text">Target: 90</span>
                    </div>
                </div>

                <div class="stat-card wellness">
                    <div class="stat-icon purple">
                        <i class="fas fa-heart"></i>
                    </div>
                    <div class="stat-info">
                        <h4 id="wellness-score"><?php echo number_format($wellness_score, 0); ?>%</h4>
                        <p>Kesehatan Mental</p>
                        <div class="stat-trend positive">
                            <i class="fas fa-arrow-up"></i>
                            <span>Stabil & Baik</span>
                        </div>
                    </div>
                    <div class="stat-progress">
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?php echo $wellness_score; ?>%"></div>
                        </div>
                        <span class="progress-text">Mood tracking aktif</span>
                    </div>
                </div>

                <div class="stat-card development">
                   <div class="stat-icon">
                        <img src="./assets/images/skil.jpeg" alt="Seedling Icon" class="w-6 h-6">
                    </div>
                    <div class="stat-info">
                        <h4 id="development-score">78%</h4>
                        <p>Perkembangan Skill</p>
                        <div class="stat-trend positive">
                            <i class="fas fa-arrow-up"></i>
                            <span>+12% bulan ini</span>
                        </div>
                    </div>
                    <div class="stat-progress">
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: 78%"></div>
                        </div>
                        <span class="progress-text">Fokus: Matematika</span>
                    </div>
                </div>
            </div>

            <!-- Real-time Activity Feed -->
            <div class="activity-feed">
                <div class="activity-header">
                    <h4>Aktivitas Terkini</h4>
                    <span class="live-indicator">
                        <i class="fas fa-circle"></i>
                        Live
                    </span>
                </div>
                <div class="activity-list" id="activity-feed">
                    <div class="activity-item new">
                        <div class="activity-icon attendance">
                            <i class="fas fa-user-plus"></i>
                        </div>
                        <div class="activity-content">
                            <p><strong>Lukmanul Hakim</strong> hadir di kelas</p>
                            <span class="activity-time">Baru saja</span>
                        </div>
                    </div>
                    <div class="activity-item">
                        <div class="activity-icon performance">
                            <i class="fas fa-star"></i>
                        </div>
                        <div class="activity-content">
                            <p><strong>Ikhwan</strong> mendapat nilai 95 pada Matematika</p>
                            <span class="activity-time">10 menit yang lalu</span>
                        </div>
                    </div>
                    <div class="activity-item">
                        <div class="activity-icon wellness">
                            <i class="fas fa-brain"></i>
                        </div>
                        <div class="activity-content">
                            <p><strong>AI Wellness Tracker</strong> mendeteksi perubahan emosi pada 3 siswa</p>
                            <span class="activity-time">30 menit yang lalu</span>
                        </div>
                    </div>
                    <div class="activity-item">
                        <div class="activity-icon development">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <div class="activity-content">
                            <p><strong>Laporan Perkembangan</strong> untuk kelas 3B telah diperbarui</p>
                            <span class="activity-time">1 jam yang lalu</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Bottom Navigation -->
        <nav class="bottom-nav">
            <a href="index.php" class="nav-item active">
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
    </div>

    <script>
        // Simulate real-time updates for the activity feed
        function addNewActivity() {
            const activities = [
                {
                    icon: 'attendance',
                    iconClass: 'fas fa-user-check',
                    content: '<strong>Ahmad</strong> hadir di kelas',
                    time: 'Baru saja'
                },
                {
                    icon: 'performance',
                    iconClass: 'fas fa-star',
                    content: '<strong>Siti</strong> mendapat nilai 90 pada Bahasa Indonesia',
                    time: 'Baru saja'
                },
                {
                    icon: 'wellness',
                    iconClass: 'fas fa-brain',
                    content: '<strong>AI Wellness Tracker</strong> mendeteksi peningkatan mood pada kelas 3B',
                    time: 'Baru saja'
                }
            ];
            
            const randomActivity = activities[Math.floor(Math.random() * activities.length)];
            const activityFeed = document.getElementById('activity-feed');
            
            const newActivity = document.createElement('div');
            newActivity.className = 'activity-item new';
            newActivity.innerHTML = `
                <div class="activity-icon ${randomActivity.icon}">
                    <i class="${randomActivity.iconClass}"></i>
                </div>
                <div class="activity-content">
                    <p>${randomActivity.content}</p>
                    <span class="activity-time">${randomActivity.time}</span>
                </div>
            `;
            
            // Add the new activity at the top
            activityFeed.insertBefore(newActivity, activityFeed.firstChild);
            
            // Remove the oldest activity if there are more than 5
            if (activityFeed.children.length > 5) {
                activityFeed.removeChild(activityFeed.lastChild);
            }
            
            // Remove the 'new' class after animation
            setTimeout(() => {
                newActivity.classList.remove('new');
            }, 3000);
        }
        
        // Add new activity every 30-60 seconds
        setInterval(() => {
            if (Math.random() > 0.5) { // 50% chance to add new activity
                addNewActivity();
            }
        }, 30000 + Math.random() * 30000);
    </script>
</body>
</html>