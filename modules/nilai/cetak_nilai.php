<?php
require_once '../../config/database.php';
require_once '../../config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

// Ambil parameter
$jenis = isset($_GET['jenis']) ? $_GET['jenis'] : '';
$kelas = isset($_GET['kelas']) ? $_GET['kelas'] : '';
$semester = isset($_GET['semester']) ? $_GET['semester'] : '';
$tahun_ajaran = isset($_GET['tahun_ajaran']) ? $_GET['tahun_ajaran'] : '';
$format = isset($_GET['format']) ? $_GET['format'] : 'print';

// Validasi parameter
if (empty($jenis) || empty($kelas) || empty($semester) || empty($tahun_ajaran)) {
    die('Parameter tidak lengkap');
}

// Ambil data nilai
try {
    $stmt = $pdo->prepare("
        SELECT n.*, s.nama, s.nis, s.kelas
        FROM nilai_ujian n
        JOIN siswa s ON n.siswa_id = s.id
        WHERE s.kelas = ? AND n.jenis_ujian = ? AND n.semester = ? AND n.tahun_ajaran = ?
        ORDER BY s.nama, n.mata_pelajaran
    ");
    $stmt->execute([$kelas, $jenis, $semester, $tahun_ajaran]);
    $nilai_list = $stmt->fetchAll();
} catch (PDOException $e) {
    die('Error: ' . $e->getMessage());
}

// Kelompokkan nilai berdasarkan siswa
$nilai_siswa = [];
foreach ($nilai_list as $nilai) {
    $siswa_id = $nilai['siswa_id'];
    if (!isset($nilai_siswa[$siswa_id])) {
        $nilai_siswa[$siswa_id] = [
            'nama' => $nilai['nama'],
            'nis' => $nilai['nis'],
            'kelas' => $nilai['kelas'],
            'nilai' => []
        ];
    }
    $nilai_siswa[$siswa_id]['nilai'][$nilai['mata_pelajaran']] = $nilai['nilai'];
}

// Set header berdasarkan format
if ($format == 'pdf') {
    // Untuk PDF, kita akan menggunakan HTML yang akan dikonversi ke PDF oleh browser
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="Nilai_' . $jenis . '_Kelas_' . $kelas . '_' . $semester . '_' . $tahun_ajaran . '.pdf"');
} elseif ($format == 'excel') {
    // Untuk Excel
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="Nilai_' . $jenis . '_Kelas_' . $kelas . '_' . $semester . '_' . $tahun_ajaran . '.xls"');
    header('Cache-Control: max-age=0');
} else {
    // Untuk print
    header('Content-Type: text/html');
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
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nilai <?php echo $jenis; ?> Kelas <?php echo $kelas; ?> - <?php echo $semester; ?> <?php echo $tahun_ajaran; ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .school-name {
            font-size: 24px;
            font-weight: bold;
            margin: 0;
        }
        
        .school-address {
            font-size: 14px;
            margin: 5px 0;
        }
        
        .report-title {
            font-size: 18px;
            font-weight: bold;
            margin: 20px 0 10px;
            text-align: center;
        }
        
        .report-info {
            margin-bottom: 20px;
            width: 100%;
        }
        
        .report-info td {
            padding: 5px;
        }
        
        .report-info td:first-child {
            width: 120px;
        }
        
        table.nilai {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        
        table.nilai th, table.nilai td {
            border: 1px solid #000;
            padding: 8px;
            text-align: center;
        }
        
        table.nilai th {
            background-color: #f2f2f2;
        }
        
        .nilai-siswa {
            page-break-inside: avoid;
            margin-bottom: 40px;
        }
        
        .signature {
            margin-top: 50px;
            text-align: right;
        }
        
        .signature-content {
            display: inline-block;
            text-align: center;
        }
        
        .signature-line {
            margin-top: 80px;
            border-top: 1px solid #000;
            width: 200px;
            display: inline-block;
        }
        
        @media print {
            body {
                padding: 0;
                margin: 0;
            }
            
            .nilai-siswa {
                page-break-inside: avoid;
            }
            
            @page {
                margin: 2cm;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1 class="school-name">SD AL-BIRU</h1>
        <p class="school-address">Jl. Pendidikan No. 123, Kota Indah</p>
        <p class="school-address">Telp: (021) 123-4567 | Email: info@sd-albiru.sch.id</p>
        <hr style="border-top: 3px double #000; margin: 10px 0;">
    </div>
    
    <h2 class="report-title">LAPORAN NILAI <?php echo strtoupper($jenis); ?></h2>
    
    <table class="report-info">
        <tr>
            <td>Kelas</td>
            <td>: <?php echo $kelas; ?></td>
        </tr>
        <tr>
            <td>Semester</td>
            <td>: <?php echo $semester; ?></td>
        </tr>
        <tr>
            <td>Tahun Ajaran</td>
            <td>: <?php echo $tahun_ajaran; ?></td>
        </tr>
    </table>
    
    <?php if (empty($nilai_siswa)): ?>
        <p style="text-align: center;">Belum ada data nilai untuk kelas ini</p>
    <?php else: ?>
        <?php foreach ($nilai_siswa as $siswa): ?>
            <div class="nilai-siswa">
                <h3><?php echo htmlspecialchars($siswa['nama']); ?> (<?php echo htmlspecialchars($siswa['nis']); ?>)</h3>
                
                <table class="nilai">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Mata Pelajaran</th>
                            <th>Nilai</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; $total = 0; $count = 0; ?>
                        <?php foreach ($mata_pelajaran_list as $mapel): ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td style="text-align: left;"><?php echo $mapel; ?></td>
                                <td>
                                    <?php 
                                    if (isset($siswa['nilai'][$mapel])) {
                                        echo $siswa['nilai'][$mapel];
                                        $total += $siswa['nilai'][$mapel];
                                        $count++;
                                    } else {
                                        echo '-';
                                    }
                                    ?>
                                </td>
                                <td>
                                    <?php 
                                    if (isset($siswa['nilai'][$mapel])) {
                                        $nilai = $siswa['nilai'][$mapel];
                                        if ($nilai >= 90) echo 'Sangat Baik';
                                        elseif ($nilai >= 80) echo 'Baik';
                                        elseif ($nilai >= 70) echo 'Cukup';
                                        elseif ($nilai >= 60) echo 'Kurang';
                                        else echo 'Perlu Bimbingan';
                                    } else {
                                        echo '-';
                                    }
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr>
                            <td colspan="2" style="text-align: right;"><strong>Rata-rata</strong></td>
                            <td><strong><?php echo $count > 0 ? number_format($total / $count, 2) : '-'; ?></strong></td>
                            <td></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        <?php endforeach; ?>
        
        <div class="signature">
            <div class="signature-content">
                <p>Kota Indah, <?php echo date('d F Y'); ?></p>
                <p>Kepala Sekolah</p>
                <div class="signature-line"></div>
                <p>Nama Kepala Sekolah</p>
                <p>NIP. 123456789</p>
            </div>
        </div>
    <?php endif; ?>
    
    <?php if ($format == 'print'): ?>
    <script>
        window.onload = function() {
            window.print();
        }
    </script>
    <?php endif; ?>
</body>
</html>