<?php
require_once '../../config/database.php';
require_once '../../config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Get student ID from URL
$siswa_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($siswa_id <= 0) {
    header('Location: ../../keuangan.php');
    exit();
}

// Get student data
$stmt = $pdo->prepare("SELECT * FROM siswa WHERE id = ?");
$stmt->execute([$siswa_id]);
$student = $stmt->fetch();

if (!$student) {
    header('Location: ../../keuangan.php');
    exit();
}

// Get student's savings transactions
$stmt = $pdo->prepare("
    SELECT 
        k.*,
        u.nama as created_by_name
    FROM keuangan_siswa k
    JOIN users u ON k.created_by = u.id
    WHERE k.siswa_id = ? AND k.jenis = 'tabungan'
    ORDER BY k.tanggal DESC, k.created_at DESC
");
$stmt->execute([$siswa_id]);
$transactions = $stmt->fetchAll();

// Calculate savings balance
$total_masuk = 0;
$total_keluar = 0;

foreach ($transactions as $transaction) {
    if ($transaction['jenis_transaksi'] == 'masuk') {
        $total_masuk += $transaction['jumlah'];
    } else {
        $total_keluar += $transaction['jumlah'];
    }
}

$saldo = $total_masuk - $total_keluar;

// Handle new transaction submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'add_transaction') {
    $jenis_transaksi = $_POST['jenis_transaksi'];
    $jumlah = $_POST['jumlah'];
    $tanggal = $_POST['tanggal'];
    $keterangan = $_POST['keterangan'];
    
    // Validate amount
    if ($jenis_transaksi == 'keluar' && $jumlah > $saldo) {
        $_SESSION['error'] = "Saldo tabungan tidak mencukupi untuk penarikan sebesar Rp " . number_format($jumlah, 0, ',', '.');
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO keuangan_siswa 
                (siswa_id, jenis, jenis_transaksi, jumlah, tanggal, keterangan, created_by) 
                VALUES (?, 'tabungan', ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$siswa_id, $jenis_transaksi, $jumlah, $tanggal, $keterangan, $user_id]);
            
            $_SESSION['success'] = "Transaksi tabungan berhasil dicatat!";
            
            // Redirect to refresh the page and data
            header("Location: tabungan_siswa.php?id=$siswa_id");
            exit();
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tabungan <?php echo htmlspecialchars($student['nama']); ?> - Aplikasi Guru SD</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../../assets/css/dashboard.css" rel="stylesheet">
    <style>
        .student-container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .student-header { background: white; padding: 30px; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); margin-bottom: 30px; display: flex; align-items: center; gap: 20px; }
        .student-avatar { width: 80px; height: 80px; border-radius: 50%; object-fit: cover; border: 3px solid #FFD54F; }
        .student-info h2 { margin: 0 0 5px 0; color: #333; }
        .student-info p { margin: 0; color: #666; }
        .student-balance { margin-left: auto; text-align: right; }
        .student-balance .amount { font-size: 24px; font-weight: bold; color: #2E7D32; }
        
        .content-grid { display: grid; grid-template-columns: 1fr 2fr; gap: 30px; }
        
        .transaction-form { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; color: #333; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 12px; border: 2px solid #e0e0e0; border-radius: 8px; font-size: 14px; }
        .btn-submit { background: #4CAF50; color: white; padding: 12px 30px; border: none; border-radius: 8px; font-size: 16px; font-weight: 600; cursor: pointer; }
        
        .transactions-table { background: white; border-radius: 15px; overflow: hidden; box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        .table-header { padding: 20px 30px; background: #f8f9fa; border-bottom: 1px solid #e0e0e0; }
        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #e0e0e0; }
        th { background: #f8f9fa; font-weight: 600; color: #333; }
        
        .badge { padding: 5px 10px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .badge.masuk { background: #e8f5e8; color: #2e7d32; }
        .badge.keluar { background: #ffebee; color: #c62828; }
        
        .alert { padding: 15px 20px; border-radius: 8px; margin-bottom: 20px; font-weight: 600; }
        .alert.success { background: #e8f5e8; color: #2e7d32; border: 1px solid #4caf50; }
        .alert.error { background: #ffebee; color: #c62828; border: 1px solid #f44336; }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-header">
            <img src="../../assets/images/logo-sd.png" alt="Logo" class="logo">
            <h3>Aplikasi Guru SD</h3>
        </div>
        <nav class="sidebar-nav">
            <a href="../../index.php" class="nav-item">
                <i class="fas fa-home"></i>
                <span>Dashboard</span>
            </a>
            <a href="../../keuangan.php" class="nav-item active">
                <i class="fas fa-money-bill-wave"></i>
                <span>Keuangan</span>
            </a>
        </nav>
    </div>

    <div class="main-content">
        <div class="header">
            <div class="header-left">
                <button class="sidebar-toggle">
                    <i class="fas fa-bars"></i>
                </button>
                <h1>Detail Tabungan Siswa</h1>
            </div>
            <div class="header-right">
                <a href="../../keuangan.php" class="btn-export">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
            </div>
        </div>

        <div class="student-container">
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert error">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>

            <div class="student-header">
                <img src="../../assets/images/students/<?php echo $student['foto']; ?>" alt="<?php echo htmlspecialchars($student['nama']); ?>" class="student-avatar">
                <div class="student-info">
                    <h2><?php echo htmlspecialchars($student['nama']); ?></h2>
                    <p>NIS: <?php echo $student['nis']; ?> | Kelas: <?php echo $student['kelas']; ?></p>
                </div>
                <div class="student-balance">
                    <div>Saldo Tabungan:</div>
                    <div class="amount">Rp <?php echo number_format($saldo, 0, ',', '.'); ?></div>
                </div>
            </div>

            <div class="content-grid">
                <div class="transaction-form">
                    <h3><i class="fas fa-plus-circle"></i> Tambah Transaksi</h3>
                    <form method="POST">
                        <input type="hidden" name="action" value="add_transaction">
                        <div class="form-group">
                            <label for="jenis_transaksi">Jenis Transaksi:</label>
                            <select name="jenis_transaksi" id="jenis_transaksi" required>
                                <option value="">-- Pilih Jenis --</option>
                                <option value="masuk">Setoran</option>
                                <option value="keluar">Penarikan</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="jumlah">Jumlah (Rp):</label>
                            <input type="number" name="jumlah" id="jumlah" min="0" step="500" required>
                        </div>
                        <div class="form-group">
                            <label for="tanggal">Tanggal:</label>
                            <input type="date" name="tanggal" id="tanggal" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="keterangan">Keterangan:</label>
                            <textarea name="keterangan" id="keterangan" rows="3" placeholder="Catatan tambahan untuk transaksi tabungan"></textarea>
                        </div>
                        <button type="submit" class="btn-submit">
                            <i class="fas fa-save"></i> Simpan Transaksi
                        </button>
                    </form>
                </div>

                <div class="transactions-table">
                    <div class="table-header">
                        <h3><i class="fas fa-history"></i> Riwayat Transaksi</h3>
                    </div>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Transaksi</th>
                                    <th>Jumlah</th>
                                    <th>Keterangan</th>
                                    <th>Dicatat Oleh</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($transactions)): ?>
                                    <tr>
                                        <td colspan="5" style="text-align: center; padding: 40px;">
                                            <i class="fas fa-inbox" style="font-size: 48px; color: #ccc; margin-bottom: 10px;"></i><br>
                                            Belum ada transaksi tabungan
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($transactions as $transaction): ?>
                                        <tr>
                                            <td><?php echo date('d/m/Y', strtotime($transaction['tanggal'])); ?></td>
                                            <td>
                                                <span class="badge <?php echo $transaction['jenis_transaksi']; ?>">
                                                    <?php echo $transaction['jenis_transaksi'] == 'masuk' ? 'Setoran' : 'Penarikan'; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <strong>Rp <?php echo number_format($transaction['jumlah'], 0, ',', '.'); ?></strong>
                                            </td>
                                            <td><?php echo htmlspecialchars($transaction['keterangan'] ?: '-'); ?></td>
                                            <td><?php echo htmlspecialchars($transaction['created_by_name']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.querySelector('.sidebar-toggle').addEventListener('click', function() {
            document.querySelector('.sidebar').classList.toggle('collapsed');
        });
    </script>
</body>
</html>