<?php
require_once '../../config/database.php';
require_once '../../config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$success_message = '';
$error_message = '';

// Filter kelas
$filter_kelas = isset($_GET['kelas']) ? $_GET['kelas'] : '';

// Redirect jika tidak ada kelas yang dipilih
if (empty($filter_kelas)) {
    header('Location: ../../pilih_kelas_absensi.php');
    exit();
}

// Ambil daftar siswa berdasarkan kelas
$siswa_list = [];
if (!empty($filter_kelas)) {
    $stmt = $pdo->prepare("SELECT id, nis, nama FROM siswa WHERE kelas = ? AND status = 'aktif' ORDER BY nama");
    $stmt->execute([$filter_kelas]);
    $siswa_list = $stmt->fetchAll();
}

// Proses upload foto
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_foto'])) {
    $siswa_id = $_POST['siswa_id'];
    
    // Validasi siswa_id
    $stmt = $pdo->prepare("SELECT id, nis, nama FROM siswa WHERE id = ?");
    $stmt->execute([$siswa_id]);
    $siswa = $stmt->fetch();
    
    if (!$siswa) {
        $error_message = "Error: Siswa tidak ditemukan!";
    } else {
        // Cek apakah ada file yang diupload
        if (!isset($_FILES['foto']) || $_FILES['foto']['error'] != 0) {
            $error_message = "Error: Tidak ada file yang diupload atau terjadi kesalahan!";
        } else {
            $file = $_FILES['foto'];
            $allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];
            
            if (!in_array($file['type'], $allowed_types)) {
                $error_message = "Error: Tipe file tidak didukung! Gunakan JPG atau PNG.";
            } else {
                // Buat direktori jika belum ada
                $upload_dir = "../../uploads/faces/{$siswa['nis']}/";
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                // Hitung jumlah foto yang sudah ada
                $existing_files = glob($upload_dir . "*.{jpg,jpeg,png}", GLOB_BRACE);
                $next_number = count($existing_files) + 1;
                
                // Generate nama file baru
                $filename = $siswa['nis'] . "_" . $next_number . "." . pathinfo($file['name'], PATHINFO_EXTENSION);
                $target_file = $upload_dir . $filename;
                
                // Upload file
                if (move_uploaded_file($file['tmp_name'], $target_file)) {
                    // Simpan informasi foto ke database
                    $stmt = $pdo->prepare("
                        INSERT INTO face_photos (siswa_id, file_path, uploaded_by, created_at)
                        VALUES (?, ?, ?, NOW())
                    ");
                    $stmt->execute([$siswa_id, "uploads/faces/{$siswa['nis']}/" . $filename, $user_id]);
                    
                    $success_message = "Foto berhasil diupload untuk {$siswa['nama']}!";
                } else {
                    $error_message = "Error: Gagal mengupload file!";
                }
            }
        }
    }
}

