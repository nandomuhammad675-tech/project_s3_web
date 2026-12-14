-- Migrasi v9 -> v10. Cadangkan dulu.
ALTER TABLE `akun_pengguna`
  ADD COLUMN `terakhir_login_pada` timestamp NULL DEFAULT NULL
  COMMENT 'waktu login berhasil terakhir (kolom Terakhir aktif pada Kelola Akun)' AFTER `kata_sandi_diubah_pada`;

-- --------------------------------------------------------
-- media_file : SEMUA gambar (foto Guru, banner/galeri event, mading, program pembiasaan, ikon ekstrakurikuler)
-- disimpan di database. Salinan berkasnya ditulis ke website/public/assets/img/<jenis>/<nama>-<n>.<ext>
-- (nama mengikuti nama event). Kolom gambar tabel lain berisi path yang sama (kunci: media_file.path).
-- Cadangan: GET /api/media?path=... menayangkan gambar dari tabel ini bila berkas website tidak ada.
-- Backend membuat tabel ini otomatis bila belum ada. max_allowed_packet MySQL minimal 8M (XAMPP lama: 1M).
-- --------------------------------------------------------
CREATE TABLE `media_file` (
  `id_media` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `path` varchar(190) NOT NULL,
  `jenis` varchar(30) NOT NULL,
  `mime` varchar(30) NOT NULL,
  `ukuran` int(10) UNSIGNED NOT NULL,
  `data` mediumblob NOT NULL,
  `dibuat_pada` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_media`),
  UNIQUE KEY `uq_media_path` (`path`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

