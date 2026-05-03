# 4.1.6. Sistem AI Wellness - Dokumentasi Lengkap

## A. OVERVIEW SISTEM AI WELLNESS

### 1. Tujuan dan Fungsi Utama
Sistem AI Wellness adalah modul kecerdasan buatan yang dirancang untuk:
- **Menganalisis data siswa** secara komprehensif berdasarkan data akademik dan kehadiran
- **Mendeteksi siswa berisiko** yang memerlukan perhatian khusus
- **Memberikan rekomendasi intervensi** yang tepat sasaran
- **Monitoring perkembangan siswa** secara berkelanjutan
- **Menghasilkan laporan wellness** otomatis untuk guru dan orang tua

### 2. Komponen Utama Sistem
- **WellnessAI.php**: Engine utama yang berisi algoritma AI
- **Dashboard AI**: Interface untuk monitoring kelas secara keseluruhan
- **Detail Siswa**: Analisis mendalam per individu siswa
- **Manajemen Intervensi**: Pengelolaan rekomendasi tindakan
- **Laporan Perkembangan**: Generator laporan otomatis

---

## B. ARSITEKTUR SISTEM AI WELLNESS

### 1. Struktur Database

#### Tabel Utama yang Digunakan:
```sql
-- Data siswa dasar
siswa (id, nis, nama, kelas, status)

-- Data nilai akademik
nilai_siswa (siswa_id, nilai, jenis_nilai, tanggal, created_at)

-- Data kehadiran
absensi (siswa_id, tanggal, status, keterangan)

-- Data emosi (wellness tracking)
siswa_emosi (siswa_id, tanggal, emosi, catatan)

-- Rekomendasi intervensi
siswa_intervensi (
    siswa_id, tanggal, jenis, tingkat_risiko, 
    rekomendasi, status, created_by
)

-- Log perkembangan
siswa_perkembangan (
    siswa_id, periode, akademik_skor, kehadiran_skor,
    emosi_skor, total_skor, narasi
)
```

### 2. Alur Kerja Sistem

#### Flow Utama Analisis:
```
[Input Data] → [Preprocessing] → [Analisis AI] → [Scoring] → [Rekomendasi] → [Output]
     ↓               ↓              ↓           ↓           ↓            ↓
- Nilai Siswa   - Validasi    - Algoritma  - Skor 0-100 - Rules    - Dashboard
- Absensi      - Normalisasi  - Akademik   - Kategori   - Engine   - Laporan
- Emosi        - Agregasi     - Kehadiran  - Risiko     - ML Logic - Intervensi
```

---

## C. CLASS WELLNESSAI - ENGINE UTAMA

### 1. Konstruktor dan Inisialisasi
```php
class WellnessAI {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
}
```

**Fungsi**: Menginisialisasi koneksi database untuk akses data siswa.

### 2. Method analyzeStudent() - Analisis Siswa Individual

#### Input:
- `$siswa_id`: ID unik siswa yang akan dianalisis

#### Proses:
1. **Analisis Akademik**: Menggunakan `analyzeAcademic()`
2. **Analisis Kehadiran**: Menggunakan `analyzeAttendance()`
3. **Penentuan Risiko**: Berdasarkan scoring gabungan
4. **Generate Rekomendasi**: Menggunakan `generateRecommendations()`

#### Output:
```php
[
    'akademik_skor' => 75.5,      // Skor 0-100
    'kehadiran_skor' => 85.2,     // Skor 0-100
    'risiko' => 'sedang',         // rendah/sedang/tinggi
    'rekomendasi' => [...]        // Array rekomendasi
]
```

#### Algoritma Penentuan Risiko:
```php
if ($akademik_skor < 60 || $kehadiran_skor < 70) {
    $risiko = 'tinggi';
} else if ($akademik_skor < 75 || $kehadiran_skor < 85) {
    $risiko = 'sedang';
} else {
    $risiko = 'rendah';
}
```

### 3. Method analyzeAcademic() - Analisis Akademik

