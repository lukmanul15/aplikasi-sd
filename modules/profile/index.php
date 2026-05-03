<?php
require_once '../../config/session.php';
session_start();
require_once '../../config/database.php';

// Check if database is initialized
try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
    if ($stmt->rowCount() == 0) {
        header('Location: ../../install.php');
        exit();
    }
} catch(PDOException $e) {
    header('Location: ../../install.php');
    exit();
}

require_once '../../includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

$user = getUserById($_SESSION['user_id']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - Aplikasi Guru SD</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
    <style>
        .profile-header {
            background: #ffffff;
            padding: 20px;
            border-bottom: 1px solid #e0e0e0;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .profile-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            border: 4px solid white;
            margin-bottom: 15px;
            object-fit: cover;
        }
        
        .profile-name {
            color: #333;
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 5px;
        }
        
        .profile-role {
            color: #666;
            font-size: 16px;
        }
        
        .profile-menu {
            background: white;
            margin: 20px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .menu-item {
            display: flex;
            align-items: center;
            padding: 20px;
            border-bottom: 1px solid #f0f0f0;
            text-decoration: none;
            color: #333;
            transition: all 0.3s ease;
        }
        
        .menu-item:last-child {
            border-bottom: none;
        }
        
        .menu-item:hover {
            background: #f8f8f8;
        }
        
        .menu-item.danger:hover {
            background: #ffebee;
            color: #c62828;
        }
        
        .menu-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            color: white;
        }
        
        .menu-icon.blue { background: #2196F3; }
        .menu-icon.green { background: #4CAF50; }
        .menu-icon.orange { background: #FF9800; }
        .menu-icon.red { background: #f44336; }
        
        .menu-content {
            flex: 1;
        }
        
        .menu-title {
            font-weight: 600;
            margin-bottom: 2px;
        }
        
        .menu-subtitle {
            font-size: 14px;
            color: #666;
        }
        
        .menu-arrow {
            color: #ccc;
            font-size: 16px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin: 20px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 15px;
            text-align: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .stat-number {
            font-size: 28px;
            font-weight: 700;
            color: #2196F3;
            margin-bottom: 5px;
        }
        
        .stat-label {
            font-size: 14px;
            color: #666;
        }
        
        .logout-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        
        .logout-modal.show {
            display: flex;
        }
        
        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 15px;
            text-align: center;
            max-width: 300px;
            margin: 20px;
        }
        
        .modal-icon {
            font-size: 48px;
            color: #f44336;
            margin-bottom: 20px;
        }
        
        .modal-title {
            font-size: 20px;
            font-weight: 700;
            color: #333;
            margin-bottom: 10px;
        }
        
        .modal-text {
            color: #666;
            margin-bottom: 30px;
        }
        
        .modal-buttons {
            display: flex;
            gap: 10px;
        }
        
        .btn-cancel {
            flex: 1;
            padding: 12px;
            border: 2px solid #ddd;
            background: white;
            color: #666;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
        }
        
        .btn-logout {
            flex: 1;
            padding: 12px;
            border: none;
            background: #f44336;
            color: white;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <div class="mobile-container">
        <!-- Header -->
        <div class="profile-header">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px;">
                <a href="../../index.php" style="color: #333; font-size: 20px;">
                    <i class="fas fa-arrow-left"></i>
                </a>
                <h1 style="color: #333; font-size: 20px; margin: 0;">Profile</h1>
                <div style="width: 20px;"></div>
            </div>
            
            <img src="../../assets/images/avatar/<?php echo $user['avatar'] ?? 'default.png'; ?>" alt="Avatar" class="profile-avatar">
            <div class="profile-name"><?php echo htmlspecialchars($user['nama']); ?></div>
            <div class="profile-role"><?php echo htmlspecialchars($user['jabatan']); ?></div>
        </div>

        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo getTotalSiswa(); ?></div>
                <div class="stat-label">Total Siswa</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo getHadirHariIni(); ?></div>
                <div class="stat-label">Hadir Hari Ini</div>
            </div>
        </div>

        <!-- Profile Menu -->
        <div class="profile-menu">
            <a href="edit-profile.php" class="menu-item">
                <div class="menu-icon blue">
                    <i class="fas fa-user-edit"></i>
                </div>
                <div class="menu-content">
                    <div class="menu-title">Edit Profile</div>
                    <div class="menu-subtitle">Ubah informasi personal</div>
                </div>
                <div class="menu-arrow">
                    <i class="fas fa-chevron-right"></i>
                </div>
            </a>
            
            <a href="change-password.php" class="menu-item">
                <div class="menu-icon green">
                    <i class="fas fa-lock"></i>
                </div>
                <div class="menu-content">
                    <div class="menu-title">Ubah Password</div>
                    <div class="menu-subtitle">Ganti password akun</div>
                </div>
                <div class="menu-arrow">
                    <i class="fas fa-chevron-right"></i>
                </div>
            </a>
            
            <a href="../settings/index.php" class="menu-item">
                <div class="menu-icon orange">
                    <i class="fas fa-cog"></i>
                </div>
                <div class="menu-content">
                    <div class="menu-title">Pengaturan</div>
                    <div class="menu-subtitle">Konfigurasi aplikasi</div>
                </div>
                <div class="menu-arrow">
                    <i class="fas fa-chevron-right"></i>
                </div>
            </a>
            
            <a href="#" class="menu-item danger" onclick="showLogoutModal()">
                <div class="menu-icon red">
                    <i class="fas fa-sign-out-alt"></i>
                </div>
                <div class="menu-content">
                    <div class="menu-title">Logout</div>
                    <div class="menu-subtitle">Keluar dari aplikasi</div>
                </div>
                <div class="menu-arrow">
                    <i class="fas fa-chevron-right"></i>
                </div>
            </a>
        </div>

        <!-- Bottom Navigation -->
        <nav class="bottom-nav">
            <a href="../../index.php" class="nav-item">
                <i class="fas fa-home"></i>
                <span>Home</span>
            </a>
            <a href="../absensi/index.php" class="nav-item">
                <i class="fas fa-user-check"></i>
                <span>Absensi</span>
            </a>
            <a href="../nilai/index.php" class="nav-item">
                <i class="fas fa-chart-line"></i>
                <span>Nilai</span>
            </a>
            <a href="index.php" class="nav-item active">
                <i class="fas fa-user"></i>
                <span>Profile</span>
            </a>
        </nav>
    </div>

    <!-- Logout Modal -->
    <div id="logoutModal" class="logout-modal">
        <div class="modal-content">
            <div class="modal-icon">
                <i class="fas fa-sign-out-alt"></i>
            </div>
            <div class="modal-title">Konfirmasi Logout</div>
            <div class="modal-text">Apakah Anda yakin ingin keluar dari aplikasi?</div>
            <div class="modal-buttons">
                <button class="btn-cancel" onclick="hideLogoutModal()">Batal</button>
                <button class="btn-logout" onclick="performLogout()">Logout</button>
            </div>
        </div>
    </div>

    <script>
        function showLogoutModal() {
            document.getElementById('logoutModal').classList.add('show');
        }
        
        function hideLogoutModal() {
            document.getElementById('logoutModal').classList.remove('show');
        }
        
        function performLogout() {
            // Show loading state
            const logoutBtn = document.querySelector('.btn-logout');
            logoutBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Logout...';
            logoutBtn.disabled = true;
            
            // Redirect to logout after short delay
            setTimeout(() => {
                window.location.href = '../../logout.php';
            }, 1000);
        }
        
        // Close modal when clicking outside
        document.getElementById('logoutModal').addEventListener('click', function(e) {
            if (e.target === this) {
                hideLogoutModal();
            }
        });
    </script>
</body>
</html>
