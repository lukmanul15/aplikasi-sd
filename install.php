<?php
require_once 'config/database.php';

// Check if database is already initialized
try {
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (count($tables) > 0) {
        $message = "Database sudah diinisialisasi sebelumnya.";
        $status = "info";
    } else {
        // Initialize database
        initializeDatabase();
        $message = "Database berhasil diinisialisasi!";
        $status = "success";
    }
} catch(PDOException $e) {
    $message = "Error: " . $e->getMessage();
    $status = "error";
}

function initializeDatabase() {
    global $pdo;
    
    // Create users table
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        nama VARCHAR(100) NOT NULL,
        name VARCHAR(100),
        email VARCHAR(100) UNIQUE NOT NULL,
        phone VARCHAR(20),
        subject VARCHAR(100),
        jabatan VARCHAR(50) NOT NULL,
        avatar VARCHAR(255) DEFAULT 'default.png',
        profile_picture VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");
    
    // Create students table
    $pdo->exec("CREATE TABLE IF NOT EXISTS siswa (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nis VARCHAR(20) UNIQUE NOT NULL,
        nama VARCHAR(100) NOT NULL,
        kelas VARCHAR(10) NOT NULL,
        jenis_kelamin ENUM('L', 'P') NOT NULL,
        tanggal_lahir DATE NOT NULL,
        alamat TEXT,
        nama_orangtua VARCHAR(100),
        telepon_orangtua VARCHAR(20),
        foto VARCHAR(255) DEFAULT 'default.jpg',
        face_encoding TEXT,
        status ENUM('aktif', 'tidak_aktif') DEFAULT 'aktif',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");
    
    // Create attendance table
    $pdo->exec("CREATE TABLE IF NOT EXISTS absensi (
        id INT AUTO_INCREMENT PRIMARY KEY,
        siswa_id INT NOT NULL,
        tanggal DATE NOT NULL,
        waktu_masuk TIME,
        waktu_keluar TIME,
        status ENUM('hadir', 'sakit', 'izin', 'alpha') NOT NULL,
        keterangan TEXT,
        foto_absensi VARCHAR(255),
        emotion_detected VARCHAR(50),
        confidence_score DECIMAL(5,2),
        is_spoofing BOOLEAN DEFAULT FALSE,
        created_by INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (siswa_id) REFERENCES siswa(id) ON DELETE CASCADE,
        FOREIGN KEY (created_by) REFERENCES users(id),
        UNIQUE KEY unique_daily_attendance (siswa_id, tanggal)
    )");
    
    // Create grades table
    $pdo->exec("CREATE TABLE IF NOT EXISTS nilai (
        id INT AUTO_INCREMENT PRIMARY KEY,
        siswa_id INT NOT NULL,
        mata_pelajaran VARCHAR(50) NOT NULL,
        jenis_nilai ENUM('harian', 'uts', 'uas') NOT NULL,
        nilai DECIMAL(5,2) NOT NULL,
        tanggal DATE NOT NULL,
        semester VARCHAR(10) NOT NULL,
        tahun_ajaran VARCHAR(20) NOT NULL,
        keterangan TEXT,
        input_method ENUM('manual', 'voice', 'ai_assisted') DEFAULT 'manual',
        ai_confidence DECIMAL(5,2),
        created_by INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (siswa_id) REFERENCES siswa(id) ON DELETE CASCADE,
        FOREIGN KEY (created_by) REFERENCES users(id)
    )");
    
    // Create financial records table
    $pdo->exec("CREATE TABLE IF NOT EXISTS keuangan_siswa (
        id INT AUTO_INCREMENT PRIMARY KEY,
        siswa_id INT NOT NULL,
        jenis ENUM('kas', 'tabungan') NOT NULL,
        jenis_transaksi ENUM('masuk', 'keluar') NOT NULL,
        jumlah DECIMAL(10,2) NOT NULL,
        tanggal DATE NOT NULL,
        keterangan TEXT,
        created_by INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (siswa_id) REFERENCES siswa(id) ON DELETE CASCADE,
        FOREIGN KEY (created_by) REFERENCES users(id)
    )");
    
    // Create learning achievements table
    $pdo->exec("CREATE TABLE IF NOT EXISTS pencapaian_pembelajaran (
        id INT AUTO_INCREMENT PRIMARY KEY,
        siswa_id INT NOT NULL,
        mata_pelajaran VARCHAR(50) NOT NULL,
        kompetensi VARCHAR(255) NOT NULL,
        status ENUM('tercapai', 'belum_tercapai', 'perlu_perbaikan') NOT NULL,
        tanggal DATE NOT NULL,
        catatan TEXT,
        dampak_nilai ENUM('naik', 'turun', 'tetap') DEFAULT 'tetap',
        created_by INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (siswa_id) REFERENCES siswa(id) ON DELETE CASCADE,
        FOREIGN KEY (created_by) REFERENCES users(id)
    )");
    
    // Create wellness tracking table
    $pdo->exec("CREATE TABLE IF NOT EXISTS wellness_tracking (
        id INT AUTO_INCREMENT PRIMARY KEY,
        siswa_id INT NOT NULL,
        tanggal DATE NOT NULL,
        mood_score DECIMAL(3,1),
        stress_level ENUM('rendah', 'sedang', 'tinggi'),
        academic_performance DECIMAL(5,2),
        attendance_rate DECIMAL(5,2),
        behavioral_notes TEXT,
        risk_level ENUM('rendah', 'sedang', 'tinggi') DEFAULT 'rendah',
        intervention_needed BOOLEAN DEFAULT FALSE,
        intervention_type VARCHAR(100),
        ai_analysis TEXT,
        created_by INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (siswa_id) REFERENCES siswa(id) ON DELETE CASCADE,
        FOREIGN KEY (created_by) REFERENCES users(id)
    )");
    
    // Create reports table
    $pdo->exec("CREATE TABLE IF NOT EXISTS laporan (
        id INT AUTO_INCREMENT PRIMARY KEY,
        siswa_id INT NOT NULL,
        jenis_laporan ENUM('harian', 'mingguan', 'bulanan', 'semester') NOT NULL,
        periode_mulai DATE NOT NULL,
        periode_selesai DATE NOT NULL,
        konten_laporan TEXT NOT NULL,
        rekomendasi TEXT,
        status ENUM('draft', 'final') DEFAULT 'draft',
        created_by INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (siswa_id) REFERENCES siswa(id) ON DELETE CASCADE,
        FOREIGN KEY (created_by) REFERENCES users(id)
    )");
    
    // Create AI logs table
    $pdo->exec("CREATE TABLE IF NOT EXISTS ai_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        module VARCHAR(50) NOT NULL,
        action VARCHAR(100) NOT NULL,
        input_data TEXT,
        output_data TEXT,
        confidence_score DECIMAL(5,2),
        processing_time DECIMAL(8,3),
        user_id INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id)
    )");
    
    // Insert default admin user
    $stmt = $pdo->prepare("INSERT IGNORE INTO users (username, password, nama, email, jabatan) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute(['admin', password_hash('admin123', PASSWORD_DEFAULT), 'Administrator', 'admin@sekolah.com', 'Administrator']);
    
    // Insert sample students
    insertSampleData();
}

function insertSampleData() {
    global $pdo;
    
    // Sample students for class 5A
    $students = [
        ['S001', 'Ahmad Rizki', '5A', 'L', '2013-05-15', 'Jl. Merdeka No. 10', 'Budi Santoso', '081234567890'],
        ['S002', 'Siti Nurhaliza', '5A', 'P', '2013-03-22', 'Jl. Sudirman No. 25', 'Andi Wijaya', '081234567891'],
        ['S003', 'Muhammad Fajar', '5A', 'L', '2013-07-08', 'Jl. Diponegoro No. 15', 'Hendra Kusuma', '081234567892'],
        ['S004', 'Dewi Sartika', '5A', 'P', '2013-09-12', 'Jl. Kartini No. 30', 'Sari Indah', '081234567893'],
        ['S005', 'Bayu Pratama', '5A', 'L', '2013-01-25', 'Jl. Pahlawan No. 8', 'Agus Setiawan', '081234567894']
    ];
    
    $stmt = $pdo->prepare("INSERT IGNORE INTO siswa (nis, nama, kelas, jenis_kelamin, tanggal_lahir, alamat, nama_orangtua, telepon_orangtua) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    
    foreach ($students as $student) {
        $stmt->execute($student);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instalasi Database - Aplikasi Guru SD</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
        .install-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #FFD54F 0%, #FFF176 50%, #FFFFFF 100%);
            padding: 20px;
        }
        
        .install-card {
            background: white;
            padding: 40px 30px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 500px;
            text-align: center;
        }
        
        .install-header h1 {
            color: #333;
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 10px;
        }
        
        .install-header p {
            color: #666;
            font-size: 16px;
            margin-bottom: 30px;
        }
        
        .status-message {
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            font-weight: 600;
        }
        
        .status-success {
            background: #e8f5e8;
            color: #2e7d32;
            border: 1px solid #4caf50;
        }
        
        .status-info {
            background: #e3f2fd;
            color: #1565c0;
            border: 1px solid #2196f3;
        }
        
        .status-error {
            background: #ffebee;
            color: #c62828;
            border: 1px solid #f44336;
        }
        
        .btn-continue {
            background: linear-gradient(135deg, #FFD54F 0%, #FFC107 100%);
            color: #333;
            padding: 15px 30px;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
        }
        
        .btn-continue:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 193, 7, 0.3);
        }
        
        .features-list {
            text-align: left;
            margin: 20px 0;
        }
        
        .features-list h3 {
            color: #333;
            margin-bottom: 15px;
        }
        
        .features-list ul {
            list-style: none;
            padding: 0;
        }
        
        .features-list li {
            padding: 8px 0;
            color: #666;
        }
        
        .features-list li i {
            color: #4CAF50;
            margin-right: 10px;
            width: 20px;
        }
    </style>
</head>
<body>
    <div class="install-container">
        <div class="install-card">
            <div class="install-header">
                <h1><i class="fas fa-database"></i> Instalasi Database</h1>
                <p>Aplikasi Guru SD - Sistem Manajemen Siswa Terintegrasi AI</p>
            </div>
            
            <div class="status-message status-<?php echo $status; ?>">
                <i class="fas fa-<?php echo $status == 'success' ? 'check-circle' : ($status == 'error' ? 'exclamation-triangle' : 'info-circle'); ?>"></i>
                <?php echo $message; ?>
            </div>
            
            <?php if ($status == 'success' || $status == 'info'): ?>
                <div class="features-list">
                    <h3>Fitur yang Tersedia:</h3>
                    <ul>
                        <li><i class="fas fa-check"></i> Absensi dengan Face Recognition & Emotion Detection</li>
                        <li><i class="fas fa-check"></i> Input Nilai Multimodal (Lisan & Tulisan)</li>
                        <li><i class="fas fa-check"></i> Pencatatan Keuangan Siswa (Kas & Tabungan)</li>
                        <li><i class="fas fa-check"></i> AI Wellness Tracker</li>
                        <li><i class="fas fa-check"></i> Laporan Otomatis & Terpersonalisasi</li>
                        <li><i class="fas fa-check"></i> Anti-Spoofing Security</li>
                        <li><i class="fas fa-check"></i> Dashboard Mobile-Friendly</li>
                    </ul>
                </div>
                
                <a href="login.php" class="btn-continue">
                    <i class="fas fa-arrow-right"></i> Lanjut ke Login
                </a>
                
                <div style="margin-top: 20px; padding: 15px; background: #f5f5f5; border-radius: 8px; font-size: 14px;">
                    <strong>Login Default:</strong><br>
                    Username: <code>admin</code><br>
                    Password: <code>admin123</code>
                </div>
            <?php else: ?>
                <a href="install.php" class="btn-continue">
                    <i class="fas fa-redo"></i> Coba Lagi
                </a>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
