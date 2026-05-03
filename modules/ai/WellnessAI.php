<?php
/**
 * WellnessAI - Kelas untuk menganalisis data siswa dan memberikan rekomendasi
 */
class WellnessAI {
    private $pdo;
    
    /**
     * Konstruktor
     * 
     * @param PDO $pdo Koneksi database
     */
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Menganalisis data siswa dan memberikan skor wellness
     * 
     * @param int $siswa_id ID siswa
     * @return array Data wellness siswa
     */
    public function analyzeStudent($siswa_id) {
        $result = [
            'akademik_skor' => 0,
            'kehadiran_skor' => 0,
            'risiko' => 'rendah',
            'rekomendasi' => []
        ];
        
        // Analisis akademik
        $akademik = $this->analyzeAcademic($siswa_id);
        $result['akademik_skor'] = $akademik['skor'];
        
        // Analisis kehadiran
        $kehadiran = $this->analyzeAttendance($siswa_id);
        $result['kehadiran_skor'] = $kehadiran['skor'];
        
        // Tentukan tingkat risiko
        if ($result['akademik_skor'] < 60 || $result['kehadiran_skor'] < 70) {
            $result['risiko'] = 'tinggi';
        } else if ($result['akademik_skor'] < 75 || $result['kehadiran_skor'] < 85) {
            $result['risiko'] = 'sedang';
        }
        
        // Generate rekomendasi
        $result['rekomendasi'] = $this->generateRecommendations($result);
        
        return $result;
    }
    
