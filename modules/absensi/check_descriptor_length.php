<?php
require_once '../../config/database.php';
require_once '../../config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

$siswa_id = isset($_GET['siswa_id']) ? $_GET['siswa_id'] : '';
$kelas = isset($_GET['kelas']) ? $_GET['kelas'] : '';
$descriptor_id = isset($_GET['id']) ? $_GET['id'] : '';

// Ambil detail siswa
$siswa_detail = null;
if (!empty($siswa_id)) {
    $stmt = $pdo->prepare("SELECT id, nis, nama FROM siswa WHERE id = ?");
    $stmt->execute([$siswa_id]);
    $siswa_detail = $stmt->fetch();
}

// Ambil descriptor wajah
$descriptor_data = null;
$descriptor_array = null;
$descriptor_length = 0;

if (!empty($descriptor_id)) {
    $stmt = $pdo->prepare("SELECT id, descriptor, created_at FROM face_descriptors WHERE id = ?");
    $stmt->execute([$descriptor_id]);
    $descriptor_data = $stmt->fetch();
    
    if ($descriptor_data) {
        $descriptor_str = $descriptor_data['descriptor'];
        $descriptor_array = json_decode($descriptor_str, true);
        $descriptor_length = is_array($descriptor_array) ? count($descriptor_array) : 0;
    }
}

// Ambil semua descriptor untuk siswa ini
$all_descriptors = [];
if (!empty($siswa_id)) {
    $stmt = $pdo->prepare("SELECT id, descriptor, created_at FROM face_descriptors WHERE siswa_id = ? ORDER BY created_at DESC");
    $stmt->execute([$siswa_id]);
    $all_descriptors = $stmt->fetchAll();
}

// Hitung statistik descriptor
$stats = [
    'total' => count($all_descriptors),
    'valid' => 0,
    'invalid' => 0,
    'lengths' => []
];

foreach ($all_descriptors as $desc) {
    $desc_array = json_decode($desc['descriptor'], true);
    $length = is_array($desc_array) ? count($desc_array) : 0;
    
    if ($length === 128) {
        $stats['valid']++;
    } else {
        $stats['invalid']++;
    }
    
    if (!isset($stats['lengths'][$length])) {
        $stats['lengths'][$length] = 0;
    }
    $stats['lengths'][$length]++;
}

