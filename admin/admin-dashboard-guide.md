# Dashboard Admin - Sistem Pencatatan Keuangan & Manajemen Siswa

## 📋 Overview

Dashboard Admin adalah pusat kontrol utama untuk sistem pencatatan keuangan dan manajemen siswa sekolah dasar. Dashboard ini menyediakan ringkasan data utama, menu shortcut, dan monitoring real-time untuk membantu guru dan admin mengelola data siswa secara efisien.

## 🎯 Fitur Utama

### 1. Ringkasan Data Utama
Dashboard menampilkan 4 kartu statistik utama:

- **Siswa Aktif**: Total jumlah siswa yang berstatus aktif
- **Nilai Rata-rata**: Rata-rata nilai siswa dalam 30 hari terakhir
- **Wellness Rendah**: Jumlah siswa dengan tingkat wellness yang memerlukan perhatian
- **Belum Bayar**: Jumlah siswa dengan tagihan tertunda atau saldo kas negatif

### 2. Menu Shortcut
Akses cepat ke fitur-fitur utama:

- **Keuangan**: Sistem pencatatan kas dan tabungan siswa
- **Transkrip Nilai**: Laporan nilai dan prestasi akademik
- **AI Wellness**: Sistem AI untuk monitoring kesehatan mental siswa
- **Wellness Manual**: Input manual data wellness siswa
- **Data Siswa**: Manajemen data siswa per kelas

### 3. Perkembangan Siswa
- Grafik perkembangan jumlah siswa dalam 6 bulan terakhir
- Statistik siswa masuk hari ini
- Rata-rata nilai terbaru

### 4. Aktivitas Terkini (Real-time)
- Feed aktivitas live yang menampilkan:
  - Kehadiran siswa terbaru
  - Nilai yang baru diinput
  - Update wellness tracking
- Auto-refresh setiap 45 detik

### 5. Data Siswa per Kelas
- Grid kartu menampilkan semua kelas
- Jumlah siswa per kelas
- Link langsung ke detail data siswa

## 🔧 Teknologi yang Digunakan

### Backend
- **PHP**: Server-side logic dan database queries
- **MySQL**: Database untuk menyimpan data siswa, keuangan, dan nilai
- **PDO**: Database abstraction layer untuk keamanan

### Frontend
- **HTML5 & CSS3**: Struktur dan styling responsif
- **JavaScript**: Interaktivitas dan real-time updates
- **Chart.js**: Visualisasi data dalam bentuk grafik
- **Font Awesome**: Icon library

### Database Tables
- `siswa`: Data utama siswa
- `keuangan_siswa`: Transaksi kas dan tabungan
- `nilai_siswa`, `nilai`, `nilai_ujian`: Data nilai dan prestasi
- `absensi`: Data kehadiran siswa
- `wellness_tracking`: Data kesehatan mental siswa

## 📊 Sistem Keuangan

### Modul KAS
- **Pencatatan Transaksi**: Input pemasukan dan pengeluaran kas
- **Saldo Real-time**: Monitoring saldo kas per siswa
- **Laporan Keuangan**: Generate laporan kas harian/bulanan
- **Validasi**: Sistem validasi untuk mencegah saldo negatif

### Modul Tabungan Siswa
- **Setoran**: Input setoran tabungan siswa
- **Penarikan**: Proses penarikan dengan validasi saldo
- **Saldo Tracking**: Monitor saldo tabungan per siswa
- **Riwayat Transaksi**: Log lengkap semua transaksi tabungan

## 🎓 Sistem Manajemen Siswa

### Data Siswa
- **Profil Lengkap**: NIS, nama, kelas, data orangtua
- **Status Aktif/Tidak Aktif**: Manajemen status siswa
- **Foto Siswa**: Upload dan manajemen foto profil
- **Face Encoding**: Data untuk sistem absensi facial recognition