// Proses webcam capture
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['webcam_capture'])) {
    $siswa_id = $_POST['siswa_id'];
    $image_data = $_POST['image_data'];
    
    // Validasi siswa_id
    $stmt = $pdo->prepare("SELECT id, nis, nama FROM siswa WHERE id = ?");
    $stmt->execute([$siswa_id]);
    $siswa = $stmt->fetch();
    
    if (!$siswa) {
        $error_message = "Error: Siswa tidak ditemukan!";
    } else if (empty($image_data)) {
        $error_message = "Error: Tidak ada data gambar yang diterima!";
    } else {
        // Decode base64 image
        $image_parts = explode(";base64,", $image_data);
        $image_type_aux = explode("image/", $image_parts[0]);
        $image_type = $image_type_aux[1];
        $image_base64 = base64_decode($image_parts[1]);
        
        // Buat direktori jika belum ada
        $upload_dir = "../../uploads/faces/{$siswa['nis']}/";
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        // Hitung jumlah foto yang sudah ada
        $existing_files = glob($upload_dir . "*.{jpg,jpeg,png}", GLOB_BRACE);
        $next_number = count($existing_files) + 1;
        
        // Generate nama file baru
        $filename = $siswa['nis'] . "_" . $next_number . ".jpg";
        $target_file = $upload_dir . $filename;
        
        // Simpan file
        if (file_put_contents($target_file, $image_base64)) {
            // Simpan informasi foto ke database
            $stmt = $pdo->prepare("
                INSERT INTO face_photos (siswa_id, file_path, uploaded_by, created_at)
                VALUES (?, ?, ?, NOW())
            ");
            $stmt->execute([$siswa_id, "uploads/faces/{$siswa['nis']}/" . $filename, $user_id]);
            
            $success_message = "Foto berhasil diambil untuk {$siswa['nama']}!";
        } else {
            $error_message = "Error: Gagal menyimpan file!";
        }
    }
}

// Proses hapus foto
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_photo'])) {
    $photo_id = $_POST['photo_id'];
    $siswa_id = $_POST['siswa_id'];
    
    // Validasi photo_id
    $stmt = $pdo->prepare("SELECT id, file_path, siswa_id FROM face_photos WHERE id = ?");
    $stmt->execute([$photo_id]);
    $photo = $stmt->fetch();
    
    if (!$photo) {
        $error_message = "Error: Foto tidak ditemukan!";
    } else if ($photo['siswa_id'] != $siswa_id) {
        $error_message = "Error: Foto tidak terkait dengan siswa ini!";
    } else {
        // Hapus file
        $file_path = "../../" . $photo['file_path'];
        if (file_exists($file_path)) {
            unlink($file_path);
        }
        
        // Hapus data dari database
        $stmt = $pdo->prepare("DELETE FROM face_photos WHERE id = ?");
        $stmt->execute([$photo_id]);
        
        $success_message = "Foto berhasil dihapus!";
    }
}