#### Algoritma Perhitungan:
```php
// 1. Ambil rata-rata nilai keseluruhan
SELECT AVG(nilai) FROM nilai_siswa WHERE siswa_id = ?

// 2. Analisis trend 6 bulan terakhir
SELECT AVG(nilai), MONTH(created_at), YEAR(created_at)
FROM nilai_siswa 
WHERE siswa_id = ? 
GROUP BY YEAR(created_at), MONTH(created_at)
ORDER BY YEAR(created_at) DESC, MONTH(created_at) DESC
LIMIT 6
```

#### Analisis Trend:
- **Trend Naik**: Rata-rata 3 bulan terakhir > 105% dari 3 bulan sebelumnya
- **Trend Turun**: Rata-rata 3 bulan terakhir < 95% dari 3 bulan sebelumnya
- **Trend Stabil**: Selain kondisi di atas

#### Output:
```php
[
    'skor' => 75.5,
    'trend' => 'naik',           // naik/turun/stabil
    'trend_value' => 5.2,        // Persentase perubahan
    'data' => [...]              // Data bulanan
]
```

### 4. Method analyzeAttendance() - Analisis Kehadiran

#### Algoritma Perhitungan:
```php
// 1. Hitung persentase kehadiran
$persentase_hadir = (jumlah_hadir / total_absensi) * 100

// 2. Analisis trend bulanan
SELECT 
    MONTH(tanggal), YEAR(tanggal),
    COUNT(CASE WHEN status = 'hadir' THEN 1 END) as hadir,
    COUNT(*) as total
FROM absensi 
WHERE siswa_id = ? 
GROUP BY YEAR(tanggal), MONTH(tanggal)
ORDER BY YEAR(tanggal) DESC, MONTH(tanggal) DESC
LIMIT 3
```

#### Kategori Kehadiran:
- **Sangat Baik**: ≥ 90%
- **Baik**: 85-89%
- **Cukup**: 70-84%
- **Kurang**: < 70%

### 5. Method generateRecommendations() - Generator Rekomendasi

#### Rules Engine untuk Rekomendasi Akademik:
```php
if ($akademik_skor < 60) {
    return [
        'jenis' => 'akademik',
        'tingkat_risiko' => 'tinggi',
        'rekomendasi' => 'Siswa memerlukan program remedial intensif 
                         dan pendampingan khusus untuk meningkatkan 
                         nilai akademik yang sangat rendah.'
    ];
} else if ($akademik_skor < 75) {
    return [
        'jenis' => 'akademik',
        'tingkat_risiko' => 'sedang',
        'rekomendasi' => 'Siswa memerlukan bimbingan tambahan untuk 
                         mata pelajaran tertentu dan pemantauan 
                         kemajuan secara berkala.'
    ];
}
```

#### Rules Engine untuk Rekomendasi Kehadiran:
```php
if ($kehadiran_skor < 70) {
    return [
        'jenis' => 'kehadiran',
        'tingkat_risiko' => 'tinggi',
        'rekomendasi' => 'Perlu komunikasi intensif dengan orang tua 
                         dan kunjungan rumah untuk mengatasi masalah 
                         kehadiran yang sangat rendah.'
    ];
} else if ($kehadiran_skor < 85) {
    return [
        'jenis' => 'kehadiran',
        'tingkat_risiko' => 'sedang',
        'rekomendasi' => 'Perlu pemantauan kehadiran harian dan 
                         komunikasi rutin dengan orang tua untuk 
                         meningkatkan kehadiran.'
    ];
}
```

### 6. Method saveInterventions() - Penyimpanan Intervensi

#### Proses:
1. **Validasi Data**: Memastikan rekomendasi tidak kosong
2. **Database Transaction**: Menggunakan transaction untuk data consistency
3. **Insert Intervensi**: Menyimpan setiap rekomendasi ke tabel `siswa_intervensi`
4. **Commit/Rollback**: Berdasarkan keberhasilan operasi

```php
public function saveInterventions($siswa_id, $recommendations, $user_id) {
    try {
        $this->pdo->beginTransaction();
        
        foreach ($recommendations as $rec) {
            $stmt = $this->pdo->prepare("
                INSERT INTO siswa_intervensi 
                (siswa_id, tanggal, jenis, tingkat_risiko, rekomendasi, status, created_by)
                VALUES (?, CURDATE(), ?, ?, ?, 'baru', ?)
            ");
            $stmt->execute([
                $siswa_id, $rec['jenis'], $rec['tingkat_risiko'], 
                $rec['rekomendasi'], $user_id
            ]);
        }
        
        $this->pdo->commit();
        return true;
    } catch (PDOException $e) {
        $this->pdo->rollBack();
        return false;
    }
}
```

