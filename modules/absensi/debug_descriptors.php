<?php
require_once '../../config/database.php';
require_once '../../config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

$siswa_id = isset($_GET['siswa_id']) ? $_GET['siswa_id'] : '';
$debug_info = [];

// Ambil detail siswa jika ada siswa_id
$siswa_detail = null;
if (!empty($siswa_id)) {
    $stmt = $pdo->prepare("SELECT id, nis, nama FROM siswa WHERE id = ?");
    $stmt->execute([$siswa_id]);
    $siswa_detail = $stmt->fetch();
}

// Ambil deskriptor wajah yang sudah ada
$face_descriptors = [];
if (!empty($siswa_id)) {
    $stmt = $pdo->prepare("
        SELECT id, descriptor, created_at 
        FROM face_descriptors 
        WHERE siswa_id = ? 
        ORDER BY created_at DESC
    ");
    $stmt->execute([$siswa_id]);
    $face_descriptors = $stmt->fetchAll();
}

// Proses perbaikan descriptor jika diminta
if (isset($_POST['fix_descriptor']) && !empty($_POST['descriptor_id'])) {
    $descriptor_id = $_POST['descriptor_id'];
    
    try {
        // Ambil descriptor yang akan diperbaiki
        $stmt = $pdo->prepare("SELECT descriptor FROM face_descriptors WHERE id = ?");
        $stmt->execute([$descriptor_id]);
        $descriptor_data = $stmt->fetch();
        
        if ($descriptor_data) {
            $descriptor_str = $descriptor_data['descriptor'];
            $descriptor_array = json_decode($descriptor_str, true);
            
            // Pastikan panjang descriptor adalah 128
            if (is_array($descriptor_array)) {
                if (count($descriptor_array) !== 128) {
                    // Jika panjang tidak 128, hapus descriptor
                    $stmt = $pdo->prepare("DELETE FROM face_descriptors WHERE id = ?");
                    $stmt->execute([$descriptor_id]);
                    $debug_info[] = "Descriptor dengan ID $descriptor_id dihapus karena panjang tidak valid (" . count($descriptor_array) . ")";
                } else {
                    // Validasi nilai dalam descriptor
                    $valid = true;
                    foreach ($descriptor_array as $value) {
                        if (!is_numeric($value)) {
                            $valid = false;
                            break;
                        }
                    }
                    
                    if (!$valid) {
                        // Jika ada nilai yang tidak valid, hapus descriptor
                        $stmt = $pdo->prepare("DELETE FROM face_descriptors WHERE id = ?");
                        $stmt->execute([$descriptor_id]);
                        $debug_info[] = "Descriptor dengan ID $descriptor_id dihapus karena berisi nilai yang tidak valid";
                    } else {
                        $debug_info[] = "Descriptor dengan ID $descriptor_id valid dan tidak perlu diperbaiki";
                    }
                }
            } else {
                // Jika bukan array, hapus descriptor
                $stmt = $pdo->prepare("DELETE FROM face_descriptors WHERE id = ?");
                $stmt->execute([$descriptor_id]);
                $debug_info[] = "Descriptor dengan ID $descriptor_id dihapus karena format tidak valid";
            }
        }
    } catch (Exception $e) {
        $debug_info[] = "Error: " . $e->getMessage();
    }
    
    // Refresh data
    $stmt = $pdo->prepare("
        SELECT id, descriptor, created_at 
        FROM face_descriptors 
        WHERE siswa_id = ? 
        ORDER BY created_at DESC
    ");
    $stmt->execute([$siswa_id]);
    $face_descriptors = $stmt->fetchAll();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Debug Descriptor - Aplikasi Guru SD</title>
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
        
        .descriptor-list {
            margin-top: 20px;
        }
        
        .descriptor-item {
            background: #f9f9f9;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
        }
        
        .descriptor-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .descriptor-header .date {
            font-size: 14px;
            color: #666;
        }
        
        .descriptor-content {
            max-height: 200px;
            overflow-y: auto;
            background: #f0f0f0;
            padding: 10px;
            border-radius: 5px;
            font-family: monospace;
            font-size: 12px;
            margin-bottom: 10px;
        }
        
        .descriptor-actions {
            display: flex;
            gap: 10px;
        }
        
        .debug-info {
            background: #e8f5e9;
            border-left: 4px solid #4caf50;
            padding: 10px 15px;
            margin-bottom: 15px;
            border-radius: 4px;
        }
        
        .debug-info.error {
            background: #ffebee;
            border-left-color: #f44336;
        }
    </style>
</head>
<body>
    <div class="main-content">
        <!-- Header -->
        <div style="position: relative; margin-bottom: 30px;">
            <!-- Header Background with Wave -->
            <div style="background: linear-gradient(135deg, #4CAF50 0%, #388E3C 100%); height: 180px; border-radius: 0 0 30px 30px; position: relative; overflow: hidden;">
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
                        <i class="fas fa-bug" style="margin-right: 10px;"></i>Debug Descriptor
                    </h1>
                    <p style="color: white; margin: 5px 0 0; font-size: 14px; opacity: 0.9;">
                        Perbaikan Data Model Wajah
                    </p>
                </div>
                <div>
                    <a href="face_training.php?siswa_id=<?php echo urlencode($siswa_id); ?>&kelas=<?php echo isset($_GET['kelas']) ? urlencode($_GET['kelas']) : ''; ?>" style="color: white; text-decoration: none; display: inline-flex; align-items: center; background: rgba(255,255,255,0.2); padding: 8px 15px; border-radius: 20px; font-size: 14px;">
                        <i class="fas fa-arrow-left" style="margin-right: 5px;"></i> Kembali ke Pelatihan
                    </a>
                </div>
            </div>
        </div>

        <div class="container">
            <?php if (!empty($debug_info)): ?>
                <?php foreach ($debug_info as $info): ?>
                    <div class="debug-info <?php echo strpos($info, 'Error') !== false ? 'error' : ''; ?>">
                        <i class="<?php echo strpos($info, 'Error') !== false ? 'fas fa-exclamation-triangle' : 'fas fa-info-circle'; ?>"></i>
                        <?php echo $info; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <?php if ($siswa_detail): ?>
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-user"></i> Informasi Siswa</h3>
                    </div>
                    <div>
                        <p><strong>Nama:</strong> <?php echo htmlspecialchars($siswa_detail['nama']); ?></p>
                        <p><strong>NIS:</strong> <?php echo htmlspecialchars($siswa_detail['nis']); ?></p>
                        <p><strong>ID:</strong> <?php echo htmlspecialchars($siswa_detail['id']); ?></p>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-list"></i> Deskriptor Wajah (<?php echo count($face_descriptors); ?>)</h3>
                    </div>
                    
                    <?php if (empty($face_descriptors)): ?>
                        <div style="text-align: center; padding: 20px;">
                            <i class="fas fa-info-circle" style="font-size: 48px; color: #ccc; margin-bottom: 10px;"></i>
                            <p>Belum ada deskriptor wajah untuk siswa ini</p>
                        </div>
                    <?php else: ?>
                        <div class="descriptor-list">
                            <?php foreach ($face_descriptors as $index => $descriptor): ?>
                                <?php 
                                $descriptor_array = json_decode($descriptor['descriptor'], true);
                                $is_valid = is_array($descriptor_array) && count($descriptor_array) === 128;
                                ?>
                                <div class="descriptor-item">
                                    <div class="descriptor-header">
                                        <div>
                                            <strong>Deskriptor #<?php echo $index + 1; ?></strong>
                                            <span class="date"><?php echo date('d/m/Y H:i', strtotime($descriptor['created_at'])); ?></span>
                                        </div>
                                        <div>
                                            <span style="color: <?php echo $is_valid ? '#4CAF50' : '#F44336'; ?>; font-weight: bold;">
                                                <?php echo $is_valid ? 'VALID' : 'TIDAK VALID'; ?>
                                            </span>
                                        </div>
                                    </div>
                                    
                                    <div class="descriptor-content">
                                        <?php if ($is_valid): ?>
                                            <div>Panjang: <?php echo count($descriptor_array); ?></div>
                                            <div>Nilai pertama: <?php echo $descriptor_array[0]; ?></div>
                                            <div>Nilai terakhir: <?php echo $descriptor_array[127]; ?></div>
                                        <?php else: ?>
                                            <div>Format tidak valid atau panjang tidak sesuai</div>
                                            <?php if (is_array($descriptor_array)): ?>
                                                <div>Panjang: <?php echo count($descriptor_array); ?> (seharusnya 128)</div>
                                            <?php else: ?>
                                                <div>Bukan array yang valid</div>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="descriptor-actions">
                                        <form method="POST">
                                            <input type="hidden" name="descriptor_id" value="<?php echo $descriptor['id']; ?>">
                                            <button type="submit" name="fix_descriptor" class="btn btn-primary">
                                                <i class="fas fa-wrench"></i> Perbaiki
                                            </button>
                                        </form>
                                        
                                        <form method="POST" action="face_training.php">
                                            <input type="hidden" name="delete_descriptor" value="<?php echo $descriptor['id']; ?>">
                                            <input type="hidden" name="siswa_id" value="<?php echo $siswa_id; ?>">
                                            <input type="hidden" name="kelas" value="<?php echo isset($_GET['kelas']) ? $_GET['kelas'] : ''; ?>">
                                            <button type="submit" class="btn btn-danger">
                                                <i class="fas fa-trash"></i> Hapus
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-tools"></i> Tindakan</h3>
                    </div>
                    
                    <div style="display: flex; gap: 15px;">
                        <a href="face_training.php?siswa_id=<?php echo urlencode($siswa_id); ?>&kelas=<?php echo isset($_GET['kelas']) ? urlencode($_GET['kelas']) : ''; ?>" class="btn btn-primary">
                            <i class="fas fa-arrow-left"></i> Kembali ke Pelatihan
                        </a>
                        
                        <a href="fix_descriptors.php" class="btn btn-primary">
                            <i class="fas fa-tools"></i> Perbaiki Semua Descriptor
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-exclamation-triangle"></i> Error</h3>
                    </div>
                    <div style="text-align: center; padding: 20px;">
                        <p>Silakan pilih siswa terlebih dahulu</p>
                        <a href="face_training.php" class="btn btn-primary">
                            <i class="fas fa-arrow-left"></i> Kembali ke Pelatihan
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>