<?php
require_once '../../config/database.php';
require_once '../../config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$kelas = isset($_GET['kelas']) ? $_GET['kelas'] : '';
$success_message = '';
$error_message = '';

// Redirect jika tidak ada kelas yang dipilih
if (empty($kelas)) {
    header('Location: ../../pilih_kelas_absensi.php');
    exit();
}

// Ambil daftar siswa berdasarkan kelas
$siswa_list = [];
if (!empty($kelas)) {
    $stmt = $pdo->prepare("SELECT id, nis, nama FROM siswa WHERE kelas = ? AND status = 'aktif' ORDER BY nama");
    $stmt->execute([$kelas]);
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

// Proses pelatihan model
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['train_model'])) {
    // Simulasi pelatihan model
    sleep(2); // Simulasi proses yang membutuhkan waktu
    
    // Update status pelatihan di database
    $stmt = $pdo->prepare("
        INSERT INTO face_model_training (kelas, status, created_by, created_at)
        VALUES (?, 'completed', ?, NOW())
        ON DUPLICATE KEY UPDATE status = 'completed', updated_at = NOW()
    ");
    $stmt->execute([$kelas, $user_id]);
    
    $success_message = "Model pengenalan wajah untuk kelas {$kelas} berhasil dilatih!";
}

// Cek status pelatihan model
$model_trained = false;
$stmt = $pdo->prepare("SELECT id FROM face_model_training WHERE kelas = ? AND status = 'completed'");
$stmt->execute([$kelas]);
if ($stmt->rowCount() > 0) {
    $model_trained = true;
}

// Hitung jumlah foto per siswa
$foto_count = [];
foreach ($siswa_list as $siswa) {
    $upload_dir = "../../uploads/faces/{$siswa['nis']}/";
    $existing_files = glob($upload_dir . "*.{jpg,jpeg,png}", GLOB_BRACE);
    $foto_count[$siswa['id']] = count($existing_files);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pelatihan Model Pengenalan Wajah - SD AL-BIRU</title>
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
        
        .photo-count {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
            background: #e3f2fd;
            color: #1565c0;
        }
        
        .steps {
            counter-reset: step;
            margin: 30px 0;
        }
        
        .step {
            position: relative;
            padding-left: 50px;
            margin-bottom: 20px;
        }
        
        .step:before {
            counter-increment: step;
            content: counter(step);
            position: absolute;
            left: 0;
            top: 0;
            width: 35px;
            height: 35px;
            background: #673AB7;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }
        
        .step h4 {
            margin-top: 0;
            margin-bottom: 10px;
            color: #333;
        }
        
        .step p {
            margin-top: 0;
            color: #666;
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
                        <i class="fas fa-brain" style="margin-right: 10px;"></i>Pelatihan Model Pengenalan Wajah
                    </h1>
                    <p style="color: white; margin: 5px 0 0; font-size: 14px; opacity: 0.9;">
                        Kelas <?php echo htmlspecialchars($kelas); ?> - SD AL-BIRU
                    </p>
                </div>
            </div>
        </div>

        <div class="container">
            <a href="../../absensi.php?kelas=<?php echo urlencode($kelas); ?>" class="back-btn">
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
                    <h3><i class="fas fa-info-circle"></i> Status Model</h3>
                </div>
                <div>
                    <p>Status model pengenalan wajah untuk kelas <?php echo htmlspecialchars($kelas); ?>:</p>
                    <?php if ($model_trained): ?>
                        <div class="model-status trained">
                            <i class="fas fa-check-circle"></i> Model sudah dilatih dan siap digunakan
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
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Petunjuk -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-info-circle"></i> Petunjuk Pelatihan Model</h3>
                </div>
                <div class="steps">
                    <div class="step">
                        <h4>Upload Foto Wajah</h4>
                        <p>Upload minimal 5 foto wajah untuk setiap siswa. Pastikan foto diambil dengan pencahayaan yang baik dan wajah terlihat jelas.</p>
                    </div>
                    <div class="step">
                        <h4>Latih Model</h4>
                        <p>Setelah semua foto diupload, klik tombol "Latih Model" untuk memulai proses pelatihan.</p>
                    </div>
                    <div class="step">
                        <h4>Gunakan Fitur Absensi Kamera</h4>
                        <p>Setelah model dilatih, Anda dapat menggunakan fitur Absensi Kamera untuk mengenali wajah siswa secara otomatis.</p>
                    </div>
                </div>
            </div>
            
            <!-- Upload Foto -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-camera"></i> Upload Foto Wajah</h3>
                </div>
                
                <?php if (empty($siswa_list)): ?>
                    <div style="text-align: center; padding: 20px;">
                        <i class="fas fa-info-circle" style="font-size: 48px; color: #ccc; margin-bottom: 10px;"></i>
                        <p>Tidak ada siswa di kelas ini</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>NIS</th>
                                    <th>Nama Siswa</th>
                                    <th>Jumlah Foto</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 1; ?>
                                <?php foreach ($siswa_list as $siswa): ?>
                                    <tr>
                                        <td><?php echo $no++; ?></td>
                                        <td><?php echo htmlspecialchars($siswa['nis']); ?></td>
                                        <td><?php echo htmlspecialchars($siswa['nama']); ?></td>
                                        <td>
                                            <span class="photo-count">
                                                <?php echo isset($foto_count[$siswa['id']]) ? $foto_count[$siswa['id']] : 0; ?> foto
                                            </span>
                                        </td>
                                        <td>
                                            <form method="POST" enctype="multipart/form-data" style="display: flex; gap: 10px; align-items: center;">
                                                <input type="hidden" name="siswa_id" value="<?php echo $siswa['id']; ?>">
                                                <input type="file" name="foto" accept="image/jpeg, image/png" required>
                                                <button type="submit" name="submit_foto" class="btn btn-primary">
                                                    <i class="fas fa-upload"></i> Upload
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>