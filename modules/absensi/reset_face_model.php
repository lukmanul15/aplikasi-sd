<?php
require_once '../../config/database.php';
require_once '../../config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$siswa_id = isset($_GET['siswa_id']) ? $_GET['siswa_id'] : '';
$kelas = isset($_GET['kelas']) ? $_GET['kelas'] : '';
$success_message = '';
$error_message = '';

// Ambil detail siswa jika ada siswa_id
$siswa_detail = null;
if (!empty($siswa_id)) {
    $stmt = $pdo->prepare("SELECT id, nis, nama FROM siswa WHERE id = ?");
    $stmt->execute([$siswa_id]);
    $siswa_detail = $stmt->fetch();
}

// Proses reset model jika diminta
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['reset_model']) && !empty($_POST['siswa_id'])) {
    $reset_siswa_id = $_POST['siswa_id'];
    
    try {
        // Hapus semua descriptor untuk siswa ini
        $stmt = $pdo->prepare("DELETE FROM face_descriptors WHERE siswa_id = ?");
        $stmt->execute([$reset_siswa_id]);
        
        $count = $stmt->rowCount();
        $success_message = "Berhasil menghapus $count descriptor wajah untuk siswa ini.";
    } catch (PDOException $e) {
        $error_message = "Error: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Model Wajah - Aplikasi Guru SD</title>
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
                        <i class="fas fa-trash-alt" style="margin-right: 10px;"></i>Reset Model Wajah
                    </h1>
                    <p style="color: white; margin: 5px 0 0; font-size: 14px; opacity: 0.9;">
                        Hapus Semua Data Model Wajah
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

            <?php if ($siswa_detail): ?>
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-exclamation-triangle" style="color: #F44336;"></i> Reset Model Wajah</h3>
                    </div>
                    
                    <div style="text-align: center; margin-bottom: 20px;">
                        <i class="fas fa-trash-alt" style="font-size: 64px; color: #F44336; margin-bottom: 20px;"></i>
                        <h2>Anda akan menghapus semua data model wajah untuk:</h2>
                        <h3><?php echo htmlspecialchars($siswa_detail['nama']); ?> (<?php echo htmlspecialchars($siswa_detail['nis']); ?>)</h3>
                    </div>
                    
                    <div style="background: #ffebee; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                        <p style="color: #c62828; font-weight: bold; margin: 0;">PERHATIAN:</p>
                        <ul style="color: #c62828;">
                            <li>Tindakan ini akan menghapus SEMUA data model wajah untuk siswa ini</li>
                            <li>Data yang sudah dihapus TIDAK DAPAT dikembalikan</li>
                            <li>Anda harus melakukan pelatihan ulang setelah reset</li>
                        </ul>
                    </div>
                    
                    <form method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus semua data model wajah untuk siswa ini?');">
                        <input type="hidden" name="siswa_id" value="<?php echo $siswa_detail['id']; ?>">
                        
                        <div style="display: flex; justify-content: space-between; margin-top: 20px;">
                            <a href="face_training.php?siswa_id=<?php echo urlencode($siswa_id); ?>&kelas=<?php echo urlencode($kelas); ?>" class="btn btn-primary">
                                <i class="fas fa-arrow-left"></i> Batal
                            </a>
                            
                            <button type="submit" name="reset_model" class="btn btn-danger">
                                <i class="fas fa-trash-alt"></i> Reset Model Wajah
                            </button>
                        </div>
                    </form>
                </div>
            <?php else: ?>
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-exclamation-triangle"></i> Error</h3>
                    </div>
                    <div style="text-align: center; padding: 20px;">
                        <p>Silakan pilih siswa terlebih dahulu</p>
                        <a href="face_training.php?kelas=<?php echo urlencode($kelas); ?>" class="btn btn-primary">
                            <i class="fas fa-arrow-left"></i> Kembali ke Pelatihan
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>