---

## D. DASHBOARD AI WELLNESS

### 1. File: dashboard.php

#### Fungsi Utama:
- **Monitoring Kelas**: Overview kesehatan kelas secara keseluruhan
- **Deteksi Siswa Berisiko**: Identifikasi siswa yang memerlukan perhatian
- **Visualisasi Data**: Grafik dan chart untuk analisis trend
- **Filter dan Navigasi**: Interface untuk memilih kelas dan periode

#### Proses Kerja:
```php
// 1. Inisialisasi
$wellnessAI = new WellnessAI($pdo);

// 2. Analisis trend kelas
$class_trends = $wellnessAI->analyzeClassTrends($filter_kelas);

// 3. Deteksi siswa berisiko
$at_risk_students = $wellnessAI->detectAtRiskStudents($filter_kelas);
```

#### Output Dashboard:
- **Summary Cards**: Statistik akademik dan kehadiran kelas
- **Risk Distribution**: Pembagian siswa berdasarkan tingkat risiko
- **At-Risk Students List**: Daftar siswa yang memerlukan perhatian
- **Trend Charts**: Grafik perkembangan kelas

### 2. Method analyzeClassTrends() - Analisis Trend Kelas

#### Algoritma:
```php
public function analyzeClassTrends($kelas) {
    // 1. Ambil semua siswa dalam kelas
    $students = getSiswaByKelas($kelas);
    
    // 2. Analisis setiap siswa
    foreach ($students as $student) {
        $analysis = $this->analyzeStudent($student['id']);
        
        // 3. Agregasi data
        $total_akademik += $analysis['akademik_skor'];
        $total_kehadiran += $analysis['kehadiran_skor'];
        
        // 4. Kategorisasi risiko
        switch($analysis['risiko']) {
            case 'tinggi': $risiko_tinggi++; break;
            case 'sedang': $risiko_sedang++; break;
            case 'rendah': $risiko_rendah++; break;
        }
    }
    
    // 5. Hitung rata-rata kelas
    $result['akademik']['skor'] = $total_akademik / $count;
    $result['kehadiran']['skor'] = $total_kehadiran / $count;
}
```

### 3. Method detectAtRiskStudents() - Deteksi Siswa Berisiko

#### Proses:
1. **Iterasi Siswa**: Analisis setiap siswa dalam kelas
2. **Filter Risiko Tinggi**: Hanya siswa dengan risiko 'tinggi'
3. **Compile Data**: Gabungkan data siswa dengan hasil analisis

#### Output:
```php
[
    [
        'siswa' => ['id' => 1, 'nama' => 'Ahmad', 'nis' => 'S001'],
        'analysis' => [
            'akademik_skor' => 55,
            'kehadiran_skor' => 65,
            'risiko' => 'tinggi',
            'rekomendasi' => [...]
        ]
    ]
]
```

---

## E. DETAIL SISWA (student_detail.php)

### 1. Fungsi Utama
- **Profil Siswa**: Informasi lengkap siswa individual
- **Analisis Mendalam**: Data akademik dan kehadiran detail
- **Progress Report**: Laporan perkembangan otomatis
- **Visualisasi Data**: Chart nilai dan kehadiran
- **Manajemen Intervensi**: Otomatis simpan rekomendasi

### 2. Proses Analisis Detail

#### Data yang Diambil:
```php
// 1. Data nilai terbaru (10 terakhir)
SELECT nilai, jenis, created_at
FROM nilai_siswa
WHERE siswa_id = ?
ORDER BY created_at DESC
LIMIT 10

// 2. Data kehadiran (30 hari terakhir)
SELECT tanggal, status, keterangan
FROM absensi
WHERE siswa_id = ?
ORDER BY tanggal DESC
LIMIT 30
```

#### Visualisasi Data:
- **Chart Nilai**: Trend 6 nilai terakhir
- **Chart Kehadiran**: Distribusi status kehadiran (pie chart)
- **Progress Bars**: Skor akademik dan kehadiran
- **Risk Indicator**: Badge tingkat risiko dengan warna