// Urutkan panjang descriptor
ksort($stats['lengths']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cek Panjang Descriptor - Aplikasi Guru SD</title>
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
        
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .stat-card {
            background: #f5f5f5;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
        }
        
        .stat-card .value {
            font-size: 24px;
            font-weight: bold;
            margin: 10px 0;
        }
        
        .stat-card .label {
            color: #666;
            font-size: 14px;
        }
        
        .stat-card.valid {
            background: #e8f5e9;
        }
        
        .stat-card.valid .value {
            color: #2e7d32;
        }
        
        .stat-card.invalid {
            background: #ffebee;
        }
        
        .stat-card.invalid .value {
            color: #c62828;
        }
        
        .length-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        .length-table th, .length-table td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        
        .length-table th {
            background: #f5f5f5;
            font-weight: bold;
        }
        
        .length-bar {
            height: 20px;
            background: #4CAF50;
            border-radius: 3px;
        }
        
        .length-bar.invalid {
            background: #F44336;
        }
    </style>
</head>
<body>
    <div class="main-content">
        <!-- Header -->
        <div style="position: relative; margin-bottom: 30px;">
            <!-- Header Background with Wave -->
            <div style="background: linear-gradient(135deg, #2196F3 0%, #0d47a1 100%); height: 180px; border-radius: 0 0 30px 30px; position: relative; overflow: hidden;">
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
                        <i class="fas fa-ruler" style="margin-right: 10px;"></i>Cek Panjang Descriptor
                    </h1>
                    <p style="color: white; margin: 5px 0 0; font-size: 14px; opacity: 0.9;">
                        Analisis Panjang Descriptor Wajah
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
            <?php if ($siswa_detail): ?>
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-user"></i> <?php echo htmlspecialchars($siswa_detail['nama']); ?> (<?php echo htmlspecialchars($siswa_detail['nis']); ?>)</h3>
                    </div>
                    
                    <div class="stats-container">
                        <div class="stat-card">
                            <div class="label">Total Descriptor</div>
                            <div class="value"><?php echo $stats['total']; ?></div>
                        </div>
                        
                        <div class="stat-card valid">
                            <div class="label">Descriptor Valid (128)</div>
                            <div class="value"><?php echo $stats['valid']; ?></div>
                        </div>
                        
                        <div class="stat-card invalid">
                            <div class="label">Descriptor Tidak Valid</div>
                            <div class="value"><?php echo $stats['invalid']; ?></div>
                        </div>
                    </div>
                    
                    <?php if ($stats['total'] > 0): ?>
                        <h4>Distribusi Panjang Descriptor:</h4>
                        <table class="length-table">
                            <tr>
                                <th>Panjang</th>
                                <th>Jumlah</th>
                                <th>Status</th>
                                <th>Distribusi</th>
                            </tr>
                            <?php foreach ($stats['lengths'] as $length => $count): ?>
                                <tr>
                                    <td><?php echo $length; ?></td>
                                    <td><?php echo $count; ?></td>
                                    <td>
                                        <?php if ($length === 128): ?>
                                            <span style="color: #4CAF50; font-weight: bold;">VALID</span>
                                        <?php else: ?>
                                            <span style="color: #F44336; font-weight: bold;">TIDAK VALID</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="width: 40%;">
                                        <div class="length-bar <?php echo $length !== 128 ? 'invalid' : ''; ?>" style="width: <?php echo min(100, ($count / $stats['total']) * 100); ?>%;"></div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </table>
                    <?php endif; ?>
                    
                    <div style="margin-top: 20px;">
                        <h4>Kesimpulan:</h4>
                        <?php if ($stats['invalid'] > 0): ?>
                            <div style="background: #ffebee; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                                <p style="color: #c62828; font-weight: bold; margin-top: 0;">
                                    <i class="fas fa-exclamation-triangle"></i> Ditemukan <?php echo $stats['invalid']; ?> descriptor tidak valid!
                                </p>
                                <p style="margin-bottom: 0;">
                                    Descriptor wajah harus memiliki panjang 128 untuk berfungsi dengan benar. Descriptor dengan panjang lain tidak dapat digunakan untuk pengenalan wajah.
                                </p>
                            </div>
                            
                            <div style="background: #e8f5e9; padding: 15px; border-radius: 5px;">
                                <p style="color: #2e7d32; font-weight: bold; margin-top: 0;">
                                    <i class="fas fa-lightbulb"></i> Rekomendasi:
                                </p>
                                <ol style="margin-bottom: 0;">
                                    <li>Hapus semua descriptor yang tidak valid</li>
                                    <li>Lakukan pelatihan ulang dengan memastikan setiap descriptor memiliki panjang 128</li>
                                    <li>Pastikan pencahayaan baik saat melakukan pelatihan</li>
                                </ol>
                            </div>
                        <?php else: ?>
                            <div style="background: #e8f5e9; padding: 15px; border-radius: 5px;">
                                <p style="color: #2e7d32; font-weight: bold; margin: 0;">
                                    <i class="fas fa-check-circle"></i> Semua descriptor memiliki panjang yang valid (128)!
                                </p>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div style="display: flex; gap: 10px; margin-top: 20px;">
                        <a href="face_training.php?siswa_id=<?php echo urlencode($siswa_id); ?>&kelas=<?php echo urlencode($kelas); ?>" class="btn btn-primary">
                            <i class="fas fa-arrow-left"></i> Kembali ke Pelatihan
                        </a>
                        
                        <a href="reset_face_model.php?siswa_id=<?php echo urlencode($siswa_id); ?>&kelas=<?php echo urlencode($kelas); ?>" class="btn btn-danger">
                            <i class="fas fa-trash"></i> Reset Model
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-exclamation-triangle"></i> Error</h3>
                    </div>
                    <div style="text-align: center; padding: 20px;">
                        <p>Siswa tidak ditemukan</p>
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