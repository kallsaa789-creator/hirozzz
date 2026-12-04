-- =====================================================
--  Jejak Hiroz - Skema & data awal
--  Cara pakai: impor file ini lewat phpMyAdmin / HeidiSQL
--  atau jalankan:  mysql -u root < database/kegiatan_db.sql
-- =====================================================

CREATE DATABASE IF NOT EXISTS `db_kegiatan`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `db_kegiatan`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `kegiatan`;
DROP TABLE IF EXISTS `pengaturan`;
DROP TABLE IF EXISTS `postingan`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------- Tabel pengguna ----------
CREATE TABLE `users` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama`       VARCHAR(100) NOT NULL,
  `username`   VARCHAR(50)  NOT NULL,
  `password`   VARCHAR(255) NOT NULL,
  `role`       ENUM('admin','user') NOT NULL DEFAULT 'user',
  `foto`       VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Tabel pengaturan teks tampilan (diubah admin lewat menu Pengaturan Tampilan) ----------
CREATE TABLE `pengaturan` (
  `kunci` VARCHAR(60) NOT NULL,
  `nilai` TEXT NOT NULL,
  PRIMARY KEY (`kunci`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Tabel kegiatan ----------
CREATE TABLE `kegiatan` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `judul`      VARCHAR(150) NOT NULL,
  `kategori`   VARCHAR(40)  NOT NULL DEFAULT 'Lainnya',
  `tanggal`    DATE NOT NULL,
  `lokasi`     VARCHAR(150) NOT NULL,
  `keterangan` TEXT NOT NULL,
  `foto`       VARCHAR(255) DEFAULT NULL,
  `user_id`    INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tanggal` (`tanggal`),
  KEY `idx_kategori` (`kategori`),
  CONSTRAINT `fk_kegiatan_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Tabel postingan video (YouTube / TikTok) ----------
CREATE TABLE `postingan` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `judul`      VARCHAR(150) NOT NULL,
  `platform`   ENUM('youtube','tiktok') NOT NULL,
  `url`        VARCHAR(500) NOT NULL,
  `video_id`   VARCHAR(64) DEFAULT NULL,
  `deskripsi`  TEXT DEFAULT NULL,
  `user_id`    INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_platform` (`platform`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Data awal ----------
-- Akun demo:  admin / admin123   dan   user / user123
INSERT INTO `users` (`id`,`nama`,`username`,`password`,`role`) VALUES
(1,'Administrator','admin','$2y$10$rjPkdafQLDJUgjqt2WwVsuXij.u2xNLBZ6bvQmSKhPE.q2gUBWZyK','admin'),
(2,'Pengguna Demo','user','$2y$10$k6L8VZ3JZHkpxmExzxgTe.8Yxn5uBvlYZhtsbUFX3cMbjb48Gp0p.','user');

INSERT INTO `kegiatan` (`judul`,`kategori`,`tanggal`,`lokasi`,`keterangan`,`foto`,`user_id`) VALUES
('Bakti Sosial Desa Sukamaju','Sosial','2026-11-15','Desa Sukamaju, Bogor','Kegiatan bakti sosial yang diikuti 60 relawan. Kami membagikan 300 paket sembako, memberikan pemeriksaan kesehatan gratis, dan membersihkan fasilitas umum bersama warga setempat.\n\nTerima kasih kepada seluruh donatur dan relawan yang telah hadir sejak pagi hari.','sample-bakti-sosial.jpg',1),
('Seminar Literasi Digital','Pendidikan','2026-11-02','Aula Utama, Jakarta','Seminar setengah hari tentang keamanan data pribadi dan cara mengenali informasi palsu. Dihadiri 150 peserta dari berbagai komunitas, dengan sesi tanya jawab bersama narasumber.','sample-seminar.jpg',1),
('Turnamen Futsal Antar Divisi','Olahraga','2026-10-21','GOR Kebon Jeruk, Jakarta','Delapan tim bertanding selama dua hari dalam suasana sportif. Juara pertama diraih Divisi Operasional setelah mengalahkan Divisi Kreatif lewat adu penalti.','sample-turnamen.jpg',1),
('Pameran Seni Rupa Komunitas','Seni & Budaya','2026-10-05','Galeri Kota, Bandung','Lebih dari 40 karya lukis, ilustrasi, dan fotografi dari seniman lokal dipamerkan selama tiga hari. Pengunjung juga dapat mengikuti sesi melukis bersama di akhir pekan.','sample-pameran-seni.jpg',1),
('Aksi Tanam 500 Pohon','Lingkungan','2026-09-18','Hutan Kota, Depok','Bersama komunitas pecinta alam, kami menanam 500 bibit pohon trembesi dan mahoni. Setiap peserta membawa pulang satu bibit untuk ditanam di lingkungan rumahnya.','sample-tanam-pohon.jpg',2),
('Workshop Fotografi Dasar','Pendidikan','2026-09-03','Ruang Kreatif, Yogyakarta','Peserta belajar komposisi, pencahayaan alami, dan penyuntingan foto sederhana. Sesi praktik langsung dilakukan di sekitar kawasan kota tua.','sample-workshop.jpg',2);
