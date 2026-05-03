<?php
require_once '../config/database.php';
require_once '../config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$success_message = '';
$error_message = '';

// Pastikan kelas disediakan
if (!isset($_GET['kelas']) || empty($_GET['kelas'])) {
    header('Location: ../pilih_kelas.php');
    exit();
}

$kelas = $_GET['kelas'];

// Proses upload file Excel
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['excel_file'])) {
    $file = $_FILES['excel_file'];
    
    // Validasi file
    $allowed_ext = ['xls', 'xlsx', 'csv'];
    $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if (!in_array($file_ext, $allowed_ext)) {
        $error_message = "Format file tidak didukung. Gunakan file Excel (.xls, .xlsx) atau CSV.";
    } elseif ($file['size'] > 5000000) { // 5MB max
        $error_message = "Ukuran file terlalu besar (maksimal 5MB).";
    } else {
        // Simpan file sementara
        $temp_file = $file['tmp_name'];
        
        // Baca file Excel
        $handle = fopen($temp_file, 'r');
        if ($handle) {
            $row = 0;
            $success_count = 0;
            $error_count = 0;
            $pdo->beginTransaction();
            
            try {
                while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                    $row++;
                    
                    // Skip header (3 baris pertama)
                    if ($row <= 4) {
                        continue;
                    }
                    
                    // Pastikan ada minimal NIS dan nama
                    if (empty($data[0]) || empty($data[1])) {
                        continue;
                    }
                    
                    $nis = trim($data[0]);
                    $nama = trim($data[1]);
                    $jenis_kelamin = !empty($data[2]) ? trim($data[2]) : 'L';
                    $tanggal_lahir = !empty($data[3]) ? trim($data[3]) : null;
                    $alamat = !empty($data[4]) ? trim($data[4]) : '';
                    $nama_ortu = !empty($data[5]) ? trim($data[5]) : '';
                    $no_hp_ortu = !empty($data[6]) ? trim($data[6]) : '';
                    
                    // Validasi jenis kelamin
                    if ($jenis_kelamin != 'L' && $jenis_kelamin != 'P') {
                        $jenis_kelamin = 'L';
                    }
                    
                    // Cek apakah siswa sudah ada
                    $stmt = $pdo->prepare("SELECT id FROM siswa WHERE nis = ?");
                    $stmt->execute([$nis]);
                    $existing_siswa = $stmt->fetch();
                    
                    if ($existing_siswa) {
                        // Update siswa yang sudah ada
                        $stmt = $pdo->prepare("
                            UPDATE siswa 
                            SET nama = ?, kelas = ?, jenis_kelamin = ?, tanggal_lahir = ?, 
                                alamat = ?, nama_ortu = ?, no_hp_ortu = ?, status = 'aktif'
                            WHERE id = ?
                        ");
                        $stmt->execute([$nama, $kelas, $jenis_kelamin, $tanggal_lahir, $alamat, $nama_ortu, $no_hp_ortu, $existing_siswa['id']]);
                    } else {
                        // Tambah siswa baru
                        $stmt = $pdo->prepare("
                            INSERT INTO siswa (nis, nama, kelas, jenis_kelamin, tanggal_lahir, alamat, nama_ortu, no_hp_ortu, status)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'aktif')
                        ");
                        $stmt->execute([$nis, $nama, $kelas, $jenis_kelamin, $tanggal_lahir, $alamat, $nama_ortu, $no_hp_ortu]);
                    }
                    
                    $success_count++;
                }
                
                $pdo->commit();
                $success_message = "Berhasil mengimpor $success_count data siswa ke kelas $kelas.";
                
            } catch (PDOException $e) {
                $pdo->rollBack();
                $error_message = "Error: " . $e->getMessage();
            }
            
            fclose($handle);
        } else {
            $error_message = "Gagal membaca file.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Import Data Siswa - Aplikasi Guru SD</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/dashboard.css" rel="stylesheet">
    <style>
        body {
            padding-bottom: 70px;
        }
        
        .container {
            max-width: 800px;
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
            color: #009688;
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
        
        .form-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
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
            background: #009688;
            color: white;
        }
        
        .btn-primary:hover {
            background: #00796b;
        }
        
        .btn-secondary {
            background: #f0f0f0;
            color: #333;
        }
        
        .btn-secondary:hover {
            background: #e0e0e0;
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
        
        .steps {
            margin: 20px 0;
            padding: 0;
            list-style-type: none;
        }
        
        .steps li {
            margin-bottom: 10px;
            padding-left: 30px;
            position: relative;
        }
        
        .steps li:before {
            content: counter(step);
            counter-increment: step;
            position: absolute;
            left: 0;
            top: 0;
            width: 20px;
            height: 20px;
            background: #009688;
            color: white;
            border-radius: 50%;
            text-align: center;
            line-height: 20px;
            font-size: 12px;
            font-weight: bold;
        }
        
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
</head>
<body>
    <div class="main-content">
        <!-- Header Import Data -->
        <div style="position: relative; margin-bottom: 30px;">
            <!-- Header Background with Wave -->
            <div style="background: linear-gradient(135deg, #009688 0%, #004D40 100%); height: 180px; border-radius: 0 0 30px 30px; position: relative; overflow: hidden;">
                <div style="position: absolute; bottom: 0; left: 0; width: 100%; height: 40px;">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320" style="position: absolute; bottom: 0;">
                        <path fill="#ffffff" fill-opacity="1" d="M0,224L48,213.3C96,203,192,181,288,181.3C384,181,480,203,576,202.7C672,203,768,181,864,181.3C960,181,1056,203,1152,202.7C1248,203,1344,181,1392,170.7L1440,160L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path>
                    </svg>
                </div>
            </div>
            
            <!-- Content Overlay -->
            <div style="position: absolute; top: 0; left: 0; width: 100%; padding: 20px; display: flex; justify-content: space-between; align-items: flex-start;">
                <div>
                    <h1 style="color: white; font-size: 28px; margin: 0; font-weight: bold; text-shadow: 1px 1px 3px rgba(0,0,0,0.2);">
                        <i class="fas fa-file-import" style="margin-right: 10px;"></i>Import Data Siswa
                    </h1>
                    <p style="color: white; margin: 5px 0 0; font-size: 14px; font-weight: 500; opacity: 0.9;">
                        Kelas <?php echo htmlspecialchars($kelas); ?>
                    </p>
                </div>
                <div>
                    <a href="../datasiswa.php?kelas=<?php echo urlencode($kelas); ?>" style="color: white; text-decoration: none; display: inline-flex; align-items: center; background: rgba(255,255,255,0.2); padding: 8px 15px; border-radius: 20px; font-size: 14px;">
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

            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-file-import"></i> Import Data Siswa Kelas <?php echo htmlspecialchars($kelas); ?></h3>
                </div>
                
                <p>Gunakan fitur ini untuk mengimpor data siswa dari file Excel atau CSV.</p>
                
                <ol class="steps" style="counter-reset: step;">
                    <li>Download template Excel dengan mengklik <a href="template_siswa.php?kelas=<?php echo urlencode($kelas); ?>" target="_blank">di sini</a>.</li>
                    <li>Isi data siswa pada template tersebut. Pastikan kolom NIS dan Nama terisi.</li>
                    <li>Simpan file dan upload menggunakan form di bawah ini.</li>
                </ol>
                
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="excel_file">Pilih File Excel/CSV:</label>
                        <input type="file" name="excel_file" id="excel_file" accept=".xls,.xlsx,.csv" required>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-upload"></i> Upload dan Import
                    </button>
                </form>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-info-circle"></i> Informasi Penting</h3>
                </div>
                
                <ul>
                    <li>Data siswa dengan NIS yang sudah ada akan diperbarui.</li>
                    <li>Data siswa baru akan ditambahkan ke database.</li>
                    <li>Pastikan format tanggal lahir adalah YYYY-MM-DD (contoh: 2010-05-15).</li>
                    <li>Jenis kelamin harus diisi dengan L (Laki-laki) atau P (Perempuan).</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Bottom Navigation -->
    <nav class="bottom-nav">
        <a href="../index.php" class="nav-item">
            <i class="fas fa-home"></i>
            <span>Home</span>
        </a>
        <a href="../absen.php" class="nav-item">
            <i class="fas fa-user-check"></i>
            <span>Absensi</span>
        </a>
        <a href="../keuangan.php" class="nav-item">
            <i class="fas fa-money-bill-wave"></i>
            <span>Keuangan</span>
        </a>
        <a href="../nilai.php" class="nav-item">
            <i class="fas fa-chart-line"></i>
            <span>Nilai</span>
        </a>
        <a href="../profile.php" class="nav-item">
            <i class="fas fa-user"></i>
            <span>Profile</span>
        </a>
    </nav>
</body>
</html>