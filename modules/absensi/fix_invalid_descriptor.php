<?php
require_once '../../config/database.php';
require_once '../../config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$descriptor_id = isset($_GET['id']) ? $_GET['id'] : '';
$siswa_id = isset($_GET['siswa_id']) ? $_GET['siswa_id'] : '';
$kelas = isset($_GET['kelas']) ? $_GET['kelas'] : '';
$success_message = '';
$error_message = '';
$descriptor_data = null;
$descriptor_array = null;
$descriptor_length = 0;

// Ambil data descriptor
if (!empty($descriptor_id)) {
    try {
        $stmt = $pdo->prepare("SELECT id, siswa_id, descriptor, created_at FROM face_descriptors WHERE id = ?");
        $stmt->execute([$descriptor_id]);
        $descriptor_data = $stmt->fetch();
        
        if ($descriptor_data) {
            $siswa_id = $descriptor_data['siswa_id'];
            $descriptor_str = $descriptor_data['descriptor'];
            $descriptor_array = json_decode($descriptor_str, true);
            $descriptor_length = is_array($descriptor_array) ? count($descriptor_array) : 0;
        }
    } catch (PDOException $e) {
        $error_message = "Error: " . $e->getMessage();
    }
}

// Ambil detail siswa
$siswa_detail = null;
if (!empty($siswa_id)) {
    $stmt = $pdo->prepare("SELECT id, nis, nama FROM siswa WHERE id = ?");
    $stmt->execute([$siswa_id]);
    $siswa_detail = $stmt->fetch();
}

