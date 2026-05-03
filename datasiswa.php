<?php
require_once 'config/database.php';
require_once 'config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$current_page = 'datasiswa';

// Inisialisasi variabel
$success_message = '';
$error_message = '';
$siswa = null;
$edit_mode = false;

// Proses form tambah/edit siswa
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        // Ambil data dari form
        $nis = $_POST['nis'];
        $nama = $_POST['nama'];
        $kelas = $_POST['kelas'];
        $jenis_kelamin = $_POST['jenis_kelamin'];
        $tanggal_lahir = $_POST['tanggal_lahir'];
        $alamat = $_POST['alamat'];
        $nama_ortu = $_POST['nama_ortu'];
        $no_hp_ortu = $_POST['no_hp_ortu'];
        $status = $_POST['status'];
        
        // Validasi data
        if (empty($nis) || empty($nama) || empty($kelas)) {
            $error_message = "NIS, Nama, dan Kelas wajib diisi!";
        } else {
            try {
                // Cek apakah NIS sudah ada (untuk tambah siswa baru)
                if ($_POST['action'] == 'add') {
                    $check_stmt = $pdo->prepare("SELECT id FROM siswa WHERE nis = ?");
                    $check_stmt->execute([$nis]);
                    if ($check_stmt->rowCount() > 0) {
                        $error_message = "NIS $nis sudah terdaftar!";
                    } else {
                        // Tambah siswa baru
                        $stmt = $pdo->prepare("
                            INSERT INTO siswa (nis, nama, kelas, jenis_kelamin, tanggal_lahir, alamat, nama_ortu, no_hp_ortu, status)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                        ");
                        $stmt->execute([$nis, $nama, $kelas, $jenis_kelamin, $tanggal_lahir, $alamat, $nama_ortu, $no_hp_ortu, $status]);
                        $success_message = "Data siswa berhasil ditambahkan!";
                    }
                } else if ($_POST['action'] == 'edit') {
                    // Update data siswa
                    $siswa_id = $_POST['siswa_id'];
                    $stmt = $pdo->prepare("
                        UPDATE siswa 
                        SET nis = ?, nama = ?, kelas = ?, jenis_kelamin = ?, tanggal_lahir = ?, 
                            alamat = ?, nama_ortu = ?, no_hp_ortu = ?, status = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([$nis, $nama, $kelas, $jenis_kelamin, $tanggal_lahir, $alamat, $nama_ortu, $no_hp_ortu, $status, $siswa_id]);
                    $success_message = "Data siswa berhasil diperbarui!";
                }
            } catch (PDOException $e) {
                $error_message = "Error: " . $e->getMessage();
            }
        }
    }
}

// Proses edit siswa
if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id'])) {
    $edit_mode = true;
    $siswa_id = $_GET['id'];
    
    // Ambil data siswa
    $stmt = $pdo->prepare("SELECT * FROM siswa WHERE id = ?");
    $stmt->execute([$siswa_id]);
    $siswa = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$siswa) {
        $error_message = "Siswa tidak ditemukan!";
        $edit_mode = false;
    }
}

// Proses hapus siswa
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $siswa_id = $_GET['id'];
    
    try {
        // Cek apakah siswa memiliki data terkait di tabel lain
        $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM keuangan_siswa WHERE siswa_id = ?");
        $check_stmt->execute([$siswa_id]);
        $has_related_data = $check_stmt->fetchColumn() > 0;
        
        if ($has_related_data) {
            // Jika ada data terkait, ubah status menjadi tidak aktif
            $stmt = $pdo->prepare("UPDATE siswa SET status = 'tidak_aktif' WHERE id = ?");
            $stmt->execute([$siswa_id]);
            $success_message = "Status siswa diubah menjadi tidak aktif karena memiliki data terkait!";
        } else {
            // Jika tidak ada data terkait, hapus data siswa
            $stmt = $pdo->prepare("DELETE FROM siswa WHERE id = ?");
            $stmt->execute([$siswa_id]);
            $success_message = "Data siswa berhasil dihapus!";
        }
    } catch (PDOException $e) {
        $error_message = "Error: " . $e->getMessage();
    }
}

// Redirect ke halaman pilih kelas jika tidak ada kelas yang dipilih
if (!isset($_GET['kelas']) || empty($_GET['kelas'])) {
    header('Location: pilih_kelas.php');
    exit();
}

// Tidak perlu menghapus siswa dummy lagi
// Kelas baru akan tetap ada meskipun kembali ke halaman pilih kelas

// Ambil daftar siswa
$search = isset($_GET['search']) ? $_GET['search'] : '';
$filter_kelas = isset($_GET['kelas']) ? $_GET['kelas'] : '';
$filter_status = isset($_GET['status']) ? $_GET['status'] : '';

