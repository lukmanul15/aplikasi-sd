<?php
require_once '../../config/database.php';
require_once '../../config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$filter_kelas = isset($_GET['kelas']) ? $_GET['kelas'] : '';

// Redirect jika tidak ada kelas yang dipilih
if (empty($filter_kelas)) {
    header('Location: ../../pilih_kelas_wellness.php');
    exit();
}

// Ambil daftar siswa berdasarkan kelas
$siswa_list = [];
if (!empty($filter_kelas)) {
    $stmt = $pdo->prepare("SELECT id, nis, nama FROM siswa WHERE kelas = ? AND status = 'aktif' ORDER BY nama");
    $stmt->execute([$filter_kelas]);
    $siswa_list = $stmt->fetchAll();
}

// Proses form jika disubmit
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_emosi'])) {
    $tanggal = $_POST['tanggal'] ?? date('Y-m-d');
    $siswa_id = $_POST['siswa_id'] ?? 0;
    $emosi = $_POST['emosi'] ?? 'netral';
    $catatan = $_POST['catatan'] ?? '';
    
    if (empty($siswa_id)) {
        $error_message = 'Pilih siswa terlebih dahulu';
    } else {
        try {
            // Cek apakah sudah ada data emosi untuk siswa pada tanggal tersebut
            $stmt = $pdo->prepare("SELECT id FROM siswa_emosi WHERE siswa_id = ? AND tanggal = ?");
            $stmt->execute([$siswa_id, $tanggal]);
            $existing = $stmt->fetch();
            
            if ($existing) {
                // Update data yang sudah ada
                $stmt = $pdo->prepare("
                    UPDATE siswa_emosi 
                    SET emosi = ?, catatan = ?, created_by = ? 
                    WHERE id = ?
                ");
                $stmt->execute([$emosi, $catatan, $user_id, $existing['id']]);
            } else {
                // Insert data baru
                $stmt = $pdo->prepare("
                    INSERT INTO siswa_emosi (siswa_id, tanggal, emosi, catatan, created_by)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([$siswa_id, $tanggal, $emosi, $catatan, $user_id]);
            }
            
            $success_message = 'Data emosi berhasil disimpan';
        } catch (PDOException $e) {
            $error_message = 'Gagal menyimpan data: ' . $e->getMessage();
        }
    }
}

// Ambil data emosi terbaru untuk setiap siswa
$emosi_data = [];
foreach ($siswa_list as $siswa) {
    $stmt = $pdo->prepare("
        SELECT emosi, catatan, tanggal
        FROM siswa_emosi
        WHERE siswa_id = ?
        ORDER BY tanggal DESC
        LIMIT 1
    ");
    $stmt->execute([$siswa['id']]);
    $emosi = $stmt->fetch();
    
    $emosi_data[$siswa['id']] = [
        'siswa' => $siswa,
        'emosi' => $emosi ?: [
            'emosi' => 'netral',
            'catatan' => '',
            'tanggal' => date('Y-m-d')
        ]
    ];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catat Emosi Siswa - AI Wellness Tracker</title>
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
            color: #9C27B0;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }
        
        .form-control {
            width: 100%;
            padding: 10px 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
        }
        
        .form-control:focus {
            border-color: #9C27B0;
            outline: none;
            box-shadow: 0 0 0 2px rgba(156, 39, 176, 0.2);
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .btn-primary {
            background: #9C27B0;
            color: white;
        }
        
        .btn-primary:hover {
            background: #7B1FA2;
        }
        
        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background: #e8f5e9;
            color: #2e7d32;
            border: 1px solid #4caf50;
        }
        
        .alert-danger {
            background: #ffebee;
            color: #c62828;
            border: 1px solid #f44336;
        }
        
        .emosi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .emosi-option {
            display: none;
        }
        
        .emosi-label {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 15px;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
            border: 2px solid #f0f0f0;
        }
        
        .emosi-label:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .emosi-icon {
            font-size: 32px;
            margin-bottom: 10px;
        }
        
        .emosi-text {
            font-size: 14px;
            font-weight: 600;
        }
        
        .emosi-option:checked + .emosi-label {
            border-color: #9C27B0;
            background: rgba(156, 39, 176, 0.05);
        }
        
        .emosi-option:checked + .emosi-label .emosi-icon,
        .emosi-option:checked + .emosi-label .emosi-text {
            color: #9C27B0;
        }
        
        .emosi-senang .emosi-icon {
            color: #4CAF50;
        }
        
        .emosi-netral .emosi-icon {
            color: #2196F3;
        }
        
        .emosi-sedih .emosi-icon {
            color: #FF9800;
        }
        
        .emosi-marah .emosi-icon {
            color: #F44336;
        }
        
        .emosi-takut .emosi-icon {
            color: #FF9800;
        }
        
        .emosi-cemas .emosi-icon {
            color: #FF9800;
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
        
        .badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .badge.senang {
            background: #e8f5e9;
            color: #2e7d32;
        }
        
        .badge.netral {
            background: #e3f2fd;
            color: #1565c0;
        }
        
        .badge.sedih, .badge.takut, .badge.cemas {
            background: #fff8e1;
            color: #f57f17;
        }
        
        .badge.marah {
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
            <div style="background: linear-gradient(135deg, #9C27B0 0%, #673AB7 100%); height: 180px; border-radius: 0 0 30px 30px; position: relative; overflow: hidden;">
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
                        <i class="fas fa-heart" style="margin-right: 10px;"></i>AI Wellness Tracker
                    </h1>
                    <p style="color: white; margin: 5px 0 0; font-size: 14px; opacity: 0.9;">
                        Catat Emosi Siswa - Kelas <?php echo htmlspecialchars($filter_kelas); ?>
                    </p>
                </div>
                <div>
                    <a href="index.php?kelas=<?php echo urlencode($filter_kelas); ?>" style="color: white; text-decoration: none; display: inline-flex; align-items: center; background: rgba(255,255,255,0.2); padding: 8px 15px; border-radius: 20px; font-size: 14px;">
                        <i class="fas fa-arrow-left" style="margin-right: 5px;"></i> Kembali
                    </a>
                </div>
            </div>
        </div>

        <div class="container">
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-smile"></i> Catat Emosi Siswa</h3>
                </div>
                
                <?php if (!empty($success_message)): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($error_message)): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
                    </div>
                <?php endif; ?>
                
                <form method="post" action="">
                    <div class="form-group">
                        <label for="tanggal">Tanggal</label>
                        <input type="date" id="tanggal" name="tanggal" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="siswa_id">Pilih Siswa</label>
                        <select id="siswa_id" name="siswa_id" class="form-control" required>
                            <option value="">-- Pilih Siswa --</option>
                            <?php foreach ($siswa_list as $siswa): ?>
                                <option value="<?php echo $siswa['id']; ?>"><?php echo htmlspecialchars($siswa['nama']); ?> (<?php echo htmlspecialchars($siswa['nis']); ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Pilih Emosi</label>
                        <div class="emosi-grid">
                            <div>
                                <input type="radio" id="emosi-senang" name="emosi" value="senang" class="emosi-option" checked>
                                <label for="emosi-senang" class="emosi-label emosi-senang">
                                    <div class="emosi-icon"><i class="fas fa-smile"></i></div>
                                    <div class="emosi-text">Senang</div>
                                </label>
                            </div>
                            
                            <div>
                                <input type="radio" id="emosi-netral" name="emosi" value="netral" class="emosi-option">
                                <label for="emosi-netral" class="emosi-label emosi-netral">
                                    <div class="emosi-icon"><i class="fas fa-meh"></i></div>
                                    <div class="emosi-text">Netral</div>
                                </label>
                            </div>
                            
                            <div>
                                <input type="radio" id="emosi-sedih" name="emosi" value="sedih" class="emosi-option">
                                <label for="emosi-sedih" class="emosi-label emosi-sedih">
                                    <div class="emosi-icon"><i class="fas fa-frown"></i></div>
                                    <div class="emosi-text">Sedih</div>
                                </label>
                            </div>
                            
                            <div>
                                <input type="radio" id="emosi-marah" name="emosi" value="marah" class="emosi-option">
                                <label for="emosi-marah" class="emosi-label emosi-marah">
                                    <div class="emosi-icon"><i class="fas fa-angry"></i></div>
                                    <div class="emosi-text">Marah</div>
                                </label>
                            </div>
                            
                            <div>
                                <input type="radio" id="emosi-takut" name="emosi" value="takut" class="emosi-option">
                                <label for="emosi-takut" class="emosi-label emosi-takut">
                                    <div class="emosi-icon"><i class="fas fa-grimace"></i></div>
                                    <div class="emosi-text">Takut</div>
                                </label>
                            </div>
                            
                            <div>
                                <input type="radio" id="emosi-cemas" name="emosi" value="cemas" class="emosi-option">
                                <label for="emosi-cemas" class="emosi-label emosi-cemas">
                                    <div class="emosi-icon"><i class="fas fa-tired"></i></div>
                                    <div class="emosi-text">Cemas</div>
                                </label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="catatan">Catatan</label>
                        <textarea id="catatan" name="catatan" class="form-control" rows="3" placeholder="Tambahkan catatan tentang emosi siswa..."></textarea>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" name="submit_emosi" class="btn btn-primary">
                            <i class="fas fa-save"></i> Simpan
                        </button>
                    </div>
                </form>
                
                <hr style="margin: 30px 0;">
                
                <h4 style="margin-bottom: 20px;">Data Emosi Terbaru</h4>
                
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Nama Siswa</th>
                                <th>NIS</th>
                                <th>Emosi</th>
                                <th>Tanggal</th>
                                <th>Catatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($emosi_data as $data): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($data['siswa']['nama']); ?></td>
                                    <td><?php echo htmlspecialchars($data['siswa']['nis']); ?></td>
                                    <td>
                                        <span class="badge <?php echo $data['emosi']['emosi']; ?>">
                                            <?php echo ucfirst($data['emosi']['emosi']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('d/m/Y', strtotime($data['emosi']['tanggal'])); ?></td>
                                    <td><?php echo htmlspecialchars($data['emosi']['catatan']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Bottom Navigation -->
    <nav class="bottom-nav">
        <a href="../../index.php" class="nav-item">
            <i class="fas fa-home"></i>
            <span>Home</span>
        </a>
        <a href="../../absen.php" class="nav-item">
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
            color: #9C27B0;
            background: rgba(156, 39, 176, 0.1);
            border-radius: 12px;
            transform: scale(1.05);
        }
        
        .nav-item.active i {
            color: #9C27B0;
            filter: drop-shadow(0 2px 4px rgba(156, 39, 176, 0.3));
        }
        
        .nav-item i {
            font-size: 20px;
            margin-bottom: 4px;
        }
        
        .nav-item:hover:not(.active) {
            color: #BA68C8;
        }
    </style>
</body>
</html>