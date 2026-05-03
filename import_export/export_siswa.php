<?php
require_once '../config/database.php';
require_once '../config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

// Pastikan kelas disediakan
if (!isset($_GET['kelas']) || empty($_GET['kelas'])) {
    header('Location: ../pilih_kelas.php');
    exit();
}

$kelas = $_GET['kelas'];
$filter_status = isset($_GET['status']) ? $_GET['status'] : 'aktif';

// Set header untuk download file Excel
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename=Data_Siswa_Kelas_' . $kelas . '.xls');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// Ambil data siswa
$query = "SELECT * FROM siswa WHERE kelas = ?";
$params = [$kelas];

if ($filter_status != 'semua') {
    $query .= " AND status = ?";
    $params[] = $filter_status;
}

$query .= " ORDER BY nama";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$siswa_list = $stmt->fetchAll();

// Output header Excel
echo '
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <style>
        table {
            border-collapse: collapse;
            width: 100%;
        }
        th, td {
            border: 1px solid black;
            padding: 5px;
        }
        th {
            background-color: #CCCCCC;
            font-weight: bold;
            text-align: center;
        }
    </style>
</head>
<body>
    <table>
        <tr>
            <th colspan="8" style="font-size: 16pt; text-align: center;">Data Siswa Kelas ' . $kelas . '</th>
        </tr>
        <tr>
            <th colspan="8" style="font-size: 10pt; text-align: center;">Tanggal Export: ' . date('d/m/Y H:i:s') . '</th>
        </tr>
        <tr>
            <th>No</th>
            <th>NIS</th>
            <th>Nama</th>
            <th>Jenis Kelamin</th>
            <th>Tanggal Lahir</th>
            <th>Alamat</th>
            <th>Nama Orang Tua</th>
            <th>No. HP Orang Tua</th>
        </tr>';

// Output data siswa
$no = 1;
foreach ($siswa_list as $siswa) {
    $jenis_kelamin = $siswa['jenis_kelamin'] == 'L' ? 'Laki-laki' : 'Perempuan';
    $tanggal_lahir = !empty($siswa['tanggal_lahir']) ? date('d/m/Y', strtotime($siswa['tanggal_lahir'])) : '-';
    
    echo '<tr>
        <td>' . $no++ . '</td>
        <td>' . htmlspecialchars($siswa['nis']) . '</td>
        <td>' . htmlspecialchars($siswa['nama']) . '</td>
        <td>' . $jenis_kelamin . '</td>
        <td>' . $tanggal_lahir . '</td>
        <td>' . htmlspecialchars($siswa['alamat']) . '</td>
        <td>' . htmlspecialchars($siswa['nama_ortu']) . '</td>
        <td>' . htmlspecialchars($siswa['no_hp_ortu']) . '</td>
    </tr>';
}

echo '
    </table>
</body>
</html>';
?>