### 3. Method generateProgressReport() - Generator Laporan

#### Template Laporan:
```php
"Laporan Perkembangan Siswa: {nama} ({nis})

Akademik: {status_akademik}
{deskripsi_akademik}

Kehadiran: {status_kehadiran}
{deskripsi_kehadiran}

Rekomendasi:
1. {rekomendasi_1}
2. {rekomendasi_2}
..."
```

#### Logika Penilaian:
```php
// Akademik
if ($skor >= 85) {
    $status = "Sangat Baik. Siswa menunjukkan prestasi akademik yang konsisten...";
} else if ($skor >= 75) {
    $status = "Baik. Siswa menunjukkan kemampuan akademik yang memadai...";
} else if ($skor >= 60) {
    $status = "Cukup. Siswa memerlukan perhatian tambahan...";
} else {
    $status = "Kurang. Siswa memerlukan program remedial...";
}
```

---

## F. MANAJEMEN INTERVENSI (interventions.php)

### 1. Fungsi Utama
- **Daftar Intervensi**: List semua rekomendasi yang dibuat AI
- **Filter dan Pencarian**: Filter berdasarkan kelas, jenis, status
- **Update Status**: Mengubah status intervensi (baru → diproses → selesai)
- **Tracking Progress**: Monitoring pelaksanaan rekomendasi

### 2. Status Intervensi

#### Workflow Status:
```
[BARU] → [DIPROSES] → [SELESAI]
   ↓         ↓           ↓
AI Create  Teacher    Complete
Generate   Implement  Action
```

#### Database Query dengan Filter:
```php
$query = "
    SELECT i.*, s.nama, s.nis, s.kelas, u.nama as created_by_name
    FROM siswa_intervensi i
    JOIN siswa s ON i.siswa_id = s.id
    JOIN users u ON i.created_by = u.id
    WHERE 1=1
";

// Dynamic filter building
if ($filter_kelas) $query .= " AND s.kelas = ?";
if ($filter_jenis) $query .= " AND i.jenis = ?";
if ($filter_status) $query .= " AND i.status = ?";
```

### 3. Update Status Intervensi

#### Proses:
```php
if ($_POST['action'] === 'update_status') {
    $intervention_id = $_POST['intervention_id'];
    $new_status = $_POST['status'];
    
    if (in_array($new_status, ['baru', 'diproses', 'selesai'])) {
        $stmt = $pdo->prepare("UPDATE siswa_intervensi SET status = ? WHERE id = ?");
        $stmt->execute([$new_status, $intervention_id]);
    }
}
```

---

## G. INTEGRASI DENGAN MODUL LAIN

### 1. Integrasi dengan Sistem Absensi

#### Trigger Otomatis:
```php
// Setelah absensi disimpan
function after_attendance_saved($siswa_id) {
    $wellnessAI = new WellnessAI($pdo);
    
    // Re-analisis siswa
    $analysis = $wellnessAI->analyzeStudent($siswa_id);
    
    // Update jika ada perubahan risiko
    if ($analysis['risiko'] === 'tinggi') {
        $wellnessAI->saveInterventions($siswa_id, $analysis['rekomendasi'], $user_id);
        
        // Send notification to teacher
        sendNotification("Siswa berisiko tinggi terdeteksi: " . getSiswaName($siswa_id));
    }
}
```

### 2. Integrasi dengan Sistem Nilai

#### Auto-Update setelah Input Nilai:
```php
// Setelah nilai disimpan
function after_grade_saved($siswa_id) {
    $wellnessAI = new WellnessAI($pdo);
    
    // Analisis ulang
    $analysis = $wellnessAI->analyzeStudent($siswa_id);
    
    // Cek perubahan signifikan
    $previous_analysis = getPreviousAnalysis($siswa_id);
    
    if (abs($analysis['akademik_skor'] - $previous_analysis['akademik_skor']) > 10) {
        // Ada perubahan signifikan
        logSignificantChange($siswa_id, $analysis);
        
        // Generate new recommendations if needed
        if (!empty($analysis['rekomendasi'])) {
            $wellnessAI->saveInterventions($siswa_id, $analysis['rekomendasi'], $user_id);
        }
    }
}
```

### 3. Integrasi dengan Dashboard Utama

