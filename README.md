# Aplikasi Guru SD - Sistem Manajemen Siswa Terintegrasi AI

## Overview Sistem

Aplikasi Guru SD adalah sistem manajemen siswa berbasis web yang dirancang khusus untuk guru sekolah dasar dengan nuansa warna kuning dan putih. Sistem ini mengintegrasikan teknologi kecerdasan buatan (AI) untuk mendukung berbagai aspek pengelolaan siswa, mulai dari absensi hingga analisis kesejahteraan siswa.

## Fitur Utama

### 1. Dashboard Mobile-Friendly
- **Desain Responsif**: Mengikuti tampilan mobile-first dengan nuansa kuning dan putih
- **Grid Menu Intuitif**: 8 menu utama dengan ikon yang mudah dikenali
- **Informasi Real-time**: Statistik kehadiran dan aktivitas sekolah
- **Navigasi Bottom**: Akses cepat ke fitur utama

### 2. Sistem Absensi dengan Face Recognition
- **Absensi Wajah Real-time**: Menggunakan kamera perangkat untuk mengenali wajah siswa
- **Deteksi Emosi**: Analisis ekspresi emosional siswa selama absensi
- **Anti-Spoofing**: Keamanan untuk mencegah kecurangan dengan foto/video palsu
- **Filter Pencatatan**: Berdasarkan kelas dan tanggal
- **Status Kehadiran**: Hadir, Sakit, Izin, Alpha dengan indikator visual

### 3. Input Nilai Multimodal
- **Input Manual**: Formulir digital untuk input nilai harian, UTS, dan UAS
- **Input Suara**: Dukungan untuk input nilai melalui perintah suara
- **AI Assisted**: Bantuan AI untuk validasi dan analisis nilai
- **Tracking Pencapaian**: Monitoring kompetensi pembelajaran siswa

### 4. Pencatatan Keuangan Siswa
- **Kas Kelas**: Pencatatan uang kas siswa dengan tracking masuk/keluar
- **Tabungan Siswa**: Monitoring tabungan individual siswa
- **Laporan Keuangan**: Ringkasan dan riwayat transaksi
- **Dashboard Saldo**: Visualisasi saldo real-time

### 5. AI Wellness Tracker
- **Analisis Performa Akademik**: Monitoring perkembangan nilai siswa
- **Pola Kehadiran**: Analisis tingkat kehadiran dan tren absensi
- **Deteksi Perubahan Emosi**: Tracking mood dan stress level siswa
- **Risk Assessment**: Identifikasi siswa yang memerlukan perhatian khusus
- **Rekomendasi Intervensi**: Saran tindakan untuk guru (konseling, remedial, dll)

### 6. Sistem Laporan Otomatis
- **Laporan Terpersonalisasi**: Generate laporan individual per siswa
- **Multiple Format**: Harian, mingguan, bulanan, semester
- **AI Analysis**: Analisis mendalam dengan rekomendasi
- **Export Options**: PDF, Excel, dan format lainnya

## Arsitektur Sistem

### Frontend
- **HTML5 + CSS3**: Struktur dan styling responsif
- **JavaScript ES6+**: Interaktivitas dan API calls
- **Progressive Web App**: Dukungan offline dan installable
- **Mobile-First Design**: Optimized untuk perangkat mobile

### Backend
- **PHP 8.0+**: Server-side logic dan API endpoints
- **MySQL 8.0+**: Database relational untuk penyimpanan data
- **PDO**: Database abstraction layer untuk keamanan
- **RESTful API**: Komunikasi frontend-backend

### Database Schema
```sql
- users: Data pengguna (guru/admin)
- siswa: Data siswa dan face encoding
- absensi: Record kehadiran dengan emotion detection
- nilai: Data nilai dengan AI confidence score
- keuangan_siswa: Transaksi kas dan tabungan
- pencapaian_pembelajaran: Tracking kompetensi
- wellness_tracking: Data kesejahteraan siswa
- laporan: Generated reports
- ai_logs: Activity logs untuk AI operations
```

## Integrasi AI

### 1. Face Recognition
- **Face Detection**: Deteksi wajah dari kamera real-time
- **Face Encoding**: Konversi wajah ke vector untuk matching
- **Student Identification**: Identifikasi siswa berdasarkan wajah
- **Confidence Scoring**: Tingkat kepercayaan pengenalan

### 2. Emotion Detection
- **Real-time Analysis**: Analisis emosi saat absensi
- **Emotion Categories**: Happy, sad, angry, neutral, surprised, fear
- **Confidence Metrics**: Skor kepercayaan deteksi emosi
- **Alert System**: Peringatan untuk emosi negatif

### 3. Anti-Spoofing
- **Liveness Detection**: Deteksi apakah wajah adalah orang hidup
- **Photo/Video Detection**: Identifikasi upaya spoofing dengan media
- **3D Analysis**: Analisis kedalaman untuk validasi

