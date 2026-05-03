<?php
require_once '../../config/database.php';
require_once '../../config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$current_page = 'nilai';
$success_message = '';
$error_message = '';
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'upload';

// Cek apakah tabel bank_soal sudah ada
$table_exists = false;
try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'bank_soal'");
    $table_exists = $stmt->rowCount() > 0;
} catch (PDOException $e) {
    // Tabel tidak ada
}

// Jika tabel belum ada, buat tabel
if (!$table_exists) {
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS bank_soal (
                id INT(11) NOT NULL AUTO_INCREMENT,
                judul VARCHAR(255) NOT NULL,
                kelas VARCHAR(10) NOT NULL,
                mata_pelajaran VARCHAR(50) NOT NULL,
                jenis_ujian VARCHAR(20) NOT NULL,
                semester VARCHAR(10) NOT NULL,
                tahun_ajaran VARCHAR(20) NOT NULL,
                file_path VARCHAR(255) NOT NULL,
                file_type VARCHAR(50) NOT NULL,
                keterangan TEXT,
                created_by INT(11) NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id)
            )
        ");
        $table_exists = true;
    } catch (PDOException $e) {
        $error_message = "Error membuat tabel: " . $e->getMessage();
    }
}

// Proses upload soal
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_soal'])) {
    $judul = $_POST['judul'];
    $kelas = $_POST['kelas'];
    $mata_pelajaran = $_POST['mata_pelajaran'];
    $jenis_ujian = $_POST['jenis_ujian'];
    $semester = $_POST['semester'];
    $tahun_ajaran = $_POST['tahun_ajaran'];
    $keterangan = $_POST['keterangan'];
    
    // Validasi input
    if (empty($judul) || empty($kelas) || empty($mata_pelajaran) || empty($jenis_ujian) || empty($semester) || empty($tahun_ajaran)) {
        $error_message = "Semua field wajib diisi kecuali keterangan!";
    } elseif (!isset($_FILES['file_soal']) || $_FILES['file_soal']['error'] != 0) {
        $error_message = "File soal wajib diupload!";
    } else {
        // Validasi tipe file
        $allowed_types = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
        $file_type = $_FILES['file_soal']['type'];
        
        if (!in_array($file_type, $allowed_types)) {
            $error_message = "Tipe file tidak didukung. Hanya file PDF dan Word yang diperbolehkan.";
        } else {
            // Buat direktori jika belum ada
            $upload_dir = '../../uploads/soal/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            // Generate nama file unik
            $file_ext = pathinfo($_FILES['file_soal']['name'], PATHINFO_EXTENSION);
            $file_name = 'soal_' . time() . '_' . uniqid() . '.' . $file_ext;
            $file_path = $upload_dir . $file_name;
            
            // Upload file
            if (move_uploaded_file($_FILES['file_soal']['tmp_name'], $file_path)) {
                try {
                    // Simpan data soal ke database
                    $stmt = $pdo->prepare("
                        INSERT INTO bank_soal (judul, kelas, mata_pelajaran, jenis_ujian, semester, tahun_ajaran, file_path, file_type, keterangan, created_by)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([$judul, $kelas, $mata_pelajaran, $jenis_ujian, $semester, $tahun_ajaran, $file_path, $file_type, $keterangan, $user_id]);
                    $success_message = "Soal berhasil diupload!";
                    $active_tab = 'daftar'; // Pindah ke tab daftar setelah upload
                } catch (PDOException $e) {
                    $error_message = "Error: " . $e->getMessage();
                    // Hapus file jika gagal menyimpan ke database
                    if (file_exists($file_path)) {
                        unlink($file_path);
                    }
                }
            } else {
                $error_message = "Gagal mengupload file. Silakan coba lagi.";
            }
        }
    }
}

// Filter kelas dari parameter URL
$filter_kelas = isset($_GET['kelas']) ? $_GET['kelas'] : '';

// Ambil daftar soal
$soal_list = [];
if ($table_exists) {
    try {
        $query = "SELECT * FROM bank_soal";
        $params = [];
        
        if (!empty($filter_kelas)) {
            $query .= " WHERE kelas = ?";
            $params[] = $filter_kelas;
        }
        
        $query .= " ORDER BY created_at DESC";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $soal_list = $stmt->fetchAll();
    } catch (PDOException $e) {
        // Jika error, set soal_list sebagai array kosong
        $soal_list = [];
    }
}