#### Widget Wellness di Dashboard:
```php
// Di index.php
$wellnessAI = new WellnessAI($pdo);

// Summary untuk semua kelas
$total_at_risk = 0;
foreach ($all_classes as $kelas) {
    $at_risk = $wellnessAI->detectAtRiskStudents($kelas);
    $total_at_risk += count($at_risk);
}

// Display di dashboard
echo "Siswa Berisiko: " . $total_at_risk;
```

---

## H. ALGORITMA MACHINE LEARNING

### 1. Scoring Algorithm

#### Weighted Scoring System:
```php
// Bobot faktor
$weights = [
    'akademik' => 0.6,      // 60%
    'kehadiran' => 0.3,     // 30%
    'emosi' => 0.1          // 10%
];

// Perhitungan skor wellness
$wellness_score = 
    ($akademik_skor * $weights['akademik']) +
    ($kehadiran_skor * $weights['kehadiran']) +
    ($emosi_skor * $weights['emosi']);
```

### 2. Trend Analysis Algorithm

#### Moving Average untuk Trend:
```php
function calculateTrend($data_points, $periods = 3) {
    if (count($data_points) < $periods * 2) {
        return 'insufficient_data';
    }
    
    // Recent average (last N periods)
    $recent_avg = array_sum(array_slice($data_points, 0, $periods)) / $periods;
    
    // Previous average (N periods before recent)
    $previous_avg = array_sum(array_slice($data_points, $periods, $periods)) / $periods;
    
    // Calculate percentage change
    $change_percent = (($recent_avg - $previous_avg) / $previous_avg) * 100;
    
    if ($change_percent > 5) return 'naik';
    if ($change_percent < -5) return 'turun';
    return 'stabil';
}
```

### 3. Risk Prediction Model

#### Multi-factor Risk Assessment:
```php
function calculateRiskLevel($factors) {
    $risk_score = 0;
    
    // Academic risk
    if ($factors['akademik'] < 60) $risk_score += 3;
    elseif ($factors['akademik'] < 75) $risk_score += 2;
    elseif ($factors['akademik'] < 85) $risk_score += 1;
    
    // Attendance risk
    if ($factors['kehadiran'] < 70) $risk_score += 3;
    elseif ($factors['kehadiran'] < 85) $risk_score += 2;
    elseif ($factors['kehadiran'] < 95) $risk_score += 1;
    
    // Emotional risk (if available)
    if (isset($factors['emosi'])) {
        if ($factors['emosi'] === 'sedih' || $factors['emosi'] === 'marah') $risk_score += 2;
        elseif ($factors['emosi'] === 'cemas') $risk_score += 1;
    }
    
    // Determine risk level
    if ($risk_score >= 5) return 'tinggi';
    if ($risk_score >= 3) return 'sedang';
    return 'rendah';
}
```

---

## I. KEAMANAN DAN PRIVACY

### 1. Data Privacy Protection

#### Anonymization untuk Analisis:
```php
// Saat analisis, gunakan ID terenkripsi
function anonymizeStudentData($siswa_data) {
    return [
        'id_hash' => hash('sha256', $siswa_data['id'] . SECRET_KEY),
        'akademik_skor' => $siswa_data['akademik_skor'],
        'kehadiran_skor' => $siswa_data['kehadiran_skor'],
        // Hapus data identitas
    ];
}
```

#### Audit Trail untuk AI Operations:
```php
function logAIOperation($operation, $siswa_id, $results, $user_id) {
    $stmt = $pdo->prepare("
        INSERT INTO ai_logs 
        (operation, siswa_id, results, confidence_score, user_id, created_at)
        VALUES (?, ?, ?, ?, ?, NOW())
    ");
    $stmt->execute([
        $operation, 
        $siswa_id, 
        json_encode($results), 
        $results['confidence'] ?? null,
        $user_id
    ]);
}
```

### 2. Access Control

#### Role-based Access untuk AI Data:
```php
function checkAIAccess($user_id, $operation) {
    $user = getUserById($user_id);
    
    switch($operation) {
        case 'view_wellness_data':
            return in_array($user['role'], ['admin', 'guru', 'kepala_sekolah']);
            
        case 'modify_interventions':
            return in_array($user['role'], ['admin', 'guru']);
            
        case 'export_ai_reports':
            return in_array($user['role'], ['admin', 'kepala_sekolah']);
            
        default:
            return false;
    }
}
```

