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
$success = true;
foreach ($models as $model) {
    $targetFile = $targetDir . $model;
    $sourceUrl = $baseUrl . $model;
    
    // Cek apakah file sudah ada
    if (file_exists($targetFile)) {
        echo "File $model sudah ada.<br>";
        continue;
    }
    
    // Unduh file
    $fileContent = @file_get_contents($sourceUrl);
    if ($fileContent === false) {
        echo "<span style='color: red;'>Gagal mengunduh $model.</span><br>";
        $success = false;
        continue;
    }
    
    // Simpan file
    if (file_put_contents($targetFile, $fileContent) !== false) {
        echo "<span style='color: green;'>Berhasil mengunduh $model.</span><br>";
    } else {
        echo "<span style='color: red;'>Gagal menyimpan $model.</span><br>";
        $success = false;
    }
}

if ($success) {
    echo "<br><div style='padding: 15px; background-color: #e8f5e9; border: 1px solid #4caf50; border-radius: 5px; margin: 20px 0;'>";
    echo "<h3 style='color: #2e7d32; margin-top: 0;'>Semua model berhasil diunduh!</h3>";
    echo "<p>Model-model face-api.js telah berhasil diunduh dan disimpan di folder assets/models.</p>";
    echo "<p>Sekarang Anda dapat menggunakan fitur pengenalan wajah.</p>";
    echo "</div>";
} else {
    echo "<br><div style='padding: 15px; background-color: #ffebee; border: 1px solid #f44336; border-radius: 5px; margin: 20px 0;'>";
    echo "<h3 style='color: #c62828; margin-top: 0;'>Beberapa model gagal diunduh</h3>";
    echo "<p>Beberapa model face-api.js gagal diunduh. Silakan coba lagi atau unduh secara manual.</p>";
    echo "</div>";
}

echo "<br><a href='absensi.php' style='display: inline-block; padding: 10px 20px; background-color: #4CAF50; color: white; text-decoration: none; border-radius: 5px; font-weight: bold;'>Kembali ke halaman absensi</a>";
?>