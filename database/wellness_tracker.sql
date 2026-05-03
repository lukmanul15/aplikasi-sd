-- Tabel untuk menyimpan data emosi siswa
CREATE TABLE IF NOT EXISTS `siswa_emosi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `siswa_id` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `emosi` enum('senang','sedih','marah','takut','cemas','netral') NOT NULL DEFAULT 'netral',
  `catatan` text,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `siswa_id` (`siswa_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel untuk menyimpan rekomendasi intervensi
CREATE TABLE IF NOT EXISTS `siswa_intervensi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `siswa_id` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `jenis` enum('akademik','kehadiran','emosi','perilaku') NOT NULL,
  `tingkat_risiko` enum('rendah','sedang','tinggi') NOT NULL DEFAULT 'rendah',
  `rekomendasi` text NOT NULL,
  `status` enum('baru','diproses','selesai') NOT NULL DEFAULT 'baru',
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `siswa_id` (`siswa_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel untuk menyimpan laporan perkembangan siswa
CREATE TABLE IF NOT EXISTS `siswa_perkembangan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `siswa_id` int(11) NOT NULL,
  `periode` varchar(20) NOT NULL,
  `akademik_skor` decimal(5,2) DEFAULT NULL,
  `kehadiran_skor` decimal(5,2) DEFAULT NULL,
  `emosi_skor` decimal(5,2) DEFAULT NULL,
  `perilaku_skor` decimal(5,2) DEFAULT NULL,
  `total_skor` decimal(5,2) DEFAULT NULL,
  `narasi` text,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `siswa_periode` (`siswa_id`,`periode`),
  KEY `siswa_id` (`siswa_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;