---

## J. MONITORING DAN MAINTENANCE

### 1. Performance Monitoring

#### AI Performance Metrics:
```php
function trackAIPerformance() {
    // Track accuracy of predictions
    $accuracy = calculatePredictionAccuracy();
    
    // Track processing time
    $avg_processing_time = getAverageProcessingTime();
    
    // Track intervention success rate
    $intervention_success_rate = getInterventionSuccessRate();
    
    // Log metrics
    logPerformanceMetrics([
        'accuracy' => $accuracy,
        'processing_time' => $avg_processing_time,
        'intervention_success' => $intervention_success_rate,
        'timestamp' => time()
    ]);
}
```

### 2. Model Validation

#### Validasi Konsistensi AI:
```php
function validateAIConsistency() {
    // Test dengan data sample
    $test_cases = getTestCases();
    
    foreach ($test_cases as $case) {
        $result = $wellnessAI->analyzeStudent($case['siswa_id']);
        
        // Compare dengan expected result
        $accuracy = compareResults($result, $case['expected']);
        
        if ($accuracy < 0.8) {
            // Alert untuk model drift
            alertModelDrift($case, $result);
        }
    }
}
```

---

## K. FUTURE ENHANCEMENTS

### 1. Advanced AI Features

#### Deep Learning Integration:
```php
// Neural Network untuk prediksi yang lebih akurat
class DeepWellnessAnalyzer {
    private $model;
    
    public function __construct() {
        // Load pre-trained model
        $this->model = loadTensorFlowModel('wellness_predictor.pb');
    }
    
    public function predictRisk($student_features) {
        // Convert features to tensor
        $input_tensor = $this->featuresToTensor($student_features);
        
        // Run prediction
        $prediction = $this->model->predict($input_tensor);
        
        return [
            'risk_probability' => $prediction[0],
            'confidence' => $prediction[1],
            'factors' => $prediction[2]
        ];
    }
}
```

### 2. Natural Language Processing

#### Auto-generate Narrative Reports:
```php
function generateNarrativeReport($analysis) {
    $nlp = new NLPProcessor();
    
    $template = "Siswa {nama} menunjukkan {akademik_status} dalam hal akademik " .
                "dengan skor {akademik_skor}. Tingkat kehadiran {kehadiran_status} " .
                "dengan persentase {kehadiran_skor}%. Berdasarkan analisis AI, " .
                "siswa berada pada tingkat risiko {risiko} dan memerlukan {intervensi}.";
    
    return $nlp->fillTemplate($template, $analysis);
}
```

### 3. Predictive Analytics

#### Prediksi Performa Future:
```php
function predictFuturePerformance($siswa_id, $months_ahead = 3) {
    // Ambil historical data
    $historical_data = getHistoricalData($siswa_id, 12); // 12 bulan terakhir
    
    // Time series forecasting
    $forecaster = new TimeSeriesForecaster();
    $forecaster->fit($historical_data);
    
    // Prediksi
    $prediction = $forecaster->predict($months_ahead);
    
    return [
        'predicted_academic_score' => $prediction['akademik'],
        'predicted_attendance_rate' => $prediction['kehadiran'],
        'confidence_interval' => $prediction['confidence'],
        'risk_trajectory' => $prediction['risk_trend']
    ];
}
```

---

## L. KESIMPULAN

Sistem AI Wellness dalam Aplikasi Guru SD ini merupakan solusi komprehensif untuk:

1. **Monitoring Otomatis**: Pemantauan kesejahteraan siswa secara real-time
2. **Early Warning System**: Deteksi dini siswa berisiko
3. **Personalized Interventions**: Rekomendasi yang disesuaikan dengan kondisi individual
4. **Data-Driven Decisions**: Keputusan berdasarkan analisis data yang objektif
5. **Continuous Improvement**: Sistem yang terus belajar dan berkembang

Dengan mengintegrasikan kecerdasan buatan dalam pengelolaan data siswa, guru dapat memberikan perhatian yang lebih tepat sasaran dan meningkatkan kualitas pendidikan secara keseluruhan.