### Manajemen Kelas
- **Tambah/Hapus Kelas**: Kelola kelas yang tersedia
- **Distribusi Siswa**: Lihat jumlah siswa per kelas
- **Filter Data**: Filter siswa berdasarkan kelas

## 🧠 AI Wellness System

### Monitoring Otomatis
- **Deteksi Risiko**: AI menganalisis pola akademik dan kehadiran
- **Scoring System**: Sistem penilaian wellness 0-100
- **Alert System**: Notifikasi untuk siswa berisiko tinggi

### Intervensi Recommendations
- **Rekomendasi Otomatis**: AI memberikan saran intervensi
- **Tracking Progress**: Monitor efektivitas intervensi
- **Laporan Wellness**: Generate laporan kesehatan mental siswa

## 🔄 Real-time Features

### Auto-refresh Data
- Statistik utama: Update setiap 30 detik
- Activity feed: Update setiap 45 detik
- Chart data: Update saat page reload

### AJAX Endpoints
- `/admin_dashboard.php?ajax=stats`: Get latest statistics
- `/admin_dashboard.php?ajax=recent_activities`: Get recent activities

## 📱 Responsive Design

### Mobile-First Approach
- Grid layout yang adaptif
- Touch-friendly navigation
- Bottom navigation bar untuk mobile

### Color Scheme
- **Primary**: Yellow gradient (sesuai logo sekolah)
- **Secondary**: Teal (#009688) untuk aksen
- **Status Colors**: Green (positif), Red (negatif), Orange (warning)

## 🔐 Security Features

### Data Protection
- **SQL Injection Prevention**: Menggunakan prepared statements
- **Session Management**: Validasi session untuk setiap request
- **Input Validation**: Sanitasi input dari user

### Access Control
- **Login Required**: Semua halaman memerlukan autentikasi
- **Role-based Access**: Kontrol akses berdasarkan jabatan user

## 📈 Performance Optimization

### Database Optimization
- **Indexed Queries**: Index pada kolom yang sering di-query
- **Efficient Joins**: Optimasi query dengan proper joins
- **Connection Pooling**: Reuse database connections

### Frontend Optimization
- **CSS Minification**: Compressed stylesheets
- **Lazy Loading**: Load data sesuai kebutuhan
- **Caching**: Browser caching untuk static assets

## 🚀 Installation & Setup

### Requirements
- PHP 7.4+
- MySQL 5.7+
- Web server (Apache/Nginx)
- Modern browser dengan JavaScript enabled

### Database Setup
1. Import `database/aplikasi_sd.sql`
2. Run `install.php` untuk setup awal
3. Configure database connection di `config/database.php`

### File Structure
```
/admin_dashboard.php          # Main dashboard file
/pilih_kelas.php             # Redirects to admin dashboard
/pilih_kelas_siswa.php       # Original class selection (backup)
/assets/css/dashboard.css    # Dashboard styles
/config/database.php         # Database configuration
/config/session.php          # Session management
```

## 🔧 Customization

### Adding New Statistics
1. Tambah query di bagian `$stats` array
2. Update HTML untuk menampilkan stat baru
3. Tambah styling CSS sesuai kebutuhan

### Modifying Real-time Updates
1. Edit fungsi `updateStats()` dan `updateActivities()` di JavaScript
2. Tambah endpoint AJAX baru jika diperlukan
3. Adjust interval refresh sesuai kebutuhan

## 📞 Support & Maintenance

### Regular Maintenance
- **Database Cleanup**: Hapus data lama secara berkala
- **Log Monitoring**: Monitor error logs dan performance
- **Backup**: Backup database dan files secara rutin

### Troubleshooting
- **Database Connection**: Check config/database.php
- **Permission Issues**: Verify file/folder permissions
- **JavaScript Errors**: Check browser console untuk debugging

---

**Developed by**: Augment Agent  
**Version**: 1.0  
**Last Updated**: 2025-07-24