### 4. Wellness AI
- **Pattern Recognition**: Identifikasi pola dalam data siswa
- **Risk Prediction**: Prediksi risiko berdasarkan multiple factors
- **Intervention Recommendation**: Saran tindakan berdasarkan analisis
- **Trend Analysis**: Analisis tren jangka panjang

## Workflow Sistem

### 1. Alur Absensi
```
1. Guru membuka modul absensi
2. Pilih kelas dan tanggal
3. Aktifkan kamera untuk face recognition
4. Siswa menghadap kamera
5. Sistem mendeteksi wajah dan emosi
6. Validasi anti-spoofing
7. Record absensi dengan timestamp
8. Update statistik real-time
```

### 2. Alur Input Nilai
```
1. Guru pilih siswa dan mata pelajaran
2. Input nilai (manual/voice/AI-assisted)
3. Sistem validasi nilai dengan AI
4. Analisis dampak terhadap performa
5. Update pencapaian pembelajaran
6. Generate rekomendasi jika diperlukan
```

### 3. Alur Wellness Tracking
```
1. Sistem collect data dari berbagai modul
2. AI analisis performa, kehadiran, emosi
3. Calculate risk level (rendah/sedang/tinggi)
4. Generate intervention recommendations
5. Alert guru jika diperlukan tindakan
6. Update wellness dashboard
```

## Keamanan Sistem

### 1. Authentication & Authorization
- **Session Management**: Secure session handling
- **Role-based Access**: Pembatasan akses berdasarkan role
- **Password Hashing**: Bcrypt untuk keamanan password
- **CSRF Protection**: Perlindungan dari serangan CSRF

### 2. Data Security
- **Input Validation**: Sanitasi semua input pengguna
- **SQL Injection Prevention**: Prepared statements
- **XSS Protection**: Output encoding
- **File Upload Security**: Validasi tipe dan ukuran file

### 3. Privacy Protection
- **Data Encryption**: Enkripsi data sensitif
- **Face Data Protection**: Secure storage untuk face encoding
- **GDPR Compliance**: Sesuai regulasi perlindungan data
- **Audit Trail**: Log semua aktivitas penting

## Instalasi dan Setup

### 1. Requirements
- PHP 8.0 atau lebih tinggi
- MySQL 8.0 atau lebih tinggi
- Apache/Nginx web server
- Extension: PDO, GD, OpenSSL
- Browser modern dengan camera support

### 2. Installation Steps
```bash
1. Clone/download source code ke web directory
2. Akses http://localhost/Aplikasi-SD/install.php
3. Sistem akan create database dan tables otomatis
4. Login dengan admin/admin123
5. Mulai menggunakan aplikasi
```

### 3. Configuration
- Database settings di `config/database.php`
- AI API endpoints di `config/ai.php`
- Upload directories di `assets/images/`

## User Interface Design

### 1. Color Scheme
- **Primary**: #FFD54F (Kuning cerah)
- **Secondary**: #FFF176 (Kuning muda)
- **Background**: #FFFFFF (Putih)
- **Text**: #333333 (Abu gelap)
- **Accent Colors**: Berbagai warna untuk kategori menu

### 2. Typography
- **Font Family**: Segoe UI, system fonts
- **Hierarchy**: Clear heading dan body text
- **Readability**: Optimal contrast ratio

### 3. Layout
- **Mobile-First**: Responsive design
- **Grid System**: Flexible grid untuk berbagai screen size
- **Navigation**: Bottom navigation untuk akses cepat
- **Cards**: Card-based layout untuk konten

## API Documentation

### 1. Authentication Endpoints
- `POST /api/login.php` - User login
- `POST /api/logout.php` - User logout
- `GET /api/user.php` - Get current user info

### 2. Student Management
- `GET /api/students.php` - Get students list
- `POST /api/students.php` - Add new student
- `PUT /api/students/{id}.php` - Update student
- `DELETE /api/students/{id}.php` - Delete student

### 3. Attendance System
- `POST /api/attendance.php` - Record attendance
- `GET /api/attendance.php` - Get attendance data
- `POST /api/face-recognition.php` - Face recognition API

### 4. Grading System
- `POST /api/grades.php` - Add grade
- `GET /api/grades.php` - Get grades
- `POST /api/voice-input.php` - Voice to text conversion

## Maintenance dan Support

### 1. Database Maintenance
- Regular backup schedule
- Index optimization
- Data archiving untuk performa

### 2. AI Model Updates
- Periodic model retraining
- Performance monitoring
- Accuracy improvement

### 3. Security Updates
- Regular security patches
- Vulnerability assessments
- Penetration testing

## Future Enhancements

### 1. Advanced AI Features
- Predictive analytics untuk academic performance
- Natural language processing untuk laporan
- Computer vision untuk behavior analysis

### 2. Integration Capabilities
- LMS integration
- Parent portal
- Government reporting systems

### 3. Mobile Applications
- Native iOS/Android apps
- Offline synchronization
- Push notifications

---

**Developed by**: Tim Pengembang Aplikasi Guru SD
**Version**: 1.0.0
**Last Updated**: 2024
**License**: Proprietary
