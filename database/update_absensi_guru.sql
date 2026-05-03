-- Update tabel absensi_guru untuk menambahkan kolom admin
ALTER TABLE absensi_guru 
ADD COLUMN keterangan_admin TEXT AFTER keterangan,
ADD COLUMN updated_by INT AFTER keterangan_admin,
ADD COLUMN updated_at TIMESTAMP NULL AFTER updated_by;

-- Tambahkan foreign key untuk updated_by
ALTER TABLE absensi_guru 
ADD FOREIGN KEY (updated_by) REFERENCES users(id);

-- Buat tabel guru jika belum ada
CREATE TABLE IF NOT EXISTS guru (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nip VARCHAR(50) UNIQUE NOT NULL,
    nama VARCHAR(100) NOT NULL,
    status ENUM('walikelas', 'mapel') NOT NULL,
    kelas VARCHAR(10),
    mata_pelajaran VARCHAR(50),
    jenis_kelamin ENUM('L', 'P') NOT NULL,
    tanggal_lahir DATE NOT NULL,
    alamat TEXT,
    no_hp VARCHAR(20),
    email VARCHAR(100),
    status_aktif ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Buat tabel absensi_guru jika belum ada
CREATE TABLE IF NOT EXISTS absensi_guru (
    id INT PRIMARY KEY AUTO_INCREMENT,
    guru_id INT NOT NULL,
    tanggal DATE NOT NULL,
    waktu_masuk TIME,
    waktu_keluar TIME,
    status ENUM('hadir', 'izin', 'sakit', 'alpha') NOT NULL,
    foto_path VARCHAR(255),
    keterangan TEXT,
    keterangan_admin TEXT,
    updated_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL,
    FOREIGN KEY (guru_id) REFERENCES guru(id) ON DELETE CASCADE,
    FOREIGN KEY (updated_by) REFERENCES users(id),
    UNIQUE KEY unique_guru_date (guru_id, tanggal)
);

-- Insert sample data guru (opsional)
INSERT IGNORE INTO guru (nip, nama, status, kelas, mata_pelajaran, jenis_kelamin, tanggal_lahir, alamat, no_hp, email) VALUES
('196501011990031001', 'Siti Nurhaliza, S.Pd', 'walikelas', '1A', 'Tematik', 'P', '1965-01-01', 'Jl. Pendidikan No. 1', '081234567890', 'siti.nurhaliza@sekolah.com'),
('197002021991032002', 'Ahmad Fauzi, S.Pd', 'walikelas', '2A', 'Tematik', 'L', '1970-02-02', 'Jl. Guru No. 2', '081234567891', 'ahmad.fauzi@sekolah.com'),
('198003031992033003', 'Dewi Sartika, S.Pd', 'mapel', NULL, 'Bahasa Inggris', 'P', '1980-03-03', 'Jl. Bahasa No. 3', '081234567892', 'dewi.sartika@sekolah.com'),
('197504041993034004', 'Budi Santoso, S.Pd', 'mapel', NULL, 'Penjaskes', 'L', '1975-04-04', 'Jl. Olahraga No. 4', '081234567893', 'budi.santoso@sekolah.com'),
('198205051994035005', 'Rina Kartika, S.Pd', 'walikelas', '3A', 'Tematik', 'P', '1982-05-05', 'Jl. Kelas No. 5', '081234567894', 'rina.kartika@sekolah.com');