// Daftar mata pelajaran
$mata_pelajaran_list = [
    'Pendidikan Agama',
    'Pendidikan Kewarganegaraan',
    'Bahasa Indonesia',
    'Matematika',
    'Ilmu Pengetahuan Alam',
    'Ilmu Pengetahuan Sosial',
    'Seni Budaya dan Prakarya',
    'Pendidikan Jasmani',
    'Bahasa Inggris',
    'Muatan Lokal'
];

// Daftar jenis ujian
$jenis_ujian_list = ['Harian', 'UTS', 'UAS'];

// Daftar semester
$semester_list = ['Ganjil', 'Genap'];

// Daftar kelas
$kelas_list = ['1', '2', '3', '4', '5', '6'];

// Tahun ajaran (5 tahun terakhir dan 1 tahun ke depan)
$current_year = date('Y');
$tahun_ajaran_list = [];
for ($i = -5; $i <= 1; $i++) {
    $year = $current_year + $i;
    $tahun_ajaran_list[] = $year . '/' . ($year + 1);
}
$tahun_ajaran_list = array_reverse($tahun_ajaran_list);

// Fungsi untuk mendapatkan nama file dari path
function getFileName($path) {
    return basename($path);
}

// Fungsi untuk mendapatkan ikon berdasarkan tipe file
function getFileIcon($file_type) {
    if ($file_type == 'application/pdf') {
        return '<i class="fas fa-file-pdf" style="color: #F44336;"></i>';
    } elseif ($file_type == 'application/msword' || $file_type == 'application/vnd.openxmlformats-officedocument.wordprocessingml.document') {
        return '<i class="fas fa-file-word" style="color: #2196F3;"></i>';
    } else {
        return '<i class="fas fa-file" style="color: #757575;"></i>';
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bank Soal - SD AL-BIRU</title>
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
            color: #E91E63;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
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
        
        .form-group select, .form-group input, .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
        }
        
        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 20px;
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
            background: #E91E63;
            color: white;
        }
        
        .btn-primary:hover {
            background: #C2185B;
        }
        
        .btn-secondary {
            background: #f0f0f0;
            color: #333;
        }
        
        .btn-secondary:hover {
            background: #e0e0e0;
        }
        
        .filter-form {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            align-items: center;
        }
        
        .table-responsive {
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #e0e0e0;
        }
        
        th {
            background: #f8f9fa;
            font-weight: 600;
            color: #333;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 600;
            animation: fadeInOut 5s forwards;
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
        
        @keyframes fadeInOut {
            0% { opacity: 0; }
            10% { opacity: 1; }
            80% { opacity: 1; }
            100% { opacity: 0; display: none; }
        }
        
        /* Tab Navigation */
        .tab-nav {
            display: flex;
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .tab-link {
            flex: 1;
            text-align: center;
            padding: 15px;
            text-decoration: none;
            color: #333;
            font-weight: 600;
            transition: all 0.3s ease;
            border-bottom: 3px solid transparent;
        }
        
        .tab-link.active {
            color: #E91E63;
            border-bottom-color: #E91E63;
            background: rgba(233, 30, 99, 0.05);
        }
        
        .tab-link:hover:not(.active) {
            background: #f9f9f9;
        }
        
        .tab-link i {
            margin-right: 8px;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        /* School Logo */
        .school-logo {
            text-align: center;
            margin-bottom: 20px;
        }
        
        .school-logo img {
            max-height: 80px;
        }
        
        .school-name {
            font-size: 24px;
            font-weight: bold;
            color: #333;
            margin: 10px 0 5px;
        }
        
        .school-address {
            font-size: 14px;
            color: #666;
        }
        
        /* File Upload */
        .file-upload {
            position: relative;
            display: inline-block;
            width: 100%;
        }
        
        .file-upload-label {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            padding: 20px;
            background: #f9f9f9;
            border: 2px dashed #ddd;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .file-upload-label:hover {
            background: #f0f0f0;
            border-color: #E91E63;
        }
        
        .file-upload-label i {
            font-size: 24px;
            margin-right: 10px;
            color: #E91E63;
        }
        
        .file-upload input[type="file"] {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
        }
        
        .file-info {
            margin-top: 10px;
            font-size: 14px;
            color: #666;
        }
        
        /* Template Card */
        .template-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
            padding: 15px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
        }
        
        .template-icon {
            font-size: 36px;
            margin-right: 15px;
        }
        
        .template-info {
            flex-grow: 1;
        }
        
        .template-title {
            font-weight: 600;
            margin: 0 0 5px;
        }
        
        .template-description {
            font-size: 14px;
            color: #666;
            margin: 0;
        }
        
        .template-actions {
            display: flex;
            gap: 10px;
        }
        
        .template-btn {
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .template-btn.download {
            background: #4CAF50;
            color: white;
        }
        
        .template-btn.download:hover {
            background: #388E3C;
        }
        
        .template-btn.preview {
            background: #2196F3;
            color: white;
        }
        
        .template-btn.preview:hover {
            background: #1976D2;
        }
        
        /* Soal Card */
        .soal-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }
        
        .soal-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
            padding: 15px;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .soal-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.15);
        }
        
        .soal-header {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .soal-icon {
            font-size: 24px;
            margin-right: 10px;
        }
        
        .soal-title {
            font-weight: 600;
            margin: 0;
            flex-grow: 1;
        }
        
        .soal-meta {
            margin-bottom: 15px;
            font-size: 14px;
            color: #666;
        }
        
        .soal-meta span {
            display: inline-block;
            margin-right: 15px;
        }
        
        .soal-actions {
            display: flex;
            gap: 10px;
        }
        
        .soal-btn {
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            flex: 1;
            justify-content: center;
        }
        
        .soal-btn.download {
            background: #4CAF50;
            color: white;
        }
        
        .soal-btn.download:hover {
            background: #388E3C;
        }
        
        .soal-btn.preview {
            background: #2196F3;
            color: white;
        }
        
        .soal-btn.preview:hover {
            background: #1976D2;
        }
        
        .soal-btn.print {
            background: #FF9800;
            color: white;
        }
        
        .soal-btn.print:hover {
            background: #F57C00;
        }
    </style>
</head>
<body>
    <div class="main-content">
        <!-- Header Bank Soal -->
        <div style="position: relative; margin-bottom: 30px;">
            <!-- Header Background with Wave -->
            <div style="background: linear-gradient(135deg, #E91E63 0%, #C2185B 100%); height: 180px; border-radius: 0 0 30px 30px; position: relative; overflow: hidden;">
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
                        <i class="fas fa-file-upload" style="margin-right: 10px;"></i>Bank Soal Ujian
                    </h1>
                    <p style="color: white; margin: 5px 0 0; font-size: 14px; opacity: 0.9;">
                        SD AL-BIRU
                    </p>
                </div>
                <div>
                    <a href="../../nilai.php?kelas=<?php echo urlencode($filter_kelas); ?>" style="color: white; text-decoration: none; display: inline-flex; align-items: center; background: rgba(255,255,255,0.2); padding: 8px 15px; border-radius: 20px; font-size: 14px;">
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



            <!-- Tab Navigation -->
            <div class="tab-nav">
                <a href="?kelas=<?php echo urlencode($filter_kelas); ?>&tab=upload" class="tab-link <?php echo $active_tab == 'upload' ? 'active' : ''; ?>">
                    <i class="fas fa-upload"></i> Upload Soal
                </a>
                <a href="?kelas=<?php echo urlencode($filter_kelas); ?>&tab=daftar" class="tab-link <?php echo $active_tab == 'daftar' ? 'active' : ''; ?>">
                    <i class="fas fa-list"></i> Daftar Soal
                </a>
                <a href="?kelas=<?php echo urlencode($filter_kelas); ?>&tab=template" class="tab-link <?php echo $active_tab == 'template' ? 'active' : ''; ?>">
                    <i class="fas fa-file-alt"></i> Template Soal
                </a>
            </div>

            <!-- Tab Content: Upload Soal -->
            <div class="tab-content <?php echo $active_tab == 'upload' ? 'active' : ''; ?>" id="upload-tab">
                <!-- Form Upload Soal -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-upload"></i> Upload Soal Ujian</h3>
                    </div>
                    
                    <form method="POST" enctype="multipart/form-data">
                        <div class="form-group">
                            <label for="judul">Judul Soal:</label>
                            <input type="text" name="judul" id="judul" placeholder="Contoh: Soal UTS Matematika Kelas 5 Semester Ganjil" required>
                        </div>
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="kelas">Kelas:</label>
                                <select name="kelas" id="kelas" required>
                                    <option value="">-- Pilih Kelas --</option>
                                    <?php foreach ($kelas_list as $kelas): ?>
                                        <option value="<?php echo $kelas; ?>" <?php echo ($filter_kelas == $kelas) ? 'selected' : ''; ?>>
                                            Kelas <?php echo $kelas; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="mata_pelajaran">Mata Pelajaran:</label>
                                <select name="mata_pelajaran" id="mata_pelajaran" required>
                                    <option value="">-- Pilih Mata Pelajaran --</option>
                                    <?php foreach ($mata_pelajaran_list as $mapel): ?>
                                        <option value="<?php echo $mapel; ?>"><?php echo $mapel; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="jenis_ujian">Jenis Ujian:</label>
                                <select name="jenis_ujian" id="jenis_ujian" required>
                                    <option value="">-- Pilih Jenis Ujian --</option>
                                    <?php foreach ($jenis_ujian_list as $jenis): ?>
                                        <option value="<?php echo $jenis; ?>"><?php echo $jenis; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="semester">Semester:</label>
                                <select name="semester" id="semester" required>
                                    <?php foreach ($semester_list as $semester): ?>
                                        <option value="<?php echo $semester; ?>"><?php echo $semester; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="tahun_ajaran">Tahun Ajaran:</label>
                                <select name="tahun_ajaran" id="tahun_ajaran" required>
                                    <?php foreach ($tahun_ajaran_list as $tahun): ?>
                                        <option value="<?php echo $tahun; ?>"><?php echo $tahun; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="file_soal">File Soal (PDF/Word):</label>
                            <div class="file-upload">
                                <label for="file_soal" class="file-upload-label">
                                    <i class="fas fa-cloud-upload-alt"></i>
                                    <span>Klik atau seret file ke sini</span>
                                </label>
                                <input type="file" name="file_soal" id="file_soal" accept=".pdf,.doc,.docx" required>
                            </div>
                            <div class="file-info" id="file-info">Belum ada file yang dipilih</div>
                        </div>
                        
                        <div class="form-group">
                            <label for="keterangan">Keterangan:</label>
                            <textarea name="keterangan" id="keterangan" rows="3" placeholder="Catatan tambahan tentang soal ujian"></textarea>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" name="submit_soal" class="btn btn-primary">
                                <i class="fas fa-upload"></i> Upload Soal
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Tab Content: Daftar Soal -->
            <div class="tab-content <?php echo $active_tab == 'daftar' ? 'active' : ''; ?>" id="daftar-tab">
                <!-- Daftar Soal -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-list"></i> Daftar Soal Ujian</h3>
                    </div>
                    
                    <?php if (empty($soal_list)): ?>
                        <div style="text-align: center; padding: 20px;">
                            <i class="fas fa-info-circle" style="font-size: 48px; color: #ccc; margin-bottom: 10px;"></i>
                            <p>Belum ada soal yang diupload</p>
                        </div>
                    <?php else: ?>
                        <div class="soal-grid">
                            <?php foreach ($soal_list as $soal): ?>
                                <div class="soal-card">
                                    <div class="soal-header">
                                        <div class="soal-icon">
                                            <?php echo getFileIcon($soal['file_type']); ?>
                                        </div>
                                        <h4 class="soal-title"><?php echo htmlspecialchars($soal['judul']); ?></h4>
                                    </div>
                                    <div class="soal-meta">
                                        <span><i class="fas fa-book"></i> <?php echo htmlspecialchars($soal['mata_pelajaran']); ?></span>
                                        <span><i class="fas fa-school"></i> Kelas <?php echo htmlspecialchars($soal['kelas']); ?></span>
                                        <span><i class="fas fa-calendar"></i> <?php echo htmlspecialchars($soal['semester']); ?> <?php echo htmlspecialchars($soal['tahun_ajaran']); ?></span>
                                    </div>
                                    <div class="soal-actions">
                                        <a href="<?php echo $soal['file_path']; ?>" download="<?php echo getFileName($soal['file_path']); ?>" class="soal-btn download">
                                            <i class="fas fa-download"></i> Download
                                        </a>
                                        <a href="<?php echo $soal['file_path']; ?>" target="_blank" class="soal-btn preview">
                                            <i class="fas fa-eye"></i> Lihat
                                        </a>
                                        <a href="javascript:void(0)" onclick="printSoal('<?php echo $soal['file_path']; ?>')" class="soal-btn print">
                                            <i class="fas fa-print"></i> Cetak
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Tab Content: Template Soal -->
            <div class="tab-content <?php echo $active_tab == 'template' ? 'active' : ''; ?>" id="template-tab">
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-file-alt"></i> Template Soal Ujian</h3>
                    </div>
                    
                    <p>Gunakan template berikut untuk membuat soal ujian dengan format yang seragam:</p>
                    
                    <div class="template-card">
                        <div class="template-icon">
                            <i class="fas fa-file-word" style="color: #2196F3;"></i>
                        </div>
                        <div class="template-info">
                            <h4 class="template-title">Template Soal Ujian Word</h4>
                            <p class="template-description">Template soal ujian dalam format Microsoft Word (.docx)</p>
                        </div>
                        <div class="template-actions">
                            <a href="../../assets/templates/template_soal_ujian.docx" download class="template-btn download">
                                <i class="fas fa-download"></i> Download
                            </a>
                            <a href="../../assets/templates/template_soal_ujian.docx" target="_blank" class="template-btn preview">
                                <i class="fas fa-eye"></i> Preview
                            </a>
                        </div>
                    </div>
                    
                    <div class="template-card">
                        <div class="template-icon">
                            <i class="fas fa-file-pdf" style="color: #F44336;"></i>
                        </div>
                        <div class="template-info">
                            <h4 class="template-title">Template Soal Ujian PDF</h4>
                            <p class="template-description">Template soal ujian dalam format PDF</p>
                        </div>
                        <div class="template-actions">
                            <a href="../../assets/templates/template_soal_ujian.pdf" download class="template-btn download">
                                <i class="fas fa-download"></i> Download
                            </a>
                            <a href="../../assets/templates/template_soal_ujian.pdf" target="_blank" class="template-btn preview">
                                <i class="fas fa-eye"></i> Preview
                            </a>
                        </div>
                    </div>
                    
                    <div style="margin-top: 30px;">
                        <h4>Panduan Penggunaan Template:</h4>
                        <ol>
                            <li>Download template yang sesuai dengan kebutuhan Anda</li>
                            <li>Buka template dan isi informasi soal (judul, mata pelajaran, kelas, dll.)</li>
                            <li>Isi soal-soal ujian sesuai format yang disediakan</li>
                            <li>Simpan file dan upload melalui menu "Upload Soal"</li>
                        </ol>
                    </div>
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
        <a href="../../nilai.php" class="nav-item active">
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
    
    <script>
        // Script untuk menghilangkan notifikasi secara otomatis
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert');
            if (alerts.length > 0) {
                setTimeout(function() {
                    alerts.forEach(function(alert) {
                        alert.style.display = 'none';
                    });
                }, 5000); // Hilang setelah 5 detik
            }
            
            // Script untuk menampilkan nama file yang dipilih
            const fileInput = document.getElementById('file_soal');
            const fileInfo = document.getElementById('file-info');
            
            if (fileInput && fileInfo) {
                fileInput.addEventListener('change', function() {
                    if (fileInput.files.length > 0) {
                        const fileName = fileInput.files[0].name;
                        const fileSize = (fileInput.files[0].size / 1024).toFixed(2);
                        fileInfo.textContent = `File: ${fileName} (${fileSize} KB)`;
                    } else {
                        fileInfo.textContent = 'Belum ada file yang dipilih';
                    }
                });
            }
        });
        
        // Fungsi untuk mencetak soal
        function printSoal(filePath) {
            // Buka file di jendela baru untuk print
            window.open(filePath, '_blank');
        }
    </script>
</body>
</html>