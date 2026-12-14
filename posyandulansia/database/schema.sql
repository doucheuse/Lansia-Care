-- Skema Database Sistem Lansia Care (Posyandu Lansia Kalurahan Bausasran)
-- Charset: utf8mb4 untuk dukungan penuh Bahasa Indonesia & Jawa

DROP DATABASE IF EXISTS `lansia_care`;
CREATE DATABASE `lansia_care`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `lansia_care`;

-- 1. Tabel Profil Warga Lansia (Data KMS & Pemantauan Posyandu)
CREATE TABLE IF NOT EXISTS `lansia_profiles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_warga` VARCHAR(20) NOT NULL,
  `nama_lengkap` VARCHAR(120) NOT NULL,
  `tahun_lahir` SMALLINT UNSIGNED NOT NULL,
  `jenis_kelamin` ENUM('L', 'P') NOT NULL DEFAULT 'P',
  `wilayah_rw` VARCHAR(30) NOT NULL,
  `alamat_ringkas` VARCHAR(200) DEFAULT NULL,
  `kontak_darurat` VARCHAR(60) DEFAULT NULL,
  `kategori_kemandirian` ENUM('Kategori A - Mandiri', 'Kategori B - Ketergantungan Ringan', 'Perlu Pendampingan') NOT NULL DEFAULT 'Kategori A - Mandiri',
  `catatan_kondisi` VARCHAR(255) DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_lansia_kode` (`kode_warga`),
  KEY `idx_lansia_rw` (`wilayah_rw`),
  KEY `idx_lansia_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabel Pengguna Sistem (pengelola = Kader, user = Lansia / Wali)
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `phone` VARCHAR(25) DEFAULT NULL,
  `nama_lengkap` VARCHAR(120) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('pengelola', 'user') NOT NULL DEFAULT 'user',
  `wilayah_rw` VARCHAR(30) DEFAULT NULL,
  `linked_lansia_id` INT UNSIGNED DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`),
  UNIQUE KEY `uq_users_phone` (`phone`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role`),
  KEY `idx_users_lansia` (`linked_lansia_id`),
  CONSTRAINT `fk_users_lansia`
    FOREIGN KEY (`linked_lansia_id`) REFERENCES `lansia_profiles` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabel Catatan Pemeriksaan Kesehatan / KMS Digital (HealthRecord)
CREATE TABLE IF NOT EXISTS `health_records` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `lansia_id` INT UNSIGNED NOT NULL,
  `recorded_by` INT UNSIGNED DEFAULT NULL,
  `tanggal_periksa` DATE NOT NULL,
  `berat_badan_kg` DECIMAL(5,1) NOT NULL,
  `tinggi_badan_cm` DECIMAL(5,1) DEFAULT NULL,
  `lingkar_pinggang_cm` DECIMAL(5,1) DEFAULT NULL,
  `imt` DECIMAL(4,1) DEFAULT NULL,
  `tekanan_sistolik` SMALLINT UNSIGNED NOT NULL,
  `tekanan_diastolik` SMALLINT UNSIGNED NOT NULL,
  `gula_darah_mgdl` SMALLINT UNSIGNED DEFAULT NULL,
  `kolesterol_mgdl` SMALLINT UNSIGNED DEFAULT NULL,
  `asam_urat_mgdl` DECIMAL(4,1) DEFAULT NULL,
  `skor_mna` TINYINT UNSIGNED DEFAULT NULL,
  `kategori_barthel` ENUM('Kategori A - Mandiri', 'Kategori B - Ketergantungan Ringan', 'Perlu Pendampingan') NOT NULL DEFAULT 'Kategori A - Mandiri',
  `gejala_tbc_count` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `status_rujukan` ENUM('Tidak Perlu', 'Pantau Kader', 'Rujuk Puskesmas') NOT NULL DEFAULT 'Tidak Perlu',
  `catatan_kader` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hr_lansia_date` (`lansia_id`, `tanggal_periksa`),
  KEY `idx_hr_rujukan` (`status_rujukan`),
  CONSTRAINT `fk_hr_lansia`
    FOREIGN KEY (`lansia_id`) REFERENCES `lansia_profiles` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_hr_kader`
    FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabel Basis Pengetahuan Resmi Posyandu (KnowledgeDocument)
