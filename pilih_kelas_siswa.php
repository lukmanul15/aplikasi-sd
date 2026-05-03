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

// Ambil daftar kelas yang tersedia
$stmt = $pdo->query("SELECT DISTINCT kelas FROM siswa ORDER BY kelas");
$kelas_list = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Hitung jumlah siswa per kelas
$kelas_count = [];
foreach ($kelas_list as $kelas) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM siswa WHERE kelas = ? AND status = 'aktif'");
    $stmt->execute([$kelas]);
    $kelas_count[$kelas] = $stmt->fetchColumn();
}

// Proses tambah atau hapus kelas
$success_message = '';
$error_message = '';

// Proses hapus kelas
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['hapus_kelas'])) {
    $kelas_hapus = $_POST['kelas_hapus'];
    
    try {
        // Cek apakah ada siswa aktif di kelas ini
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM siswa WHERE kelas = ? AND status = 'aktif'");
        $stmt->execute([$kelas_hapus]);
        $siswa_aktif = $stmt->fetchColumn();
        
        if ($siswa_aktif > 0) {
            $error_message = "Tidak dapat menghapus kelas $kelas_hapus karena masih ada $siswa_aktif siswa aktif!";
        } else {
            // Hapus siswa dummy dan semua siswa tidak aktif di kelas ini
            $stmt = $pdo->prepare("DELETE FROM siswa WHERE kelas = ?");
            $stmt->execute([$kelas_hapus]);
            
            $success_message = "Kelas $kelas_hapus berhasil dihapus!";
            
            // Refresh daftar kelas
            $stmt = $pdo->query("SELECT DISTINCT kelas FROM siswa ORDER BY kelas");
            $kelas_list = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            // Hitung ulang jumlah siswa per kelas
            $kelas_count = [];
            foreach ($kelas_list as $kelas) {
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM siswa WHERE kelas = ? AND status = 'aktif'");
                $stmt->execute([$kelas]);
                $kelas_count[$kelas] = $stmt->fetchColumn();
            }
        }
    } catch (PDOException $e) {
        $error_message = "Error: " . $e->getMessage();
    }
}

// Proses tambah kelas baru
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah_kelas'])) {
    $kelas_baru = $_POST['kelas_baru'];
    
    // Validasi kelas baru
    if (empty($kelas_baru)) {
        $error_message = "Nama kelas tidak boleh kosong!";
    } elseif (in_array($kelas_baru, $kelas_list)) {
        $error_message = "Kelas $kelas_baru sudah ada!";
    } else {
        // Tambahkan kelas baru ke database dengan menambahkan siswa dummy
        try {
            // Cek apakah sudah ada siswa dummy untuk kelas ini
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM siswa WHERE kelas = ? AND nama = 'Kelas Baru'");
            $stmt->execute([$kelas_baru]);
            $exists = $stmt->fetchColumn() > 0;
            
            if (!$exists) {
                // Tambahkan siswa dummy untuk kelas baru yang permanen
                $stmt = $pdo->prepare("INSERT INTO siswa (nis, nama, kelas, jenis_kelamin, status) VALUES (?, ?, ?, ?, ?)");
                $dummy_nis = 'KELAS-' . strtoupper(str_replace(' ', '', $kelas_baru));
                $stmt->execute([$dummy_nis, 'Kelas ' . $kelas_baru, $kelas_baru, 'L', 'tidak_aktif']);
            }
            
            $success_message = "Kelas $kelas_baru berhasil ditambahkan!";
            
            // Refresh daftar kelas
            $stmt = $pdo->query("SELECT DISTINCT kelas FROM siswa ORDER BY kelas");
            $kelas_list = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            // Hitung ulang jumlah siswa per kelas
            $kelas_count = [];
            foreach ($kelas_list as $kelas) {
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM siswa WHERE kelas = ? AND status = 'aktif'");
                $stmt->execute([$kelas]);
                $kelas_count[$kelas] = $stmt->fetchColumn();
            }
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
    <title>Pilih Kelas - Aplikasi Guru SD</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/dashboard.css" rel="stylesheet">
    <style>
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .kelas-cards {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }
        
        .kelas-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            overflow: hidden;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            text-decoration: none;
            color: inherit;
        }
        
        .kelas-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.15);
        }
        
        .kelas-card-header {
            background: #009688;
            color: white;
            padding: 15px;
            text-align: center;
            font-size: 20px;
            font-weight: bold;
            position: relative;
        }
        
        .btn-delete {
            background: rgba(255, 255, 255, 0.2);
            border: none;
            color: white;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
        }
        
        .btn-delete:hover {
            background: rgba(255, 0, 0, 0.5);
        }
        
        .kelas-card-body {
            padding: 20px;
            text-align: center;
        }
        
        .kelas-card-body .count {
            font-size: 24px;
            font-weight: bold;
            color: #333;
            margin-bottom: 10px;
        }
        
        .kelas-card-body .label {
            color: #666;
            margin-bottom: 15px;
        }
        
        .kelas-card-body .btn {
            display: inline-block;
            padding: 8px 15px;
            background: #009688;
            color: white;
            border-radius: 5px;
            text-decoration: none;
            transition: background 0.3s ease;
        }
        
        .kelas-card-body .btn:hover {
            background: #00796b;
        }

        body {
            padding-bottom: 70px;
        }
    </style>
</head>