$query = "SELECT * FROM siswa WHERE kelas = ?";
$params = [$filter_kelas];

if (!empty($search)) {
    $query .= " AND (nama LIKE ? OR nis LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($filter_status)) {
    $query .= " AND status = ?";
    $params[] = $filter_status;
}

$query .= " ORDER BY kelas, nama";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$siswa_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ambil daftar kelas untuk filter
$stmt = $pdo->query("SELECT DISTINCT kelas FROM siswa ORDER BY kelas");
$kelas_list = $stmt->fetchAll(PDO::FETCH_COLUMN);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Siswa - Aplikasi Guru SD</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/dashboard.css" rel="stylesheet">
    <style>
        .siswa-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .action-buttons {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
        }
        
        .import-export-buttons {
            display: flex;
            gap: 10px;
        }
        
        .btn {
            padding: 10px 15px;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            border: none;
            transition: all 0.3s ease;
        }
        
        .btn-primary {
            background: #4CAF50;
            color: white;
        }
        
        .btn-primary:hover {
            background: #388E3C;
        }
        
        .btn-secondary {
            background: #f0f0f0;
            color: #333;
        }
        
        .btn-secondary:hover {
            background: #e0e0e0;
        }
        
        .btn-excel {
            background: #1D6F42; /* Warna hijau Excel */
            color: white;
        }
        
        .btn-excel:hover {
            background: #16593A;
        }
        
        .btn-danger {
            background: #F44336;
            color: white;
        }
        
        .btn-danger:hover {
            background: #D32F2F;
        }
        
        .filter-form {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .form-group {
            flex: 1;
            min-width: 200px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
        }
        
        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        
        .siswa-form {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }
        
        .form-actions {
            margin-top: 20px;
            display: flex;
            gap: 10px;
            justify-content: flex-end;
        }
        
        .siswa-table {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .table-header {
            padding: 20px;
            background: #f8f9fa;
            border-bottom: 1px solid #e0e0e0;
            display: flex;
            justify-content: space-between;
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
        
        .badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .badge.aktif {
            background: #e8f5e8;
            color: #2e7d32;
        }
        
        .badge.tidak_aktif {
            background: #ffebee;
            color: #c62828;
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
        
        .action-cell {
            display: flex;
            gap: 10px;
        }
        
        .btn-icon {
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            color: white;
        }
        
        .btn-edit {
            background: #2196F3;
        }
        
        .btn-delete {
            background: #F44336;
        }
    </style>
</head>
<body>
    <div class="main-content">
        <!-- Header Data Siswa -->
        <div style="position: relative; margin-bottom: 30px;">
            <!-- Header Background with Wave -->
            <div style="background: linear-gradient(135deg, #009688 0%, #004D40 100%); height: 180px; border-radius: 0 0 30px 30px; position: relative; overflow: hidden;">
                <div style="position: absolute; bottom: 0; left: 0; width: 100%; height: 40px;">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320" style="position: absolute; bottom: 0;">
                        <path fill="#ffffff" fill-opacity="1" d="M0,224L48,213.3C96,203,192,181,288,181.3C384,181,480,203,576,202.7C672,203,768,181,864,181.3C960,181,1056,203,1152,202.7C1248,203,1344,181,1392,170.7L1440,160L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path>
                    </svg>
                </div>
                
                <!-- Student Icons Background -->
                <div style="position: absolute; top: 10px; right: 20px; opacity: 0.2;">
                    <i class="fas fa-users" style="font-size: 40px; color: white; margin-right: 15px;"></i>
                    <i class="fas fa-user-graduate" style="font-size: 35px; color: white; margin-right: 15px;"></i>
                    <i class="fas fa-book-reader" style="font-size: 30px; color: white;"></i>
                </div>
            </div>
            
            <!-- Content Overlay -->
            <div style="position: absolute; top: 0; left: 0; width: 100%; padding: 20px; display: flex; justify-content: space-between; align-items: flex-start;">
                <div>
                    <h1 style="color: white; font-size: 28px; margin: 0; font-weight: bold; text-shadow: 1px 1px 3px rgba(0,0,0,0.2);">
                        <i class="fas fa-users" style="margin-right: 10px;"></i>Data Siswa Kelas <?php echo htmlspecialchars($filter_kelas); ?>
                    </h1>
                    <p style="color: white; margin: 5px 0 0; font-size: 14px; font-weight: 500; opacity: 0.9;">
                        Pengelolaan Data Siswa Kelas <?php echo htmlspecialchars($filter_kelas); ?>
                    </p>
                </div>
                <div>
                    <a href="pilih_kelas.php" style="color: white; text-decoration: none; display: inline-flex; align-items: center; background: rgba(255,255,255,0.2); padding: 8px 15px; border-radius: 20px; font-size: 14px;">
                        <i class="fas fa-arrow-left" style="margin-right: 5px;"></i> Kembali ke Daftar Kelas
                    </a>
                </div>
            </div>
        </div>

        <div class="siswa-container">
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

            <!-- Form Tambah/Edit Siswa -->
            <div class="siswa-form">
                <h3>
                    <i class="fas fa-<?php echo $edit_mode ? 'edit' : 'plus-circle'; ?>"></i>
                    <?php echo $edit_mode ? 'Edit Data Siswa' : 'Tambah Siswa Baru Kelas ' . htmlspecialchars($filter_kelas); ?>
                </h3>
                
                <form method="POST">
                    <input type="hidden" name="action" value="<?php echo $edit_mode ? 'edit' : 'add'; ?>">
                    <?php if ($edit_mode): ?>
                        <input type="hidden" name="siswa_id" value="<?php echo $siswa['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="nis">NIS:</label>
                            <input type="text" name="nis" id="nis" value="<?php echo $edit_mode ? $siswa['nis'] : ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="nama">Nama Lengkap:</label>
                            <input type="text" name="nama" id="nama" value="<?php echo $edit_mode ? $siswa['nama'] : ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="kelas">Kelas:</label>
                            <?php if (!$edit_mode): ?>
                                <input type="hidden" name="kelas" value="<?php echo htmlspecialchars($filter_kelas); ?>">
                                <input type="text" value="<?php echo htmlspecialchars($filter_kelas); ?>" readonly class="form-control" style="background-color: #f9f9f9;">
                            <?php else: ?>
                                <select name="kelas" id="kelas" required>
                                    <option value="">-- Pilih Kelas --</option>
                                    <?php 
                                    // Ambil semua kelas yang tersedia
                                    $stmt_kelas = $pdo->query("SELECT DISTINCT kelas FROM siswa ORDER BY kelas");
                                    $available_classes = $stmt_kelas->fetchAll(PDO::FETCH_COLUMN);
                                    
                                    foreach ($available_classes as $kelas_item): 
                                    ?>
                                        <option value="<?php echo $kelas_item; ?>" <?php echo ($siswa['kelas'] == $kelas_item) ? 'selected' : ''; ?>>
                                            <?php echo $kelas_item; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-group">
                            <label for="jenis_kelamin">Jenis Kelamin:</label>
                            <select name="jenis_kelamin" id="jenis_kelamin" required>
                                <option value="">-- Pilih Jenis Kelamin --</option>
                                <option value="L" <?php echo ($edit_mode && $siswa['jenis_kelamin'] == 'L') ? 'selected' : ''; ?>>Laki-laki</option>
                                <option value="P" <?php echo ($edit_mode && $siswa['jenis_kelamin'] == 'P') ? 'selected' : ''; ?>>Perempuan</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="tanggal_lahir">Tanggal Lahir:</label>
                            <input type="date" name="tanggal_lahir" id="tanggal_lahir" value="<?php echo $edit_mode ? $siswa['tanggal_lahir'] : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="nama_ortu">Nama Orang Tua:</label>
                            <input type="text" name="nama_ortu" id="nama_ortu" value="<?php echo $edit_mode && !empty($siswa['nama_ortu']) ? $siswa['nama_ortu'] : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="no_hp_ortu">No. HP Orang Tua:</label>
                            <input type="text" name="no_hp_ortu" id="no_hp_ortu" value="<?php echo $edit_mode && !empty($siswa['no_hp_ortu']) ? $siswa['no_hp_ortu'] : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="status">Status:</label>
                            <select name="status" id="status" required>
                                <option value="aktif" <?php echo ($edit_mode && $siswa['status'] == 'aktif') ? 'selected' : ''; ?>>Aktif</option>
                                <option value="tidak_aktif" <?php echo ($edit_mode && $siswa['status'] == 'tidak_aktif') ? 'selected' : ''; ?>>Tidak Aktif</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="alamat">Alamat:</label>
                        <textarea name="alamat" id="alamat" rows="3"><?php echo $edit_mode ? $siswa['alamat'] : ''; ?></textarea>
                    </div>
                    
                    <div class="form-actions">
                        <?php if ($edit_mode): ?>
                            <a href="datasiswa.php?kelas=<?php echo urlencode($siswa['kelas']); ?>" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Batal
                            </a>
                        <?php endif; ?>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> <?php echo $edit_mode ? 'Update Data' : 'Simpan Data'; ?>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Judul Daftar Siswa -->
            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 30px; margin-bottom: 15px;">
                <h3><i class="fas fa-list"></i> Daftar Siswa</h3>
                <div class="import-export-buttons">
                    <button onclick="window.location.href='import_export/export_siswa.php?kelas=<?php echo urlencode($filter_kelas); ?>&status=<?php echo urlencode($filter_status ? $filter_status : 'semua'); ?>'" class="btn btn-excel" title="Export ke Excel">
                        <i class="fas fa-file-excel"></i> Export
                    </button>
                    <a href="import_export/import_siswa.php?kelas=<?php echo urlencode($filter_kelas); ?>" class="btn btn-excel" title="Import dari Excel">
                        <i class="fas fa-file-excel"></i> Import
                    </a>
                </div>
            </div>
            
            <!-- Filter dan Pencarian -->
            <div class="action-buttons" style="justify-content: flex-end;">
                <form method="GET" class="filter-form">
                    <div class="form-group">
                        <input type="text" name="search" placeholder="Cari nama atau NIS..." value="<?php echo $search; ?>">
                    </div>
                    <input type="hidden" name="kelas" value="<?php echo htmlspecialchars($filter_kelas); ?>">
                    <div class="form-group">
                        <select name="status">
                            <option value="">Semua Status</option>
                            <option value="aktif" <?php echo ($filter_status == 'aktif') ? 'selected' : ''; ?>>Aktif</option>
                            <option value="tidak_aktif" <?php echo ($filter_status == 'tidak_aktif') ? 'selected' : ''; ?>>Tidak Aktif</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-secondary">
                        <i class="fas fa-search"></i> Filter
                    </button>
                </form>
            </div>

            <!-- Tabel Siswa -->
            <div class="siswa-table">
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>NIS</th>
                                <th>Nama</th>
                                <th>Kelas</th>
                                <th>Jenis Kelamin</th>
                                <th>Tanggal Lahir</th>
                                <th>Nama Orang Tua</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($siswa_list)): ?>
                                <tr>
                                    <td colspan="8" style="text-align: center; padding: 40px;">
                                        <i class="fas fa-inbox" style="font-size: 48px; color: #ccc; margin-bottom: 10px;"></i><br>
                                        Tidak ada data siswa
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($siswa_list as $siswa_item): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($siswa_item['nis']); ?></td>
                                        <td><?php echo htmlspecialchars($siswa_item['nama']); ?></td>
                                        <td><?php echo htmlspecialchars($siswa_item['kelas']); ?></td>
                                        <td><?php echo $siswa_item['jenis_kelamin'] == 'L' ? 'Laki-laki' : 'Perempuan'; ?></td>
                                        <td><?php echo !empty($siswa_item['tanggal_lahir']) ? date('d/m/Y', strtotime($siswa_item['tanggal_lahir'])) : '-'; ?></td>
                                        <td><?php echo !empty($siswa_item['nama_ortu']) ? htmlspecialchars($siswa_item['nama_ortu']) : '-'; ?></td>
                                        <td>
                                            <span class="badge <?php echo $siswa_item['status']; ?>">
                                                <?php echo $siswa_item['status'] == 'aktif' ? 'Aktif' : 'Tidak Aktif'; ?>
                                            </span>
                                        </td>
                                        <td class="action-cell">
                                            <a href="datasiswa.php?action=edit&id=<?php echo $siswa_item['id']; ?>&kelas=<?php echo urlencode($filter_kelas); ?>" class="btn-icon btn-edit" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="javascript:void(0);" onclick="confirmDelete(<?php echo $siswa_item['id']; ?>, '<?php echo htmlspecialchars($siswa_item['nama']); ?>', '<?php echo urlencode($filter_kelas); ?>')" class="btn-icon btn-delete" title="Hapus">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Bottom Navigation -->
    <nav class="bottom-nav">
        <a href="index.php" class="nav-item">
            <i class="fas fa-home"></i>
            <span>Home</span>
        </a>
        <a href="absen.php" class="nav-item">
            <i class="fas fa-user-check"></i>
            <span>Absensi</span>
        </a>
        <a href="keuangan.php" class="nav-item">
            <i class="fas fa-money-bill-wave"></i>
            <span>Keuangan</span>
        </a>
        <a href="nilai.php" class="nav-item">
            <i class="fas fa-chart-line"></i>
            <span>Nilai</span>
        </a>
        <a href="profile.php" class="nav-item">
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

        /* Tambahkan padding-bottom pada container untuk menghindari konten tertutup navbar */
        .siswa-container {
            padding-bottom: 70px;
        }
        
        /* Animasi untuk notifikasi */
        .alert {
            animation: fadeInOut 5s forwards;
            position: relative;
        }
        
        @keyframes fadeInOut {
            0% { opacity: 0; }
            10% { opacity: 1; }
            80% { opacity: 1; }
            100% { opacity: 0; display: none; }
        }
    </style>

    <script>
        function confirmDelete(id, nama, kelas) {
            if (confirm('Apakah Anda yakin ingin menghapus data siswa "' + nama + '"?')) {
                window.location.href = 'datasiswa.php?action=delete&id=' + id + '&kelas=' + kelas;
            }
        }
        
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
        });
    </script>
</body>
</html>