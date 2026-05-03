# Alur Sistem Fitur Data Siswa - Aplikasi Guru SD

## 1. INPUT DATA SISWA

### 1.1 Proses Input oleh Admin/Petugas
- **Akses**: Admin atau petugas dengan hak akses masuk ke halaman `datasiswa.php`
- **Form Input**: Sistem menyediakan form dengan field:
  - NIS (Nomor Induk Siswa) - wajib, unique
  - Nama Lengkap - wajib
  - Kelas - wajib
  - Jenis Kelamin (L/P)
  - Tanggal Lahir
  - Alamat
  - Nama Orang Tua
  - No. HP Orang Tua
  - Status (Aktif/Tidak Aktif)
  - Foto Siswa (opsional)

### 1.2 Proses Input Face Recognition
- **Upload Foto Wajah**: Untuk fitur absensi face recognition
- **Face Encoding**: Sistem otomatis mengkonversi foto menjadi face descriptor
- **Multiple Photos**: Dapat upload beberapa foto untuk akurasi yang lebih baik

## 2. VALIDASI DATA

### 2.1 Validasi Frontend (JavaScript)
- Validasi format data (email, tanggal, nomor)
- Cek field wajib telah diisi
- Validasi ukuran dan format file foto

### 2.2 Validasi Backend (PHP)
- **Unique Constraint**: Cek NIS tidak duplikat
- **Data Sanitization**: Membersihkan input dari karakter berbahaya
- **SQL Injection Prevention**: Menggunakan prepared statements
- **Business Rules**: Validasi sesuai aturan bisnis sekolah

## 3. PENYIMPANAN DATA

### 3.1 Database Storage
```sql
INSERT INTO siswa (nis, nama, kelas, jenis_kelamin, tanggal_lahir, 
                   alamat, nama_ortu, no_hp_ortu, status, face_encoding)
VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
```

### 3.2 File Storage
- **Foto Siswa**: Disimpan di `assets/images/students/`
- **Face Images**: Disimpan di `uploads/faces/{siswa_id}/`
- **Naming Convention**: `{siswa_id}_{timestamp}.{ext}`

## 4. PEMROSESAN DATA UNTUK FITUR LAIN

### 4.1 Integrasi dengan Sistem Absensi
- **Face Recognition**: Data face_encoding digunakan untuk identifikasi
- **Student Lookup**: Mencari siswa berdasarkan hasil face recognition
- **Attendance Recording**: Mencatat kehadiran dengan referensi ke siswa_id

### 4.2 Integrasi dengan Sistem Nilai
- **Grade Entry**: Siswa_id digunakan sebagai foreign key di tabel nilai
- **Academic Reports**: Menggabungkan data siswa dengan nilai akademik
- **Performance Tracking**: Monitoring perkembangan akademik siswa

### 4.3 Integrasi dengan Keuangan
- **Financial Records**: Siswa_id untuk mencatat kas dan tabungan
- **Transaction History**: Riwayat transaksi keuangan per siswa
- **Balance Calculation**: Perhitungan saldo kas dan tabungan

### 4.4 Integrasi dengan AI Wellness
- **Wellness Tracking**: Siswa_id untuk monitoring kesejahteraan
- **Risk Assessment**: AI menganalisis data untuk mendeteksi risiko
- **Intervention Recommendations**: Saran tindakan berdasarkan analisis

## 5. MANAJEMEN HAK AKSES

### 5.1 Admin/Petugas
- **Full Access**: CRUD (Create, Read, Update, Delete) semua data siswa
- **Batch Operations**: Import/export data siswa dalam jumlah besar
- **Advanced Filters**: Filter berdasarkan multiple criteria
- **Data Management**: Aktivasi/deaktivasi siswa, transfer kelas

### 5.2 Guru
- **Read Access**: Melihat data siswa di kelas yang diajar
- **Limited Update**: Update data tertentu (foto, catatan)
- **Attendance**: Akses untuk mencatat kehadiran siswa
- **Grade Entry**: Input nilai untuk mata pelajaran yang diajar

