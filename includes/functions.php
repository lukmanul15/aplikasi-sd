<?php
require_once 'config/database.php';

// User functions
function getUserById($id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function authenticateUser($username, $password) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        return $user;
    }
    return false;
}

// Student functions
function getTotalSiswa() {
    global $pdo;
    $stmt = $pdo->query("SELECT COUNT(*) FROM siswa WHERE status = 'aktif'");
    return $stmt->fetchColumn();
}

function getSiswaByKelas($kelas) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM siswa WHERE kelas = ? AND status = 'aktif' ORDER BY nama");
    $stmt->execute([$kelas]);
    return $stmt->fetchAll();
}

function getSiswaById($id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM siswa WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

// Attendance functions
function getHadirHariIni() {
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM absensi WHERE tanggal = CURDATE() AND status = 'hadir'");
    $stmt->execute();
    return $stmt->fetchColumn();
}

function recordAttendance($siswa_id, $status, $emotion = null, $confidence = null, $is_spoofing = false, $created_by = null) {
    global $pdo;
    
    $stmt = $pdo->prepare("INSERT INTO absensi (siswa_id, tanggal, waktu_masuk, status, emotion_detected, confidence_score, is_spoofing, created_by) 
                          VALUES (?, CURDATE(), CURTIME(), ?, ?, ?, ?, ?) 
                          ON DUPLICATE KEY UPDATE 
                          waktu_masuk = CURTIME(), status = ?, emotion_detected = ?, confidence_score = ?, is_spoofing = ?");
    
    return $stmt->execute([$siswa_id, $status, $emotion, $confidence, $is_spoofing, $created_by, $status, $emotion, $confidence, $is_spoofing]);
}

function getAttendanceByDate($tanggal, $kelas = null) {
    global $pdo;
    
    $sql = "SELECT a.*, s.nama, s.nis, s.kelas 
            FROM absensi a 
            JOIN siswa s ON a.siswa_id = s.id 
            WHERE a.tanggal = ?";
    
    $params = [$tanggal];
    
    if ($kelas) {
        $sql .= " AND s.kelas = ?";
        $params[] = $kelas;
    }
    
    $sql .= " ORDER BY s.nama";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// Grade functions
function addGrade($siswa_id, $mata_pelajaran, $jenis_nilai, $nilai, $semester, $tahun_ajaran, $input_method = 'manual', $ai_confidence = null, $created_by = null) {
    global $pdo;
    
    $stmt = $pdo->prepare("INSERT INTO nilai (siswa_id, mata_pelajaran, jenis_nilai, nilai, tanggal, semester, tahun_ajaran, input_method, ai_confidence, created_by) 
                          VALUES (?, ?, ?, ?, CURDATE(), ?, ?, ?, ?, ?)");
    
    return $stmt->execute([$siswa_id, $mata_pelajaran, $jenis_nilai, $nilai, $semester, $tahun_ajaran, $input_method, $ai_confidence, $created_by]);
}

function getGradesBySiswa($siswa_id, $semester = null, $tahun_ajaran = null) {
    global $pdo;
    
    $sql = "SELECT * FROM nilai WHERE siswa_id = ?";
    $params = [$siswa_id];
    
    if ($semester) {
        $sql .= " AND semester = ?";
        $params[] = $semester;
    }
    
    if ($tahun_ajaran) {
        $sql .= " AND tahun_ajaran = ?";
        $params[] = $tahun_ajaran;
    }
    
    $sql .= " ORDER BY tanggal DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// Financial functions
function addFinancialRecord($siswa_id, $jenis, $jenis_transaksi, $jumlah, $keterangan = null, $created_by = null) {
    global $pdo;
    
    $stmt = $pdo->prepare("INSERT INTO keuangan_siswa (siswa_id, jenis, jenis_transaksi, jumlah, tanggal, keterangan, created_by) 
                          VALUES (?, ?, ?, ?, CURDATE(), ?, ?)");
    
    return $stmt->execute([$siswa_id, $jenis, $jenis_transaksi, $jumlah, $keterangan, $created_by]);
}

function getFinancialBalance($siswa_id, $jenis) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT 
                            SUM(CASE WHEN jenis_transaksi = 'masuk' THEN jumlah ELSE -jumlah END) as saldo
                          FROM keuangan_siswa 
                          WHERE siswa_id = ? AND jenis = ?");
    $stmt->execute([$siswa_id, $jenis]);
    $result = $stmt->fetch();
    return $result['saldo'] ?? 0;
}

// Wellness functions
function addWellnessRecord($siswa_id, $mood_score, $stress_level, $academic_performance, $attendance_rate, $behavioral_notes = null, $created_by = null) {
    global $pdo;
    
    // Calculate risk level based on various factors
    $risk_level = calculateRiskLevel($mood_score, $stress_level, $academic_performance, $attendance_rate);
    $intervention_needed = ($risk_level === 'tinggi');
    
    $stmt = $pdo->prepare("INSERT INTO wellness_tracking (siswa_id, tanggal, mood_score, stress_level, academic_performance, attendance_rate, behavioral_notes, risk_level, intervention_needed, created_by) 
                          VALUES (?, CURDATE(), ?, ?, ?, ?, ?, ?, ?, ?)");
    
    return $stmt->execute([$siswa_id, $mood_score, $stress_level, $academic_performance, $attendance_rate, $behavioral_notes, $risk_level, $intervention_needed, $created_by]);
}

function calculateRiskLevel($mood_score, $stress_level, $academic_performance, $attendance_rate) {
    $risk_score = 0;
    
    // Mood score (1-10, lower is worse)
    if ($mood_score <= 3) $risk_score += 3;
    elseif ($mood_score <= 5) $risk_score += 2;
    elseif ($mood_score <= 7) $risk_score += 1;
    
    // Stress level
    if ($stress_level === 'tinggi') $risk_score += 3;
    elseif ($stress_level === 'sedang') $risk_score += 1;
    
    // Academic performance (0-100)
    if ($academic_performance < 60) $risk_score += 3;
    elseif ($academic_performance < 75) $risk_score += 2;
    elseif ($academic_performance < 85) $risk_score += 1;
    
    // Attendance rate (0-100)
    if ($attendance_rate < 70) $risk_score += 3;
    elseif ($attendance_rate < 85) $risk_score += 2;
    elseif ($attendance_rate < 95) $risk_score += 1;
    
    if ($risk_score >= 6) return 'tinggi';
    elseif ($risk_score >= 3) return 'sedang';
    else return 'rendah';
}

// AI functions
function logAIActivity($module, $action, $input_data = null, $output_data = null, $confidence_score = null, $processing_time = null, $user_id = null) {
    global $pdo;
    
    $stmt = $pdo->prepare("INSERT INTO ai_logs (module, action, input_data, output_data, confidence_score, processing_time, user_id) 
                          VALUES (?, ?, ?, ?, ?, ?, ?)");
    
    return $stmt->execute([$module, $action, $input_data, $output_data, $confidence_score, $processing_time, $user_id]);
}

// Utility functions
function formatRupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

function formatTanggal($tanggal) {
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    
    $timestamp = strtotime($tanggal);
    $hari = date('d', $timestamp);
    $bulan_num = date('n', $timestamp);
    $tahun = date('Y', $timestamp);
    
    return $hari . ' ' . $bulan[$bulan_num] . ' ' . $tahun;
}

function sanitizeInput($input) {
    return htmlspecialchars(strip_tags(trim($input)));
}

function generateResponse($status, $message, $data = null) {
    return json_encode([
        'status' => $status,
        'message' => $message,
        'data' => $data
    ]);
}

// Face recognition functions (placeholder for AI integration)
function processFaceRecognition($image_path) {
    // This would integrate with actual face recognition API
    // For now, return mock data
    return [
        'face_detected' => true,
        'student_id' => null,
        'confidence' => 0.95,
        'emotion' => 'neutral',
        'is_spoofing' => false
    ];
}

function detectEmotion($image_path) {
    // This would integrate with emotion detection API
    // For now, return mock data
    $emotions = ['happy', 'sad', 'angry', 'neutral', 'surprised', 'fear'];
    return [
        'emotion' => $emotions[array_rand($emotions)],
        'confidence' => rand(70, 99) / 100
    ];
}
?>