CREATE TABLE IF NOT EXISTS `posyandu_knowledge` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `km_code` VARCHAR(16) NOT NULL,
  `title` VARCHAR(180) NOT NULL,
  `category` VARCHAR(100) NOT NULL,
  `subcategory` VARCHAR(100) NOT NULL DEFAULT '',
  `keywords` TEXT NOT NULL,
  `content` TEXT NOT NULL,
  `extra_note` TEXT DEFAULT NULL,
  `knowledge_type` ENUM('Explicit', 'Tacit', 'Campuran') NOT NULL DEFAULT 'Explicit',
  `owner_source` VARCHAR(150) NOT NULL,
  `target_audience` VARCHAR(100) NOT NULL DEFAULT 'Lansia',
  `validation_status` ENUM('Disetujui', 'Cek ulang') NOT NULL DEFAULT 'Cek ulang',
  `is_quick_prompt` TINYINT(1) NOT NULL DEFAULT 0,
  `quick_prompt_label` VARCHAR(120) DEFAULT NULL,
  `quick_prompt_icon` VARCHAR(50) DEFAULT 'help',
  `updated_by` INT UNSIGNED DEFAULT NULL,
  `updated_at` DATE NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_knowledge_km_code` (`km_code`),
  KEY `idx_knowledge_status` (`validation_status`),
  KEY `idx_knowledge_category` (`category`),
  KEY `idx_knowledge_quick_prompt` (`is_quick_prompt`),
  CONSTRAINT `fk_knowledge_updated_by`
    FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tabel Log Pertanyaan Warga Anonim (QuestionLog - UU PDP: tanpa NIK/KK)
CREATE TABLE IF NOT EXISTS `question_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `question_text` TEXT NOT NULL,
  `input_mode` ENUM('text', 'voice') NOT NULL DEFAULT 'text',
  `matched_km_code` VARCHAR(16) DEFAULT NULL,
  `matched_category` VARCHAR(100) DEFAULT NULL,
  `bot_response` TEXT NOT NULL,
  `is_answered` TINYINT(1) NOT NULL DEFAULT 0,
  `is_medical_guardrail` TINYINT(1) NOT NULL DEFAULT 0,
  `escalated_to_wa` TINYINT(1) NOT NULL DEFAULT 0,
  `follow_up_status` ENUM('Terjawab', 'Perlu Tindak Lanjut', 'Selesai Ditindaklanjuti') NOT NULL DEFAULT 'Terjawab',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_logs_answered` (`is_answered`),
  KEY `idx_logs_follow_up` (`follow_up_status`),
  KEY `idx_logs_created_at` (`created_at`),
  CONSTRAINT `fk_logs_km_code`
    FOREIGN KEY (`matched_km_code`) REFERENCES `posyandu_knowledge` (`km_code`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Tabel Jadwal Kegiatan Posyandu Lansia
CREATE TABLE IF NOT EXISTS `jadwal_posyandu` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `judul_kegiatan` VARCHAR(160) NOT NULL,
  `tanggal_kegiatan` DATE NOT NULL,
  `jam_mulai` TIME NOT NULL,
  `jam_selesai` TIME NOT NULL,
  `wilayah_rw` VARCHAR(40) NOT NULL,
  `nama_lokasi` VARCHAR(160) NOT NULL,
  `alamat_detail` VARCHAR(255) NOT NULL,
  `layanan_tersedia` VARCHAR(255) NOT NULL DEFAULT 'Cek tensi, timbang berat badan, gula darah, dan konseling gizi',
  `fasilitas_akses` VARCHAR(255) NOT NULL DEFAULT 'Lantai dasar, ramah kursi roda, kursi tunggu tersedia',
  `maps_url` VARCHAR(255) NOT NULL,
  `tema_kegiatan` VARCHAR(160) DEFAULT NULL,
  `status` ENUM('Akan Datang', 'Selesai', 'Dibatalkan') NOT NULL DEFAULT 'Akan Datang',
  `created_by` INT UNSIGNED DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_jadwal_tanggal_status` (`tanggal_kegiatan`, `status`),
  CONSTRAINT `fk_jadwal_created_by`
    FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Tabel Pengumuman Resmi Posyandu (Announcements)
CREATE TABLE IF NOT EXISTS `announcements` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(180) NOT NULL,
  `content` TEXT NOT NULL,
  `category_badge` VARCHAR(60) NOT NULL DEFAULT 'Penting',
  `is_pinned` TINYINT(1) NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `published_at` DATE NOT NULL,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ann_active_pinned` (`is_active`, `is_pinned`, `published_at`),
  CONSTRAINT `fk_ann_created_by`
    FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Tabel Konfirmasi Kehadiran Posyandu (Non-sensitif)
CREATE TABLE IF NOT EXISTS `konfirmasi_kehadiran` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `jadwal_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `nama_panggilan` VARCHAR(80) NOT NULL,
  `wilayah_rw` VARCHAR(30) NOT NULL,
  `catatan_non_medis` VARCHAR(200) DEFAULT NULL,
  `status_hadir` ENUM('Terdaftar', 'Hadir', 'Batal') NOT NULL DEFAULT 'Terdaftar',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_kehadiran_jadwal` (`jadwal_id`),
  KEY `idx_kehadiran_user` (`user_id`),
  CONSTRAINT `fk_kehadiran_jadwal`
    FOREIGN KEY (`jadwal_id`) REFERENCES `jadwal_posyandu` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_kehadiran_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Tabel Kontak Kader Posyandu, Faskes & Darurat
CREATE TABLE IF NOT EXISTS `kontak_layanan` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kategori` ENUM('kader', 'faskes', 'darurat', 'kelurahan') NOT NULL DEFAULT 'kader',
  `nama_kontak` VARCHAR(140) NOT NULL,
  `peran_atau_subjudul` VARCHAR(150) NOT NULL,
  `wilayah_rw` VARCHAR(60) DEFAULT NULL,
  `telepon` VARCHAR(30) NOT NULL,
  `whatsapp` VARCHAR(30) DEFAULT NULL,
  `pesan_wa_default` VARCHAR(255) DEFAULT NULL,
  `alamat` VARCHAR(220) DEFAULT NULL,
  `jam_layanan` VARCHAR(120) DEFAULT NULL,
  `maps_url` VARCHAR(255) DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `urutan` INT NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_kontak_kategori_active` (`kategori`, `is_active`, `urutan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Tabel Alur 5 Meja Posyandu Lansia
CREATE TABLE IF NOT EXISTS `layanan_meja` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nomor_meja` TINYINT UNSIGNED NOT NULL,
  `label_meja` VARCHAR(60) NOT NULL,
  `judul_meja` VARCHAR(140) NOT NULL,
  `deskripsi` TEXT NOT NULL,
  `catatan_ramah_lansia` VARCHAR(255) NOT NULL,
  `ikon_material` VARCHAR(50) NOT NULL DEFAULT 'check_circle',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_meja_nomor` (`nomor_meja`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