// Proses pelatihan model
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['train_model'])) {
    // Cek apakah ada siswa dengan foto
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as total_siswa
        FROM (
            SELECT siswa_id
            FROM face_photos
            GROUP BY siswa_id
            HAVING COUNT(*) >= 3
        ) as siswa_with_photos
    ");
    $stmt->execute();
    $result = $stmt->fetch();
    
    if ($result['total_siswa'] < 1) {
        $error_message = "Error: Minimal 1 siswa harus memiliki minimal 3 foto untuk melatih model!";
    } else {
        // Simpan status pelatihan di database
        $stmt = $pdo->prepare("
            INSERT INTO face_model_training (kelas, status, created_by, created_at)
            VALUES (?, 'processing', ?, NOW())
            ON DUPLICATE KEY UPDATE status = 'processing', updated_at = NOW()
        ");
        $stmt->execute([$filter_kelas, $user_id]);
        
        // Simulasi pelatihan model (dalam implementasi nyata, ini akan memanggil script Python)
        sleep(2);
        
        // Update status pelatihan
        $stmt = $pdo->prepare("
            UPDATE face_model_training
            SET status = 'completed', updated_at = NOW()
            WHERE kelas = ?
        ");
        $stmt->execute([$filter_kelas]);
        
        $success_message = "Model pengenalan wajah untuk kelas {$filter_kelas} berhasil dilatih!";
    }
}

// Ambil foto-foto siswa
$photos_by_siswa = [];
foreach ($siswa_list as $siswa) {
    $stmt = $pdo->prepare("
        SELECT fp.id, fp.file_path, fp.created_at
        FROM face_photos fp
        WHERE fp.siswa_id = ?
        ORDER BY fp.created_at DESC
    ");
    $stmt->execute([$siswa['id']]);
    $photos = $stmt->fetchAll();
    
    $photos_by_siswa[$siswa['id']] = $photos;
}

// Cek status pelatihan model
$model_trained = false;
$stmt = $pdo->prepare("SELECT id, status, created_at FROM face_model_training WHERE kelas = ? AND status = 'completed'");
$stmt->execute([$filter_kelas]);
$training_info = $stmt->fetch();
if ($training_info) {
    $model_trained = true;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dataset Wajah - SD AL-BIRU</title>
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
            color: #673AB7;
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
            background: #673AB7;
            color: white;
        }
        
        .btn-primary:hover {
            background: #5E35B1;
        }
        
        .btn-secondary {
            background: #f0f0f0;
            color: #333;
        }
        
        .btn-secondary:hover {
            background: #e0e0e0;
        }
        
        .btn-danger {
            background: #F44336;
            color: white;
        }
        
        .btn-danger:hover {
            background: #D32F2F;
        }
        
        .siswa-card {
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            margin-bottom: 20px;
            overflow: hidden;
        }
        
        .siswa-header {
            background: #f5f5f5;
            padding: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .siswa-header h4 {
            margin: 0;
            font-size: 16px;
            color: #333;
        }
        
        .siswa-body {
            padding: 15px;
        }
        
        .photo-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }
        
        .photo-item {
            position: relative;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .photo-item img {
            width: 100%;
            height: 150px;
            object-fit: cover;
            display: block;
        }
        
        .photo-actions {
            position: absolute;
            top: 5px;
            right: 5px;
        }
        
        .photo-actions button {
            background: rgba(244, 67, 54, 0.8);
            color: white;
            border: none;
            border-radius: 50%;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }
        
        .photo-actions button:hover {
            background: rgba(244, 67, 54, 1);
        }
        
        .upload-methods {
            display: flex;
            gap: 15px;
            margin-top: 15px;
        }
        
        .upload-method {
            flex: 1;
            padding: 15px;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
        }
        
        .webcam-container {
            margin-top: 15px;
            text-align: center;
        }
        
        #webcam {
            width: 100%;
            max-width: 400px;
            border-radius: 8px;
            border: 2px solid #673AB7;
        }
        
        .webcam-buttons {
            margin-top: 15px;
            display: flex;
            justify-content: center;
            gap: 10px;
        }
        
        .model-status {
            display: inline-block;
            padding: 8px 15px;
            border-radius: 20px;
            font-weight: 600;
            margin-top: 10px;
        }
        
        .model-status.trained {
            background: #e8f5e8;
            color: #2e7d32;
        }
        
        .model-status.untrained {
            background: #ffebee;
            color: #c62828;
        }
        
        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            color: #673AB7;
            text-decoration: none;
            font-weight: 600;
            margin-bottom: 20px;
        }
        
        .back-btn:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="main-content">
        <!-- Header -->
        <div style="position: relative; margin-bottom: 30px;">
            <!-- Header Background with Wave -->
            <div style="background: linear-gradient(135deg, #673AB7 0%, #512DA8 100%); height: 180px; border-radius: 0 0 30px 30px; position: relative; overflow: hidden;">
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
                        <i class="fas fa-database" style="margin-right: 10px;"></i>Dataset Wajah Siswa
                    </h1>
                    <p style="color: white; margin: 5px 0 0; font-size: 14px; opacity: 0.9;">
                        Kelas <?php echo htmlspecialchars($filter_kelas); ?> - SD AL-BIRU
                    </p>
                </div>
            </div>
        </div>

        <div class="container">
            <a href="../../absensi.php?kelas=<?php echo urlencode($filter_kelas); ?>" class="back-btn">
                <i class="fas fa-arrow-left"></i> Kembali ke Absensi
            </a>
            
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
            
            <!-- Status Model -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-brain"></i> Status Model</h3>
                </div>
                <div>
                    <p>Status model pengenalan wajah untuk kelas <?php echo htmlspecialchars($filter_kelas); ?>:</p>
                    <?php if ($model_trained): ?>
                        <div class="model-status trained">
                            <i class="fas fa-check-circle"></i> Model sudah dilatih dan siap digunakan
                            <?php if ($training_info): ?>
                                <span style="font-size: 14px; margin-left: 10px; opacity: 0.8;">
                                    (Terakhir dilatih: <?php echo date('d/m/Y H:i', strtotime($training_info['created_at'])); ?>)
                                </span>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="model-status untrained">
                            <i class="fas fa-exclamation-triangle"></i> Model belum dilatih
                        </div>
                    <?php endif; ?>
                    
                    <div style="margin-top: 20px;">
                        <form method="POST">
                            <button type="submit" name="train_model" class="btn btn-primary">
                                <i class="fas fa-brain"></i> Latih Model
                            </button>
                            <p style="margin-top: 10px; font-size: 14px; color: #666;">
                                <i class="fas fa-info-circle"></i> Setiap siswa harus memiliki minimal 3 foto untuk hasil yang optimal.
                            </p>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Petunjuk -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-info-circle"></i> Petunjuk Penggunaan</h3>
                </div>
                <div>
                    <ol style="padding-left: 20px; line-height: 1.6;">
                        <li>Upload minimal 3 foto wajah untuk setiap siswa menggunakan file upload atau webcam.</li>
                        <li>Pastikan foto diambil dengan pencahayaan yang baik dan wajah terlihat jelas.</li>
                        <li>Setelah semua foto diupload, klik tombol "Latih Model" untuk memulai proses pelatihan.</li>
                        <li>Setelah model dilatih, Anda dapat menggunakan fitur Absensi Kamera untuk mengenali wajah siswa secara otomatis.</li>
                    </ol>
                </div>
            </div>
            
            <!-- Daftar Siswa dan Foto -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-users"></i> Dataset Wajah Siswa</h3>
                </div>
                
                <?php if (empty($siswa_list)): ?>
                    <div style="text-align: center; padding: 20px;">
                        <i class="fas fa-info-circle" style="font-size: 48px; color: #ccc; margin-bottom: 10px;"></i>
                        <p>Tidak ada siswa di kelas ini</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($siswa_list as $siswa): ?>
                        <div class="siswa-card">
                            <div class="siswa-header">
                                <h4><?php echo htmlspecialchars($siswa['nama']); ?> (<?php echo htmlspecialchars($siswa['nis']); ?>)</h4>
                                <span class="photo-count">
                                    <?php echo count($photos_by_siswa[$siswa['id']]); ?> foto
                                    <?php if (count($photos_by_siswa[$siswa['id']]) < 3): ?>
                                        <span style="color: #F44336; margin-left: 5px;">(Min. 3 foto)</span>
                                    <?php endif; ?>
                                </span>
                            </div>
                            <div class="siswa-body">
                                <!-- Upload Methods -->
                                <div class="upload-methods">
                                    <!-- File Upload -->
                                    <div class="upload-method">
                                        <h5><i class="fas fa-file-upload"></i> Upload File</h5>
                                        <form method="POST" enctype="multipart/form-data">
                                            <input type="hidden" name="siswa_id" value="<?php echo $siswa['id']; ?>">
                                            <input type="file" name="foto" accept="image/jpeg, image/png" required>
                                            <button type="submit" name="submit_foto" class="btn btn-primary" style="margin-top: 10px;">
                                                <i class="fas fa-upload"></i> Upload
                                            </button>
                                        </form>
                                    </div>
                                    
                                    <!-- Webcam Capture -->
                                    <div class="upload-method">
                                        <h5><i class="fas fa-camera"></i> Ambil dengan Kamera</h5>
                                        <button class="btn btn-primary show-webcam" data-siswa-id="<?php echo $siswa['id']; ?>">
                                            <i class="fas fa-video"></i> Aktifkan Kamera
                                        </button>
                                        <div class="webcam-container" id="webcam-container-<?php echo $siswa['id']; ?>" style="display: none;">
                                            <video id="webcam-<?php echo $siswa['id']; ?>" autoplay playsinline></video>
                                            <canvas id="canvas-<?php echo $siswa['id']; ?>" style="display: none;"></canvas>
                                            <div class="webcam-buttons">
                                                <button class="btn btn-primary capture-photo" data-siswa-id="<?php echo $siswa['id']; ?>">
                                                    <i class="fas fa-camera"></i> Ambil Foto
                                                </button>
                                                <button class="btn btn-secondary close-webcam" data-siswa-id="<?php echo $siswa['id']; ?>">
                                                    <i class="fas fa-times"></i> Tutup
                                                </button>
                                            </div>
                                            <form method="POST" id="webcam-form-<?php echo $siswa['id']; ?>">
                                                <input type="hidden" name="siswa_id" value="<?php echo $siswa['id']; ?>">
                                                <input type="hidden" name="image_data" id="image-data-<?php echo $siswa['id']; ?>">
                                                <input type="hidden" name="webcam_capture" value="1">
                                            </form>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Photo Grid -->
                                <div class="photo-grid">
                                    <?php foreach ($photos_by_siswa[$siswa['id']] as $photo): ?>
                                        <div class="photo-item">
                                            <img src="../../<?php echo htmlspecialchars($photo['file_path']); ?>" alt="Foto <?php echo htmlspecialchars($siswa['nama']); ?>">
                                            <div class="photo-actions">
                                                <form method="POST" style="display: inline;">
                                                    <input type="hidden" name="photo_id" value="<?php echo $photo['id']; ?>">
                                                    <input type="hidden" name="siswa_id" value="<?php echo $siswa['id']; ?>">
                                                    <button type="submit" name="delete_photo" title="Hapus Foto">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                    
                                    <?php if (empty($photos_by_siswa[$siswa['id']])): ?>
                                        <div style="grid-column: 1 / -1; text-align: center; padding: 20px; color: #666;">
                                            <i class="fas fa-image" style="font-size: 48px; color: #ccc; margin-bottom: 10px;"></i>
                                            <p>Belum ada foto</p>
                                        </div>
                                    <?php endif; ?>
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
        <a href="../../absen.php" class="nav-item active">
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
            color: #673AB7;
            background: rgba(103, 58, 183, 0.1);
            border-radius: 12px;
            transform: scale(1.05);
        }
        
        .nav-item.active i {
            color: #673AB7;
            filter: drop-shadow(0 2px 4px rgba(103, 58, 183, 0.3));
        }
        
        .nav-item i {
            font-size: 20px;
            margin-bottom: 4px;
        }
        
        .nav-item:hover:not(.active) {
            color: #9575CD;
        }
    </style>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Webcam functionality
            const showWebcamButtons = document.querySelectorAll('.show-webcam');
            const closeWebcamButtons = document.querySelectorAll('.close-webcam');
            const capturePhotoButtons = document.querySelectorAll('.capture-photo');
            
            let activeStreams = {};
            
            // Show webcam
            showWebcamButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const siswaId = this.getAttribute('data-siswa-id');
                    const webcamContainer = document.getElementById(`webcam-container-${siswaId}`);
                    const video = document.getElementById(`webcam-${siswaId}`);
                    
                    webcamContainer.style.display = 'block';
                    this.style.display = 'none';
                    
                    // Start webcam
                    navigator.mediaDevices.getUserMedia({ video: true })
                        .then(stream => {
                            video.srcObject = stream;
                            activeStreams[siswaId] = stream;
                        })
                        .catch(err => {
                            console.error('Error accessing webcam:', err);
                            alert('Tidak dapat mengakses kamera. Pastikan kamera terhubung dan izin diberikan.');
                            webcamContainer.style.display = 'none';
                            this.style.display = 'block';
                        });
                });
            });
            
            // Close webcam
            closeWebcamButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const siswaId = this.getAttribute('data-siswa-id');
                    const webcamContainer = document.getElementById(`webcam-container-${siswaId}`);
                    const showButton = webcamContainer.previousElementSibling;
                    
                    // Stop stream
                    if (activeStreams[siswaId]) {
                        activeStreams[siswaId].getTracks().forEach(track => track.stop());
                        delete activeStreams[siswaId];
                    }
                    
                    webcamContainer.style.display = 'none';
                    showButton.style.display = 'block';
                });
            });
            
            // Capture photo
            capturePhotoButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const siswaId = this.getAttribute('data-siswa-id');
                    const video = document.getElementById(`webcam-${siswaId}`);
                    const canvas = document.getElementById(`canvas-${siswaId}`);
                    const imageData = document.getElementById(`image-data-${siswaId}`);
                    const form = document.getElementById(`webcam-form-${siswaId}`);
                    
                    // Set canvas dimensions to match video
                    canvas.width = video.videoWidth;
                    canvas.height = video.videoHeight;
                    
                    // Draw video frame to canvas
                    const context = canvas.getContext('2d');
                    context.drawImage(video, 0, 0, canvas.width, canvas.height);
                    
                    // Get image data
                    const dataUrl = canvas.toDataURL('image/jpeg');
                    imageData.value = dataUrl;
                    
                    // Submit form
                    form.submit();
                });
            });
        });
    </script>
</body>
</html>