### 5.3 Siswa/Orang Tua (jika ada akses)
- **View Only**: Melihat data pribadi siswa
- **Profile Update**: Update data pribadi terbatas
- **Academic Records**: Melihat nilai dan laporan akademik
- **Financial Records**: Melihat riwayat kas dan tabungan

## 6. OPERASI PEMBARUAN DATA

### 6.1 Edit Data Siswa
```php
// Proses edit dengan validasi
if ($_POST['action'] == 'edit') {
    $stmt = $pdo->prepare("
        UPDATE siswa 
        SET nis = ?, nama = ?, kelas = ?, jenis_kelamin = ?, 
            tanggal_lahir = ?, alamat = ?, nama_ortu = ?, 
            no_hp_ortu = ?, status = ?
        WHERE id = ?
    ");
    $stmt->execute([$nis, $nama, $kelas, $jenis_kelamin, 
                    $tanggal_lahir, $alamat, $nama_ortu, 
                    $no_hp_ortu, $status, $siswa_id]);
}
```

### 6.2 Soft Delete Implementation
- **Status Change**: Mengubah status menjadi 'tidak_aktif' daripada menghapus
- **Data Preservation**: Mempertahankan data untuk riwayat dan laporan
- **Referential Integrity**: Mencegah error pada data terkait

### 6.3 Audit Trail
- **Change Logging**: Mencatat siapa, kapan, dan apa yang diubah
- **Version Control**: Menyimpan riwayat perubahan data
- **Rollback Capability**: Kemampuan mengembalikan data sebelumnya

## 7. LAPORAN DAN ANALISIS

### 7.1 Student Reports
- **Individual Reports**: Laporan per siswa dengan data lengkap
- **Class Reports**: Laporan per kelas dengan statistik
- **Academic Summary**: Ringkasan prestasi akademik
- **Attendance Summary**: Ringkasan kehadiran

### 7.2 Statistical Analysis
- **Demographic Analysis**: Analisis berdasarkan demografi
- **Performance Metrics**: Metrik kinerja akademik
- **Attendance Patterns**: Pola kehadiran siswa
- **Financial Reports**: Laporan keuangan kas dan tabungan

## 8. FITUR ADVANCED

### 8.1 Import/Export Data
- **Bulk Import**: Import data siswa dari file Excel/CSV
- **Data Validation**: Validasi data saat import
- **Error Reporting**: Laporan error dan data yang gagal diimport
- **Template Download**: Template Excel untuk import data

### 8.2 Face Recognition Integration
- **Training Dataset**: Mengelola dataset untuk training model
- **Model Updates**: Update model saat ada siswa baru
- **Recognition Accuracy**: Monitoring akurasi pengenalan wajah
- **Anti-Spoofing**: Deteksi upaya kecurangan dengan foto/video

### 8.3 AI-Powered Features
- **Wellness Monitoring**: AI menganalisis pola untuk kesejahteraan siswa
- **Risk Prediction**: Prediksi siswa yang berisiko bermasalah
- **Intervention Recommendations**: Rekomendasi tindakan preventif
- **Performance Prediction**: Prediksi performa akademik

## 9. KEAMANAN DATA

### 9.1 Data Protection
- **Encryption**: Enkripsi data sensitif
- **Access Control**: Kontrol akses berbasis role
- **Audit Logging**: Log semua akses dan perubahan data
- **Backup Strategy**: Strategi backup dan recovery

### 9.2 Privacy Compliance
- **Data Minimization**: Hanya menyimpan data yang diperlukan
- **Consent Management**: Mengelola persetujuan penggunaan data
- **Right to Erasure**: Hak untuk menghapus data
- **Data Portability**: Kemampuan export data siswa

## 10. MAINTENANCE DAN OPTIMASI

### 10.1 Database Maintenance
- **Index Optimization**: Optimasi index untuk performa query
- **Data Archiving**: Arsip data siswa lama
- **Cleanup Procedures**: Prosedur pembersihan data tidak terpakai
- **Performance Monitoring**: Monitoring performa database

### 10.2 System Updates
- **Schema Migration**: Migrasi skema database saat update
- **Data Migration**: Migrasi data saat perubahan struktur
- **Version Control**: Kontrol versi untuk perubahan sistem
- **Rollback Procedures**: Prosedur rollback jika terjadi error
