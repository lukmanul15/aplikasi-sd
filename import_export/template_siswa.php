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

// Set header untuk download file Excel
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment;filename="Template_Siswa_Kelas_' . $kelas . '.xls"');
header('Cache-Control: max-age=0');

// Output header Excel
echo "
<html xmlns:o='urn:schemas-microsoft-com:office:office' xmlns:x='urn:schemas-microsoft-com:office:excel' xmlns='http://www.w3.org/TR/REC-html40'>
<head>
    <meta http-equiv='Content-Type' content='text/html; charset=utf-8'>
    <style>
        td {
            border: 1px solid #000000;
            mso-number-format:'\\@';
        }
        .header {
            background-color: #CCCCCC;
            font-weight: bold;
            text-align: center;
        }
    </style>
</head>
<body>
    <table>
        <tr>
            <td colspan='7' style='font-size: 16pt; font-weight: bold; text-align: center;'>Data Siswa Kelas $kelas</td>
        </tr>
        <tr>
            <td colspan='7' style='font-size: 10pt; text-align: center;'>Catatan: Jangan mengubah format dan urutan kolom. Kolom NIS dan Nama wajib diisi.</td>
        </tr>
        <tr>
            <td colspan='7'></td>
        </tr>
        <tr class='header'>
            <td>NIS</td>
            <td>Nama</td>
            <td>Jenis Kelamin (L/P)</td>
            <td>Tanggal Lahir (YYYY-MM-DD)</td>
            <td>Alamat</td>
            <td>Nama Orang Tua</td>
            <td>No. HP Orang Tua</td>
        </tr>";

// Ambil data siswa yang sudah ada untuk kelas ini
$stmt = $pdo->prepare("SELECT * FROM siswa WHERE kelas = ? AND status = 'aktif' ORDER BY nama");
$stmt->execute([$kelas]);
$siswa_list = $stmt->fetchAll();

// Output data siswa
foreach ($siswa_list as $siswa) {
    echo "<tr>
        <td>" . htmlspecialchars($siswa['nis']) . "</td>
        <td>" . htmlspecialchars($siswa['nama']) . "</td>
        <td>" . htmlspecialchars($siswa['jenis_kelamin']) . "</td>
        <td>" . htmlspecialchars($siswa['tanggal_lahir']) . "</td>
        <td>" . htmlspecialchars($siswa['alamat']) . "</td>
        <td>" . htmlspecialchars($siswa['nama_ortu']) . "</td>
        <td>" . htmlspecialchars($siswa['no_hp_ortu']) . "</td>
    </tr>";
}

// Tambahkan beberapa baris kosong untuk data baru
for ($i = 0; $i < 5; $i++) {
    echo "<tr>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
    </tr>";
}

echo "
    </table>
</body>
</html>";
?>