    /**
     * Menganalisis data akademik siswa
     * 
     * @param int $siswa_id ID siswa
     * @return array Data akademik
     */
    private function analyzeAcademic($siswa_id) {
        $result = ['skor' => 0, 'trend' => 'stabil', 'data' => []];
        
        try {
            // Ambil nilai rata-rata
            $stmt = $this->pdo->prepare("
                SELECT AVG(nilai) as rata_nilai 
                FROM nilai_siswa 
                WHERE siswa_id = ? 
                GROUP BY siswa_id
            ");
            $stmt->execute([$siswa_id]);
            $data = $stmt->fetch();
            
            if ($data) {
                $result['skor'] = $data['rata_nilai'];
            }
            
            // Analisis trend (nilai 3 bulan terakhir vs sebelumnya)
            $stmt = $this->pdo->prepare("
                SELECT AVG(nilai) as rata_nilai, 
                       MONTH(created_at) as bulan,
                       YEAR(created_at) as tahun
                FROM nilai_siswa 
                WHERE siswa_id = ? 
                GROUP BY YEAR(created_at), MONTH(created_at)
                ORDER BY YEAR(created_at) DESC, MONTH(created_at) DESC
                LIMIT 6
            ");
            $stmt->execute([$siswa_id]);
            $monthly_data = $stmt->fetchAll();
            
            if (count($monthly_data) >= 2) {
                $recent_avg = 0;
                $previous_avg = 0;
                
                // Rata-rata 3 bulan terakhir
                $count = 0;
                for ($i = 0; $i < min(3, count($monthly_data)); $i++) {
                    $recent_avg += $monthly_data[$i]['rata_nilai'];
                    $count++;
                }
                $recent_avg = $count > 0 ? $recent_avg / $count : 0;
                
                // Rata-rata 3 bulan sebelumnya
                $count = 0;
                for ($i = 3; $i < min(6, count($monthly_data)); $i++) {
                    $previous_avg += $monthly_data[$i]['rata_nilai'];
                    $count++;
                }
                $previous_avg = $count > 0 ? $previous_avg / $count : 0;
                
                // Tentukan trend
                if ($recent_avg > $previous_avg * 1.05) {
                    $result['trend'] = 'naik';
                    $result['trend_value'] = round(($recent_avg - $previous_avg) / $previous_avg * 100, 1);
                } else if ($recent_avg < $previous_avg * 0.95) {
                    $result['trend'] = 'turun';
                    $result['trend_value'] = round(($previous_avg - $recent_avg) / $previous_avg * 100, 1);
                }
            }
            
            $result['data'] = $monthly_data;
        } catch (PDOException $e) {
            // Error handling
        }
        
        return $result;
    }
    
    /**
     * Menganalisis data kehadiran siswa
     * 
     * @param int $siswa_id ID siswa
     * @return array Data kehadiran
     */
    private function analyzeAttendance($siswa_id) {
        $result = ['skor' => 0, 'trend' => 'stabil', 'data' => []];
        
        try {
            // Ambil data kehadiran
            $stmt = $this->pdo->prepare("
                SELECT 
                    COUNT(CASE WHEN status = 'hadir' THEN 1 END) as jumlah_hadir,
                    COUNT(*) as total_absensi
                FROM absensi 
                WHERE siswa_id = ? 
                GROUP BY siswa_id
            ");
            $stmt->execute([$siswa_id]);
            $data = $stmt->fetch();
            
            if ($data && $data['total_absensi'] > 0) {
                $result['skor'] = ($data['jumlah_hadir'] / $data['total_absensi']) * 100;
            }
            
            // Analisis trend (kehadiran bulan ini vs bulan lalu)
            $stmt = $this->pdo->prepare("
                SELECT 
                    MONTH(tanggal) as bulan,
                    YEAR(tanggal) as tahun,
                    COUNT(CASE WHEN status = 'hadir' THEN 1 END) as jumlah_hadir,
                    COUNT(*) as total_absensi
                FROM absensi 
                WHERE siswa_id = ? 
                GROUP BY YEAR(tanggal), MONTH(tanggal)
                ORDER BY YEAR(tanggal) DESC, MONTH(tanggal) DESC
                LIMIT 3
            ");
            $stmt->execute([$siswa_id]);
            $monthly_data = $stmt->fetchAll();
            
            if (count($monthly_data) >= 2) {
                $current_month = $monthly_data[0];
                $previous_month = $monthly_data[1];
                
                $current_rate = $current_month['total_absensi'] > 0 ? 
                    ($current_month['jumlah_hadir'] / $current_month['total_absensi']) * 100 : 0;
                
                $previous_rate = $previous_month['total_absensi'] > 0 ? 
                    ($previous_month['jumlah_hadir'] / $previous_month['total_absensi']) * 100 : 0;
                
                // Tentukan trend
                if ($current_rate > $previous_rate * 1.05) {
                    $result['trend'] = 'naik';
                    $result['trend_value'] = round($current_rate - $previous_rate, 1);
                } else if ($current_rate < $previous_rate * 0.95) {
                    $result['trend'] = 'turun';
                    $result['trend_value'] = round($previous_rate - $current_rate, 1);
                }
            }
            
            $result['data'] = $monthly_data;
        } catch (PDOException $e) {
            // Error handling
        }
        
        return $result;
    }
    
    /**
     * Generate rekomendasi berdasarkan analisis
     * 
     * @param array $analysis Hasil analisis
     * @return array Rekomendasi
     */
    private function generateRecommendations($analysis) {
        $recommendations = [];
        
        // Rekomendasi akademik
        if ($analysis['akademik_skor'] < 60) {
            $recommendations[] = [
                'jenis' => 'akademik',
                'tingkat_risiko' => 'tinggi',
                'rekomendasi' => 'Siswa memerlukan program remedial intensif dan pendampingan khusus untuk meningkatkan nilai akademik yang sangat rendah.'
            ];
        } else if ($analysis['akademik_skor'] < 75) {
            $recommendations[] = [
                'jenis' => 'akademik',
                'tingkat_risiko' => 'sedang',
                'rekomendasi' => 'Siswa memerlukan bimbingan tambahan untuk mata pelajaran tertentu dan pemantauan kemajuan secara berkala.'
            ];
        }
        
        // Rekomendasi kehadiran
        if ($analysis['kehadiran_skor'] < 70) {
            $recommendations[] = [
                'jenis' => 'kehadiran',
                'tingkat_risiko' => 'tinggi',
                'rekomendasi' => 'Perlu komunikasi intensif dengan orang tua dan kunjungan rumah untuk mengatasi masalah kehadiran yang sangat rendah.'
            ];
        } else if ($analysis['kehadiran_skor'] < 85) {
            $recommendations[] = [
                'jenis' => 'kehadiran',
                'tingkat_risiko' => 'sedang',
                'rekomendasi' => 'Perlu pemantauan kehadiran harian dan komunikasi rutin dengan orang tua untuk meningkatkan kehadiran.'
            ];
        }
        
        return $recommendations;
    }
    
    /**
     * Menyimpan rekomendasi intervensi untuk siswa
     * 
     * @param int $siswa_id ID siswa
     * @param array $recommendations Rekomendasi
     * @param int $user_id ID user yang membuat rekomendasi
     * @return bool Berhasil atau tidak
     */
    public function saveInterventions($siswa_id, $recommendations, $user_id) {
        if (empty($recommendations)) {
            return true;
        }
        
        try {
            $this->pdo->beginTransaction();
            
            foreach ($recommendations as $rec) {
                $stmt = $this->pdo->prepare("
                    INSERT INTO siswa_intervensi (siswa_id, tanggal, jenis, tingkat_risiko, rekomendasi, status, created_by)
                    VALUES (?, CURDATE(), ?, ?, ?, 'baru', ?)
                ");
                $stmt->execute([
                    $siswa_id, 
                    $rec['jenis'], 
                    $rec['tingkat_risiko'], 
                    $rec['rekomendasi'], 
                    $user_id
                ]);
            }
            
            $this->pdo->commit();
            return true;
        } catch (PDOException $e) {
            $this->pdo->rollBack();
            return false;
        }
    }
    
    /**
     * Generate laporan perkembangan siswa
     * 
     * @param int $siswa_id ID siswa
     * @return string Laporan perkembangan
     */
    public function generateProgressReport($siswa_id) {
        // Ambil data siswa
        $stmt = $this->pdo->prepare("SELECT nama, nis, kelas FROM siswa WHERE id = ?");
        $stmt->execute([$siswa_id]);
        $siswa = $stmt->fetch();
        
        if (!$siswa) {
            return "Siswa tidak ditemukan.";
        }
        
        // Analisis data siswa
        $analysis = $this->analyzeStudent($siswa_id);
        
        // Generate laporan
        $laporan = "Laporan Perkembangan Siswa: " . $siswa['nama'] . " (" . $siswa['nis'] . ")\n\n";
        
        // Bagian akademik
        $laporan .= "Akademik: ";
        if ($analysis['akademik_skor'] >= 85) {
            $laporan .= "Sangat Baik. Siswa menunjukkan prestasi akademik yang konsisten di atas rata-rata kelas.";
        } else if ($analysis['akademik_skor'] >= 75) {
            $laporan .= "Baik. Siswa menunjukkan kemampuan akademik yang memadai sesuai dengan standar kelas.";
        } else if ($analysis['akademik_skor'] >= 60) {
            $laporan .= "Cukup. Siswa memerlukan perhatian tambahan untuk meningkatkan prestasi akademik.";
        } else {
            $laporan .= "Kurang. Siswa memerlukan program remedial dan pendampingan intensif untuk mengejar ketertinggalan akademik.";
        }
        
        // Bagian kehadiran
        $laporan .= "\n\nKehadiran: ";
        if ($analysis['kehadiran_skor'] >= 90) {
            $laporan .= "Sangat Baik. Siswa memiliki tingkat kehadiran yang sangat tinggi dan konsisten.";
        } else if ($analysis['kehadiran_skor'] >= 85) {
            $laporan .= "Baik. Siswa memiliki tingkat kehadiran yang baik sesuai dengan standar sekolah.";
        } else if ($analysis['kehadiran_skor'] >= 70) {
            $laporan .= "Cukup. Siswa memiliki beberapa ketidakhadiran yang perlu diperhatikan.";
        } else {
            $laporan .= "Kurang. Siswa memiliki tingkat ketidakhadiran yang tinggi yang dapat mempengaruhi proses pembelajaran.";
        }
        
        // Bagian rekomendasi
        $laporan .= "\n\nRekomendasi: ";
        if (!empty($analysis['rekomendasi'])) {
            foreach ($analysis['rekomendasi'] as $index => $rec) {
                $laporan .= "\n" . ($index + 1) . ". " . $rec['rekomendasi'];
            }
        } else {
            $laporan .= "Siswa menunjukkan perkembangan yang baik dan tidak memerlukan intervensi khusus saat ini.";
        }
        
        return $laporan;
    }
    
    /**
     * Menganalisis seluruh siswa dalam kelas dan mendeteksi siswa berisiko
     * 
     * @param string $kelas Kelas
     * @return array Daftar siswa berisiko
     */
    public function detectAtRiskStudents($kelas) {
        $at_risk_students = [];
        
        try {
            // Ambil daftar siswa dalam kelas
            $stmt = $this->pdo->prepare("SELECT id, nama, nis FROM siswa WHERE kelas = ? AND status = 'aktif'");
            $stmt->execute([$kelas]);
            $students = $stmt->fetchAll();
            
            foreach ($students as $student) {
                $analysis = $this->analyzeStudent($student['id']);
                
                // Deteksi siswa berisiko
                if ($analysis['risiko'] == 'tinggi') {
                    $at_risk_students[] = [
                        'siswa' => $student,
                        'analysis' => $analysis
                    ];
                }
            }
        } catch (PDOException $e) {
            // Error handling
        }
        
        return $at_risk_students;
    }
    
    /**
     * Menganalisis tren kelas secara keseluruhan
     * 
     * @param string $kelas Kelas
     * @return array Tren kelas
     */
    public function analyzeClassTrends($kelas) {
        $result = [
            'akademik' => ['skor' => 0, 'trend' => 'stabil'],
            'kehadiran' => ['skor' => 0, 'trend' => 'stabil'],
            'risiko_tinggi' => 0,
            'risiko_sedang' => 0,
            'risiko_rendah' => 0
        ];
        
        try {
            // Ambil daftar siswa dalam kelas
            $stmt = $this->pdo->prepare("SELECT id FROM siswa WHERE kelas = ? AND status = 'aktif'");
            $stmt->execute([$kelas]);
            $students = $stmt->fetchAll();
            
            if (empty($students)) {
                return $result;
            }
            
            $total_akademik = 0;
            $total_kehadiran = 0;
            
            foreach ($students as $student) {
                $analysis = $this->analyzeStudent($student['id']);
                
                $total_akademik += $analysis['akademik_skor'];
                $total_kehadiran += $analysis['kehadiran_skor'];
                
                // Hitung jumlah siswa per tingkat risiko
                if ($analysis['risiko'] == 'tinggi') {
                    $result['risiko_tinggi']++;
                } else if ($analysis['risiko'] == 'sedang') {
                    $result['risiko_sedang']++;
                } else {
                    $result['risiko_rendah']++;
                }
            }
            
            $count = count($students);
            $result['akademik']['skor'] = $count > 0 ? $total_akademik / $count : 0;
            $result['kehadiran']['skor'] = $count > 0 ? $total_kehadiran / $count : 0;
            
            // Analisis tren akademik kelas (bulan ini vs bulan lalu)
            $stmt = $this->pdo->prepare("
                SELECT 
                    AVG(nilai) as rata_nilai,
                    MONTH(created_at) as bulan,
                    YEAR(created_at) as tahun
                FROM nilai_siswa ns
                JOIN siswa s ON ns.siswa_id = s.id
                WHERE s.kelas = ?
                GROUP BY YEAR(created_at), MONTH(created_at)
                ORDER BY YEAR(created_at) DESC, MONTH(created_at) DESC
                LIMIT 2
            ");
            $stmt->execute([$kelas]);
            $academic_trends = $stmt->fetchAll();
            
            if (count($academic_trends) >= 2) {
                $current = $academic_trends[0]['rata_nilai'];
                $previous = $academic_trends[1]['rata_nilai'];
                
                if ($current > $previous * 1.05) {
                    $result['akademik']['trend'] = 'naik';
                    $result['akademik']['trend_value'] = round(($current - $previous) / $previous * 100, 1);
                } else if ($current < $previous * 0.95) {
                    $result['akademik']['trend'] = 'turun';
                    $result['akademik']['trend_value'] = round(($previous - $current) / $previous * 100, 1);
                }
            }
        } catch (PDOException $e) {
            // Error handling
        }
        
        return $result;
    }
}