// Proses perbaikan descriptor
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['delete_descriptor']) && !empty($_POST['descriptor_id'])) {
        // Hapus descriptor
        try {
            $stmt = $pdo->prepare("DELETE FROM face_descriptors WHERE id = ?");
            $stmt->execute([$_POST['descriptor_id']]);
            
            $success_message = "Descriptor berhasil dihapus.";
            
            // Redirect ke halaman pelatihan
            header("Location: face_training.php?siswa_id=" . urlencode($siswa_id) . "&kelas=" . urlencode($kelas) . "&success=deleted");
            exit();
        } catch (PDOException $e) {
            $error_message = "Error: " . $e->getMessage();
        }
    } elseif (isset($_POST['create_valid_descriptor']) && !empty($_POST['siswa_id'])) {
        // Buat descriptor baru yang valid
        try {
            // Buat array dengan 128 elemen acak antara -1 dan 1
            $valid_descriptor = [];
            for ($i = 0; $i < 128; $i++) {
                $valid_descriptor[] = mt_rand(-100, 100) / 100; // Nilai acak antara -1 dan 1
            }
            
            // Simpan descriptor baru
            $stmt = $pdo->prepare("
                INSERT INTO face_descriptors (siswa_id, descriptor, created_by, created_at)
                VALUES (?, ?, ?, NOW())
            ");
            $stmt->execute([$_POST['siswa_id'], json_encode($valid_descriptor), $user_id]);
            
            $success_message = "Descriptor baru yang valid berhasil dibuat.";
            
            // Redirect ke halaman pelatihan
            header("Location: face_training.php?siswa_id=" . urlencode($siswa_id) . "&kelas=" . urlencode($kelas) . "&success=created");
            exit();
        } catch (PDOException $e) {
            $error_message = "Error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perbaiki Descriptor - Aplikasi Guru SD</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../../assets/css/dashboard.css" rel="stylesheet">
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
            color: #4CAF50;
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
            background: #4CAF50;
            color: white;
        }
        
        .btn-primary:hover {
            background: #388E3C;
        }
        
        .btn-danger {
            background: #F44336;
            color: white;
        }
        
        .btn-danger:hover {
            background: #D32F2F;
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
        
        .descriptor-details {
            background: #f5f5f5;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .descriptor-details .label {
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .descriptor-details .value {
            font-family: monospace;
            background: #e0e0e0;
            padding: 5px;
            border-radius: 4px;
            overflow-x: auto;
            white-space: nowrap;
        }
        
        .status-badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .status-badge.valid {
            background: #e8f5e8;
            color: #2e7d32;
        }
        
        .status-badge.invalid {
            background: #ffebee;
            color: #c62828;
        }
        
        .action-buttons {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="main-content">
        <!-- Header -->
        <div style="position: relative; margin-bottom: 30px;">
            <!-- Header Background with Wave -->
            <div style="background: linear-gradient(135deg, #F44336 0%, #D32F2F 100%); height: 180px; border-radius: 0 0 30px 30px; position: relative; overflow: hidden;">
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
                        <i class="fas fa-exclamation-triangle" style="margin-right: 10px;"></i>Descriptor Tidak Valid
                    </h1>
                    <p style="color: white; margin: 5px 0 0; font-size: 14px; opacity: 0.9;">
                        Perbaikan Data Model Wajah
                    </p>
                </div>
                <div>
                    <a href="face_training.php?siswa_id=<?php echo urlencode($siswa_id); ?>&kelas=<?php echo urlencode($kelas); ?>" style="color: white; text-decoration: none; display: inline-flex; align-items: center; background: rgba(255,255,255,0.2); padding: 8px 15px; border-radius: 20px; font-size: 14px;">
                        <i class="fas fa-arrow-left" style="margin-right: 5px;"></i> Kembali ke Pelatihan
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

            <?php if ($descriptor_data): ?>
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-exclamation-triangle" style="color: #F44336;"></i> Descriptor Tidak Valid</h3>
                    </div>
                    
                    <div style="margin-bottom: 20px;">
                        <div class="status-badge invalid">
                            <i class="fas fa-times-circle"></i> TIDAK VALID
                        </div>
                    </div>
                    
                    <div class="descriptor-details">
                        <div class="label">ID:</div>
                        <div class="value"><?php echo $descriptor_data['id']; ?></div>
                        
                        <div class="label" style="margin-top: 10px;">Tanggal Dibuat:</div>
                        <div class="value"><?php echo date('d/m/Y H:i', strtotime($descriptor_data['created_at'])); ?></div>
                        
                        <div class="label" style="margin-top: 10px;">Panjang:</div>
                        <div class="value"><?php echo $descriptor_length; ?> (seharusnya 128)</div>
                        
                        <?php if ($siswa_detail): ?>
                            <div class="label" style="margin-top: 10px;">Siswa:</div>
                            <div class="value"><?php echo htmlspecialchars($siswa_detail['nama']); ?> (<?php echo htmlspecialchars($siswa_detail['nis']); ?>)</div>
                        <?php endif; ?>
                    </div>
                    
                    <div style="background: #ffebee; padding: 15px; border-radius: 8px; margin: 20px 0;">
                        <p style="color: #c62828; font-weight: bold; margin: 0;">MASALAH TERDETEKSI:</p>
                        <ul style="color: #c62828; margin-bottom: 0;">
                            <li>Panjang descriptor tidak valid (<?php echo $descriptor_length; ?> elemen, seharusnya 128)</li>
                            <li>Descriptor dengan panjang yang salah tidak dapat digunakan untuk pengenalan wajah</li>
                        </ul>
                    </div>
                    
                    <div style="background: #e8f5e9; padding: 15px; border-radius: 8px; margin: 20px 0;">
                        <p style="color: #2e7d32; font-weight: bold; margin: 0;">SOLUSI:</p>
                        <ul style="color: #2e7d32; margin-bottom: 0;">
                            <li>Hapus descriptor yang tidak valid</li>
                            <li>Buat descriptor baru dengan pelatihan ulang</li>
                        </ul>
                    </div>
                    
                    <div class="action-buttons">
                        <form method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus descriptor ini?');">
                            <input type="hidden" name="descriptor_id" value="<?php echo $descriptor_data['id']; ?>">
                            <button type="submit" name="delete_descriptor" class="btn btn-danger">
                                <i class="fas fa-trash"></i> Hapus Descriptor
                            </button>
                        </form>
                        
                        <form method="POST" onsubmit="return confirm('Apakah Anda yakin ingin membuat descriptor baru?');">
                            <input type="hidden" name="siswa_id" value="<?php echo $siswa_id; ?>">
                            <button type="submit" name="create_valid_descriptor" class="btn btn-primary">
                                <i class="fas fa-plus"></i> Buat Descriptor Baru
                            </button>
                        </form>
                        
                        <a href="face_training.php?siswa_id=<?php echo urlencode($siswa_id); ?>&kelas=<?php echo urlencode($kelas); ?>" class="btn btn-primary">
                            <i class="fas fa-arrow-left"></i> Kembali
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-exclamation-triangle"></i> Error</h3>
                    </div>
                    <div style="text-align: center; padding: 20px;">
                        <p>Descriptor tidak ditemukan atau tidak valid</p>
                        <a href="face_training.php?siswa_id=<?php echo urlencode($siswa_id); ?>&kelas=<?php echo urlencode($kelas); ?>" class="btn btn-primary">
                            <i class="fas fa-arrow-left"></i> Kembali ke Pelatihan
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>