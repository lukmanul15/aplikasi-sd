<?php
// Daftar URL model face-api.js yang perlu diunduh
$models = [
    'tiny_face_detector_model-weights_manifest.json',
    'tiny_face_detector_model-shard1',
    'face_landmark_68_model-weights_manifest.json',
    'face_landmark_68_model-shard1',
    'face_recognition_model-weights_manifest.json',
    'face_recognition_model-shard1',
    'face_recognition_model-shard2',
    'face_expression_model-weights_manifest.json',
    'face_expression_model-shard1'
];

// Folder tujuan
$targetDir = __DIR__ . '/assets/models/';

// Buat folder jika belum ada
if (!file_exists($targetDir)) {
    mkdir($targetDir, 0777, true);
    echo "Folder models dibuat.<br>";
}

// URL dasar untuk model
$baseUrl = 'https://raw.githubusercontent.com/justadudewhohacks/face-api.js/master/weights/';

// Unduh setiap model
foreach ($models as $model) {
    $targetFile = $targetDir . $model;
    $sourceUrl = $baseUrl . $model;
    
    // Cek apakah file sudah ada
    if (file_exists($targetFile)) {
        echo "File $model sudah ada.<br>";
        continue;
    }
    
    // Unduh file
    $fileContent = file_get_contents($sourceUrl);
    if ($fileContent === false) {
        echo "Gagal mengunduh $model.<br>";
        continue;
    }
    
    // Simpan file
    if (file_put_contents($targetFile, $fileContent) !== false) {
        echo "Berhasil mengunduh $model.<br>";
    } else {
        echo "Gagal menyimpan $model.<br>";
    }
}

echo "<br>Proses selesai. <a href='absensi.php'>Kembali ke halaman absensi</a>";
?>